<?php
// ============================================================
// index.php — Dashboard (SPA leve: páginas alternadas via JS)
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

requireAuth();

$user = currentUser();
$e    = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
$icon = fn(string $id, string $cls = '') => "<svg class=\"icon $cls\" aria-hidden=\"true\"><use href=\"assets/icons.svg#$id\"/></svg>";
// Foto do usuário ou a inicial do nome; data-avatar permite o JS atualizar todas de uma vez
$avatar = fn(string $cls = '') => '<div class="avatar ' . $cls . '" data-avatar aria-hidden="true">'
    . ($user['avatar'] ? '<img src="' . $e($user['avatar']) . '" alt="">' : $e(mb_strtoupper(mb_substr($user['nome'], 0, 1))))
    . '</div>';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf" content="<?= csrfToken() ?>">
    <title>BetTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Geist+Mono:wght@400;500&family=Instrument+Serif:ital@0;1&display=swap">
    <link rel="stylesheet" href="assets/app.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js" defer></script>
    <script src="assets/app.js" defer></script>
</head>
<body>
<div class="app">

    <nav class="rail" aria-label="Principal">
        <a class="brand" href="index.php"><svg class="icon"><use href="assets/icons.svg#mark"/></svg><span class="brand-name">Bet<em>tracker</em></span></a>

        <button class="nav-item" data-page="dashboard"><?= $icon('dashboard') ?><span>Painel</span></button>
        <button class="nav-item" data-page="apostas"><?= $icon('list') ?><span>Apostas</span></button>
        <button class="nav-item" data-page="analise"><?= $icon('chart') ?><span>Análise</span></button>
        <button class="nav-item" data-page="carteira"><?= $icon('wallet') ?><span>Carteira</span></button>
        <button class="nav-item" data-page="perfil"><?= $icon('user') ?><span>Perfil</span></button>

        <div class="rail-foot">
            <button class="who" data-page="perfil" aria-label="Editar perfil">
                <?= $avatar() ?>
                <span class="who-text">
                    <span class="who-name" data-user-nome><?= $e($user['nome']) ?></span>
                    <span class="who-mail" data-user-email><?= $e($user['email']) ?></span>
                </span>
            </button>
            <a href="logout.php" class="nav-item"><?= $icon('logout') ?><span>Sair</span></a>
        </div>
    </nav>

    <main class="main">

        <!-- ── PAINEL ─────────────────────────────────────── -->
        <section id="page-dashboard" class="page reveal" hidden>
            <header class="head">
                <div>
                    <h1>Painel</h1>
                    <p id="greeting">&nbsp;</p>
                </div>
                <div class="head-actions">
                    <button class="btn btn-ghost" data-action="open-wallet"><?= $icon('wallet') ?>Carteira</button>
                    <button class="btn btn-primary" data-action="new-bet"><?= $icon('plus') ?>Nova aposta</button>
                </div>
            </header>

            <?php if (isset($_GET['welcome'])): ?>
            <div class="alert alert-success banner" role="status">Conta criada. Bem-vindo, <?= $e($user['nome']) ?>! Registre sua primeira aposta.</div>
            <?php endif; ?>
            <?php if (isset($_GET['senha'])): ?>
            <div class="alert alert-success banner" role="status">Senha redefinida. Outras sessões abertas da sua conta foram encerradas.</div>
            <?php endif; ?>

            <div class="hero">
                <div>
                    <div class="label">Banca atual</div>
                    <div class="hero-value" id="banca"><span class="skel lg"></span></div>
                </div>
                <div class="hero-meta">
                    <div><span class="label">Lucro total</span><span class="num" id="hero-profit">—</span></div>
                    <div><span class="label">ROI</span><span class="num" id="hero-roi">—</span></div>
                    <div><span class="label">Acerto</span><span class="num" id="hero-winrate">—</span></div>
                </div>
            </div>

            <div class="kpis" id="kpis">
                <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="kpi"><span class="skel"></span><span class="skel lg"></span></div>
                <?php endfor; ?>
            </div>

            <div class="grid-2">
                <div class="card">
                    <div class="card-head">
                        <h2 class="card-title">Evolução da banca</h2>
                        <div class="stepper">
                            <button class="btn btn-icon" data-action="chart-month" data-dir="-1" aria-label="Mês anterior"><?= $icon('chevron-left') ?></button>
                            <span class="chip" id="chart-month-label" aria-live="polite">—</span>
                            <button class="btn btn-icon" data-action="chart-month" data-dir="1" id="chart-next" aria-label="Próximo mês"><?= $icon('chevron-right') ?></button>
                        </div>
                    </div>
                    <div class="chart-box"><canvas id="chart-bankroll" aria-label="Gráfico da evolução da banca no mês" role="img"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-head"><h2 class="card-title">Resultados</h2><span class="chip">total</span></div>
                    <div class="chart-box"><canvas id="chart-pie" aria-label="Distribuição de vitórias, derrotas e anuladas" role="img"></canvas></div>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2 class="card-title">Lucro por mês</h2><span class="chip">12 meses</span></div>
                <div class="chart-box sm"><canvas id="chart-monthly" aria-label="Lucro por mês" role="img"></canvas></div>
            </div>

            <div class="card table-card">
                <div class="card-head">
                    <h2 class="card-title">Últimas apostas</h2>
                    <button class="btn btn-ghost btn-sm" data-page="apostas">Ver todas</button>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Data</th><th>Evento</th><th class="r">Stake</th><th class="r">Odd</th><th>Status</th><th class="r">Lucro</th></tr></thead>
                        <tbody id="recent-body"><tr><td colspan="6" class="empty">Carregando…</td></tr></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- ── APOSTAS ────────────────────────────────────── -->
        <section id="page-apostas" class="page reveal" hidden>
            <header class="head">
                <div><h1>Apostas</h1><p id="bets-count">&nbsp;</p></div>
                <button class="btn btn-primary" data-action="new-bet"><?= $icon('plus') ?>Nova aposta</button>
            </header>
            <div class="card table-card">
                <div class="card-head">
                    <div class="filters" id="bet-filters">
                        <select class="input" name="status" aria-label="Filtrar por status">
                            <option value="">Todos os status</option>
                            <option value="Win">Win</option>
                            <option value="Loss">Loss</option>
                            <option value="Void">Void</option>
                        </select>
                        <input type="date" class="input" name="date_from" aria-label="Data inicial">
                        <input type="date" class="input" name="date_to" aria-label="Data final">
                    </div>
                    <button class="btn btn-ghost btn-sm" data-action="clear-filters" data-target="bet-filters">Limpar</button>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Data</th><th>Evento</th><th class="r">Stake</th><th class="r">Odd</th><th>Status</th><th class="r">Lucro</th><th><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody id="bets-body"><tr><td colspan="7" class="empty">Carregando…</td></tr></tbody>
                    </table>
                </div>
                <div class="pager">
                    <button class="btn btn-ghost btn-sm" data-action="page" data-list="bets" data-dir="-1"><?= $icon('chevron-left', 'icon-sm') ?>Anterior</button>
                    <span class="num" id="bets-page"></span>
                    <button class="btn btn-ghost btn-sm" data-action="page" data-list="bets" data-dir="1">Próxima<?= $icon('chevron-right', 'icon-sm') ?></button>
                </div>
            </div>
        </section>

        <!-- ── ANÁLISE ────────────────────────────────────── -->
        <section id="page-analise" class="page reveal" hidden>
            <header class="head"><div><h1>Análise</h1><p>Métricas detalhadas da sua performance.</p></div></header>
            <div class="kpis" id="analysis-kpis"></div>
            <div class="grid-2 even">
                <div class="card">
                    <div class="card-head"><h2 class="card-title">Lucro por mês</h2><span class="chip">R$</span></div>
                    <div class="chart-box"><canvas id="chart-monthly-analysis" aria-label="Lucro por mês" role="img"></canvas></div>
                </div>
                <div class="card">
                    <div class="card-head"><h2 class="card-title">ROI por mês</h2><span class="chip">%</span></div>
                    <div class="chart-box"><canvas id="chart-roi" aria-label="ROI por mês" role="img"></canvas></div>
                </div>
            </div>
        </section>

        <!-- ── CARTEIRA ───────────────────────────────────── -->
        <section id="page-carteira" class="page reveal" hidden>
            <header class="head">
                <div><h1>Carteira</h1><p id="tx-count">&nbsp;</p></div>
                <button class="btn btn-primary" data-action="open-wallet"><?= $icon('plus') ?>Nova transação</button>
            </header>
            <div class="kpis" id="wallet-kpis"></div>
            <div class="card table-card">
                <div class="card-head">
                    <div class="filters" id="tx-filters">
                        <select class="input" name="tipo" aria-label="Filtrar por tipo">
                            <option value="">Todos os tipos</option>
                            <option value="deposito">Depósitos</option>
                            <option value="saque">Saques</option>
                        </select>
                        <input type="date" class="input" name="date_from" aria-label="Data inicial">
                        <input type="date" class="input" name="date_to" aria-label="Data final">
                    </div>
                    <button class="btn btn-ghost btn-sm" data-action="clear-filters" data-target="tx-filters">Limpar</button>
                </div>
                <div class="table-scroll">
                    <table>
                        <thead><tr><th>Data</th><th>Tipo</th><th class="r">Valor</th><th>Descrição</th><th>Registrado em</th><th><span class="sr-only">Ações</span></th></tr></thead>
                        <tbody id="tx-body"><tr><td colspan="6" class="empty">Carregando…</td></tr></tbody>
                    </table>
                </div>
                <div class="pager">
                    <button class="btn btn-ghost btn-sm" data-action="page" data-list="tx" data-dir="-1"><?= $icon('chevron-left', 'icon-sm') ?>Anterior</button>
                    <span class="num" id="tx-page"></span>
                    <button class="btn btn-ghost btn-sm" data-action="page" data-list="tx" data-dir="1">Próxima<?= $icon('chevron-right', 'icon-sm') ?></button>
                </div>
            </div>
        </section>

        <!-- ── PERFIL ─────────────────────────────────────── -->
        <section id="page-perfil" class="page reveal" hidden>
            <header class="head">
                <div><h1>Perfil</h1><p id="member-since">Seus dados, foto e senha.</p></div>
                <a href="logout.php" class="btn btn-ghost"><?= $icon('logout') ?>Sair da conta</a>
            </header>

            <div class="grid-2 even">
                <form class="card" id="profile-form" novalidate>
                    <div class="card-head"><h2 class="card-title">Dados da conta</h2></div>

                    <div class="avatar-edit">
                        <?= $avatar('avatar-lg') ?>
                        <div class="avatar-actions">
                            <label class="btn btn-ghost btn-sm" for="avatar-input"><?= $icon('camera', 'icon-sm') ?>Trocar foto</label>
                            <input type="file" id="avatar-input" accept="image/jpeg,image/png,image/webp" class="sr-only">
                            <button type="button" class="btn btn-ghost btn-sm" data-action="remove-avatar" id="avatar-remove" <?= $user['avatar'] ? '' : 'hidden' ?>>Remover</button>
                            <span class="field-hint">JPG, PNG ou WebP · até 2 MB</span>
                        </div>
                    </div>

                    <div class="stack">
                        <div class="field">
                            <label for="p-nome">Nome</label>
                            <input type="text" id="p-nome" name="nome" maxlength="100" required autocomplete="name">
                        </div>
                        <div class="field">
                            <label for="p-email">E-mail</label>
                            <input type="email" id="p-email" name="email" maxlength="255" required autocomplete="email">
                        </div>
                        <div class="field" id="p-senha-email" hidden>
                            <label for="p-senha-atual-email">Senha atual <span class="muted">(para trocar o e-mail)</span></label>
                            <input type="password" id="p-senha-atual-email" name="senha_atual" autocomplete="current-password">
                        </div>
                        <div class="field">
                            <label for="p-banca">Banca inicial (R$)</label>
                            <input type="number" id="p-banca" name="banca_inicial" step="0.01" min="0.01" inputmode="decimal" required>
                        </div>
                    </div>
                    <div class="card-foot"><button type="submit" class="btn btn-primary">Salvar alterações</button></div>
                </form>

                <form class="card" id="password-form" novalidate>
                    <div class="card-head"><h2 class="card-title">Trocar senha</h2></div>
                    <div class="stack">
                        <input type="text" name="username" autocomplete="username" value="<?= $e($user['email']) ?>" hidden>
                        <div class="field">
                            <label for="pw-atual">Senha atual</label>
                            <input type="password" id="pw-atual" name="senha_atual" required autocomplete="current-password">
                        </div>
                        <div class="field">
                            <label for="pw-nova">Nova senha</label>
                            <input type="password" id="pw-nova" name="nova" required autocomplete="new-password">
                            <span class="field-hint">8+ caracteres, 1 maiúscula, 1 número</span>
                        </div>
                        <div class="field">
                            <label for="pw-confirma">Confirmar nova senha</label>
                            <input type="password" id="pw-confirma" name="confirma" required autocomplete="new-password">
                        </div>
                        <p class="field-hint">Ao trocar a senha, as outras sessões abertas da sua conta são encerradas.</p>
                    </div>
                    <div class="card-foot"><button type="submit" class="btn btn-primary">Atualizar senha</button></div>
                </form>
            </div>
        </section>
    </main>
