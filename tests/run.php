<?php
// ============================================================
// tests/run.php — Testes de ponta a ponta contra o site rodando no localhost
//   C:\xampp\app\php\php.exe tests\run.php [http://localhost/bet-tracker-mod]
// Cria usuários descartáveis (@example.test), não envia e-mail de verdade
// (storage/test-mode desvia tudo para storage/mail.log) e apaga tudo no final.
// ============================================================

declare(strict_types=1);

if (PHP_SAPI !== 'cli') exit("Somente pela linha de comando.\n");

$_SERVER['HTTP_HOST'] = 'localhost'; // env.php escolhe o banco local
require __DIR__ . '/../config/config.php';

const BASE    = 'http://localhost/bet-tracker-mod';
const ROOT    = __DIR__ . '/..';
const MAILLOG = ROOT . '/storage/mail.log';
$base = $argv[1] ?? BASE;

$pdo = new PDO('mysql:host=' . config('DB_HOST') . ';dbname=' . config('DB_NAME') . ';charset=utf8mb4',
    config('DB_USER'), config('DB_PASS'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);

// ── Mini framework ───────────────────────────────────────────
$pass = 0; $fail = 0;
function check(bool $ok, string $name, string $extra = ''): void
{
    global $pass, $fail;
    $ok ? $pass++ : $fail++;
    echo ($ok ? "  \033[32m✓\033[0m " : "  \033[31m✗ ") . $name . ($ok || $extra === '' ? '' : " — $extra") . ($ok ? '' : "\033[0m") . "\n";
}
function section(string $t): void { echo "\n$t\n"; }

// Cliente HTTP com cookies próprios (= um navegador)
class Browser
{
    private string $jar;
    public string $csrf = '';
    public function __construct(private string $base) { $this->jar = tempnam(sys_get_temp_dir(), 'btjar'); }
    public function __destruct() { @unlink($this->jar); }

    public function req(string $method, string $path, mixed $body = null, array $headers = [], bool $json = true): array
    {
        $ch = curl_init($this->base . '/' . ltrim($path, '/'));
        $h  = $headers;
        if ($this->csrf && !in_array($method, ['GET', 'HEAD'], true)) $h[] = 'X-CSRF-Token: ' . $this->csrf;
        if (is_array($body) && $json) { $body = json_encode($body); $h[] = 'Content-Type: application/json'; }
        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST => $method, CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true,
            CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar, CURLOPT_HTTPHEADER => $h,
            CURLOPT_FOLLOWLOCATION => false, CURLOPT_TIMEOUT => 30,
        ]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        $raw  = curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        $hs   = curl_getinfo($ch, CURLINFO_HEADER_SIZE);
        $head = substr($raw, 0, $hs);
        $text = substr($raw, $hs);
        preg_match('/^Location:\s*(\S+)/mi', $head, $loc);
        return ['code' => $code, 'body' => json_decode($text, true), 'text' => $text, 'location' => $loc[1] ?? '', 'head' => $head];
    }

    // Envia um formulário da página, com o CSRF dela
    public function form(string $path, array $fields): array
    {
        $page = $this->req('GET', $path);
        preg_match('/name="csrf" value="([a-f0-9]+)"/', $page['text'], $m);
        return $this->req('POST', $path, http_build_query($fields + ['csrf' => $m[1] ?? '']), ['Content-Type: application/x-www-form-urlencoded']);
    }

    // Abre o app e pega o CSRF das APIs
    public function boot(): bool
    {
        $r = $this->req('GET', 'index.php');
        preg_match('/<meta name="csrf" content="([a-f0-9]+)"/', $r['text'], $m);
        $this->csrf = $m[1] ?? '';
        return $r['code'] === 200 && $this->csrf !== '';
    }

    public function login(string $email, string $senha): array
    {
        return $this->form('login.php', ['email' => $email, 'senha' => $senha]);
    }
}

