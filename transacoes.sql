-- ============================================================
-- BetTracker — Adicionar tabela de transações (saque/depósito)
-- Execute este script no seu banco bet_tracker existente.
-- NÃO afeta as tabelas usuarios ou bets já existentes.
-- ============================================================

CREATE TABLE IF NOT EXISTS transacoes (
    id          INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    usuario_id  INT UNSIGNED   NOT NULL,
    data        DATE           NOT NULL                    COMMENT 'Data da operação (afeta o gráfico a partir desta data)',
    tipo        ENUM('deposito','saque') NOT NULL,
    valor       DECIMAL(10,2)  NOT NULL CHECK (valor > 0),
    descricao   VARCHAR(255)   NULL,
    created_at  TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    CONSTRAINT fk_transacoes_usuario
        FOREIGN KEY (usuario_id) REFERENCES usuarios(id)
        ON DELETE CASCADE
        ON UPDATE CASCADE,
    INDEX idx_transacoes_usuario_data (usuario_id, data)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
