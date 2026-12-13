<?php
// ============================================================
// tools/test-mail.php — Envia um e-mail de teste com o SMTP de config/env.php
// Uso (terminal):  C:\xampp\app\php\php.exe tools\test-mail.php destino@exemplo.com
// ============================================================

declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }

require __DIR__ . '/../config/mailer.php';

$to = $argv[1] ?? '';
if (!filter_var($to, FILTER_VALIDATE_EMAIL)) exit("Uso: php tools/test-mail.php destino@exemplo.com\n");
if (config('SMTP_HOST') === '') exit("SMTP não configurado: preencha SMTP_USER e SMTP_PASS em config/env.php\n");

ini_set('log_errors', '1');
ini_set('error_log', 'php://stderr'); // mostra o motivo exato se o Gmail recusar

echo 'Enviando via ' . config('SMTP_HOST') . ':' . config('SMTP_PORT') . ' (login ' . config('SMTP_USER') . ')'
    . ', remetente ' . (config('MAIL_FROM') ?: config('SMTP_USER')) . " → $to ...\n";
$ok = sendMail($to, 'Teste de e-mail — BetTracker', "Se você recebeu esta mensagem, o SMTP do BetTracker está funcionando.\n");
echo $ok ? "OK: enviado. Confira a caixa de entrada (e o spam).\n" : "FALHOU: veja o erro acima.\n";
exit($ok ? 0 : 1);
