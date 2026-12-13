-- ============================================================
-- 003 — 2FA passa do aplicativo autenticador para código por e-mail;
--       registro do aceite dos Termos de Uso e da Política de Privacidade (LGPD)
-- Rode UMA vez em cada banco já existente (local e InfinityFree, via phpMyAdmin).
-- Pode rodar ANTES de publicar o código novo: só acrescenta colunas, o código antigo continua funcionando.
-- Depois de publicar, rode a 004.
-- ============================================================

ALTER TABLE usuarios
    ADD COLUMN twofa_email         TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = login pede o código enviado por e-mail' AFTER avatar,
    ADD COLUMN login_token_hash    CHAR(64)   NULL COMMENT 'SHA-256 do código de login pendente (só o mais novo vale)' AFTER twofa_email,
    ADD COLUMN login_token_expires DATETIME   NULL AFTER login_token_hash,
    ADD COLUMN termos_aceitos_em   DATETIME   NULL COMMENT 'Quando aceitou os Termos/Política (prova do aceite, LGPD)' AFTER login_token_expires,
    ADD COLUMN termos_versao       VARCHAR(20) NULL COMMENT 'Versão dos termos aceita (data da publicação)' AFTER termos_aceitos_em;

-- Quem tinha o aplicativo ativado continua com duas etapas, agora por e-mail
UPDATE usuarios SET twofa_email = 1 WHERE totp_secret IS NOT NULL;
