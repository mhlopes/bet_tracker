-- ============================================================
-- 004 — Remove as colunas do antigo 2FA por aplicativo autenticador
-- Rode SÓ DEPOIS de publicar o código novo (o código antigo ainda lê essas colunas).
-- ============================================================

ALTER TABLE usuarios
    DROP COLUMN totp_secret,
    DROP COLUMN totp_last_step,
    DROP COLUMN totp_recovery;
