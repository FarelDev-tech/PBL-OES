-- ============================================================
-- PBL-OES Production Database Setup (Single-File Deploy SQL)
-- Gabungan bersih 01_ddl_tables.sql s/d 09_poin_jobdesk.sql
-- Jalankan SEKALI di Supabase SQL Editor (atau PostgreSQL 15+)
-- ============================================================

-- 1. Bersihkan objek lama (aman untuk inisialisasi fresh)
DROP MATERIALIZED VIEW IF EXISTS mv_dashboard_summary CASCADE;
DROP VIEW IF EXISTS v_kegiatan_lengkap CASCADE;
DROP VIEW IF EXISTS v_leaderboard CASCADE;
DROP PROCEDURE IF EXISTS sp_validasi_presensi(INT, VARCHAR, TEXT, INT);
DROP PROCEDURE IF EXISTS sp_validasi_presensi(INT, VARCHAR, TEXT, INT, BOOLEAN);
DROP TABLE IF EXISTS jobdesk_progress CASCADE;
DROP TABLE IF EXISTS jobdesk_anggota CASCADE;
DROP TABLE IF EXISTS riwayat_poin CASCADE;
DROP TABLE IF EXISTS jobdesk CASCADE;
DROP TABLE IF EXISTS presensi CASCADE;
DROP TABLE IF EXISTS sesi_presensi CASCADE;
DROP TABLE IF EXISTS panitia_proker CASCADE;
DROP TABLE IF EXISTS divisi CASCADE;
DROP TABLE IF EXISTS proker CASCADE;
DROP TABLE IF EXISTS users CASCADE;

-- 2. Tabel Pengguna & Kredensial
CREATE TABLE users (
    id_user SERIAL,
    nim VARCHAR(20) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL,
    no_hp VARCHAR(20),
    password VARCHAR(255) NOT NULL,
    role VARCHAR(20) NOT NULL DEFAULT 'anggota',
    status_akun VARCHAR(20) NOT NULL DEFAULT 'Aktif',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_users PRIMARY KEY (id_user),
    CONSTRAINT uq_users_nim UNIQUE (nim),
    CONSTRAINT uq_users_email UNIQUE (email),
    CONSTRAINT chk_users_role CHECK (role IN ('super_admin', 'admin', 'koordinator', 'anggota')),
    CONSTRAINT chk_users_status CHECK (status_akun IN ('Aktif', 'Nonaktif'))
);

-- 3. Tabel Program Kerja
CREATE TABLE proker (
    id_proker SERIAL,
    nama_proker VARCHAR(150) NOT NULL,
    periode VARCHAR(20) NOT NULL DEFAULT '2026/2027',
    deskripsi TEXT,
    tanggal_mulai DATE NOT NULL,
    tanggal_selesai DATE NOT NULL,
    status_proker VARCHAR(20) NOT NULL DEFAULT 'Berjalan',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_proker PRIMARY KEY (id_proker),
    CONSTRAINT chk_proker_status CHECK (status_proker IN ('Perencanaan', 'Berjalan', 'Selesai', 'Nonaktif'))
);

-- 4. Tabel Divisi
CREATE TABLE divisi (
    id_divisi SERIAL,
    id_proker INT NOT NULL,
    nama_divisi VARCHAR(100) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_divisi PRIMARY KEY (id_divisi),
    CONSTRAINT fk_divisi_proker FOREIGN KEY (id_proker) REFERENCES proker(id_proker) ON DELETE CASCADE,
    CONSTRAINT uq_divisi_proker_nama UNIQUE (id_proker, nama_divisi)
);

-- 5. Tabel Kepanitiaan Proker
CREATE TABLE panitia_proker (
    id_panitia SERIAL,
    id_proker INT NOT NULL,
    id_user INT NOT NULL,
    id_divisi INT,
    jabatan VARCHAR(20) NOT NULL DEFAULT 'Anggota',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_panitia_proker PRIMARY KEY (id_panitia),
    CONSTRAINT fk_panitia_proker FOREIGN KEY (id_proker) REFERENCES proker(id_proker) ON DELETE CASCADE,
    CONSTRAINT fk_panitia_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_panitia_divisi FOREIGN KEY (id_divisi) REFERENCES divisi(id_divisi) ON DELETE SET NULL,
    CONSTRAINT chk_panitia_jabatan CHECK (jabatan IN ('Koordinator', 'Anggota')),
    CONSTRAINT uq_panitia_proker_user UNIQUE (id_proker, id_user)
);

