<?php
// ============================================================
// register.php — Cadastro de Novo Usuário
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

requireGuest(); // Se já logado, vai para o dashboard

$errors  = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ── 1. Coleta e sanitização básica ──────────────────────
    $nome   = trim($_POST['nome']   ?? '');
    $email  = trim($_POST['email']  ?? '');
    $senha  = $_POST['senha']       ?? '';
    $senha2 = $_POST['senha2']      ?? '';
    $banca  = (float)($_POST['banca_inicial'] ?? 1000);

    // ── 2. Validações (ordem: campos → formato → regras) ────
    if (empty($nome)) {
        $errors['nome'] = 'Nome é obrigatório.';
    } elseif (mb_strlen($nome) < 2) {
        $errors['nome'] = 'Nome deve ter ao menos 2 caracteres.';
    }

    if (empty($email)) {
        $errors['email'] = 'E-mail é obrigatório.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Formato de e-mail inválido.';
    }

    if (empty($senha)) {
        $errors['senha'] = 'Senha é obrigatória.';
    } elseif (mb_strlen($senha) < 8) {
        $errors['senha'] = 'A senha deve ter ao menos 8 caracteres.';
    } elseif (!preg_match('/[A-Z]/', $senha) || !preg_match('/[0-9]/', $senha)) {
        $errors['senha'] = 'A senha deve conter ao menos 1 letra maiúscula e 1 número.';
    }

    if ($senha !== $senha2) {
        $errors['senha2'] = 'As senhas não coincidem.';
    }

    if ($banca <= 0) {
        $errors['banca'] = 'Banca inicial deve ser maior que zero.';
    }

    // ── 3. Verificar duplicidade de e-mail ──────────────────
    if (empty($errors)) {
        $pdo  = Database::getInstance();
        $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);

        if ($stmt->fetch()) {
            $errors['email'] = 'Este e-mail já está cadastrado.';
        }
    }

    // ── 4. Persistir usuário ─────────────────────────────────
    if (empty($errors)) {
        // ARGON2ID: mais seguro que bcrypt para ataques GPU
        $hash = password_hash($senha, PASSWORD_ARGON2ID, [
            'memory_cost' => 65536,  // 64MB de RAM por hash
            'time_cost'   => 4,      // 4 iterações
            'threads'     => 1,
        ]);

        $stmt = $pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, banca_inicial)
             VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([
            htmlspecialchars($nome, ENT_QUOTES, 'UTF-8'),
            $email,
            $hash,
            $banca,
        ]);

        // Login automático após registro
        $userId = (int)$pdo->lastInsertId();
        session_regenerate_id(true); // Anti session-fixation
        $_SESSION['user_id']    = $userId;
        $_SESSION['user_nome']  = $nome;
        $_SESSION['user_email'] = $email;

        header('Location: index.php?welcome=1');
        exit;
    }
}

// ── Helpers para manter valores no formulário após erro ─────
function old(string $key, string $default = ''): string
{
    $val = $_POST[$key] ?? $default;
    return htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
}

