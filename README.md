# BetTracker

Aplicação web para controle de apostas esportivas: registro de apostas, gestão de banca e análise de desempenho.

- **Produção:** https://betracker.gt.tc
- **Aplicativo móvel:** https://betracker.gt.tc/app.php
- **Termos de Uso e Política de Privacidade:** https://betracker.gt.tc/termos.php

## Aplicativo móvel

O BetTracker pode ser instalado como aplicativo (Progressive Web App) no Android, no iOS e no computador, sem passar por loja de aplicativos. Instalado, abre em tela cheia, ganha ícone na tela inicial e se atualiza junto com o site.

| Plataforma | Instalação |
|---|---|
| Android | Abrir https://betracker.gt.tc/app.php no Chrome e tocar em **Instalar o app** |
| iPhone e iPad | Abrir o mesmo endereço no Safari, tocar em **Compartilhar** e depois em **Adicionar à Tela de Início** |
| Windows, macOS e Linux | Abrir o mesmo endereço no Chrome ou no Edge e clicar em **Instalar o app** |

O link para a página de instalação também aparece no rodapé das telas de login e cadastro, na barra lateral e na página de Perfil.

## Funcionalidades

**Apostas**
- Apostas simples e múltiplas, com os status Green, Red, Meio green, Meio red, Anulada, Pendente e Cashout.
- Busca, filtros, importação e exportação em CSV.

**Painel e análise**
- Banca atual, lucro, ROI e resultado por semana, mês e ano.
- Apostas pendentes com resolução direta e gráfico de evolução da banca.
- Desempenho por esporte, casa, mercado, faixa de odd, tipo de aposta e dia da semana; sequências, rebaixamento máximo (drawdown) e calendário de resultados.

**Carteira**
- Registro de depósitos e saques, considerados no cálculo da banca.

**Conta e segurança**
- Confirmação de e-mail e recuperação de senha.
- Verificação em duas etapas opcional, com código de 6 dígitos enviado por e-mail.
- Sessão persistente até o usuário sair.
- Senhas com hash Argon2id, proteção CSRF, limite de tentativas e avisos por e-mail a cada alteração sensível.

**Privacidade (LGPD)**
- Termos de Uso e Política de Privacidade em formato de contrato, com aceite obrigatório no cadastro. A data, a hora e a versão do aceite ficam registradas.
- Exportação de todos os dados da conta (JSON) e exclusão imediata da conta.

**Interface**
- No celular, navegação por abas na parte inferior, com o atalho de nova aposta no centro, e diálogos que abrem a partir da base da tela.
- No computador, barra lateral recolhível.

## Tecnologia

- PHP 8 e MySQL/MariaDB, sem frameworks.
- JavaScript sem dependências de build. Chart.js e as fontes são servidos pelo próprio projeto, sem CDN.
- Hospedagem: InfinityFree. E-mail transacional: Brevo (SMTP).

## Estrutura

| Caminho | Conteúdo |
|---|---|
| `index.php` | Aplicação autenticada (painel, apostas, análise, carteira, perfil) |
| `api/` | Endpoints JSON usados pelo front-end |
| `config/` | Sessão, banco de dados, e-mail e configurações (`env.php`, fora do Git) |
| `partials/` | Trechos de layout e o texto dos termos |
| `assets/` | CSS, JavaScript, ícones e fontes |
| `migrations/` | Alterações de banco para instalações existentes, em ordem numérica |
| `tests/` | Testes de ponta a ponta |

## Ambiente local (XAMPP)

1. Inicie o Apache e o MySQL pelo `xampp-control.exe`.
2. Banco novo: importe `schema.sql`. Banco existente: execute, em ordem, os arquivos de `migrations/` ainda não aplicados.
3. Copie `config/env.example.php` para `config/env.php` e preencha as credenciais.
4. Acesse http://localhost/bet-tracker-mod/

Sem SMTP configurado, os e-mails são gravados em `storage/mail.log`.

### Testes

Com o site rodando em localhost:

```
C:\xampp\app\php\php.exe tests\run.php
```

Os testes criam usuários temporários (`@example.test`), não enviam e-mails reais e removem tudo ao final.

## Publicação

1. Execute no phpMyAdmin da hospedagem as migrações ainda não aplicadas.
2. Envie os arquivos por FTP para `htdocs/`, exceto `config/env.php`, `tests/`, `migrations/`, `tools/`, `schema.sql` e `README.md`. O `config/env.php` de produção é mantido apenas no servidor.
3. Ao alterar o texto dos termos (`partials/terms_body.php`), atualize `TERMS_VERSION` em `config/account.php`.

## Histórico de versões

**Dezembro de 2026**
- Página de instalação do aplicativo móvel.
- Termos de Uso e Política de Privacidade (LGPD) em formato de contrato, com leitura e aceite dentro do cadastro.
- Verificação em duas etapas por código no e-mail, no lugar do aplicativo autenticador; sessão persistente.
- Atalho de nova aposta na barra inferior do celular e barra lateral recolhível no computador.
- Correções: o ROI mensal considerava apostas anuladas no volume; apostas pendentes não podiam ser editadas na lista; a carteira aceitava descrição em formato inválido.
