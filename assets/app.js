// ============================================================
// BetTracker — dashboard. Sem handlers inline (compatível com CSP).
// ============================================================

const $ = (sel, root = document) => root.querySelector(sel);
const $$ = (sel, root = document) => [...root.querySelectorAll(sel)];
let CSRF = $('meta[name=csrf]').content; // muda quando a senha é trocada (sessão regenerada)

const App = {
    page: 'dashboard', stats: null, analysis: null, profile: null, charts: {},
    bets: { page: 0, per: 15, total: 0, byId: new Map() },
    tx:   { page: 0, per: 15, total: 0 },
    chart: { year: new Date().getFullYear(), month: new Date().getMonth() + 1 },
    walletTipo: 'deposito', betType: 'simples', breakdown: 'by_sport', unit: 0,
    recentGroup: '', monthlyMode: 'profit',
};

const C = { up: '#a3e66b', down: '#ff6f52', void: '#e9b949', cash: '#8ab4f8', ink2: '#a8a092', ink3: '#8a8274', line: '#2a2722', surface: '#161512' };

// ── Formatação ───────────────────────────────────────────────
const BRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const num = v => Number(v) || 0;
const money = v => BRL.format(num(v));
const signed = v => (num(v) > 0 ? '+' : '') + BRL.format(num(v));
const pct = v => `${num(v) > 0 ? '+' : ''}${num(v).toLocaleString('pt-BR', { maximumFractionDigits: 2 })}%`;
const units = v => App.unit ? `${num(v) > 0 ? '+' : ''}${(num(v) / App.unit).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} u` : '—';
const tone = v => num(v) > 0 ? 'up' : num(v) < 0 ? 'down' : 'muted';
const fmtDate = d => d ? d.slice(0, 10).split('-').reverse().join('/') : '—';
const fmtOdd = v => num(v).toFixed(2);
const todayISO = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 10); };
const MONTH = new Intl.DateTimeFormat('pt-BR', { month: 'short', year: '2-digit', timeZone: 'UTC' });
const monthLabel = ym => MONTH.format(new Date(`${ym}-01T00:00:00Z`)).replace('. de ', '/').replace('.', '');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const icon = (id, cls = '') => `<svg class="icon ${cls}" aria-hidden="true"><use href="assets/icons.svg#${id}"/></svg>`;

const STATUS = {
    Pending:  ['Pendente',   'tag-pending'],
    Win:      ['Green',      'tag-win'],
    HalfWin:  ['Meio green', 'tag-win'],
    Loss:     ['Red',        'tag-loss'],
    HalfLoss: ['Meio red',   'tag-loss'],
    Void:     ['Anulada',    'tag-void'],
    Cashout:  ['Cashout',    'tag-cashout'],
};
const tag = s => `<span class="tag ${STATUS[s]?.[1] || ''}">${esc(STATUS[s]?.[0] || s)}</span>`;
const kpi = (label, value, sub, cls = '') =>
    `<div class="kpi"><div class="label">${label}</div><div class="kpi-value num ${cls}">${value}</div><div class="kpi-sub">${sub}</div></div>`;

// Mesma regra do servidor (api/bets.php → calcProfit)
function calcProfit(status, stake, odd, cashout) {
    return {
        Win: stake * (odd - 1), HalfWin: stake / 2 * (odd - 1),
        Loss: -stake, HalfLoss: -stake / 2, Cashout: cashout - stake,
    }[status] ?? 0;
}

// Linha secundária do evento: categorias, seleções da múltipla e notas
function betMeta(b) {
    const cats = [b.sport, b.bookmaker, b.market].filter(Boolean).map(esc).join(' · ');
    const sels = (b.selections || []).map(s => `${esc(s.event_name)}${s.market ? ` — ${esc(s.market)}` : ''} <span class="num">@${fmtOdd(s.odd)}</span>`).join('<br>');
    return [cats, sels, b.notes ? esc(b.notes) : ''].filter(Boolean).map(x => `<small>${x}</small>`).join('');
}

// ── API ──────────────────────────────────────────────────────
async function api(url, { method = 'GET', body } = {}) {
    const res = await fetch(url, {
        method,
        // FormData (upload) define o próprio Content-Type com boundary; o resto vai como JSON
        headers: { 'X-CSRF-Token': CSRF, ...(body && !(body instanceof FormData) ? { 'Content-Type': 'application/json' } : {}) },
        body: body instanceof FormData ? body : body ? JSON.stringify(body) : undefined,
    });
    if (res.status === 401) { location.href = 'login.php'; throw new Error('Sessão expirada.'); }
    const data = await res.json().catch(() => ({ error: 'Resposta inválida do servidor.' }));
    if (!res.ok || data.error) throw Object.assign(new Error(data.error || `Erro ${res.status}`), { data });
    return data;
}

function toast(msg, type = 'success', ms = 3500) {
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    $('#toasts').append(t);
    setTimeout(() => t.remove(), ms);
}

const filterFields = id => $$('[name]', document.getElementById(id));
const filtersOf = id => Object.fromEntries(filterFields(id).filter(el => el.value).map(el => [el.name, el.value]));
// Filtros da página Apostas: painel recolhível + campo de busca
function betParams() {
    const q = $('#bet-search').value.trim();
    const f = filtersOf('bet-filters');
    const count = Object.keys(f).length;
    $('#filter-count').hidden = !count;
    $('#filter-count').textContent = count;
    return { ...f, ...(q ? { q } : {}) };
}
const debounce = (fn, ms = 300) => { let t; return (...a) => { clearTimeout(t); t = setTimeout(() => fn(...a), ms); }; };

function download(url) {
    const a = Object.assign(document.createElement('a'), { href: url, download: '' });
    document.body.append(a);
    a.click();
    a.remove();
}

// ── Navegação (hash mantém a página ao recarregar) ───────────
function showPage(name) {
    if (!document.getElementById(`page-${name}`)) name = 'dashboard';
    $$('.page').forEach(p => { p.hidden = p.id !== `page-${name}`; });
    $$('.rail [data-page]').forEach(b => {
        if (b.dataset.page === name) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
    });
    App.page = name;
    history.replaceState(null, '', `#${name}`);
    if (name === 'apostas')  { App.bets.page = 0; loadBets(); }
    if (name === 'carteira') { App.tx.page = 0; loadTx(); }
    if (name === 'analise')  loadAnalysis();
    if (name === 'perfil')   loadProfile();
}

// ── Stats / Painel ───────────────────────────────────────────
const bancaAtual = s => num(s.banca_inicial) + num(s.global.total_profit) + num(s.total_transacoes);

