<?php

class PresensiModel
{
    private PDO $conn;
    private string $table_name = 'presensi';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    // Cek apakah sesi presensi sedang berada pada jadwal/jam yang ditentukan
    public function cekWaktuPresensi(array $sesi): array
    {
        if (function_exists('isProkerTerkunci') && isProkerTerkunci($sesi)) {
            return [
                'bisa'   => false,
                'status' => 'proker_berakhir',
                'alasan' => 'Proker Sudah Berakhir / Terkunci',
            ];
        }
        if (($sesi['status_detail'] ?? '') === 'Belum Dilengkapi') {
            return [
                'bisa'   => false,
                'status' => 'belum_dilengkapi',
                'alasan' => 'Jadwal Belum Diatur Koordinator',
            ];
        }
        if (($sesi['status_sesi'] ?? '') !== 'Dibuka') {
            return [
                'bisa'   => false,
                'status' => 'ditutup',
                'alasan' => 'Sesi Presensi Ditutup',
            ];
        }

        $tgl        = trim((string) ($sesi['tanggal'] ?? ''));
        $jamMulai   = trim((string) ($sesi['jam_mulai'] ?? ''));
        $jamSelesai = trim((string) ($sesi['jam_selesai'] ?? ''));

        if ($tgl !== '') {
            $today = date('Y-m-d');
            if ($tgl < $today) {
                $labelTgl = function_exists('formatTanggal') ? formatTanggal($tgl) : $tgl;
                return [
                    'bisa'   => false,
                    'status' => 'berakhir',
                    'alasan' => 'Kegiatan Telah Berakhir (' . $labelTgl . ')',
                ];
            }

            $now = time();
            if ($jamMulai !== '') {
                $tsMulai = strtotime($tgl . ' ' . $jamMulai);
                if ($tsMulai !== false && $now < $tsMulai) {
                    $labelMulai = function_exists('formatTanggal')
                        ? formatTanggal($tgl) . ' • ' . formatJam($jamMulai)
                        : $tgl . ' ' . $jamMulai;
                    return [
                        'bisa'   => false,
                        'status' => 'belum_mulai',
                        'alasan' => 'Presensi Belum Dibuka (Mulai ' . $labelMulai . ')',
                    ];
                }
            } elseif ($tgl > $today) {
                $labelTgl = function_exists('formatTanggal') ? formatTanggal($tgl) : $tgl;
                return [
                    'bisa'   => false,
                    'status' => 'belum_mulai',
                    'alasan' => 'Presensi Belum Dibuka (' . $labelTgl . ')',
                ];
            }

            if ($jamSelesai !== '') {
                $tsSelesai = strtotime($tgl . ' ' . $jamSelesai);
                if ($tsSelesai !== false && $now > $tsSelesai) {
                    $labelSelesai = function_exists('formatJam') ? formatJam($jamSelesai) : $jamSelesai;
                    return [
                        'bisa'   => false,
                        'status' => 'berakhir',
                        'alasan' => 'Waktu Presensi Berakhir (' . $labelSelesai . ')',
                    ];
                }
            }
        }

        return ['bisa' => true, 'status' => 'dibuka', 'alasan' => ''];
    }

