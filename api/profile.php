<?php
// ============================================================
// api/profile.php — Perfil e conta do usuário
//   GET                          dados do perfil
//   GET    ?action=export        baixa todos os dados da conta (JSON, LGPD)
//   POST   ?action=dados         {nome, email, banca_inicial, unidade?, senha_atual?}
//                                (e-mail novo só vale depois de confirmado pelo link enviado a ele)
//   POST   ?action=reenviar      reenvia a confirmação do e-mail atual
//   POST   ?action=senha         {senha_atual, nova, confirma}
//   POST   ?action=avatar        multipart, campo "avatar" (JPG/PNG/WebP até 2 MB)
//   DELETE ?action=avatar        remove a foto
//   POST   ?action=2fa-enable    {senha}  → login passa a pedir o código enviado por e-mail (exige e-mail confirmado)
//   POST   ?action=2fa-disable   {senha}
//   POST   ?action=excluir       {senha, confirma: "EXCLUIR"}
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/account.php';

requireAuth();

const AVATAR_MAX_BYTES = 2 * 1024 * 1024;
const AVATAR_SIZE      = 256;
const AVATAR_DIR       = __DIR__ . '/../uploads/avatars';

$pdo    = Database::getInstance();
$uid    = currentUserId();
$action = $_GET['action'] ?? '';
$method = $_SERVER['REQUEST_METHOD'];

