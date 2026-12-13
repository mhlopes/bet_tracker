-- ============================================================
-- BetTracker SaaS — Schema v2.0 (Multi-tenant)
-- Execute este script completo em um banco NOVO ou
-- rode apenas as seções ALTER TABLE se já tiver o v1.
-- ============================================================

CREATE DATABASE IF NOT EXISTS bet_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bet_tracker;

-- ── TABELA: usuarios ────────────────────────────────────────
-- Armazena os tenants do sistema SaaS
CREATE TABLE IF NOT EXISTS usuarios (
    id            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    nome          VARCHAR(100)   NOT NULL,
    email         VARCHAR(255)   NOT NULL,
    senha_hash    VARCHAR(255)   NOT NULL COMMENT 'Argon2ID via password_hash()',
    banca_inicial DECIMAL(10,2)  NOT NULL DEFAULT 1000.00 COMMENT 'Banca de referência do usuário',
    avatar        VARCHAR(64)    NULL COMMENT 'Arquivo em uploads/avatars/',
    created_at    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_email (email)   -- Garante e-mails únicos no banco
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABELA: bets (atualizada com usuario_id) ────────────────
CREATE TABLE IF NOT EXISTS bets (
    id           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario_id   INT UNSIGNED    NOT NULL COMMENT 'FK: isolamento de dados por tenant',
    bet_date     DATE            NOT NULL,
    event_name   VARCHAR(255)    NOT NULL,
    stake        DECIMAL(10, 2)  NOT NULL CHECK (stake > 0),
    odd          DECIMAL(8,  4)  NOT NULL CHECK (odd >= 1),
    status       ENUM('Win','Loss','Void') NOT NULL DEFAULT 'Loss',
    profit       DECIMAL(10, 2)  NOT NULL DEFAULT 0.00,
    notes        TEXT            NULL,
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    -- Chave estrangeira: aposta PERTENCE a um usuário
    CONSTRAINT fk_bets_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE   -- Se o usuário for deletado, suas apostas somem junto
        ON UPDATE CASCADE,
    INDEX idx_usuario_date (usuario_id, bet_date),
    INDEX idx_status       (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TABELA: password_resets (só o SHA-256 do token) ─────────
CREATE TABLE IF NOT EXISTS password_resets (
    id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED NOT NULL,
    token_hash  CHAR(64)     NOT NULL,
    expires_at  DATETIME     NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_token_hash (token_hash),
    KEY idx_resets_usuario (usuario_id),
    CONSTRAINT fk_resets_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ── TRIGGERS: calculam profit automaticamente ───────────────
DROP TRIGGER IF EXISTS trg_bets_profit_insert;
DROP TRIGGER IF EXISTS trg_bets_profit_update;

DELIMITER $$

CREATE TRIGGER trg_bets_profit_insert
BEFORE INSERT ON bets
FOR EACH ROW
BEGIN
    IF NEW.status = 'Win' THEN
        SET NEW.profit = ROUND(NEW.stake * (NEW.odd - 1), 2);
    ELSEIF NEW.status = 'Loss' THEN
        SET NEW.profit = -NEW.stake;
    ELSE
        SET NEW.profit = 0;
    END IF;
END$$

CREATE TRIGGER trg_bets_profit_update
BEFORE UPDATE ON bets
FOR EACH ROW
BEGIN
    IF NEW.status = 'Win' THEN
        SET NEW.profit = ROUND(NEW.stake * (NEW.odd - 1), 2);
    ELSEIF NEW.status = 'Loss' THEN
        SET NEW.profit = -NEW.stake;
    ELSE
        SET NEW.profit = 0;
    END IF;
END$$

DELIMITER ;

-- ── DADOS DE EXEMPLO ─────────────────────────────────────────
-- Cria um usuário demo (senha: demo1234)
INSERT INTO usuarios (nome, email, senha_hash, banca_inicial)
VALUES (
    'Usuário Demo',
    'demo@bettracker.com',
    '$argon2id$v=19$m=65536,t=4,p=1$c29tZXNhbHQ$RdescudoMockHashForReadabilityOnlyNotReal',
    2000.00
) ON DUPLICATE KEY UPDATE id = id;

-- ⚠️  O hash acima é ilustrativo. O sistema criará o hash real
--     quando você se registrar pela interface web.
--     Para testar, crie sua conta em: http://localhost/bet-tracker/register.php
