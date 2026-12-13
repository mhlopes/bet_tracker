<?php
// ============================================================
// reset.php — Link do e-mail: valida o token e define a nova senha
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/account.php';

$token = (string)($_POST['token'] ?? $_GET['token'] ?? '');
$pdo   = Database::getInstance();
$reset = false;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare(
        'SELECT r.id AS reset_id, u.id, u.nome, u.email, u.avatar, u.email_verified_at, u.totp_secret
         FROM password_resets r JOIN usuarios u ON u.id = r.usuario_id
         WHERE r.token_hash = ? AND r.expires_at > NOW()'
    );
    $stmt->execute([hash('sha256', $token)]);
    $reset = $stmt->fetch();
}

$error = '';

if ($reset && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $senha  = (string)($_POST['senha'] ?? '');
    $senha2 = (string)($_POST['senha2'] ?? '');

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif ($msg = passwordError($senha)) {
        $error = $msg;
    } elseif ($senha !== $senha2) {
        $error = 'As senhas não coincidem.';
    } else {
        $hash = password_hash($senha, PASSWORD_ARGON2ID);
        $pdo->beginTransaction();
        $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?')->execute([$hash, $reset['id']]);
        // Uso único: apaga este e qualquer outro link pendente da conta
        $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$reset['id']]);
        $pdo->prepare('DELETE FROM email_tokens WHERE usuario_id = ?')->execute([$reset['id']]); // cancela troca de e-mail pendente
        $pdo->commit();

        clearAttempts('login');
        notifyPasswordChanged($reset['email'], $reset['nome']);
        // Com 2FA ativo, o link do e-mail não basta para entrar: precisa do código do aplicativo
        if ($reset['totp_secret']) {
            $_SESSION = ['csrf' => bin2hex(random_bytes(32))];
            session_regenerate_id(true);
            header('Location: login.php?reset=1');
            exit;
        }
        loginUser([...$reset, 'senha_hash' => $hash]); // sessões antigas caem pela troca de senha (pwd_sig)
        header('Location: index.php?senha=1');
        exit;
    }
}

$title = 'Nova senha';
require __DIR__ . '/partials/auth_head.php';
?>
<?php if (!$reset): ?>
    <h1 class="auth-title">Link<br><em>expirado.</em></h1>
    <p class="auth-sub">Este link é inválido, já foi usado ou passou de 60 minutos. Peça um novo.</p>
    <a class="btn btn-primary btn-block" href="forgot.php">Pedir novo link</a>
    <p class="auth-foot"><a href="login.php">Voltar para o login</a></p>
<?php else: ?>
    <h1 class="auth-title">Crie uma<br><em>nova senha.</em></h1>
    <p class="auth-sub">Conta: <strong><?= htmlspecialchars($reset['email']) ?></strong></p>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="reset.php" class="auth-form" novalidate data-submit-label="Salvando…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <input type="hidden" name="token" value="<?= $token /* validado: só hex */ ?>">
        <div class="field">
            <label for="senha">Nova senha</label>
            <div class="input-affix">
                <input type="password" id="senha" name="senha" required autofocus autocomplete="new-password" data-strength="strength-fill">
                <button type="button" class="affix-btn" data-toggle-password="senha" aria-label="Mostrar senha">
                    <svg class="icon"><use href="assets/icons.svg#eye"/></svg>
                </button>
            </div>
            <div class="strength" aria-hidden="true"><div class="strength-fill" id="strength-fill"></div></div>
            <span class="field-hint">8+ caracteres, 1 maiúscula, 1 número</span>
        </div>
        <div class="field">
            <label for="senha2">Confirmar nova senha</label>
            <input type="password" id="senha2" name="senha2" required autocomplete="new-password">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Salvar e entrar</button>
    </form>
<?php endif; ?>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