-- 6. Tabel Sesi Presensi
CREATE TABLE sesi_presensi (
    id_kegiatan SERIAL,
    id_proker INT NOT NULL,
    id_divisi INT,
    nama_kegiatan VARCHAR(150) NOT NULL,
    jenis_kegiatan VARCHAR(50) NOT NULL,
    bobot_poin INT NOT NULL DEFAULT 10,
    tanggal DATE,
    jam_mulai TIME,
    jam_selesai TIME,
    pelaksanaan VARCHAR(20),
    tempat_atau_link VARCHAR(255),
    status_detail VARCHAR(20) NOT NULL DEFAULT 'Belum Dilengkapi',
    status_sesi VARCHAR(20) NOT NULL DEFAULT 'Dibuka',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_sesi_presensi PRIMARY KEY (id_kegiatan),
    CONSTRAINT fk_sesi_proker FOREIGN KEY (id_proker) REFERENCES proker(id_proker) ON DELETE CASCADE,
    CONSTRAINT fk_sesi_divisi FOREIGN KEY (id_divisi) REFERENCES divisi(id_divisi) ON DELETE SET NULL,
    CONSTRAINT chk_sesi_jenis CHECK (jenis_kegiatan IN ('Rapat', 'Hari-H', 'Lainnya')),
    CONSTRAINT chk_sesi_pelaksanaan CHECK (pelaksanaan IN ('Offline', 'Online')),
    CONSTRAINT chk_sesi_status_detail CHECK (status_detail IN ('Belum Dilengkapi', 'Lengkap')),
    CONSTRAINT chk_sesi_status_sesi CHECK (status_sesi IN ('Dibuka', 'Ditutup'))
);

-- 7. Tabel Presensi
CREATE TABLE presensi (
    id_presensi SERIAL,
    id_kegiatan INT NOT NULL,
    id_user INT NOT NULL,
    foto_selfie VARCHAR(500) NOT NULL,
    waktu_presensi TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    status_validasi VARCHAR(20) NOT NULL DEFAULT 'Menunggu',
    catatan_penolakan TEXT,
    divalidasi_oleh INT,
    waktu_validasi TIMESTAMP,
    metadata JSONB DEFAULT '{}'::jsonb,

    CONSTRAINT pk_presensi PRIMARY KEY (id_presensi),
    CONSTRAINT fk_presensi_sesi FOREIGN KEY (id_kegiatan) REFERENCES sesi_presensi(id_kegiatan) ON DELETE CASCADE,
    CONSTRAINT fk_presensi_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_presensi_validator FOREIGN KEY (divalidasi_oleh) REFERENCES users(id_user) ON DELETE SET NULL,
    CONSTRAINT chk_presensi_status CHECK (status_validasi IN ('Menunggu', 'Disetujui', 'Ditolak')),
    CONSTRAINT uq_presensi_kegiatan_user UNIQUE (id_kegiatan, id_user)
);

-- 8. Tabel Jobdesk & Penugasan
CREATE TABLE jobdesk (
    id_jobdesk SERIAL,
    id_proker INT NOT NULL,
    id_divisi INT,
    judul VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    deadline DATE,
    bobot_poin INT NOT NULL DEFAULT 10,
    status_kanban VARCHAR(20) NOT NULL DEFAULT 'To Do',
    status_validasi VARCHAR(20) DEFAULT NULL,
    catatan_validasi TEXT DEFAULT NULL,
    divalidasi_oleh INT DEFAULT NULL,
    persentase INT DEFAULT NULL,
    dibuat_oleh INT,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_jobdesk PRIMARY KEY (id_jobdesk),
    CONSTRAINT fk_jobdesk_proker FOREIGN KEY (id_proker) REFERENCES proker(id_proker) ON DELETE CASCADE,
    CONSTRAINT fk_jobdesk_divisi FOREIGN KEY (id_divisi) REFERENCES divisi(id_divisi) ON DELETE SET NULL,
    CONSTRAINT fk_jobdesk_pembuat FOREIGN KEY (dibuat_oleh) REFERENCES users(id_user) ON DELETE SET NULL,
    CONSTRAINT fk_jobdesk_validator FOREIGN KEY (divalidasi_oleh) REFERENCES users(id_user) ON DELETE SET NULL,
    CONSTRAINT chk_jobdesk_status CHECK (status_kanban IN ('To Do', 'In Progress', 'Review', 'Done', 'Closed')),
    CONSTRAINT chk_jobdesk_status_validasi CHECK (status_validasi IN ('Menunggu', 'Disetujui', 'Ditolak') OR status_validasi IS NULL),
    CONSTRAINT chk_jobdesk_persentase CHECK (persentase IS NULL OR (persentase >= 0 AND persentase <= 100)),
    CONSTRAINT chk_jobdesk_bobot CHECK (bobot_poin >= 0)
);

