# BetTracker

Controle de apostas esportivas: banca, apostas (simples, múltiplas, pendentes, cashout), análise por categoria e carteira.
PHP 8.2 + MySQL/MariaDB, sem dependências de terceiros em tempo de execução (Chart.js, QR e fontes ficam em `assets/`).

## Rodar localmente (XAMPP)

1. Inicie Apache e MySQL no `xampp-control.exe`.
2. Banco novo: importe `schema.sql`. Banco existente: rode os arquivos de `migrations/` que ainda não rodou, em ordem.
3. Copie `config/env.example.php` para `config/env.php` e preencha (o local já vem pronto para o MySQL do XAMPP).
4. Abra http://localhost/bet-tracker-mod/

Sem SMTP configurado, os e-mails (confirmação, recuperação de senha, avisos) vão para `storage/mail.log`.

## Testes

Com o site rodando no localhost:

```
C:\xampp\app\php\php.exe tests\run.php
```

Cria usuários descartáveis (`@example.test`), não envia e-mail de verdade e apaga tudo no final.

## Publicar (InfinityFree)

1. No phpMyAdmin da hospedagem, rode as migrations pendentes (`001`, `002`, ...).
2. Envie os arquivos por FTP, **incluindo** `config/env.php` com o bloco de produção preenchido: banco, `APP_URL` (ex.: `https://seusite.infinityfreeapp.com`) e SMTP.
3. As pastas `uploads/avatars/` e `storage/` precisam aceitar gravação.
4. Se a porta 587 estiver bloqueada, use `SMTP_PORT` 2525.

Não envie `tests/` nem `tools/` (ficam bloqueados pelo `.htaccess`, mas não são necessários).
