<?php

/**
 * Model Leaderboard OES.
 * Semua peringkat dihitung di PostgreSQL (SUM + RANK) dari tabel riwayat_poin,
 * sehingga selalu sinkron dengan poin yang sudah divalidasi (sp_validasi_presensi).
 */
class LeaderboardModel
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /** Daftar proker untuk dropdown filter. */
    public function listProker(): array
    {
        return $this->pdo->query(
            "SELECT id_proker, nama_proker, status_proker FROM proker ORDER BY tanggal_mulai DESC, id_proker DESC"
        )->fetchAll();
    }

    public function findProker(int $idProker): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM proker WHERE id_proker = :id");
        $stmt->execute(['id' => $idProker]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Peringkat seluruh anggota aktif (role anggota/koordinator).
     * - $idProker : bila diisi, hanya panitia proker tsb dan poin dari proker tsb.
     * - $sebelum  : bila diisi (Y-m-d), hanya poin dengan tanggal < $sebelum
     *               (dipakai untuk snapshot peringkat minggu lalu).
     * Peringkat seri memakai RANK() (1,1,3), diurutkan total poin lalu nama.
     */
    public function getPeringkat(?int $idProker = null, ?string $sebelum = null): array
    {
        $params = [];
        $joinPanitia = '';
        $joinRiwayat = 'LEFT JOIN riwayat_poin rp ON rp.id_user = u.id_user';

        if ($idProker !== null) {
            $joinPanitia = 'JOIN panitia_proker pp ON pp.id_user = u.id_user AND pp.id_proker = :pid_panitia';
            $joinRiwayat .= ' AND rp.id_proker = :pid_riwayat';
            $params['pid_panitia'] = $idProker;
            $params['pid_riwayat'] = $idProker;
        }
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
                COALESCE(SUM(rp.poin), 0)::int                                           AS total_poin,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Presensi'), 0)::int     AS poin_presensi,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber = 'Jobdesk'), 0)::int      AS poin_jobdesk,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.sumber NOT IN ('Presensi','Jobdesk')), 0)::int AS poin_lainnya,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Jobdesk'))::int         AS kali_jobdesk,
                (COUNT(rp.id_riwayat) FILTER (WHERE rp.sumber = 'Presensi'))::int        AS kali_presensi,
                COALESCE(SUM(rp.poin) FILTER (WHERE rp.tanggal >= date_trunc('week', CURRENT_DATE)::date), 0)::int AS poin_minggu_ini,
                (RANK() OVER (ORDER BY COALESCE(SUM(rp.poin), 0) DESC))::int             AS peringkat
            FROM users u
            $joinPanitia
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
     * Leaderboard + perubahan peringkat dibanding awal minggu ini
     * (positif = naik, negatif = turun, null = tidak ada pembanding).
     */
    public function getPeringkatDenganTren(?int $idProker = null): array
    {
        $rows = $this->getPeringkat($idProker);
        $awalMinggu = date('Y-m-d', strtotime('monday this week'));

        $lalu = [];
        foreach ($this->getPeringkat($idProker, $awalMinggu) as $r) {
            $lalu[(int) $r['id_user']] = (int) $r['peringkat'];
        }

        foreach ($rows as &$r) {
            $uid = (int) $r['id_user'];
            $r['perubahan'] = isset($lalu[$uid]) ? $lalu[$uid] - (int) $r['peringkat'] : null;
        }
        unset($r);

        return $rows;
    }

    /**
     * Poin per minggu milik satu user untuk $jumlahMinggu minggu terakhir
     * (minggu berjalan paling kanan). Minggu tanpa poin tetap muncul = 0.
     * Hasil: [['label' => '24 Nov', 'poin' => 20, 'kumulatif' => 80], ...]
     */
    public function getPoinMingguan(int $idUser, ?int $idProker = null, int $jumlahMinggu = 8): array
    {
        $senin   = strtotime('monday this week');
        $mulai   = strtotime('-' . ($jumlahMinggu - 1) . ' weeks', $senin);
        $params  = ['uid' => $idUser, 'dari' => date('Y-m-d', $mulai)];
        $filter  = '';
        if ($idProker !== null) {
            $filter = 'AND id_proker = :pid';
            $params['pid'] = $idProker;
        }

        $stmt = $this->pdo->prepare("
            SELECT date_trunc('week', tanggal)::date AS minggu, SUM(poin)::int AS poin
            FROM riwayat_poin
            WHERE id_user = :uid AND tanggal >= :dari $filter
            GROUP BY 1
        ");
        $stmt->execute($params);
        $perMinggu = [];
        foreach ($stmt->fetchAll() as $r) {
            $perMinggu[$r['minggu']] = (int) $r['poin'];
        }

        // Poin sebelum rentang grafik, agar kumulatif akurat.
        $stmt = $this->pdo->prepare("
            SELECT COALESCE(SUM(poin), 0)::int FROM riwayat_poin
            WHERE id_user = :uid AND tanggal < :dari $filter
        ");
        $stmt->execute($params);
        $kumulatif = (int) $stmt->fetchColumn();

        $bulan = [1=>'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        $hasil = [];
        for ($i = 0; $i < $jumlahMinggu; $i++) {
            $ts   = strtotime("+$i weeks", $mulai);
            $poin = $perMinggu[date('Y-m-d', $ts)] ?? 0;
            $kumulatif += $poin;
            $hasil[] = [
                'label'     => date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)],
                'poin'      => $poin,
                'kumulatif' => $kumulatif,
            ];
        }
        return $hasil;
    }
}
