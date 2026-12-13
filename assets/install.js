// app.php: botão "Instalar o app" (Chrome/Edge) e destaque das instruções do aparelho atual
const show = (sel, on = true) => document.querySelectorAll(sel).forEach(el => { el.hidden = !on; });
const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
const ua = navigator.userAgent;
const os = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1) ? 'ios'
         : /Android/.test(ua) ? 'android' : 'desktop';

// O aparelho atual vem primeiro e destacado; os outros continuam visíveis para quem quer instalar em outro lugar
const mine = document.querySelector(`[data-install-os="${os}"]`);
mine?.classList.add('current');
mine?.parentElement.prepend(mine);

if (standalone) show('[data-install="done"]');

let deferred = null;
addEventListener('beforeinstallprompt', e => {
    e.preventDefault(); // guarda o pedido para disparar no clique do botão
    deferred = e;
    show('[data-install="prompt"]');
});
addEventListener('appinstalled', () => { show('[data-install="prompt"]', false); show('[data-install="done"]'); });

document.getElementById('install-btn').addEventListener('click', async () => {
    if (!deferred) return;
    deferred.prompt();
    await deferred.userChoice;
    deferred = null;
    show('[data-install="prompt"]', false);
});