function errClass(string $key): string
{
    global $errors;
    return isset($errors[$key]) ? 'input-error' : '';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Criar Conta — BetTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-0: #08090c; --bg-1: #10121a; --bg-2: #181c28; --bg-3: #1f2535;
            --border: rgba(255,255,255,0.07); --border-focus: rgba(0,229,160,0.5);
            --text-1: #f0f2f8; --text-2: #8b95b0; --text-3: #555f7a;
            --accent: #00e5a0; --accent-dim: rgba(0,229,160,0.1);
            --red: #ff4b6e; --red-dim: rgba(255,75,110,0.12);
            --radius: 12px; --radius-lg: 20px;
            --font: 'Syne', sans-serif; --mono: 'DM Mono', monospace;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg-0); color: var(--text-1); font-family: var(--font);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 20px;
            background-image: radial-gradient(ellipse 70% 50% at 80% 10%, rgba(0,229,160,0.05), transparent),
                              radial-gradient(ellipse 50% 40% at 10% 90%, rgba(74,158,255,0.04), transparent);
        }
        .card {
            background: var(--bg-1); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 40px; width: 100%; max-width: 460px;
            animation: slideUp .35s cubic-bezier(.4,0,.2,1);
        }
        @keyframes slideUp {
            from { opacity: 0; transform: translateY(16px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .logo { display: flex; align-items: center; gap: 10px; margin-bottom: 32px; }
        .logo-icon {
            width: 36px; height: 36px; background: linear-gradient(135deg, var(--accent), #00b37a);
            border-radius: 9px; display: grid; place-items: center; font-size: 17px;
        }
        .logo-text { font-size: 1.05rem; font-weight: 800; letter-spacing: -.02em; }
        .logo-text span { color: var(--accent); }
        h1 { font-size: 1.5rem; font-weight: 800; letter-spacing: -.03em; margin-bottom: 6px; }
        .subtitle { font-size: .85rem; color: var(--text-2); margin-bottom: 28px; }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 14px; }
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 14px; }
        label { font-size: .7rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--text-3); }
        input {
            background: var(--bg-3); border: 1px solid var(--border);
            border-radius: 9px; color: var(--text-1); font-family: var(--mono);
            font-size: .9rem; padding: 11px 14px; outline: none;
            transition: border-color .2s, box-shadow .2s;
        }
        input:focus { border-color: var(--border-focus); box-shadow: 0 0 0 3px var(--accent-dim); }
        input.input-error { border-color: var(--red); }
        input.input-error:focus { box-shadow: 0 0 0 3px var(--red-dim); }
        .field-error { font-size: .72rem; color: var(--red); font-family: var(--mono); margin-top: 2px; }

        .password-hint {
            font-size: .7rem; color: var(--text-3); font-family: var(--mono);
            margin-top: 4px; line-height: 1.5;
        }
        .strength-bar { height: 3px; border-radius: 2px; background: var(--bg-3); margin-top: 8px; overflow: hidden; }
        .strength-fill { height: 100%; width: 0%; transition: width .3s, background .3s; border-radius: 2px; }

        .divider { height: 1px; background: var(--border); margin: 20px 0; }

        .btn {
            width: 100%; padding: 13px; background: var(--accent); color: #000;
            border: none; border-radius: 9px; font-family: var(--font); font-size: .95rem;
            font-weight: 800; cursor: pointer; transition: all .2s;
        }
        .btn:hover { background: #00ffb3; transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }
        .btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }

        .login-link {
            text-align: center; margin-top: 20px; font-size: .82rem; color: var(--text-3);
        }
        .login-link a { color: var(--accent); text-decoration: none; font-weight: 700; }
        .login-link a:hover { text-decoration: underline; }

        .alert {
            background: var(--red-dim); border: 1px solid rgba(255,75,110,.25);
            border-radius: 9px; padding: 12px 16px; font-size: .82rem;
            color: var(--red); margin-bottom: 20px; font-family: var(--mono);
        }
        @media (max-width: 480px) { .form-row { grid-template-columns: 1fr; } .card { padding: 28px 24px; } }
    </style>
</head>
<body>
<div class="card">
    <div class="logo">
        <div class="logo-icon">📊</div>
        <div class="logo-text">Bet<span>Tracker</span></div>
    </div>

    <h1>Criar sua conta</h1>
    <p class="subtitle">Comece a rastrear suas apostas gratuitamente.</p>

    <?php if (!empty($errors) && !isset($errors['nome']) && !isset($errors['email']) && !isset($errors['senha']) && !isset($errors['senha2'])): ?>
        <div class="alert">Ocorreu um erro. Verifique os campos abaixo.</div>
    <?php endif; ?>

    <form method="POST" action="" id="register-form" novalidate>

        <div class="form-group">
            <label for="nome">Nome completo</label>
            <input type="text" id="nome" name="nome"
                   value="<?= old('nome') ?>"
                   class="<?= errClass('nome') ?>"
                   placeholder="João Silva" autocomplete="name">
            <?php if (isset($errors['nome'])): ?>
                <span class="field-error">⚠ <?= htmlspecialchars($errors['nome']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="email">E-mail</label>
            <input type="email" id="email" name="email"
                   value="<?= old('email') ?>"
                   class="<?= errClass('email') ?>"
                   placeholder="joao@email.com" autocomplete="email">
            <?php if (isset($errors['email'])): ?>
                <span class="field-error">⚠ <?= htmlspecialchars($errors['email']) ?></span>
            <?php endif; ?>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="senha">Senha</label>
                <input type="password" id="senha" name="senha"
                       class="<?= errClass('senha') ?>"
                       placeholder="••••••••" autocomplete="new-password"
                       oninput="checkStrength(this.value)">
                <div class="strength-bar"><div class="strength-fill" id="strength-fill"></div></div>
                <?php if (isset($errors['senha'])): ?>
                    <span class="field-error">⚠ <?= htmlspecialchars($errors['senha']) ?></span>
                <?php else: ?>
                    <span class="password-hint">Mín. 8 chars, 1 maiúscula, 1 número</span>
                <?php endif; ?>
            </div>
            <div class="form-group">
                <label for="senha2">Confirmar senha</label>
                <input type="password" id="senha2" name="senha2"
                       class="<?= errClass('senha2') ?>"
                       placeholder="••••••••" autocomplete="new-password">
                <?php if (isset($errors['senha2'])): ?>
                    <span class="field-error">⚠ <?= htmlspecialchars($errors['senha2']) ?></span>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label for="banca_inicial">Banca inicial (R$)</label>
            <input type="number" id="banca_inicial" name="banca_inicial"
                   value="<?= old('banca_inicial', '1000') ?>"
                   class="<?= errClass('banca') ?>"
                   step="0.01" min="1" placeholder="1000.00">
            <?php if (isset($errors['banca'])): ?>
                <span class="field-error">⚠ <?= htmlspecialchars($errors['banca']) ?></span>
            <?php endif; ?>
        </div>

        <div class="divider"></div>

        <button type="submit" class="btn" id="submit-btn">
            Criar conta grátis →
        </button>
    </form>

    <div class="login-link">
        Já tem uma conta? <a href="login.php">Entrar</a>
    </div>
</div>

<script>
// ── Indicador de força da senha ──────────────────────────────
function checkStrength(val) {
    let score = 0;
    if (val.length >= 8)           score++;
    if (val.length >= 12)          score++;
    if (/[A-Z]/.test(val))         score++;
    if (/[0-9]/.test(val))         score++;
    if (/[^A-Za-z0-9]/.test(val))  score++;

    const fill   = document.getElementById('strength-fill');
    const colors = ['#ff4b6e','#ff8c42','#f5c842','#00e5a0','#00e5a0'];
    const widths  = ['20%','40%','60%','80%','100%'];

    fill.style.width      = val ? widths[score - 1] || '10%' : '0%';
    fill.style.background = val ? colors[score - 1] || '#ff4b6e' : 'transparent';
}

// ── Previne duplo submit ─────────────────────────────────────
document.getElementById('register-form').addEventListener('submit', function() {
    const btn = document.getElementById('submit-btn');
    btn.disabled     = true;
    btn.textContent  = 'Criando conta...';
});
</script>
</body>
</html>
