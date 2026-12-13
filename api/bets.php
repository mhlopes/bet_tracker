<?php
// ============================================================
// api/bets.php — Apostas
//   GET    [?id] [filtros: status, sport, bookmaker, q, date_from, date_to, limit, offset]
//   GET    ?format=csv [filtros]          exporta CSV (abre no Excel)
//   GET    ?options=1                     esportes/casas/mercados já usados (autocompletar)
//   POST   {aposta}                       cria
//   POST   ?action=import  multipart "csv" importa (tudo ou nada)
//   PUT    ?id  {aposta}                  edita
//   PATCH  ?id  {status, cashout?}        resolve rápido (ex.: pendente → green)
//   DELETE ?id
// Aposta: bet_date, event_name, stake, odd, status, sport?, bookmaker?, market?, notes?,
//         cashout? (valor recebido, só p/ Cashout), selections? [{event_name, market?, odd}] (múltipla)
// Dados são gravados crus (apenas trim/limite); o escape acontece na saída (frontend).
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

requireAuth();

$pdo    = Database::getInstance();
$userId = currentUserId();

const BET_STATUS   = ['Win', 'Loss', 'Void', 'Pending', 'Cashout', 'HalfWin', 'HalfLoss'];
const MAX_ODD      = 9999;
const IMPORT_ROWS  = 5000;

class BetInvalid extends Exception {}

function calcProfit(string $status, float $stake, float $odd, ?float $cashout = null): float
{
    return round(match ($status) {
        'Win'      => $stake * ($odd - 1),
        'HalfWin'  => $stake / 2 * ($odd - 1),   // metade ganha, metade devolvida
        'Loss'     => -$stake,
        'HalfLoss' => -$stake / 2,               // metade perdida, metade devolvida
        'Cashout'  => $cashout - $stake,
        default    => 0.0,                       // Void, Pending
    }, 2);
}

function optText(mixed $v, int $max, string $label): ?string
{
    $v = trim((string)($v ?? ''));
    if (!mb_check_encoding($v, 'UTF-8') || mb_strlen($v) > $max) throw new BetInvalid("$label: máximo de $max caracteres.");
    return $v === '' ? null : $v;
}

function num(mixed $v): float|false
{
    // Aceita "1.234,56" (BR) e "1234.56"
    if (is_string($v) && str_contains($v, ',')) $v = str_replace(['.', ','], ['', '.'], $v);
    return filter_var($v, FILTER_VALIDATE_FLOAT);
}

// Valida e normaliza uma aposta. Retorna [colunas, seleções].
function validBet(array $b): array
{
    $date   = (string)($b['bet_date'] ?? '');
    $status = (string)($b['status'] ?? '');
    $stake  = num($b['stake'] ?? null);
    $notes  = optText($b['notes'] ?? '', 2000, 'Notas');

    if (!validDate($date))                                    throw new BetInvalid('Data inválida.');
    if (!in_array($status, BET_STATUS, true))                 throw new BetInvalid('Status inválido.');
    if ($stake === false || $stake <= 0 || $stake > 99999999) throw new BetInvalid('Stake deve ser maior que zero.');

    // Múltipla: odd = produto das odds das seleções
    $sels = [];
    if (!empty($b['selections']) && is_array($b['selections'])) {
        if (count($b['selections']) < 2 || count($b['selections']) > 20) throw new BetInvalid('Uma múltipla tem de 2 a 20 seleções.');
        $odd = 1.0;
        foreach ($b['selections'] as $i => $s) {
            $n  = $i + 1;
            $ev = optText(is_array($s) ? ($s['event_name'] ?? '') : '', 255, "Seleção $n");
            $so = num(is_array($s) ? ($s['odd'] ?? null) : null);
            if ($ev === null)                             throw new BetInvalid("Seleção $n: informe o evento.");
            if ($so === false || $so < 1 || $so > MAX_ODD) throw new BetInvalid("Seleção $n: odd deve ser ≥ 1.");
            $sels[] = [$ev, optText($s['market'] ?? '', 80, "Mercado da seleção $n"), round($so, 4)];
            $odd *= round($so, 4);
        }
        $event = optText($b['event_name'] ?? '', 255, 'Evento') ?? 'Múltipla (' . count($sels) . ' seleções)';
    } else {
        $odd   = num($b['odd'] ?? null);
        $event = optText($b['event_name'] ?? '', 255, 'Evento');
        if ($event === null) throw new BetInvalid('Evento obrigatório.');
    }
    if ($odd === false || $odd < 1 || $odd > MAX_ODD) throw new BetInvalid('Odd deve estar entre 1 e ' . MAX_ODD . '.');

    $cashout = null;
    if ($status === 'Cashout') {
        $cashout = num($b['cashout'] ?? null);
        if ($cashout === false || $cashout < 0 || $cashout > 99999999) throw new BetInvalid('Informe o valor recebido no cashout.');
    }

    return [[
        'bet_date'    => $date,
        'event_name'  => $event,
        'sport'       => optText($b['sport'] ?? '', 50, 'Esporte'),
        'bookmaker'   => optText($b['bookmaker'] ?? '', 50, 'Casa'),
        'market'      => optText($b['market'] ?? '', 80, 'Mercado'),
        'is_multiple' => $sels ? 1 : 0,
        'stake'       => round($stake, 2),
        'odd'         => round($odd, 4),
        'status'      => $status,
        'profit'      => calcProfit($status, $stake, round($odd, 4), $cashout),
        'notes'       => $notes,
    ], $sels];
}