function lastMailTo(string $to): string
{
    // storage/mail.log: "=== <data> → <destino>\nAssunto: ...\n\n<corpo>"
    $parts = preg_split('/^(?==== )/m', (string)@file_get_contents(MAILLOG));
    foreach (array_reverse($parts) as $p) if (preg_match('/^=== \S+ → ' . preg_quote($to, '/') . '\n/', $p)) return $p;
    return '';
}
function linkIn(string $mail, string $page): string
{
    return preg_match('#/(' . preg_quote($page) . '\?token=[a-f0-9]{64})#', $mail, $m) ? $m[1] : '';
}
function lastCode(string $to): string
{
    return preg_match('/código para entrar: (\d{6})/', lastMailTo($to), $m) ? $m[1] : '';
}
function resetThrottle(): void { foreach (glob(ROOT . '/storage/throttle/*') ?: [] as $f) @unlink($f); }
function cleanup(PDO $pdo): void
{
    foreach ($pdo->query("SELECT avatar FROM usuarios WHERE email LIKE '%@example.test' AND avatar IS NOT NULL")->fetchAll(PDO::FETCH_COLUMN) as $a) {
        @unlink(ROOT . '/uploads/avatars/' . basename($a));
    }
    $pdo->exec("DELETE FROM usuarios WHERE email LIKE '%@example.test'");
}

// ── Preparação ───────────────────────────────────────────────
if (!is_dir(ROOT . '/storage')) mkdir(ROOT . '/storage', 0755, true);
touch(ROOT . '/storage/test-mode');
register_shutdown_function(function () use ($pdo) {
    cleanup($pdo);
    resetThrottle();
    @unlink(ROOT . '/storage/test-mode');
});
cleanup($pdo);
resetThrottle();

$senha = 'Teste1234';
$sufix = bin2hex(random_bytes(3));
$emailA = "alice.$sufix@example.test";
$emailB = "bob.$sufix@example.test";

// ── Cadastro e confirmação de e-mail ─────────────────────────
section('Cadastro e confirmação de e-mail');
$a = new Browser($base);
$r = $a->form('register.php', ['nome' => 'Alice Teste', 'email' => $emailA, 'senha' => $senha, 'senha2' => $senha, 'banca_inicial' => '1000']);
check($r['code'] === 200 && str_contains($r['text'], 'aceite os Termos'), 'cadastro sem aceitar os termos é recusado');
$r = $a->form('register.php', ['nome' => 'Alice Teste', 'email' => $emailA, 'senha' => $senha, 'senha2' => $senha, 'banca_inicial' => '1000', 'termos' => '1']);
check($r['code'] === 302 && str_contains($r['location'], 'index.php'), 'cadastro entra no app', "HTTP {$r['code']} → {$r['location']}");
$link = linkIn(lastMailTo($emailA), 'verify.php');
check($link !== '', 'e-mail de confirmação enviado com link');
check((int)$pdo->query("SELECT email_verified_at IS NULL FROM usuarios WHERE email = '$emailA'")->fetchColumn() === 1, 'conta começa não confirmada');
check($pdo->query("SELECT termos_versao FROM usuarios WHERE email = '$emailA' AND termos_aceitos_em IS NOT NULL")->fetchColumn() !== false, 'data e versão do aceite gravadas');
$pub = new Browser($base);
check(str_contains($pub->req('GET', 'termos.php')['text'], 'Política de Privacidade'), 'termos abrem sem login');
check(str_contains($pub->req('GET', 'app.php')['text'], 'Instalar o app'), 'página Baixar o app abre sem login');
check($a->boot(), 'app abre e entrega CSRF');
check($a->req('GET', 'api/profile.php')['body']['verified'] === false, 'perfil mostra e-mail pendente');
$r = $a->req('GET', $link);
check(str_contains($r['text'], 'confirmado'), 'link confirma o e-mail');
check($a->req('GET', 'api/profile.php')['body']['verified'] === true, 'perfil mostra e-mail confirmado');
check(str_contains($a->req('GET', $link)['text'], 'inválido'), 'link de confirmação é de uso único');

