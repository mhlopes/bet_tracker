<?php
// ============================================================
// termos.php — Termos de Uso e Política de Privacidade (LGPD, Lei 13.709/2018)
// O texto fica em partials/terms_body.php (também usado na janela do cadastro).
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/account.php';

$contato = config('CONTACT_EMAIL') ?: config('MAIL_FROM');
$title   = 'Termos de Uso e Privacidade';
$scripts = ['assets/auth.js'];
require __DIR__ . '/partials/doc_head.php';
?>
        <div class="terms-actions">
            <button type="button" class="btn btn-ghost btn-sm" data-print><svg class="icon icon-sm"><use href="assets/icons.svg#download"/></svg>Imprimir ou salvar PDF</button>
        </div>
        <?php require __DIR__ . '/partials/terms_body.php'; ?>
<?php require __DIR__ . '/partials/doc_foot.php'; ?>