// Grupos de resultado: a pizza, a lista filtrada e o filtro da página Apostas usam os mesmos
const GROUPS = {
    win:  { label: 'Green',   status: 'Win,HalfWin',   color: C.up,   key: 'wins' },
    loss: { label: 'Red',     status: 'Loss,HalfLoss', color: C.down, key: 'losses' },
    void: { label: 'Anulada', status: 'Void',          color: C.void, key: 'voids' },
    cash: { label: 'Cashout', status: 'Cashout',       color: C.cash, key: 'cashouts' },
};
const GROUP_KEYS = Object.keys(GROUPS);

async function loadStats() {
    try {
        const s = await api(`api/stats.php?chart_year=${App.chart.year}&chart_month=${App.chart.month}`);
        App.stats = s;
        App.unit = num(s.unidade);
        const g = s.global;

        const h = new Date().getHours();
        $('#greeting').textContent = `${h < 12 ? 'Bom dia' : h < 18 ? 'Boa tarde' : 'Boa noite'}, ${s.user.nome.split(' ')[0]}.`;

        // 1º nível: banca, lucro e ROI
        $('#banca').textContent = money(bancaAtual(s));
        $('#hero-profit').textContent = signed(g.total_profit);
        $('#hero-profit').className = `num ${tone(g.total_profit)}`;
        $('#hero-roi').textContent = pct(g.roi_pct);
        $('#hero-roi').className = `num ${tone(g.roi_pct)}`;
        $('#period').innerHTML = [['Semana', s.week.week_profit, s.week.week_bets], ['Mês', s.month.month_profit, s.month.month_bets], ['Ano', s.year.year_profit, s.year.year_bets]]
            .map(([l, v, n]) => `<div><span class="label">${l}</span><span class="num ${tone(v)}">${signed(v)}</span><small>${num(n)} aposta${num(n) === 1 ? '' : 's'}</small></div>`).join('');

        const now = new Date();
        $('#chart-month-label').textContent = monthLabel(`${App.chart.year}-${String(App.chart.month).padStart(2, '0')}`);
        $('#chart-next').disabled = App.chart.year === now.getFullYear() && App.chart.month === now.getMonth() + 1;

        // 3º nível: detalhes junto da pizza
        $('#mini-stats').innerHTML = [
            ['Apostas', num(g.total_bets)],
            ['Acerto', `${num(g.win_rate).toLocaleString('pt-BR')}%`],
            ['Odd média', fmtOdd(g.avg_odd)],
            ['Volume', money(g.total_staked)],
            ['Em unidades', units(g.total_profit)],
        ].map(([k, v]) => `<div><dt>${k}</dt><dd class="num">${v}</dd></div>`).join('');

        loadPending();
        loadRecent();

        await document.fonts.ready; // Chart.js mede os rótulos: sem a fonte carregada, o eixo corta
        if (window.Chart) renderBankroll(s);
        renderPie(g);
        if (App.page === 'analise') renderMonthlyAnalysis(s);
    } catch (e) {
        toast(e.message || 'Erro ao carregar dados.', 'error');
    }
}

// Item de lista compacto: título, linha de detalhes e lado direito (resultado ou ações)
function betItem(b, side) {
    const cats = [b.sport, b.bookmaker, b.market].filter(Boolean).map(esc).join(' · ');
    const sels = (b.selections || []).map(s => esc(s.event_name)).join(' + ');
    return `<li class="bet">
        <div class="bet-main">
            <div class="bet-title">${b.is_multiple ? `<span class="multi">${icon('layers', 'icon-sm')}</span>` : ''}${esc(b.event_name)}</div>
            <div class="bet-meta"><span class="num">${fmtDate(b.bet_date).slice(0, 5)}</span> · <span class="num">${money(b.stake)} @ ${fmtOdd(b.odd)}</span>${cats ? ` · ${cats}` : ''}</div>
            ${sels ? `<div class="bet-meta">${sels}</div>` : ''}
        </div>
        <div class="bet-side">${side}</div>
    </li>`;
}

// Pendentes: o que exige ação vem logo depois da banca
async function loadPending() {
    const d = await api('api/bets.php?status=Pending&limit=20').catch(() => null);
    if (!d) return;
    const g = App.stats?.global;
    $('#pending-card').hidden = !d.total;
    $('#pending-chip').textContent = g ? `${money(g.pending_stake)} em jogo` : '';
    d.bets.forEach(b => App.bets.byId.set(String(b.id), b));
    $('#pending-list').innerHTML = d.bets.map(b => betItem(b,
        `<span class="num muted ret">→ ${money(num(b.stake) * num(b.odd))}</span>${resolveButtons(b.id)}`)).join('')
        + (d.total > d.bets.length ? `<li class="more"><button class="link-btn" data-action="see-all" data-group="pending">Ver todas as ${d.total} pendentes</button></li>` : '');
}

// Últimas apostas, filtradas pelo grupo escolhido na pizza
async function loadRecent() {
    const grp = GROUPS[App.recentGroup];
    const chip = $('#recent-filter');
    chip.hidden = !grp;
    if (grp) { chip.innerHTML = `${esc(grp.label)} ${icon('x', 'icon-sm')}`; chip.setAttribute('aria-label', `Remover filtro ${grp.label}`); }
    const params = new URLSearchParams({ limit: 8, ...(grp ? { status: grp.status } : {}) });
    const d = await api(`api/bets.php?${params}`).catch(() => null);
    if (!d) return;
    d.bets.forEach(b => App.bets.byId.set(String(b.id), b));
    $('#recent-list').innerHTML = d.bets.length
        ? d.bets.map(b => betItem(b, `${tag(b.status)}<span class="num profit ${tone(b.profit)}">${b.status === 'Pending' ? '—' : signed(b.profit)}</span>`)).join('')
        : `<li class="empty">${grp ? 'Nenhuma aposta neste resultado.' : 'Nenhuma aposta ainda. Registre a primeira em “Nova aposta”.'}</li>`;
}

function setRecentGroup(key) {
    App.recentGroup = App.recentGroup === key ? '' : key; // clicar de novo remove o filtro
    paintPieSelection();
    loadRecent();
}

const resolveButtons = id => `<span class="resolve">
    <button class="btn btn-sm res-win" data-action="resolve" data-status="Win" data-id="${id}" title="Marcar como green">Green</button>
    <button class="btn btn-sm res-loss" data-action="resolve" data-status="Loss" data-id="${id}" title="Marcar como red">Red</button>
    <button class="btn btn-icon" data-action="edit-bet" data-id="${id}" aria-label="Outro resultado / editar">${icon('pencil', 'icon-sm')}</button>
</span>`;

