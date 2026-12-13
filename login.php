<?php
// ============================================================
// login.php — Autenticação de Usuário
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/account.php';

requireGuest();

const LOGIN_MAX_FAILS = 5;
const LOGIN_WINDOW    = 900; // 15 min
// Hash argon2id válido de senha aleatória: torna o tempo de resposta igual exista ou não o e-mail
const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$RGxuU2ZXMjhQbWNCcUs3UA$UPzQUUkxleupnCclXwL5GwRqIP60tkAxAuPXwn9vFcg';


$error = '';
$notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));
    $senha = (string)($_POST['senha'] ?? '');

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif (count(recentAttempts("login", LOGIN_WINDOW)) >= LOGIN_MAX_FAILS) {
        $error = 'Muitas tentativas. Aguarde 15 minutos e tente de novo.';
    } elseif ($email === '' || $senha === '') {
        $error = 'Preencha e-mail e senha.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Formato de e-mail inválido.';
    } else {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, avatar, email_verified_at, twofa_email FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // Sempre roda password_verify (sem curto-circuito) para não revelar se o e-mail existe
        $ok = password_verify($senha, $user['senha_hash'] ?? DUMMY_HASH) && $user;

        if ($ok) {
            clearAttempts("login");
            if (password_needs_rehash($user['senha_hash'], PASSWORD_ARGON2ID)) {
                $user['senha_hash'] = password_hash($senha, PASSWORD_ARGON2ID);
                $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$user['senha_hash'], $user['id']]);
            }
            if ($user['twofa_email']) {
                // Senha certa, mas a sessão só é aberta com o código enviado ao e-mail
                session_regenerate_id(true);
                $_SESSION['2fa_pending'] = ['id' => (int)$user['id'], 'email' => $user['email'], 'at' => time(), 'tries' => 0];
                sendLoginCode($pdo, $user);
                header('Location: login-2fa.php');
                exit;
            }
            loginUser($user);
            header('Location: index.php');
            exit;
        }

        recordAttempt("login", LOGIN_WINDOW);
        $error = 'E-mail ou senha incorretos.';
    }
}

$title = 'Entrar';
require __DIR__ . '/partials/auth_head.php';
?>
    <h1 class="auth-title">Bem-vindo<br><em>de volta.</em></h1>
    <p class="auth-sub">Entre para ver sua banca e seus resultados.</p>

    <?php if ($notice): ?>
        <div class="alert alert-success" role="status"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login.php" class="auth-form" novalidate data-submit-label="Entrando…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" required
                   value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>"
                   placeholder="voce@email.com" autocomplete="email" autofocus>
        </div>

        <div class="field">
            <div class="label-row"><label for="senha">Senha</label><a href="forgot.php">Esqueci minha senha</a></div>
            <div class="input-affix">
                <input type="password" id="senha" name="senha" required placeholder="Sua senha" autocomplete="current-password">
                <button type="button" class="affix-btn" data-toggle-password="senha" aria-label="Mostrar senha">
                    <svg class="icon"><use href="assets/icons.svg#eye"/></svg>
                </button>
            </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    <p class="auth-foot">Ainda não tem conta? <a href="register.php">Criar conta grátis</a></p>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
