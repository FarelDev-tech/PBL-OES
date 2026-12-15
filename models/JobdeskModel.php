<?php

class JobdeskModel
{
    public const STATUS = ['To Do', 'In Progress', 'Review', 'Done', 'Closed'];

    private PDO $conn;

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // Daftar jobdesk proker + penerima (JSON).
    // $idUser > 0 => hanya tugas milik user; $idDivisi > 0 => hanya satu divisi;
    // $urut 'terbaru' => terakhir diedit di atas (tampilan Umum), selain itu urut tenggat.
    public function getByProker(int $idProker, int $idUser = 0, int $idDivisi = 0, string $urut = 'terbaru'): array
    {
        $sql = "SELECT j.*, d.nama_divisi,
                    COALESCE(json_agg(json_build_object('id_user', u.id_user, 'nama', u.nama) ORDER BY u.nama)
                             FILTER (WHERE u.id_user IS NOT NULL), '[]') AS penerima
                FROM jobdesk j
                LEFT JOIN divisi d ON j.id_divisi = d.id_divisi
                LEFT JOIN jobdesk_anggota ja ON ja.id_jobdesk = j.id_jobdesk
                LEFT JOIN users u ON u.id_user = ja.id_user
                WHERE j.id_proker = :p";
        $params = ['p' => $idProker];
        if ($idUser > 0) {
            $sql .= " AND EXISTS (SELECT 1 FROM jobdesk_anggota x WHERE x.id_jobdesk = j.id_jobdesk AND x.id_user = :u)";
            $params['u'] = $idUser;
        }
        if ($idDivisi > 0) {
            $sql .= " AND j.id_divisi = :d";
            $params['d'] = $idDivisi;
        }
        $sql .= " GROUP BY j.id_jobdesk, d.nama_divisi";
        $sql .= ($urut === 'terbaru')
            ? " ORDER BY j.updated_at DESC, j.id_jobdesk DESC"
            : " ORDER BY (j.status_kanban = 'Closed'), j.deadline ASC NULLS LAST, j.id_jobdesk ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['penerima'] = json_decode($r['penerima'], true) ?: [];
        }
        return $rows;
    }

    // Divisi yang sudah punya jobdesk (untuk chip filter) beserta jumlahnya
    public function getDivisiBerjobdesk(int $idProker): array
    {
        $stmt = $this->conn->prepare(
            "SELECT d.id_divisi, d.nama_divisi, COUNT(j.id_jobdesk) AS total
             FROM jobdesk j JOIN divisi d ON j.id_divisi = d.id_divisi
             WHERE j.id_proker = :p
             GROUP BY d.id_divisi, d.nama_divisi
             ORDER BY d.id_divisi ASC"
        );
        $stmt->execute(['p' => $idProker]);
        return $stmt->fetchAll();
    }

    public function countByProker(int $idProker): int
    {
        $stmt = $this->conn->prepare("SELECT COUNT(*) FROM jobdesk WHERE id_proker = :p");
        $stmt->execute(['p' => $idProker]);
        return (int) $stmt->fetchColumn();
    }

    // Calon penerima: koordinator + anggota divisi, bukan akun Admin/Super Admin
    public function getCalonPenerima(int $idProker, int $idDivisi): array
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id_user, u.nama, pp.jabatan, pp.id_divisi
             FROM panitia_proker pp JOIN users u ON u.id_user = pp.id_user
             WHERE pp.id_proker = :p AND pp.id_divisi = :d
               AND u.role NOT IN ('admin', 'super_admin')
             ORDER BY (pp.jabatan = 'Koordinator') DESC, u.nama ASC"
        );
        $stmt->execute(['p' => $idProker, 'd' => $idDivisi]);
        return $stmt->fetchAll();
    }

    // Calon penerima seluruh divisi proker (koordinator + anggota, bukan Admin/Super Admin)
    public function getCalonPenerimaProker(int $idProker): array
    {
        $stmt = $this->conn->prepare(
            "SELECT u.id_user, u.nama, pp.jabatan, pp.id_divisi
             FROM panitia_proker pp JOIN users u ON u.id_user = pp.id_user
             WHERE pp.id_proker = :p AND pp.id_divisi IS NOT NULL
               AND u.role NOT IN ('admin', 'super_admin')
             ORDER BY pp.id_divisi, (pp.jabatan = 'Koordinator') DESC, u.nama ASC"
        );
        $stmt->execute(['p' => $idProker]);
        return $stmt->fetchAll();
    }

    public function getById(int $idJobdesk): ?array
    {
        $stmt = $this->conn->prepare("SELECT * FROM jobdesk WHERE id_jobdesk = :id LIMIT 1");
        $stmt->execute(['id' => $idJobdesk]);
        return $stmt->fetch() ?: null;
    }

    // Hanya panitia divisi tsb yang bukan Admin/Super Admin yang lolos.
    public function filterPenerima(int $idProker, int $idDivisi, array $userIds): array
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds))));
        if (!$userIds || $idDivisi <= 0) {
            return [];
        }
        $in  = implode(',', array_fill(0, count($userIds), '?'));
        $stmt = $this->conn->prepare(
            "SELECT pp.id_user FROM panitia_proker pp JOIN users u ON u.id_user = pp.id_user
             WHERE pp.id_proker = ? AND pp.id_divisi = ? AND u.role NOT IN ('admin', 'super_admin')
               AND pp.id_user IN ($in)"
        );
        $stmt->execute(array_merge([$idProker, $idDivisi], $userIds));
        return array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }

    // Dibuat Admin: tanpa penerima (penerima diatur Koordinator)
    public function create(array $data): int
    {
        $stmt = $this->conn->prepare(
            "INSERT INTO jobdesk (id_proker, id_divisi, judul, deskripsi, deadline, bobot_poin, dibuat_oleh)
             VALUES (:p, :div, :judul, :desk, :dl, :poin, :by)
             RETURNING id_jobdesk"
        );
        $stmt->execute([
            'p'     => $data['id_proker'],
            'div'   => $data['id_divisi'],
            'judul' => $data['judul'],
            'desk'  => $data['deskripsi'],
            'dl'    => $data['deadline'],
            'poin'  => $data['bobot_poin'],
            'by'    => $data['dibuat_oleh'],
        ]);
        return (int) $stmt->fetchColumn();
    }

    // Edit jobdesk. $userIds null (Admin) => penerima tetap, hanya yang di luar divisi baru dilepas;
    // array (Koordinator) => penerima diganti sesuai pilihan.
    public function update(int $idJobdesk, array $data, ?array $userIds = null): void
    {
        $this->conn->beginTransaction();
        try {
            $this->conn->prepare(
                "UPDATE jobdesk
                 SET id_divisi = :div, judul = :judul, deskripsi = :desk, deadline = :dl,
                     bobot_poin = :poin, updated_at = CURRENT_TIMESTAMP
                 WHERE id_jobdesk = :id"
            )->execute([
                'div'   => $data['id_divisi'],
                'judul' => $data['judul'],
                'desk'  => $data['deskripsi'],
                'dl'    => $data['deadline'],
                'poin'  => $data['bobot_poin'],
                'id'    => $idJobdesk,
            ]);
            $this->conn->prepare(
                "DELETE FROM jobdesk_anggota ja WHERE ja.id_jobdesk = :id
                 AND NOT EXISTS (SELECT 1 FROM panitia_proker pp
                                 WHERE pp.id_user = ja.id_user AND pp.id_divisi = :div)"
            )->execute(['id' => $idJobdesk, 'div' => $data['id_divisi']]);
            if ($userIds !== null) {
                $this->conn->prepare("DELETE FROM jobdesk_anggota WHERE id_jobdesk = :id")->execute(['id' => $idJobdesk]);
                $ins = $this->conn->prepare("INSERT INTO jobdesk_anggota (id_jobdesk, id_user) VALUES (:j, :u)");
                foreach ($userIds as $uid) {
                    $ins->execute(['j' => $idJobdesk, 'u' => (int) $uid]);
                }
            }
            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    public function delete(int $idJobdesk): bool
    {
        $stmt = $this->conn->prepare("DELETE FROM jobdesk WHERE id_jobdesk = :id");
        return $stmt->execute(['id' => $idJobdesk]);
    }

    // ─── KANBAN JOBDESK ───────────────────────────────────────────────────────

    /**
     * Kanban "Jobdesk Saya" — sumber data berbeda tergantung role:
     *
     * ANGGOTA  ($idDivisiKoor = 0):
     *   → Jobdesk yang di-assign coordinator ke mereka (ada di jobdesk_anggota).
     *
     * KOORDINATOR ($idDivisiKoor > 0):
     *   → Semua jobdesk divisi mereka yang BELUM punya penerima anggota
     *     (alias: jobdesk yang dibuat admin, belum di-assign ke siapapun).
     *   → Ini yang koordinator "pegang" dan kelola statusnya sendiri.
     *
     * Catatan: Jobdesk yang sudah punya penerima anggota adalah tanggung jawab anggota,
     * bukan lagi kanban koordinator.
     */
    public function getKanbanByUser(int $idUser, int $idProker = 0, int $idDivisiKoor = 0): array
    {
        if ($idDivisiKoor > 0) {
            // ── KOORDINATOR:
            //    1. Jobdesk yang secara eksplisit ditugaskan ke dirinya (jobdesk_anggota), ATAU
            //    2. Jobdesk divisinya dari Admin yang belum ditugaskan ke Anggota
            $sql = "SELECT j.*, d.nama_divisi, p.nama_proker,
                           COALESCE(json_agg(json_build_object('id_user', u.id_user, 'nama', u.nama) ORDER BY u.nama)
                                    FILTER (WHERE u.id_user IS NOT NULL), '[]') AS penerima
                    FROM jobdesk j
                    LEFT JOIN divisi d ON j.id_divisi = d.id_divisi
                    LEFT JOIN proker p ON j.id_proker = p.id_proker
                    LEFT JOIN jobdesk_anggota ja ON ja.id_jobdesk = j.id_jobdesk
                    LEFT JOIN users u ON u.id_user = ja.id_user
                    WHERE (
                        EXISTS (
                            SELECT 1 FROM jobdesk_anggota ja_me
                            WHERE ja_me.id_jobdesk = j.id_jobdesk AND ja_me.id_user = :uid
                        )
                        OR (
                            j.id_divisi = :div
                            AND NOT EXISTS (
                                SELECT 1 FROM jobdesk_anggota ja_ang
                                JOIN panitia_proker pp ON pp.id_user = ja_ang.id_user AND pp.id_proker = j.id_proker
                                WHERE ja_ang.id_jobdesk = j.id_jobdesk AND pp.jabatan = 'Anggota'
                            )
                        )
                    )";
            $params = ['uid' => $idUser, 'div' => $idDivisiKoor];
            if ($idProker > 0) {
                $sql .= " AND j.id_proker = :p";
                $params['p'] = $idProker;
            }
            $sql .= " GROUP BY j.id_jobdesk, d.nama_divisi, p.nama_proker
                      ORDER BY j.deadline ASC NULLS LAST, j.id_jobdesk ASC";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();
            foreach ($rows as &$r) {
                $r['penerima'] = json_decode($r['penerima'], true) ?: [];
            }
            return $rows;
        }

        // ── ANGGOTA: jobdesk yang di-assign ke mereka via jobdesk_anggota
        $sql = "SELECT j.*, d.nama_divisi, p.nama_proker,
                       COALESCE(json_agg(json_build_object('id_user', u.id_user, 'nama', u.nama) ORDER BY u.nama)
                                FILTER (WHERE u.id_user IS NOT NULL), '[]') AS penerima
                FROM jobdesk j
                JOIN jobdesk_anggota ja2 ON ja2.id_jobdesk = j.id_jobdesk AND ja2.id_user = :uid
                LEFT JOIN divisi d ON j.id_divisi = d.id_divisi
                LEFT JOIN proker p ON j.id_proker = p.id_proker
                LEFT JOIN jobdesk_anggota ja ON ja.id_jobdesk = j.id_jobdesk
                LEFT JOIN users u ON u.id_user = ja.id_user";
        $params = ['uid' => $idUser];
        if ($idProker > 0) {
            $sql .= " WHERE j.id_proker = :p";
            $params['p'] = $idProker;
        }
        $sql .= " GROUP BY j.id_jobdesk, d.nama_divisi, p.nama_proker
                  ORDER BY j.deadline ASC NULLS LAST, j.id_jobdesk ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['penerima'] = json_decode($r['penerima'], true) ?: [];
        }
        return $rows;
    }

    // Legacy alias (kompatibilitas)
    public function getByUser(int $idUser, int $idProker = 0): array
    {
        return $this->getKanbanByUser($idUser, $idProker, 0);
    }

    // Pindah status Kanban
    public function pindahKolom(int $idJobdesk, string $statusBaru): bool
    {
        $valid = ['To Do', 'In Progress', 'Done', 'Review'];
        if (!in_array($statusBaru, $valid, true)) {
            return false;
        }
        $stmt = $this->conn->prepare(
            "UPDATE jobdesk
             SET status_kanban = :s, updated_at = CURRENT_TIMESTAMP
             WHERE id_jobdesk = :id AND status_kanban <> 'Closed'"
        );
        return $stmt->execute(['s' => $statusBaru, 'id' => $idJobdesk]);
    }

    // Ambil riwayat progress untuk daftar id_jobdesk (dikelompokkan per id_jobdesk)
    public function getProgressMap(array $jobdeskIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $jobdeskIds))));
        if (empty($ids)) {
            return [];
        }
        $in   = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->conn->prepare(
            "SELECT jp.*, u.nama AS nama_user
             FROM jobdesk_progress jp
             LEFT JOIN users u ON u.id_user = jp.id_user
             WHERE jp.id_jobdesk IN ($in)
             ORDER BY jp.created_at DESC, jp.id_progress DESC"
        );
        $stmt->execute($ids);
        $rows = $stmt->fetchAll();

        $map = [];
        foreach ($rows as $r) {
            $r['links'] = json_decode($r['links'] ?? '[]', true) ?: [];
            $r['files'] = json_decode($r['files'] ?? '[]', true) ?: [];
            $jid = (int) $r['id_jobdesk'];
            $map[$jid][] = $r;
        }
        return $map;
    }

    // Cek apakah jobdesk sudah memiliki minimal 1 bukti (file atau link) di riwayat progress
    public function hasBuktiProgress(int $idJobdesk): bool
    {
        $stmt = $this->conn->prepare(
            "SELECT EXISTS (
                SELECT 1 FROM jobdesk_progress
                WHERE id_jobdesk = :id
                  AND (jsonb_array_length(links) > 0 OR jsonb_array_length(files) > 0)
            )"
        );
        $stmt->execute(['id' => $idJobdesk]);
        return (bool) $stmt->fetchColumn();
    }

    // Simpan laporan progress baru (opsional persentase, multi-link, multi-file)
    public function tambahProgress(
        int $idJobdesk,
        int $idUser,
        string $catatan,
        ?int $persentase,
        array $links,
        array $files,
        bool $isReviewSubmit = false
    ): int {
        $this->conn->beginTransaction();
        try {
            $stmt = $this->conn->prepare(
                "INSERT INTO jobdesk_progress
                    (id_jobdesk, id_user, catatan, persentase, links, files, is_review_submit)
                 VALUES
                    (:j, :u, :catatan, :persen, :links::jsonb, :files::jsonb, :rev)
                 RETURNING id_progress"
            );
            $stmt->execute([
                'j'       => $idJobdesk,
                'u'       => $idUser,
                'catatan' => $catatan,
                'persen'  => $persentase,
                'links'   => json_encode(array_values($links)),
                'files'   => json_encode(array_values($files)),
                'rev'     => $isReviewSubmit ? 'true' : 'false',
            ]);
            $idProgress = (int) $stmt->fetchColumn();

            if ($persentase !== null) {
                $this->conn->prepare(
                    "UPDATE jobdesk SET persentase = :p, updated_at = CURRENT_TIMESTAMP WHERE id_jobdesk = :id"
                )->execute(['p' => $persentase, 'id' => $idJobdesk]);
            } else {
                $this->conn->prepare(
                    "UPDATE jobdesk SET updated_at = CURRENT_TIMESTAMP WHERE id_jobdesk = :id"
                )->execute(['id' => $idJobdesk]);
            }

            $this->conn->commit();
            return $idProgress;
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }
    }

    // ─── VALIDASI JOBDESK ─────────────────────────────────────────────────────

    /**
     * Antrean validasi KOORDINATOR:
     * Jobdesk divisinya yang dikerjakan ANGGOTA tanpa keterlibatan Koordinator di jobdesk_anggota.
     * (Jika Koordinator ikut mengerjakan, yang memvalidasi adalah Admin.)
     */
    public function getAntreanKoordinator(int $idProker, int $idDivisi): array
    {
        $stmt = $this->conn->prepare(
            "SELECT j.id_jobdesk, j.judul, j.deskripsi, j.deadline, j.bobot_poin,
                    j.status_kanban, j.status_validasi, j.catatan_validasi,
                    j.updated_at, d.nama_divisi,
                    COALESCE(json_agg(json_build_object('id_user', u.id_user, 'nama', u.nama) ORDER BY u.nama)
                             FILTER (WHERE u.id_user IS NOT NULL), '[]') AS penerima
             FROM jobdesk j
             LEFT JOIN divisi d ON j.id_divisi = d.id_divisi
             LEFT JOIN jobdesk_anggota ja ON ja.id_jobdesk = j.id_jobdesk
             LEFT JOIN users u ON u.id_user = ja.id_user
             WHERE j.id_proker = :p AND j.id_divisi = :d
               AND EXISTS (
                   SELECT 1 FROM jobdesk_anggota ja2
                   JOIN panitia_proker pp ON pp.id_user = ja2.id_user AND pp.id_proker = j.id_proker
                   WHERE ja2.id_jobdesk = j.id_jobdesk AND pp.jabatan = 'Anggota'
               )
               AND NOT EXISTS (
                   SELECT 1 FROM jobdesk_anggota ja_k
                   JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                   WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
               )
             GROUP BY j.id_jobdesk, d.nama_divisi
             ORDER BY
                 CASE WHEN j.status_validasi = 'Menunggu' THEN 0
                      WHEN j.status_validasi IS NULL THEN 1
                      WHEN j.status_validasi = 'Disetujui' THEN 2
                      ELSE 3 END,
                 j.deadline ASC NULLS LAST,
                 j.id_jobdesk ASC"
        );
        $stmt->execute(['p' => $idProker, 'd' => $idDivisi]);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['penerima'] = json_decode($r['penerima'], true) ?: [];
        }
        return $rows;
    }

    /**
     * Antrean validasi ADMIN:
     * Jobdesk yang melibatkan Koordinator (ada Koordinator di jobdesk_anggota)
     * ATAU belum punya penerima Anggota sama sekali (dikerjakan Koordinator divisi).
     */
    public function getAntreanAdmin(int $idProker = 0): array
    {
        $sql = "SELECT j.id_jobdesk, j.id_divisi, j.judul, j.deskripsi, j.deadline, j.bobot_poin,
                       j.status_kanban, j.status_validasi, j.catatan_validasi,
                       j.updated_at, d.nama_divisi, p.nama_proker,
                       COALESCE(json_agg(DISTINCT jsonb_build_object('id_user', u.id_user, 'nama', u.nama))
                                FILTER (WHERE u.id_user IS NOT NULL), '[]') AS penerima,
                       MAX(koor.nama) AS nama_koordinator
                FROM jobdesk j
                LEFT JOIN divisi d ON j.id_divisi = d.id_divisi
                LEFT JOIN proker p ON j.id_proker = p.id_proker
                LEFT JOIN jobdesk_anggota ja ON ja.id_jobdesk = j.id_jobdesk
                LEFT JOIN users u ON u.id_user = ja.id_user
                LEFT JOIN panitia_proker pp_koor ON pp_koor.id_proker = j.id_proker
                    AND pp_koor.id_divisi = j.id_divisi AND pp_koor.jabatan = 'Koordinator'
                LEFT JOIN users koor ON koor.id_user = pp_koor.id_user
                WHERE (
                    EXISTS (
                        SELECT 1 FROM jobdesk_anggota ja_k
                        JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                        WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
                    )
                    OR NOT EXISTS (
                        SELECT 1 FROM jobdesk_anggota ja2
                        JOIN panitia_proker pp2 ON pp2.id_user = ja2.id_user AND pp2.id_proker = j.id_proker
                        WHERE ja2.id_jobdesk = j.id_jobdesk AND pp2.jabatan = 'Anggota'
                    )
                )";
        $params = [];
        if ($idProker > 0) {
            $sql .= " AND j.id_proker = :p";
            $params['p'] = $idProker;
        }
        $sql .= " GROUP BY j.id_jobdesk, j.id_divisi, d.nama_divisi, p.nama_proker
                  ORDER BY
                      CASE WHEN j.status_validasi = 'Menunggu' THEN 0
                           WHEN j.status_validasi IS NULL THEN 1
                           WHEN j.status_validasi = 'Disetujui' THEN 2
                           ELSE 3 END,
                      j.deadline ASC NULLS LAST,
                      j.id_jobdesk ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();
        foreach ($rows as &$r) {
            $r['penerima'] = json_decode($r['penerima'], true) ?: [];
        }
        return $rows;
    }

    /**
     * Ringkasan per Program Kerja untuk Tahap 1 Validasi Jobdesk (Admin & Koordinator).
     * Selaras dengan aturan lingkup validasi getAntreanAdmin / getAntreanKoordinator.
     */
    public function getRingkasanProkerValidasi(bool $isAdmin, int $userId, string $keyword = ''): array
    {
        $keyword = trim($keyword);
        $params  = [];

        if ($isAdmin) {
            $sql = "SELECT p.id_proker, p.nama_proker, p.periode, p.status_proker,
                        p.tanggal_mulai, p.tanggal_selesai, p.deskripsi,
                        COUNT(DISTINCT j.id_jobdesk) AS total_jobdesk,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Menunggu' THEN j.id_jobdesk END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Disetujui' THEN j.id_jobdesk END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Ditolak' THEN j.id_jobdesk END) AS ditolak
                    FROM proker p
                    LEFT JOIN jobdesk j ON j.id_proker = p.id_proker
                      AND (
                          EXISTS (
                              SELECT 1 FROM jobdesk_anggota ja_k
                              JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                              WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
                          )
                          OR NOT EXISTS (
                              SELECT 1 FROM jobdesk_anggota ja2
                              JOIN panitia_proker pp2 ON pp2.id_user = ja2.id_user AND pp2.id_proker = j.id_proker
                              WHERE ja2.id_jobdesk = j.id_jobdesk AND pp2.jabatan = 'Anggota'
                          )
                      )
                    WHERE p.status_proker <> 'Nonaktif'";
            if ($keyword !== '') {
                $sql .= " AND (p.nama_proker ILIKE :q1 OR p.periode ILIKE :q2)";
                $params['q1'] = '%' . $keyword . '%';
                $params['q2'] = '%' . $keyword . '%';
            }
            $sql .= " GROUP BY p.id_proker
                      ORDER BY (COUNT(DISTINCT CASE WHEN j.status_validasi = 'Menunggu' THEN j.id_jobdesk END) > 0) DESC,
                               CASE WHEN p.status_proker = 'Berjalan' THEN 0 WHEN p.status_proker = 'Perencanaan' THEN 1 ELSE 2 END,
                               p.id_proker DESC";
        } else {
            $sql = "SELECT p.id_proker, p.nama_proker, p.periode, p.status_proker,
                        p.tanggal_mulai, p.tanggal_selesai, p.deskripsi,
                        pp_koor.id_divisi AS id_divisi_koor,
                        d_koor.nama_divisi AS nama_divisi_koor,
                        COUNT(DISTINCT j.id_jobdesk) AS total_jobdesk,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Menunggu' THEN j.id_jobdesk END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Disetujui' THEN j.id_jobdesk END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN j.status_validasi = 'Ditolak' THEN j.id_jobdesk END) AS ditolak
                    FROM panitia_proker pp_koor
                    JOIN proker p ON p.id_proker = pp_koor.id_proker
                    LEFT JOIN divisi d_koor ON d_koor.id_divisi = pp_koor.id_divisi
                    LEFT JOIN jobdesk j ON j.id_proker = p.id_proker
                      AND j.id_divisi = pp_koor.id_divisi
                      AND EXISTS (
                          SELECT 1 FROM jobdesk_anggota ja2
                          JOIN panitia_proker pp2 ON pp2.id_user = ja2.id_user AND pp2.id_proker = j.id_proker
                          WHERE ja2.id_jobdesk = j.id_jobdesk AND pp2.jabatan = 'Anggota'
                      )
                      AND NOT EXISTS (
                          SELECT 1 FROM jobdesk_anggota ja_k
                          JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                          WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
                      )
                    WHERE pp_koor.id_user = :uid
                      AND pp_koor.jabatan = 'Koordinator'
                      AND p.status_proker <> 'Nonaktif'";
            $params['uid'] = $userId;
            if ($keyword !== '') {
                $sql .= " AND (p.nama_proker ILIKE :q1 OR p.periode ILIKE :q2)";
                $params['q1'] = '%' . $keyword . '%';
                $params['q2'] = '%' . $keyword . '%';
            }
            $sql .= " GROUP BY p.id_proker, pp_koor.id_divisi, d_koor.nama_divisi
                      ORDER BY (COUNT(DISTINCT CASE WHEN j.status_validasi = 'Menunggu' THEN j.id_jobdesk END) > 0) DESC,
                               CASE WHEN p.status_proker = 'Berjalan' THEN 0 WHEN p.status_proker = 'Perencanaan' THEN 1 ELSE 2 END,
                               p.id_proker DESC";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // Hitung antrean jobdesk status 'Menunggu' per role
    public function getAntreanCount(string $role, int $userId): int
    {
        if ($role === 'koordinator') {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM jobdesk j
                 JOIN panitia_proker pp ON pp.id_proker = j.id_proker
                     AND pp.id_user = :u AND pp.jabatan = 'Koordinator'
                 WHERE j.id_divisi = pp.id_divisi
                   AND j.status_validasi = 'Menunggu'
                   AND EXISTS (
                       SELECT 1 FROM jobdesk_anggota ja
                       JOIN panitia_proker pp2 ON pp2.id_user = ja.id_user AND pp2.id_proker = j.id_proker
                       WHERE ja.id_jobdesk = j.id_jobdesk AND pp2.jabatan = 'Anggota'
                   )
                   AND NOT EXISTS (
                       SELECT 1 FROM jobdesk_anggota ja_k
                       JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                       WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
                   )"
            );
            $stmt->execute(['u' => $userId]);
            return (int) $stmt->fetchColumn();
        } elseif (in_array($role, ['admin', 'super_admin'], true)) {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM jobdesk j
                 WHERE j.status_validasi = 'Menunggu'
                   AND (
                       EXISTS (
                           SELECT 1 FROM jobdesk_anggota ja_k
                           JOIN panitia_proker pp_k ON pp_k.id_user = ja_k.id_user AND pp_k.id_proker = j.id_proker
                           WHERE ja_k.id_jobdesk = j.id_jobdesk AND pp_k.jabatan = 'Koordinator'
                       )
                       OR NOT EXISTS (
                           SELECT 1 FROM jobdesk_anggota ja
                           JOIN panitia_proker pp ON pp.id_user = ja.id_user AND pp.id_proker = j.id_proker
                           WHERE ja.id_jobdesk = j.id_jobdesk AND pp.jabatan = 'Anggota'
                       )
                   )"
            );
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        }
        return 0;
    }

    // Validasi jobdesk: update status, simpan/hapus riwayat_poin secara atomik, & refresh dashboard summary
    public function validasiJobdesk(int $idJobdesk, string $status, ?string $catatan, int $idValidator): bool
    {
        $statusKanban = ($status === 'Disetujui') ? 'Done' : 'In Progress';

        $this->conn->beginTransaction();
        try {
            $stmtLock = $this->conn->prepare(
                "SELECT id_proker, id_divisi, judul, bobot_poin
                 FROM jobdesk
                 WHERE id_jobdesk = :id
                 FOR UPDATE"
            );
            $stmtLock->execute(['id' => $idJobdesk]);
            $job = $stmtLock->fetch();
            if (!$job) {
                $this->conn->rollBack();
                return false;
            }

            $sql = "UPDATE jobdesk
                    SET status_validasi  = :status,
                        catatan_validasi = :catatan,
                        divalidasi_oleh  = :validator,
                        status_kanban    = :kanban,";
            if ($status === 'Disetujui') {
                $sql .= " persentase = 100,";
            }
            $sql .= " updated_at = CURRENT_TIMESTAMP
                    WHERE id_jobdesk = :id";

            $this->conn->prepare($sql)->execute([
                'status'    => $status,
                'catatan'   => $catatan,
                'validator' => $idValidator,
                'kanban'    => $statusKanban,
                'id'        => $idJobdesk,
            ]);

            // Bersihkan poin jobdesk lama terlebih dahulu agar tidak terjadi duplikasi saat tinjau ulang / revisi
            $this->conn->prepare("DELETE FROM riwayat_poin WHERE id_jobdesk = :id")
                ->execute(['id' => $idJobdesk]);

            $bobotPoin = (int) ($job['bobot_poin'] ?? 0);
            if ($status === 'Disetujui' && $bobotPoin > 0) {
                $stmtPenerima = $this->conn->prepare(
                    "SELECT ja.id_user
                     FROM jobdesk_anggota ja
                     JOIN users u ON u.id_user = ja.id_user AND u.role NOT IN ('admin', 'super_admin')
                     WHERE ja.id_jobdesk = :id"
                );
                $stmtPenerima->execute(['id' => $idJobdesk]);
                $penerimaIds = array_map('intval', $stmtPenerima->fetchAll(PDO::FETCH_COLUMN));

                // Jika belum ada penerima eksplisit di jobdesk_anggota, poin diberikan ke Koordinator divisi terkait
                if (empty($penerimaIds) && !empty($job['id_divisi'])) {
                    $stmtKoor = $this->conn->prepare(
                        "SELECT pp.id_user
                         FROM panitia_proker pp
                         JOIN users u ON u.id_user = pp.id_user AND u.role NOT IN ('admin', 'super_admin')
                         WHERE pp.id_proker = :p AND pp.id_divisi = :d AND pp.jabatan = 'Koordinator'"
                    );
                    $stmtKoor->execute([
                        'p' => (int) $job['id_proker'],
                        'd' => (int) $job['id_divisi'],
                    ]);
                    $penerimaIds = array_map('intval', $stmtKoor->fetchAll(PDO::FETCH_COLUMN));
                }

                $penerimaIds = array_values(array_unique(array_filter($penerimaIds)));
                if (!empty($penerimaIds)) {
                    $insPoin = $this->conn->prepare(
                        "INSERT INTO riwayat_poin
                            (id_user, id_proker, id_jobdesk, sumber, kegiatan_atau_task, keterangan, poin, tanggal)
                         VALUES
                            (:u, :p, :j, 'Jobdesk', :task, :ket, :poin, CURRENT_DATE)"
                    );
                    $judul = (string) ($job['judul'] ?? 'Jobdesk');
                    foreach ($penerimaIds as $uid) {
                        $insPoin->execute([
                            'u'    => $uid,
                            'p'    => (int) $job['id_proker'],
                            'j'    => $idJobdesk,
                            'task' => $judul,
                            'ket'  => 'Penyelesaian jobdesk ' . $judul,
                            'poin' => $bobotPoin,
                        ]);
                    }
                }
            }

            $this->conn->commit();
        } catch (Throwable $e) {
            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            throw $e;
        }

        try {
            $this->conn->exec("REFRESH MATERIALIZED VIEW mv_dashboard_summary");
        } catch (Throwable $e) {
            // Abaikan jika materialized view belum tersedia
        }

        return true;
    }
}