async function resolveBet(id, status) {
    try {
        await api(`api/bets.php?id=${encodeURIComponent(id)}`, { method: 'PATCH', body: { status } });
        toast(`Aposta marcada como ${STATUS[status][0].toLowerCase()}.`);
        await loadStats();
        if (App.page === 'apostas') loadBets();
    } catch (e) { toast(e.message, 'error'); }
}

// ── Gráficos ─────────────────────────────────────────────────
function chartReady() {
    Object.assign(Chart.defaults, { color: C.ink3, borderColor: C.line, maintainAspectRatio: false });
    Chart.defaults.font.family = "'Geist Mono', ui-monospace, monospace";
    Chart.defaults.font.size = 11;
    Object.assign(Chart.defaults.plugins.tooltip, {
        backgroundColor: '#26231f', borderColor: '#3a362f', borderWidth: 1, padding: 10, cornerRadius: 8,
        titleColor: '#f2ede4', bodyColor: C.ink2, displayColors: false,
    });
    Chart.defaults.plugins.legend.display = false;
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) Chart.defaults.animation = false;
}

function mountChart(id, config) {
    App.charts[id]?.destroy();
    const canvas = document.getElementById(id);
    canvas.parentElement.querySelector('.chart-empty')?.remove();
    App.charts[id] = new Chart(canvas, config);
}

function emptyChart(id, msg) {
    App.charts[id]?.destroy();
    delete App.charts[id];
    const box = document.getElementById(id).parentElement;
    if (!box.querySelector('.chart-empty')) box.insertAdjacentHTML('beforeend', `<div class="chart-empty">${msg}</div>`);
}

function renderBankroll(s) {
    const rows = s.bankroll;
    if (!rows.length) return emptyChart('chart-bankroll', 'Sem movimentações neste mês.');
    const base = num(s.banca_inicial) + num(s.profit_before_window);
    const values = rows.map(r => base + num(r.cumulative_profit));
    const daily = rows.map(r => num(r.daily_profit));
    const col = i => daily[i] >= 0 ? C.up : C.down;
    const ctx = document.getElementById('chart-bankroll').getContext('2d');
    const fill = ctx.createLinearGradient(0, 0, 0, 260);
    fill.addColorStop(0, values.at(-1) >= num(s.banca_inicial) ? 'rgba(163,230,107,.18)' : 'rgba(255,111,82,.18)');
    fill.addColorStop(1, 'rgba(0,0,0,0)');

    mountChart('chart-bankroll', {
        type: 'line',
        data: {
            labels: rows.map(r => fmtDate(r.bet_date).slice(0, 5)),
            datasets: [{
                data: values, fill: true, backgroundColor: fill, borderWidth: 2, tension: .35,
                pointRadius: rows.length > 20 ? 0 : 3, pointHoverRadius: 5,
                pointBackgroundColor: c => col(c.dataIndex), pointBorderColor: c => col(c.dataIndex),
                segment: {
                    // Cor do trecho acompanha o resultado do dia; transição vira gradiente
                    borderColor: seg => {
                        const a = col(seg.p0DataIndex), b = col(seg.p1DataIndex);
                        if (a === b) return a;
                        const g = ctx.createLinearGradient(seg.p0.x, 0, seg.p1.x, 0);
                        g.addColorStop(0, a); g.addColorStop(1, b);
                        return g;
                    },
                },
            }],
        },
        options: {
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: {
                label: c => [`Banca ${money(c.parsed.y)}`, `Dia ${signed(daily[c.dataIndex])}`],
            } } },
            scales: {
                x: { grid: { display: false } },
                y: { ticks: { callback: v => BRL.format(v).replace(',00', '') } },
            },
        },
    });
}

// Pizza interativa: tocar numa fatia (ou na legenda) filtra "Últimas apostas"
function renderPie(g) {
    const data = GROUP_KEYS.map(k => num(g[GROUPS[k].key]));
    const total = data.reduce((a, b) => a + b, 0);
    App.pieData = { data, total };
    $('#pie-legend').innerHTML = GROUP_KEYS.map((k, i) => data[i] ? `<button class="legend-item" data-group="${k}" aria-pressed="false">
        <i style-color="${GROUPS[k].color}"></i>${GROUPS[k].label}<span class="num">${data[i]}</span></button>` : '').join('');
    $$('#pie-legend [style-color]').forEach(el => { el.style.background = el.getAttribute('style-color'); }); // CSP: cor via CSSOM
    if (!window.Chart) return;
    if (!total) { emptyChart('chart-pie', 'Sem apostas resolvidas ainda.'); $('#pie-center').innerHTML = ''; return; }
    mountChart('chart-pie', {
        type: 'doughnut',
        data: { labels: GROUP_KEYS.map(k => GROUPS[k].label), datasets: [{ data, backgroundColor: GROUP_KEYS.map(k => GROUPS[k].color), borderColor: C.surface, borderWidth: 3, hoverOffset: 6 }] },
        options: {
            cutout: '74%', layout: { padding: 8 },
            onClick: (_, els) => { if (els.length) setRecentGroup(GROUP_KEYS[els[0].index]); },
            onHover: (e, els) => { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; },
            plugins: { tooltip: { callbacks: { label: c => `${c.label}: ${c.parsed} (${Math.round(c.parsed / total * 100)}%)` } } },
        },
    });
    paintPieSelection();
}

// Destaca a fatia escolhida e mostra o número dela no centro
function paintPieSelection() {
    const { data = [], total = 0 } = App.pieData || {};
    const i = GROUP_KEYS.indexOf(App.recentGroup);
    $$('#pie-legend [data-group]').forEach(b => b.setAttribute('aria-pressed', b.dataset.group === App.recentGroup));
    const chart = App.charts['chart-pie'];
    if (chart) {
        chart.data.datasets[0].backgroundColor = GROUP_KEYS.map((k, j) => i < 0 || i === j ? GROUPS[k].color : GROUPS[k].color + '40');
        chart.update('none');
    }
    if (total) $('#pie-center').innerHTML = i < 0
        ? `<strong class="num">${total}</strong><span>resolvidas</span>`
        : `<strong class="num">${Math.round(data[i] / total * 100)}%</strong><span>${GROUPS[GROUP_KEYS[i]].label.toLowerCase()}</span>`;
}

function renderBars(id, values, months, fmt) {
    if (!values.length) return emptyChart(id, 'Sem dados nos últimos 12 meses.');
    mountChart(id, {
        type: 'bar',
        data: { labels: months.map(m => monthLabel(m.month)), datasets: [{ data: values, backgroundColor: values.map(v => v >= 0 ? C.up : C.down), borderRadius: 4, maxBarThickness: 28 }] },
        options: {
            plugins: { tooltip: { callbacks: { label: c => fmt(c.parsed.y) } } },
            scales: { x: { grid: { display: false } } },
        },
    });
}

