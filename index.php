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
$statusOptions = '<option value="Pending">Pendente</option><option value="Win">Green</option><option value="Loss">Red</option>'
    . '<option value="HalfWin">Meio green</option><option value="HalfLoss">Meio red</option>'
    . '<option value="Void">Anulada</option><option value="Cashout">Cashout</option>';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0f0e0c">
    <meta name="color-scheme" content="dark">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="BetTracker">
    <link rel="manifest" href="manifest.webmanifest">
    <link rel="apple-touch-icon" href="assets/apple-touch-icon.png">
    <meta name="csrf" content="<?= csrfToken() ?>">
    <title>BetTracker</title>
    <link rel="icon" href="assets/favicon.svg" type="image/svg+xml">
    <link rel="stylesheet" href="assets/app.css">
    <script src="assets/vendor/chart.umd.js" defer></script>
    <script src="assets/vendor/qrcode.js" defer></script>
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

        <?php if (!$user['verified']): ?>
        <div class="alert alert-warn banner" id="verify-banner" role="status">
            <?= $icon('mail', 'icon-sm') ?>
            <span>Confirme seu e-mail pelo link que enviamos para <strong data-user-email><?= $e($user['email']) ?></strong>. Sem isso, a recuperação de senha pode não chegar.</span>
            <button class="btn btn-ghost btn-sm" data-action="resend-verify">Reenviar link</button>
        </div>
        <?php endif; ?>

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
                    <div><span class="label">Em jogo</span><span class="num" id="hero-pending">—</span></div>
                </div>
            </div>

            <div class="card table-card" id="pending-card" hidden>
                <div class="card-head">
                    <h2 class="card-title">Apostas pendentes</h2>
                    <span class="chip" id="pending-chip"></span>
                </div>
                <div class="table-scroll">
                    <table class="rtable">
                        <thead><tr><th>Data</th><th>Evento</th><th class="r">Stake</th><th class="r">Odd</th><th class="r">Retorno</th><th><span class="sr-only">Resolver</span></th></tr></thead>
                        <tbody id="pending-body"></tbody>
                    </table>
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
                    <div class="chart-box"><canvas id="chart-pie" aria-label="Distribuição de greens, reds e anuladas" role="img"></canvas></div>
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
                    <table class="rtable">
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
                <div class="head-actions">
                    <button class="btn btn-ghost" data-action="export-csv"><?= $icon('download') ?>Exportar CSV</button>
                    <label class="btn btn-ghost" for="csv-input"><?= $icon('upload') ?>Importar CSV</label>
                    <input type="file" id="csv-input" accept=".csv,text/csv" class="sr-only">
                    <button class="btn btn-primary" data-action="new-bet"><?= $icon('plus') ?>Nova aposta</button>
                </div>
            </header>
            <div class="card table-card">
                <div class="card-head">
                    <div class="filters" id="bet-filters">
                        <label class="search">
                            <?= $icon('search', 'icon-sm') ?>
                            <input type="search" class="input" name="q" placeholder="Buscar evento, mercado…" aria-label="Buscar">
                        </label>
                        <select class="input" name="status" aria-label="Filtrar por status">
                            <option value="">Todos os status</option>
                            <?= $statusOptions ?>
                        </select>
                        <select class="input" name="sport" aria-label="Filtrar por esporte" data-options="sport"><option value="">Todos os esportes</option></select>
                        <select class="input" name="bookmaker" aria-label="Filtrar por casa" data-options="bookmaker"><option value="">Todas as casas</option></select>
                        <input type="date" class="input" name="date_from" aria-label="Data inicial">
                        <input type="date" class="input" name="date_to" aria-label="Data final">
                    </div>
                    <button class="btn btn-ghost btn-sm" data-action="clear-filters" data-target="bet-filters">Limpar</button>
                </div>
                <div class="table-scroll">
                    <table class="rtable">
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
            <p class="field-hint csv-hint">CSV separado por <code>;</code> com as colunas <code>data;evento;esporte;casa;mercado;stake;odd;status;lucro;notas</code> (data em dd/mm/aaaa; status Green, Red, Anulada, Pendente, Cashout, Meio green ou Meio red). Dica: exporte primeiro para ver o modelo.</p>
        </section>

        <!-- ── ANÁLISE ────────────────────────────────────── -->
        <section id="page-analise" class="page reveal" hidden>
            <header class="head">
                <div><h1>Análise</h1><p>Onde você ganha, onde você perde e como a banca se comporta.</p></div>
                <div class="filters" id="analysis-filters">
                    <input type="date" class="input" name="date_from" aria-label="Data inicial">
                    <input type="date" class="input" name="date_to" aria-label="Data final">
                </div>
            </header>
            <div class="kpis" id="analysis-kpis"></div>

            <div class="card">
                <div class="card-head">
                    <h2 class="card-title">Desempenho por categoria</h2>
                    <div class="tabs" role="tablist" id="breakdown-tabs">
                        <button role="tab" data-breakdown="by_sport" aria-selected="true">Esporte</button>
                        <button role="tab" data-breakdown="by_bookmaker" aria-selected="false">Casa</button>
                        <button role="tab" data-breakdown="by_market" aria-selected="false">Mercado</button>
                        <button role="tab" data-breakdown="by_odd" aria-selected="false">Faixa de odd</button>
                        <button role="tab" data-breakdown="by_type" aria-selected="false">Tipo</button>
                        <button role="tab" data-breakdown="by_weekday" aria-selected="false">Dia</button>
                    </div>
                </div>
                <div class="table-scroll">
                    <table class="breakdown">
                        <thead><tr><th>Categoria</th><th class="r">Apostas</th><th class="r">Acerto</th><th class="r">Apostado</th><th class="r">Lucro</th><th class="r">ROI</th><th class="bar-col"><span class="sr-only">Lucro relativo</span></th></tr></thead>
                        <tbody id="breakdown-body"><tr><td colspan="7" class="empty">Carregando…</td></tr></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-head"><h2 class="card-title">Calendário</h2><span class="chip">lucro por dia · 12 meses</span></div>
                <div class="heatmap-wrap"><div class="heatmap" id="heatmap" role="img" aria-label="Calendário de lucro diário"></div></div>
                <div class="heat-legend"><span>Red</span><i class="l-4"></i><i class="l-2"></i><i class="l0"></i><i class="l2"></i><i class="l4"></i><span>Green</span></div>
            </div>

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
                    <table class="rtable">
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
                            <label for="p-email">E-mail <span class="badge" id="p-email-badge"></span></label>
                            <input type="email" id="p-email" name="email" maxlength="255" required autocomplete="email">
                            <span class="field-hint" id="p-email-pending" hidden></span>
                        </div>
                        <div class="field" id="p-senha-email" hidden>
                            <label for="p-senha-atual-email">Senha atual <span class="muted">(para trocar o e-mail)</span></label>
                            <input type="password" id="p-senha-atual-email" name="senha_atual" autocomplete="current-password">
                            <span class="field-hint">Enviaremos um link para o novo endereço; o e-mail só muda depois da confirmação.</span>
                        </div>
                        <div class="field-row">
                            <div class="field">
                                <label for="p-banca">Banca inicial (R$)</label>
                                <input type="number" id="p-banca" name="banca_inicial" step="0.01" min="0.01" inputmode="decimal" required>
                            </div>
                            <div class="field">
                                <label for="p-unidade">Unidade (R$)</label>
                                <input type="number" id="p-unidade" name="unidade" step="0.01" min="0.01" inputmode="decimal" placeholder="1% da banca">
                            </div>
                        </div>
                        <p class="field-hint">A unidade é o tamanho da sua aposta padrão. Ela aparece no formulário de aposta e no lucro em unidades (u). Vazio = 1% da banca inicial.</p>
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
                        <p class="field-hint">Ao trocar a senha, as outras sessões abertas da sua conta são encerradas e você recebe um aviso por e-mail.</p>
                    </div>
                    <div class="card-foot"><button type="submit" class="btn btn-primary">Atualizar senha</button></div>
                </form>
            </div>

            <div class="grid-2 even">
                <div class="card">
                    <div class="card-head"><h2 class="card-title">Verificação em duas etapas</h2><span class="badge" id="twofa-badge"></span></div>
                    <p class="card-text" id="twofa-text">Além da senha, o login pede um código de 6 dígitos de um aplicativo autenticador (Google Authenticator, Microsoft Authenticator, Authy…). Se alguém descobrir sua senha, ainda assim não entra.</p>
                    <div class="card-foot">
                        <button class="btn btn-ghost" data-action="twofa-recovery" id="twofa-recovery-btn" hidden>Novos códigos de recuperação</button>
                        <button class="btn btn-ghost" data-action="twofa-disable" id="twofa-disable-btn" hidden>Desativar</button>
                        <button class="btn btn-primary" data-action="twofa-setup" id="twofa-setup-btn" hidden><?= $icon('shield') ?>Ativar</button>
                    </div>
                </div>

                <div class="card">
                    <div class="card-head"><h2 class="card-title">Seus dados</h2></div>
                    <p class="card-text">Baixe uma cópia de tudo o que o BetTracker guarda sobre você: perfil, apostas e transações. Também pode excluir a conta; isso apaga todos os dados de forma definitiva.</p>
                    <div class="card-foot">
                        <button class="btn btn-ghost danger-text" data-action="delete-account">Excluir conta</button>
                        <a class="btn btn-ghost" href="api/profile.php?action=export" download><?= $icon('download') ?>Baixar meus dados</a>
                    </div>
                </div>
            </div>
        </section>
    </main>
