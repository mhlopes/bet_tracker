<?php
// ============================================================
// config/account.php — Confirmação de e-mail e avisos de segurança por e-mail
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/mailer.php';

const EMAIL_TOKEN_TTL_HOURS = 48;

// Link absoluto a partir do APP_URL configurado (nunca do Host da requisição). null = não configurado.
function appUrl(string $path): ?string
{
    $base = rtrim(config('APP_URL'), '/');
    if ($base === '') {
        error_log('[bet-tracker] APP_URL não configurado: link não enviado');
        return null;
    }
    return "$base/$path";
}

function firstName(string $nome): string
{
    return html_entity_decode(explode(' ', trim($nome))[0], ENT_QUOTES, 'UTF-8');
}

// Envia o link que confirma $email para a conta (cadastro ou troca de e-mail)
function sendEmailConfirmation(PDO $pdo, int $uid, string $nome, string $email, bool $isChange): bool
{
    $token = bin2hex(random_bytes(32));
    $pdo->prepare('DELETE FROM email_tokens WHERE usuario_id = ?')->execute([$uid]); // só o pedido mais novo vale
    $pdo->prepare('INSERT INTO email_tokens (usuario_id, email, token_hash, expires_at)
                   VALUES (?, ?, ?, NOW() + INTERVAL ' . EMAIL_TOKEN_TTL_HOURS . ' HOUR)')
        ->execute([$uid, $email, hash('sha256', $token)]);

    $link = appUrl("verify.php?token=$token");
    if (!$link) return false;

    $intro = $isChange
        ? "Você pediu para trocar o e-mail da sua conta no BetTracker para este endereço."
        : "Bem-vindo ao BetTracker! Confirme que este e-mail é seu.";
    return sendMail($email, $isChange ? 'Confirme seu novo e-mail — BetTracker' : 'Confirme seu e-mail — BetTracker',
        "Olá, " . firstName($nome) . ".\n\n$intro\n\n"
        . "Abra o link abaixo (válido por " . EMAIL_TOKEN_TTL_HOURS . " horas):\n\n$link\n\n"
        . "Se não foi você, ignore este e-mail.\n");
}

function notifyPasswordChanged(string $email, string $nome): void
{
    $forgot = appUrl('forgot.php') ?? 'a página "Esqueci minha senha"';
    sendMail($email, 'Sua senha foi alterada — BetTracker',
        "Olá, " . firstName($nome) . ".\n\n"
        . "A senha da sua conta no BetTracker foi alterada em " . date('d/m/Y \à\s H:i') . ".\n"
        . "Todas as outras sessões abertas foram encerradas.\n\n"
        . "Se NÃO foi você, redefina a senha agora: $forgot\n");
}

// Avisa o endereço ATUAL quando alguém pede para trocar o e-mail da conta
function notifyEmailChangeRequested(string $oldEmail, string $newEmail, string $nome): void
{
    sendMail($oldEmail, 'Pedido de troca de e-mail — BetTracker',
        "Olá, " . firstName($nome) . ".\n\n"
        . "Foi pedida a troca do e-mail da sua conta no BetTracker para: $newEmail\n"
        . "A troca só acontece depois que o novo endereço for confirmado.\n\n"
        . "Se NÃO foi você, troque sua senha imediatamente (isso também cancela o pedido).\n");
}