// ── Análise ──────────────────────────────────────────────────
const WEEKDAY = ['Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado', 'Domingo'];

async function loadAnalysis() {
    try {
        const params = new URLSearchParams(filtersOf('analysis-filters'));
        const a = await api(`api/analysis.php?${params}`);
        App.analysis = a;
        App.unit = num(a.unidade) || App.unit;

        // Totais a partir de "Simples x Múltiplas", que cobre todas as apostas resolvidas
        const t = a.by_type.reduce((acc, r) => ({ bets: acc.bets + num(r.bets), staked: acc.staked + num(r.staked), profit: acc.profit + num(r.profit) }), { bets: 0, staked: 0, profit: 0 });
        const st = a.streaks, dd = a.drawdown;
        const cur = st.current > 0 ? `${st.current} green${st.current > 1 ? 's' : ''}` : st.current < 0 ? `${-st.current} red${st.current < -1 ? 's' : ''}` : '—';
        $('#analysis-kpis').innerHTML = [
            kpi('Lucro', signed(t.profit), `${units(t.profit)} · ${t.bets} apostas`, tone(t.profit)),
            kpi('Stake médio', money(t.bets ? t.staked / t.bets : 0), t.bets && App.unit ? `${(t.staked / t.bets / App.unit).toLocaleString('pt-BR', { maximumFractionDigits: 1 })} u por aposta` : 'por aposta'),
            kpi('Queda máxima', dd.max ? `−${money(dd.max)}` : money(0), `${num(dd.max_pct).toLocaleString('pt-BR')}% do pico${dd.current ? ` · hoje −${money(dd.current)}` : ''}`, dd.max ? 'down' : ''),
            kpi('Sequência atual', cur, `Recorde: ${st.max_win} G seguidos · ${st.max_loss} R seguidos`, st.current > 0 ? 'up' : st.current < 0 ? 'down' : ''),
        ].join('');

        renderBreakdown();
        renderHeatmap(a.calendar);
        if (App.stats) renderMonthlyAnalysis(App.stats);
    } catch (e) { toast(e.message, 'error'); }
}

function renderMonthlyAnalysis(s) {
    if (!window.Chart) return;
    const roi = App.monthlyMode === 'roi';
    $$('#monthly-tabs [data-monthly]').forEach(b => b.setAttribute('aria-selected', (b.dataset.monthly === 'roi') === roi));
    renderBars('chart-monthly-analysis', s.monthly.map(x => roi ? (num(x.staked) ? +(num(x.profit) / num(x.staked) * 100).toFixed(2) : 0) : num(x.profit)), s.monthly, roi ? pct : signed);
}

function renderBreakdown() {
    const rows = App.analysis?.[App.breakdown] || [];
    $$('#breakdown-tabs [data-breakdown]').forEach(b => b.setAttribute('aria-selected', b.dataset.breakdown === App.breakdown));
    const max = Math.max(1, ...rows.map(r => Math.abs(num(r.profit))));
    const label = r => App.breakdown === 'by_weekday' ? WEEKDAY[num(r.label)] : r.label;
    $('#breakdown-body').innerHTML = rows.length ? rows.map(r => {
        const w = Math.round(Math.abs(num(r.profit)) / max * 100);
        return `<tr>
            <td class="event">${esc(label(r))}</td>
            <td class="num r">${num(r.bets)}</td>
            <td class="num r">${num(r.bets) ? Math.round(num(r.wins) / num(r.bets) * 100) : 0}%</td>
            <td class="num r">${money(r.staked)}</td>
            <td class="num r ${tone(r.profit)}">${signed(r.profit)}</td>
            <td class="num r ${tone(r.roi_pct)}">${r.roi_pct === null ? '—' : pct(r.roi_pct)}</td>
            <td class="bar-col"><span class="bar ${tone(r.profit)}" data-w="${w}"></span></td></tr>`;
    }).join('') : '<tr><td colspan="7" class="empty">Sem apostas resolvidas no período.</td></tr>';
    // A CSP bloqueia style="" no HTML; via CSSOM é permitido
    $$('#breakdown-body [data-w]').forEach(b => { b.style.width = `${b.dataset.w}%`; });
}

// Grade estilo GitHub: colunas = semanas, linhas = dias (seg → dom), últimas 53 semanas
function renderHeatmap(days) {
    const by = new Map(days.map(d => [d.d, d]));
    const max = Math.max(1, ...days.map(d => Math.abs(num(d.profit))));
    const end = new Date(todayISO() + 'T00:00:00Z');
    const start = new Date(end);
    start.setUTCDate(start.getUTCDate() - 52 * 7 - ((end.getUTCDay() + 6) % 7)); // começa numa segunda
    const cells = [];
    for (const d = new Date(start); d <= end; d.setUTCDate(d.getUTCDate() + 1)) {
        const iso = d.toISOString().slice(0, 10);
        const r = by.get(iso);
        const p = num(r?.profit);
        const lvl = !r ? 'none' : p === 0 ? 'l0' : `l${p > 0 ? '' : '-'}${Math.min(4, Math.ceil(Math.abs(p) / max * 4))}`;
        cells.push(`<i class="${lvl}" title="${fmtDate(iso)}${r ? ` · ${signed(p)} · ${r.bets} aposta${r.bets > 1 ? 's' : ''}` : ''}"></i>`);
    }
    $('#heatmap').innerHTML = cells.join('');
}

// ── Apostas ──────────────────────────────────────────────────
async function loadBets() {
    const tbody = $('#bets-body');
    const { page, per } = App.bets;
    try {
        const params = new URLSearchParams({ limit: per, offset: page * per, ...betParams() });
        const data = await api(`api/bets.php?${params}`);
        App.bets.total = num(data.total);
        data.bets.forEach(b => App.bets.byId.set(String(b.id), b));
        $('#bets-count').textContent = `${data.total} apostas encontradas`;
        tbody.innerHTML = data.bets.length ? data.bets.map(b => `<tr>
            <td class="num" data-label="Data">${fmtDate(b.bet_date)}</td>
            <td class="event">${b.is_multiple ? `<span class="multi">${icon('layers', 'icon-sm')}</span>` : ''}${esc(b.event_name)}${betMeta(b)}</td>
            <td class="num r" data-label="Stake">${money(b.stake)}</td>
            <td class="num r" data-label="Odd">${fmtOdd(b.odd)}</td>
            <td data-label="Status">${tag(b.status)}</td>
            <td class="num r ${tone(b.profit)}" data-label="Lucro">${b.status === 'Pending' ? '—' : signed(b.profit)}</td>
            <td class="actions">${b.status === 'Pending' ? resolveButtons(b.id) : `
                <button class="btn btn-icon" data-action="edit-bet" data-id="${b.id}" aria-label="Editar">${icon('pencil', 'icon-sm')}</button>`}
                <button class="btn btn-icon danger" data-action="delete-bet" data-id="${b.id}" aria-label="Excluir">${icon('trash', 'icon-sm')}</button>
            </td></tr>`).join('')
            : '<tr><td colspan="7" class="empty">Nenhuma aposta encontrada.</td></tr>';
        pager('bets');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty">${esc(e.message)}</td></tr>`;
    }
}

