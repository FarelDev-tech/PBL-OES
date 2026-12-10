-- ============================================================
-- Migration: Tambah status 'Nonaktif' pada tabel proker untuk arsip histori
-- File: 08_proker_nonaktif.sql
-- ============================================================

ALTER TABLE proker DROP CONSTRAINT IF EXISTS chk_proker_status;
ALTER TABLE proker
    ADD CONSTRAINT chk_proker_status
        CHECK (status_proker IN ('Perencanaan', 'Berjalan', 'Selesai', 'Nonaktif'));

CREATE INDEX IF NOT EXISTS idx_proker_status_periode ON proker(status_proker, periode DESC);
