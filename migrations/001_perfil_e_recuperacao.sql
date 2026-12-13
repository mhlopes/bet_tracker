-- ============================================================
-- 001 — Foto de perfil + recuperação de senha
-- Rode UMA vez em cada banco já existente (local e InfinityFree, via phpMyAdmin).
-- ============================================================

ALTER TABLE usuarios
    ADD COLUMN avatar VARCHAR(64) NULL COMMENT 'Arquivo em uploads/avatars/' AFTER banca_inicial;

-- Guarda só o SHA-256 do token: quem ler o banco não consegue usar os links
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
