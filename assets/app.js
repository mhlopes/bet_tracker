// ============================================================
// BetTracker — dashboard. Sem handlers inline (compatível com CSP).
// ============================================================

const $ = (sel, root = document) => root.querySelector(sel);
let CSRF = $('meta[name=csrf]').content; // muda quando a senha é trocada (sessão regenerada)

const App = {
    page: 'dashboard', stats: null, charts: {},
    bets: { page: 0, per: 15, total: 0, byId: new Map() },
    tx:   { page: 0, per: 15, total: 0 },
    chart: { year: new Date().getFullYear(), month: new Date().getMonth() + 1 },
    walletTipo: 'deposito',
};

const C = { up: '#a3e66b', down: '#ff6f52', void: '#e9b949', ink2: '#a8a092', ink3: '#8a8274', line: '#2a2722', surface: '#161512' };

// ── Formatação ───────────────────────────────────────────────
const BRL = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
const num = v => Number(v) || 0;
const money = v => BRL.format(num(v));
const signed = v => (num(v) > 0 ? '+' : '') + BRL.format(num(v));
const pct = v => `${num(v) > 0 ? '+' : ''}${num(v).toLocaleString('pt-BR', { maximumFractionDigits: 2 })}%`;
const tone = v => num(v) > 0 ? 'up' : num(v) < 0 ? 'down' : 'muted';
const fmtDate = d => d ? d.slice(0, 10).split('-').reverse().join('/') : '—';
const todayISO = () => { const d = new Date(); return new Date(d - d.getTimezoneOffset() * 6e4).toISOString().slice(0, 10); };
const MONTH = new Intl.DateTimeFormat('pt-BR', { month: 'short', year: '2-digit', timeZone: 'UTC' });
const monthLabel = ym => MONTH.format(new Date(`${ym}-01T00:00:00Z`)).replace('. de ', '/').replace('.', '');
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);
const icon = (id, cls = '') => `<svg class="icon ${cls}" aria-hidden="true"><use href="assets/icons.svg#${id}"/></svg>`;
const TAG = { Win: 'tag-win', Loss: 'tag-loss', Void: 'tag-void' };
const kpi = (label, value, sub, cls = '') =>
    `<div class="kpi"><div class="label">${label}</div><div class="kpi-value num ${cls}">${value}</div><div class="kpi-sub">${sub}</div></div>`;
const tag = s => `<span class="tag ${TAG[s] || ''}">${esc(s)}</span>`;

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
    if (!res.ok || data.error) throw new Error(data.error || `Erro ${res.status}`);
    return data;
}

function toast(msg, type = 'success') {
    const t = document.createElement('div');
    t.className = `toast ${type}`;
    t.textContent = msg;
    $('#toasts').append(t);
    setTimeout(() => t.remove(), 3500);
}

const filterFields = id => [...document.getElementById(id).querySelectorAll('[name]')];
const filtersOf = id => Object.fromEntries(filterFields(id).filter(el => el.value).map(el => [el.name, el.value]));

// ── Navegação (hash mantém a página ao recarregar) ───────────
function showPage(name) {
    if (!document.getElementById(`page-${name}`)) name = 'dashboard';
    document.querySelectorAll('.page').forEach(p => { p.hidden = p.id !== `page-${name}`; });
    document.querySelectorAll('.rail [data-page]').forEach(b => {
        if (b.dataset.page === name) b.setAttribute('aria-current', 'page'); else b.removeAttribute('aria-current');
    });
    App.page = name;
    history.replaceState(null, '', `#${name}`);
    if (name === 'apostas')  { App.bets.page = 0; loadBets(); }
    if (name === 'carteira') { App.tx.page = 0; loadTx(); }
    if (name === 'analise' && App.stats) renderAnalysis(App.stats);
    if (name === 'perfil') loadProfile();
}

// ── Stats / Painel ───────────────────────────────────────────
const bancaAtual = s => num(s.banca_inicial) + num(s.global.total_profit) + num(s.total_transacoes);