</div>

<datalist id="dl-sport"></datalist>
<datalist id="dl-bookmaker"></datalist>
<datalist id="dl-market"></datalist>

<!-- ── DIALOG: APOSTA ─────────────────────────────────────── -->
<dialog id="bet-dialog" aria-labelledby="bet-dialog-title">
    <form id="bet-form" novalidate>
        <div class="dlg-head">
            <h2 id="bet-dialog-title">Nova aposta</h2>
            <button type="button" class="btn btn-icon" data-action="close-dialog" aria-label="Fechar"><?= $icon('x') ?></button>
        </div>
        <div class="dlg-body">
            <input type="hidden" name="id">
            <div class="segmented full" role="group" aria-label="Tipo de aposta">
                <button type="button" data-bettype="simples" aria-pressed="true">Simples</button>
                <button type="button" data-bettype="multipla" aria-pressed="false"><?= $icon('layers', 'icon-sm') ?>Múltipla</button>
            </div>
            <div class="field full">
                <label for="f-event" id="f-event-label">Evento</label>
                <input type="text" id="f-event" name="event_name" maxlength="255" required placeholder="Ex.: Real Madrid x Barcelona">
            </div>
            <div class="full selections" id="f-selections" hidden>
                <div class="sel-list" id="sel-list"></div>
                <button type="button" class="btn btn-ghost btn-sm" data-action="add-selection"><?= $icon('plus', 'icon-sm') ?>Adicionar seleção</button>
            </div>
            <div class="field">
                <label for="f-sport">Esporte</label>
                <input type="text" id="f-sport" name="sport" maxlength="50" list="dl-sport" placeholder="Futebol">
            </div>
            <div class="field">
                <label for="f-bookmaker">Casa</label>
                <input type="text" id="f-bookmaker" name="bookmaker" maxlength="50" list="dl-bookmaker" placeholder="Opcional">
            </div>
            <div class="field full" id="f-market-field">
                <label for="f-market">Mercado</label>
                <input type="text" id="f-market" name="market" maxlength="80" list="dl-market" placeholder="Ex.: Over 2.5, Ambas marcam, Handicap -1">
            </div>
            <div class="field">
                <label for="f-date">Data</label>
                <input type="date" id="f-date" name="bet_date" required>
            </div>
            <div class="field">
                <label for="f-status">Status</label>
                <select id="f-status" name="status"><?= $statusOptions ?></select>
            </div>
            <div class="field">
                <label for="f-stake">Stake (R$) <span class="muted" id="stake-units"></span></label>
                <input type="number" id="f-stake" name="stake" step="0.01" min="0.01" inputmode="decimal" required placeholder="100,00">
                <span class="unit-picks" id="unit-picks"></span>
            </div>
            <div class="field" id="f-odd-field">
                <label for="f-odd">Odd</label>
                <input type="number" id="f-odd" name="odd" step="0.01" min="1" inputmode="decimal" required placeholder="2,00">
            </div>
            <div class="field" id="f-cashout-field" hidden>
                <label for="f-cashout">Valor recebido (R$)</label>
                <input type="number" id="f-cashout" name="cashout" step="0.01" min="0" inputmode="decimal" placeholder="0,00">
            </div>
            <div class="field full">
                <label for="f-notes">Notas <span class="muted">(opcional)</span></label>
                <input type="text" id="f-notes" name="notes" maxlength="2000" placeholder="Observações">
            </div>
            <div class="preview full">
                <span class="label" id="profit-preview-label">Lucro estimado</span>
                <span class="num" id="profit-preview">—</span>
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-action="close-dialog">Cancelar</button>
            <button type="submit" class="btn btn-primary">Salvar aposta</button>
        </div>
    </form>