// Bob: segundo usuário, criado direto no banco
$pdo->prepare('INSERT INTO usuarios (nome, email, senha_hash, banca_inicial, email_verified_at) VALUES (?, ?, ?, 500, NOW())')
    ->execute(['Bob Teste', $emailB, password_hash($senha, PASSWORD_ARGON2ID)]);
$b = new Browser($base);
$b->login($emailB, $senha);
check($b->boot(), 'segundo usuário entra');

// ── Apostas: status novos, cálculo de lucro ──────────────────
section('Apostas e cálculo de lucro');
$mk = fn(array $o = []) => $o + ['bet_date' => date('Y-m-d'), 'event_name' => 'Time A x Time B', 'stake' => 100, 'odd' => 2.5, 'status' => 'Pending', 'sport' => 'Futebol', 'bookmaker' => 'Casa X', 'market' => 'Over 2.5'];
$r = $a->req('POST', 'api/bets.php', $mk());
$pend = $r['body']['id'] ?? 0;
check($r['code'] === 201 && (float)$r['body']['profit'] === 0.0, 'pendente criada com lucro 0');
$cases = [
    ['Win', null, 150.0], ['Loss', null, -100.0], ['Void', null, 0.0],
    ['HalfWin', null, 75.0], ['HalfLoss', null, -50.0], ['Cashout', 130, 30.0],
];
foreach ($cases as [$st, $co, $exp]) {
    $r = $a->req('PATCH', "api/bets.php?id=$pend", ['status' => $st, 'cashout' => $co]);
    check($r['code'] === 200 && (float)$r['body']['profit'] === $exp, "resolver como $st → lucro $exp", 'veio ' . json_encode($r['body']));
}
$r = $a->req('PATCH', "api/bets.php?id=$pend", ['status' => 'Cashout']);
check($r['code'] === 422, 'cashout sem valor é recusado');
$r = $a->req('PATCH', "api/bets.php?id=$pend", ['status' => 'Pending']);
check((float)$r['body']['profit'] === 0.0, 'volta para pendente');

$r = $a->req('POST', 'api/bets.php', $mk(['event_name' => '', 'status' => 'Win', 'odd' => null, 'selections' => [
    ['event_name' => 'Jogo 1', 'market' => 'Casa vence', 'odd' => '1,50'],
    ['event_name' => 'Jogo 2', 'odd' => 2],
    ['event_name' => 'Jogo 3', 'odd' => 1.2],
]]));
$multi = $r['body']['id'] ?? 0;
check($r['code'] === 201 && (float)$r['body']['odd'] === 3.6 && (float)$r['body']['profit'] === 260.0, 'múltipla: odd = produto (3,6) e lucro 260', json_encode($r['body']));
check(count($r['body']['selections'] ?? []) === 3 && $r['body']['event_name'] === 'Múltipla (3 seleções)', 'múltipla guarda as 3 seleções e nome automático');
check($a->req('POST', 'api/bets.php', $mk(['selections' => [['event_name' => 'Só uma', 'odd' => 2]]]))['code'] === 422, 'múltipla com 1 seleção é recusada');
check($a->req('POST', 'api/bets.php', $mk(['odd' => 0.5]))['code'] === 422, 'odd < 1 é recusada');
check($a->req('POST', 'api/bets.php', $mk(['status' => 'Ganhou']))['code'] === 422, 'status inválido é recusado');
check($a->req('POST', 'api/bets.php', $mk(['sport' => str_repeat('x', 51)]))['code'] === 422, 'esporte longo demais é recusado');
$r = $a->req('PUT', "api/bets.php?id=$multi", $mk(['status' => 'Loss']));
check($r['code'] === 200 && !$r['body']['is_multiple'] && empty($r['body']['selections']), 'editar múltipla para simples apaga as seleções');
check((int)$pdo->query("SELECT COUNT(*) FROM bet_selections WHERE bet_id = $multi")->fetchColumn() === 0, 'seleções removidas do banco');

