<?php
// ============================================================
// api/bets.php — CRUD de Apostas
// Dados são gravados crus (apenas trim/limite); o escape acontece na saída (frontend).
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAuth();

$pdo    = Database::getInstance();
$userId = currentUserId();

const BET_STATUS = ['Win', 'Loss', 'Void'];

function calcProfit(string $status, float $stake, float $odd): float
{
    return match ($status) {
        'Win'   => round($stake * ($odd - 1), 2),
        'Loss'  => round(-$stake, 2),
        default => 0.0,
    };
}

// Valida e normaliza o corpo de POST/PUT; responde 422 em caso de erro
function validBet(array $b): array
{
    $date   = $b['bet_date'] ?? '';
    $event  = trim((string)($b['event_name'] ?? ''));
    $notes  = trim((string)($b['notes'] ?? ''));
    $status = $b['status'] ?? '';
    $stake  = filter_var($b['stake'] ?? null, FILTER_VALIDATE_FLOAT);
    $odd    = filter_var($b['odd'] ?? null, FILTER_VALIDATE_FLOAT);

    if (!validDate($date))                          respond(['error' => 'Data inválida.'], 422);
    if ($event === '' || mb_strlen($event) > 255 || !mb_check_encoding($event . $notes, 'UTF-8')) respond(['error' => 'Evento obrigatório (máx. 255 caracteres).'], 422);
    if (mb_strlen($notes) > 2000)                   respond(['error' => 'Notas muito longas (máx. 2000).'], 422);
    if (!in_array($status, BET_STATUS, true))       respond(['error' => 'Status inválido.'], 422);
    if ($stake === false || $stake <= 0 || $stake > 99999999) respond(['error' => 'Stake deve ser maior que zero.'], 422);
    if ($odd === false || $odd < 1 || $odd > 9999)  respond(['error' => 'Odd deve ser ≥ 1.'], 422);

    return [$date, $event, round($stake, 2), round($odd, 4), $status, calcProfit($status, $stake, $odd), $notes];
}

function fetchBet(PDO $pdo, int $id, int $userId): array|false
{
    $stmt = $pdo->prepare('SELECT * FROM bets WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $userId]);
    return $stmt->fetch();
}

$id = (int)($_GET['id'] ?? 0);

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        if ($id) {
            $bet = fetchBet($pdo, $id, $userId);
            $bet ? respond($bet) : respond(['error' => 'Aposta não encontrada.'], 404);
        }

        $where  = ['usuario_id = ?'];
        $params = [$userId];
        if (in_array($_GET['status'] ?? '', BET_STATUS, true)) { $where[] = 'status = ?';    $params[] = $_GET['status']; }
        if (validDate($_GET['date_from'] ?? null))           { $where[] = 'bet_date >= ?'; $params[] = $_GET['date_from']; }
        if (validDate($_GET['date_to'] ?? null))             { $where[] = 'bet_date <= ?'; $params[] = $_GET['date_to']; }
        $whereSQL = 'WHERE ' . implode(' AND ', $where);

        $limit  = max(1, min((int)($_GET['limit'] ?? 50), 200));
        $offset = max((int)($_GET['offset'] ?? 0), 0);

        $count = $pdo->prepare("SELECT COUNT(*) FROM bets $whereSQL");
        $count->execute($params);

        $stmt = $pdo->prepare("SELECT * FROM bets $whereSQL ORDER BY bet_date DESC, id DESC LIMIT ? OFFSET ?");
        $stmt->execute([...$params, $limit, $offset]);
        respond(['total' => (int)$count->fetchColumn(), 'bets' => $stmt->fetchAll()]);

    case 'POST':
        $stmt = $pdo->prepare(
            'INSERT INTO bets (bet_date, event_name, stake, odd, status, profit, notes, usuario_id)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([...validBet(jsonBody()), $userId]);
        respond(fetchBet($pdo, (int)$pdo->lastInsertId(), $userId), 201);

    case 'PUT':
        if (!$id) respond(['error' => 'ID obrigatório.'], 422);
        if (!fetchBet($pdo, $id, $userId)) respond(['error' => 'Aposta não encontrada.'], 404);

        $stmt = $pdo->prepare(
            'UPDATE bets SET bet_date = ?, event_name = ?, stake = ?, odd = ?, status = ?, profit = ?, notes = ?
             WHERE id = ? AND usuario_id = ?'
        );
        $stmt->execute([...validBet(jsonBody()), $id, $userId]);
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
