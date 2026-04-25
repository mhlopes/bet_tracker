<?php
// ============================================================
// api/bets.php — CRUD de Apostas (v2 Multi-tenant)
// TODAS as queries filtram por usuario_id da sessão ativa.
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');

// ── Guarda de autenticação ───────────────────────────────────
requireAuth();

$method    = $_SERVER['REQUEST_METHOD'];
$pdo       = Database::getInstance();
$userId    = currentUserId(); // int seguro da sessão

// ============================================================
// Helpers
// ============================================================

function sanitize(string $value): string
{
    return htmlspecialchars(strip_tags(trim($value)), ENT_QUOTES, 'UTF-8');
}

function respond(mixed $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

// ============================================================
// Rotas
// ============================================================

switch ($method) {

    // ── GET: listar apostas DO USUÁRIO LOGADO ────────────────
    case 'GET':
        $id = isset($_GET['id']) ? (int)$_GET['id'] : null;

        if ($id) {
            // ⚠️ O AND usuario_id = ? é essencial para o isolamento
            $stmt = $pdo->prepare(
                'SELECT * FROM bets WHERE id = ? AND usuario_id = ?'
            );
            $stmt->execute([$id, $userId]);
            $bet = $stmt->fetch();
            respond($bet ?: ['error' => 'Aposta não encontrada'], $bet ? 200 : 404);
        }

        // Filtros opcionais
        $where  = ['usuario_id = ?'];
        $params = [$userId];

        if (!empty($_GET['status'])) {
            $where[]  = 'status = ?';
            $params[] = sanitize($_GET['status']);
        }
        if (!empty($_GET['date_from'])) {
            $where[]  = 'bet_date >= ?';
            $params[] = sanitize($_GET['date_from']);
        }
        if (!empty($_GET['date_to'])) {
            $where[]  = 'bet_date <= ?';
            $params[] = sanitize($_GET['date_to']);
        }

        $whereSQL = 'WHERE ' . implode(' AND ', $where);
        $limit    = min((int)($_GET['limit'] ?? 50), 200);
        $offset   = max((int)($_GET['offset'] ?? 0), 0);

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM bets $whereSQL");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $params[] = $limit;
        $params[] = $offset;
        $stmt = $pdo->prepare(
            "SELECT * FROM bets $whereSQL ORDER BY bet_date DESC, id DESC LIMIT ? OFFSET ?"
        );
        $stmt->execute($params);

        respond(['total' => $total, 'bets' => $stmt->fetchAll()]);
        break;

    // ── POST: criar aposta vinculada ao usuário ──────────────
    case 'POST':
        $body = json_decode(file_get_contents('php://input'), true);

        $required = ['bet_date', 'event_name', 'stake', 'odd', 'status'];
        foreach ($required as $field) {
            if (empty($body[$field])) {
                respond(['error' => "Campo obrigatório: $field"], 422);
            }
        }

        $status = sanitize($body['status']);
        if (!in_array($status, ['Win', 'Loss', 'Void'], true)) {
            respond(['error' => 'Status inválido.'], 422);
        }

        $stake = (float)$body['stake'];
        $odd   = (float)$body['odd'];
        if ($stake <= 0 || $odd < 1) {
            respond(['error' => 'Stake > 0 e Odd >= 1.'], 422);
        }

        // usuario_id inserido diretamente da sessão — nunca do body do request
        $stmt = $pdo->prepare(
            'INSERT INTO bets (usuario_id, bet_date, event_name, stake, odd, status, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,                              // ← da sessão, não do request
            sanitize($body['bet_date']),
            sanitize($body['event_name']),
            $stake,
            $odd,
            $status,
            sanitize($body['notes'] ?? ''),
        ]);

        $newId = (int)$pdo->lastInsertId();
        $fetch = $pdo->prepare('SELECT * FROM bets WHERE id = ? AND usuario_id = ?');
        $fetch->execute([$newId, $userId]);
        respond($fetch->fetch(), 201);
        break;

        // Cálculo do profit no PHP (sem depender de TRIGGER no banco)
        $profit = match($status) {
            'Win'  => round($stake * ($odd - 1), 2),
            'Loss' => -$stake,
            default => 0.0,
        };

        // usuario_id inserido diretamente da sessão — nunca do body do request
        $stmt = $pdo->prepare(
            'INSERT INTO bets (usuario_id, bet_date, event_name, stake, odd, status, profit, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $userId,                              // ← da sessão, não do request
            sanitize($body['bet_date']),
            sanitize($body['event_name']),
            $stake,
            $odd,
            $status,
            $profit,
            sanitize($body['notes'] ?? ''),
        ]);

        $newId = (int)$pdo->lastInsertId();
        $fetch = $pdo->prepare('SELECT * FROM bets WHERE id = ? AND usuario_id = ?');
        $fetch->execute([$newId, $userId]);
        respond($fetch->fetch(), 201);
        break;

    // ── PUT: atualizar SOMENTE apostas do usuário ────────────
    case 'PUT':
        $id   = (int)($_GET['id'] ?? 0);
        $body = json_decode(file_get_contents('php://input'), true);

        if (!$id) respond(['error' => 'ID obrigatório.'], 422);

        // Verifica que a aposta existe E pertence ao usuário logado
        $check = $pdo->prepare('SELECT id FROM bets WHERE id = ? AND usuario_id = ?');
        $check->execute([$id, $userId]);
        if (!$check->fetch()) respond(['error' => 'Aposta não encontrada.'], 404);

        $status = sanitize($body['status'] ?? '');
        if (!in_array($status, ['Win', 'Loss', 'Void'], true)) {
            respond(['error' => 'Status inválido.'], 422);
        }

        $stake = (float)($body['stake'] ?? 0);
        $odd   = (float)($body['odd']   ?? 0);
        if ($stake <= 0 || $odd < 1) respond(['error' => 'Stake > 0 e Odd >= 1.'], 422);

        $stmt = $pdo->prepare(
            'UPDATE bets
             SET bet_date = ?, event_name = ?, stake = ?, odd = ?, status = ?, notes = ?
             WHERE id = ? AND usuario_id = ?'   // Dupla verificação no UPDATE
        );
        $stmt->execute([
            sanitize($body['bet_date']    ?? ''),
            sanitize($body['event_name']  ?? ''),
            $stake, $odd, $status,
            sanitize($body['notes']       ?? ''),
            $id, $userId,
        ]);

        $fetch = $pdo->prepare('SELECT * FROM bets WHERE id = ? AND usuario_id = ?');
        $fetch->execute([$id, $userId]);
        respond($fetch->fetch());
        break;

    // ── DELETE: remover SOMENTE apostas do usuário ───────────
    case 'DELETE':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) respond(['error' => 'ID obrigatório.'], 422);

        // AND usuario_id garante que só deleta o próprio dado
        $stmt = $pdo->prepare('DELETE FROM bets WHERE id = ? AND usuario_id = ?');
        $stmt->execute([$id, $userId]);

        if ($stmt->rowCount() === 0) respond(['error' => 'Aposta não encontrada.'], 404);

        respond(['success' => true, 'deleted_id' => $id]);
        break;

    default:
        respond(['error' => 'Método não permitido.'], 405);
}