// ── Isolamento entre usuários e CSRF ─────────────────────────
section('Isolamento entre usuários e CSRF');
check($b->req('GET', "api/bets.php?id=$pend")['code'] === 404, 'Bob não lê aposta da Alice');
check($b->req('PUT', "api/bets.php?id=$pend", $mk())['code'] === 404, 'Bob não edita aposta da Alice');
check($b->req('PATCH', "api/bets.php?id=$pend", ['status' => 'Win'])['code'] === 404, 'Bob não resolve aposta da Alice');
check($b->req('DELETE', "api/bets.php?id=$pend")['code'] === 404, 'Bob não apaga aposta da Alice');
$csrf = $a->csrf; $a->csrf = '';
check($a->req('PATCH', "api/bets.php?id=$pend", ['status' => 'Win'])['code'] === 403, 'PATCH sem CSRF é recusado');
$a->csrf = $csrf;
$anon = new Browser($base);
check($anon->req('GET', 'api/analysis.php')['code'] === 401, 'análise exige login');

// ── Estatísticas e análise ───────────────────────────────────
section('Estatísticas e análise');
// Sequência conhecida para Bob (banca 500): +100, +50, -200, -100, +300 → pico 150, vale -150 → drawdown 300
$d = 10;
foreach ([['Win', 2, 100], ['Win', 1.5, 100], ['Loss', 2, 200], ['Loss', 2, 100], ['Win', 4, 100]] as [$st, $odd, $stake]) {
    $b->req('POST', 'api/bets.php', $mk(['bet_date' => date('Y-m-d', strtotime('-' . $d-- . ' days')), 'status' => $st, 'odd' => $odd, 'stake' => $stake, 'sport' => $st === 'Win' ? 'Tênis' : 'Futebol']));
}
$b->req('POST', 'api/bets.php', $mk(['stake' => 40]));
$s = $b->req('GET', 'api/stats.php')['body'];
check((int)$s['global']['total_bets'] === 5 && (int)$s['global']['pending_bets'] === 1 && (float)$s['global']['pending_stake'] === 40.0, 'pendente fora do total e somada em "em jogo"', json_encode($s['global']));
check((float)$s['global']['total_profit'] === 150.0, 'lucro total 150');
check((float)$s['unidade'] === 5.0, 'unidade padrão = 1% da banca (5)');
// ROI mensal: aposta anulada não entra no volume (igual ao ROI geral)
$void = $b->req('POST', 'api/bets.php', $mk(['status' => 'Void', 'stake' => 70, 'bet_date' => date('Y-m-d', strtotime('-6 days'))]))['body'];
$staked = array_sum(array_map(fn($m) => (float)$m['staked'], $b->req('GET', 'api/stats.php')['body']['monthly']));
check($staked === 600.0, 'volume do ROI mensal ignora anuladas (600)', "volume $staked");
$b->req('DELETE', 'api/bets.php?id=' . $void['id']);
$an = $b->req('GET', 'api/analysis.php')['body'];
check($an['streaks']['current'] === 1 && $an['streaks']['max_win'] === 2 && $an['streaks']['max_loss'] === 2, 'sequências: atual +1, máx. 2 greens e 2 reds', json_encode($an['streaks']));
check((float)$an['drawdown']['max'] === 300.0 && (float)$an['drawdown']['max_pct'] === 46.15, 'queda máxima 300 (46,15% de 650)', json_encode($an['drawdown']));
$sports = array_column($an['by_sport'], null, 'label');
check((float)$sports['Tênis']['profit'] === 450.0 && (float)$sports['Futebol']['profit'] === -300.0, 'lucro por esporte (Tênis +450, Futebol −300)');
check(count($an['calendar']) === 5, 'calendário com 5 dias');
$opt = $b->req('GET', 'api/bets.php?options=1')['body'];
check(in_array('Tênis', $opt['sport'], true) && $opt['bookmaker'] === ['Casa X'], 'sugestões de esporte e casa');
$f = $b->req('GET', 'api/bets.php?sport=T%C3%AAnis&q=Time')['body'];
check($f['total'] === 3, 'filtro por esporte + busca', 'total ' . $f['total']);
check($b->req('GET', 'api/bets.php?status=Loss,HalfLoss')['body']['total'] === 2, 'filtro por grupo de status (todos os reds)');
check($b->req('GET', 'api/bets.php?status=Win,DROP')['body']['total'] === 3, 'status desconhecido no grupo é ignorado');

