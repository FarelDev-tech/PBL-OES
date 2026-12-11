-- Backfill poin jobdesk yang sudah berstatus Disetujui sebelum fitur sinkron poin ada.
-- Jalankan SEKALI di psql / pgAdmin. Aman diulang (ada guard NOT EXISTS).
BEGIN;

CREATE INDEX IF NOT EXISTS idx_riwayat_poin_jobdesk ON riwayat_poin(id_jobdesk);

INSERT INTO riwayat_poin (id_user, id_proker, id_jobdesk, sumber, kegiatan_atau_task, keterangan, poin, tanggal)
SELECT p.id_user, j.id_proker, j.id_jobdesk, 'Jobdesk', j.judul,
       'Penyelesaian jobdesk: ' || j.judul, j.bobot_poin, j.updated_at::date
FROM jobdesk j
JOIN LATERAL (
    SELECT ja.id_user FROM jobdesk_anggota ja
    JOIN users u ON u.id_user = ja.id_user AND u.role NOT IN ('admin','super_admin')
    WHERE ja.id_jobdesk = j.id_jobdesk
    UNION
    SELECT pp.id_user FROM panitia_proker pp
    JOIN users u ON u.id_user = pp.id_user AND u.role NOT IN ('admin','super_admin')
    WHERE pp.id_proker = j.id_proker AND pp.id_divisi = j.id_divisi AND pp.jabatan = 'Koordinator'
      AND NOT EXISTS (SELECT 1 FROM jobdesk_anggota x WHERE x.id_jobdesk = j.id_jobdesk)
) p ON TRUE
WHERE j.status_validasi = 'Disetujui' AND j.bobot_poin > 0
  AND NOT EXISTS (SELECT 1 FROM riwayat_poin r WHERE r.id_jobdesk = j.id_jobdesk AND r.id_user = p.id_user);

COMMIT;
