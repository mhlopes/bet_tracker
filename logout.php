<?php
// ============================================================
// logout.php — Encerramento Seguro de Sessão
// Destrói TODOS os dados de sessão e invalida o cookie.
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

// ── 1. Limpa o array de sessão ───────────────────────────────
$_SESSION = [];

// ── 2. Invalida o cookie de sessão no navegador ──────────────
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,      // Data no passado: força remoção
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// ── 3. Destrói a sessão no servidor ─────────────────────────
session_destroy();

// ── 4. Redireciona para o login ──────────────────────────────
header('Location: login.php');
exit;
