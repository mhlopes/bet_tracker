# BetTracker

Aplicação para controlar apostas esportivas: banca, apostas, resultados e análise de desempenho.

## 🟢 No ar: [betracker.gt.tc](https://betracker.gt.tc)

| | |
|---|---|
| 🌐 **Site** | https://betracker.gt.tc (crie sua conta grátis) |
| 📱 **App para celular** | https://betracker.gt.tc/app.php: instala no Android e no iPhone, sem loja de aplicativos |
| 🔒 **Termos e privacidade (LGPD)** | https://betracker.gt.tc/termos.php |

### 📱 Baixar o app

O BetTracker é um app instalável (PWA). Abre em tela cheia, com ícone na tela inicial, e se atualiza sozinho junto com o site.

- **Android:** abra [betracker.gt.tc/app.php](https://betracker.gt.tc/app.php) no Chrome e toque em **Instalar o app**.
- **iPhone/iPad:** abra o mesmo link no Safari → **Compartilhar** → **Adicionar à Tela de Início**.
- **Computador:** no Chrome ou Edge, clique em **Instalar o app** na mesma página.

O link também fica no próprio site: no rodapé do login e do cadastro, na barra lateral e no Perfil.

Feita em PHP 8 + MySQL/MariaDB, sem frameworks. Chart.js e as fontes ficam no próprio projeto (`assets/`), sem depender de CDN.

## O que ela faz

- **Painel:** banca atual, lucro, ROI, resultado da semana/mês/ano, apostas pendentes e evolução da banca.
- **Apostas:** simples ou múltiplas, com status Green, Red, Meio green/red, Anulada, Pendente e Cashout. Busca, filtros, exportação e importação de CSV.
- **Análise:** desempenho por esporte, casa, mercado, faixa de odd, tipo e dia da semana; sequências, queda máxima da banca e calendário de lucro por dia.
- **Carteira:** depósitos e saques.
- **Conta:** foto de perfil, confirmação de e-mail, recuperação de senha por e-mail, verificação em duas etapas (código de 6 dígitos por e-mail), sessão que fica salva até sair, e exportação ou exclusão dos dados.
- **Privacidade (LGPD):** Termos de Uso e Política de Privacidade explicando quais dados são coletados, para quê, com quem são compartilhados e como exercer seus direitos. O aceite é obrigatório para criar a conta e fica registrado (data e versão).
- **Celular:** barra de abas embaixo com botão **+** de nova aposta no meio (como no Instagram), cartões no lugar de tabelas, toques grandes e diálogos que sobem da parte de baixo.
- **Computador:** barra lateral recolhível (só ícones), como no Spotify.

## Última atualização

- **App para celular:** nova página [Baixar o app](https://betracker.gt.tc/app.php), com botão de instalar e instruções para Android, iPhone e computador.
- **Termos de Uso e Política de Privacidade (LGPD)**, com aceite obrigatório no cadastro.
- **Verificação em duas etapas por código de 6 dígitos no e-mail**, no lugar do aplicativo autenticador. A sessão fica salva até você sair.
- **Celular no estilo Instagram:** botão **+** no meio da barra de abas.
- **Barra lateral recolhível** no computador.
- **Correções:** o ROI mensal contava apostas anuladas no volume; apostas pendentes não tinham botão de editar na lista; a carteira aceitava descrição em formato inválido.

## Rodar localmente (XAMPP)

1. Inicie Apache e MySQL no `xampp-control.exe`.
2. Banco novo: importe `schema.sql`. Banco existente: rode, em ordem, os arquivos de `migrations/` que ainda não rodou (no site no ar, pelo phpMyAdmin).
3. Copie `config/env.example.php` para `config/env.php` e preencha.
4. Abra http://localhost/bet-tracker-mod/

Sem SMTP configurado, os e-mails vão para `storage/mail.log`.

Testes (com o site rodando no localhost): `C:\xampp\app\php\php.exe tests\run.php`
