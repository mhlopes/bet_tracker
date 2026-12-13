<?php
// ============================================================
// register.php — Cadastro de Novo Usuário
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/account.php';

requireGuest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nome   = trim((string)($_POST['nome'] ?? ''));
    $email  = trim((string)($_POST['email'] ?? ''));
    $senha  = (string)($_POST['senha'] ?? '');
    $senha2 = (string)($_POST['senha2'] ?? '');
    $banca  = filter_var($_POST['banca_inicial'] ?? '', FILTER_VALIDATE_FLOAT);

    if (!csrfValid($_POST['csrf'] ?? null)) {
        $errors['form'] = 'Sessão expirada. Tente novamente.';
    }

    $len = mb_strlen($nome);
    if (!mb_check_encoding($nome, "UTF-8") || $len < 2 || $len > 100) $errors['nome'] = 'Nome deve ter entre 2 e 100 caracteres.';

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
        $errors['email'] = 'Informe um e-mail válido.';
    }

    if ($msg = passwordError($senha)) $errors['senha'] = $msg;
    if ($senha !== $senha2) $errors['senha2'] = 'As senhas não coincidem.';

    if ($banca === false || $banca <= 0 || $banca > 99999999) {
        $errors['banca'] = 'Banca inicial deve ser maior que zero.';
    }

    if (($_POST['termos'] ?? '') !== '1') {
        $errors['termos'] = 'Para criar a conta, aceite os Termos de Uso e a Política de Privacidade.';
    }

    // A checagem de e-mail duplicado revela quem tem conta: limita por IP para impedir varredura em massa
    if (!$errors && count(recentAttempts('register', 3600)) >= 10) {
        $errors['form'] = 'Muitas tentativas de cadastro. Tente novamente mais tarde.';
    }

    if (!$errors) {
        recordAttempt('register', 3600);
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare('SELECT 1 FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        if ($stmt->fetch()) $errors['email'] = 'Este e-mail já está cadastrado.';
    }

    if (!$errors) {
        $hash = password_hash($senha, PASSWORD_ARGON2ID);
        try {
            // Guarda quando e qual versão dos termos foi aceita: é a prova do consentimento (LGPD, art. 8º)
            $pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, banca_inicial, termos_aceitos_em, termos_versao) VALUES (?, ?, ?, ?, NOW(), ?)')
                ->execute([$nome, $email, $hash, round($banca, 2), TERMS_VERSION]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] !== 1062) throw $e; // corrida no UNIQUE(email)
            $errors['email'] = 'Este e-mail já está cadastrado.';
        }
        if (!$errors) {
            $uid = (int)$pdo->lastInsertId();
            sendEmailConfirmation($pdo, $uid, $nome, $email, false);
            loginUser(['id' => $uid, 'nome' => $nome, 'email' => $email, 'senha_hash' => $hash, 'email_verified_at' => null]);
            header('Location: index.php?welcome=1');
            exit;
        }
    }
}

function old(string $key, string $default = ''): string
{
    return htmlspecialchars((string)($_POST[$key] ?? $default), ENT_QUOTES, 'UTF-8');
}

function fieldError(array $errors, string $key): string
{
    return isset($errors[$key])
        ? '<span class="field-error" id="err-' . $key . '">' . htmlspecialchars($errors[$key]) . '</span>'
        : '';
}

function invalidAttr(array $errors, string $key): string
{
    return isset($errors[$key]) ? 'aria-invalid="true" aria-describedby="err-' . $key . '"' : '';
}

