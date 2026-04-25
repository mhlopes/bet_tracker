<?php
// Suprime qualquer output de erro do PHP antes dos headers JSON
ini_set('display_errors', '0');
error_reporting(0);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');

requireAuth();

$pdo = Database::getInstance();
$uid = currentUserId();

function respond($data, $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];

// ── GET — Listar transações ──────────────────────────────────
if ($method === 'GET') {
    $limit  = max(1, min(100, (int)($_GET['limit']  ?? 15)));
    $offset = max(0, (int)($_GET['offset'] ?? 0));
    $tipo   = $_GET['tipo']      ?? '';
    $from   = $_GET['date_from'] ?? '';
    $to     = $_GET['date_to']   ?? '';

    $where  = ['usuario_id = ?'];
    $params = [$uid];

    if (in_array($tipo, ['deposito','saque'], true)) {
        $where[]  = 'tipo = ?';
        $params[] = $tipo;
    }
    if ($from) { $where[] = 'data >= ?'; $params[] = $from; }
    if ($to)   { $where[] = 'data <= ?'; $params[] = $to;   }

    $w = implode(' AND ', $where);

    try {
        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM transacoes WHERE $w");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $aggStmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN tipo='deposito' THEN valor ELSE 0 END), 0) AS total_depositos,
                COALESCE(SUM(CASE WHEN tipo='saque'    THEN valor ELSE 0 END), 0) AS total_saques,
                COUNT(CASE WHEN tipo='deposito' THEN 1 END) AS count_depositos,
                COUNT(CASE WHEN tipo='saque'    THEN 1 END) AS count_saques
            FROM transacoes WHERE $w
        ");
        $aggStmt->execute($params);
        $agg = $aggStmt->fetch(PDO::FETCH_ASSOC);

        $listStmt = $pdo->prepare(
            "SELECT id, data, tipo, valor, descricao, created_at
             FROM transacoes WHERE $w
             ORDER BY data DESC, id DESC
             LIMIT $limit OFFSET $offset"
        );
        $listStmt->execute($params);
        $rows = $listStmt->fetchAll(PDO::FETCH_ASSOC);

        respond([
            'total'           => $total,
            'total_depositos' => $agg['total_depositos'],
            'total_saques'    => $agg['total_saques'],
            'count_depositos' => $agg['count_depositos'],
            'count_saques'    => $agg['count_saques'],
            'transacoes'      => $rows,
        ]);
    } catch (Exception $e) {
        respond(['error' => $e->getMessage()], 500);
    }
}

// ── POST — Criar transação ───────────────────────────────────
if ($method === 'POST') {
    try {
        $body  = json_decode(file_get_contents('php://input'), true);

        if (!$body) {
            respond(['error' => 'Dados inválidos.'], 400);
        }

        $tipo  = $body['tipo']      ?? '';
        $valor = (float)($body['valor'] ?? 0);
        $desc  = trim($body['descricao'] ?? '');
        $data  = trim($body['data']      ?? date('Y-m-d'));

        if (!in_array($tipo, ['deposito','saque'], true)) {
            respond(['error' => 'Tipo inválido.'], 400);
        }
        if ($valor <= 0) {
            respond(['error' => 'Valor deve ser maior que zero.'], 400);
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $data)) {
            respond(['error' => 'Data inválida.'], 400);
        }

        $ins = $pdo->prepare('
            INSERT INTO transacoes (usuario_id, data, tipo, valor, descricao)
            VALUES (?, ?, ?, ?, ?)
        ');
        $ins->execute([$uid, $data, $tipo, $valor, $desc ?: null]);

        respond(['success' => true, 'tipo' => $tipo, 'valor' => $valor, 'data' => $data]);

    } catch (Exception $e) {
        respond(['error' => $e->getMessage()], 500);
    }
}

// ── DELETE — Excluir transação ───────────────────────────────
if ($method === 'DELETE') {
    try {
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) respond(['error' => 'ID inválido.'], 400);

        $del = $pdo->prepare('DELETE FROM transacoes WHERE id = ? AND usuario_id = ?');
        $del->execute([$id, $uid]);

        if ($del->rowCount() === 0) {
            respond(['error' => 'Transação não encontrada.'], 404);
        }

        respond(['success' => true]);

    } catch (Exception $e) {
        respond(['error' => $e->getMessage()], 500);
    }
}

respond(['error' => 'Método não permitido.'], 405);