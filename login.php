<?php
// ============================================================
// login.php — Autenticação de Usuário
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/database.php';

requireGuest(); // Redireciona se já logado

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email = trim($_POST['email'] ?? '');
    $senha = $_POST['senha']      ?? '';

    // ── Validação mínima antes de bater no banco ────────────
    if (empty($email) || empty($senha)) {
        $error = 'Preencha e-mail e senha.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Formato de e-mail inválido.';
    } else {

        $pdo  = Database::getInstance();

        // Busca o usuário pelo e-mail
        // NUNCA retorne a senha em SELECT * — seja explícito
        $stmt = $pdo->prepare(
            'SELECT id, nome, email, senha_hash
             FROM usuarios
             WHERE email = ?
             LIMIT 1'
        );
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        // ── password_verify: timing-safe comparison ─────────
        // Mesmo que o usuário não exista, verificamos um hash falso
        // para evitar timing attacks (inferir se e-mail existe)
        $fakeHash = '$argon2id$v=19$m=65536,t=4,p=1$fakesalt1234567890ab$fakehash1234567890abcdefghijklmno';
        $hashToCheck = $user ? $user['senha_hash'] : $fakeHash;

        if ($user && password_verify($senha, $hashToCheck)) {

            // ✅ Login bem-sucedido
            // Regenera ID de sessão: previne session fixation attack
            session_regenerate_id(true);

            $_SESSION['user_id']    = $user['id'];
            $_SESSION['user_nome']  = $user['nome'];
            $_SESSION['user_email'] = $user['email'];

            // Verifica se o hash precisa de upgrade (algoritmo mais novo)
            if (password_needs_rehash($user['senha_hash'], PASSWORD_ARGON2ID)) {
                $novoHash = password_hash($senha, PASSWORD_ARGON2ID);
                $upd = $pdo->prepare('UPDATE usuarios SET senha_hash = ? WHERE id = ?');
                $upd->execute([$novoHash, $user['id']]);
            }

            // Redireciona para a página solicitada ou dashboard
            $next = filter_input(INPUT_GET, 'next', FILTER_SANITIZE_URL) ?? '';
            $safe = (str_starts_with($next, '/bet-tracker/') && !str_contains($next, '..'))
                ? $next
                : 'index.php';

            header("Location: $safe");
            exit;

        } else {
            // Mensagem genérica: não revela se e-mail existe
            $error = 'E-mail ou senha incorretos.';
        }
    }
}

