<?php
// ============================================================
// login-2fa.php — Segunda etapa do login: código de 6 dígitos enviado por e-mail
// Só vale no navegador que digitou a senha (o usuário pendente fica na sessão).
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/account.php';

requireGuest();

const TWOFA_TTL       = 900; // a etapa vale 15 min depois da senha (= validade do código)
const TWOFA_MAX_TRIES = 5;   // por código: 5 chutes em 1 milhão de combinações

$pending = $_SESSION['2fa_pending'] ?? null;
if (!$pending || time() - $pending['at'] > TWOFA_TTL) {
    unset($_SESSION['2fa_pending']);
    header('Location: login.php');
    exit;
}

$pdo   = Database::getInstance();
$error = $notice = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = preg_replace('/\D/', '', (string)($_POST['code'] ?? '')); // aceita "123 456" colado do e-mail

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif (($_POST['action'] ?? '') === 'resend') {
        if (count(recentAttempts('2fa_mail', 900)) >= 3) {
            $error = 'Muitos envios. Aguarde 15 minutos.';
        } else {
            recordAttempt('2fa_mail', 900);
            $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE id = ? AND twofa_email = 1');
            $stmt->execute([$pending['id']]);
            if ($u = $stmt->fetch()) sendLoginCode($pdo, $u);
            $_SESSION['2fa_pending']['tries'] = 0;
            $_SESSION['2fa_pending']['at']    = time();
            $notice = 'Enviamos um novo código. O anterior deixou de valer.';
        }
    } elseif (count(recentAttempts('2fa', 900)) >= 10) {
        $error = 'Muitas tentativas. Aguarde 15 minutos.';
    } elseif ($pending['tries'] >= TWOFA_MAX_TRIES) {
        $error = 'Código bloqueado depois de muitos erros. Peça um novo.';
    } else {
        // Uso único: só quem conseguir apagar o código entra (dois envios ao mesmo tempo não abrem duas sessões)
        $used = $pdo->prepare('UPDATE usuarios SET login_token_hash = NULL, login_token_expires = NULL
                               WHERE id = ? AND login_token_hash = ? AND login_token_expires > NOW()');
        $used->execute([$pending['id'], loginCodeHash((int)$pending['id'], $code)]);

        if (strlen($code) === 6 && $used->rowCount() === 1) {
            $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, avatar, email_verified_at FROM usuarios WHERE id = ?');
            $stmt->execute([$pending['id']]);
            clearAttempts('2fa');
            clearAttempts('login');
            loginUser($stmt->fetch());
            header('Location: index.php');
            exit;
        }

        recordAttempt('2fa', 900);
        $left  = TWOFA_MAX_TRIES - ++$_SESSION['2fa_pending']['tries'];
        if ($left <= 0) {
            // Esgotou: o código morre no banco também, e só um novo envio libera
            $pdo->prepare('UPDATE usuarios SET login_token_hash = NULL, login_token_expires = NULL WHERE id = ?')->execute([$pending['id']]);
        }
        $error = $left > 0 ? "Código incorreto ou expirado. Restam $left tentativas." : 'Código bloqueado depois de muitos erros. Peça um novo.';
    }
}

// "fu***@gmail.com": confirma o endereço sem expor o e-mail inteiro na tela
$masked = preg_replace('/^(.{1,2})[^@]*/', '$1***', $pending['email']);

$title = 'Verificação em duas etapas';
require __DIR__ . '/partials/auth_head.php';
?>
    <h1 class="auth-title">Confira seu<br><em>e-mail.</em></h1>
    <p class="auth-sub">Enviamos um código de 6 dígitos para <strong><?= htmlspecialchars($masked) ?></strong>. Ele vale por <?= LOGIN_CODE_TTL_MIN ?> minutos.</p>

    <?php if ($notice): ?>
        <div class="alert alert-success" role="status"><?= htmlspecialchars($notice) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login-2fa.php" class="auth-form" novalidate data-submit-label="Verificando…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <div class="field">
            <label for="code">Código</label>
            <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code"
                   inputmode="numeric" maxlength="7" placeholder="123456" class="code-input">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    <form method="POST" action="login-2fa.php" class="auth-form" data-submit-label="Enviando…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="action" value="resend">
        <button type="submit" class="btn btn-ghost btn-block">Reenviar código</button>
    </form>

    <p class="auth-foot"><a href="login.php">Voltar para o login</a></p>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