    public function getKegiatanUser(int $userId, int $prokerId = 0, string $jenisFilter = '', string $statusFilter = ''): array
    {
        $sql = "SELECT k.*, p.nama_proker, p.status_proker, p.tanggal_selesai, pp.jabatan AS jabatan_di_proker,
                    d_user.nama_divisi AS nama_divisi_user,
                    d_keg.nama_divisi AS nama_divisi_kegiatan,
                    pr.id_presensi, pr.waktu_presensi, pr.foto_selfie,
                    pr.status_validasi, pr.catatan_penolakan
                FROM sesi_presensi k
                JOIN proker p ON k.id_proker = p.id_proker
                JOIN panitia_proker pp ON pp.id_proker = p.id_proker AND pp.id_user = :id_user1
                LEFT JOIN divisi d_user ON pp.id_divisi = d_user.id_divisi
                LEFT JOIN divisi d_keg ON k.id_divisi = d_keg.id_divisi
                LEFT JOIN presensi pr ON pr.id_kegiatan = k.id_kegiatan AND pr.id_user = :id_user2
                WHERE (k.id_divisi IS NULL OR k.id_divisi = pp.id_divisi)";

        $params = [
            'id_user1' => $userId,
            'id_user2' => $userId,
        ];

        if ($prokerId > 0) {
            $sql .= " AND k.id_proker = :id_proker";
            $params['id_proker'] = $prokerId;
        }

        if (in_array($jenisFilter, ['Rapat', 'Hari-H'], true)) {
            $sql .= " AND k.jenis_kegiatan = :jenis";
            $params['jenis'] = $jenisFilter;
        }

        $sql .= " ORDER BY CASE WHEN k.status_sesi = 'Dibuka' THEN 0 ELSE 1 END, k.tanggal DESC NULLS LAST, k.id_kegiatan ASC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        $semuaSesi = $stmt->fetchAll();

        $hasil = [];
        foreach ($semuaSesi as $item) {
            $statusKartu = 'Belum Presensi';
            if (!empty($item['status_validasi'])) {
                $statusKartu = $item['status_validasi'];
            } elseif ($item['status_sesi'] === 'Ditutup') {
                $statusKartu = 'Ditutup';
            }
            $item['status_kartu'] = $statusKartu;

            if ($statusFilter !== '' && $statusFilter !== $statusKartu) {
                continue;
            }
            $hasil[] = $item;
        }

        return $hasil;
    }

