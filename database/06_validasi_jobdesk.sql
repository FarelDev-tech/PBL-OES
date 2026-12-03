-- ============================================================
-- Migration: Tambah kolom validasi & status Review ke tabel jobdesk
-- File: 06_validasi_jobdesk.sql
-- ============================================================

-- 1. Tambah status 'Review' ke CHECK constraint status_kanban
ALTER TABLE jobdesk DROP CONSTRAINT IF EXISTS chk_jobdesk_status;
ALTER TABLE jobdesk
    ADD CONSTRAINT chk_jobdesk_status
        CHECK (status_kanban IN ('To Do', 'In Progress', 'Review', 'Done', 'Closed'));

-- 2. Kolom status validasi jobdesk
ALTER TABLE jobdesk
    ADD COLUMN IF NOT EXISTS status_validasi  VARCHAR(20)  DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS catatan_validasi TEXT         DEFAULT NULL,
    ADD COLUMN IF NOT EXISTS divalidasi_oleh  INT          DEFAULT NULL;

-- 3. Foreign key ke tabel users (validator)
ALTER TABLE jobdesk
    DROP CONSTRAINT IF EXISTS fk_jobdesk_validator;
ALTER TABLE jobdesk
    ADD CONSTRAINT fk_jobdesk_validator
        FOREIGN KEY (divalidasi_oleh) REFERENCES users(id_user) ON DELETE SET NULL;

-- 4. Check constraint nilai status validasi
ALTER TABLE jobdesk
    DROP CONSTRAINT IF EXISTS chk_jobdesk_status_validasi;
ALTER TABLE jobdesk
    ADD CONSTRAINT chk_jobdesk_status_validasi
        CHECK (status_validasi IN ('Menunggu', 'Disetujui', 'Ditolak') OR status_validasi IS NULL);

-- 5. Update JobdeskModel::STATUS constant values in-code (tidak ada query SQL, cukup ubah PHP)

-- 6. Index untuk mempercepat query antrean validasi
CREATE INDEX IF NOT EXISTS idx_jobdesk_status_validasi ON jobdesk(status_validasi);
CREATE INDEX IF NOT EXISTS idx_jobdesk_status_kanban   ON jobdesk(status_kanban);

-- ============================================================
-- Cara penggunaan:
--   Jalankan file ini satu kali di psql atau pgAdmin Query Tool
-- ============================================================