async function loadStats() {
    try {
        const s = await api(`api/stats.php?chart_year=${App.chart.year}&chart_month=${App.chart.month}`);
        App.stats = s;
        const g = s.global;

        const h = new Date().getHours();
        $('#greeting').textContent = `${h < 12 ? 'Bom dia' : h < 18 ? 'Boa tarde' : 'Boa noite'}, ${s.user.nome.split(' ')[0]}. Aqui está seu resumo.`;

        $('#banca').textContent = money(bancaAtual(s));
        $('#hero-profit').textContent = signed(g.total_profit);
        $('#hero-profit').className = `num ${tone(g.total_profit)}`;
        $('#hero-roi').textContent = pct(g.roi_pct);
        $('#hero-roi').className = `num ${tone(g.roi_pct)}`;
        $('#hero-winrate').textContent = `${num(g.win_rate).toLocaleString('pt-BR')}%`;

        $('#kpis').innerHTML = [
            kpi('Apostas', num(g.total_bets), `${num(g.wins)}W · ${num(g.losses)}L · ${num(g.voids)}V`),
            kpi('Semana', signed(s.week.week_profit), `${num(s.week.week_bets)} apostas`, tone(s.week.week_profit)),
            kpi('Mês', signed(s.month.month_profit), `${num(s.month.month_bets)} apostas`, tone(s.month.month_profit)),
            kpi('Ano', signed(s.year.year_profit), `${num(s.year.year_bets)} apostas`, tone(s.year.year_profit)),
            kpi('Odd média', num(g.avg_odd).toFixed(2), 'Win + Loss'),
            kpi('Volume', money(g.total_staked), 'total apostado'),
        ].join('');

        const now = new Date();
        $('#chart-month-label').textContent = monthLabel(`${App.chart.year}-${String(App.chart.month).padStart(2, '0')}`);
        $('#chart-next').disabled = App.chart.year === now.getFullYear() && App.chart.month === now.getMonth() + 1;

        $('#recent-body').innerHTML = s.recent.length
            ? s.recent.map(b => `<tr>
                <td class="num">${fmtDate(b.bet_date)}</td>
                <td class="event">${esc(b.event_name)}</td>
                <td class="num r">${money(b.stake)}</td>
                <td class="num r">${num(b.odd).toFixed(2)}</td>
                <td>${tag(b.status)}</td>
                <td class="num r ${tone(b.profit)}">${signed(b.profit)}</td></tr>`).join('')
            : '<tr><td colspan="6" class="empty">Nenhuma aposta ainda. Registre a primeira em “Nova aposta”.</td></tr>';

        await document.fonts.ready; // Chart.js mede os rótulos: sem a fonte carregada, o eixo corta
        if (window.Chart) {
            renderBankroll(s);
            renderPie(g);
            renderBars('chart-monthly', s.monthly.map(m => num(m.profit)), s.monthly, signed);
        }
        if (App.page === 'analise') renderAnalysis(s);
    } catch (e) {
        toast(e.message || 'Erro ao carregar dados.', 'error');
    }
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

function renderPie(g) {
    const data = [num(g.wins), num(g.losses), num(g.voids)];
    if (!data.some(Boolean)) return emptyChart('chart-pie', 'Sem apostas ainda.');
    mountChart('chart-pie', {
        type: 'doughnut',
        data: { labels: ['Win', 'Loss', 'Void'], datasets: [{ data, backgroundColor: [C.up, C.down, C.void], borderColor: C.surface, borderWidth: 3 }] },
        options: { cutout: '72%', plugins: { legend: { display: true, position: 'bottom', labels: { boxWidth: 8, boxHeight: 8, usePointStyle: true, padding: 16 } } } },
    });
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

function renderAnalysis(s) {
    const g = s.global, m = s.month;
    const avgStake = num(g.total_bets) ? num(g.total_staked) / num(g.total_bets) : 0;
    $('#analysis-kpis').innerHTML = [
        kpi('Lucro no mês', signed(m.month_profit), `Apostado: ${money(m.month_staked)}`, tone(m.month_profit)),
        kpi('Stake médio', money(avgStake), 'por aposta'),
        kpi('Odd média', num(g.avg_odd).toFixed(3), 'Win + Loss'),
        kpi('ROI global', pct(g.roi_pct), `Acerto: ${num(g.win_rate).toLocaleString('pt-BR')}%`, tone(g.roi_pct)),
    ].join('');
    if (!window.Chart) return;
    renderBars('chart-monthly-analysis', s.monthly.map(x => num(x.profit)), s.monthly, signed);
    renderBars('chart-roi', s.monthly.map(x => num(x.staked) ? +(num(x.profit) / num(x.staked) * 100).toFixed(2) : 0), s.monthly, pct);
}

// ── Apostas ──────────────────────────────────────────────────
async function loadBets() {
    const tbody = $('#bets-body');
    const { page, per } = App.bets;
    try {
        const params = new URLSearchParams({ limit: per, offset: page * per, ...filtersOf('bet-filters') });
        const data = await api(`api/bets.php?${params}`);
        App.bets.total = num(data.total);
        App.bets.byId = new Map(data.bets.map(b => [String(b.id), b]));
        $('#bets-count').textContent = `${data.total} apostas registradas`;
        tbody.innerHTML = data.bets.length ? data.bets.map(b => `<tr>
            <td class="num">${fmtDate(b.bet_date)}</td>
            <td class="event">${esc(b.event_name)}${b.notes ? `<small>${esc(b.notes)}</small>` : ''}</td>
            <td class="num r">${money(b.stake)}</td>
            <td class="num r">${num(b.odd).toFixed(2)}</td>
            <td>${tag(b.status)}</td>
            <td class="num r ${tone(b.profit)}">${signed(b.profit)}</td>
            <td class="actions">
                <button class="btn btn-icon" data-action="edit-bet" data-id="${b.id}" aria-label="Editar">${icon('pencil', 'icon-sm')}</button>
                <button class="btn btn-icon danger" data-action="delete-bet" data-id="${b.id}" aria-label="Excluir">${icon('trash', 'icon-sm')}</button>
            </td></tr>`).join('')
            : '<tr><td colspan="7" class="empty">Nenhuma aposta encontrada.</td></tr>';
        pager('bets');
    } catch (e) {
        tbody.innerHTML = `<tr><td colspan="7" class="empty">${esc(e.message)}</td></tr>`;
    }
}

function pager(list) {
    const st = App[list];
    const pages = Math.max(1, Math.ceil(st.total / st.per));
    $(`#${list}-page`).textContent = `${st.page + 1} / ${pages}`;
    document.querySelectorAll(`[data-action=page][data-list=${list}]`).forEach(b => {
        b.disabled = b.dataset.dir < 0 ? st.page === 0 : st.page >= pages - 1;
    });
}

const betDlg = $('#bet-dialog');
const betForm = $('#bet-form');

function openBet(bet = null) {
    betForm.reset();
    $('#bet-dialog-title').textContent = bet ? 'Editar aposta' : 'Nova aposta';
    const f = betForm.elements;
    f.id.value = bet?.id ?? '';
    f.bet_date.value = bet?.bet_date ?? todayISO();
    f.event_name.value = bet?.event_name ?? '';
    f.stake.value = bet?.stake ?? '';
    f.odd.value = bet?.odd ?? '';
    f.status.value = bet?.status ?? 'Loss';
    f.notes.value = bet?.notes ?? '';
    updatePreview();
    betDlg.showModal();
}

function updatePreview() {
    const f = betForm.elements;
    const stake = num(f.stake.value), odd = num(f.odd.value);
    const profit = { Win: stake * (odd - 1), Loss: -stake }[f.status.value] ?? 0;
    const el = $('#profit-preview');
    el.textContent = stake ? signed(profit) : '—';
    el.className = `num ${tone(profit)}`;
}

betForm.addEventListener('input', updatePreview);
betForm.addEventListener('submit', async e => {
    e.preventDefault();
    if (!betForm.reportValidity()) return;
    const { id, ...body } = Object.fromEntries(new FormData(betForm));
    const btn = betForm.querySelector('[type=submit]');
    btn.disabled = true;
    try {
        await api(id ? `api/bets.php?id=${encodeURIComponent(id)}` : 'api/bets.php', { method: id ? 'PUT' : 'POST', body });
        betDlg.close();
        toast(id ? 'Aposta atualizada.' : 'Aposta registrada.');
        await loadStats();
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
        $('#wallet-kpis').innerHTML = `
            <div class="kpi"><div class="label">Saldo líquido</div><div class="kpi-value num ${tone(saldo)}">${signed(saldo)}</div>
                <div class="kpi-sub">${saldo >= 0 ? 'Você retirou mais do que depositou' : 'Você depositou mais do que retirou'}</div></div>
            <div class="kpi"><div class="label">Depositado</div><div class="kpi-value num up">${money(d.total_depositos)}</div><div class="kpi-sub">${num(d.count_depositos)} depósitos</div></div>
            <div class="kpi"><div class="label">Sacado</div><div class="kpi-value num down">${money(d.total_saques)}</div><div class="kpi-sub">${num(d.count_saques)} saques</div></div>`;

        tbody.innerHTML = d.transacoes.length ? d.transacoes.map(t => {
            const dep = t.tipo === 'deposito';
            return `<tr>
                <td class="num">${fmtDate(t.data)}</td>
                <td><span class="tag ${dep ? 'tag-win' : 'tag-loss'}">${dep ? 'Depósito' : 'Saque'}</span></td>
                <td class="num r ${dep ? 'up' : 'down'}">${dep ? '+' : '−'}${money(t.valor)}</td>
                <td class="event">${esc(t.descricao || '—')}</td>
                <td class="num muted">${t.created_at ? `${fmtDate(t.created_at)} ${t.created_at.slice(11, 16)}` : '—'}</td>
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
    walletDlg.querySelectorAll('[data-tipo]').forEach(b => b.setAttribute('aria-pressed', b.dataset.tipo === tipo));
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
    document.querySelectorAll('[data-user-nome]').forEach(el => { el.textContent = p.nome; });
    document.querySelectorAll('[data-user-email]').forEach(el => { el.textContent = p.email; });
    document.querySelectorAll('[data-avatar]').forEach(el => {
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

async function loadProfile() {
    try {
        const p = await api('api/profile.php');
        App.profile = p;
        const f = profileForm.elements;
        f.nome.value = p.nome;
        f.email.value = p.email;
        f.banca_inicial.value = num(p.banca_inicial).toFixed(2);
        f.senha_atual.value = '';
        $('#p-senha-email').hidden = true;
        $('#member-since').textContent = `Membro desde ${DATE_LONG.format(new Date(p.created_at.replace(' ', 'T')))}.`;
        paintUser(p);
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
        profileForm.elements.senha_atual.value = '';
        $('#p-senha-email').hidden = true;
        toast('Perfil atualizado.');
        loadStats(); // banca inicial afeta banca atual e gráficos
    });
});

passwordForm.addEventListener('submit', e => {
    e.preventDefault();
    submitWith(passwordForm, async () => {
        const r = await api('api/profile.php?action=senha', { method: 'POST', body: Object.fromEntries(new FormData(passwordForm)) });
        CSRF = r.csrf;
        $('meta[name=csrf]').content = r.csrf;
        passwordForm.reset();
        toast('Senha atualizada. Outras sessões foram encerradas.');
    });
});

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

// ── Delegação de eventos ─────────────────────────────────────
document.addEventListener('click', e => {
    const el = e.target.closest('[data-action], [data-page], [data-tipo]');
    if (!el) return;
    if (el.dataset.page) return showPage(el.dataset.page);
    if (el.dataset.tipo) return setWalletTipo(el.dataset.tipo);

    const { id, dir } = el.dataset;
    switch (el.dataset.action) {
        case 'new-bet':      return openBet();
        case 'edit-bet':     return openBet(App.bets.byId.get(id));
        case 'delete-bet':   return deleteBet(id);
        case 'delete-tx':    return deleteTx(id);
        case 'open-wallet':  return openWallet();
        case 'remove-avatar': return removeAvatar();
        case 'close-dialog': return el.closest('dialog').close();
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
            document.getElementById(el.dataset.target).dispatchEvent(new Event('change'));
        }
    }
});

// Clique no backdrop fecha o dialog
document.querySelectorAll('dialog').forEach(d => d.addEventListener('click', e => { if (e.target === d) d.close(); }));

$('#bet-filters').addEventListener('change', () => { App.bets.page = 0; loadBets(); });
$('#tx-filters').addEventListener('change', () => { App.tx.page = 0; loadTx(); });

// ── Init ─────────────────────────────────────────────────────
if (window.Chart) chartReady();
showPage(location.hash.slice(1) || 'dashboard');
loadStats();
