<?php
// ============================================================
// login-2fa.php — Segunda etapa do login: código do aplicativo ou de recuperação
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/totp.php';

requireGuest();

const TWOFA_TTL       = 300; // a etapa vale 5 min depois da senha
const TWOFA_MAX_TRIES = 5;

$pending = $_SESSION['2fa_pending'] ?? null;
if (!$pending || time() - $pending['at'] > TWOFA_TTL || $pending['tries'] >= TWOFA_MAX_TRIES) {
    unset($_SESSION['2fa_pending']);
    header('Location: login.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code = trim((string)($_POST['code'] ?? ''));

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $error = 'Sessão expirada. Tente novamente.';
    } elseif (count(recentAttempts('2fa', 900)) >= 10) {
        $error = 'Muitas tentativas. Aguarde 15 minutos.';
    } else {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id, nome, email, senha_hash, avatar, email_verified_at, totp_secret, totp_last_step, totp_recovery
                               FROM usuarios WHERE id = ?');
        $stmt->execute([$pending['id']]);
        $user = $stmt->fetch();

        $ok = false;
        if ($user && $user['totp_secret']) {
            $lastStep = $user['totp_last_step'] !== null ? (int)$user['totp_last_step'] : null;
            if ($step = totpVerify($user['totp_secret'], $code, $lastStep)) {
                $pdo->prepare('UPDATE usuarios SET totp_last_step = ? WHERE id = ?')->execute([$step, $user['id']]);
                $ok = true;
            } else {
                // Código de recuperação: uso único, removido da lista ao ser aceito
                $hashes = json_decode((string)$user['totp_recovery'], true) ?: [];
                $idx = array_search(recoveryHash($code), $hashes, true);
                if (strlen(recoveryNormalize($code)) === 10 && $idx !== false) {
                    unset($hashes[$idx]);
                    $pdo->prepare('UPDATE usuarios SET totp_recovery = ? WHERE id = ?')
                        ->execute([json_encode(array_values($hashes)), $user['id']]);
                    $ok = true;
                }
            }
        }

        if ($ok) {
            clearAttempts('2fa');
            loginUser($user);
            header('Location: index.php');
            exit;
        }

        recordAttempt('2fa', 900);
        $_SESSION['2fa_pending']['tries']++;
        $left  = TWOFA_MAX_TRIES - $_SESSION['2fa_pending']['tries'];
        $error = $left > 0 ? "Código inválido. Restam $left tentativas." : 'Código inválido.';
        if ($left <= 0) {
            unset($_SESSION['2fa_pending']);
            header('Location: login.php');
            exit;
        }
    }
}

$title = 'Verificação em duas etapas';
require __DIR__ . '/partials/auth_head.php';
?>
    <h1 class="auth-title">Só mais<br><em>um passo.</em></h1>
    <p class="auth-sub">Digite o código de 6 dígitos do seu aplicativo autenticador. Perdeu o celular? Use um dos códigos de recuperação.</p>

    <?php if ($error): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="login-2fa.php" class="auth-form" novalidate data-submit-label="Verificando…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">
        <div class="field">
            <label for="code">Código</label>
            <input type="text" id="code" name="code" required autofocus autocomplete="one-time-code"
                   inputmode="text" maxlength="12" placeholder="123456" class="code-input">
        </div>
        <button type="submit" class="btn btn-primary btn-block">Entrar</button>
    </form>

    <p class="auth-foot"><a href="login.php">Voltar para o login</a></p>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
