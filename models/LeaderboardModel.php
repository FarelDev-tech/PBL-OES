<?php

/**
 * Model Leaderboard OES.
 * Seluruh peringkat dihitung di PostgreSQL (SUM + RANK) dari tabel riwayat_poin,
 * sehingga selalu sinkron dengan poin presensi dan jobdesk yang sudah divalidasi.
 */
class LeaderboardModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findProker(int $idProker): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proker WHERE id_proker = :id");
        $stmt->execute(['id' => $idProker]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Peringkat keseluruhan seluruh anggota aktif (role anggota/koordinator).
     * - $sebelum: bila diisi (Y-m-d), hanya poin dengan tanggal < $sebelum
     *             (dipakai untuk snapshot peringkat awal minggu ini).
     * Peringkat seri memakai RANK() (1, 1, 3), diurutkan total poin lalu nama.
     */
    public function getPeringkat(?string $sebelum = null): array
    {
        $params      = [];
        $joinRiwayat = 'LEFT JOIN riwayat_poin rp ON rp.id_user = u.id_user';

        if ($sebelum !== null) {
            $joinRiwayat .= ' AND rp.tanggal < :sebelum';
            $params['sebelum'] = $sebelum;
        }

        $sql = "
            SELECT
                u.id_user,
                u.nim,
                u.nama,
                u.role,
                COALESCE(SUM(rp.poin), 0)::int                                                        AS total_poin,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Presensi'), 0)::int                  AS poin_presensi,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Jobdesk'), 0)::int                   AS poin_jobdesk,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber NOT IN ('Presensi', 'Jobdesk')), 0)::int AS poin_lainnya,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Jobdesk'))::int                      AS kali_jobdesk,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Presensi'))::int                     AS kali_presensi,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.tanggal >= date_trunc('week', CURRENT_DATE)::date), 0)::int AS poin_minggu_ini,
                (RANK() OVER (ORDER BY COALESCE(SUM(rp.poin), 0) DESC))::int                          AS peringkat
            FROM users u
            $joinRiwayat
            WHERE u.role IN ('anggota', 'koordinator')
              AND u.status_akun = 'Aktif'
            GROUP BY u.id_user, u.nim, u.nama, u.role
            ORDER BY total_poin DESC, u.nama ASC
        ";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Leaderboard beserta perubahan peringkat dibanding awal minggu ini
     * (positif = naik, negatif = turun, null = tidak ada pembanding).
     */
    public function getPeringkatDenganTren(): array
    {
        $rows       = $this->getPeringkat();
        $awalMinggu = date('Y-m-d', strtotime('monday this week'));

        $lalu = [];
        foreach ($this->getPeringkat($awalMinggu) as $r) {
            $lalu[(int) $r['id_user']] = (int) $r['peringkat'];
        }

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

        $stmt = $this->pdo->prepare("
            SELECT date_trunc('week', tanggal)::date AS minggu, SUM(poin)::int AS poin
            FROM riwayat_poin
            WHERE id_user = :uid AND tanggal >= :dari
            GROUP BY 1
        ");
        $stmt->execute($params);
        $perMinggu = [];
        foreach ($stmt->fetchAll() as $r) {
            $perMinggu[$r['minggu']] = (int) $r['poin'];
        }

        // Poin sebelum rentang grafik agar nilai kumulatif akurat.
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(poin), 0)::int
            FROM riwayat_poin
            WHERE id_user = :uid AND tanggal < :dari
        ");
        $stmt->execute($params);
        $kumulatif = (int) $stmt->fetchColumn();

        $bulan = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $hasil = [];
        for ($i = 0; $i < $jumlahMinggu; $i++) {
            $ts         = strtotime("+$i weeks", $mulai);
            $poin       = $perMinggu[date('Y-m-d', $ts)] ?? 0;
            $kumulatif += $poin;
            $hasil[]    = [
                'label'     => date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)],
                'poin'      => $poin,
                'kumulatif' => $kumulatif,
            ];
        }
        return $hasil;
    }
}
