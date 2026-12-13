<?php
// ============================================================
// forgot.php — Pede o link de redefinição de senha por e-mail
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/mailer.php';

requireGuest();

const RESET_TTL_MIN = 60;

$sent  = false;
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string)($_POST['email'] ?? ''));

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif (count(recentAttempts('forgot', 3600)) >= 5) {
        $error = 'Muitas solicitações. Tente novamente mais tarde.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Informe um e-mail válido.';
    } else {
        recordAttempt('forgot', 3600);
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, nome, email FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        $base = rtrim(config('APP_URL'), '/');

        if ($user && $base === '') {
            error_log('[bet-tracker] APP_URL não configurado: link de redefinição não enviado');
        } elseif ($user) {
            $token = bin2hex(random_bytes(32));
            $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$user['id']]); // só o link mais novo vale
            $pdo->prepare('INSERT INTO password_resets (usuario_id, token_hash, expires_at)
                           VALUES (?, ?, NOW() + INTERVAL ' . RESET_TTL_MIN . ' MINUTE)')
                ->execute([$user['id'], hash('sha256', $token)]);

            $nome = html_entity_decode(explode(' ', $user['nome'])[0], ENT_QUOTES, 'UTF-8');
            sendMail($user['email'], 'Redefinir sua senha — BetTracker',
                "Olá, $nome.\n\n"
                . "Recebemos um pedido para redefinir a senha da sua conta no BetTracker.\n"
                . "Abra o link abaixo para criar uma nova senha (válido por " . RESET_TTL_MIN . " minutos, uso único):\n\n"
                . "$base/reset.php?token=$token\n\n"
                . "Se não foi você, ignore este e-mail: sua senha continua a mesma.\n");
        }
        // Mesma resposta exista ou não a conta: não revela quem é cliente
        $sent = true;
    }
}

$title = 'Recuperar senha';
require __DIR__ . '/partials/auth_head.php';
?>
    <h1 class="auth-title">Esqueceu<br><em>a senha?</em></h1>

    <?php if ($sent): ?>
        <p class="auth-sub">Se existir uma conta com esse e-mail, enviamos um link para criar uma nova senha. Ele vale por <?= RESET_TTL_MIN ?> minutos.</p>
        <div class="alert alert-success" role="status">Confira sua caixa de entrada e a pasta de spam.</div>
    <?php else: ?>
        <p class="auth-sub">Informe o e-mail da conta. Enviaremos um link para você criar uma nova senha.</p>

        <?php if ($error): ?>
            <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="forgot.php" class="auth-form" novalidate data-submit-label="Enviando…">
            <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
            <div class="field">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email" required autofocus autocomplete="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>" placeholder="voce@email.com">
            </div>
            <button type="submit" class="btn btn-primary btn-block">Enviar link</button>
        </form>
    <?php endif; ?>

    <p class="auth-foot">Lembrou? <a href="login.php">Voltar para o login</a></p>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
