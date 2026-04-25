<?php
// ============================================================
// api/transacoes.php — Listagem e exclusão de transações
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

requireAuth();

$pdo = Database::getInstance();
$uid = currentUserId();

function respond(mixed $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── DELETE ───────────────────────────────────────────────────
if ($method === 'DELETE') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) respond(['error' => 'ID inválido.'], 400);

    $stmt = $pdo->prepare('DELETE FROM transacoes WHERE id = ? AND usuario_id = ?');
    $stmt->execute([$id, $uid]);

    if ($stmt->rowCount() === 0) respond(['error' => 'Transação não encontrada.'], 404);
    respond(['success' => true]);
}

// ── GET — listagem ───────────────────────────────────────────
if ($method === 'GET') {
    $limit    = min((int)($_GET['limit']  ?? 15), 100);
    $offset   = max((int)($_GET['offset'] ?? 0), 0);
    $tipo     = $_GET['tipo']      ?? '';
    $dateFrom = $_GET['date_from'] ?? '';
    $dateTo   = $_GET['date_to']   ?? '';

    $where  = ['usuario_id = ?'];
    $params = [$uid];

    if (in_array($tipo, ['deposito','saque'], true)) {
        $where[]  = 'tipo = ?';
        $params[] = $tipo;
    }
    if ($dateFrom) { $where[] = 'data >= ?'; $params[] = $dateFrom; }
    if ($dateTo)   { $where[] = 'data <= ?'; $params[] = $dateTo;   }

    $whereSQL = implode(' AND ', $where);

    // Total
    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transacoes WHERE $whereSQL");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Totais para KPIs (sem paginação, só os filtros de tipo/data)
    $totaisStmt = $pdo->prepare("
        SELECT
            COALESCE(SUM(CASE WHEN tipo='deposito' THEN valor ELSE 0 END), 0) AS depositos,
            COALESCE(SUM(CASE WHEN tipo='saque'    THEN valor ELSE 0 END), 0) AS saques
        FROM transacoes WHERE $whereSQL
    ");
    $totaisStmt->execute($params);
    $totais = $totaisStmt->fetch();

    // Linhas paginadas
    $rowsStmt = $pdo->prepare("
        SELECT id, data, tipo, valor, descricao, created_at
        FROM transacoes
        WHERE $whereSQL
        ORDER BY data DESC, id DESC
        LIMIT ? OFFSET ?
    ");
    $rowsStmt->execute([...$params, $limit, $offset]);
    $rows = $rowsStmt->fetchAll();

    respond(['total' => $total, 'totais' => $totais, 'rows' => $rows]);
}

respond(['error' => 'Método não permitido.'], 405);
