-- ============================================================
-- BetTracker — Schema completo (instalação nova)
-- Para um banco já existente, rode os arquivos de migrations/ em ordem.
-- O lucro das apostas é calculado no PHP (api/bets.php → calcProfit).
-- ============================================================

CREATE DATABASE IF NOT EXISTS bet_tracker
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bet_tracker;

CREATE TABLE IF NOT EXISTS usuarios (
    id                INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    nome              VARCHAR(100)   NOT NULL,
    email             VARCHAR(255)   NOT NULL,
    email_verified_at DATETIME       NULL,
    senha_hash        VARCHAR(255)   NOT NULL COMMENT 'Argon2ID via password_hash()',
    banca_inicial     DECIMAL(10,2)  NOT NULL DEFAULT 1000.00,
    unidade           DECIMAL(10,2)  NULL COMMENT '1 unidade em R$; NULL = 1% da banca inicial',
    avatar            VARCHAR(64)    NULL COMMENT 'Arquivo em uploads/avatars/',
    twofa_email       TINYINT(1)     NOT NULL DEFAULT 0 COMMENT '1 = login pede o código enviado por e-mail',
    login_token_hash  CHAR(64)       NULL COMMENT 'SHA-256 do código de login pendente (só o mais novo vale)',
    login_token_expires DATETIME     NULL,
    termos_aceitos_em DATETIME       NULL COMMENT 'Quando aceitou os Termos/Política (prova do aceite, LGPD)',
    termos_versao     VARCHAR(20)    NULL COMMENT 'Versão dos termos aceita (data da publicação)',
    created_at        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uk_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bets (
    id           INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    usuario_id   INT UNSIGNED    NOT NULL,
    bet_date     DATE            NOT NULL,
    event_name   VARCHAR(255)    NOT NULL,
    sport        VARCHAR(50)     NULL,
    bookmaker    VARCHAR(50)     NULL,
    market       VARCHAR(80)     NULL,
    is_multiple  TINYINT(1)      NOT NULL DEFAULT 0,
    stake        DECIMAL(10, 2)  NOT NULL CHECK (stake > 0),
    odd          DECIMAL(8,  4)  NOT NULL CHECK (odd >= 1),
    status       ENUM('Win','Loss','Void','Pending','Cashout','HalfWin','HalfLoss') NOT NULL DEFAULT 'Pending',
    profit       DECIMAL(10, 2)  NOT NULL DEFAULT 0.00,
    notes        TEXT            NULL,
    created_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at   TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_bets_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_usuario_date (usuario_id, bet_date),
    INDEX idx_status       (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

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

CREATE TABLE IF NOT EXISTS transacoes (
    id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED   NOT NULL,
    data        DATE           NOT NULL COMMENT 'Data da operação (afeta o gráfico a partir desta data)',
    tipo        ENUM('deposito','saque') NOT NULL,
    valor       DECIMAL(10,2)  NOT NULL CHECK (valor > 0),
    descricao   VARCHAR(255)   NULL,
    created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_transacoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_transacoes_usuario_data (usuario_id, data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tokens guardam só o SHA-256: quem ler o banco não consegue usar os links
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