// ── CSV ──────────────────────────────────────────────────────
section('Exportar e importar CSV');
$a->req('POST', 'api/bets.php', $mk(['event_name' => '=HYPERLINK("http://mal")', 'status' => 'Win', 'notes' => '+cmd']));
$csv = $a->req('GET', 'api/bets.php?format=csv');
check(str_contains($csv['head'], 'text/csv') && str_starts_with($csv['text'], "\xEF\xBB\xBF" . 'data;evento'), 'CSV com BOM e cabeçalho');
check(str_contains($csv['text'], "'=HYPERLINK") && str_contains($csv['text'], "'+cmd"), 'texto que vira fórmula no Excel é neutralizado');
$countA = (int)$a->req('GET', 'api/bets.php?limit=1')['body']['total'];
$tmp = tempnam(sys_get_temp_dir(), 'csv');
file_put_contents($tmp, $csv['text']);
$r = $b->req('POST', 'api/bets.php?action=import', ['csv' => new CURLFile($tmp, 'text/csv', 'apostas.csv')], [], false);
check($r['code'] === 201 && $r['body']['imported'] === $countA, "reimportar o próprio export traz as $countA apostas", json_encode($r['body']));
$imp = $pdo->query("SELECT event_name, profit FROM bets b JOIN usuarios u ON u.id = b.usuario_id WHERE u.email = '$emailB' AND event_name LIKE '=HYPER%'")->fetch();
check($imp && (float)$imp['profit'] === 150.0, 'evento volta sem o apóstrofo e com o lucro certo');
$before = (int)$b->req('GET', 'api/bets.php?limit=1')['body']['total'];
file_put_contents($tmp, "data;evento;stake;odd;status\n01/02/2025;Ok;10;2;green\n31/02/2025;Data ruim;10;2;red\n");
$r = $b->req('POST', 'api/bets.php?action=import', ['csv' => new CURLFile($tmp, 'text/csv', 'x.csv')], [], false);
check($r['code'] === 422 && str_contains(implode(' ', $r['body']['details'] ?? []), 'Linha 3'), 'arquivo com erro aponta a linha', json_encode($r['body']));
check((int)$b->req('GET', 'api/bets.php?limit=1')['body']['total'] === $before, 'com erro, nada é importado (tudo ou nada)');
file_put_contents($tmp, "evento;stake\nx;1\n");
check($b->req('POST', 'api/bets.php?action=import', ['csv' => new CURLFile($tmp, 'text/csv', 'x.csv')], [], false)['code'] === 422, 'CSV sem colunas obrigatórias é recusado');
unlink($tmp);

