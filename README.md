# BetTracker

Aplicação web para controlar apostas esportivas: banca, apostas, resultados e análise de desempenho.

No ar em **https://betracker.gt.tc**

Feita em PHP 8 + MySQL/MariaDB, sem frameworks. Chart.js, gerador de QR code e fontes ficam no próprio projeto (`assets/`), sem depender de CDN.

## O que ela faz

- **Painel:** banca atual, lucro, ROI, resultado da semana/mês/ano, apostas pendentes e evolução da banca.
- **Apostas:** simples ou múltiplas, com status Green, Red, Meio green/red, Anulada, Pendente e Cashout. Busca, filtros, exportação e importação de CSV.
- **Análise:** desempenho por esporte, casa, mercado, faixa de odd, tipo e dia da semana; sequências, queda máxima da banca e calendário de lucro por dia.
- **Carteira:** depósitos e saques.
- **Conta:** foto de perfil, confirmação de e-mail, recuperação de senha por e-mail, verificação em duas etapas (app autenticador) e exportação ou exclusão dos dados.
- **Celular:** layout próprio para telas pequenas e pode ser instalado na tela inicial.

## Última atualização

Painel e páginas reorganizados para mostrar primeiro o que importa e reduzir a poluição visual:

- **Topo do painel:** só banca atual, lucro, ROI e o resultado da semana, mês e ano.
- **Pendentes** logo abaixo, com botões Green/Red para resolver com um toque.
- **Gráfico de pizza clicável:** tocar numa fatia (ou na legenda) filtra a lista de últimas apostas; "Ver todas" abre a página Apostas com o mesmo filtro. Green inclui meio green, Red inclui meio red.
- **Detalhes** (acerto, odd média, volume, lucro em unidades) foram para baixo, junto da pizza.
- **Apostas:** só a busca fica à vista; os demais filtros abrem num botão com contador, e o CSV foi para um menu.
- **Análise:** lucro e ROI mensais num único gráfico com abas.
- **Celular:** cartões de aposta mais enxutos, aviso de e-mail compacto e dispensável, textos do perfil encurtados.

## Rodar localmente (XAMPP)

1. Inicie Apache e MySQL no `xampp-control.exe`.
2. Banco novo: importe `schema.sql`. Banco existente: rode, em ordem, os arquivos de `migrations/` que ainda não rodou.
3. Copie `config/env.example.php` para `config/env.php` e preencha.
4. Abra http://localhost/bet-tracker-mod/

Sem SMTP configurado, os e-mails vão para `storage/mail.log`.

Testes (com o site rodando no localhost): `C:\xampp\app\php\php.exe tests\run.php`
