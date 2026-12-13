<?php
// ============================================================
// api/stats.php — Estatísticas do usuário
// Bankroll mescla apostas + transações por data.
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

requireAuth();

$pdo = Database::getInstance();
$uid = currentUserId();

// ── Mês exibido no gráfico de banca ─────────────────────────
$chartYear  = (int)($_GET['chart_year']  ?? date('Y'));
$chartMonth = (int)($_GET['chart_month'] ?? date('n'));
if ($chartMonth < 1 || $chartMonth > 12)    $chartMonth = (int)date('n');
if ($chartYear < 2000 || $chartYear > 2100) $chartYear  = (int)date('Y');
$monthStart = sprintf('%04d-%02d-01', $chartYear, $chartMonth);
$monthEnd   = date('Y-m-t', strtotime($monthStart));

// ── 1. KPIs globais + semana/mês/ano + acumulado pré-gráfico (1 varredura) ──
$stmt = $pdo->prepare("
    SELECT
        -- Pendentes ficam fora de tudo que é resultado (lucro 0) e entram só em pending_*
        COALESCE(SUM(status != 'Pending'), 0)                                       AS total_bets,
        COALESCE(SUM(CASE WHEN status != 'Pending' THEN stake END), 0)              AS total_staked,
        COALESCE(SUM(profit), 0)                                                     AS total_profit,
        COALESCE(SUM(status IN ('Win','HalfWin')), 0)                               AS wins,
        COALESCE(SUM(status IN ('Loss','HalfLoss')), 0)                             AS losses,
        COALESCE(SUM(status = 'Void'), 0)                                            AS voids,
        COALESCE(SUM(status = 'Cashout'), 0)                                         AS cashouts,
        COALESCE(SUM(status = 'Pending'), 0)                                         AS pending_bets,
        COALESCE(SUM(CASE WHEN status = 'Pending' THEN stake END), 0)               AS pending_stake,
        COALESCE(ROUND(SUM(profit) / NULLIF(SUM(CASE WHEN status NOT IN ('Void','Pending') THEN stake END), 0) * 100, 2), 0) AS roi_pct,
        COALESCE(ROUND(SUM(status IN ('Win','HalfWin')) / NULLIF(SUM(status IN ('Win','HalfWin','Loss','HalfLoss')), 0) * 100, 2), 0) AS win_rate,
        COALESCE(AVG(CASE WHEN status NOT IN ('Void','Pending') THEN odd END), 0) AS avg_odd,

        COALESCE(SUM(CASE WHEN YEARWEEK(bet_date, 1) = YEARWEEK(CURDATE(), 1) THEN profit END), 0) AS week_profit,
        COALESCE(SUM(YEARWEEK(bet_date, 1) = YEARWEEK(CURDATE(), 1) AND status != 'Pending'), 0) AS week_bets,

        COALESCE(SUM(CASE WHEN DATE_FORMAT(bet_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') THEN profit END), 0) AS month_profit,
        COALESCE(SUM(DATE_FORMAT(bet_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') AND status != 'Pending'), 0) AS month_bets,
        COALESCE(SUM(CASE WHEN DATE_FORMAT(bet_date, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m') AND status != 'Pending' THEN stake END), 0) AS month_staked,

        COALESCE(SUM(CASE WHEN YEAR(bet_date) = YEAR(CURDATE()) THEN profit END), 0) AS year_profit,
        COALESCE(SUM(YEAR(bet_date) = YEAR(CURDATE()) AND status != 'Pending'), 0) AS year_bets,

        COALESCE(SUM(CASE WHEN bet_date < ? THEN profit END), 0) AS profit_before_window
    FROM bets
    WHERE usuario_id = ?
");
$stmt->execute([$monthStart, $uid]);
$g = $stmt->fetch();

// ── 2. Banca inicial ────────────────────────────────────────
$stmt = $pdo->prepare('SELECT banca_inicial, unidade FROM usuarios WHERE id = ?');
$stmt->execute([$uid]);
$u = $stmt->fetch();
$bancaInicial = (float)($u['banca_inicial'] ?: 1000);
$unidade      = (float)($u['unidade'] ?: round($bancaInicial / 100, 2)); // padrão: 1% da banca inicial

// ── 3. Transações: total + acumulado antes do mês do gráfico ──
$stmt = $pdo->prepare("
    SELECT
        COALESCE(SUM(IF(tipo = 'deposito', valor, -valor)), 0)                  AS total,
        COALESCE(SUM(CASE WHEN data < ? THEN IF(tipo = 'deposito', valor, -valor) END), 0) AS before_window
    FROM transacoes WHERE usuario_id = ?
");
$stmt->execute([$monthStart, $uid]);
$tx = $stmt->fetch();

// ── 4. Evolução diária do mês selecionado ───────────────────
$stmt = $pdo->prepare("
    SELECT
        day_date AS bet_date,
        SUM(daily_change) AS daily_profit,
        SUM(SUM(daily_change)) OVER (ORDER BY day_date) AS cumulative_profit
    FROM (
        SELECT bet_date AS day_date, profit AS daily_change
        FROM bets WHERE usuario_id = ? AND bet_date BETWEEN ? AND ?
        UNION ALL
        SELECT data, IF(tipo = 'deposito', valor, -valor)
        FROM transacoes WHERE usuario_id = ? AND data BETWEEN ? AND ?
    ) combined
    GROUP BY day_date
    ORDER BY day_date
");
$stmt->execute([$uid, $monthStart, $monthEnd, $uid, $monthStart, $monthEnd]);
$bankroll = $stmt->fetchAll();

// ── 5. Performance mensal (últimos 12 meses) ────────────────
$stmt = $pdo->prepare("
    SELECT
        DATE_FORMAT(bet_date, '%Y-%m') AS month,
        COALESCE(SUM(profit), 0)       AS profit,
        COALESCE(SUM(CASE WHEN status != 'Void' THEN stake END), 0) AS staked, -- base do ROI: anulada não conta (igual ao ROI geral)
        SUM(status != 'Pending')       AS bets,
        SUM(status IN ('Win','HalfWin')) AS wins
    FROM bets
    WHERE usuario_id = ? AND status != 'Pending' AND bet_date >= DATE_SUB(CURDATE(), INTERVAL 12 MONTH)
    GROUP BY month
    ORDER BY month
");
$stmt->execute([$uid]);
$monthly = $stmt->fetchAll();

// ── 6. Últimas 7 apostas ────────────────────────────────────
$stmt = $pdo->prepare("
    SELECT id, bet_date, event_name, stake, odd, status, profit
    FROM bets WHERE usuario_id = ?
    ORDER BY bet_date DESC, id DESC
    LIMIT 7
");
$stmt->execute([$uid]);
$recent = $stmt->fetchAll();

$pick = fn(array $keys) => array_intersect_key($g, array_flip($keys));

respond([
    'user'                 => currentUser(),
    'banca_inicial'        => $bancaInicial,
    'unidade'              => $unidade,
    'total_transacoes'     => (float)$tx['total'],
    'profit_before_window' => (float)$g['profit_before_window'] + (float)$tx['before_window'],
    'chart_year'           => $chartYear,
    'chart_month'          => $chartMonth,
    'global'               => $pick(['total_bets', 'total_staked', 'total_profit', 'wins', 'losses', 'voids', 'cashouts', 'pending_bets', 'pending_stake', 'roi_pct', 'win_rate', 'avg_odd']),
    'week'                 => $pick(['week_profit', 'week_bets']),
    'month'                => $pick(['month_profit', 'month_bets', 'month_staked']),
    'year'                 => $pick(['year_profit', 'year_bets']),
    'bankroll'             => $bankroll,
    'monthly'              => $monthly,
    'recent'               => $recent,
]);