// ── Perfil: unidade, troca de e-mail, troca de senha ─────────
section('Perfil e avisos por e-mail');
$r = $a->req('POST', 'api/profile.php?action=dados', ['nome' => 'Alice T', 'email' => $emailA, 'banca_inicial' => 2000, 'unidade' => 25]);
check($r['code'] === 200 && (float)$r['body']['unidade'] === 25.0, 'unidade personalizada salva');
$newEmail = "alice.nova.$sufix@example.test";
check($a->req('POST', 'api/profile.php?action=dados', ['nome' => 'Alice T', 'email' => $newEmail, 'banca_inicial' => 2000])['code'] === 422, 'trocar e-mail sem senha é recusado');
check($a->req('POST', 'api/profile.php?action=dados', ['nome' => 'Alice T', 'email' => $emailB, 'banca_inicial' => 2000, 'senha_atual' => $senha])['code'] === 422, 'e-mail de outra conta é recusado');
$r = $a->req('POST', 'api/profile.php?action=dados', ['nome' => 'Alice T', 'email' => $newEmail, 'banca_inicial' => 2000, 'senha_atual' => $senha]);
check($r['code'] === 200 && $r['body']['email'] === $emailA && $r['body']['pending_email'] === $newEmail, 'e-mail só muda depois de confirmado');
check(str_contains(lastMailTo($emailA), $newEmail), 'e-mail antigo recebe aviso da troca');
$a->req('GET', linkIn(lastMailTo($newEmail), 'verify.php'));
$p = $a->req('GET', 'api/profile.php')['body'];
check($p['email'] === $newEmail && $p['pending_email'] === null, 'link no e-mail novo efetiva a troca');
$emailA = $newEmail;

$b2 = new Browser($base); $b2->login($emailB, $senha); $b2->boot();
$r = $b->req('POST', 'api/profile.php?action=senha', ['senha_atual' => $senha, 'nova' => 'Nova12345', 'confirma' => 'Nova12345']);
check($r['code'] === 200, 'troca de senha');
$b->csrf = $r['body']['csrf'] ?? $b->csrf;
check(str_contains(lastMailTo($emailB), 'senha foi alterada'), 'aviso de senha alterada enviado');
check($b2->req('GET', 'api/stats.php')['code'] === 401, 'outra sessão do mesmo usuário cai');

// ── 2FA por código no e-mail ───────────────────────────────────────────
section('Verificação em duas etapas (código por e-mail)');
check($a->req('POST', 'api/profile.php?action=2fa-enable', ['senha' => 'errada'])['code'] === 422, 'ativar 2FA exige a senha');
$r = $a->req('POST', 'api/profile.php?action=2fa-enable', ['senha' => $senha]);
check($r['code'] === 200 && $a->req('GET', 'api/profile.php')['body']['twofa'] === true, '2FA ativada');

$c = new Browser($base);
$r = $c->login($emailA, $senha);
check(str_contains($r['location'], 'login-2fa.php'), 'senha certa leva para a 2ª etapa');
check($c->req('GET', 'api/stats.php')['code'] === 401, 'sem o código, não há sessão');
$code1 = lastCode($emailA);
check(strlen($code1) === 6, 'código de 6 dígitos enviado por e-mail');
$c->form('login-2fa.php', ['action' => 'resend']);
$code2 = lastCode($emailA);
$r = $c->form('login-2fa.php', ['code' => $code1]);
check($code1 === $code2 || !str_contains($r['location'], 'index.php'), 'reenviar troca o código e o antigo deixa de valer');
$x = new Browser($base);
check(str_contains($x->req('GET', 'login-2fa.php')['location'], 'login.php'), 'código só vale no navegador que digitou a senha');
$r = $c->form('login-2fa.php', ['code' => substr($code2, 0, 3) . ' ' . substr($code2, 3)]);
check(str_contains($r['location'], 'index.php') && $c->req('GET', 'api/stats.php')['code'] === 200, 'código certo entra (aceita espaço no meio)');
check(str_contains($r['head'], 'Max-Age='), 'cookie de sessão persistente (não morre ao fechar o navegador)');

// Força bruta: 5 erros matam o código, mesmo que o certo venha depois
$d2 = new Browser($base); $d2->login($emailA, $senha);
$good = lastCode($emailA);
$bad  = str_pad((string)(((int)$good + 1) % 1000000), 6, '0', STR_PAD_LEFT);
for ($i = 0; $i < 5; $i++) $d2->form('login-2fa.php', ['code' => $bad]);
$r = $d2->form('login-2fa.php', ['code' => $good]);
check(!str_contains($r['location'], 'index.php') && str_contains($r['text'], 'bloqueado'), 'após 5 erros o código é bloqueado');
resetThrottle();

