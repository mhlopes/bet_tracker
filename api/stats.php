<?php
// ============================================================
// api/stats.php — Estatísticas por Usuário (v3)
// Bankroll mescla apostas + transações por data
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

requireAuth();

$pdo  = Database::getInstance();
$uid  = currentUserId();
$user = currentUser();

function respond(mixed $data, int $code = 200): void
{
    http_response_code($code);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    exit;
}

// ── 1. KPIs Globais ─────────────────────────────────────────
$globalStmt = $pdo->prepare("
    SELECT
        COUNT(*)                                                          AS total_bets,
        COALESCE(SUM(stake), 0)                                          AS total_staked,
        COALESCE(SUM(profit), 0)                                         AS total_profit,
        COALESCE(SUM(CASE WHEN status = 'Win'  THEN 1 ELSE 0 END), 0)   AS wins,
        COALESCE(SUM(CASE WHEN status = 'Loss' THEN 1 ELSE 0 END), 0)   AS losses,
        COALESCE(SUM(CASE WHEN status = 'Void' THEN 1 ELSE 0 END), 0)   AS voids,
        COALESCE(ROUND(
            SUM(profit) /
            NULLIF(SUM(CASE WHEN status != 'Void' THEN stake END), 0)
            * 100, 2), 0)                                                AS roi_pct,
        COALESCE(ROUND(
            SUM(CASE WHEN status = 'Win' THEN 1 ELSE 0 END) /
            NULLIF(SUM(CASE WHEN status IN ('Win','Loss') THEN 1 ELSE 0 END), 0)
            * 100, 2), 0)                                                AS win_rate,
        COALESCE(AVG(CASE WHEN status != 'Void' THEN odd END), 0)       AS avg_odd
    FROM bets
    WHERE usuario_id = ?
");
$globalStmt->execute([$uid]);
$global = $globalStmt->fetch();

// ── 2. Performance do Mês Atual ─────────────────────────────
$monthStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(profit), 0) AS month_profit,
        COUNT(*)                 AS month_bets,
        COALESCE(SUM(stake), 0)  AS month_staked
    FROM bets
    WHERE usuario_id = ?
      AND YEAR(bet_date)  = YEAR(CURDATE())
      AND MONTH(bet_date) = MONTH(CURDATE())
");
$monthStmt->execute([$uid]);
$month = $monthStmt->fetch();

// ── 3. Performance do Ano Atual ─────────────────────────────
$yearStmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(profit), 0) AS year_profit,
        COUNT(*)                 AS year_bets
    FROM bets
    WHERE usuario_id = ?
      AND YEAR(bet_date) = YEAR(CURDATE())
");
$yearStmt->execute([$uid]);
$year = $yearStmt->fetch();

// ── 4. Banca inicial ─────────────────────────────────────────
$bancaStmt = $pdo->prepare('SELECT banca_inicial FROM usuarios WHERE id = ?');
$bancaStmt->execute([$uid]);
$bancaInicial = (float)($bancaStmt->fetchColumn() ?: 1000);

// ── 5. Total de transações (saque/depósito) ──────────────────
$txTotalStmt = $pdo->prepare("
    SELECT COALESCE(SUM(CASE WHEN tipo='deposito' THEN valor ELSE -valor END), 0)
    FROM transacoes WHERE usuario_id = ?
");
$txTotalStmt->execute([$uid]);
$totalTransacoes = (float)$txTotalStmt->fetchColumn();

// ── 6. Acumulado ANTES da janela de 90 dias ──────────────────
// Inclui tanto lucros de apostas quanto transações anteriores à janela
$preWinBetsStmt = $pdo->prepare("
    SELECT COALESCE(SUM(profit), 0)
    FROM bets
    WHERE usuario_id = ? AND bet_date < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
");
$preWinBetsStmt->execute([$uid]);
$preWinBets = (float)$preWinBetsStmt->fetchColumn();

$preWinTxStmt = $pdo->prepare("
    SELECT COALESCE(SUM(CASE WHEN tipo='deposito' THEN valor ELSE -valor END), 0)
    FROM transacoes
    WHERE usuario_id = ? AND data < DATE_SUB(CURDATE(), INTERVAL 90 DAY)
");
$preWinTxStmt->execute([$uid]);
$preWinTx = (float)$preWinTxStmt->fetchColumn();

$profitBeforeWindow = $preWinBets + $preWinTx;

// ── 7. Evolução diária — apostas + transações mescladas ──────
// UNION ALL de lucros por dia (bets) e ajustes por dia (transacoes)
// Depois agrupa por dia e aplica window function para acumulado
$bankrollStmt = $pdo->prepare("
    SELECT
        day_date                                     AS bet_date,
        SUM(daily_change)                            AS daily_profit,
        SUM(SUM(daily_change)) OVER (
            ORDER BY day_date
            ROWS BETWEEN UNBOUNDED PRECEDING AND CURRENT ROW
        )                                            AS cumulative_profit
    FROM (
        SELECT bet_date AS day_date, SUM(profit) AS daily_change
        FROM bets
        WHERE usuario_id = ?
          AND bet_date >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
        GROUP BY bet_date

        UNION ALL

        SELECT data AS day_date,
               SUM(CASE WHEN tipo='deposito' THEN valor ELSE -valor END) AS daily_change
        FROM transacoes
        WHERE usuario_id = ?
          AND data >= DATE_SUB(CURDATE(), INTERVAL 90 DAY)
        GROUP BY data
    ) combined
    GROUP BY day_date
    ORDER BY day_date ASC
");
$bankrollStmt->execute([$uid, $uid]);
$bankroll = $bankrollStmt->fetchAll();

// ── 8. Performance Mensal (últimos 12 meses) ─────────────────
$monthlyStmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(bet_date, '%Y-%m')  AS month,
        DATE_FORMAT(bet_date, '%b/%Y')  AS month_label,
        COALESCE(SUM(profit), 0)        AS profit,
        COALESCE(SUM(stake), 0)         AS staked,
        COUNT(*)                        AS bets,
        SUM(CASE WHEN status='Win' THEN 1 ELSE 0 END) AS wins
    FROM bets
    WHERE usuario_id = ?
      AND bet_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY DATE_FORMAT(bet_date, '%Y-%m')
    ORDER BY month ASC
");
$monthlyStmt->execute([$uid]);
$monthly = $monthlyStmt->fetchAll();

// ── 9. Últimas 7 apostas ─────────────────────────────────────
$recentStmt = $pdo->prepare("
    SELECT id, bet_date, event_name, stake, odd, status, profit
    FROM bets
    WHERE usuario_id = ?
    ORDER BY bet_date DESC, id DESC
    LIMIT 7
");
$recentStmt->execute([$uid]);
$recent = $recentStmt->fetchAll();

// ── Resposta ─────────────────────────────────────────────────
respond([
    'user'                 => $user,
    'banca_inicial'        => $bancaInicial,
    'total_transacoes'     => $totalTransacoes,
    'profit_before_window' => $profitBeforeWindow,
    'global'               => $global,
    'month'                => $month,
    'year'                 => $year,
    'bankroll'             => $bankroll,
    'monthly'              => $monthly,
    'recent'               => $recent,
]);
