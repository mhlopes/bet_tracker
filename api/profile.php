<?php
// ============================================================
// api/profile.php — Perfil do usuário
//   GET                       dados do perfil
//   POST   ?action=dados      {nome, email, banca_inicial, senha_atual?}  (senha_atual obrigatória p/ trocar e-mail)
//   POST   ?action=senha      {senha_atual, nova, confirma}
//   POST   ?action=avatar     multipart, campo "avatar" (JPG/PNG/WebP até 2 MB)
//   DELETE ?action=avatar     remove a foto
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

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
    $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, banca_inicial, avatar, created_at FROM usuarios WHERE id = ?');
    $stmt->execute([$uid]);
    return $stmt->fetch();
}

function publicProfile(array $u): array
{
    return [
        'nome'          => html_entity_decode($u['nome'], ENT_QUOTES, 'UTF-8'),
        'email'         => $u['email'],
        'banca_inicial' => $u['banca_inicial'],
        'avatar'        => avatarUrl($u['avatar']),
        'created_at'    => $u['created_at'],
    ];
}

function removeAvatarFile(?string $file): void
{
    if ($file) @unlink(AVATAR_DIR . '/' . basename($file));
}

$user = loadUser($pdo, $uid);

// ── GET ──────────────────────────────────────────────────────
if ($method === 'GET') {
    respond(publicProfile($user));
}

// ── Dados básicos ────────────────────────────────────────────
if ($method === 'POST' && $action === 'dados') {
    $b     = jsonBody();
    $nome  = trim((string)($b['nome'] ?? ''));
    $email = trim((string)($b['email'] ?? ''));
    $banca = filter_var($b['banca_inicial'] ?? null, FILTER_VALIDATE_FLOAT);

    $len = mb_strlen($nome);
    if (!mb_check_encoding($nome, 'UTF-8') || $len < 2 || $len > 100) respond(['error' => 'Nome deve ter entre 2 e 100 caracteres.'], 422);
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) respond(['error' => 'Informe um e-mail válido.'], 422);
    if ($banca === false || $banca <= 0 || $banca > 99999999)                 respond(['error' => 'Banca inicial deve ser maior que zero.'], 422);

    $emailChanged = strcasecmp($email, $user['email']) !== 0;
    // Trocar o e-mail muda quem recebe a recuperação de senha: exige provar que é o dono
    if ($emailChanged && !password_verify((string)($b['senha_atual'] ?? ''), $user['senha_hash'])) {
        respond(['error' => 'Para trocar o e-mail, confirme sua senha atual.'], 422);
    }

    try {
        $pdo->prepare('UPDATE usuarios SET nome = ?, email = ?, banca_inicial = ? WHERE id = ?')
            ->execute([$nome, $email, round($banca, 2), $uid]);
    } catch (PDOException $e) {
        if ($e->errorInfo[1] !== 1062) throw $e;
        respond(['error' => 'Este e-mail já está em uso por outra conta.'], 422);
    }
    if ($emailChanged) {
        $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$uid]); // links enviados ao e-mail antigo
    }

    $_SESSION['user_nome']  = $nome;
    $_SESSION['user_email'] = $email;
    respond(publicProfile(loadUser($pdo, $uid)));
}

// ── Troca de senha ───────────────────────────────────────────
if ($method === 'POST' && $action === 'senha') {
    $b    = jsonBody();
    $nova = (string)($b['nova'] ?? '');

    if (!password_verify((string)($b['senha_atual'] ?? ''), $user['senha_hash'])) respond(['error' => 'Senha atual incorreta.'], 422);
    if ($msg = passwordError($nova))                                              respond(['error' => $msg], 422);
    if ($nova !== (string)($b['confirma'] ?? ''))                                 respond(['error' => 'As senhas não coincidem.'], 422);

    $hash = password_hash($nova, PASSWORD_ARGON2ID);
    $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$hash, $uid]);
    $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$uid]);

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

respond(['error' => 'Ação inválida.'], 400);
