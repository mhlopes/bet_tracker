<?php
// ============================================================
// api/wallet.php — Transações (depósito/saque): listar, criar, excluir
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

requireAuth();

$pdo = Database::getInstance();
$uid = currentUserId();

const TX_TIPOS = ['deposito', 'saque'];

switch ($_SERVER['REQUEST_METHOD']) {
    case 'GET':
        $limit  = max(1, min(100, (int)($_GET['limit'] ?? 15)));
        $offset = max(0, (int)($_GET['offset'] ?? 0));

        $where  = ['usuario_id = ?'];
        $params = [$uid];
        if (in_array($_GET['tipo'] ?? '', TX_TIPOS, true)) { $where[] = 'tipo = ?';  $params[] = $_GET['tipo']; }
        if (validDate($_GET['date_from'] ?? null))        { $where[] = 'data >= ?'; $params[] = $_GET['date_from']; }
        if (validDate($_GET['date_to'] ?? null))          { $where[] = 'data <= ?'; $params[] = $_GET['date_to']; }
        $w = implode(' AND ', $where);

        $agg = $pdo->prepare("
            SELECT
                COUNT(*) AS total,
                COALESCE(SUM(IF(tipo = 'deposito', valor, 0)), 0) AS total_depositos,
                COALESCE(SUM(IF(tipo = 'saque',    valor, 0)), 0) AS total_saques,
                COALESCE(SUM(tipo = 'deposito'), 0) AS count_depositos,
                COALESCE(SUM(tipo = 'saque'), 0)    AS count_saques
            FROM transacoes WHERE $w
        ");
        $agg->execute($params);

        $list = $pdo->prepare("
            SELECT id, data, tipo, valor, descricao, created_at
            FROM transacoes WHERE $w
            ORDER BY data DESC, id DESC
            LIMIT ? OFFSET ?
        ");
        $list->execute([...$params, $limit, $offset]);

        respond([...$agg->fetch(), 'transacoes' => $list->fetchAll()]);

    case 'POST':
        $body  = jsonBody();
        $tipo  = $body['tipo'] ?? '';
        $valor = filter_var($body['valor'] ?? null, FILTER_VALIDATE_FLOAT);
        $desc  = is_string($body['descricao'] ?? null) ? trim($body['descricao']) : '';
        $data  = $body['data'] ?? date('Y-m-d');

        if (!in_array($tipo, TX_TIPOS, true))                respond(['error' => 'Tipo inválido.'], 422);
        if ($valor === false || $valor <= 0 || $valor > 99999999) respond(['error' => 'Valor deve ser maior que zero.'], 422);
        if (!validDate($data))                               respond(['error' => 'Data inválida.'], 422);
        if (mb_strlen($desc) > 255)                          respond(['error' => 'Descrição muito longa (máx. 255).'], 422);

        $pdo->prepare('INSERT INTO transacoes (usuario_id, data, tipo, valor, descricao) VALUES (?, ?, ?, ?, ?)')
            ->execute([$uid, $data, $tipo, round($valor, 2), $desc ?: null]);

        respond(['success' => true, 'tipo' => $tipo, 'valor' => $valor, 'data' => $data], 201);

    case 'DELETE':
        $id = (int)($_GET['id'] ?? 0);
        if (!$id) respond(['error' => 'ID inválido.'], 422);

        $del = $pdo->prepare('DELETE FROM transacoes WHERE id = ? AND usuario_id = ?');
        $del->execute([$id, $uid]);
        if ($del->rowCount() === 0) respond(['error' => 'Transação não encontrada.'], 404);
        respond(['success' => true]);

    default:
        respond(['error' => 'Método não permitido.'], 405);
}
