<?php
// Modelo de config/env.php — copie para config/env.php e preencha. (env.php NÃO vai para o Git)
$smtp = [
    'SMTP_HOST' => 'smtp-relay.brevo.com',
    'SMTP_PORT' => '587',
    'SMTP_USER' => '',          // vazio = e-mails vão para storage/mail.log
    'SMTP_PASS' => '',
    'MAIL_FROM' => '',          // remetente verificado no provedor
];
if ($smtp['SMTP_USER'] === '') $smtp['SMTP_HOST'] = '';

if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $_SERVER['HTTP_HOST'] ?? '')) {
    return $smtp + [
        'DB_HOST' => '127.0.0.1', 'DB_NAME' => 'bet_tracker', 'DB_USER' => 'root', 'DB_PASS' => '',
        'APP_URL' => 'http://localhost/bet-tracker-mod',
    ];
}
return $smtp + [
    'DB_HOST' => '', 'DB_NAME' => '', 'DB_USER' => '', 'DB_PASS' => '',
    'APP_URL' => '',            // ex.: https://seusite.infinityfreeapp.com
];