</dialog>

<template id="sel-row">
    <div class="sel-row">
        <input type="text" class="input" data-sel="event_name" maxlength="255" placeholder="Evento" aria-label="Evento da seleção" required>
        <input type="text" class="input" data-sel="market" maxlength="80" placeholder="Mercado" aria-label="Mercado da seleção" list="dl-market">
        <input type="number" class="input" data-sel="odd" step="0.01" min="1" inputmode="decimal" placeholder="Odd" aria-label="Odd da seleção" required>
        <button type="button" class="btn btn-icon danger" data-action="remove-selection" aria-label="Remover seleção"><?= $icon('x', 'icon-sm') ?></button>
    </div>
</template>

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

<!-- ── DIALOG: CONFIRMAÇÃO SEGURA (senha / código / digitar) ── -->
<dialog id="secure-dialog" aria-labelledby="secure-title">
    <form id="secure-form" novalidate>
        <div class="dlg-head">
            <h2 id="secure-title"></h2>
            <button type="button" class="btn btn-icon" data-action="close-dialog" aria-label="Fechar"><?= $icon('x') ?></button>
        </div>
        <div class="dlg-body single">
            <p class="card-text" id="secure-text"></p>
            <input type="text" name="username" autocomplete="username" value="<?= $e($user['email']) ?>" hidden>
            <div class="field" data-secure="senha">
                <label for="s-senha">Senha atual</label>
                <input type="password" id="s-senha" name="senha" autocomplete="current-password">
            </div>
            <div class="field" data-secure="code">
                <label for="s-code">Código do aplicativo</label>
                <input type="text" id="s-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="code-input" placeholder="123456">
            </div>
            <div class="field" data-secure="confirma">
                <label for="s-confirma">Digite <strong>EXCLUIR</strong> para confirmar</label>
                <input type="text" id="s-confirma" name="confirma" autocomplete="off">
            </div>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-action="close-dialog">Cancelar</button>
            <button type="submit" class="btn btn-primary" id="secure-submit">Confirmar</button>
        </div>
    </form>