    public function simpanSelfie(int $idKegiatan, int $userId, string $namaFileFoto, array $metadata = []): bool
    {
        $metaJson = json_encode(array_merge([
            'ip'         => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser',
            'timestamp'  => date('Y-m-d H:i:s'),
        ], $metadata));

        $stmtCek = $this->conn->prepare("SELECT id_presensi, status_validasi FROM {$this->table_name} WHERE id_kegiatan = :k AND id_user = :u LIMIT 1");
        $stmtCek->execute(['k' => $idKegiatan, 'u' => $userId]);
        $existing = $stmtCek->fetch();

        if ($existing) {
            if ($existing['status_validasi'] === 'Ditolak') {
                $stmtUpd = $this->conn->prepare(
                    "UPDATE {$this->table_name}
                    SET foto_selfie = :foto,
                        metadata = :meta::jsonb,
                        waktu_presensi = CURRENT_TIMESTAMP,
                        status_validasi = 'Menunggu',
                        catatan_penolakan = NULL
                    WHERE id_presensi = :id"
                );
                return $stmtUpd->execute([
                    'foto' => $namaFileFoto,
                    'meta' => $metaJson,
                    'id'   => (int) $existing['id_presensi'],
                ]);
            }
            return false;
        }

        $sql = "INSERT INTO {$this->table_name} (id_kegiatan, id_user, foto_selfie, metadata, status_validasi)
                VALUES (:k, :u, :foto, :meta::jsonb, 'Menunggu')";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            'k'    => $idKegiatan,
            'u'    => $userId,
            'foto' => $namaFileFoto,
            'meta' => $metaJson,
        ]);
    }

    public function getAntreanKoordinator(int $idProker, int $idDivisi, int $idKegiatan = 0): array
    {
        $sql = "SELECT pr.*, u.nama AS nama_anggota, u.nim,
                    k.nama_kegiatan, k.bobot_poin, k.tanggal, k.jam_mulai, k.jam_selesai,
                    d.nama_divisi
                FROM {$this->table_name} pr
                JOIN users u ON pr.id_user = u.id_user
                JOIN sesi_presensi k ON pr.id_kegiatan = k.id_kegiatan
                JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = u.id_user
                LEFT JOIN divisi d ON pp.id_divisi = d.id_divisi
                WHERE k.id_proker = :id_proker
                    AND pp.id_divisi = :id_divisi
                    AND pp.jabatan = 'Anggota'";
        $params = ['id_proker' => $idProker, 'id_divisi' => $idDivisi];
        if ($idKegiatan > 0) {
            $sql .= " AND k.id_kegiatan = :id_kegiatan";
            $params['id_kegiatan'] = $idKegiatan;
        }
        $sql .= " ORDER BY CASE WHEN pr.status_validasi = 'Menunggu' THEN 0 WHEN pr.status_validasi IN ('Disetujui', 'Sah') THEN 1 ELSE 2 END,
                         pr.waktu_presensi DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getAntreanAdmin(int $idProker = 0, int $idKegiatan = 0): array
    {
        $sql = "SELECT pr.*, u.nama AS nama_koordinator, u.nim,
                    k.nama_kegiatan, k.bobot_poin, k.tanggal, k.jam_mulai, k.jam_selesai,
                    d.nama_divisi,
                    p.nama_proker
                FROM {$this->table_name} pr
                JOIN users u ON pr.id_user = u.id_user
                JOIN sesi_presensi k ON pr.id_kegiatan = k.id_kegiatan
                JOIN proker p ON k.id_proker = p.id_proker
                JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = u.id_user
                LEFT JOIN divisi d ON pp.id_divisi = d.id_divisi
                WHERE pp.jabatan = 'Koordinator'";

        $params = [];
        if ($idProker > 0) {
            $sql .= " AND k.id_proker = :id_proker";
            $params['id_proker'] = $idProker;
        }
        if ($idKegiatan > 0) {
            $sql .= " AND k.id_kegiatan = :id_kegiatan";
            $params['id_kegiatan'] = $idKegiatan;
        }

        $sql .= " ORDER BY CASE WHEN pr.status_validasi = 'Menunggu' THEN 0 WHEN pr.status_validasi IN ('Disetujui', 'Sah') THEN 1 ELSE 2 END,
                        pr.waktu_presensi DESC";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRingkasanProkerValidasi(bool $isAdmin, int $userId, string $keyword = ''): array
    {
        $keyword = trim($keyword);
        $params  = [];

        if ($isAdmin) {
            $sql = "SELECT p.id_proker, p.nama_proker, p.periode, p.status_proker,
                        p.tanggal_mulai, p.tanggal_selesai, p.deskripsi,
                        COUNT(DISTINCT k.id_kegiatan) AS total_sesi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' THEN pr.id_presensi END) AS total_presensi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi IN ('Disetujui', 'Sah') THEN pr.id_presensi END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi = 'Ditolak' THEN pr.id_presensi END) AS ditolak
                    FROM proker p
                    LEFT JOIN sesi_presensi k ON k.id_proker = p.id_proker
                    LEFT JOIN presensi pr ON pr.id_kegiatan = k.id_kegiatan
                    LEFT JOIN panitia_proker pp ON pp.id_proker = p.id_proker AND pp.id_user = pr.id_user
                    WHERE p.status_proker <> 'Nonaktif'";
            if ($keyword !== '') {
                $sql .= " AND (p.nama_proker ILIKE :q1 OR p.periode ILIKE :q2)";
                $params['q1'] = '%' . $keyword . '%';
                $params['q2'] = '%' . $keyword . '%';
            }
            $sql .= " GROUP BY p.id_proker
                      ORDER BY (COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) > 0) DESC,
                               CASE WHEN p.status_proker = 'Berjalan' THEN 0 WHEN p.status_proker = 'Perencanaan' THEN 1 ELSE 2 END,
                               p.id_proker DESC";
        } else {
            $sql = "SELECT p.id_proker, p.nama_proker, p.periode, p.status_proker,
                        p.tanggal_mulai, p.tanggal_selesai, p.deskripsi,
                        pp_koor.id_divisi AS id_divisi_koor,
                        d_koor.nama_divisi AS nama_divisi_koor,
                        COUNT(DISTINCT k.id_kegiatan) AS total_sesi,
                        COUNT(DISTINCT CASE WHEN pp_ang.jabatan = 'Anggota' AND pp_ang.id_divisi = pp_koor.id_divisi THEN pr.id_presensi END) AS total_presensi,
                        COUNT(DISTINCT CASE WHEN pp_ang.jabatan = 'Anggota' AND pp_ang.id_divisi = pp_koor.id_divisi AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN pp_ang.jabatan = 'Anggota' AND pp_ang.id_divisi = pp_koor.id_divisi AND pr.status_validasi IN ('Disetujui', 'Sah') THEN pr.id_presensi END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN pp_ang.jabatan = 'Anggota' AND pp_ang.id_divisi = pp_koor.id_divisi AND pr.status_validasi = 'Ditolak' THEN pr.id_presensi END) AS ditolak
                    FROM panitia_proker pp_koor
                    JOIN proker p ON p.id_proker = pp_koor.id_proker
                    LEFT JOIN divisi d_koor ON d_koor.id_divisi = pp_koor.id_divisi
                    LEFT JOIN sesi_presensi k ON k.id_proker = p.id_proker AND (k.id_divisi IS NULL OR k.id_divisi = pp_koor.id_divisi)
                    LEFT JOIN presensi pr ON pr.id_kegiatan = k.id_kegiatan
                    LEFT JOIN panitia_proker pp_ang ON pp_ang.id_proker = p.id_proker AND pp_ang.id_user = pr.id_user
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
                      ORDER BY (COUNT(DISTINCT CASE WHEN pp_ang.jabatan = 'Anggota' AND pp_ang.id_divisi = pp_koor.id_divisi AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) > 0) DESC,
                               CASE WHEN p.status_proker = 'Berjalan' THEN 0 WHEN p.status_proker = 'Perencanaan' THEN 1 ELSE 2 END,
                               p.id_proker DESC";
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getRingkasanSesiValidasi(int $idProker, bool $isAdmin, int $idDivisiKoor = 0, string $keyword = '', string $tanggal = ''): array
    {
        $keyword = trim($keyword);
        $tanggal = trim($tanggal);
        $params  = ['id_proker' => $idProker];

        $extraWhere = '';
        if ($keyword !== '') {
            $extraWhere .= " AND k.nama_kegiatan ILIKE :q_sesi";
            $params['q_sesi'] = '%' . $keyword . '%';
        }
        if ($tanggal !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $extraWhere .= " AND k.tanggal = :tgl_sesi";
            $params['tgl_sesi'] = $tanggal;
        }

        if ($isAdmin) {
            $sql = "SELECT k.*, d.nama_divisi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' THEN pr.id_presensi END) AS total_presensi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi IN ('Disetujui', 'Sah') THEN pr.id_presensi END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Koordinator' AND pr.status_validasi = 'Ditolak' THEN pr.id_presensi END) AS ditolak
                    FROM sesi_presensi k
                    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
                    LEFT JOIN presensi pr ON pr.id_kegiatan = k.id_kegiatan
                    LEFT JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = pr.id_user
                    WHERE k.id_proker = :id_proker{$extraWhere}
                    GROUP BY k.id_kegiatan, d.nama_divisi
                    ORDER BY k.tanggal DESC NULLS LAST, k.jam_mulai DESC NULLS LAST, k.id_kegiatan DESC";
        } else {
            $sql = "SELECT k.*, d.nama_divisi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Anggota' AND pp.id_divisi = :id_div1 THEN pr.id_presensi END) AS total_presensi,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Anggota' AND pp.id_divisi = :id_div2 AND pr.status_validasi = 'Menunggu' THEN pr.id_presensi END) AS menunggu,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Anggota' AND pp.id_divisi = :id_div3 AND pr.status_validasi IN ('Disetujui', 'Sah') THEN pr.id_presensi END) AS disetujui,
                        COUNT(DISTINCT CASE WHEN pp.jabatan = 'Anggota' AND pp.id_divisi = :id_div4 AND pr.status_validasi = 'Ditolak' THEN pr.id_presensi END) AS ditolak
                    FROM sesi_presensi k
                    LEFT JOIN divisi d ON k.id_divisi = d.id_divisi
                    LEFT JOIN presensi pr ON pr.id_kegiatan = k.id_kegiatan
                    LEFT JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = pr.id_user
                    WHERE k.id_proker = :id_proker
                      AND (k.id_divisi IS NULL OR k.id_divisi = :id_div5){$extraWhere}
                    GROUP BY k.id_kegiatan, d.nama_divisi
                    ORDER BY k.tanggal DESC NULLS LAST, k.jam_mulai DESC NULLS LAST, k.id_kegiatan DESC";
            $params['id_div1'] = $idDivisiKoor;
            $params['id_div2'] = $idDivisiKoor;
            $params['id_div3'] = $idDivisiKoor;
            $params['id_div4'] = $idDivisiKoor;
            $params['id_div5'] = $idDivisiKoor;
        }

        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getDetailPresensi(int $idPresensi): ?array
    {
        $sql = "SELECT pr.*, u.nama, u.nim, k.nama_kegiatan, k.bobot_poin, k.tanggal, k.jam_mulai, k.jam_selesai,
                    k.id_proker, p.nama_proker, d.nama_divisi
                FROM {$this->table_name} pr
                JOIN users u ON pr.id_user = u.id_user
                JOIN sesi_presensi k ON pr.id_kegiatan = k.id_kegiatan
                JOIN proker p ON k.id_proker = p.id_proker
                LEFT JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = u.id_user
                LEFT JOIN divisi d ON pp.id_divisi = d.id_divisi
                WHERE pr.id_presensi = :id LIMIT 1";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['id' => $idPresensi]);
        $res = $stmt->fetch();
        return $res ?: null;
    }

    public function validasiPresensi(int $idPresensi, string $statusValidasi, ?string $catatan, int $idValidator): bool
    {
        try {
            $stmt = $this->conn->prepare("CALL sp_validasi_presensi(:id, :status, :catatan, :validator)");
            return $stmt->execute([
                'id'        => $idPresensi,
                'status'    => $statusValidasi,
                'catatan'   => $catatan,
                'validator' => $idValidator,
            ]);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function validasiPresensiACID(int $idPresensi, string $statusValidasi, ?string $catatan, int $idValidator): bool
    {
        return $this->validasiPresensi($idPresensi, $statusValidasi, $catatan, $idValidator);
    }

    public function getDashboardSummary(): array
    {
        $stmt = $this->conn->query("SELECT * FROM mv_dashboard_summary");
        return $stmt->fetch() ?: [];
    }

    public function refreshDashboardSummary(): bool
    {
        return (bool) $this->conn->exec("REFRESH MATERIALIZED VIEW mv_dashboard_summary");
    }

    public function getLeaderboard(int $limit = 10): array
    {
        $stmt = $this->conn->prepare("SELECT * FROM v_leaderboard ORDER BY total_poin DESC NULLS LAST, nama ASC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        $rank = 1;
        foreach ($rows as &$r) {
            $r['ranking']    = $rank++;
            $r['total_poin'] = (int) ($r['total_poin'] ?? 0);
        }
        unset($r);

        return $rows;
    }

    public function getStatistikUser(int $userId): array
    {
        $stmt = $this->conn->prepare(
            "SELECT 
                COALESCE((SELECT SUM(poin) FROM riwayat_poin WHERE id_user = :u1), 0) AS total_poin,
                COUNT(CASE WHEN status_validasi = 'Disetujui' THEN 1 END) AS total_hadir,
                COUNT(CASE WHEN status_validasi = 'Menunggu' THEN 1 END) AS total_menunggu
            FROM {$this->table_name} WHERE id_user = :u2"
        );
        $stmt->execute(['u1' => $userId, 'u2' => $userId]);
        $row = $stmt->fetch();
        return [
            'total_poin'     => (int) ($row['total_poin'] ?? 0),
            'total_hadir'    => (int) ($row['total_hadir'] ?? 0),
            'total_menunggu' => (int) ($row['total_menunggu'] ?? 0),
        ];
    }

    public function getAntreanCount(string $role, int $userId): int
    {
        if ($role === 'koordinator') {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} pr
                JOIN sesi_presensi k ON pr.id_kegiatan = k.id_kegiatan
                JOIN panitia_proker pp_koor ON pp_koor.id_proker = k.id_proker AND pp_koor.id_user = :u AND pp_koor.jabatan = 'Koordinator'
                JOIN panitia_proker pp_ang ON pp_ang.id_proker = k.id_proker AND pp_ang.id_user = pr.id_user AND pp_ang.id_divisi = pp_koor.id_divisi
                WHERE pr.status_validasi = 'Menunggu' AND pp_ang.jabatan = 'Anggota'"
            );
            $stmt->execute(['u' => $userId]);
            return (int) $stmt->fetchColumn();
        } elseif (in_array($role, ['admin', 'super_admin'], true)) {
            $stmt = $this->conn->prepare(
                "SELECT COUNT(*) FROM {$this->table_name} pr
                JOIN sesi_presensi k ON pr.id_kegiatan = k.id_kegiatan
                JOIN panitia_proker pp ON pp.id_proker = k.id_proker AND pp.id_user = pr.id_user
                WHERE pr.status_validasi = 'Menunggu' AND pp.jabatan = 'Koordinator'"
            );
            $stmt->execute();
            return (int) $stmt->fetchColumn();
        }
        return 0;
    }
}

