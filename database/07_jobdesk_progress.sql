-- ============================================================
-- Migration: Tambah tabel riwayat progress jobdesk & kolom persentase
-- File: 07_jobdesk_progress.sql
-- ============================================================

-- 1. Tambah kolom persentase opsional pada tabel jobdesk
ALTER TABLE jobdesk
    ADD COLUMN IF NOT EXISTS persentase INT DEFAULT NULL;

ALTER TABLE jobdesk
    DROP CONSTRAINT IF EXISTS chk_jobdesk_persentase;
ALTER TABLE jobdesk
    ADD CONSTRAINT chk_jobdesk_persentase
        CHECK (persentase IS NULL OR (persentase >= 0 AND persentase <= 100));

-- 2. Tabel riwayat progress jobdesk (multi-link, multi-file, catatan, timestamp)
CREATE TABLE IF NOT EXISTS jobdesk_progress (
    id_progress      SERIAL PRIMARY KEY,
    id_jobdesk       INT NOT NULL,
    id_user          INT,
    catatan          TEXT NOT NULL,
    persentase       INT DEFAULT NULL,
    links            JSONB NOT NULL DEFAULT '[]'::jsonb,
    files            JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_review_submit BOOLEAN NOT NULL DEFAULT FALSE,
    created_at       TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_jp_jobdesk FOREIGN KEY (id_jobdesk) REFERENCES jobdesk(id_jobdesk) ON DELETE CASCADE,
    CONSTRAINT fk_jp_user    FOREIGN KEY (id_user)    REFERENCES users(id_user)    ON DELETE SET NULL,
    CONSTRAINT chk_jp_persen CHECK (persentase IS NULL OR (persentase >= 0 AND persentase <= 100))
);

CREATE INDEX IF NOT EXISTS idx_jp_jobdesk ON jobdesk_progress(id_jobdesk, created_at DESC);

-- ============================================================
-- Cara penggunaan:
--   Jalankan file ini satu kali di psql atau pgAdmin Query Tool
-- ============================================================