$welcomeMsg = isset($_GET['welcome']) ? 'Conta criada com sucesso! Bem-vindo 🎉' : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Entrar — BetTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-0: #08090c; --bg-1: #10121a; --bg-2: #181c28; --bg-3: #1f2535;
            --border: rgba(255,255,255,0.07); --border-focus: rgba(0,229,160,0.5);
            --text-1: #f0f2f8; --text-2: #8b95b0; --text-3: #555f7a;
            --accent: #00e5a0; --accent-dim: rgba(0,229,160,0.1);
            --red: #ff4b6e; --red-dim: rgba(255,75,110,0.12);
            --radius-lg: 20px; --font: 'Syne', sans-serif; --mono: 'DM Mono', monospace;
        }
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background: var(--bg-0); color: var(--text-1); font-family: var(--font);
            min-height: 100vh; display: flex; align-items: center; justify-content: center;
            padding: 20px;
            background-image:
                radial-gradient(ellipse 60% 50% at 20% 20%, rgba(0,229,160,0.06), transparent),
                radial-gradient(ellipse 50% 40% at 80% 80%, rgba(74,158,255,0.04), transparent);
        }
        .wrapper { width: 100%; max-width: 420px; }
        .card {
            background: var(--bg-1); border: 1px solid var(--border);
            border-radius: var(--radius-lg); padding: 40px;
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
        .form-group { display: flex; flex-direction: column; gap: 6px; margin-bottom: 16px; }
        label { font-size: .7rem; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; color: var(--text-3); }
        input {
            background: var(--bg-3); border: 1px solid var(--border);
            border-radius: 9px; color: var(--text-1); font-family: var(--mono);
            font-size: .9rem; padding: 12px 14px; outline: none;
            transition: border-color .2s, box-shadow .2s; width: 100%;
        }
        input:focus { border-color: var(--border-focus); box-shadow: 0 0 0 3px var(--accent-dim); }
        .password-wrapper { position: relative; }
        .password-wrapper input { padding-right: 44px; }
        .toggle-pass {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; color: var(--text-3);
            font-size: 1rem; transition: color .2s;
        }
        .toggle-pass:hover { color: var(--text-1); }
        .alert {
            border-radius: 9px; padding: 12px 16px; font-size: .82rem;
            font-family: var(--mono); margin-bottom: 20px;
        }
        .alert-error { background: var(--red-dim); border: 1px solid rgba(255,75,110,.25); color: var(--red); }
        .alert-success { background: rgba(0,229,160,.1); border: 1px solid rgba(0,229,160,.25); color: var(--accent); }
        .divider { height: 1px; background: var(--border); margin: 20px 0; }
        .btn {
            width: 100%; padding: 13px; background: var(--accent); color: #000;
            border: none; border-radius: 9px; font-family: var(--font); font-size: .95rem;
            font-weight: 800; cursor: pointer; transition: all .2s;
        }
        .btn:hover { background: #00ffb3; transform: translateY(-1px); }
        .btn:disabled { opacity: .5; cursor: not-allowed; transform: none; }
        .register-link { text-align: center; margin-top: 20px; font-size: .82rem; color: var(--text-3); }
        .register-link a { color: var(--accent); text-decoration: none; font-weight: 700; }
        .register-link a:hover { text-decoration: underline; }
        .demo-box {
            background: var(--bg-3); border: 1px dashed rgba(255,255,255,.1);
            border-radius: 9px; padding: 12px 14px; margin-bottom: 20px;
            font-size: .75rem; color: var(--text-3); font-family: var(--mono);
        }
        .demo-box strong { color: var(--text-2); }
    </style>
</head>
<body>
<div class="wrapper">
    <div class="card">
        <div class="logo">
            <div class="logo-icon">📊</div>
            <div class="logo-text">Bet<span>Tracker</span></div>
        </div>

        <h1>Bem-vindo de volta</h1>
        <p class="subtitle">Entre para ver seu dashboard.</p>

        <?php if ($welcomeMsg): ?>
            <div class="alert alert-success">✅ <?= htmlspecialchars($welcomeMsg) ?></div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">⚠ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="demo-box">
            <strong>Demo:</strong> Crie sua conta em <a href="register.php" style="color:var(--accent)">register.php</a>
        </div>

        <form method="POST" action="" id="login-form" novalidate>

            <div class="form-group">
                <label for="email">E-mail</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES) ?>"
                       placeholder="seu@email.com" autocomplete="email" autofocus>
            </div>

            <div class="form-group">
                <label for="senha">Senha</label>
                <div class="password-wrapper">
                    <input type="password" id="senha" name="senha"
                           placeholder="••••••••" autocomplete="current-password">
                    <button type="button" class="toggle-pass" onclick="togglePassword()" title="Mostrar/ocultar senha">
                        👁
                    </button>
                </div>
            </div>

            <div class="divider"></div>

            <button type="submit" class="btn" id="submit-btn">
                Entrar →
            </button>
        </form>

        <div class="register-link">
            Não tem conta? <a href="register.php">Criar conta grátis</a>
        </div>
    </div>
</div>

<script>
function togglePassword() {
    const input = document.getElementById('senha');
    input.type = input.type === 'password' ? 'text' : 'password';
}
document.getElementById('login-form').addEventListener('submit', function() {
    const btn = document.getElementById('submit-btn');
    btn.disabled = true;
    btn.textContent = 'Entrando...';
});
</script>
</body>
</html>
