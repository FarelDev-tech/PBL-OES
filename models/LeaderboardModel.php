<?php

/**
 * Model Leaderboard OES.
 * Seluruh peringkat dihitung di PostgreSQL (SUM + ROW_NUMBER) dari tabel riwayat_poin,
 * sehingga selalu sinkron dengan poin presensi dan jobdesk yang sudah divalidasi.
 */
class LeaderboardModel
{
    private PDO $conn;
    private string $table_name = 'riwayat_poin';

    public function __construct(PDO $db)
    {
        $this->conn = $db;
    }

    /**
     * Peringkat keseluruhan seluruh anggota aktif (role non-admin).
     * Peran 'koordinator' terdeteksi otomatis bila anggota sedang menjabat
     * Koordinator pada minimal satu program kerja berstatus 'Berjalan'.
     * Peringkat unik berurutan memakai ROW_NUMBER() diurutkan total poin lalu nama.
     */
    public function getPeringkat(): array
    {
        $sql = "
            SELECT
                u.id_user,
                u.nim,
                u.nama,
                CASE
                    WHEN EXISTS (
                        SELECT 1
                        FROM panitia_proker pp
                        JOIN proker p ON p.id_proker = pp.id_proker
                        WHERE pp.id_user = u.id_user
                          AND pp.jabatan = 'Koordinator'
                          AND p.status_proker = 'Berjalan'
                    ) THEN 'koordinator'
                    ELSE u.role
                END AS role,
                COALESCE(SUM(rp.poin), 0)::int                                                        AS total_poin,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Presensi'), 0)::int                  AS poin_presensi,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Jobdesk'), 0)::int                   AS poin_jobdesk,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber NOT IN ('Presensi', 'Jobdesk')), 0)::int AS poin_lainnya,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Jobdesk'))::int                      AS kali_jobdesk,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Presensi'))::int                     AS kali_presensi,
                (ROW_NUMBER() OVER (ORDER BY COALESCE(SUM(rp.poin), 0) DESC, u.nama ASC))::int         AS peringkat
            FROM users u
            LEFT JOIN {$this->table_name} rp ON rp.id_user = u.id_user
            WHERE u.role IN ('anggota', 'koordinator')
              AND u.status_akun = 'Aktif'
            GROUP BY u.id_user, u.nim, u.nama, u.role
            ORDER BY total_poin DESC, u.nama ASC
        ";

        $stmt = $this->conn->query($sql);
        return $stmt->fetchAll();
    }

    /**
     * Snapshot ringan peringkat seluruh anggota aktif sebelum tanggal tertentu
     * (hanya mengembalikan peta [id_user => peringkat] untuk perbandingan tren).
     */
    private function getSnapshotPeringkat(string $sebelum): array
    {
        $sql = "
            SELECT
                u.id_user,
                (ROW_NUMBER() OVER (ORDER BY COALESCE(SUM(rp.poin), 0) DESC, u.nama ASC))::int AS peringkat
            FROM users u
            LEFT JOIN {$this->table_name} rp
                ON rp.id_user = u.id_user AND rp.tanggal < :sebelum
            WHERE u.role IN ('anggota', 'koordinator')
              AND u.status_akun = 'Aktif'
            GROUP BY u.id_user, u.nama
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute(['sebelum' => $sebelum]);

        $snapshot = [];
        foreach ($stmt->fetchAll() as $row) {
            $snapshot[(int) $row['id_user']] = (int) $row['peringkat'];
        }
        return $snapshot;
    }

    /**
     * Leaderboard beserta perubahan peringkat dibanding awal minggu ini
     * (positif = naik, negatif = turun, null = tidak ada pembanding).
     */
    public function getPeringkatDenganTren(): array
    {
        $rows       = $this->getPeringkat();
        $awalMinggu = date('Y-m-d', strtotime('monday this week'));
        $lalu       = $this->getSnapshotPeringkat($awalMinggu);

        foreach ($rows as &$r) {
            $uid            = (int) $r['id_user'];
            $r['perubahan'] = isset($lalu[$uid]) ? $lalu[$uid] - (int) $r['peringkat'] : null;
        }
        unset($r);

        return $rows;
    }

    /**
     * Poin per minggu milik satu user untuk $jumlahMinggu minggu terakhir
     * (minggu berjalan paling kanan). Minggu tanpa poin tetap muncul bernilai 0.
     * Hasil: [['label' => '24 Nov', 'poin' => 20, 'kumulatif' => 80], ...]
     */
    public function getPoinMingguan(int $idUser, int $jumlahMinggu = 8): array
    {
        $senin  = strtotime('monday this week');
        $mulai  = strtotime('-' . ($jumlahMinggu - 1) . ' weeks', $senin);
        $params = ['uid' => $idUser, 'dari' => date('Y-m-d', $mulai)];

        $stmt = $this->conn->prepare("
            SELECT date_trunc('week', tanggal)::date AS minggu, SUM(poin)::int AS poin
            FROM {$this->table_name}
            WHERE id_user = :uid AND tanggal >= :dari
            GROUP BY 1
        ");
        $stmt->execute($params);

        $perMinggu = [];
        foreach ($stmt->fetchAll() as $r) {
            $perMinggu[$r['minggu']] = (int) $r['poin'];
        }

        // Poin sebelum rentang grafik agar nilai kumulatif akurat.
        $stmtKumulatif = $this->conn->prepare("
            SELECT COALESCE(SUM(poin), 0)::int
            FROM {$this->table_name}
            WHERE id_user = :uid AND tanggal < :dari
        ");
        $stmtKumulatif->execute($params);
        $kumulatif = (int) $stmtKumulatif->fetchColumn();

        $hasil = [];
        for ($i = 0; $i < $jumlahMinggu; $i++) {
            $ts         = strtotime("+$i weeks", $mulai);
            $poin       = $perMinggu[date('Y-m-d', $ts)] ?? 0;
            $kumulatif += $poin;
            $hasil[]    = [
                'label'     => date('j', $ts) . ' ' . namaBulanSingkat((int) date('n', $ts)),
                'poin'      => $poin,
                'kumulatif' => $kumulatif,
            ];
        }
        return $hasil;
    }
}