// Sugestões de esporte/casa/mercado (autocompletar no formulário e filtros)
async function loadOptions() {
    const o = await api('api/bets.php?options=1').catch(() => null);
    if (!o) return;
    for (const k of ['sport', 'bookmaker', 'market']) {
        $(`#dl-${k}`).innerHTML = o[k].map(v => `<option value="${esc(v)}">`).join('');
    }
    $$('[data-options]').forEach(sel => {
        const keep = sel.value;
        sel.innerHTML = sel.options[0].outerHTML + o[sel.dataset.options].map(v => `<option>${esc(v)}</option>`).join('');
        sel.value = keep;
    });
}

function pager(list) {
    const st = App[list];
    const pages = Math.max(1, Math.ceil(st.total / st.per));
    $(`#${list}-page`).textContent = `${st.page + 1} / ${pages}`;
    $$(`[data-action=page][data-list=${list}]`).forEach(b => {
        b.disabled = b.dataset.dir < 0 ? st.page === 0 : st.page >= pages - 1;
    });
}

$('#csv-input').addEventListener('change', async e => {
    const file = e.target.files[0];
    e.target.value = '';
    if (!file) return;
    const fd = new FormData();
    fd.append('csv', file);
    try {
        const r = await api('api/bets.php?action=import', { method: 'POST', body: fd });
        toast(`${r.imported} apostas importadas.`);
        await loadStats();
        loadOptions();
        loadBets();
    } catch (err) {
        const details = err.data?.details;
        toast(details ? `${err.message}\n${details.slice(0, 5).join('\n')}${details.length > 5 ? '\n…' : ''}` : err.message, 'error', 9000);
    }
});

// ── Formulário de aposta ─────────────────────────────────────
const betDlg = $('#bet-dialog');
const betForm = $('#bet-form');

function setBetType(type) {
    App.betType = type;
    const multi = type === 'multipla';
    $$('[data-bettype]').forEach(b => b.setAttribute('aria-pressed', b.dataset.bettype === type));
    $('#f-selections').hidden = !multi;
    $('#f-odd-field').hidden = multi;
    $('#f-market-field').hidden = multi;
    betForm.elements.odd.required = !multi;
    betForm.elements.event_name.required = !multi;
    $('#f-event-label').innerHTML = multi ? 'Nome <span class="muted">(opcional)</span>' : 'Evento';
    betForm.elements.event_name.placeholder = multi ? 'Ex.: Múltipla do fim de semana' : 'Ex.: Real Madrid x Barcelona';
    if (multi) while ($$('.sel-row').length < 2) addSelection();
    updatePreview();
}

function addSelection(s = {}) {
    const row = $('#sel-row').content.firstElementChild.cloneNode(true);
    for (const k of ['event_name', 'market', 'odd']) $(`[data-sel=${k}]`, row).value = s[k] ?? '';
    $('#sel-list').append(row);
    return row;
}

const selections = () => $$('.sel-row').map(r => Object.fromEntries($$('[data-sel]', r).map(i => [i.dataset.sel, i.value.trim()])));
const multiOdd = () => selections().reduce((acc, s) => acc * (num(s.odd) || 1), 1);

function openBet(bet = null) {
    betForm.reset();
    $('#sel-list').replaceChildren();
    $('#bet-dialog-title').textContent = bet ? 'Editar aposta' : 'Nova aposta';
    const f = betForm.elements;
    f.id.value = bet?.id ?? '';
    f.bet_date.value = bet?.bet_date ?? todayISO();
    f.event_name.value = bet && !bet.is_multiple ? bet.event_name : bet?.event_name?.startsWith('Múltipla (') ? '' : bet?.event_name ?? '';
    f.stake.value = bet?.stake ?? (App.unit || '');
    f.odd.value = bet?.odd ?? '';
    f.status.value = bet?.status ?? 'Pending';
    f.sport.value = bet?.sport ?? '';
    f.bookmaker.value = bet?.bookmaker ?? '';
    f.market.value = bet?.market ?? '';
    f.notes.value = bet?.notes ?? '';
    // Cashout: valor recebido = stake + lucro
    f.cashout.value = bet?.status === 'Cashout' ? (num(bet.stake) + num(bet.profit)).toFixed(2) : '';
    (bet?.selections || []).forEach(addSelection);
    $('#unit-picks').innerHTML = App.unit ? [0.5, 1, 2, 3].map(u => `<button type="button" class="chip" data-action="unit-pick" data-u="${u}">${String(u).replace('.', ',')} u</button>`).join('') : '';
    setBetType(bet?.is_multiple ? 'multipla' : 'simples');
    betDlg.showModal();
}

function updatePreview() {
    const f = betForm.elements;
    const multi = App.betType === 'multipla';
    const stake = num(f.stake.value);
    const odd = multi ? multiOdd() : num(f.odd.value);
    const status = f.status.value;
    const isCash = status === 'Cashout';
    $('#f-cashout-field').hidden = !isCash;
    f.cashout.required = isCash;
    $('#stake-units').textContent = App.unit && stake ? `≈ ${(stake / App.unit).toLocaleString('pt-BR', { maximumFractionDigits: 2 })} u` : '';

    const pending = status === 'Pending';
    const profit = pending ? stake * (odd - 1) : calcProfit(status, stake, odd, num(f.cashout.value));
    $('#profit-preview-label').textContent = multi ? `Odd total ${fmtOdd(odd)} · ${pending ? 'lucro se green' : 'lucro'}` : pending ? 'Lucro se green' : 'Lucro';
    const el = $('#profit-preview');
    el.textContent = stake ? signed(profit) : '—';
    el.className = `num ${tone(profit)}`;
}