</dialog>

<!-- ── DIALOG: ATIVAR 2FA ─────────────────────────────────── -->
<dialog id="twofa-dialog" aria-labelledby="twofa-title">
    <form id="twofa-form" novalidate>
        <div class="dlg-head">
            <h2 id="twofa-title">Ativar duas etapas</h2>
            <button type="button" class="btn btn-icon" data-action="close-dialog" aria-label="Fechar"><?= $icon('x') ?></button>
        </div>
        <div class="dlg-body single" data-step="scan">
            <p class="card-text">1. Abra seu aplicativo autenticador e escaneie o QR code (ou digite a chave).</p>
            <div class="qr" id="twofa-qr"></div>
            <code class="secret" id="twofa-secret"></code>
            <div class="field">
                <label for="twofa-code">2. Digite o código de 6 dígitos que aparece no aplicativo</label>
                <input type="text" id="twofa-code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="code-input" placeholder="123456" required>
            </div>
        </div>
        <div class="dlg-body single" data-step="codes" hidden>
            <div class="alert alert-warn">Guarde estes códigos de recuperação num lugar seguro. Cada um entra <strong>uma vez</strong> se você perder o celular. Eles não serão mostrados de novo.</div>
            <ol class="recovery" id="twofa-recovery"></ol>
            <button type="button" class="btn btn-ghost btn-sm" data-action="copy-recovery">Copiar códigos</button>
        </div>
        <div class="dlg-foot">
            <button type="button" class="btn btn-ghost" data-action="close-dialog" id="twofa-cancel">Cancelar</button>
            <button type="submit" class="btn btn-primary" id="twofa-submit">Ativar</button>
        </div>
    </form>
</dialog>

<div class="toasts" id="toasts" role="status" aria-live="polite"></div>
</body>
</html>
