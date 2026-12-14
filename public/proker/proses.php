<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';

requireLogin();

$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$userRole      = $_SESSION['role'] ?? 'anggota';
$isAdmin       = isAdminRole($userRole);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

requireCsrf();

$action   = $_POST['action'] ?? $_POST['aksi'] ?? '';
$idProker = (int) ($_POST['id_proker'] ?? 0);
$prokerModel = new ProkerModel($pdo);

// Cegah penambahan/perubahan isi proker jika status proker sudah Selesai atau Nonaktif
$aksiKontenProker = [
    'tambah_kegiatan', 'update_jadwal_kegiatan', 'atur_pelaksanaan', 'hapus_kegiatan',
    'tambah_divisi', 'hapus_divisi', 'atur_koordinator_divisi',
    'tambah_panitia', 'ubah_panitia', 'atur_jabatan', 'hapus_panitia', 'keluarkan_panitia',
];
if ($idProker > 0 && in_array($action, $aksiKontenProker, true)) {
    $cekProkerStatus = $prokerModel->getById($idProker);
    if (isProkerTerkunci($cekProkerStatus)) {
        setFlash('error', alasanProkerTerkunci($cekProkerStatus));
        $tabRedirect = in_array($action, ['tambah_kegiatan', 'update_jadwal_kegiatan', 'atur_pelaksanaan', 'hapus_kegiatan'], true) ? 'kegiatan' : 'panitia';
        header('Location: detail.php?id=' . $idProker . '&tab=' . $tabRedirect . '#proker-tabs');
        exit;
    }
}