betForm.addEventListener('input', updatePreview);
betForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!betForm.reportValidity()) return;
    const { id, ...body } = Object.fromEntries(new FormData(betForm));
    if (App.betType === 'multipla') {
        body.selections = selections();
        if (body.selections.length < 2) return toast('Uma múltipla precisa de pelo menos 2 seleções.', 'error');
        delete body.odd;
        delete body.market;
    }
    const btn = betForm.querySelector('[type=submit]');
    btn.disabled = true;
    try {
        await api(id ? `api/bets.php?id=${encodeURIComponent(id)}` : 'api/bets.php', { method: id ? 'PUT' : 'POST', body });
        betDlg.close();
        toast(id ? 'Aposta atualizada.' : 'Aposta registrada.');
        await loadStats();
        loadOptions();
        if (App.page === 'apostas') loadBets();
    } catch (err) {
        toast(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
});

async function deleteBet(id) {
    const bet = App.bets.byId.get(id);
    if (!confirm(`Excluir a aposta "${bet?.event_name ?? id}"?`)) return;
    try {
        await api(`api/bets.php?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
        toast('Aposta excluída.');
        await loadStats();
        loadBets();
    } catch (e) { toast(e.message, 'error'); }
}

// ── Carteira ─────────────────────────────────────────────────
async function loadTx() {
    const tbody = $('#tx-body');
    const { page, per } = App.tx;
    try {
        const params = new URLSearchParams({ limit: per, offset: page * per, ...filtersOf('tx-filters') });
        const d = await api(`api/wallet.php?${params}`);
        App.tx.total = num(d.total);
        $('#tx-count').textContent = `${d.total} transações registradas`;

        const saldo = num(d.total_saques) - num(d.total_depositos);
        $('#wallet-kpis').innerHTML = [
            kpi('Saldo líquido', signed(saldo), saldo >= 0 ? 'Você retirou mais do que depositou' : 'Você depositou mais do que retirou', tone(saldo)),
            kpi('Depositado', money(d.total_depositos), `${num(d.count_depositos)} depósitos`, 'up'),
            kpi('Sacado', money(d.total_saques), `${num(d.count_saques)} saques`, 'down'),
        ].join('');

        tbody.innerHTML = d.transacoes.length ? d.transacoes.map(t => {
            const dep = t.tipo === 'deposito';
            return `<tr>
                <td class="num" data-label="Data">${fmtDate(t.data)}</td>
                <td data-label="Tipo"><span class="tag ${dep ? 'tag-win' : 'tag-loss'}">${dep ? 'Depósito' : 'Saque'}</span></td>
                <td class="num r ${dep ? 'up' : 'down'}" data-label="Valor">${dep ? '+' : '−'}${money(t.valor)}</td>
                <td class="event">${esc(t.descricao || '—')}</td>
                <td class="num muted" data-label="Registrado">${t.created_at ? `${fmtDate(t.created_at)} ${t.created_at.slice(11, 16)}` : '—'}</td>
                <td class="actions"><button class="btn btn-icon danger" data-action="delete-tx" data-id="${t.id}" aria-label="Excluir">${icon('trash', 'icon-sm')}</button></td>
            </tr>`;
        }).join('') : '<tr><td colspan="6" class="empty">Nenhuma transação encontrada.</td></tr>';
        pager('tx');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="6" class="empty">${esc(e.message)}</td></tr>`;
    }
}

const walletDlg = $('#wallet-dialog');
const walletForm = $('#wallet-form');

function setWalletTipo(tipo) {
    App.walletTipo = tipo;
    $$('[data-tipo]', walletDlg).forEach(b => b.setAttribute('aria-pressed', b.dataset.tipo === tipo));
    $('#wallet-submit').textContent = tipo === 'deposito' ? 'Confirmar depósito' : 'Confirmar saque';
    $('#wallet-submit').className = `btn ${tipo === 'deposito' ? 'btn-primary' : 'btn-danger'}`;
}

function openWallet() {
    if (!App.stats) return;
    walletForm.reset();
    $('#wallet-banca').textContent = money(bancaAtual(App.stats));
    walletForm.elements.data.value = todayISO();
    setWalletTipo('deposito');
    walletDlg.showModal();
}

walletForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!walletForm.reportValidity()) return;
    const body = { ...Object.fromEntries(new FormData(walletForm)), tipo: App.walletTipo };
    const btn = $('#wallet-submit');
    btn.disabled = true;
    try {
        await api('api/wallet.php', { method: 'POST', body });
        walletDlg.close();
        toast(`${App.walletTipo === 'deposito' ? 'Depósito' : 'Saque'} de ${money(body.valor)} registrado.`);
        await loadStats();
        if (App.page === 'carteira') loadTx();
    } catch (err) {
        toast(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
});

async function deleteTx(id) {
    if (!confirm('Excluir esta transação?')) return;
    try {
        await api(`api/wallet.php?id=${encodeURIComponent(id)}`, { method: 'DELETE' });
        toast('Transação excluída.');
        await loadStats();
        loadTx();
    } catch (e) { toast(e.message, 'error'); }
}

// ── Perfil ───────────────────────────────────────────────────
const profileForm = $('#profile-form');
const passwordForm = $('#password-form');
const DATE_LONG = new Intl.DateTimeFormat('pt-BR', { month: 'long', year: 'numeric' });

// Reflete nome/e-mail/foto em todos os pontos da tela (menu lateral, página de perfil)
function paintUser(p) {
    $$('[data-user-nome]').forEach(el => { el.textContent = p.nome; });
    $$('[data-user-email]').forEach(el => { el.textContent = p.email; });
    $$('[data-avatar]').forEach(el => {
        if (p.avatar) {
            const img = document.createElement('img');
            img.src = p.avatar; img.alt = '';
            el.replaceChildren(img);
        } else {
            el.textContent = (p.nome || '?').trim().charAt(0).toUpperCase();
        }
    });
    $('#avatar-remove').hidden = !p.avatar;
}

function paintAccount(p) {
    const badge = $('#p-email-badge');
    badge.textContent = p.verified ? 'confirmado' : 'não confirmado';
    badge.className = `badge ${p.verified ? 'ok' : 'warn'}`;
    $('#p-email-pending').hidden = !p.pending_email;
    $('#p-email-pending').textContent = p.pending_email ? `Aguardando confirmação de ${p.pending_email}: abra o link enviado para esse endereço.` : '';
    $('#verify-banner')?.toggleAttribute('hidden', p.verified);

    const tb = $('#twofa-badge');
    tb.textContent = p.twofa ? 'ativa' : 'desativada';
    tb.className = `badge ${p.twofa ? 'ok' : ''}`;
    $('#twofa-setup-btn').hidden = p.twofa;
    $('#twofa-disable-btn').hidden = !p.twofa;
    $('#twofa-recovery-btn').hidden = !p.twofa;
    $('#twofa-text').textContent = p.twofa
        ? `Ativa. Códigos de recuperação restantes: ${p.recovery_left}.`
        : 'Pede um código do aplicativo autenticador (Google Authenticator, Authy…) a cada login.';
}

