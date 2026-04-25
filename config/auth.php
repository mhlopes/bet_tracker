<?php
// ============================================================
// config/auth.php — Middleware de Autenticação
//
// COMO USAR: inclua esta linha no TOPO de qualquer arquivo
// que precise de sessão ativa:
//   require_once __DIR__ . '/../config/auth.php';
//
// Para APIs JSON, passe true:
//   require_once __DIR__ . '/../config/auth.php'; // (detecta automaticamente)
// ============================================================

declare(strict_types=1);

// ── Configuração segura do cookie de sessão ─────────────────
// Deve ser feita ANTES de session_start()
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,            // Expira ao fechar o navegador
        'path'     => '/',
        'domain'   => '',           // Domínio atual
        'secure'   => false,        // true em produção com HTTPS
        'httponly' => true,         // JS não acessa o cookie (anti-XSS)
        'samesite' => 'Strict',     // Previne CSRF
    ]);
    session_start();
}

// ── Detecção automática: API (JSON) ou página HTML ──────────
function isApiRequest(): bool
{
    // Detecta chamadas às APIs pela URL ou cabeçalho Accept
    return (
        str_contains($_SERVER['REQUEST_URI'] ?? '', '/api/') ||
        str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
    );
}

// ── Verifica se o usuário está autenticado ──────────────────
function isAuthenticated(): bool
{
    return !empty($_SESSION['user_id']) && !empty($_SESSION['user_email']);
}

// ── Retorna o ID do usuário logado (seguro) ─────────────────
function currentUserId(): int
{
    return (int)($_SESSION['user_id'] ?? 0);
}

// ── Retorna dados do usuário logado ─────────────────────────
function currentUser(): array
{
    return [
        'id'    => (int)($_SESSION['user_id']    ?? 0),
        'nome'  => $_SESSION['user_nome']  ?? '',
        'email' => $_SESSION['user_email'] ?? '',
    ];
}

// ── Guarda da rota: redireciona se não autenticado ──────────
function requireAuth(): void
{
    if (!isAuthenticated()) {
        if (isApiRequest()) {
            // APIs retornam JSON 401
            header('Content-Type: application/json; charset=UTF-8');
            http_response_code(401);
            echo json_encode(['error' => 'Não autorizado. Faça login.', 'redirect' => 'login.php']);
            exit;
        }
        // Páginas HTML redirecionam para o login
        header('Location: login.php?next=' . urlencode($_SERVER['REQUEST_URI']));
        exit;
    }
}

// ── Guarda inversa: redireciona se JÁ estiver logado ────────
// (evita que usuário logado acesse /login ou /register)
function requireGuest(): void
{
    if (isAuthenticated()) {
        header('Location: index.php');
        exit;
    }
}
