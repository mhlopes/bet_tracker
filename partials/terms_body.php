<?php
// Texto integral dos Termos de Uso e Política de Privacidade (usado em termos.php e na janela do cadastro).
// Ao alterar o conteúdo, atualize TERMS_VERSION em config/account.php.
/** @var string $contato */
?>
<div class="terms">
    <p class="terms-kicker">Instrumento particular de adesão</p>
    <h1 class="terms-title">Termos de Uso e Política de Privacidade</h1>
    <p class="terms-version">Versão <?= htmlspecialchars(TERMS_VERSION) ?> · Em conformidade com a Lei n<sup>o</sup> 13.709/2018 (LGPD)</p>

    <aside class="terms-summary">
        <h2>Resumo</h2>
        <p>Este resumo facilita a leitura e não substitui o texto integral abaixo.</p>
        <ul>
            <li>O BetTracker é uma ferramenta gratuita de <strong>registro pessoal</strong> de apostas. Não é casa de apostas, não recebe valores e não faz recomendações.</li>
            <li>Tratamos apenas os dados necessários ao serviço. <strong>Não vendemos dados</strong> e não usamos publicidade nem rastreadores de terceiros.</li>
            <li>Você pode exportar seus dados ou excluir sua conta a qualquer tempo, pelo Perfil.</li>
            <li>Uso exclusivo para maiores de 18 anos.</li>
        </ul>
    </aside>

    <p class="terms-preamble">Pelo presente instrumento, de um lado o <strong>BETTRACKER</strong>, plataforma disponibilizada no endereço eletrônico betracker.gt.tc e em seu aplicativo instalável, doravante denominado <strong>CONTROLADOR</strong>; e, de outro, a pessoa física que realiza o cadastro, doravante denominada <strong>USUÁRIO</strong>, ajustam os presentes Termos de Uso e Política de Privacidade, que se regem pelas cláusulas a seguir.</p>
    <p class="terms-preamble">O aceite se dá eletronicamente, mediante a marcação da caixa de concordância no cadastro, e tem a mesma validade de uma assinatura, nos termos do art. 10, § 2<sup>o</sup>, da Medida Provisória n<sup>o</sup> 2.200-2/2001. O CONTROLADOR registra a data, a hora e a versão do documento aceito, como prova do consentimento (art. 8<sup>o</sup>, § 2<sup>o</sup>, da LGPD).</p>

    <section id="c1"><h2><span>Cláusula Primeira</span> Das definições</h2>
        <p><b>1.1.</b> Para os fins deste instrumento, considera-se:</p>
        <ol class="terms-alpha">
            <li><strong>Plataforma:</strong> o site e o aplicativo BetTracker, com todas as suas funcionalidades;</li>
            <li><strong>Dado pessoal:</strong> informação relacionada a pessoa natural identificada ou identificável;</li>
            <li><strong>Titular:</strong> o USUÁRIO, a quem se referem os dados pessoais tratados;</li>
            <li><strong>Tratamento:</strong> toda operação realizada com dados pessoais, como coleta, armazenamento, uso, compartilhamento e eliminação;</li>
            <li><strong>Operador:</strong> quem realiza o tratamento em nome do CONTROLADOR, como os provedores de hospedagem e de envio de e-mail;</li>
            <li><strong>ANPD:</strong> a Autoridade Nacional de Proteção de Dados.</li>
        </ol>
    </section>

    <section id="c2"><h2><span>Cláusula Segunda</span> Do objeto</h2>
        <p><b>2.1.</b> O objeto deste instrumento é o uso gratuito da Plataforma, que permite ao USUÁRIO registrar apostas esportivas, depósitos e saques e consultar indicadores calculados a partir desses registros, como banca, lucro, ROI e estatísticas de desempenho.</p>
        <p><b>2.2.</b> A Plataforma <strong>não</strong> opera, intermedeia, recebe nem processa apostas ou pagamentos, e não mantém vínculo com casas de apostas.</p>
    </section>

    <section id="c3"><h2><span>Cláusula Terceira</span> Da capacidade e do cadastro</h2>
        <p><b>3.1.</b> O uso é restrito a pessoas com <strong>18 (dezoito) anos completos ou mais</strong>, em observância à Lei n<sup>o</sup> 14.790/2023. Ao aceitar, o USUÁRIO declara possuir a idade mínima.</p>
        <p><b>3.2.</b> O USUÁRIO se compromete a fornecer informações verdadeiras e a mantê-las atualizadas.</p>
        <p><b>3.3.</b> A senha é pessoal e intransferível. O USUÁRIO é responsável por mantê-la em sigilo e por não compartilhar os códigos de verificação recebidos por e-mail.</p>
    </section>

    <section id="c4"><h2><span>Cláusula Quarta</span> Das condutas vedadas</h2>
        <p><b>4.1.</b> É vedado ao USUÁRIO:</p>
        <ol class="terms-alpha">
            <li>acessar ou tentar acessar contas ou dados de terceiros;</li>
            <li>sobrecarregar, testar vulnerabilidades ou comprometer o funcionamento da Plataforma;</li>
            <li>utilizar a Plataforma para qualquer finalidade ilícita.</li>
        </ol>
        <p><b>4.2.</b> O descumprimento desta cláusula autoriza a suspensão ou o encerramento da conta, sem prejuízo das medidas legais cabíveis.</p>
    </section>

    <section id="c5"><h2><span>Cláusula Quinta</span> Da natureza do serviço e da responsabilidade</h2>
        <p><b>5.1.</b> As informações exibidas são calculadas exclusivamente a partir dos dados lançados pelo USUÁRIO, que responde por sua exatidão.</p>
        <p><b>5.2.</b> A Plataforma não oferece recomendação, previsão ou garantia de resultado. O CONTROLADOR não se responsabiliza por perdas decorrentes de apostas realizadas pelo USUÁRIO.</p>
        <p><b>5.3.</b> O serviço é gratuito e fornecido no estado em que se encontra, podendo passar por interrupções, alterações ou descontinuidade. Recomenda-se que o USUÁRIO exporte periodicamente seus dados.</p>
    </section>

    <section id="c6"><h2><span>Cláusula Sexta</span> Dos dados pessoais tratados</h2>
        <p><b>6.1.</b> O CONTROLADOR trata os seguintes dados:</p>
        <table class="terms-table">
            <thead><tr><th>Categoria</th><th>Dados</th><th>Origem</th></tr></thead>
            <tbody>
                <tr><td>Cadastro</td><td>Nome, e-mail, senha (armazenada exclusivamente em forma de <em>hash</em> Argon2id, irreversível), banca inicial e valor da unidade</td><td>Informados pelo USUÁRIO</td></tr>
                <tr><td>Imagem</td><td>Foto de perfil, recortada e regravada sem metadados</td><td>Opcional, enviada pelo USUÁRIO</td></tr>
                <tr><td>Registros financeiros pessoais</td><td>Apostas, seleções, mercados, notas, depósitos e saques</td><td>Lançados pelo USUÁRIO</td></tr>
                <tr><td>Consentimento</td><td>Data, hora e versão destes Termos aceitos</td><td>Gerados no cadastro</td></tr>
                <tr><td>Segurança</td><td>Endereço IP convertido em <em>hash</em>, por até 1 (uma) hora, e registros técnicos de erro</td><td>Gerados automaticamente</td></tr>
                <tr><td>Navegação</td><td>Cookie de sessão e cookie de preferência de exibição, ambos essenciais</td><td>Gerados automaticamente</td></tr>
            </tbody>
        </table>
        <p><b>6.2.</b> O CONTROLADOR <strong>não coleta</strong> CPF, documentos de identificação, dados bancários ou de cartão, geolocalização, contatos, nem dados pessoais sensíveis (art. 5<sup>o</sup>, II, da LGPD).</p>
    </section>

    <section id="c7"><h2><span>Cláusula Sétima</span> Das finalidades e das bases legais</h2>
        <p><b>7.1.</b> Os dados são tratados para as finalidades e com as bases legais abaixo, previstas no art. 7<sup>o</sup> da LGPD:</p>
        <ol class="terms-alpha">
            <li><strong>prestação do serviço</strong>: criação e manutenção da conta e cálculo de indicadores, com base na execução de contrato (inciso V);</li>
            <li><strong>segurança da conta e da Plataforma</strong>: limite de tentativas, verificação em duas etapas, avisos de alterações sensíveis e registros de erro, com base no legítimo interesse (inciso IX);</li>
            <li><strong>cumprimento de obrigação legal ou regulatória</strong>, quando houver (inciso II);</li>
            <li><strong>exibição de foto de perfil</strong>, com base no consentimento (inciso I), revogável a qualquer tempo.</li>
        </ol>
        <p><b>7.2.</b> Não são realizadas decisões automatizadas, formação de perfil comportamental nem envio de comunicações de marketing.</p>
    </section>

    <section id="c8"><h2><span>Cláusula Oitava</span> Do compartilhamento e da transferência internacional</h2>
        <p><b>8.1.</b> Os dados pessoais <strong>não são vendidos, alugados ou cedidos</strong> a terceiros.</p>
        <p><b>8.2.</b> O acesso por operadores limita-se ao necessário à prestação do serviço:</p>
        <ol class="terms-alpha">
            <li>provedor de hospedagem do site e do banco de dados (InfinityFree / iFastNet);</li>
            <li>provedor de envio de e-mails transacionais (Brevo).</li>
        </ol>
        <p><b>8.3.</b> Os servidores dos operadores podem estar localizados fora do Brasil. Nesse caso, a transferência internacional é necessária à execução do contrato com o titular (art. 33, IX, da LGPD).</p>
        <p><b>8.4.</b> Os dados poderão ser fornecidos a autoridades mediante ordem judicial ou requisição legal.</p>
    </section>

    <section id="c9"><h2><span>Cláusula Nona</span> Dos cookies</h2>
        <p><b>9.1.</b> A Plataforma utiliza somente cookies estritamente necessários: um de sessão, que mantém o USUÁRIO autenticado até que ele encerre a sessão, e um de preferência de exibição da barra lateral.</p>
        <p><b>9.2.</b> Não são utilizados cookies de publicidade, de estatística ou de terceiros.</p>
    </section>

    <section id="c10"><h2><span>Cláusula Décima</span> Da retenção e da eliminação</h2>
        <p><b>10.1.</b> Os dados são mantidos enquanto a conta estiver ativa.</p>
        <p><b>10.2.</b> A exclusão da conta pelo USUÁRIO elimina imediatamente conta, apostas, transações, foto e códigos pendentes. Cópias de segurança automáticas do provedor de hospedagem podem subsistir pelo prazo de rotação do próprio provedor.</p>
        <p><b>10.3.</b> Códigos e links enviados por e-mail expiram entre 15 (quinze) minutos e 48 (quarenta e oito) horas e são inutilizados após o uso. Registros de tentativas por IP são mantidos por até 1 (uma) hora.</p>
    </section>

    <section id="c11"><h2><span>Cláusula Décima Primeira</span> Dos direitos do titular</h2>
        <p><b>11.1.</b> Nos termos do art. 18 da LGPD, o USUÁRIO pode, a qualquer tempo e gratuitamente:</p>
        <ol class="terms-alpha">
            <li>confirmar a existência de tratamento e acessar seus dados, pela opção "Baixar meus dados" do Perfil;</li>
            <li>corrigir dados incompletos, inexatos ou desatualizados, diretamente na Plataforma;</li>
            <li>obter a portabilidade dos dados, em formato JSON (Perfil) ou CSV (Apostas);</li>
            <li>solicitar a eliminação dos dados, pela opção "Excluir conta" do Perfil;</li>
            <li>obter informação sobre os operadores com quem os dados são compartilhados, conforme a Cláusula Oitava;</li>
            <li>revogar o consentimento, removendo a foto de perfil ou excluindo a conta;</li>
            <li>peticionar à <a href="https://www.gov.br/anpd" target="_blank" rel="noopener">ANPD</a> e aos órgãos de defesa do consumidor.</li>
        </ol>
        <p><b>11.2.</b> Pedidos não atendidos pelas funcionalidades da Plataforma podem ser feitos pelo canal da Cláusula Décima Sexta e serão respondidos em até 15 (quinze) dias.</p>
    </section>

    <section id="c12"><h2><span>Cláusula Décima Segunda</span> Da segurança da informação</h2>
        <p><b>12.1.</b> O CONTROLADOR adota medidas técnicas e administrativas aptas a proteger os dados, entre elas: conexão criptografada (HTTPS), armazenamento de senhas por <em>hash</em> Argon2id, verificação em duas etapas opcional, proteção contra requisições forjadas (CSRF), limitação de tentativas de acesso e notificação por e-mail de alterações sensíveis.</p>
        <p><b>12.2.</b> Na ocorrência de incidente de segurança que possa acarretar risco ou dano relevante, o CONTROLADOR comunicará o USUÁRIO e a ANPD, na forma do art. 48 da LGPD.</p>
    </section>

    <section id="c13"><h2><span>Cláusula Décima Terceira</span> Do jogo responsável</h2>
        <p><b>13.1.</b> Apostas envolvem risco de perda financeira. O USUÁRIO deve apostar apenas valores que possa perder.</p>
        <p><b>13.2.</b> Caso a atividade deixe de ser recreativa, recomenda-se buscar apoio: o CVV atende gratuitamente pelo telefone 188, 24 horas por dia, e o SUS oferece acompanhamento nos Centros de Atenção Psicossocial (CAPS).</p>
    </section>

    <section id="c14"><h2><span>Cláusula Décima Quarta</span> Da vigência e do encerramento</h2>
        <p><b>14.1.</b> Este instrumento vigora por prazo indeterminado, a partir do aceite.</p>
        <p><b>14.2.</b> O USUÁRIO pode encerrar a relação a qualquer tempo, excluindo sua conta. O CONTROLADOR pode encerrá-la nas hipóteses da Cláusula Quarta ou em caso de descontinuidade do serviço, mediante aviso prévio sempre que possível.</p>
    </section>

    <section id="c15"><h2><span>Cláusula Décima Quinta</span> Das alterações</h2>
        <p><b>15.1.</b> Estes Termos podem ser atualizados. Alterações relevantes serão comunicadas na Plataforma ou por e-mail, com indicação da nova versão.</p>
        <p><b>15.2.</b> Caso não concorde com a nova versão, o USUÁRIO poderá excluir sua conta, sem qualquer ônus.</p>
    </section>

    <section id="c16"><h2><span>Cláusula Décima Sexta</span> Do controlador e do canal de atendimento</h2>
        <p><b>16.1.</b> O controlador dos dados é o BetTracker<?php if ($contato): ?>, que pode ser contatado, inclusive para assuntos de proteção de dados, pelo e-mail <a href="mailto:<?= htmlspecialchars($contato) ?>"><?= htmlspecialchars($contato) ?></a><?php endif; ?>.</p>
    </section>

    <section id="c17"><h2><span>Cláusula Décima Sétima</span> Da legislação e do foro</h2>
        <p><b>17.1.</b> Este instrumento é regido pelas leis da República Federativa do Brasil, em especial a Lei n<sup>o</sup> 13.709/2018 (LGPD), a Lei n<sup>o</sup> 12.965/2014 (Marco Civil da Internet) e a Lei n<sup>o</sup> 8.078/1990 (Código de Defesa do Consumidor).</p>
        <p><b>17.2.</b> Fica eleito o foro do domicílio do USUÁRIO para dirimir quaisquer controvérsias decorrentes deste instrumento.</p>
    </section>

    <p class="terms-closing">E, por estar de acordo, o USUÁRIO manifesta seu aceite eletrônico ao marcar a caixa de concordância no momento do cadastro.</p>
</div>
