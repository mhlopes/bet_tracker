<?php
// ============================================================
// api/analysis.php — Análise: desempenho por categoria, sequências, drawdown e calendário
//   GET [?date_from&date_to]   (só apostas resolvidas; pendentes não têm resultado)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/../config/auth.php';

requireAuth();

$pdo = Database::getInstance();
$uid = currentUserId();

$where  = "usuario_id = ? AND status != 'Pending'";
$params = [$uid];
if (validDate($_GET['date_from'] ?? null)) { $where .= ' AND bet_date >= ?'; $params[] = $_GET['date_from']; }
if (validDate($_GET['date_to'] ?? null))   { $where .= ' AND bet_date <= ?'; $params[] = $_GET['date_to']; }

$query = function (string $sql, array $p) use ($pdo): array {
    $s = $pdo->prepare($sql);
    $s->execute($p);
    return $s->fetchAll();
};

// ── Desempenho agrupado por uma expressão ───────────────────
$groupBy = function (string $expr, string $order = 'profit DESC') use ($query, $where, $params): array {
    return $query("
        SELECT $expr AS label,
               COUNT(*)                         AS bets,
               SUM(status IN ('Win','HalfWin')) AS wins,
               SUM(stake)                       AS staked,
               SUM(profit)                      AS profit,
               ROUND(SUM(profit) / NULLIF(SUM(CASE WHEN status != 'Void' THEN stake END), 0) * 100, 2) AS roi_pct
        FROM bets WHERE $where
        GROUP BY label ORDER BY $order
        LIMIT 30", $params);
};

$oddRange = "CASE WHEN odd < 1.5 THEN '1.00–1.49' WHEN odd < 2 THEN '1.50–1.99' WHEN odd < 3 THEN '2.00–2.99'
                  WHEN odd < 5 THEN '3.00–4.99' ELSE '5.00+' END";

// ── Sequências e drawdown (uma passada cronológica) ─────────
$stmt = $pdo->prepare('SELECT banca_inicial, unidade FROM usuarios WHERE id = ?');
$stmt->execute([$uid]);
$u       = $stmt->fetch();
$banca   = (float)$u['banca_inicial'];
$unidade = (float)($u['unidade'] ?: round($banca / 100, 2));

$rows = $query("SELECT bet_date, status, profit FROM bets WHERE $where ORDER BY bet_date, id", $params);

$cur = 0; $maxWin = 0; $maxLoss = 0;   // sequência atual: >0 greens seguidos, <0 reds seguidos
$cum = 0.0; $peak = 0.0; $dd = 0.0; $ddPeakValue = $banca;
foreach ($rows as $r) {
    $isWin  = in_array($r['status'], ['Win', 'HalfWin'], true);
    $isLoss = in_array($r['status'], ['Loss', 'HalfLoss'], true);
    if ($isWin)  $cur = $cur > 0 ? $cur + 1 : 1;
    if ($isLoss) $cur = $cur < 0 ? $cur - 1 : -1;
    $maxWin  = max($maxWin, $cur);
    $maxLoss = max($maxLoss, -$cur);

    // Drawdown só do resultado das apostas (depósitos/saques não contam), medido sobre banca inicial + lucro
    $cum += (float)$r['profit'];
    if ($cum > $peak) $peak = $cum;
    if ($peak - $cum > $dd) { $dd = $peak - $cum; $ddPeakValue = $banca + $peak; }
}

// ── Calendário: lucro por dia nos últimos 12 meses ──────────
$calendar = $query("
    SELECT bet_date AS d, SUM(profit) AS profit, COUNT(*) AS bets
    FROM bets WHERE usuario_id = ? AND status != 'Pending' AND bet_date > DATE_SUB(CURDATE(), INTERVAL 1 YEAR)
    GROUP BY bet_date ORDER BY bet_date", [$uid]);

respond([
    'unidade'    => $unidade,
    'by_sport'     => $groupBy("COALESCE(sport, 'Sem esporte')"),
    'by_bookmaker' => $groupBy("COALESCE(bookmaker, 'Sem casa')"),
    'by_market'    => $groupBy("COALESCE(market, 'Sem mercado')"),
    'by_odd'       => $groupBy($oddRange, 'label'),
    'by_type'      => $groupBy("IF(is_multiple, 'Múltiplas', 'Simples')", 'label DESC'),
    'by_weekday'   => $groupBy('WEEKDAY(bet_date)', 'label'),   // 0 = segunda
    'streaks'    => ['current' => $cur, 'max_win' => $maxWin, 'max_loss' => $maxLoss],
    'drawdown'   => [
        'max'     => round($dd, 2),
        'max_pct' => $ddPeakValue > 0 ? round($dd / $ddPeakValue * 100, 2) : 0,
        'current' => round($peak - $cum, 2),
    ],
    'calendar'   => $calendar,
]);
