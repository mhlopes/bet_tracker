<?php
// ============================================================
// logout.php — Encerra a sessão no servidor e apaga o cookie.
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$_SESSION = [];
$params = session_get_cookie_params();
unset($params['lifetime']);
setcookie(session_name(), '', ['expires' => 1] + $params); // mesmo path/samesite do cookie original
session_destroy();

header('Location: login.php');
exit;
