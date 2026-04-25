<?php
// ============================================================
// index.php — Dashboard Principal (v2 Multi-tenant)
// Primeira linha: guarda de autenticação
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

requireAuth(); // ← Redireciona para login.php se não autenticado

$user = currentUser();
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard — BetTracker</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Syne:wght@400;600;700;800&family=DM+Mono:wght@300;400;500&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        /* ── Variáveis ────────────────────────────────────── */
        :root {
            --bg-0:#08090c; --bg-1:#10121a; --bg-2:#181c28; --bg-3:#1f2535;
            --border:rgba(255,255,255,.07); --text-1:#f0f2f8; --text-2:#8b95b0; --text-3:#555f7a;
            --accent:#00e5a0; --accent-dim:rgba(0,229,160,.1);
            --red:#ff4b6e; --red-dim:rgba(255,75,110,.12);
            --yellow:#f5c842; --blue:#4a9eff;
            --radius:8px; --radius-md:14px; --radius-lg:20px;
            --font:'Syne',sans-serif; --mono:'DM Mono',monospace;
            --t:.2s cubic-bezier(.4,0,.2,1);
        }
        *,*::before,*::after{box-sizing:border-box;margin:0;padding:0;}
        html{scroll-behavior:smooth;}
        body{
            background:var(--bg-0); color:var(--text-1); font-family:var(--font);
            min-height:100vh;
            background-image:radial-gradient(ellipse 80% 50% at 50% -20%,rgba(0,229,160,.05),transparent);
        }

        /* ── Layout ───────────────────────────────────────── */
        .layout{display:grid;grid-template-columns:220px 1fr;min-height:100vh;}

        /* ── Sidebar ──────────────────────────────────────── */
        .sidebar{
            background:var(--bg-1);border-right:1px solid var(--border);
            padding:24px 16px;display:flex;flex-direction:column;
            position:sticky;top:0;height:100vh;overflow-y:auto;
        }
        .logo{display:flex;align-items:center;gap:9px;margin-bottom:28px;}
        .logo-icon{
            width:34px;height:34px;background:linear-gradient(135deg,var(--accent),#00b37a);
            border-radius:8px;display:grid;place-items:center;font-size:16px;flex-shrink:0;
        }
        .logo-text{font-size:1rem;font-weight:800;letter-spacing:-.02em;}
        .logo-text span{color:var(--accent);}

        /* ── User Card na Sidebar ─────────────────────────── */
        .user-card{
            background:var(--bg-3);border:1px solid var(--border);
            border-radius:var(--radius-md);padding:14px;margin-bottom:24px;
        }
        .user-avatar{
            width:38px;height:38px;border-radius:50%;
            background:linear-gradient(135deg,#4a9eff,#00e5a0);
            display:grid;place-items:center;font-weight:800;font-size:.95rem;
            color:#000;margin-bottom:10px;
        }
        .user-name{font-size:.85rem;font-weight:700;color:var(--text-1);margin-bottom:2px;
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
        .user-email{font-size:.68rem;color:var(--text-3);font-family:var(--mono);
            white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}

        .nav-label{font-size:.62rem;font-weight:600;letter-spacing:.12em;text-transform:uppercase;
            color:var(--text-3);padding:0 8px;margin-bottom:6px;}
        .nav-item{
            display:flex;align-items:center;gap:9px;padding:9px 11px;border-radius:var(--radius);
            cursor:pointer;color:var(--text-2);font-size:.84rem;font-weight:600;
            transition:all var(--t);border:none;background:none;width:100%;text-align:left;
            margin-bottom:2px;
        }
        .nav-item:hover,.nav-item.active{background:var(--bg-3);color:var(--text-1);}
        .nav-item.active{color:var(--accent);}
        .nav-icon{font-size:1rem;width:18px;text-align:center;}

        .sidebar-footer{margin-top:auto;padding-top:16px;border-top:1px solid var(--border);}
        .btn-logout{
            display:flex;align-items:center;gap:8px;width:100%;padding:9px 11px;
            border-radius:var(--radius);background:var(--red-dim);
            border:1px solid rgba(255,75,110,.2);color:var(--red);
            font-family:var(--font);font-size:.82rem;font-weight:700;cursor:pointer;
            transition:all var(--t);text-decoration:none;
        }
        .btn-logout:hover{background:rgba(255,75,110,.22);}

        /* ── Main ─────────────────────────────────────────── */
        .main{padding:28px 32px;overflow-x:hidden;}
        .page{display:none;animation:fadeIn .3s ease;}
        .page.active{display:block;}
        @keyframes fadeIn{from{opacity:0;transform:translateY(8px);}to{opacity:1;transform:translateY(0);}}

        /* ── Topbar ───────────────────────────────────────── */
        .topbar{
            display:flex;align-items:center;justify-content:space-between;
            margin-bottom:24px;flex-wrap:wrap;gap:12px;
        }
        .page-title{font-size:1.7rem;font-weight:800;letter-spacing:-.03em;}
        .page-subtitle{font-size:.82rem;color:var(--text-2);margin-top:3px;font-weight:400;}
        .topbar-right{display:flex;align-items:center;gap:10px;flex-wrap:wrap;}

        /* ── KPIs ─────────────────────────────────────────── */
        .kpi-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(170px,1fr));gap:14px;margin-bottom:24px;}
        .kpi-card{
            background:var(--bg-2);border:1px solid var(--border);
            border-radius:var(--radius-md);padding:18px;position:relative;overflow:hidden;
            transition:border-color var(--t);
        }
        .kpi-card:hover{border-color:rgba(255,255,255,.13);}
        .kpi-card::before{
            content:'';position:absolute;top:0;left:0;right:0;height:2px;
            border-radius:var(--radius-md) var(--radius-md) 0 0;
        }
        .kpi-card.green::before{background:var(--accent);}
        .kpi-card.red::before{background:var(--red);}
        .kpi-card.blue::before{background:var(--blue);}
        .kpi-card.yellow::before{background:var(--yellow);}
        .kpi-label{font-size:.66rem;font-weight:600;letter-spacing:.1em;text-transform:uppercase;
            color:var(--text-3);margin-bottom:7px;}
        .kpi-value{font-family:var(--mono);font-size:1.5rem;font-weight:500;letter-spacing:-.02em;}
        .kpi-value.profit{color:var(--accent);}
        .kpi-value.loss{color:var(--red);}
        .kpi-value.neutral{color:var(--text-1);}
        .kpi-sub{font-size:.68rem;color:var(--text-3);margin-top:5px;font-family:var(--mono);}

        /* ── Charts ───────────────────────────────────────── */
        .charts-grid{display:grid;grid-template-columns:2fr 1fr;gap:18px;margin-bottom:24px;}
        .chart-card{background:var(--bg-2);border:1px solid var(--border);border-radius:var(--radius-md);padding:22px;}
        .chart-title{
            font-size:.75rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;
            color:var(--text-2);margin-bottom:18px;display:flex;align-items:center;justify-content:space-between;
        }
        .chart-badge{font-size:.62rem;background:var(--bg-3);padding:3px 8px;border-radius:20px;
            color:var(--text-3);font-family:var(--mono);}

        /* ── Tabela ───────────────────────────────────────── */
        .table-card{background:var(--bg-2);border:1px solid var(--border);border-radius:var(--radius-md);overflow:hidden;}
        .table-header{
            padding:16px 22px;border-bottom:1px solid var(--border);
            display:flex;align-items:center;justify-content:space-between;gap:10px;flex-wrap:wrap;
        }
        .table-title{font-size:.8rem;font-weight:700;color:var(--text-2);text-transform:uppercase;letter-spacing:.08em;}
        .table-wrapper{overflow-x:auto;}
        table{width:100%;border-collapse:collapse;font-size:.83rem;}
        thead th{
            padding:10px 15px;text-align:left;font-size:.65rem;font-weight:600;
            letter-spacing:.1em;text-transform:uppercase;color:var(--text-3);
            border-bottom:1px solid var(--border);font-family:var(--mono);
        }
        tbody tr{border-bottom:1px solid var(--border);transition:background var(--t);}
        tbody tr:last-child{border-bottom:none;}
        tbody tr:hover{background:var(--bg-3);}
        tbody td{padding:12px 15px;color:var(--text-1);font-family:var(--mono);font-size:.8rem;}
        td.event-name{
            font-family:var(--font);font-weight:600;font-size:.85rem;
            max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;
        }
        .badge{display:inline-flex;align-items:center;padding:3px 9px;border-radius:20px;
            font-size:.66rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;}
        .badge-win{background:var(--accent-dim);color:var(--accent);}
        .badge-loss{background:var(--red-dim);color:var(--red);}
        .badge-void{background:rgba(245,200,66,.1);color:var(--yellow);}

        /* ── Botões ───────────────────────────────────────── */
        .btn{
            display:inline-flex;align-items:center;gap:7px;padding:9px 16px;
            border-radius:var(--radius);font-family:var(--font);font-size:.83rem;font-weight:700;
            cursor:pointer;border:none;transition:all var(--t);text-decoration:none;
        }
        .btn-primary{background:var(--accent);color:#000;}
        .btn-primary:hover{background:#00ffb3;transform:translateY(-1px);}
        .btn-ghost{background:var(--bg-3);color:var(--text-2);border:1px solid var(--border);}
        .btn-ghost:hover{color:var(--text-1);border-color:rgba(255,255,255,.14);}
        .btn-danger{background:var(--red-dim);color:var(--red);border:1px solid rgba(255,75,110,.2);}
        .btn-danger:hover{background:rgba(255,75,110,.25);}
        .btn-sm{padding:6px 11px;font-size:.73rem;}
        .btn-icon{padding:6px;}

        /* ── Banca indicator ──────────────────────────────── */
        .banca-indicator{
            display:flex;align-items:center;gap:8px;
            background:var(--bg-3);border:1px solid var(--border);
            border-radius:var(--radius);padding:8px 14px;font-family:var(--mono);font-size:.8rem;
        }
        .banca-dot{width:7px;height:7px;border-radius:50%;background:var(--accent);
            box-shadow:0 0 8px var(--accent);animation:pulse 2s infinite;}
        @keyframes pulse{0%,100%{opacity:1;}50%{opacity:.4;}}

        /* ── Modal ────────────────────────────────────────── */
        .modal-overlay{
            position:fixed;inset:0;background:rgba(0,0,0,.75);backdrop-filter:blur(6px);
            z-index:100;display:flex;align-items:center;justify-content:center;
            padding:20px;animation:fadeIn .2s ease;
        }
        .modal-overlay.hidden{display:none;}
        .modal{
            background:var(--bg-2);border:1px solid var(--border);
            border-radius:var(--radius-lg);padding:28px;width:100%;max-width:500px;
            animation:slideUp .25s cubic-bezier(.4,0,.2,1);
        }
        @keyframes slideUp{from{transform:translateY(20px);opacity:0;}to{transform:translateY(0);opacity:1;}}
        .modal-title{font-size:1.15rem;font-weight:800;margin-bottom:22px;letter-spacing:-.02em;}
        .modal-footer{display:flex;gap:9px;justify-content:flex-end;margin-top:24px;}

        /* ── Form ─────────────────────────────────────────── */
        .form-grid{display:grid;grid-template-columns:1fr 1fr;gap:14px;}
        .form-group{display:flex;flex-direction:column;gap:5px;}
        .form-group.full{grid-column:1/-1;}
        .form-label{font-size:.68rem;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:var(--text-3);}
        .form-control{
            background:var(--bg-3);border:1px solid var(--border);border-radius:var(--radius);
            color:var(--text-1);font-family:var(--mono);font-size:.88rem;padding:10px 13px;
            outline:none;transition:border-color var(--t);width:100%;
        }
        .form-control:focus{border-color:var(--accent);box-shadow:0 0 0 3px var(--accent-dim);}
        .form-control option{background:var(--bg-3);}

        /* ── Filtros ──────────────────────────────────────── */
        .filters{display:flex;gap:9px;flex-wrap:wrap;}
        .filter-select{
            background:var(--bg-3);border:1px solid var(--border);border-radius:var(--radius);
            color:var(--text-2);font-family:var(--font);font-size:.78rem;font-weight:600;
            padding:7px 11px;outline:none;cursor:pointer;
        }

        /* ── Toast ────────────────────────────────────────── */
        .toast-container{position:fixed;bottom:22px;right:22px;z-index:200;display:flex;flex-direction:column;gap:7px;}
        .toast{
            background:var(--bg-3);border:1px solid var(--border);border-radius:var(--radius-md);
            padding:12px 16px;font-size:.82rem;font-weight:600;display:flex;align-items:center;
            gap:9px;animation:slideLeft .3s ease;max-width:280px;
            box-shadow:0 8px 32px rgba(0,0,0,.4);
        }
        @keyframes slideLeft{from{transform:translateX(40px);opacity:0;}to{transform:translateX(0);opacity:1;}}
        .toast.success{border-color:var(--accent);}
        .toast.error{border-color:var(--red);}

        /* ── Skeleton ─────────────────────────────────────── */
        .skeleton{
            background:linear-gradient(90deg,var(--bg-2) 25%,var(--bg-3) 50%,var(--bg-2) 75%);
            background-size:200% 100%;animation:shimmer 1.5s infinite;
            border-radius:var(--radius);height:18px;
        }
        @keyframes shimmer{from{background-position:200% 0;}to{background-position:-200% 0;}}

        /* ── Misc ─────────────────────────────────────────── */
        .profit-positive{color:var(--accent);}
        .profit-negative{color:var(--red);}
        .profit-zero{color:var(--text-3);}
        .text-mono{font-family:var(--mono);}
        .empty-state{padding:40px;text-align:center;color:var(--text-3);font-size:.88rem;}

        /* ── Welcome banner ───────────────────────────────── */
        .welcome-banner{
            background:var(--accent-dim);border:1px solid rgba(0,229,160,.2);
            border-radius:var(--radius-md);padding:14px 18px;margin-bottom:22px;
            font-size:.85rem;color:var(--accent);font-weight:600;display:flex;
            align-items:center;gap:10px;
        }

        /* ── Wallet Modal ─────────────────────────────────────── */
        .wallet-tabs{display:flex;gap:0;margin-bottom:22px;border-radius:var(--radius);overflow:hidden;border:1px solid var(--border);}
        .wallet-tab{flex:1;padding:10px;text-align:center;font-size:.82rem;font-weight:700;cursor:pointer;background:var(--bg-3);color:var(--text-2);border:none;font-family:var(--font);transition:all var(--t);}
        .wallet-tab.active.deposito{background:var(--accent);color:#000;}
        .wallet-tab.active.saque{background:var(--red);color:#fff;}
        .wallet-summary{background:var(--bg-3);border-radius:var(--radius);padding:12px 16px;margin-bottom:18px;display:flex;justify-content:space-between;align-items:center;}
        .wallet-summary-label{font-size:.68rem;color:var(--text-3);font-weight:600;letter-spacing:.08em;text-transform:uppercase;}
        .wallet-summary-value{font-family:var(--mono);font-size:1.1rem;font-weight:500;color:var(--accent);}

        /* ── Responsive ───────────────────────────────────── */
        @media(max-width:900px){
            .layout{grid-template-columns:1fr;}
            .sidebar{position:relative;height:auto;flex-direction:row;flex-wrap:wrap;padding:14px;gap:6px;}
            .logo{margin-bottom:0;}
            .user-card,.nav-label,.sidebar-footer{display:none;}
            .charts-grid{grid-template-columns:1fr;}
            .main{padding:18px 14px;}
            .form-grid{grid-template-columns:1fr;}
        }
        @media(max-width:480px){.kpi-grid{grid-template-columns:1fr 1fr;}}
    </style>
</head>
<body>
<div class="layout">

    <!-- ── SIDEBAR ─────────────────────────────────────────── -->
    <aside class="sidebar">
        <div class="logo">
            <div class="logo-icon">📊</div>
            <div class="logo-text">Bet<span>Tracker</span></div>
        </div>

        <!-- User Card -->
        <div class="user-card">
            <div class="user-avatar">
                <?= strtoupper(mb_substr($user['nome'], 0, 1)) ?>
            </div>
            <div class="user-name"><?= htmlspecialchars($user['nome']) ?></div>
            <div class="user-email"><?= htmlspecialchars($user['email']) ?></div>
        </div>

        <div class="nav-label">Menu</div>
        <button class="nav-item active" onclick="showPage('dashboard')">
            <span class="nav-icon">⚡</span> Dashboard
        </button>
        <button class="nav-item" onclick="showPage('apostas')">
            <span class="nav-icon">📋</span> Apostas
        </button>
        <button class="nav-item" onclick="showPage('analise')">
            <span class="nav-icon">📈</span> Análise
        </button>
        <button class="nav-item" onclick="showPage('carteira')">
            <span class="nav-icon">💰</span> Carteira
        </button>
        <button class="nav-item" onclick="showPage('carteira')">
            <span class="nav-icon">💰</span> Carteira
        </button>

        <div class="sidebar-footer">
            <a href="logout.php" class="btn-logout">
                <span>🚪</span> Sair da conta
            </a>
        </div>
    </aside>

    <!-- ── MAIN ───────────────────────────────────────────── -->
    <main class="main">

        <!-- ── DASHBOARD ──────────────────────────────────── -->
        <div id="page-dashboard" class="page active">
            <div class="topbar">
                <div>
                    <div class="page-title">Dashboard</div>
                    <div class="page-subtitle" id="greeting">Carregando...</div>
                </div>
                <div class="topbar-right">
                    <div class="banca-indicator">
                        <div class="banca-dot"></div>
                        <span id="banca-display">—</span>
                    </div>
                    <button class="btn btn-ghost" onclick="openWalletModal()" title="Saque / Depósito">💰 Carteira</button>
                    <button class="btn btn-primary" onclick="openModal()">＋ Nova Aposta</button>
                </div>
            </div>

            <!-- Banner de boas-vindas -->
            <?php if (isset($_GET['welcome'])): ?>
            <div class="welcome-banner">
                🎉 Bem-vindo ao BetTracker, <?= htmlspecialchars($user['nome']) ?>! Registre sua primeira aposta.
            </div>
            <?php endif; ?>

            <!-- KPIs -->
            <!-- -->
            <div class="kpi-grid" id="kpi-grid">
                <?php for ($i = 0; $i < 6; $i++): ?>
                <div class="kpi-card blue"><div class="skeleton"></div><div class="skeleton" style="width:60%;margin-top:8px;height:12px;"></div></div>
                <?php endfor; ?>
            </div>

            <!-- Gráficos -->
            <div class="charts-grid">
                <div class="chart-card">
                    <div class="chart-title">Evolução da Banca <span class="chart-badge">90 dias</span></div>
                    <canvas id="chart-bankroll" height="220"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-title">Distribuição <span class="chart-badge">Total</span></div>
                    <canvas id="chart-pie" height="220"></canvas>
                </div>
            </div>

            <div class="chart-card" style="margin-bottom:24px;">
                <div class="chart-title">Performance Mensal <span class="chart-badge">12 meses</span></div>
                <canvas id="chart-monthly" height="150"></canvas>
            </div>

            <!-- Últimas apostas -->
            <div class="table-card">
                <div class="table-header">
                    <span class="table-title">Últimas Apostas</span>
                    <button class="btn btn-ghost btn-sm" onclick="showPage('apostas')">Ver todas →</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>Data</th><th>Evento</th><th>Stake</th><th>Odd</th><th>Status</th><th>Lucro</th></tr></thead>
                        <tbody id="recent-bets-body">
                            <tr><td colspan="6" class="empty-state">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- ── APOSTAS ────────────────────────────────────── -->
        <div id="page-apostas" class="page">
            <div class="topbar">
                <div>
                    <div class="page-title">Apostas</div>
                    <div class="page-subtitle" id="bets-count-label">Carregando...</div>
                </div>
                <button class="btn btn-primary" onclick="openModal()">＋ Nova Aposta</button>
            </div>
            <div class="table-card">
                <div class="table-header">
                    <div class="filters">
                        <select class="filter-select" id="filter-status" onchange="loadBets()">
                            <option value="">Todos status</option>
                            <option value="Win">✅ Win</option>
                            <option value="Loss">❌ Loss</option>
                            <option value="Void">⚪ Void</option>
                        </select>
                        <input type="date" class="filter-select" id="filter-from" onchange="loadBets()">
                        <input type="date" class="filter-select" id="filter-to"   onchange="loadBets()">
                    </div>
                    <button class="btn btn-ghost btn-sm" onclick="clearFilters()">Limpar</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead><tr><th>#</th><th>Data</th><th>Evento</th><th>Stake</th><th>Odd</th><th>Status</th><th>Lucro</th><th>Ações</th></tr></thead>
                        <tbody id="bets-body">
                            <tr><td colspan="8" class="empty-state">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div style="padding:14px 22px;display:flex;gap:9px;border-top:1px solid var(--border);">
                    <button class="btn btn-ghost btn-sm" id="btn-prev" onclick="changePage(-1)" disabled>← Anterior</button>
                    <span id="page-info" class="text-mono" style="font-size:.78rem;color:var(--text-3);margin:auto;"></span>
                    <button class="btn btn-ghost btn-sm" id="btn-next" onclick="changePage(1)">Próxima →</button>
                </div>
            </div>
        </div>

        <!-- ── ANÁLISE ────────────────────────────────────── -->
        <div id="page-analise" class="page">
            <div class="topbar">
                <div>
                    <div class="page-title">Análise</div>
                    <div class="page-subtitle">Métricas detalhadas da sua performance</div>
                </div>
            </div>
            <div class="kpi-grid" id="analysis-kpis">
                <?php for ($i = 0; $i < 4; $i++): ?>
                <div class="kpi-card blue"><div class="skeleton"></div></div>
                <?php endfor; ?>
            </div>
            <div class="charts-grid" style="grid-template-columns:1fr 1fr;">
                <div class="chart-card">
                    <div class="chart-title">Lucro por Mês <span class="chart-badge">12 meses</span></div>
                    <canvas id="chart-monthly-analysis" height="250"></canvas>
                </div>
                <div class="chart-card">
                    <div class="chart-title">ROI por Mês <span class="chart-badge">%</span></div>
                    <canvas id="chart-roi" height="250"></canvas>
                </div>
            </div>
        </div>

        <!-- ── CARTEIRA ───────────────────────────────────────── -->
        <div id="page-carteira" class="page">
            <div class="topbar">
                <div>
                    <div class="page-title">Carteira</div>
                    <div class="page-subtitle" id="tx-count-label">Saques e depósitos</div>
                </div>
                <button class="btn btn-primary" onclick="openWalletModal()">＋ Nova Transação</button>
            </div>

            <!-- KPIs rápidos -->
            <div class="kpi-grid" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;" id="wallet-kpis">
                <div class="kpi-card green">
                    <div class="kpi-label">Total Depositado</div>
                    <div class="kpi-value profit" id="wk-depositos">—</div>
                </div>
                <div class="kpi-card red">
                    <div class="kpi-label">Total Sacado</div>
                    <div class="kpi-value loss" id="wk-saques">—</div>
                </div>
                <div class="kpi-card blue">
                    <div class="kpi-label">Saldo Líquido</div>
                    <div class="kpi-value neutral" id="wk-saldo">—</div>
                </div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <div class="filters">
                        <select class="filter-select" id="tx-filter-tipo" onchange="loadTransacoes()">
                            <option value="">Todos</option>
                            <option value="deposito">⬆️ Depósitos</option>
                            <option value="saque">⬇️ Saques</option>
                        </select>
                        <input type="date" class="filter-select" id="tx-filter-from" onchange="loadTransacoes()">
                        <input type="date" class="filter-select" id="tx-filter-to"   onchange="loadTransacoes()">
                    </div>
                    <button class="btn btn-ghost btn-sm" onclick="clearTxFilters()">Limpar</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Valor</th>
                                <th>Descrição</th>
                                <th>Registrado em</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tx-body">
                            <tr><td colspan="7" class="empty-state">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div style="padding:14px 22px;display:flex;gap:9px;border-top:1px solid var(--border);">
                    <button class="btn btn-ghost btn-sm" id="tx-btn-prev" onclick="changeTxPage(-1)" disabled>← Anterior</button>
                    <span id="tx-page-info" class="text-mono" style="font-size:.78rem;color:var(--text-3);margin:auto;"></span>
                    <button class="btn btn-ghost btn-sm" id="tx-btn-next" onclick="changeTxPage(1)">Próxima →</button>
                </div>
            </div>
        </div>

        <!-- ── CARTEIRA ───────────────────────────────────── -->
        <div id="page-carteira" class="page">
            <div class="topbar">
                <div>
                    <div class="page-title">Carteira</div>
                    <div class="page-subtitle" id="wallet-count-label">Carregando...</div>
                </div>
                <button class="btn btn-primary" onclick="openWalletModal()">＋ Nova Transação</button>
            </div>

            <!-- KPIs de saldo -->
            <div class="kpi-grid" id="wallet-kpis" style="grid-template-columns:repeat(3,1fr);margin-bottom:24px;">
                <div class="kpi-card blue"><div class="skeleton"></div><div class="skeleton" style="width:60%;margin-top:8px;height:12px;"></div></div>
                <div class="kpi-card green"><div class="skeleton"></div><div class="skeleton" style="width:60%;margin-top:8px;height:12px;"></div></div>
                <div class="kpi-card red"><div class="skeleton"></div><div class="skeleton" style="width:60%;margin-top:8px;height:12px;"></div></div>
            </div>

            <div class="table-card">
                <div class="table-header">
                    <div class="filters">
                        <select class="filter-select" id="filter-tx-tipo" onchange="loadTransacoes()">
                            <option value="">Todos</option>
                            <option value="deposito">⬆️ Depósitos</option>
                            <option value="saque">⬇️ Saques</option>
                        </select>
                        <input type="date" class="filter-select" id="filter-tx-from" onchange="loadTransacoes()">
                        <input type="date" class="filter-select" id="filter-tx-to"   onchange="loadTransacoes()">
                    </div>
                    <button class="btn btn-ghost btn-sm" onclick="clearTxFilters()">Limpar</button>
                </div>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Data</th>
                                <th>Tipo</th>
                                <th>Valor</th>
                                <th>Descrição</th>
                                <th>Ações</th>
                            </tr>
                        </thead>
                        <tbody id="tx-body">
                            <tr><td colspan="6" class="empty-state">Carregando...</td></tr>
                        </tbody>
                    </table>
                </div>
                <div style="padding:14px 22px;display:flex;gap:9px;border-top:1px solid var(--border);">
                    <button class="btn btn-ghost btn-sm" id="btn-tx-prev" onclick="changeTxPage(-1)" disabled>← Anterior</button>
                    <span id="tx-page-info" class="text-mono" style="font-size:.78rem;color:var(--text-3);margin:auto;"></span>
                    <button class="btn btn-ghost btn-sm" id="btn-tx-next" onclick="changeTxPage(1)">Próxima →</button>
                </div>
            </div>
        </div>

    </main>
</div>

<!-- ── MODAL CARTEIRA ─────────────────────────────────────── -->
<div class="modal-overlay hidden" id="wallet-modal-overlay">
    <div class="modal" style="max-width:420px;">
        <div class="modal-title">💰 Carteira</div>

        <!-- Resumo da banca atual -->
        <div class="wallet-summary">
            <div>
                <div class="wallet-summary-label">Banca Atual</div>
                <div class="wallet-summary-value" id="wallet-banca-display">—</div>
            </div>
            <div style="text-align:right;">
                <div class="wallet-summary-label">Lucro Total</div>
                <div id="wallet-profit-display" style="font-family:var(--mono);font-size:.95rem;">—</div>
            </div>
        </div>

        <!-- Tabs deposito / saque -->
        <div class="wallet-tabs">
            <button class="wallet-tab deposito active" id="tab-deposito" onclick="setWalletTab('deposito')">⬆️ Depósito</button>
            <button class="wallet-tab saque" id="tab-saque" onclick="setWalletTab('saque')">⬇️ Saque</button>
        </div>

        <div class="form-group">
            <label class="form-label">Valor (R$) *</label>
            <input type="number" class="form-control" id="w-valor" step="0.01" min="0.01" placeholder="0,00">
        </div>
        <div class="form-group" style="margin-top:12px;">
            <label class="form-label">Data *</label>
            <input type="date" class="form-control" id="w-data">
        </div>
        <div class="form-group" style="margin-top:12px;">
            <label class="form-label">Descrição (opcional)</label>
            <input type="text" class="form-control" id="w-desc" placeholder="Ex: Bônus, retirada mensal...">
        </div>

        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeWalletModal()">Cancelar</button>
            <button class="btn btn-primary" id="wallet-confirm-btn" onclick="confirmWallet()">Confirmar Depósito</button>
        </div>
    </div>
</div>

<!-- ── MODAL ──────────────────────────────────────────────── -->
<div class="modal-overlay hidden" id="modal-overlay">
    <div class="modal">
        <div class="modal-title" id="modal-title">Nova Aposta</div>
        <input type="hidden" id="bet-id">
        <div class="form-grid">
            <div class="form-group">
                <label class="form-label">Data *</label>
                <input type="date" class="form-control" id="f-date">
            </div>
            <div class="form-group">
                <label class="form-label">Status *</label>
                <select class="form-control" id="f-status" onchange="updateProfitPreview()">
                    <option value="Win">✅ Win</option>
                    <option value="Loss" selected>❌ Loss</option>
                    <option value="Void">⚪ Void</option>
                </select>
            </div>
            <div class="form-group full">
                <label class="form-label">Evento *</label>
                <input type="text" class="form-control" id="f-event" placeholder="Ex: Real Madrid vs Barcelona">
            </div>
            <div class="form-group">
                <label class="form-label">Stake (R$) *</label>
                <input type="number" class="form-control" id="f-stake" step="0.01" min="0.01"
                       placeholder="100.00" oninput="updateProfitPreview()">
            </div>
            <div class="form-group">
                <label class="form-label">Odd *</label>
                <input type="number" class="form-control" id="f-odd" step="0.01" min="1.00"
                       placeholder="2.00" oninput="updateProfitPreview()">
            </div>
            <div class="form-group full">
                <label class="form-label">Notas (opcional)</label>
                <input type="text" class="form-control" id="f-notes" placeholder="Observações...">
            </div>
        </div>
        <div id="profit-preview" style="margin-top:14px;padding:11px 14px;background:var(--bg-3);
            border-radius:var(--radius);font-family:var(--mono);font-size:.83rem;color:var(--text-2);">
            Lucro estimado: <span id="profit-value">—</span>
        </div>
        <div class="modal-footer">
            <button class="btn btn-ghost" onclick="closeModal()">Cancelar</button>
            <button class="btn btn-primary" onclick="saveBet()">Salvar Aposta</button>
        </div>
    </div>
</div>

<div class="toast-container" id="toast-container"></div>

<!-- ── JAVASCRIPT ──────────────────────────────────────────── -->
<script>
const App = {
    currentPage:'dashboard', betsPage:0, betsPerPage:15, betsTotal:0,
    txPage:0, txPerPage:15, txTotal:0,
    stats:null, charts:{}, bancaInicial:1000, profitBeforeWindow:0, totalTransacoes:0,
};

// ── Formatação ───────────────────────────────────────────────
const fmtCurrency = v => {
    const n = parseFloat(v)||0;
    return (n>=0?'+':'')+n.toLocaleString('pt-BR',{style:'currency',currency:'BRL',minimumFractionDigits:2});
};
const fmtDate = d => { if(!d) return '—'; const [y,m,day]=d.split('-'); return `${day}/${m}/${y}`; };
const statusBadge = s => {
    const m={Win:['badge-win','✅ Win'],Loss:['badge-loss','❌ Loss'],Void:['badge-void','⚪ Void']};
    const [c,l]=m[s]||['',''];
    return `<span class="badge ${c}">${l}</span>`;
};
const profitClass = v => { const n=parseFloat(v); return n>0?'profit-positive':n<0?'profit-negative':'profit-zero'; };
const escHtml = s => String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
const todayISO = () => new Date().toISOString().split('T')[0];

// ── Navegação ────────────────────────────────────────────────
function showPage(name) {
    document.querySelectorAll('.page').forEach(p=>p.classList.remove('active'));
    document.querySelectorAll('.nav-item').forEach(n=>n.classList.remove('active'));
    document.getElementById(`page-${name}`).classList.add('active');
    document.querySelectorAll('.nav-item').forEach(btn=>{
        if(btn.textContent.trim().toLowerCase().includes(name)) btn.classList.add('active');
    });
    App.currentPage=name;
    if(name==='apostas'){App.betsPage=0;loadBets();}
    if(name==='analise'&&App.stats) renderAnalysisCharts(App.stats);
    if(name==='carteira'){App.txPage=0;loadTransacoes();}
    if(name==='carteira'){App.txPage=0;loadTransacoes();}
}

// ── Stats ────────────────────────────────────────────────────
async function loadStats() {
    try {
        const res  = await fetch('api/stats.php');
        if(res.status===401){window.location='/bet-tracker/login.php';return;}
        const data = await res.json();
        App.stats = data;
        App.bancaInicial = parseFloat(data.banca_inicial)||1000;
        App.profitBeforeWindow = parseFloat(data.profit_before_window)||0;
        App.totalTransacoes = parseFloat(data.total_transacoes)||0;

        // Saudação com nome do usuário
        const hora = new Date().getHours();
        const saudacao = hora < 12 ? 'Bom dia' : hora < 18 ? 'Boa tarde' : 'Boa noite';
        document.getElementById('greeting').textContent =
    `${saudacao}, ${data.user.nome.split(' ')[0]}! Aqui está seu resumo.`;

        // Banca atual = inicial + lucro total + transações (saques/depósitos)
        const bancaAtual = App.bancaInicial + parseFloat(data.global.total_profit||0) + App.totalTransacoes;
        document.getElementById('banca-display').textContent =
            `Banca: ${bancaAtual.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}`;

        renderKPIs(data);
        renderRecentBets(data.recent);
        renderBankrollChart(data.bankroll);
        renderPieChart(data.global);
        renderMonthlyChart(data.monthly,'chart-monthly');
    } catch(e) {
        showToast('Erro ao carregar dados.','error');
    }
}

// Correção de sintaxe na template literal
// (quebra linha do ternário acima — veja versão corrigida no código)

function renderKPIs(data) {
    const g=data.global, m=data.month, y=data.year;
    const profit=parseFloat(g.total_profit), roi=parseFloat(g.roi_pct);
    const mp=parseFloat(m.month_profit), yp=parseFloat(y.year_profit);
    const pc=v=>parseFloat(v)>=0?'profit':'loss';

    document.getElementById('kpi-grid').innerHTML=`
        <div class="kpi-card blue">
            <div class="kpi-label">Total de Apostas</div>
            <div class="kpi-value neutral">${g.total_bets}</div>
            <div class="kpi-sub">${g.wins}W · ${g.losses}L · ${g.voids}V</div>
        </div>
        <div class="kpi-card ${profit>=0?'green':'red'}">
            <div class="kpi-label">Lucro Total</div>
            <div class="kpi-value ${pc(profit)}">${fmtCurrency(profit)}</div>
            <div class="kpi-sub">Staked: ${parseFloat(g.total_staked).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</div>
        </div>
        <div class="kpi-card ${roi>=0?'green':'red'}">
            <div class="kpi-label">ROI</div>
            <div class="kpi-value ${pc(roi)}">${roi>=0?'+':''}${roi}%</div>
            <div class="kpi-sub">Retorno sobre investimento</div>
        </div>
        <div class="kpi-card yellow">
            <div class="kpi-label">Taxa de Acerto</div>
            <div class="kpi-value neutral">${g.win_rate}%</div>
            <div class="kpi-sub">Odd média: ${parseFloat(g.avg_odd).toFixed(2)}</div>
        </div>
        <div class="kpi-card ${mp>=0?'green':'red'}">
            <div class="kpi-label">Este Mês</div>
            <div class="kpi-value ${pc(mp)}">${fmtCurrency(mp)}</div>
            <div class="kpi-sub">${m.month_bets} apostas</div>
        </div>
        <div class="kpi-card ${yp>=0?'green':'red'}">
            <div class="kpi-label">Este Ano</div>
            <div class="kpi-value ${pc(yp)}">${fmtCurrency(yp)}</div>
            <div class="kpi-sub">${y.year_bets} apostas</div>
        </div>
    `;
}

function renderRecentBets(bets) {
    const tbody=document.getElementById('recent-bets-body');
    if(!bets||!bets.length){tbody.innerHTML='<tr><td colspan="6" class="empty-state">Nenhuma aposta ainda.</td></tr>';return;}
    tbody.innerHTML=bets.map(b=>`
        <tr>
            <td>${fmtDate(b.bet_date)}</td>
            <td class="event-name">${escHtml(b.event_name)}</td>
            <td>${parseFloat(b.stake).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</td>
            <td>${parseFloat(b.odd).toFixed(2)}</td>
            <td>${statusBadge(b.status)}</td>
            <td class="${profitClass(b.profit)}">${fmtCurrency(b.profit)}</td>
        </tr>`).join('');
}

// ── Gráficos ─────────────────────────────────────────────────
function renderBankrollChart(data) {
    // IMPORTANTE: capturar canvasCtx ANTES de instanciar o Chart.
    // O closure do segment.borderColor usa este mesmo ctx para criar
    // gradientes horizontais por segmento — ctx2.chart.ctx pode falhar
    // em alguns builds do Chart.js 4, por isso usamos a variável externa.
    const canvasCtx = document.getElementById('chart-bankroll').getContext('2d');
    if (App.charts.bankroll) App.charts.bankroll.destroy();
    if (!data || !data.length) return;

    const labels       = data.map(d => fmtDate(d.bet_date));
    const bancaBase    = App.bancaInicial + App.profitBeforeWindow;
    const bancaValues  = data.map(d => bancaBase + parseFloat(d.cumulative_profit));
    const dailyProfits = data.map(d => parseFloat(d.daily_profit));

    // Fill: gradiente vertical simples baseado no valor final
    const lastBanca = bancaValues[bancaValues.length - 1];
    const isPos     = lastBanca >= App.bancaInicial;
    const fillGrad  = canvasCtx.createLinearGradient(0, 0, 0, 300);
    fillGrad.addColorStop(0, isPos ? 'rgba(0,229,160,.25)' : 'rgba(255,75,110,.25)');
    fillGrad.addColorStop(1, 'rgba(0,0,0,0)');

    App.charts.bankroll = new Chart(canvasCtx, {
        type: 'line',
        data: {
            labels,
            datasets: [{
                label: 'Banca',
                data: bancaValues,
                borderWidth: 2.5,
                backgroundColor: fillGrad,
                fill: true,
                tension: .4,
                pointRadius: data.length > 30 ? 0 : 4,
                pointHoverRadius: 6,
                borderColor: '#00e5a0', // fallback; segment sobrescreve segmento a segmento
                // Cor do ponto: verde se lucro positivo no dia, vermelho se negativo
                pointBackgroundColor: seg =>
                    dailyProfits[seg.dataIndex] >= 0 ? '#00e5a0' : '#ff4b6e',
                pointBorderColor: seg =>
                    dailyProfits[seg.dataIndex] >= 0 ? '#00e5a0' : '#ff4b6e',
                segment: {
                    borderColor: seg => {
                        const pos0 = dailyProfits[seg.p0DataIndex] >= 0;
                        const pos1 = dailyProfits[seg.p1DataIndex] >= 0;

                        // Ambos no lucro → verde puro
                        if (pos0 && pos1)   return '#00e5a0';
                        // Ambos no prejuízo → vermelho puro
                        if (!pos0 && !pos1) return '#ff4b6e';

                        // Segmento de transição → gradiente horizontal verde ↔ vermelho
                        const grad = canvasCtx.createLinearGradient(
                            seg.p0.x, 0, seg.p1.x, 0
                        );
                        if (pos0 && !pos1) {
                            grad.addColorStop(0, '#00e5a0'); // lucro → prejuízo
                            grad.addColorStop(1, '#ff4b6e');
                        } else {
                            grad.addColorStop(0, '#ff4b6e'); // prejuízo → lucro
                            grad.addColorStop(1, '#00e5a0');
                        }
                        return grad;
                    }
                },
            }]
        },
        options: {
            responsive: true,
            interaction: { mode: 'index', intersect: false },
            plugins: {
                legend: { display: false },
                tooltip: {
                    ...tooltipStyle(),
                    callbacks: {
                        title: seg => `📅 ${seg[0].label}`,
                        label: seg => {
                            const banca = seg.parsed.y;
                            const dp    = dailyProfits[seg.dataIndex];
                            const sinal = dp >= 0 ? '+' : '';
                            return [
                                ` Banca: ${banca.toLocaleString('pt-BR', { style:'currency', currency:'BRL' })}`,
                                ` Lucro do dia: ${sinal}${dp.toLocaleString('pt-BR', { style:'currency', currency:'BRL' })}`,
                            ];
                        }
                    }
                }
            },
            scales: {
                x: {
                    ticks: { color:'#555f7a', font:{ family:"'DM Mono',monospace", size:10 } },
                    grid:  { color:'rgba(255,255,255,.04)' }
                },
                y: {
                    ticks: {
                        color: '#555f7a',
                        font:  { family:"'DM Mono',monospace", size:10 },
                        callback: v => v.toLocaleString('pt-BR', { style:'currency', currency:'BRL' })
                    },
                    grid: { color:'rgba(255,255,255,.04)' }
                }
            }
        }
    });
}

function renderPieChart(g) {
    const ctx=document.getElementById('chart-pie').getContext('2d');
    if(App.charts.pie) App.charts.pie.destroy();
    App.charts.pie=new Chart(ctx,{
        type:'doughnut',
        data:{labels:['Win','Loss','Void'],datasets:[{
            data:[g.wins,g.losses,g.voids],
            backgroundColor:['#00e5a0','#ff4b6e','#f5c842'],
            borderColor:'#181c28',borderWidth:3,hoverOffset:6}]},
        options:{responsive:true,plugins:{
            legend:{labels:{color:'#8b95b0',font:{family:"'DM Mono',monospace",size:11}}},
            tooltip:{...tooltipStyle()}},cutout:'65%'}
    });
}

function renderMonthlyChart(data,id) {
    const ctx=document.getElementById(id).getContext('2d');
    if(App.charts[id]) App.charts[id].destroy();
    if(!data||!data.length) return;
    const profits=data.map(d=>parseFloat(d.profit));
    App.charts[id]=new Chart(ctx,{
        type:'bar',
        data:{labels:data.map(d=>d.month_label),datasets:[{
            label:'Lucro/Prejuízo',data:profits,
            backgroundColor:profits.map(v=>v>=0?'#00e5a0':'#ff4b6e'),
            borderRadius:5}]},
        options:chartOpts('R$')
    });
}

function renderAnalysisCharts(data) {
    renderMonthlyChart(data.monthly,'chart-monthly-analysis');
    const ctx=document.getElementById('chart-roi').getContext('2d');
    if(App.charts.roi) App.charts.roi.destroy();
    const roi=data.monthly.map(m=>{
        const s=parseFloat(m.staked)||0,p=parseFloat(m.profit)||0;
        return s?+(p/s*100).toFixed(2):0;
    });
    App.charts.roi=new Chart(ctx,{
        type:'bar',
        data:{labels:data.monthly.map(m=>m.month_label),datasets:[{
            label:'ROI (%)',data:roi,
            backgroundColor:roi.map(v=>v>=0?'rgba(0,229,160,.7)':'rgba(255,75,110,.7)'),
            borderRadius:5}]},
        options:chartOpts('%')
    });
    const g=data.global, m=data.month;
    const avg=parseInt(g.total_bets)>0?parseFloat(g.total_staked)/parseInt(g.total_bets):0;
    document.getElementById('analysis-kpis').innerHTML=`
        <div class="kpi-card green">
            <div class="kpi-label">Lucro Este Mês</div>
            <div class="kpi-value ${parseFloat(m.month_profit)>=0?'profit':'loss'}">${fmtCurrency(m.month_profit)}</div>
            <div class="kpi-sub">Apostado: ${parseFloat(m.month_staked).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</div>
        </div>
        <div class="kpi-card blue">
            <div class="kpi-label">Stake Médio</div>
            <div class="kpi-value neutral">${avg.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</div>
            <div class="kpi-sub">Por aposta</div>
        </div>
        <div class="kpi-card yellow">
            <div class="kpi-label">Odd Média</div>
            <div class="kpi-value neutral">${parseFloat(g.avg_odd).toFixed(3)}</div>
            <div class="kpi-sub">Todas apostas</div>
        </div>
        <div class="kpi-card ${parseFloat(g.roi_pct)>=0?'green':'red'}">
            <div class="kpi-label">ROI Global</div>
            <div class="kpi-value ${parseFloat(g.roi_pct)>=0?'profit':'loss'}">${g.roi_pct}%</div>
            <div class="kpi-sub">Win rate: ${g.win_rate}%</div>
        </div>
    `;
}

function chartOpts(unit='') {
    return {
        responsive:true,interaction:{mode:'index',intersect:false},
        plugins:{legend:{display:false},tooltip:{...tooltipStyle(),callbacks:{
            label:ctx=>{const v=ctx.parsed.y;return unit==='R$'?` ${fmtCurrency(v)}`:(` ${v>=0?'+':''}${v}${unit}`);}}}},
        scales:{
            x:{ticks:{color:'#555f7a',font:{family:"'DM Mono',monospace",size:10}},grid:{color:'rgba(255,255,255,.04)'}},
            y:{ticks:{color:'#555f7a',font:{family:"'DM Mono',monospace",size:10}},grid:{color:'rgba(255,255,255,.04)'}}
        }
    };
}

function tooltipStyle() {
    return {
        backgroundColor:'#1f2535',borderColor:'rgba(255,255,255,.1)',borderWidth:1,
        titleColor:'#f0f2f8',bodyColor:'#8b95b0',padding:11,cornerRadius:8,
        titleFont:{family:"'Syne',sans-serif",weight:'700',size:12},
        bodyFont:{family:"'DM Mono',monospace",size:11}
    };
}

// ── Listagem de apostas ──────────────────────────────────────
async function loadBets() {
    const status=document.getElementById('filter-status').value;
    const from  =document.getElementById('filter-from').value;
    const to    =document.getElementById('filter-to').value;
    const params=new URLSearchParams({limit:App.betsPerPage,offset:App.betsPage*App.betsPerPage});
    if(status) params.set('status',status);
    if(from)   params.set('date_from',from);
    if(to)     params.set('date_to',to);
    const tbody=document.getElementById('bets-body');
    tbody.innerHTML='<tr><td colspan="8" class="empty-state">Carregando...</td></tr>';
    try {
        const res=await fetch(`api/bets.php?${params}`);
        if(res.status===401){window.location='/bet-tracker/login.php';return;}
        const data=await res.json();
        App.betsTotal=data.total;
        document.getElementById('bets-count-label').textContent=`${data.total} apostas registradas`;
        if(!data.bets.length){
            tbody.innerHTML='<tr><td colspan="8" class="empty-state">Nenhuma aposta encontrada.</td></tr>';
        } else {
            tbody.innerHTML=data.bets.map(b=>`
                <tr>
                    <td style="color:var(--text-3)">#${b.id}</td>
                    <td>${fmtDate(b.bet_date)}</td>
                    <td class="event-name">${escHtml(b.event_name)}</td>
                    <td>${parseFloat(b.stake).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</td>
                    <td>${parseFloat(b.odd).toFixed(2)}</td>
                    <td>${statusBadge(b.status)}</td>
                    <td class="${profitClass(b.profit)}">${fmtCurrency(b.profit)}</td>
                    <td><div style="display:flex;gap:5px;">
                        <button class="btn btn-ghost btn-sm btn-icon" onclick="editBet(${b.id})">✏️</button>
                        <button class="btn btn-danger btn-sm btn-icon" onclick="deleteBet(${b.id},'${escHtml(b.event_name)}')">🗑</button>
                    </div></td>
                </tr>`).join('');
        }
        const tp=Math.ceil(App.betsTotal/App.betsPerPage);
        document.getElementById('page-info').textContent=`Página ${App.betsPage+1} de ${tp||1}`;
        document.getElementById('btn-prev').disabled=App.betsPage===0;
        document.getElementById('btn-next').disabled=App.betsPage>=tp-1;
    } catch(e) {
        tbody.innerHTML='<tr><td colspan="8" class="empty-state">Erro ao carregar.</td></tr>';
    }
}

function changePage(dir){App.betsPage+=dir;loadBets();}
function clearFilters(){
    document.getElementById('filter-status').value='';
    document.getElementById('filter-from').value='';
    document.getElementById('filter-to').value='';
    App.betsPage=0; loadBets();
}

// ── Modal CRUD ───────────────────────────────────────────────
function openModal(bet=null) {
    document.getElementById('modal-overlay').classList.remove('hidden');
    document.getElementById('modal-title').textContent=bet?'Editar Aposta':'Nova Aposta';
    document.getElementById('bet-id').value=bet?.id||'';
    document.getElementById('f-date').value=bet?.bet_date||todayISO();
    document.getElementById('f-event').value=bet?.event_name||'';
    document.getElementById('f-stake').value=bet?.stake||'';
    document.getElementById('f-odd').value=bet?.odd||'';
    document.getElementById('f-status').value=bet?.status||'Loss';
    document.getElementById('f-notes').value=bet?.notes||'';
    updateProfitPreview();
}
function closeModal(){document.getElementById('modal-overlay').classList.add('hidden');}
document.getElementById('modal-overlay').addEventListener('click',function(e){if(e.target===this)closeModal();});

function updateProfitPreview() {
    const stake=parseFloat(document.getElementById('f-stake').value)||0;
    const odd  =parseFloat(document.getElementById('f-odd').value)||0;
    const status=document.getElementById('f-status').value;
    let profit=0;
    if(status==='Win') profit=stake*(odd-1);
    if(status==='Loss') profit=-stake;
    const el=document.getElementById('profit-value');
    el.textContent=stake?fmtCurrency(profit):'—';
    el.className=profit>0?'profit-positive':profit<0?'profit-negative':'';
}

async function editBet(id) {
    try {
        const res=await fetch(`api/bets.php?id=${id}`);
        const bet=await res.json();
        openModal(bet);
    } catch{showToast('Erro ao carregar.','error');}
}

async function saveBet() {
    const id=document.getElementById('bet-id').value;
    const body={
        bet_date:document.getElementById('f-date').value,
        event_name:document.getElementById('f-event').value,
        stake:document.getElementById('f-stake').value,
        odd:document.getElementById('f-odd').value,
        status:document.getElementById('f-status').value,
        notes:document.getElementById('f-notes').value,
    };
    if(!body.bet_date||!body.event_name||!body.stake||!body.odd){
        showToast('Preencha todos os campos obrigatórios.','error'); return;
    }
    try {
        const res=await fetch(id?`api/bets.php?id=${id}`:'api/bets.php',{
            method:id?'PUT':'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify(body)
        });
        const data=await res.json();
        if(data.error){showToast(data.error,'error');return;}
        closeModal();
        showToast(id?'Aposta atualizada!':'Aposta registrada!','success');
        await loadStats();
        if(App.currentPage==='apostas') loadBets();
    } catch{showToast('Erro ao salvar.','error');}
}

async function deleteBet(id,event) {
    if(!confirm(`Excluir a aposta "${event}"?`)) return;
    try {
        const res=await fetch(`api/bets.php?id=${id}`,{method:'DELETE'});
        const data=await res.json();
        if(data.error){showToast(data.error,'error');return;}
        showToast('Aposta excluída.','success');
        await loadStats();
        if(App.currentPage==='apostas') loadBets();
    } catch{showToast('Erro ao excluir.','error');}
}

// ── Toasts ───────────────────────────────────────────────────
function showToast(msg,type='success') {
    const c=document.getElementById('toast-container');
    const t=document.createElement('div');
    t.className=`toast ${type}`;
    t.innerHTML=`<span>${type==='success'?'✅':'❌'}</span>${msg}`;
    c.appendChild(t);
    setTimeout(()=>t.remove(),3500);
}

// ── Carteira (Saque / Depósito) ──────────────────────────────
let _walletTipo = 'deposito';

function openWalletModal() {
    if(!App.stats) return;
    const bancaAtual = App.bancaInicial + parseFloat(App.stats.global.total_profit||0);
    const profit = parseFloat(App.stats.global.total_profit||0);
    document.getElementById('wallet-banca-display').textContent =
        bancaAtual.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
    const pEl = document.getElementById('wallet-profit-display');
    pEl.textContent = fmtCurrency(profit);
    pEl.className = profit>=0 ? 'profit-positive' : 'profit-negative';
    document.getElementById('w-valor').value = '';
    document.getElementById('w-data').value  = todayISO();
    document.getElementById('w-desc').value  = '';
    setWalletTab('deposito');
    document.getElementById('wallet-modal-overlay').classList.remove('hidden');
}

function closeWalletModal() {
    document.getElementById('wallet-modal-overlay').classList.add('hidden');
}

function setWalletTab(tipo) {
    _walletTipo = tipo;
    document.getElementById('tab-deposito').classList.toggle('active', tipo==='deposito');
    document.getElementById('tab-saque').classList.toggle('active', tipo==='saque');
    document.getElementById('wallet-confirm-btn').textContent =
        tipo==='deposito' ? 'Confirmar Depósito' : 'Confirmar Saque';
    document.getElementById('wallet-confirm-btn').style.background =
        tipo==='deposito' ? 'var(--accent)' : 'var(--red)';
    document.getElementById('wallet-confirm-btn').style.color =
        tipo==='deposito' ? '#000' : '#fff';
}

async function confirmWallet() {
    const valor     = parseFloat(document.getElementById('w-valor').value);
    const dataOp    = document.getElementById('w-data').value;
    const desc      = document.getElementById('w-desc').value;
    if(!valor || valor <= 0) { showToast('Informe um valor válido.','error'); return; }
    if(!dataOp) { showToast('Informe a data da operação.','error'); return; }
    try {
        const res = await fetch('api/wallet.php', {
            method:'POST',
            headers:{'Content-Type':'application/json'},
            body:JSON.stringify({tipo:_walletTipo, valor, data:dataOp, descricao:desc})
        });
        // Lê texto bruto para diagnosticar possível erro PHP antes do JSON
        const text = await res.text();
        let resp;
        try { resp = JSON.parse(text); }
        catch(e) { showToast('Erro do servidor: ' + text.substring(0,120), 'error'); return; }
        if(resp.error){ showToast(resp.error,'error'); return; }
        closeWalletModal();
        const label = _walletTipo==='deposito' ? 'Depósito' : 'Saque';
        showToast(`${label} de ${valor.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})} realizado!`, 'success');
        await loadStats();
        if(App.currentPage==='carteira') loadTransacoes();
    } catch(e) {
        showToast('Erro de rede: ' + e.message, 'error');
    }
}

document.getElementById('wallet-modal-overlay').addEventListener('click',function(e){
    if(e.target===this) closeWalletModal();
});

// ── Tabela de Transações ─────────────────────────────────────
async function loadTransacoes() {
    const tipo = document.getElementById('tx-filter-tipo').value;
    const from = document.getElementById('tx-filter-from').value;
    const to   = document.getElementById('tx-filter-to').value;
    const params = new URLSearchParams({limit:App.txPerPage, offset:App.txPage*App.txPerPage});
    if(tipo) params.set('tipo', tipo);
    if(from) params.set('date_from', from);
    if(to)   params.set('date_to', to);
    const tbody = document.getElementById('tx-body');
    tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Carregando...</td></tr>';
    try {
        const res  = await fetch(`api/transacoes.php?${params}`);
        if(res.status===401){window.location='/bet-tracker/login.php';return;}
        const data = await res.json();
        App.txTotal = data.total;

        // KPIs
        document.getElementById('tx-count-label').textContent = `${data.total} transações registradas`;
        document.getElementById('wk-depositos').textContent =
            parseFloat(data.totais.depositos).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
        document.getElementById('wk-saques').textContent =
            parseFloat(data.totais.saques).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
        const saldo = parseFloat(data.totais.depositos) - parseFloat(data.totais.saques);
        const saldoEl = document.getElementById('wk-saldo');
        saldoEl.textContent = saldo.toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
        saldoEl.className = `kpi-value ${saldo>=0?'profit':'loss'}`;

        if(!data.rows.length) {
            tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Nenhuma transação encontrada.</td></tr>';
        } else {
            tbody.innerHTML = data.rows.map(t => {
                const isDeposito = t.tipo === 'deposito';
                const badge = isDeposito
                    ? '<span class="badge badge-win">⬆️ Depósito</span>'
                    : '<span class="badge badge-loss">⬇️ Saque</span>';
                const valorClass = isDeposito ? 'profit-positive' : 'profit-negative';
                const sinal = isDeposito ? '+' : '-';
                const createdAt = t.created_at
                    ? t.created_at.substring(0,10).split('-').reverse().join('/') + ' ' + t.created_at.substring(11,16)
                    : '—';
                return `<tr>
                    <td style="color:var(--text-3)">#${t.id}</td>
                    <td>${fmtDate(t.data)}</td>
                    <td>${badge}</td>
                    <td class="${valorClass}">${sinal}${parseFloat(t.valor).toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</td>
                    <td style="color:var(--text-2)">${escHtml(t.descricao||'—')}</td>
                    <td style="color:var(--text-3);font-size:.75rem;">${createdAt}</td>
                    <td>
                        <button class="btn btn-danger btn-sm btn-icon" onclick="deleteTx(${t.id})">🗑</button>
                    </td>
                </tr>`;
            }).join('');
        }
        const tp = Math.ceil(App.txTotal/App.txPerPage);
        document.getElementById('tx-page-info').textContent = `Página ${App.txPage+1} de ${tp||1}`;
        document.getElementById('tx-btn-prev').disabled = App.txPage===0;
        document.getElementById('tx-btn-next').disabled = App.txPage>=tp-1;
    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="7" class="empty-state">Erro ao carregar.</td></tr>';
    }
}

function changeTxPage(dir){App.txPage+=dir;loadTransacoes();}
function clearTxFilters(){
    document.getElementById('tx-filter-tipo').value='';
    document.getElementById('tx-filter-from').value='';
    document.getElementById('tx-filter-to').value='';
    App.txPage=0; loadTransacoes();
}

async function deleteTx(id) {
    if(!confirm('Excluir esta transação?')) return;
    try {
        const res  = await fetch(`api/transacoes.php?id=${id}`,{method:'DELETE'});
        const data = await res.json();
        if(data.error){showToast(data.error,'error');return;}
        showToast('Transação excluída.','success');
        await loadStats();
        loadTransacoes();
    } catch{showToast('Erro ao excluir.','error');}
}

// ── Carteira — Listagem de Transações ───────────────────────
async function loadTransacoes() {
    const tipo = document.getElementById('filter-tx-tipo').value;
    const from = document.getElementById('filter-tx-from').value;
    const to   = document.getElementById('filter-tx-to').value;
    const params = new URLSearchParams({
        limit: App.txPerPage,
        offset: App.txPage * App.txPerPage
    });
    if(tipo) params.set('tipo', tipo);
    if(from) params.set('date_from', from);
    if(to)   params.set('date_to', to);

    const tbody = document.getElementById('tx-body');
    tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Carregando...</td></tr>';

    try {
        const res  = await fetch(`api/wallet.php?${params}`);
        if(res.status===401){window.location='/bet-tracker/login.php';return;}
        const data = await res.json();

        App.txTotal = data.total;
        document.getElementById('wallet-count-label').textContent =
            `${data.total} transação(ões) registrada(s)`;

        // KPIs
        const totalDep  = parseFloat(data.total_depositos  || 0);
        const totalSaq  = parseFloat(data.total_saques     || 0);
        const saldo     = totalDep - totalSaq;
        document.getElementById('wallet-kpis').innerHTML = `
            <div class="kpi-card blue">
                <div class="kpi-label">Saldo Líquido</div>
                <div class="kpi-value ${saldo>=0?'profit':'loss'}">${fmtCurrency(saldo)}</div>
                <div class="kpi-sub">Depósitos − Saques</div>
            </div>
            <div class="kpi-card green">
                <div class="kpi-label">Total Depositado</div>
                <div class="kpi-value profit">+${totalDep.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</div>
                <div class="kpi-sub">${data.count_depositos} depósito(s)</div>
            </div>
            <div class="kpi-card red">
                <div class="kpi-label">Total Sacado</div>
                <div class="kpi-value loss">-${totalSaq.toLocaleString('pt-BR',{style:'currency',currency:'BRL'})}</div>
                <div class="kpi-sub">${data.count_saques} saque(s)</div>
            </div>
        `;

        if(!data.transacoes.length) {
            tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Nenhuma transação encontrada.</td></tr>';
        } else {
            tbody.innerHTML = data.transacoes.map(t => {
                const isDeposito = t.tipo === 'deposito';
                const badge = isDeposito
                    ? '<span class="badge badge-win">⬆️ Depósito</span>'
                    : '<span class="badge badge-loss">⬇️ Saque</span>';
                const valorFmt = parseFloat(t.valor).toLocaleString('pt-BR',{style:'currency',currency:'BRL'});
                return `
                <tr>
                    <td style="color:var(--text-3)">#${t.id}</td>
                    <td>${fmtDate(t.data)}</td>
                    <td>${badge}</td>
                    <td class="${isDeposito?'profit-positive':'profit-negative'}">
                        ${isDeposito?'+':'-'}${valorFmt}
                    </td>
                    <td style="color:var(--text-2)">${escHtml(t.descricao || '—')}</td>
                    <td>
                        <button class="btn btn-danger btn-sm btn-icon"
                            onclick="deleteTx(${t.id})">🗑</button>
                    </td>
                </tr>`;
            }).join('');
        }

        const tp = Math.ceil(App.txTotal / App.txPerPage);
        document.getElementById('tx-page-info').textContent =
            `Página ${App.txPage+1} de ${tp||1}`;
        document.getElementById('btn-tx-prev').disabled = App.txPage === 0;
        document.getElementById('btn-tx-next').disabled = App.txPage >= tp - 1;

    } catch(e) {
        tbody.innerHTML = '<tr><td colspan="6" class="empty-state">Erro ao carregar.</td></tr>';
    }
}

function changeTxPage(dir) { App.txPage += dir; loadTransacoes(); }

function clearTxFilters() {
    document.getElementById('filter-tx-tipo').value = '';
    document.getElementById('filter-tx-from').value = '';
    document.getElementById('filter-tx-to').value   = '';
    App.txPage = 0;
    loadTransacoes();
}

async function deleteTx(id) {
    if(!confirm('Excluir esta transação?')) return;
    try {
        const res  = await fetch(`api/wallet.php?id=${id}`, { method:'DELETE' });
        const data = await res.json();
        if(data.error){ showToast(data.error,'error'); return; }
        showToast('Transação excluída.','success');
        await loadStats();
        loadTransacoes();
    } catch(e) {
        showToast('Erro ao excluir.','error');
    }
}

// ── Init ─────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded',()=>loadStats());
</script>
</body>
</html>