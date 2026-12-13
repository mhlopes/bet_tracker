<?php
// ============================================================
// config/totp.php — 2FA por aplicativo (TOTP, RFC 6238: 30 s, 6 dígitos, SHA-1)
// Compatível com Google Authenticator, Microsoft Authenticator, Authy, 1Password...
// ============================================================

declare(strict_types=1);

const TOTP_PERIOD = 30;

function base32Encode(string $bin): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split($bin) as $c) $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
    $out = '';
    foreach (str_split($bits, 5) as $chunk) $out .= $alphabet[bindec(str_pad($chunk, 5, '0'))];
    return $out;
}

function base32Decode(string $b32): string
{
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $bits = '';
    foreach (str_split(strtoupper(rtrim($b32, '='))) as $c) {
        $v = strpos($alphabet, $c);
        if ($v === false) return '';
        $bits .= str_pad(decbin($v), 5, '0', STR_PAD_LEFT);
    }
    $out = '';
    foreach (str_split($bits, 8) as $byte) if (strlen($byte) === 8) $out .= chr(bindec($byte));
    return $out;
}

function totpNewSecret(): string
{
    return base32Encode(random_bytes(20)); // 160 bits, como recomenda a RFC 4226
}

function totpCode(string $secretB32, int $step): string
{
    $hash = hash_hmac('sha1', pack('J', $step), base32Decode($secretB32), true);
    $off  = ord($hash[19]) & 0x0F;
    $num  = (unpack('N', substr($hash, $off, 4))[1] & 0x7FFFFFFF) % 1_000_000;
    return str_pad((string)$num, 6, '0', STR_PAD_LEFT);
}

// Retorna o passo aceito (para gravar e impedir reuso) ou null. Tolera ±30 s de relógio.
function totpVerify(string $secretB32, string $code, ?int $lastStep = null): ?int
{
    $code = preg_replace('/\D/', '', $code);
    if (strlen($code) !== 6) return null;
    $now = intdiv(time(), TOTP_PERIOD);
    foreach ([0, -1, 1] as $d) {
        $step = $now + $d;
        if ($lastStep !== null && $step <= $lastStep) continue; // código já usado
        if (hash_equals(totpCode($secretB32, $step), $code)) return $step;
    }
    return null;
}

function totpUri(string $secretB32, string $email): string
{
    return 'otpauth://totp/' . rawurlencode('BetTracker:' . $email)
        . '?secret=' . $secretB32 . '&issuer=BetTracker&algorithm=SHA1&digits=6&period=' . TOTP_PERIOD;
}

// Códigos de recuperação: mostrados uma vez; o banco guarda só o SHA-256
function recoveryCodesNew(): array
{
    $codes = [];
    for ($i = 0; $i < 8; $i++) {
        $raw = strtoupper(bin2hex(random_bytes(5)));
        $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5);
    }
    return $codes;
}

function recoveryNormalize(string $code): string
{
    return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code));
}

function recoveryHash(string $code): string
{
    return hash('sha256', recoveryNormalize($code));
}
