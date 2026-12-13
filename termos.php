<?php
// ============================================================
// termos.php — Termos de Uso e Política de Privacidade (LGPD, Lei 13.709/2018)
// Ao alterar o texto, atualize TERMS_VERSION em config/account.php.
// ============================================================

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/account.php';

$contato = config('CONTACT_EMAIL') ?: config('MAIL_FROM');
$versao  = date('d/m/Y', strtotime(TERMS_VERSION));
$title   = 'Termos de Uso e Privacidade';
require __DIR__ . '/partials/doc_head.php';
?>
        <h1 class="doc-title">Termos de Uso e<br><em>Política de Privacidade</em></h1>
        <p class="doc-meta">Versão de <?= $versao ?>. Ao criar uma conta você declara ter lido e aceitado este documento.</p>

        <nav class="doc-toc" aria-label="Nesta página">
            <a href="#resumo">Resumo</a><a href="#dados">Dados coletados</a><a href="#finalidades">Para que usamos</a>
            <a href="#compartilhamento">Com quem compartilhamos</a><a href="#retencao">Por quanto tempo</a><a href="#direitos">Seus direitos</a>
            <a href="#seguranca">Segurança</a><a href="#uso">Regras de uso</a><a href="#contato">Contato</a>
        </nav>

        <section id="resumo">
            <h2>Resumo em 30 segundos</h2>
            <ul>
                <li>O BetTracker é uma <strong>ferramenta gratuita para você anotar e analisar as suas apostas</strong>. Não é casa de apostas, não recebe dinheiro, não intermedeia apostas e não dá dicas.</li>
                <li>Guardamos só o necessário para o app funcionar: nome, e-mail, senha (embaralhada, nunca legível), e o que você registra (apostas, depósitos e saques).</li>
                <li><strong>Não vendemos seus dados</strong>, não usamos anúncios nem rastreadores de terceiros.</li>
                <li>Você pode baixar todos os seus dados ou excluir a conta a qualquer momento, no Perfil. A exclusão apaga tudo na hora.</li>
                <li>Uso permitido apenas para maiores de 18 anos.</li>
            </ul>
        </section>

        <section id="dados">
            <h2>1. Quais dados coletamos</h2>
            <table class="doc-table">
                <thead><tr><th>Dado</th><th>Quando</th><th>Observação</th></tr></thead>
                <tbody>
                    <tr><td>Nome e e-mail</td><td>Cadastro</td><td>O e-mail serve para login, confirmação, recuperação de senha, código de verificação e avisos de segurança.</td></tr>
                    <tr><td>Senha</td><td>Cadastro</td><td>Guardada só como <em>hash</em> Argon2id: nem nós conseguimos ler.</td></tr>
                    <tr><td>Banca inicial e valor da unidade</td><td>Cadastro e Perfil</td><td>Usados nos cálculos de banca e ROI.</td></tr>
                    <tr><td>Foto de perfil</td><td>Opcional</td><td>Recortada e regravada, sem metadados (como localização da foto).</td></tr>
                    <tr><td>Apostas, seleções, notas, depósitos e saques</td><td>Quando você registra</td><td>São informações financeiras pessoais: ficam visíveis só para você.</td></tr>
                    <tr><td>Data e versão do aceite destes termos</td><td>Cadastro</td><td>Prova do seu consentimento.</td></tr>
                    <tr><td>Endereço IP</td><td>Login, cadastro e envios de e-mail</td><td>Guardado só como código embaralhado (hash), por até 1 hora, para bloquear tentativas em massa.</td></tr>
                    <tr><td>Cookies</td><td>Uso do app</td><td>Apenas essenciais: um de sessão (mantém você conectado até sair) e um que lembra se a barra lateral está recolhida. Nenhum cookie de publicidade ou estatística.</td></tr>
                    <tr><td>Registros de erro do servidor</td><td>Quando algo falha</td><td>Data, página e mensagem técnica do erro, para correção.</td></tr>
                </tbody>
            </table>
            <p><strong>Não coletamos</strong> CPF, documentos, dados bancários, cartão, localização, contatos nem dados de redes sociais.</p>
        </section>

        <section id="finalidades">
            <h2>2. Para que usamos e com qual base legal</h2>
            <ul>
                <li><strong>Prestar o serviço</strong> (criar e manter sua conta, calcular banca, ROI e análises): execução de contrato, art. 7º, V, da LGPD.</li>
                <li><strong>Segurança</strong> (limite de tentativas, código por e-mail, avisos de troca de senha ou e-mail, registros de erro): legítimo interesse e proteção do titular, art. 7º, IX.</li>
                <li><strong>Cumprir a lei</strong> ou ordem de autoridade, quando houver: art. 7º, II.</li>
                <li><strong>Foto de perfil</strong>: seu consentimento, art. 7º, I. Você pode removê-la quando quiser.</li>
            </ul>
            <p>Não fazemos decisões automatizadas sobre você, não traçamos perfil de consumo e não enviamos e-mails de marketing.</p>
        </section>

        <section id="compartilhamento">
            <h2>3. Com quem compartilhamos</h2>
            <p>Seus dados não são vendidos nem cedidos. Eles passam apenas pelos operadores necessários para o app funcionar:</p>
            <ul>
                <li><strong>Hospedagem do site e do banco de dados</strong> (InfinityFree / iFastNet), com servidores que podem ficar fora do Brasil.</li>
                <li><strong>Envio de e-mails</strong> (Brevo), que recebe seu nome, e-mail e o conteúdo da mensagem enviada.</li>
            </ul>
            <p>Quando os servidores ficam no exterior, a transferência internacional ocorre para cumprir o contrato com você (art. 33, IX, da LGPD), com provedores que adotam medidas de segurança próprias.</p>
        </section>

        <section id="retencao">
            <h2>4. Por quanto tempo guardamos</h2>
            <ul>
                <li>Dados da conta e registros: enquanto a conta existir.</li>
                <li>Ao <strong>excluir a conta</strong>, apagamos na hora conta, apostas, transações, foto e códigos pendentes. Cópias de segurança automáticas do provedor de hospedagem podem durar o prazo de rotação dele.</li>
                <li>Códigos e links enviados por e-mail: expiram de 15 minutos a 48 horas e são apagados ao serem usados.</li>
                <li>Registros de tentativas por IP: até 1 hora.</li>
            </ul>
        </section>

        <section id="direitos">
            <h2>5. Seus direitos (art. 18 da LGPD)</h2>
            <ul>
                <li><strong>Acesso e portabilidade:</strong> Perfil → "Baixar meus dados" (arquivo JSON) ou Apostas → exportar CSV.</li>
                <li><strong>Correção:</strong> edite nome, e-mail, banca e apostas a qualquer momento.</li>
                <li><strong>Eliminação:</strong> Perfil → "Excluir conta".</li>
                <li><strong>Revogar o consentimento</strong> (foto): remova a foto no Perfil. Para revogar o aceite destes termos, exclua a conta.</li>
                <li><strong>Informação</strong> sobre compartilhamento: está nesta página.</li>
                <li>Para qualquer outro pedido, fale conosco pelo contato abaixo. Respondemos em até 15 dias. Você também pode reclamar à <a href="https://www.gov.br/anpd" target="_blank" rel="noopener">Autoridade Nacional de Proteção de Dados (ANPD)</a>.</li>
            </ul>
        </section>

        <section id="seguranca">
            <h2>6. Segurança</h2>
            <p>Conexão criptografada (HTTPS), senhas com hash Argon2id, verificação em duas etapas opcional por código no e-mail, proteção contra envio de formulários por outros sites (CSRF), limite de tentativas de login e avisos por e-mail a cada mudança sensível. Se ocorrer um incidente que possa trazer risco a você, avisaremos você e a ANPD (art. 48).</p>
            <p>A segurança também depende de você: use uma senha única e não compartilhe códigos recebidos por e-mail.</p>
        </section>

        <section id="uso">
            <h2>7. Regras de uso</h2>
            <ul>
                <li><strong>Somente maiores de 18 anos.</strong> Apostas são proibidas para menores (Lei 14.790/2023).</li>
                <li>O BetTracker é só um caderno de anotações: os números refletem o que você registra. Não garantimos lucro, não recomendamos apostas e não nos responsabilizamos por perdas.</li>
                <li>Não tente acessar contas de outras pessoas, sobrecarregar o serviço ou usá-lo para fins ilegais. Contas que fizerem isso podem ser suspensas.</li>
                <li>O serviço é gratuito e oferecido "como está". Ele pode ficar fora do ar ou mudar. Recomendamos exportar seus dados de vez em quando.</li>
                <li>Se estes termos mudarem, avisaremos no app ou por e-mail, e a nova versão passa a valer após o aviso.</li>
                <li>Vale a lei brasileira.</li>
            </ul>
            <div class="alert alert-warn"><strong>Jogo responsável:</strong> aposte só o que pode perder. Se apostar deixou de ser diversão, procure ajuda: o CVV atende 24 h pelo telefone 188, e o SUS oferece acompanhamento nos CAPS.</div>
        </section>

        <section id="contato">
            <h2>8. Contato do controlador</h2>
            <p>Responsável pelo tratamento dos dados: BetTracker. <?php if ($contato): ?>E-mail: <a href="mailto:<?= htmlspecialchars($contato) ?>"><?= htmlspecialchars($contato) ?></a>.<?php endif; ?></p>
        </section>
<?php require __DIR__ . '/partials/doc_foot.php'; ?>