</div>

<!-- ── DIALOG: APOSTA ─────────────────────────────────────── -->
<dialog id="bet-dialog" aria-labelledby="bet-dialog-title">
    <form id="bet-form" novalidate>
        <div class="dlg-head">
            <h2 id="bet-dialog-title">Nova aposta</h2>
            <button type="button" class="btn btn-icon" data-action="close-dialog" aria-label="Fechar"><?= $icon('x') ?></button>
        </div>
        <div class="dlg-body">
            <input type="hidden" name="id">
            <div class="field full">
                <label for="f-event">Evento</label>
                <input type="text" id="f-event" name="event_name" maxlength="255" required placeholder="Ex.: Real Madrid x Barcelona — Over 2.5">
            </div>
            <div class="field">
                <label for="f-date">Data</label>
                <input type="date" id="f-date" name="bet_date" required>
            </div>
            <div class="field">
                <label for="f-status">Status</label>
                <select id="f-status" name="status">
                    <option value="Win">Win</option>
                    <option value="Loss" selected>Loss</option>
                    <option value="Void">Void</option>
                </select>
            </div>
            <div class="field">
                <label for="f-stake">Stake (R$)</label>
                <input type="number" id="f-stake" name="stake" step="0.01" min="0.01" inputmode="decimal" required placeholder="100,00">
            </div>
            <div class="field">
                <label for="f-odd">Odd</label>
                <input type="number" id="f-odd" name="odd" step="0.01" min="1" inputmode="decimal" required placeholder="2,00">
            </div>
            <div class="field full">
                <label for="f-notes">Notas <span class="muted">(opcional)</span></label>
                <input type="text" id="f-notes" name="notes" maxlength="2000" placeholder="Observações">
            </div>
            <div class="preview full">
                <span class="label">Lucro estimado</span>
                <span class="num" id="profit-preview">—</span>
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-action="close-dialog">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar aposta</button>
        </div>
    </form>