function loadUser(PDO $pdo, int $uid): array
{
    $stmt = $pdo->prepare('SELECT id, nome, email, email_verified_at, senha_hash, banca_inicial, unidade, avatar,
                                  twofa_email, termos_aceitos_em, termos_versao, created_at
                           FROM usuarios WHERE id = ?');
    $stmt->execute([$uid]);
    return $stmt->fetch();
}

function publicProfile(PDO $pdo, array $u): array
{
    $pending = $pdo->prepare('SELECT email FROM email_tokens WHERE usuario_id = ? AND email <> ? AND expires_at > NOW()');
    $pending->execute([$u['id'], $u['email']]);
    return [
        'nome'          => html_entity_decode($u['nome'], ENT_QUOTES, 'UTF-8'),
        'email'         => $u['email'],
        'verified'      => $u['email_verified_at'] !== null,
        'pending_email' => $pending->fetchColumn() ?: null,
        'banca_inicial' => $u['banca_inicial'],
        'unidade'       => $u['unidade'],
        'avatar'        => avatarUrl($u['avatar']),
        'twofa'         => (bool)$u['twofa_email'],
        'created_at'    => $u['created_at'],
    ];
}

function removeAvatarFile(?string $file): void
{
    if ($file) @unlink(AVATAR_DIR . '/' . basename($file));
}

// Senha atual para ações sensíveis, com limite contra força bruta numa sessão roubada
function requirePassword(array $user, mixed $senha, string $msg = 'Senha atual incorreta.'): void
{
    if (count(recentAttempts('profile_pwd', 900)) >= 10) respond(['error' => 'Muitas tentativas. Aguarde 15 minutos.'], 429);
    if (!password_verify((string)$senha, $user['senha_hash'])) {
        recordAttempt('profile_pwd', 900);
        respond(['error' => $msg], 422);
    }
}

$user = loadUser($pdo, $uid);

// ── Leitura ──────────────────────────────────────────────────
if ($method === 'GET' && $action === 'export') {
    $q = fn(string $sql) => (function () use ($pdo, $sql, $uid) { $s = $pdo->prepare($sql); $s->execute([$uid]); return $s->fetchAll(); })();
    $profile = publicProfile($pdo, $user);
    unset($profile['avatar'], $profile['pending_email']);
    $profile['termos_aceitos_em'] = $user['termos_aceitos_em'];
    $profile['termos_versao']     = $user['termos_versao'];
    $bets = $q('SELECT id, bet_date, event_name, sport, bookmaker, market, is_multiple, stake, odd, status, profit, notes, created_at
                FROM bets WHERE usuario_id = ? ORDER BY bet_date, id');
    $sels = $q('SELECT s.bet_id, s.event_name, s.market, s.odd FROM bet_selections s JOIN bets b ON b.id = s.bet_id
                WHERE b.usuario_id = ? ORDER BY s.id');
    foreach ($bets as &$b) $b['selections'] = array_values(array_filter($sels, fn($s) => $s['bet_id'] === $b['id']));
    unset($b);

    header('Content-Disposition: attachment; filename="bettracker-dados-' . date('Y-m-d') . '.json"');
    echo json_encode([
        'exportado_em' => date('c'),
        'perfil'       => $profile,
        'apostas'      => $bets,
        'transacoes'   => $q('SELECT data, tipo, valor, descricao, created_at FROM transacoes WHERE usuario_id = ? ORDER BY data, id'),
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    exit;
}

if ($method === 'GET') {
    respond(publicProfile($pdo, $user));
}

// ── Dados básicos ────────────────────────────────────────────
if ($method === 'POST' && $action === 'dados') {
    $b       = jsonBody();
    $nome    = trim((string)($b['nome'] ?? ''));
    $email   = trim((string)($b['email'] ?? ''));
    $banca   = filter_var($b['banca_inicial'] ?? null, FILTER_VALIDATE_FLOAT);
    $unidRaw = $b['unidade'] ?? '';
    $unidade = $unidRaw === '' || $unidRaw === null ? null : filter_var($unidRaw, FILTER_VALIDATE_FLOAT);

    $len = mb_strlen($nome);
    if (!mb_check_encoding($nome, 'UTF-8') || $len < 2 || $len > 100) respond(['error' => 'Nome deve ter entre 2 e 100 caracteres.'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) respond(['error' => 'Informe um e-mail válido.'], 422);
    if ($banca === false || $banca <= 0 || $banca > 99999999)                 respond(['error' => 'Banca inicial deve ser maior que zero.'], 422);
    if ($unidade === false || ($unidade !== null && ($unidade <= 0 || $unidade > 9999999))) respond(['error' => 'Unidade deve ser maior que zero (ou vazia).'], 422);

    $pdo->prepare('UPDATE usuarios SET nome = ?, banca_inicial = ?, unidade = ? WHERE id = ?')
        ->execute([$nome, round($banca, 2), $unidade === null ? null : round($unidade, 2), $uid]);

    $msg = null;
    if (strcasecmp($email, $user['email']) !== 0) {
        // Trocar o e-mail muda quem recebe a recuperação de senha: exige a senha e só vale após confirmar o novo endereço
        requirePassword($user, $b['senha_atual'] ?? '', 'Para trocar o e-mail, confirme sua senha atual.');
        $taken = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = ? AND id <> ?');
        $taken->execute([$email, $uid]);
        if ($taken->fetchColumn()) respond(['error' => 'Este e-mail já está em uso por outra conta.'], 422);

        sendEmailConfirmation($pdo, $uid, $nome, $email, true);
        notifyEmailChangeRequested($user['email'], $email, $nome);
        $msg = "Enviamos um link de confirmação para $email. O e-mail só muda depois que você abrir o link.";
    }

    $_SESSION['user_nome'] = $nome;
    respond(publicProfile($pdo, loadUser($pdo, $uid)) + ['message' => $msg]);
}

if ($method === 'POST' && $action === 'reenviar') {
    if ($user['email_verified_at'] !== null) respond(['error' => 'Seu e-mail já está confirmado.'], 422);
    if (count(recentAttempts('verify_mail', 3600)) >= 3) respond(['error' => 'Aguarde um pouco antes de pedir outro link.'], 429);
    recordAttempt('verify_mail', 3600);
    sendEmailConfirmation($pdo, $uid, $user['nome'], $user['email'], false);
    respond(['success' => true]);
}

// ── Troca de senha ───────────────────────────────────────────
if ($method === 'POST' && $action === 'senha') {
    $b    = jsonBody();
    $nova = (string)($b['nova'] ?? '');

    requirePassword($user, $b['senha_atual'] ?? '');
    if ($msg = passwordError($nova))              respond(['error' => $msg], 422);
    if ($nova !== (string)($b['confirma'] ?? '')) respond(['error' => 'As senhas não coincidem.'], 422);

    $hash = password_hash($nova, PASSWORD_ARGON2ID);
    $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$hash, $uid]);
    $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$uid]);
    $pdo->prepare('DELETE FROM email_tokens WHERE usuario_id = ? AND email <> ?')->execute([$uid, $user['email']]); // cancela troca de e-mail pendente
    notifyPasswordChanged($user['email'], $user['nome']);

    loginUser([...$user, 'senha_hash' => $hash]); // mantém esta sessão; as demais caem (pwd_sig)
    respond(['success' => true, 'csrf' => csrfToken()]);
}

// ── Foto ─────────────────────────────────────────────────────
if ($method === 'POST' && $action === 'avatar') {
    $f = $_FILES['avatar'] ?? null;
    if (!$f || !is_uploaded_file($f['tmp_name'] ?? '') || $f['error'] !== UPLOAD_ERR_OK) respond(['error' => 'Envie uma imagem.'], 422);
    if ($f['size'] > AVATAR_MAX_BYTES)                                                     respond(['error' => 'A imagem deve ter até 2 MB.'], 422);

    // Tipo pelo conteúdo (não pela extensão/Content-Type do cliente) + limite de pixels contra "bomba" de descompressão
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) respond(['error' => 'Use JPG, PNG ou WebP.'], 422);
    if ($info[0] * $info[1] > 40_000_000)                                                     respond(['error' => 'Imagem grande demais.'], 422);

    $src = @imagecreatefromstring(file_get_contents($f['tmp_name']));
    if (!$src) respond(['error' => 'Não foi possível ler a imagem.'], 422);

    // Recorte quadrado central + redimensiona: a imagem é regravada do zero (descarta EXIF e qualquer carga escondida)
    $side = min(imagesx($src), imagesy($src));
    $dst  = imagecreatetruecolor(AVATAR_SIZE, AVATAR_SIZE);
    imagealphablending($dst, false); // preserva transparência de PNG/WebP
    imagesavealpha($dst, true);
    imagecopyresampled($dst, $src, 0, 0,
        intdiv(imagesx($src) - $side, 2), intdiv(imagesy($src) - $side, 2),
        AVATAR_SIZE, AVATAR_SIZE, $side, $side);

    if (!is_dir(AVATAR_DIR)) mkdir(AVATAR_DIR, 0755, true);
    $file = bin2hex(random_bytes(16)) . '.webp';
    if (!imagewebp($dst, AVATAR_DIR . "/$file", 85)) respond(['error' => 'Falha ao salvar a imagem.'], 500);

    $pdo->prepare('UPDATE usuarios SET avatar = ? WHERE id = ?')->execute([$file, $uid]);
    removeAvatarFile($user['avatar']);
    $_SESSION['user_avatar'] = $file;
    respond(['avatar' => avatarUrl($file)]);
}

if ($method === 'DELETE' && $action === 'avatar') {
    $pdo->prepare('UPDATE usuarios SET avatar = NULL WHERE id = ?')->execute([$uid]);
    removeAvatarFile($user['avatar']);
    $_SESSION['user_avatar'] = null;
    respond(['avatar' => null]);
}

// ── 2FA (código por e-mail) ────────────────────────────────────
if ($method === 'POST' && ($action === '2fa-enable' || $action === '2fa-disable')) {
    $on = $action === '2fa-enable';
    if ((bool)$user['twofa_email'] === $on) respond(['error' => 'A verificação em duas etapas já está ' . ($on ? 'ativa.' : 'desativada.')], 422);
    if ($on && !$user['email_verified_at']) respond(['error' => 'Confirme seu e-mail antes: é para ele que o código de login vai.'], 422);
    requirePassword($user, jsonBody()['senha'] ?? '');
    $pdo->prepare('UPDATE usuarios SET twofa_email = ?, login_token_hash = NULL, login_token_expires = NULL WHERE id = ?')->execute([(int)$on, $uid]);
    sendMail($user['email'], 'Verificação em duas etapas ' . ($on ? 'ativada' : 'desativada') . ' — BetTracker',
        "Olá, " . firstName($user['nome']) . ".\n\nA verificação em duas etapas foi " . ($on ? 'ativada' : 'DESATIVADA')
        . " na sua conta em " . date('d/m/Y \à\s H:i') . ".\n\n"
        . "Se NÃO foi você, redefina sua senha imediatamente.\n");
    respond(['success' => true]);
}

// ── Exclusão da conta ────────────────────────────────────────
if ($method === 'POST' && $action === 'excluir') {
    $b = jsonBody();
    if (($b['confirma'] ?? '') !== 'EXCLUIR') respond(['error' => 'Digite EXCLUIR para confirmar.'], 422);
    requirePassword($user, $b['senha'] ?? '');

    // Apostas, seleções, transações e tokens saem junto (ON DELETE CASCADE)
    $pdo->prepare('DELETE FROM usuarios WHERE id = ?')->execute([$uid]);
    removeAvatarFile($user['avatar']);
    sendMail($user['email'], 'Conta excluída — BetTracker',
        "Olá, " . firstName($user['nome']) . ".\n\nSua conta no BetTracker e todos os seus dados foram excluídos.\n");

    $_SESSION = [];
    session_destroy();
    respond(['success' => true]);
}

respond(['error' => 'Ação inválida.'], 400);
