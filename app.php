<?php
// ============================================================
// app.php — Baixar o app: instala o BetTracker na tela inicial (PWA) no Android, iPhone e computador
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';

$host    = parse_url(config('APP_URL'), PHP_URL_HOST) ?: 'betracker.gt.tc';
$title   = 'Baixar o app';
$scripts = ['assets/install.js'];
require __DIR__ . '/partials/doc_head.php';
?>
        <div class="install-hero">
            <img src="assets/icon-192.png" alt="" class="install-icon" width="96" height="96">
            <h1 class="doc-title">BetTracker<br><em>no seu celular.</em></h1>
            <p class="doc-meta">Grátis, sem loja de aplicativos. Abre em tela cheia, com ícone na tela inicial, e se atualiza sozinho.</p>

            <!-- install.js mostra o bloco certo para o aparelho -->
            <div data-install="prompt" hidden>
                <button class="btn btn-primary btn-lg" id="install-btn" type="button"><svg class="icon"><use href="assets/icons.svg#download"/></svg>Instalar o app</button>
            </div>
            <div class="alert alert-success" data-install="done" hidden role="status">O app já está instalado neste aparelho. Procure o ícone do BetTracker na tela inicial.</div>
        </div>

        <div class="install-steps">
            <section class="card" data-install-os="android">
                <h2>Android</h2>
                <ol>
                    <li>Abra <strong><?= htmlspecialchars($host) ?>/app.php</strong> no <strong>Chrome</strong>.</li>
                    <li>Toque em <strong>Instalar o app</strong> acima. Se o botão não aparecer, toque no menu <strong>⋮</strong> e escolha <strong>Instalar app</strong> ou <strong>Adicionar à tela inicial</strong>.</li>
                    <li>Confirme. O ícone aparece na tela inicial e na gaveta de apps.</li>
                    <li>Se aparecer <strong>"Não foi possível instalar"</strong>, feche o Chrome, abra esta página de novo e repita. Se continuar, use o menu <strong>⋮</strong> → <strong>Adicionar à tela inicial</strong> → <strong>Criar atalho</strong>.</li>
                </ol>
            </section>
            <section class="card" data-install-os="ios">
                <h2>iPhone e iPad</h2>
                <ol>
                    <li>Abra <strong><?= htmlspecialchars($host) ?>/app.php</strong> no <strong>Safari</strong>.</li>
                    <li>Toque em <strong>Compartilhar</strong> (o quadrado com a seta para cima).</li>
                    <li>Role e toque em <strong>Adicionar à Tela de Início</strong>, depois em <strong>Adicionar</strong>.</li>
                </ol>
            </section>
            <section class="card" data-install-os="desktop">
                <h2>Computador</h2>
                <ol>
                    <li>No <strong>Chrome</strong> ou no <strong>Edge</strong>, clique em <strong>Instalar o app</strong> acima, ou no ícone de instalar na barra de endereço.</li>
                    <li>O BetTracker abre na própria janela, como um programa.</li>
                </ol>
            </section>
        </div>
<?php require __DIR__ . '/partials/doc_foot.php'; ?>