async function loadProfile() {
    try {
        const p = await api('api/profile.php');
        App.profile = p;
        const f = profileForm.elements;
        f.nome.value = p.nome;
        f.email.value = p.email;
        f.banca_inicial.value = num(p.banca_inicial).toFixed(2);
        f.unidade.value = p.unidade ? num(p.unidade).toFixed(2) : '';
        f.senha_atual.value = '';
        $('#p-senha-email').hidden = true;
        $('#member-since').textContent = `Membro desde ${DATE_LONG.format(new Date(p.created_at.replace(' ', 'T')))}.`;
        paintUser(p);
        paintAccount(p);
    } catch (e) { toast(e.message, 'error'); }
}

// Senha atual só aparece (e é exigida) quando o e-mail muda
profileForm.elements.email.addEventListener('input', e => {
    const changed = App.profile && e.target.value.trim().toLowerCase() !== App.profile.email.toLowerCase();
    $('#p-senha-email').hidden = !changed;
    profileForm.elements.senha_atual.required = changed;
});

async function submitWith(form, fn, validate = true) {
    if (validate && !form.reportValidity()) return;
    form.classList.add('busy');
    try { await fn(); } catch (e) { toast(e.message, 'error'); } finally { form.classList.remove('busy'); }
}

profileForm.addEventListener('submit', e => {
    e.preventDefault();
    submitWith(profileForm, async () => {
        const p = await api('api/profile.php?action=dados', { method: 'POST', body: Object.fromEntries(new FormData(profileForm)) });
        App.profile = p;
        paintUser(p);
        paintAccount(p);
        profileForm.elements.email.value = p.email;
        profileForm.elements.senha_atual.value = '';
        $('#p-senha-email').hidden = true;
        toast(p.message || 'Perfil atualizado.', 'success', p.message ? 8000 : 3500);
        loadStats(); // banca inicial e unidade afetam painel e gráficos
    });
});

passwordForm.addEventListener('submit', e => {
    e.preventDefault();
    submitWith(passwordForm, async () => {
        const r = await api('api/profile.php?action=senha', { method: 'POST', body: Object.fromEntries(new FormData(passwordForm)) });
        setCsrf(r.csrf);
        passwordForm.reset();
        toast('Senha atualizada. Outras sessões foram encerradas.');
    });
});

function setCsrf(token) {
    CSRF = token;
    $('meta[name=csrf]').content = token;
}

$('#avatar-input').addEventListener('change', async e => {
    const file = e.target.files[0];
    e.target.value = ''; // permite escolher o mesmo arquivo de novo
    if (!file) return;
    if (file.size > 2 * 1024 * 1024) return toast('A imagem deve ter até 2 MB.', 'error');
    const fd = new FormData();
    fd.append('avatar', file);
    submitWith(profileForm, async () => {
        const r = await api('api/profile.php?action=avatar', { method: 'POST', body: fd });
        App.profile = { ...App.profile, avatar: r.avatar };
        paintUser(App.profile);
        toast('Foto atualizada.');
    }, false);
});

async function removeAvatar() {
    if (!confirm('Remover sua foto de perfil?')) return;
    submitWith(profileForm, async () => {
        await api('api/profile.php?action=avatar', { method: 'DELETE' });
        App.profile = { ...App.profile, avatar: null };
        paintUser(App.profile);
        toast('Foto removida.');
    }, false);
}

async function resendVerify(btn) {
    btn.disabled = true;
    try {
        await api('api/profile.php?action=reenviar', { method: 'POST' });
        toast('Link de confirmação reenviado. Confira a caixa de entrada e o spam.');
    } catch (e) { toast(e.message, 'error'); btn.disabled = false; }
}

// ── Confirmações seguras (senha / código / digitar EXCLUIR) ──
const secureDlg = $('#secure-dialog');
const secureForm = $('#secure-form');
let secureAction = null;

// fields: quais campos pedir; action: recebe os valores e chama a API (erro mantém o diálogo aberto)
function askSecure({ title, text, fields, submit = 'Confirmar', danger = false, action }) {
    secureForm.reset();
    $('#secure-title').textContent = title;
    $('#secure-text').textContent = text;
    $$('[data-secure]', secureForm).forEach(el => {
        const on = fields.includes(el.dataset.secure);
        el.hidden = !on;
        $('input', el).required = on;
    });
    const btn = $('#secure-submit');
    btn.textContent = submit;
    btn.className = `btn ${danger ? 'btn-danger' : 'btn-primary'}`;
    secureAction = action;
    secureDlg.showModal();
}

secureForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!secureForm.reportValidity()) return;
    const values = Object.fromEntries(new FormData(secureForm));
    const btn = $('#secure-submit');
    btn.disabled = true;
    try {
        await secureAction(values);
        secureDlg.close();
    } catch (err) {
        toast(err.message, 'error');
    } finally {
        btn.disabled = false;
    }
});

// ── 2FA ──────────────────────────────────────────────────────
const twofaDlg = $('#twofa-dialog');
const twofaForm = $('#twofa-form');
let recoveryCodes = [];

function twofaStep(step) {
    $$('[data-step]', twofaForm).forEach(el => { el.hidden = el.dataset.step !== step; });
    $('#twofa-code').required = step === 'scan';
    $('#twofa-submit').textContent = step === 'scan' ? 'Ativar' : 'Guardei os códigos';
    $('#twofa-cancel').hidden = step === 'codes';
    $('#twofa-title').textContent = step === 'scan' ? 'Ativar duas etapas' : 'Códigos de recuperação';
}

function showRecovery(codes) {
    recoveryCodes = codes;
    $('#twofa-recovery').innerHTML = codes.map(c => `<li class="num">${esc(c)}</li>`).join('');
    twofaStep('codes');
    if (!twofaDlg.open) twofaDlg.showModal();
}

function twofaSetup() {
    askSecure({
        title: 'Ativar duas etapas', text: 'Confirme sua senha para começar.', fields: ['senha'], submit: 'Continuar',
        action: async ({ senha }) => {
            const r = await api('api/profile.php?action=2fa-setup', { method: 'POST', body: { senha } });
            twofaForm.reset();
            const qr = qrcode(0, 'M');
            qr.addData(r.uri);
            qr.make();
            $('#twofa-qr').innerHTML = qr.createSvgTag({ cellSize: 5, margin: 4, scalable: true });
            $('#twofa-secret').textContent = r.secret.match(/.{1,4}/g).join(' ');
            twofaStep('scan');
            setTimeout(() => twofaDlg.showModal()); // abre depois que o diálogo de senha fechar
        },
    });
}

