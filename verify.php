<?php
// ============================================================
// verify.php — Link do e-mail de confirmação (cadastro ou troca de e-mail)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$token = (string)($_GET['token'] ?? '');
$pdo   = Database::getInstance();
$ok    = false;
$error = 'Este link é inválido, já foi usado ou expirou.';

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = $pdo->prepare('SELECT usuario_id, email FROM email_tokens WHERE token_hash = ? AND expires_at > NOW()');
    $stmt->execute([hash('sha256', $token)]);
    if ($t = $stmt->fetch()) {
        try {
            $pdo->beginTransaction();
            // Grava o endereço confirmado (igual ao atual no cadastro; o novo na troca de e-mail)
            $pdo->prepare('UPDATE usuarios SET email = ?, email_verified_at = NOW() WHERE id = ?')
                ->execute([$t['email'], $t['usuario_id']]);
            $pdo->prepare('DELETE FROM email_tokens WHERE usuario_id = ?')->execute([$t['usuario_id']]);
            $pdo->prepare('DELETE FROM password_resets WHERE usuario_id = ?')->execute([$t['usuario_id']]); // links do e-mail antigo
            $pdo->commit();
            $ok = true;
        } catch (PDOException $e) {
            $pdo->rollBack();
            if ($e->errorInfo[1] !== 1062) throw $e;
            $error = 'Este e-mail passou a ser usado por outra conta. Peça a troca novamente com outro endereço.';
        }
    }
}

$title = 'Confirmação de e-mail';
require __DIR__ . '/partials/auth_head.php';
?>
<?php if ($ok): ?>
    <h1 class="auth-title">E-mail<br><em>confirmado.</em></h1>
    <p class="auth-sub">Tudo certo: <strong><?= htmlspecialchars($t['email']) ?></strong> agora é o e-mail da sua conta.</p>
    <a class="btn btn-primary btn-block" href="<?= isAuthenticated() ? 'index.php' : 'login.php' ?>">Continuar</a>
<?php else: ?>
    <h1 class="auth-title">Link<br><em>inválido.</em></h1>
    <p class="auth-sub"><?= htmlspecialchars($error) ?> Você pode pedir um novo link no seu perfil.</p>
    <a class="btn btn-primary btn-block" href="<?= isAuthenticated() ? 'index.php#perfil' : 'login.php' ?>">Continuar</a>
<?php endif; ?>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