function saveSelections(PDO $pdo, int $betId, array $sels): void
{
    $pdo->prepare('DELETE FROM bet_selections WHERE bet_id = ?')->execute([$betId]);
    $ins = $pdo->prepare('INSERT INTO bet_selections (bet_id, event_name, market, odd) VALUES (?, ?, ?, ?)');
    foreach ($sels as $s) $ins->execute([$betId, ...$s]);
}

function insertBet(PDO $pdo, int $userId, array $cols, array $sels): int
{
    $names = implode(', ', array_keys($cols));
    $marks = implode(', ', array_fill(0, count($cols), '?'));
    $pdo->prepare("INSERT INTO bets ($names, usuario_id) VALUES ($marks, ?)")->execute([...array_values($cols), $userId]);
    $id = (int)$pdo->lastInsertId();
    if ($sels) saveSelections($pdo, $id, $sels);
    return $id;
}

// Anexa as seleções às múltiplas (uma consulta para a página toda)
function withSelections(PDO $pdo, array $bets): array
{
    $ids = array_column(array_filter($bets, fn($b) => $b['is_multiple']), 'id');
    if (!$ids) return $bets;
    $stmt = $pdo->prepare('SELECT bet_id, event_name, market, odd FROM bet_selections
                           WHERE bet_id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY id');
    $stmt->execute($ids);
    $by = [];
    foreach ($stmt->fetchAll() as $s) $by[$s['bet_id']][] = $s;
    foreach ($bets as &$b) if ($b['is_multiple']) $b['selections'] = $by[$b['id']] ?? [];
    return $bets;
}

function fetchBet(PDO $pdo, int $id, int $userId): array|false
{
    $stmt = $pdo->prepare('SELECT * FROM bets WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $userId]);
    $bet = $stmt->fetch();
    return $bet ? withSelections($pdo, [$bet])[0] : false;
}

function betFilters(int $userId): array
{
    $where  = ['usuario_id = ?'];
    $params = [$userId];
    // status aceita grupo separado por vírgula (ex.: Win,HalfWin = todos os greens)
    $st = array_values(array_intersect(explode(',', (string)($_GET['status'] ?? '')), BET_STATUS));
    if ($st) { $where[] = 'status IN (' . implode(',', array_fill(0, count($st), '?')) . ')'; array_push($params, ...$st); }
    if (validDate($_GET['date_from'] ?? null))             { $where[] = 'bet_date >= ?'; $params[] = $_GET['date_from']; }
    if (validDate($_GET['date_to'] ?? null))               { $where[] = 'bet_date <= ?'; $params[] = $_GET['date_to']; }
    foreach (['sport', 'bookmaker'] as $f) {
        if (is_string($_GET[$f] ?? null) && $_GET[$f] !== '') { $where[] = "$f = ?"; $params[] = $_GET[$f]; }
    }
    if (is_string($_GET['q'] ?? null) && trim($_GET['q']) !== '') {
        $where[]  = '(event_name LIKE ? OR market LIKE ? OR notes LIKE ?)';
        $like     = '%' . addcslashes(trim($_GET['q']), '%_\\') . '%';
        array_push($params, $like, $like, $like);
    }
    return ['WHERE ' . implode(' AND ', $where), $params];
}

// ── CSV ──────────────────────────────────────────────────────
const CSV_HEAD = ['data', 'evento', 'esporte', 'casa', 'mercado', 'stake', 'odd', 'status', 'lucro', 'notas'];
const STATUS_PT = [
    'Win' => 'Green', 'Loss' => 'Red', 'Void' => 'Anulada', 'Pending' => 'Pendente',
    'Cashout' => 'Cashout', 'HalfWin' => 'Meio green', 'HalfLoss' => 'Meio red',
];

// Texto que começa com = + - @ vira fórmula no Excel: prefixa com ' (CSV injection)
function csvText(?string $v): string
{
    $v = (string)$v;
    return preg_match('/^[=+\-@\t\r]/', $v) ? "'$v" : $v;
}

function exportCsv(PDO $pdo, int $userId): never
{
    [$whereSQL, $params] = betFilters($userId);
    $stmt = $pdo->prepare("SELECT * FROM bets $whereSQL ORDER BY bet_date, id");
    $stmt->execute($params);

    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="apostas-' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF"); // BOM: Excel abre acentos certos
    fputcsv($out, CSV_HEAD, ';', '"', '');
    $br = fn($n) => number_format((float)$n, 2, ',', '');
    foreach (withSelections($pdo, $stmt->fetchAll()) as $b) {
        $event = $b['event_name'];
        if ($b['is_multiple']) {
            $event .= ' [' . implode(' | ', array_map(fn($s) => $s['event_name'] . ' @' . rtrim(rtrim($s['odd'], '0'), '.'), $b['selections'])) . ']';
        }
        fputcsv($out, [
            date('d/m/Y', strtotime($b['bet_date'])), csvText($event), csvText($b['sport']), csvText($b['bookmaker']),
            csvText($b['market']), $br($b['stake']), str_replace('.', ',', rtrim(rtrim($b['odd'], '0'), '.')),
            STATUS_PT[$b['status']], $br($b['profit']), csvText($b['notes']),
        ], ';', '"', '');
    }
    exit;
}

function parseCsvDate(string $d): ?string
{
    $d = trim($d);
    if (preg_match('#^(\d{1,2})/(\d{1,2})/(\d{4})$#', $d, $m)) $d = sprintf('%04d-%02d-%02d', $m[3], $m[2], $m[1]);
    return validDate($d) ? $d : null;
}

function parseCsvStatus(string $s): ?string
{
    $s   = mb_strtolower(trim($s));
    $map = [
        'win' => 'Win', 'green' => 'Win', 'ganha' => 'Win', 'ganhou' => 'Win',
        'loss' => 'Loss', 'red' => 'Loss', 'perdida' => 'Loss', 'perdeu' => 'Loss',
        'void' => 'Void', 'anulada' => 'Void', 'reembolso' => 'Void', 'devolvida' => 'Void',
        'pending' => 'Pending', 'pendente' => 'Pending', 'aberta' => 'Pending', '' => 'Pending',
        'cashout' => 'Cashout', 'cash out' => 'Cashout',
        'halfwin' => 'HalfWin', 'meio green' => 'HalfWin', 'half win' => 'HalfWin',
        'halfloss' => 'HalfLoss', 'meio red' => 'HalfLoss', 'half loss' => 'HalfLoss',
    ];
    return $map[$s] ?? null;
}

function importCsv(PDO $pdo, int $userId): never
{
    $f = $_FILES['csv'] ?? null;
    if (!$f || !is_uploaded_file($f['tmp_name'] ?? '') || $f['error'] !== UPLOAD_ERR_OK) respond(['error' => 'Envie um arquivo CSV.'], 422);
    if ($f['size'] > 2 * 1024 * 1024) respond(['error' => 'O arquivo deve ter até 2 MB.'], 422);

    $raw = file_get_contents($f['tmp_name']);
    $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);
    if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252'); // CSV salvo pelo Excel
    $firstLine = strtok($raw, "\n");
    $sep = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

    $fh = fopen('php://memory', 'r+');
    fwrite($fh, $raw);
    rewind($fh);
    $head = array_map(fn($h) => mb_strtolower(trim((string)$h)), fgetcsv($fh, null, $sep, '"', '') ?: []);
    $col  = array_flip($head);
    foreach (['data', 'evento', 'stake', 'odd'] as $req) {
        if (!isset($col[$req])) respond(['error' => "Coluna obrigatória ausente: \"$req\". Cabeçalho esperado: " . implode(';', CSV_HEAD)], 422);
    }

    $rows = []; $errors = []; $line = 1;
    while (($r = fgetcsv($fh, null, $sep, '"', '')) !== false) {
        $line++;
        if ($r === [null] || implode('', $r) === '') continue;
        if (count($rows) >= IMPORT_ROWS) { $errors[] = "Máximo de " . IMPORT_ROWS . " linhas por importação."; break; }
        $get = fn($k) => isset($col[$k]) ? trim((string)($r[$col[$k]] ?? '')) : '';
        // Desfaz o prefixo anti-fórmula do nosso próprio export
        $txt = fn($k) => preg_replace("/^'(?=[=+\-@])/", '', $get($k));
        try {
            $date   = parseCsvDate($get('data'))   ?? throw new BetInvalid('data inválida (use dd/mm/aaaa)');
            $status = parseCsvStatus($get('status')) ?? throw new BetInvalid('status desconhecido "' . $get('status') . '"');
            $bet = [
                'bet_date' => $date, 'event_name' => $txt('evento'), 'sport' => $txt('esporte'),
                'bookmaker' => $txt('casa'), 'market' => $txt('mercado'), 'stake' => $get('stake'),
                'odd' => $get('odd'), 'status' => $status, 'notes' => $txt('notas'),
            ];
            if ($status === 'Cashout') {
                $lucro = num($get('lucro'));
                if ($lucro === false) throw new BetInvalid('cashout precisa da coluna "lucro"');
                $bet['cashout'] = (float)num($bet['stake']) + $lucro;
            }
            $rows[] = validBet($bet);
        } catch (BetInvalid $e) {
            $errors[] = "Linha $line: " . rtrim($e->getMessage(), '.');
            if (count($errors) >= 20) break;
        }
    }
    if ($errors) respond(['error' => 'Nada foi importado. Corrija o arquivo:', 'details' => $errors], 422);
    if (!$rows)  respond(['error' => 'O arquivo não tem apostas.'], 422);

    $pdo->beginTransaction();
    foreach ($rows as [$cols, $sels]) insertBet($pdo, $userId, $cols, $sels);
    $pdo->commit();
    respond(['imported' => count($rows)], 201);
}

