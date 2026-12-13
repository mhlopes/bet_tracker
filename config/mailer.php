<?php
// ============================================================
// config/mailer.php — Envio de e-mail (texto puro) via SMTP com TLS + AUTH LOGIN.
// Sem SMTP_HOST configurado, grava a mensagem em storage/mail.log (desenvolvimento).
// O InfinityFree não oferece mail(): use um SMTP externo (Gmail, Brevo, Outlook...).
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config.php';

function sendMail(string $to, string $subject, string $body): bool
{
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) return false; // também barra CR/LF (header injection)

    $from = config('MAIL_FROM') ?: config('SMTP_USER') ?: 'no-reply@localhost';
    $msg = implode("\r\n", [
        "From: BetTracker <$from>",
        "To: <$to>",
        'Subject: =?UTF-8?B?' . base64_encode($subject) . '?=',
        'Date: ' . date(DATE_RFC2822),
        'Message-ID: <' . bin2hex(random_bytes(16)) . '@' . substr(strrchr($from, '@') ?: '@localhost', 1) . '>',
        'MIME-Version: 1.0',
        'Content-Type: text/plain; charset=UTF-8',
        'Content-Transfer-Encoding: base64',
        '',
        rtrim(chunk_split(base64_encode($body))),
    ]);

    // storage/test-mode existe só enquanto tests/run.php roda: nada sai para o SMTP real
    $host = is_file(__DIR__ . '/../storage/test-mode') ? '' : config('SMTP_HOST');
    if ($host === '') {
        $dir = dirname(__DIR__) . '/storage';
        if (!is_dir($dir)) mkdir($dir, 0700, true);
        return (bool)file_put_contents("$dir/mail.log",
            "=== " . date('c') . " → $to\nAssunto: $subject\n\n$body\n\n", FILE_APPEND | LOCK_EX);
    }

    $port = (int)config('SMTP_PORT', '587');
    $sock = @stream_socket_client(($port === 465 ? 'ssl://' : 'tcp://') . "$host:$port", $errno, $err, 15);
    if (!$sock) {
        error_log("[bet-tracker] SMTP conexão: $err ($errno)");
        return false;
    }
    stream_set_timeout($sock, 15);

    // Envia um comando e confere a classe da resposta (2xx, 3xx), lendo respostas multilinha
    $cmd = function (?string $line, int $expect) use ($sock): void {
        if ($line !== null) fwrite($sock, $line . "\r\n");
        do {
            $resp = fgets($sock, 515);
        } while ($resp !== false && ($resp[3] ?? '') === '-');
        if ($resp === false || intdiv((int)$resp, 100) !== intdiv($expect, 100)) {
            throw new RuntimeException('SMTP: ' . trim((string)$resp));
        }
    };

    try {
        $cmd(null, 220);
        $cmd('EHLO bettracker', 250);
        if ($port !== 465) {
            $cmd('STARTTLS', 220);
            if (!stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new RuntimeException('SMTP: falha no TLS');
            }
            $cmd('EHLO bettracker', 250);
        }
        $cmd('AUTH LOGIN', 334);
        $cmd(base64_encode(config('SMTP_USER')), 334);
        $cmd(base64_encode(config('SMTP_PASS')), 235);
        $cmd("MAIL FROM:<$from>", 250);
        $cmd("RCPT TO:<$to>", 250);
        $cmd('DATA', 354);
        $cmd($msg . "\r\n.", 250); // corpo em base64: nunca começa linha com "."
        $cmd('QUIT', 221);
        return true;
    } catch (Throwable $e) {
        error_log('[bet-tracker] ' . $e->getMessage());
        return false;
    } finally {
        fclose($sock);
    }
}