try {
    if ($action === 'tambah_kegiatan') {
        $panitiaUser  = $prokerModel->getPanitiaUser($currentUserId, $idProker);
        $isKoorProker = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
        if (!$isAdmin && !$isKoorProker) {
            setFlash('error', 'Akses ditolak. Hanya Admin atau Koordinator yang dapat menambahkan kegiatan.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $proker = $prokerModel->getById($idProker);
        if (!$proker) {
            setFlash('error', 'Program kerja tidak ditemukan.');
            header('Location: index.php');
            exit;
        }

        $namaKeg   = trim($_POST['nama_kegiatan'] ?? '');
        $jenisKeg  = $_POST['jenis_kegiatan'] ?? 'Rapat';
        $bobotPoin = max(1, (int) ($_POST['bobot_poin'] ?? 5));
        $idDivisi  = ($isKoorProker && !$isAdmin) ? (int) ($panitiaUser['id_divisi'] ?? 0) : (!empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null);

        if ($namaKeg === '') {
            setFlash('error', 'Nama kegiatan wajib diisi.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $tanggal    = !empty($_POST['tanggal']) ? $_POST['tanggal'] : null;
        $jamMulai   = !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : null;
        $jamSelesai = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;
        if (!empty($tanggal)) {
            $errTgl = validasiTanggalDalamProker($tanggal, $proker, true, 'Tanggal kegiatan');
            if ($errTgl !== null) {
                setFlash('error', $errTgl);
                header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
                exit;
            }
        }
        $errJam = validasiJadwalWaktuKegiatan($tanggal, $jamMulai, $jamSelesai);
        if ($errJam !== null) {
            setFlash('error', $errJam);
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        if (!consumeSubmitToken('tambah_kegiatan')) {
            setFlash('success', 'Kegiatan proker sudah diproses sebelumnya (duplikasi pengiriman dicegah).');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $prokerModel->createKegiatan([
            'id_proker'        => $idProker,
            'id_divisi'        => $idDivisi,
            'nama_kegiatan'    => $namaKeg,
            'jenis_kegiatan'   => $jenisKeg,
            'bobot_poin'       => $bobotPoin,
            'tanggal'          => $tanggal,
            'jam_mulai'        => $jamMulai,
            'jam_selesai'      => $jamSelesai,
            'pelaksanaan'      => !empty($_POST['pelaksanaan']) ? $_POST['pelaksanaan'] : (!empty($_POST['mode_kegiatan']) ? $_POST['mode_kegiatan'] : null),
            'tempat_atau_link' => !empty($_POST['tempat_atau_link']) ? trim($_POST['tempat_atau_link']) : null,
        ]);
        setFlash('success', 'Kegiatan proker berhasil ditambahkan.');
        header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
        exit;
    } elseif ($action === 'update_jadwal_kegiatan' || $action === 'atur_pelaksanaan') {
        $idKegiatan   = (int) ($_POST['id_kegiatan'] ?? 0);
        $panitiaUser  = $prokerModel->getPanitiaUser($currentUserId, $idProker);
        $isKoorProker = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
        $detailKeg    = $prokerModel->getDetailKegiatan($idKegiatan);

        $canKelola = $isAdmin || ($isKoorProker && $detailKeg && (empty($detailKeg['id_divisi']) || (int) ($detailKeg['id_divisi'] ?? 0) === (int) ($panitiaUser['id_divisi'] ?? 0)));
        if (!$canKelola) {
            setFlash('error', 'Akses ditolak. Anda tidak berhak mengatur kegiatan ini.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        if ($detailKeg && isKegiatanBerakhir($detailKeg)) {
            setFlash('error', 'Jadwal kegiatan "' . $detailKeg['nama_kegiatan'] . '" sudah berakhir dan otomatis terkunci sehingga tidak dapat diubah lagi.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $proker = $prokerModel->getById($idProker);
        if (!$proker) {
            setFlash('error', 'Program kerja tidak ditemukan.');
            header('Location: index.php');
            exit;
        }

        $namaKeg     = trim($_POST['nama_kegiatan'] ?? ($detailKeg['nama_kegiatan'] ?? ''));
        $jenisKeg    = $_POST['jenis_kegiatan'] ?? ($detailKeg['jenis_kegiatan'] ?? 'Rapat');
        $bobotPoin   = isset($_POST['bobot_poin']) ? max(1, (int) $_POST['bobot_poin']) : (int) ($detailKeg['bobot_poin'] ?? 10);
        $idDivisi    = $isAdmin
            ? (!empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null)
            : (!empty($detailKeg['id_divisi']) ? (int) $detailKeg['id_divisi'] : null);
        $tanggal     = !empty($_POST['tanggal']) ? $_POST['tanggal'] : null;
        $jamMulai    = !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : null;
        $jamSelesai  = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;
        $pelaksanaan = $_POST['pelaksanaan'] ?? $_POST['mode_kegiatan'] ?? 'Offline';
        $tempat      = trim($_POST['tempat_atau_link'] ?? '');

        if ($namaKeg === '') {
            setFlash('error', 'Nama kegiatan wajib diisi.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        if (!empty($tanggal)) {
            $errTgl = validasiTanggalDalamProker($tanggal, $proker, true, 'Tanggal kegiatan');
            if ($errTgl !== null) {
                setFlash('error', $errTgl);
                header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
                exit;
            }
        }
        $errJam = validasiJadwalWaktuKegiatan($tanggal, $jamMulai, $jamSelesai);
        if ($errJam !== null) {
            setFlash('error', $errJam);
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $prokerModel->updateDetailKegiatan($idKegiatan, [
            'nama_kegiatan'    => $namaKeg,
            'jenis_kegiatan'   => $jenisKeg,
            'bobot_poin'       => $bobotPoin,
            'id_divisi'        => $idDivisi,
            'tanggal'          => $tanggal,
            'jam_mulai'        => $jamMulai,
            'jam_selesai'      => $jamSelesai,
            'pelaksanaan'      => $pelaksanaan,
            'tempat_atau_link' => $tempat,
        ]);

        setFlash('success', 'Data kegiatan dan pelaksanaan berhasil diperbarui.');
        header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
        exit;
    } elseif ($action === 'hapus_kegiatan') {
        $idKegiatan = (int) ($_POST['id_kegiatan'] ?? 0);
        if (!$isAdmin) {
            setFlash('error', 'Akses ditolak. Hanya Administrator yang dapat menghapus kegiatan.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $detailKeg = $prokerModel->getDetailKegiatan($idKegiatan);
        if ($detailKeg && isKegiatanBerakhir($detailKeg)) {
            setFlash('error', 'Kegiatan "' . $detailKeg['nama_kegiatan'] . '" sudah berakhir dan terkunci sehingga tidak dapat dihapus.');
            header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
            exit;
        }

        $prokerModel->deleteKegiatan($idKegiatan);
        setFlash('success', 'Kegiatan berhasil dihapus.');
        header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
        exit;
    }

    if (!$isAdmin) {
        setFlash('error', 'Akses ditolak. Tindakan ini memerlukan hak akses Administrator.');
        header('Location: index.php');
        exit;
    }

    if ($action === 'tambah_proker') {
        $namaProker = trim($_POST['nama_proker'] ?? '');
        $mulai      = $_POST['tanggal_mulai'] ?? '';
        $selesai    = $_POST['tanggal_selesai'] ?? '';
        $hariIni    = date('Y-m-d');
        if ($namaProker === '' || empty($mulai) || empty($selesai)) {
            setFlash('error', 'Harap lengkapi nama serta tanggal mulai dan tanggal selesai program kerja.');
            header('Location: index.php');
            exit;
        }
        if ($mulai < $hariIni) {
            setFlash('error', 'Tanggal mulai program kerja baru minimal hari ini (' . formatTanggal($hariIni) . '), tidak boleh tanggal kemarin atau yang sudah lewat.');
            header('Location: index.php');
            exit;
        }
        if ($selesai < $hariIni) {
            setFlash('error', 'Tanggal selesai proker tidak boleh sebelum hari ini (' . formatTanggal($hariIni) . ').');
            header('Location: index.php');
            exit;
        }
        if ($selesai < $mulai) {
            setFlash('error', 'Tanggal selesai proker tidak boleh lebih awal dari tanggal mulai (' . formatTanggal($mulai) . ').');
            header('Location: index.php');
            exit;
        }
        if (!consumeSubmitToken('tambah_proker')) {
            setFlash('success', 'Program kerja sudah diproses sebelumnya (duplikasi pengiriman dicegah).');
            header('Location: index.php');
            exit;
        }
        $newId = $prokerModel->create([
            'nama_proker'     => $namaProker,
            'periode'         => trim($_POST['periode'] ?? '2026/2027'),
            'deskripsi'       => trim($_POST['deskripsi'] ?? ''),
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'status_proker'   => $_POST['status_proker'] ?? 'Berjalan',
        ]);
        setFlash('success', 'Program kerja baru berhasil dibuat beserta 4 divisi standar.');
        header('Location: detail.php?id=' . $newId);
        exit;
    } elseif ($action === 'edit_proker') {
        $namaProker = trim($_POST['nama_proker'] ?? '');
        $mulai      = $_POST['tanggal_mulai'] ?? '';
        $selesai    = $_POST['tanggal_selesai'] ?? '';
        if ($namaProker === '' || empty($mulai) || empty($selesai)) {
            setFlash('error', 'Harap lengkapi nama serta tanggal mulai dan tanggal selesai program kerja.');
            header('Location: index.php');
            exit;
        }
        if ($selesai < $mulai) {
            setFlash('error', 'Tanggal selesai proker tidak boleh lebih awal dari tanggal mulai (' . formatTanggal($mulai) . ').');
            header('Location: index.php');
            exit;
        }
        $prokerModel->update($idProker, [
            'nama_proker'     => $namaProker,
            'periode'         => trim($_POST['periode'] ?? '2026/2027'),
            'deskripsi'       => trim($_POST['deskripsi'] ?? ''),
            'tanggal_mulai'   => $mulai,
            'tanggal_selesai' => $selesai,
            'status_proker'   => $_POST['status_proker'] ?? 'Berjalan',
        ]);
        try { $pdo->exec("REFRESH MATERIALIZED VIEW mv_dashboard_summary"); } catch (Throwable $e) {}
        setFlash('success', 'Informasi program kerja berhasil diperbarui.');
        header('Location: index.php');
        exit;
    } elseif ($action === 'nonaktifkan_proker' || $action === 'hapus_proker') {
        $prokerModel->setStatus($idProker, 'Nonaktif');
        try { $pdo->exec("REFRESH MATERIALIZED VIEW mv_dashboard_summary"); } catch (Throwable $e) {}
        setFlash('success', 'Program kerja berhasil dinonaktifkan dan dipindahkan ke Arsip.');
        header('Location: index.php');
        exit;
    } elseif ($action === 'aktifkan_proker') {
        $statusBaru = in_array($_POST['status_proker'] ?? '', ['Berjalan', 'Perencanaan', 'Selesai'], true)
            ? $_POST['status_proker']
            : 'Berjalan';
        $prokerModel->setStatus($idProker, $statusBaru);
        try { $pdo->exec("REFRESH MATERIALIZED VIEW mv_dashboard_summary"); } catch (Throwable $e) {}
        setFlash('success', 'Program kerja berhasil diaktifkan kembali.');
        header('Location: index.php?view=arsip');
        exit;
    } elseif ($action === 'tambah_divisi') {
        $namaDiv = trim($_POST['nama_divisi'] ?? '');
        if ($namaDiv !== '') {
            $prokerModel->addDivisi($idProker, $namaDiv);
            setFlash('success', 'Divisi baru berhasil ditambahkan.');
        }
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    } elseif ($action === 'hapus_divisi') {
        $idDivisi = (int) ($_POST['id_divisi'] ?? 0);
        $prokerModel->deleteDivisi($idProker, $idDivisi);
        setFlash('success', 'Divisi berhasil dihapus.');
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    } elseif ($action === 'atur_koordinator_divisi') {
        $idDivisi   = (int) ($_POST['id_divisi'] ?? 0);
        $idUserKoor = (int) ($_POST['id_user_koordinator'] ?? 0);

        if ($idDivisi <= 0) {
            setFlash('error', 'Divisi tidak valid.');
            header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
            exit;
        }

        $prokerModel->setKoordinatorDivisi($idProker, $idDivisi, $idUserKoor);

        if ($idUserKoor > 0) {
            setFlash('success', 'Koordinator divisi berhasil ditetapkan dan role akun otomatis disinkronkan.');
        } else {
            setFlash('success', 'Koordinator divisi berhasil dikosongkan.');
        }
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    } elseif ($action === 'tambah_panitia') {
        $userIds  = $_POST['user_ids'] ?? $_POST['id_users'] ?? [];
        $idDivisi = !empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null;
        $jabatan  = in_array($_POST['jabatan'] ?? '', ['Anggota', 'Koordinator'], true) ? $_POST['jabatan'] : 'Anggota';

        if ((!is_array($userIds) || empty($userIds)) && !empty($_POST['id_user_koor'])) {
            $userIds = [(int) $_POST['id_user_koor']];
        }

        if (!is_array($userIds) || empty($userIds)) {
            setFlash('error', 'Pilih minimal 1 anggota untuk ditambahkan ke kepanitiaan.');
            header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
            exit;
        }

        if ($jabatan === 'Koordinator') {
            if (empty($idDivisi)) {
                setFlash('error', 'Divisi wajib dipilih untuk jabatan Koordinator.');
                header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
                exit;
            }
            if (count($userIds) > 1) {
                setFlash('error', 'Setiap divisi hanya boleh memiliki 1 Koordinator.');
                header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
                exit;
            }
            $koorAda = $prokerModel->getKoordinatorDivisi($idProker, $idDivisi);
            if ($koorAda) {
                $nmDiv = $koorAda['nama_divisi'] ?: 'Divisi ini';
                setFlash('error', "{$nmDiv} sudah memiliki Koordinator ({$koorAda['nama']}). Setiap divisi hanya boleh memiliki 1 Koordinator.");
                header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
                exit;
            }
        }

        $jumlah = $prokerModel->addBatchPanitia($idProker, $userIds, $idDivisi, $jabatan);
        foreach ($userIds as $uid) {
            $prokerModel->syncUserRole((int) $uid);
        }
        setFlash('success', "$jumlah anggota berhasil ditambahkan ke kepanitiaan proker.");
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    } elseif ($action === 'ubah_panitia' || $action === 'atur_jabatan') {
        $idPanitia = (int) ($_POST['id_panitia'] ?? 0);
        $idDivisi  = !empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null;
        $jabatan   = in_array($_POST['jabatan'] ?? '', ['Anggota', 'Koordinator'], true) ? $_POST['jabatan'] : 'Anggota';

        if ($jabatan === 'Koordinator') {
            if (empty($idDivisi)) {
                setFlash('error', 'Divisi wajib dipilih untuk jabatan Koordinator.');
                header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
                exit;
            }
            $koorAda = $prokerModel->getKoordinatorDivisi($idProker, $idDivisi, $idPanitia);
            if ($koorAda) {
                $nmDiv = $koorAda['nama_divisi'] ?: 'Divisi ini';
                setFlash('error', "{$nmDiv} sudah memiliki Koordinator ({$koorAda['nama']}). Setiap divisi hanya boleh memiliki 1 Koordinator.");
                header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
                exit;
            }
        }

        $idUserPanitia = $prokerModel->getIdUserByPanitia($idPanitia);
        $prokerModel->updateJabatanPanitia($idPanitia, $idDivisi, $jabatan);
        if ($idUserPanitia > 0) {
            $prokerModel->syncUserRole($idUserPanitia);
        }
        setFlash('success', 'Data kepanitiaan anggota berhasil diperbarui.');
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    } elseif ($action === 'hapus_panitia' || $action === 'keluarkan_panitia') {
        $idPanitia     = (int) ($_POST['id_panitia'] ?? 0);
        $idUserPanitia = $prokerModel->getIdUserByPanitia($idPanitia);
        $prokerModel->deletePanitia($idPanitia);
        if ($idUserPanitia > 0) {
            $prokerModel->syncUserRole($idUserPanitia);
        }
        setFlash('success', 'Anggota berhasil dikeluarkan dari kepanitiaan.');
        header('Location: detail.php?id=' . $idProker . '&tab=panitia#proker-tabs');
        exit;
    }
} catch (InvalidArgumentException $e) {
    setFlash('error', $e->getMessage());
    if ($idProker > 0) {
        header('Location: detail.php?id=' . $idProker . '&tab=kegiatan#proker-tabs');
        exit;
    }
} catch (Throwable $e) {
    setFlash('error', 'Gagal memproses perubahan pada program kerja.');
}

header('Location: index.php');
exit;