twofaForm.addEventListener('submit', async e => {
    e.preventDefault();
    if ($('[data-step=codes]', twofaForm).hidden === false) { twofaDlg.close(); return loadProfile(); }
    if (!twofaForm.reportValidity()) return;
    const btn = $('#twofa-submit');
    btn.disabled = true;
    try {
        const r = await api('api/profile.php?action=2fa-enable', { method: 'POST', body: { code: $('#twofa-code').value } });
        showRecovery(r.recovery_codes);
        toast('Verificação em duas etapas ativada.');
    } catch (err) { toast(err.message, 'error'); } finally { btn.disabled = false; }
});

function twofaDisable() {
    askSecure({
        title: 'Desativar duas etapas', text: 'Sua conta volta a pedir só a senha. Confirme com a senha e um código do aplicativo.',
        fields: ['senha', 'code'], submit: 'Desativar', danger: true,
        action: async v => {
            await api('api/profile.php?action=2fa-disable', { method: 'POST', body: v });
            toast('Verificação em duas etapas desativada.');
            loadProfile();
        },
    });
}

function twofaRecovery() {
    askSecure({
        title: 'Novos códigos', text: 'Os códigos de recuperação antigos deixam de valer.', fields: ['senha'], submit: 'Gerar',
        action: async ({ senha }) => {
            const r = await api('api/profile.php?action=2fa-recovery', { method: 'POST', body: { senha } });
            setTimeout(() => showRecovery(r.recovery_codes));
        },
    });
}

function deleteAccount() {
    askSecure({
        title: 'Excluir conta', text: 'Isso apaga sua conta, apostas, transações e foto. Não dá para desfazer. Se quiser, baixe seus dados antes.',
        fields: ['senha', 'confirma'], submit: 'Excluir definitivamente', danger: true,
        action: async v => {
            await api('api/profile.php?action=excluir', { method: 'POST', body: v });
            location.href = 'login.php';
        },
    });
}

// ── Delegação de eventos ─────────────────────────────────────
document.addEventListener('click', e => {
    const el = e.target.closest('[data-action], [data-page], [data-tipo], [data-bettype], [data-breakdown], [data-monthly], [data-group]');
    if (!el) return;
    el.closest('details.menu')?.removeAttribute('open');
    if (!el) return;
    if (el.dataset.page) return showPage(el.dataset.page);
    if (el.dataset.tipo) return setWalletTipo(el.dataset.tipo);
    if (el.dataset.bettype) return setBetType(el.dataset.bettype);
    if (el.dataset.breakdown) { App.breakdown = el.dataset.breakdown; return renderBreakdown(); }
    if (el.dataset.monthly) { App.monthlyMode = el.dataset.monthly; return App.stats && renderMonthlyAnalysis(App.stats); }
    if (el.dataset.group !== undefined && !el.dataset.action) return setRecentGroup(el.dataset.group);

    const { id, dir } = el.dataset;
    switch (el.dataset.action) {
        case 'new-bet':          return openBet();
        case 'edit-bet':         return openBet(App.bets.byId.get(id));
        case 'delete-bet':       return deleteBet(id);
        case 'recent-filter':    return setRecentGroup(App.recentGroup);
        case 'see-all':          return seeAll(el.dataset.group ?? App.recentGroup);
        case 'toggle-filters': {
            const p = $('#bet-filters');
            p.hidden = !p.hidden;
            return el.setAttribute('aria-expanded', !p.hidden);
        }
        case 'dismiss-verify':
            sessionStorage.setItem('bt-verify-dismissed', '1');
            return $('#verify-banner').remove();
        case 'resolve':          return resolveBet(id, el.dataset.status);
        case 'delete-tx':        return deleteTx(id);
        case 'open-wallet':      return openWallet();
        case 'remove-avatar':    return removeAvatar();
        case 'resend-verify':    return resendVerify(el);
        case 'twofa-setup':      return twofaSetup();
        case 'twofa-disable':    return twofaDisable();
        case 'twofa-recovery':   return twofaRecovery();
        case 'delete-account':   return deleteAccount();
        case 'copy-recovery':    return navigator.clipboard.writeText(recoveryCodes.join('\n')).then(() => toast('Códigos copiados.'));
        case 'export-csv':       return download(`api/bets.php?${new URLSearchParams({ format: 'csv', ...betParams() })}`);
        case 'add-selection':    return $('input', addSelection()).focus();
        case 'remove-selection': el.closest('.sel-row').remove(); return updatePreview();
        case 'unit-pick':
            betForm.elements.stake.value = (App.unit * Number(el.dataset.u)).toFixed(2);
            return updatePreview();
        case 'close-dialog':     return el.closest('dialog').close();
        case 'chart-month': {
            const d = new Date(App.chart.year, App.chart.month - 1 + Number(dir));
            App.chart = { year: d.getFullYear(), month: d.getMonth() + 1 };
            return loadStats();
        }
        case 'page': {
            const list = el.dataset.list;
            App[list].page += Number(dir);
            return list === 'bets' ? loadBets() : loadTx();
        }
        case 'clear-filters': {
            filterFields(el.dataset.target).forEach(x => { x.value = ''; });
            if (el.dataset.target === 'bet-filters') $('#bet-search').value = '';
            document.getElementById(el.dataset.target).dispatchEvent(new Event('change'));
        }
    }
});

// Clique no backdrop fecha o dialog
$$('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

const reloadBets = () => { App.bets.page = 0; loadBets(); };
$('#bet-filters').addEventListener('change', reloadBets);
$('#bet-search').addEventListener('input', debounce(reloadBets));
$('#tx-filters').addEventListener('change', () => { App.tx.page = 0; loadTx(); });
$('#analysis-filters').addEventListener('change', loadAnalysis);
// Voltar/avançar do navegador e links com #pagina
window.addEventListener('hashchange', () => { if (location.hash.slice(1) !== App.page) showPage(location.hash.slice(1)); });

// "Ver todas" leva para Apostas já filtrada pelo resultado escolhido
function seeAll(group) {
    const status = group === 'pending' ? 'Pending' : GROUPS[group]?.status || '';
    filterFields('bet-filters').forEach(x => { x.value = ''; });
    $('#bet-search').value = '';
    $('#bet-filters [name=status]').value = status;
    if (status) { $('#bet-filters').hidden = false; $('[data-action=toggle-filters]').setAttribute('aria-expanded', 'true'); }
    showPage('apostas');
}

// ── Init ─────────────────────────────────────────────────────
if (sessionStorage.getItem('bt-verify-dismissed')) $('#verify-banner')?.remove();
if (window.Chart) chartReady();
showPage(location.hash.slice(1) || 'dashboard');
loadStats();
loadOptions();
