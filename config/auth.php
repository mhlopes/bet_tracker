<?php
// ============================================================
// config/auth.php — Sessão, cabeçalhos de segurança, CSRF e guardas de rota.
// Inclua no topo de toda página/API: require_once __DIR__ . '/../config/auth.php';
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/database.php';

ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Sessão fica salva até o usuário sair (ou trocar a senha). 400 dias é o máximo que os navegadores aceitam no cookie.
const SESSION_LIFETIME = 400 * 86400;

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');      // rejeita IDs de sessão não emitidos pelo servidor
    ini_set('session.use_only_cookies', '1');
    // Pasta própria: a limpeza da pasta padrão do servidor (24 min no PHP) apagaria as sessões longas
    $sessDir = __DIR__ . '/../storage/sessions';
    if (!is_dir($sessDir)) mkdir($sessDir, 0700, true);
    session_save_path($sessDir);
    ini_set('session.gc_maxlifetime', (string)SESSION_LIFETIME);
    // Nome e path próprios: sem isso o PHPSESSID (path=/) é o MESMO arquivo de sessão
    // de qualquer outro app no domínio, que passa a ler/gravar user_id, e-mail e CSRF daqui.
    session_name('bettracker_sid');
    session_set_cookie_params([
        'lifetime' => SESSION_LIFETIME,
        'path'     => appBasePath(),
        'secure'   => isHttps(),
        'httponly' => true,
        // Lax: abrir o app por um link (e-mail, favoritos de outro site) mantém o login. Os POSTs são protegidos pelo CSRF.
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Renova o prazo do cookie uma vez por dia de uso: só expira depois de 400 dias sem abrir o app
if (!empty($_SESSION['user_id']) && time() - ($_SESSION['cookie_at'] ?? 0) > 86400) {
    $params = session_get_cookie_params();
    unset($params['lifetime']);
    setcookie(session_name(), session_id(), ['expires' => time() + SESSION_LIFETIME] + $params);
    $_SESSION['cookie_at'] = time();
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

// ── Cabeçalhos de segurança (todas as respostas) ────────────
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('Cache-Control: no-store'); // páginas e APIs trazem dados do usuário: nada de cache compartilhado
if (isApiRequest()) {
    header('Content-Type: application/json; charset=UTF-8');
    // Nunca vaza detalhes de exceção (SQL, paths) para o cliente
    set_exception_handler(function (Throwable $e): void {
        error_log('[bet-tracker] ' . $e);
        http_response_code(500);
        echo json_encode(['error' => 'Erro interno. Tente novamente.']);
    });
} else {
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; "
        . "style-src 'self'; font-src 'self'; "
        . "img-src 'self' data:; connect-src 'self'; manifest-src 'self' https://cdn.jsdelivr.net; "
        . "frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}

// Pasta pública do app ("/bet-tracker-mod/" local, "/" na hospedagem), vista de qualquer script dele
function appBasePath(): string
{
    $dir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
    return rtrim(preg_replace('#/(api|partials)$#', '', $dir), '/') . '/';
}

// shortcut: contador por IP em arquivo temporário; trocar por tabela/Redis se rodar em mais de um servidor
function attemptsFile(string $bucket): string
{
    // Dentro do projeto (storage/ é bloqueado na web): não depende da pasta temporária compartilhada do servidor
    $dir = __DIR__ . '/../storage/throttle';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    return "$dir/{$bucket}_" . sha1($_SERVER['REMOTE_ADDR'] ?? '') . '.json';
}

function recentAttempts(string $bucket, int $window): array
{
    $list = json_decode((string)@file_get_contents(attemptsFile($bucket)), true) ?: [];
    return array_values(array_filter($list, fn($t) => is_int($t) && $t > time() - $window));
}

function recordAttempt(string $bucket, int $window): void
{
    $list = [...recentAttempts($bucket, $window), time()];
    @file_put_contents(attemptsFile($bucket), json_encode($list), LOCK_EX);
}

function clearAttempts(string $bucket): void
{
    @unlink(attemptsFile($bucket));
}

// URL de um arquivo de assets/ com a data de alteração: a hospedagem manda o navegador guardar JS/CSS por 30 dias,
// e sem isso o navegador usaria o script antigo com a página nova (o app trava até limpar o cache)
function asset(string $path): string
{
    return $path . '?v=' . @filemtime(__DIR__ . '/../' . $path);
}

// Manifesto do app instalável. Em produção vem do GitHub via jsDelivr: o InfinityFree responde a quem não é navegador
// com uma página anti-robô, e o servidor do Google que monta o app Android recebia HTML ("não foi possível instalar").
// Fixado num commit (cópia imutável, sem cache velho): ao mudar manifest.webmanifest, faça o commit e troque o hash aqui.
const MANIFEST_COMMIT = '5218ba8';
function manifestUrl(): string
{
    return preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '')
        ? 'manifest.webmanifest'
        : 'https://cdn.jsdelivr.net/gh/mhlopes/bet_tracker@' . MANIFEST_COMMIT . '/manifest.webmanifest';
}

function isHttps(): bool
{
    return ($_SERVER['HTTPS'] ?? '') === 'on'
        || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
}

function isApiRequest(): bool
{
    return str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/api/');
}

function isAuthenticated(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_email']);
}

function currentUserId(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

function currentUser(): array
{
    return [
        'id'     => (int)($_SESSION['user_id'] ?? 0),
        'nome'   => $_SESSION['user_nome']  ?? '',
        'email'  => $_SESSION['user_email'] ?? '',
        'avatar' => avatarUrl($_SESSION['user_avatar'] ?? null),
        'verified' => (bool)($_SESSION['user_verified'] ?? false),
    ];
}

function avatarUrl(?string $file): ?string
{
    return $file ? 'uploads/avatars/' . rawurlencode(basename($file)) : null;
}

// Assinatura da senha atual guardada na sessão: se a senha mudar, sessões antigas caem
function pwdSig(string $senhaHash): string
{
    return hash('sha256', $senhaHash);
}

// Regra única de senha forte (cadastro, recuperação, perfil). null = ok
function passwordError(string $senha): ?string
{
    if (mb_strlen($senha) < 8 || strlen($senha) > 256) return 'A senha deve ter de 8 a 256 caracteres.';
    if (!preg_match('/[A-Z]/', $senha) || !preg_match('/\d/', $senha)) return 'Use ao menos 1 letra maiúscula e 1 número.';
    return null;
}

function csrfToken(): string
{
    return $_SESSION['csrf'];
}

function csrfValid(?string $token): bool
{
    return is_string($token) && hash_equals($_SESSION['csrf'], $token);
}

function requireAuth(): void
{
    if (isAuthenticated()) {
        $stmt = Database::getInstance()->prepare(
            'SELECT id, nome, email, senha_hash, avatar, email_verified_at FROM usuarios WHERE id = ?');
        $stmt->execute([currentUserId()]);
        $u = $stmt->fetch();
        // Senha trocada em outro lugar (ex.: recuperação) ou conta removida → esta sessão não vale mais
        if (!$u || !hash_equals($_SESSION['pwd_sig'] ?? '', pwdSig($u['senha_hash']))) {
            $_SESSION = [];
            session_regenerate_id(true);
        } else {
            syncSessionUser($u); // nome/e-mail/foto alterados em outra aba ou aparelho
        }
    }
    if (!isAuthenticated()) {
        if (isApiRequest()) {
            http_response_code(401);
            echo json_encode(['error' => 'Não autorizado. Faça login.']);
            exit;
        }
        header('Location: login.php');
        exit;
    }
    // Toda requisição que altera dados precisa do token CSRF no cabeçalho
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
    if (!in_array($method, ['GET', 'HEAD'], true) && !csrfValid($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)) {
        http_response_code(403);
        echo json_encode(['error' => 'Sessão expirada. Recarregue a página.']);
        exit;
    }
}

function requireGuest(): void
{
    if (isAuthenticated()) {
        header('Location: index.php');
        exit;
    }
}

// $u: linha de `usuarios` (id, nome, email, senha_hash, avatar)
function loginUser(array $u): void
{
    session_regenerate_id(true); // anti session-fixation
    $_SESSION['user_id'] = (int)$u['id'];
    $_SESSION['pwd_sig'] = pwdSig($u['senha_hash']);
    $_SESSION['csrf']    = bin2hex(random_bytes(32));
    unset($_SESSION['2fa_pending']);
    syncSessionUser($u);
}

function syncSessionUser(array $u): void
{
    $_SESSION['user_nome']     = html_entity_decode($u['nome'], ENT_QUOTES, 'UTF-8'); // contas antigas gravavam nome com entidades
    $_SESSION['user_email']    = $u['email'];
    $_SESSION['user_avatar']   = $u['avatar'] ?? null;
    $_SESSION['user_verified'] = !empty($u['email_verified_at']);
}

// Valida data YYYY-MM-DD real (rejeita 2024-02-31)
function validDate(mixed $d): bool
{
    return is_string($d) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)
        && checkdate((int)substr($d, 5, 2), (int)substr($d, 8, 2), (int)substr($d, 0, 4));
}

function respond(mixed $data, int $code = 200): never
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function jsonBody(): array
{
    $body = json_decode(file_get_contents('php://input') ?: '', true);
    if (!is_array($body)) respond(['error' => 'JSON inválido.'], 400);
    return $body;
}