$contato = config('CONTACT_EMAIL') ?: config('MAIL_FROM');
$title = 'Criar conta';
require __DIR__ . '/partials/auth_head.php';
?>
    <h1 class="auth-title">Cada aposta,<br><em>registrada.</em></h1>
    <p class="auth-sub">Crie sua conta e acompanhe banca, ROI e resultados.</p>

    <?php if (isset($errors['form'])): ?>
        <div class="alert alert-error" role="alert"><?= htmlspecialchars($errors['form']) ?></div>
    <?php endif; ?>

    <form method="POST" action="register.php" class="auth-form" novalidate data-submit-label="Criando conta…">
        <input type="hidden" name="csrf" value="<?= csrfToken() ?>">

        <div class="field">
            <label for="nome">Nome</label>
            <input type="text" id="nome" name="nome" maxlength="100" required value="<?= old('nome') ?>"
                   placeholder="Como devemos te chamar" autocomplete="name" <?= invalidAttr($errors, 'nome') ?>>
            <?= fieldError($errors, 'nome') ?>
        </div>

        <div class="field">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email" maxlength="255" required value="<?= old('email') ?>"
                   placeholder="voce@email.com" autocomplete="email" <?= invalidAttr($errors, 'email') ?>>
            <?= fieldError($errors, 'email') ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha" required autocomplete="new-password"
                       data-strength="strength-fill" <?= invalidAttr($errors, 'senha') ?>>
                <div class="strength" aria-hidden="true"><div class="strength-fill" id="strength-fill"></div></div>
                <?= fieldError($errors, 'senha') ?: '<span class="field-hint">8+ caracteres, 1 maiúscula, 1 número</span>' ?>
            </div>
            <div class="field">
                <label for="senha2">Confirmar senha</label>
                <input type="password" id="senha2" name="senha2" required autocomplete="new-password" <?= invalidAttr($errors, 'senha2') ?>>
                <?= fieldError($errors, 'senha2') ?>
            </div>
        </div>

        <div class="field">
            <label for="banca_inicial">Banca inicial (R$)</label>
            <input type="number" id="banca_inicial" name="banca_inicial" inputmode="decimal"
                   value="<?= old('banca_inicial', '1000') ?>" step="0.01" min="1" required <?= invalidAttr($errors, 'banca') ?>>
            <?= fieldError($errors, 'banca') ?>
        </div>

        <div class="consent<?= isset($errors['termos']) ? ' is-invalid' : '' ?>">
            <input type="checkbox" id="termos" name="termos" value="1" required
                   <?= ($_POST['termos'] ?? '') === '1' ? 'checked' : '' ?> <?= invalidAttr($errors, 'termos') ?>>
            <label for="termos" class="consent-text">
                <strong>Li e aceito os Termos de Uso e a Política de Privacidade</strong>
                <span>Declaro ter 18 anos ou mais e estar ciente de quais dados são tratados e para quê.</span>
            </label>
            <a href="termos.php" target="_blank" class="consent-read" data-open-terms>Ler os termos</a>
        </div>
        <?= fieldError($errors, 'termos') ?>

        <button type="submit" class="btn btn-primary btn-block">Criar conta</button>
    </form>

    <p class="auth-foot">Já tem conta? <a href="login.php">Entrar</a></p>

    <!-- Termos dentro do cadastro: lê sem sair do formulário e aceita com um toque -->
    <dialog id="terms-dialog" class="terms-dialog" aria-labelledby="terms-dialog-title">
        <div class="terms-dialog-head">
            <span id="terms-dialog-title">Termos e privacidade</span>
            <button type="button" class="btn btn-icon" data-close-terms aria-label="Fechar"><svg class="icon"><use href="assets/icons.svg#x"/></svg></button>
        </div>
        <div class="terms-dialog-body">
            <?php require __DIR__ . '/partials/terms_body.php'; ?>
        </div>
        <div class="terms-dialog-foot">
            <button type="button" class="btn btn-ghost" data-close-terms>Agora não</button>
            <button type="button" class="btn btn-primary" data-accept-terms><svg class="icon"><use href="assets/icons.svg#check"/></svg>Li e aceito</button>
        </div>
    </dialog>
<?php require __DIR__ . '/partials/auth_foot.php'; ?>