// ── Rotas ────────────────────────────────────────────────────
$id = (int)($_GET['id'] ?? 0);

try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            if (($_GET['format'] ?? '') === 'csv') exportCsv($pdo, $userId);
            if ($id) {
                $bet = fetchBet($pdo, $id, $userId);
                $bet ? respond($bet) : respond(['error' => 'Aposta não encontrada.'], 404);
            }
            if (!empty($_GET['options'])) {
                $opt = fn($c) => (function () use ($pdo, $userId, $c) {
                    $s = $pdo->prepare("SELECT $c FROM bets WHERE usuario_id = ? AND $c IS NOT NULL GROUP BY $c ORDER BY COUNT(*) DESC LIMIT 50");
                    $s->execute([$userId]);
                    return $s->fetchAll(PDO::FETCH_COLUMN);
                })();
                respond(['sport' => $opt('sport'), 'bookmaker' => $opt('bookmaker'), 'market' => $opt('market')]);
            }

            [$whereSQL, $params] = betFilters($userId);
            $limit  = max(1, min((int)($_GET['limit'] ?? 50), 200));
            $offset = max((int)($_GET['offset'] ?? 0), 0);

            $count = $pdo->prepare("SELECT COUNT(*) FROM bets $whereSQL");
            $count->execute($params);

            $stmt = $pdo->prepare("SELECT * FROM bets $whereSQL ORDER BY bet_date DESC, id DESC LIMIT ? OFFSET ?");
            $stmt->execute([...$params, $limit, $offset]);
            respond(['total' => (int)$count->fetchColumn(), 'bets' => withSelections($pdo, $stmt->fetchAll())]);

        case 'POST':
            if (($_GET['action'] ?? '') === 'import') importCsv($pdo, $userId);
            [$cols, $sels] = validBet(jsonBody());
            $pdo->beginTransaction();
            $newId = insertBet($pdo, $userId, $cols, $sels);
            $pdo->commit();
            respond(fetchBet($pdo, $newId, $userId), 201);

        case 'PUT':
            if (!$id) respond(['error' => 'ID obrigatório.'], 422);
            if (!fetchBet($pdo, $id, $userId)) respond(['error' => 'Aposta não encontrada.'], 404);
            [$cols, $sels] = validBet(jsonBody());
            $set = implode(', ', array_map(fn($c) => "$c = ?", array_keys($cols)));
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE bets SET $set WHERE id = ? AND usuario_id = ?")->execute([...array_values($cols), $id, $userId]);
            saveSelections($pdo, $id, $sels);
            $pdo->commit();
            respond(fetchBet($pdo, $id, $userId));

        case 'PATCH':
            if (!$id) respond(['error' => 'ID obrigatório.'], 422);
            $bet = fetchBet($pdo, $id, $userId);
            if (!$bet) respond(['error' => 'Aposta não encontrada.'], 404);
            $b = jsonBody();
            [$cols] = validBet([...$bet, 'status' => $b['status'] ?? '', 'cashout' => $b['cashout'] ?? null, 'selections' => $bet['selections'] ?? []]);
            $pdo->prepare('UPDATE bets SET status = ?, profit = ? WHERE id = ? AND usuario_id = ?')
                ->execute([$cols['status'], $cols['profit'], $id, $userId]);
            respond(fetchBet($pdo, $id, $userId));

        case 'DELETE':
            if (!$id) respond(['error' => 'ID obrigatório.'], 422);
            $stmt = $pdo->prepare('DELETE FROM bets WHERE id = ? AND usuario_id = ?');
            $stmt->execute([$id, $userId]);
            if ($stmt->rowCount() === 0) respond(['error' => 'Aposta não encontrada.'], 404);
            respond(['success' => true, 'deleted_id' => $id]);

        default:
            respond(['error' => 'Método não permitido.'], 405);
    }
} catch (BetInvalid $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    respond(['error' => $e->getMessage()], 422);
}