CREATE TABLE jobdesk_anggota (
    id_jobdesk INT NOT NULL,
    id_user INT NOT NULL,

    CONSTRAINT pk_jobdesk_anggota PRIMARY KEY (id_jobdesk, id_user),
    CONSTRAINT fk_ja_jobdesk FOREIGN KEY (id_jobdesk) REFERENCES jobdesk(id_jobdesk) ON DELETE CASCADE,
    CONSTRAINT fk_ja_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
);

CREATE TABLE jobdesk_progress (
    id_progress SERIAL PRIMARY KEY,
    id_jobdesk INT NOT NULL,
    id_user INT,
    catatan TEXT NOT NULL,
    persentase INT DEFAULT NULL,
    links JSONB NOT NULL DEFAULT '[]'::jsonb,
    files JSONB NOT NULL DEFAULT '[]'::jsonb,
    is_review_submit BOOLEAN NOT NULL DEFAULT FALSE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_jp_jobdesk FOREIGN KEY (id_jobdesk) REFERENCES jobdesk(id_jobdesk) ON DELETE CASCADE,
    CONSTRAINT fk_jp_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE SET NULL,
    CONSTRAINT chk_jp_persen CHECK (persentase IS NULL OR (persentase >= 0 AND persentase <= 100))
);

-- 9. Tabel Riwayat Poin
CREATE TABLE riwayat_poin (
    id_riwayat SERIAL,
    id_user INT NOT NULL,
    id_proker INT,
    id_presensi INT,
    id_jobdesk INT,
    sumber VARCHAR(30) NOT NULL,
    kegiatan_atau_task VARCHAR(150) NOT NULL,
    keterangan TEXT,
    poin INT NOT NULL,
    tanggal DATE NOT NULL DEFAULT CURRENT_DATE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT pk_riwayat_poin PRIMARY KEY (id_riwayat),
    CONSTRAINT fk_riwayat_user FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_proker FOREIGN KEY (id_proker) REFERENCES proker(id_proker) ON DELETE SET NULL,
    CONSTRAINT fk_riwayat_presensi FOREIGN KEY (id_presensi) REFERENCES presensi(id_presensi) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_jobdesk FOREIGN KEY (id_jobdesk) REFERENCES jobdesk(id_jobdesk) ON DELETE CASCADE,
    CONSTRAINT chk_riwayat_sumber CHECK (sumber IN ('Presensi', 'Koreksi Admin', 'Penghargaan', 'Jobdesk'))
);

-- 10. Indeks Performa & Full-Text Search
CREATE INDEX idx_users_role_status ON users(role, status_akun);
CREATE INDEX idx_users_fts ON users USING gin(to_tsvector('indonesian', nama || ' ' || nim));
CREATE INDEX idx_proker_status_periode ON proker(status_proker, periode DESC);
CREATE INDEX idx_sesi_presensi_proker ON sesi_presensi(id_proker);
CREATE INDEX idx_presensi_kegiatan ON presensi(id_kegiatan, status_validasi);
CREATE INDEX idx_jobdesk_proker ON jobdesk(id_proker, status_kanban);
CREATE INDEX idx_jobdesk_status_validasi ON jobdesk(status_validasi);
CREATE INDEX idx_jobdesk_status_kanban ON jobdesk(status_kanban);
CREATE INDEX idx_ja_user ON jobdesk_anggota(id_user);
CREATE INDEX idx_jp_jobdesk ON jobdesk_progress(id_jobdesk, created_at DESC);
CREATE INDEX idx_riwayat_poin_user ON riwayat_poin(id_user, id_proker);
CREATE INDEX idx_riwayat_poin_jobdesk ON riwayat_poin(id_jobdesk);

-- 11. Views & Materialized View
CREATE VIEW v_leaderboard AS
SELECT
    u.id_user,
    u.nim,
    u.nama,
    u.role,
    u.status_akun,
    SUM(rp.poin) AS total_poin,
    COUNT(CASE WHEN rp.sumber = 'Presensi' THEN 1 END) AS kali_presensi