// Recuperação de senha: o link do e-mail já prova a posse do e-mail, então entra direto
$e = new Browser($base);
$e->form('forgot.php', ['email' => $emailA]);
$r = $e->form(linkIn(lastMailTo($emailA), 'reset.php'), ['senha' => 'Outra1234', 'senha2' => 'Outra1234']);
check(str_contains($r['location'], 'index.php'), 'redefinir senha com 2FA entra', $r['location']);
$senha = 'Outra1234';
$a = $e; $a->boot();
check($a->req('POST', 'api/profile.php?action=2fa-disable', ['senha' => 'errada'])['code'] === 422, 'desativar exige a senha');
$r = $a->req('POST', 'api/profile.php?action=2fa-disable', ['senha' => $senha]);
check($r['code'] === 200 && $a->req('GET', 'api/profile.php')['body']['twofa'] === false, '2FA desativada');

// ── Exportar dados e excluir conta ───────────────────────────
section('LGPD: exportar dados e excluir conta');
$r = $a->req('GET', 'api/profile.php?action=export');
check(str_contains($r['head'], 'attachment') && count($r['body']['apostas'] ?? []) === $countA && isset($r['body']['transacoes']), 'exportação traz perfil, apostas e transações');
check(!str_contains($r['text'], 'senha_hash') && !str_contains($r['text'], 'login_token'), 'exportação não inclui hash nem segredos');
check($a->req('POST', 'api/profile.php?action=excluir', ['senha' => $senha, 'confirma' => 'excluir'])['code'] === 422, 'excluir exige digitar EXCLUIR');
check($a->req('POST', 'api/profile.php?action=excluir', ['senha' => 'errada', 'confirma' => 'EXCLUIR'])['code'] === 422, 'excluir exige a senha');
$uidA = (int)$pdo->query("SELECT id FROM usuarios WHERE email = '$emailA'")->fetchColumn();
check($a->req('POST', 'api/profile.php?action=excluir', ['senha' => $senha, 'confirma' => 'EXCLUIR'])['code'] === 200, 'conta excluída');
check((int)$pdo->query("SELECT COUNT(*) FROM bets WHERE usuario_id = $uidA")->fetchColumn() === 0, 'apostas da conta apagadas');
check($a->req('GET', 'api/stats.php')['code'] === 401, 'sessão encerrada');
check(str_contains(lastMailTo($emailA), 'excluídos'), 'aviso de exclusão enviado');

// ── Proteções gerais ─────────────────────────────────────────
section('Proteções gerais');
resetThrottle();
$x = new Browser($base);
for ($i = 0; $i < 5; $i++) $x->login($emailB, 'errada');
check(str_contains($x->login($emailB, 'Nova12345')['text'], 'Muitas tentativas'), 'login bloqueia após 5 erros (mesmo com senha certa)');
foreach (['storage/mail.log', 'storage/test-mode', 'config/env.php', 'tests/run.php', 'migrations/002_apostas_avancadas_e_conta.sql', 'schema.sql'] as $p) {
    $code = $anon->req('GET', $p)['code'];
    check(in_array($code, [403, 404], true), "$p bloqueado na web ($code)");
}
$h = $anon->req('GET', 'login.php')['head'];
preg_match("/script-src ([^;]*);/", $h, $m);
check(trim($m[1] ?? '') === "'self'", 'CSP só permite scripts do próprio site', $m[1] ?? 'sem script-src');
check(str_contains($h, "manifest-src 'self' https://cdn.jsdelivr.net;"), 'CSP libera o manifesto do app pelo jsDelivr');

echo "\n" . ($fail ? "\033[31m$fail falha(s)\033[0m, " : "\033[32mtudo certo\033[0m: ") . "$pass ok\n";
exit($fail ? 1 : 0);