</dialog>

<!-- ── DIALOG: CARTEIRA ───────────────────────────────────── -->
<dialog id="wallet-dialog" aria-labelledby="wallet-dialog-title">
    <form id="wallet-form" novalidate>
        <div class="dlg-head">
            <h2 id="wallet-dialog-title">Movimentar banca</h2>
            <button type="button" class="btn btn-icon" data-action="close-dialog" aria-label="Fechar"><?= $icon('x') ?></button>
        </div>
        <div class="dlg-body">
            <div class="preview full">
                <span class="label">Banca atual</span>
                <span class="num" id="wallet-banca">—</span>
            </div>
            <div class="segmented full" role="group" aria-label="Tipo de transação">
                <button type="button" data-tipo="deposito" aria-pressed="true"><?= $icon('arrow-up', 'icon-sm') ?>Depósito</button>
                <button type="button" data-tipo="saque" aria-pressed="false"><?= $icon('arrow-down', 'icon-sm') ?>Saque</button>
            </div>
            <div class="field">
                <label for="w-valor">Valor (R$)</label>
                <input type="number" id="w-valor" name="valor" step="0.01" min="0.01" inputmode="decimal" required placeholder="0,00">
            </div>
            <div class="field">
                <label for="w-data">Data</label>
                <input type="date" id="w-data" name="data" required>
            </div>
            <div class="field full">
                <label for="w-desc">Descrição <span class="muted">(opcional)</span></label>
                <input type="text" id="w-desc" name="descricao" maxlength="255" placeholder="Ex.: bônus, retirada mensal">
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-action="close-dialog">Cancelar</button>
            <button type="submit" class="btn btn-primary" id="wallet-submit">Confirmar depósito</button>
        </div>
    </form>
</dialog>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
</body>
</html>