FROM users u
LEFT JOIN riwayat_poin rp ON u.id_user = rp.id_user
WHERE u.role IN ('anggota', 'koordinator') AND u.status_akun = 'Aktif'
GROUP BY u.id_user, u.nim, u.nama, u.role, u.status_akun;

CREATE VIEW v_kegiatan_lengkap AS
SELECT
    s.id_kegiatan,
    s.id_proker,
    p.nama_proker,
    s.id_divisi,
    d.nama_divisi,
    s.nama_kegiatan,
    s.jenis_kegiatan,
    s.bobot_poin,
    s.tanggal,
    s.jam_mulai,
    s.jam_selesai,
    s.pelaksanaan,
    s.tempat_atau_link,
    s.status_detail,
    s.status_sesi,
    s.created_at
FROM sesi_presensi s
JOIN proker p ON s.id_proker = p.id_proker
LEFT JOIN divisi d ON s.id_divisi = d.id_divisi;

CREATE MATERIALIZED VIEW mv_dashboard_summary AS
SELECT
    (SELECT COUNT(*) FROM proker WHERE status_proker = 'Berjalan') AS total_proker_aktif,
    (SELECT COUNT(*) FROM users WHERE role = 'anggota' AND status_akun = 'Aktif') AS total_anggota_aktif,
    (SELECT COUNT(*) FROM presensi WHERE status_validasi = 'Disetujui') AS total_presensi_disetujui,
    (SELECT COALESCE(SUM(poin), 0) FROM riwayat_poin) AS total_poin_terdistribusi;

CREATE UNIQUE INDEX idx_mv_dashboard_summary
    ON mv_dashboard_summary(total_proker_aktif, total_anggota_aktif, total_presensi_disetujui, total_poin_terdistribusi);

-- 12. Stored Procedure Validasi Presensi (ACID)
CREATE OR REPLACE PROCEDURE sp_validasi_presensi(
    p_id_presensi INT,
    p_status VARCHAR,
    p_catatan TEXT,
    p_validator INT
)
LANGUAGE plpgsql
AS $$
DECLARE
    v_id_kegiatan INT;
    v_id_user INT;
    v_id_proker INT;
    v_nama_kegiatan VARCHAR;
    v_bobot_poin INT;
BEGIN
    SELECT id_kegiatan, id_user INTO v_id_kegiatan, v_id_user
    FROM presensi WHERE id_presensi = p_id_presensi FOR UPDATE;

    IF NOT FOUND THEN
        RAISE EXCEPTION 'Data presensi tidak ditemukan';
    END IF;

    UPDATE presensi
    SET status_validasi = p_status,
        catatan_penolakan = p_catatan,
        divalidasi_oleh = p_validator,
        waktu_validasi = CURRENT_TIMESTAMP
    WHERE id_presensi = p_id_presensi;

    IF p_status = 'Disetujui' THEN
        SELECT s.id_proker, s.nama_kegiatan, s.bobot_poin
        INTO v_id_proker, v_nama_kegiatan, v_bobot_poin
        FROM sesi_presensi s WHERE s.id_kegiatan = v_id_kegiatan;

        DELETE FROM riwayat_poin WHERE id_presensi = p_id_presensi;

        INSERT INTO riwayat_poin (id_user, id_proker, id_presensi, sumber, kegiatan_atau_task, keterangan, poin, tanggal)
        VALUES (v_id_user, v_id_proker, p_id_presensi, 'Presensi', v_nama_kegiatan, 'Kehadiran pada ' || v_nama_kegiatan, v_bobot_poin, CURRENT_DATE);
    ELSE
        DELETE FROM riwayat_poin WHERE id_presensi = p_id_presensi;
    END IF;

    REFRESH MATERIALIZED VIEW mv_dashboard_summary;
END;
$$;

-- 13. Akun Super Admin Awal (NIM: 000000001 | Password awal: superadmin123 — segera ganti setelah login!)
INSERT INTO users (nim, nama, email, no_hp, password, role, status_akun)
VALUES (
    '000000001',
    'Administrator',
    'superadmin@oes.polinema.ac.id',
    '081234567890',
    '$2y$12$pQDFUhzkVV0qomXt083mZ.2XyBg42mKpMUtWIJoRrgM/ZtytmgGAG',
    'super_admin',
    'Aktif'
);

REFRESH MATERIALIZED VIEW mv_dashboard_summary;
