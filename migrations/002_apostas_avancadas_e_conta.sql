-- ============================================================
-- 002 — Apostas pendentes/cashout/meio, categorias, múltiplas,
--       unidade, confirmação de e-mail e 2FA
-- Rode UMA vez em cada banco já existente (local e InfinityFree, via phpMyAdmin).
-- ============================================================

-- O lucro passa a ser calculado só no PHP (Cashout tem lucro informado pelo usuário;
-- os triggers antigos sobrescreveriam esse valor)
DROP TRIGGER IF EXISTS trg_bets_profit_insert;
DROP TRIGGER IF EXISTS trg_bets_profit_update;

ALTER TABLE bets
    MODIFY status ENUM('Win','Loss','Void','Pending','Cashout','HalfWin','HalfLoss') NOT NULL DEFAULT 'Pending',
    ADD COLUMN sport       VARCHAR(50) NULL AFTER event_name,
    ADD COLUMN bookmaker   VARCHAR(50) NULL AFTER sport,
    ADD COLUMN market      VARCHAR(80) NULL AFTER bookmaker,
    ADD COLUMN is_multiple TINYINT(1)  NOT NULL DEFAULT 0 AFTER market;

-- Seleções de uma aposta múltipla (a odd da aposta é o produto das odds)
CREATE TABLE IF NOT EXISTS bet_selections (
    id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    bet_id      INT UNSIGNED  NOT NULL,
    event_name  VARCHAR(255)  NOT NULL,
    market      VARCHAR(80)   NULL,
    odd         DECIMAL(8,4)  NOT NULL,
    PRIMARY KEY (id),
    KEY idx_selections_bet (bet_id),
    CONSTRAINT fk_selections_bet
        FOREIGN KEY (bet_id) REFERENCES bets(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE usuarios
    ADD COLUMN email_verified_at DATETIME      NULL AFTER email,
    ADD COLUMN unidade           DECIMAL(10,2) NULL COMMENT '1 unidade em R$; NULL = 1% da banca inicial' AFTER banca_inicial,
    ADD COLUMN totp_secret       VARCHAR(64)   NULL COMMENT '2FA ativo quando preenchido',
    ADD COLUMN totp_last_step    BIGINT        NULL COMMENT 'Último passo TOTP usado (anti-replay)',
    ADD COLUMN totp_recovery     TEXT          NULL COMMENT 'JSON com SHA-256 dos códigos de recuperação';

-- Confirmação de e-mail (cadastro e troca de e-mail). Guarda só o SHA-256 do token.
CREATE TABLE IF NOT EXISTS email_tokens (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    email       VARCHAR(255) NOT NULL COMMENT 'Endereço sendo confirmado',
    token_hash  CHAR(64)     NOT NULL,
    expires_at  DATETIME     NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_email_token (token_hash),
    KEY idx_email_tokens_usuario (usuario_id),
    CONSTRAINT fk_email_tokens_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
