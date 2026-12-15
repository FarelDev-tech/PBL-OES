<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit;
}

requireCsrf();

$action        = $_POST['action'] ?? '';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

$prokerModel   = new ProkerModel($pdo);
$presensiModel = new PresensiModel($pdo);

if (in_array($action, ['update_jadwal_kegiatan', 'tambah_kegiatan', 'hapus_kegiatan'], true)) {
    $pidCheck = (int) ($_POST['proker_id'] ?? 0);
    if ($pidCheck > 0) {
        $cekPrk = $prokerModel->getById($pidCheck);
        if (isProkerTerkunci($cekPrk)) {
            setFlash('error', alasanProkerTerkunci($cekPrk));
            header('Location: kelola.php?proker_id=' . $pidCheck);
            exit;
        }
    }
}

try {
    if ($action === 'submit_selfie') {
        $idKegiatan = (int) ($_POST['id_kegiatan'] ?? 0);
        $prokerId   = (int) ($_POST['proker_id'] ?? 0);
        $fotoBase64 = $_POST['foto_base64'] ?? '';

        if ($idKegiatan <= 0 || empty($fotoBase64)) {
            setFlash('error', 'Harap ambil foto selfie terlebih dahulu sebelum mengirim presensi.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $detailKegiatan = $prokerModel->getDetailKegiatan($idKegiatan);
        if (!$detailKegiatan) {
            setFlash('error', 'Sesi kegiatan tidak ditemukan.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $cekWaktu = $presensiModel->cekWaktuPresensi($detailKegiatan);
        if (!$cekWaktu['bisa']) {
            setFlash('error', $cekWaktu['alasan'] . '. Presensi hanya dibuka sesuai jadwal kegiatan yang ditentukan.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        if (!preg_match('/^data:image\/(webp|jpeg|jpg|png);base64,/', $fotoBase64, $matches)) {
            setFlash('error', 'Format gambar selfie tidak valid.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $srcFormat  = strtolower($matches[1]);
        $base64Data = substr($fotoBase64, strpos($fotoBase64, ',') + 1);
        $binaryData = base64_decode($base64Data, true);

        if ($binaryData === false || strlen($binaryData) > 5 * 1024 * 1024) {
            setFlash('error', 'Ukuran foto terlalu besar atau rusak (maksimal 5 MB).');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $uploadDir = __DIR__ . '/../uploads/presensi/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $baseName = 'selfie_u' . $currentUserId . '_k' . $idKegiatan . '_' . time();
        $namaFile = $baseName . '.webp';
        $fullPath = $uploadDir . $namaFile;
        $savedOk  = false;

        if ($srcFormat === 'webp') {
            $savedOk = (file_put_contents($fullPath, $binaryData) !== false);
        } elseif (konversiBinaryKeWebp($binaryData, $fullPath, 960, 82)) {
            $savedOk = true;
        } else {
            // Fallback aman jika ekstensi GD WebP tidak aktif di server
            $fallbackExt = ($srcFormat === 'png') ? 'png' : 'jpg';
            $namaFile    = $baseName . '.' . $fallbackExt;
            $fullPath    = $uploadDir . $namaFile;
            $savedOk     = (file_put_contents($fullPath, $binaryData) !== false);
        }

        if (!$savedOk) {
            setFlash('error', 'Gagal menyimpan foto selfie ke server.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $storedFoto = finalisasiSimpanMedia($fullPath, 'presensi', $namaFile);
        if ($storedFoto === null) {
            @unlink($fullPath);
            setFlash('error', 'Gagal mengunggah foto selfie ke penyimpanan cloud. Silakan coba lagi.');
            header('Location: index.php?proker_id=' . $prokerId);
            exit;
        }

        $presensiModel->simpanSelfie($idKegiatan, $currentUserId, $storedFoto);

        setFlash('success', 'Presensi selfie berhasil dikirim dan sedang menunggu validasi.');
        header('Location: index.php?proker_id=' . $prokerId);
        exit;
    } elseif ($action === 'update_jadwal_kegiatan') {
        $idKegiatan   = (int) ($_POST['id_kegiatan'] ?? 0);
        $prokerId     = (int) ($_POST['proker_id'] ?? 0);
        $panitiaUser  = $prokerModel->getPanitiaUser($currentUserId, $prokerId);
        $isKoorProker = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
        $isAdmin      = isAdminRole($_SESSION['role'] ?? 'anggota');
        $detailKeg    = $prokerModel->getDetailKegiatan($idKegiatan);

        $canKelola = $isAdmin || ($isKoorProker && $detailKeg && (empty($detailKeg['id_divisi']) || (int) ($detailKeg['id_divisi'] ?? 0) === (int) ($panitiaUser['id_divisi'] ?? 0)));
        if (!$canKelola) {
            setFlash('error', 'Akses ditolak. Anda tidak berhak mengubah kegiatan ini.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        if ($detailKeg && isKegiatanBerakhir($detailKeg)) {
            setFlash('error', 'Jadwal kegiatan "' . $detailKeg['nama_kegiatan'] . '" sudah berakhir dan otomatis terkunci sehingga tidak dapat diubah lagi.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $proker     = $prokerModel->getById($prokerId);
        $namaKeg    = trim($_POST['nama_kegiatan'] ?? ($detailKeg['nama_kegiatan'] ?? ''));
        $jenisKeg   = $_POST['jenis_kegiatan'] ?? ($detailKeg['jenis_kegiatan'] ?? 'Rapat');
        $bobotPoin  = isset($_POST['bobot_poin']) ? max(1, (int) $_POST['bobot_poin']) : (int) ($detailKeg['bobot_poin'] ?? 10);
        $idDivisi   = $isAdmin
            ? (array_key_exists('id_divisi', $_POST) ? (!empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null) : (!empty($detailKeg['id_divisi']) ? (int) $detailKeg['id_divisi'] : null))
            : (!empty($detailKeg['id_divisi']) ? (int) $detailKeg['id_divisi'] : null);
        $tanggal    = !empty($_POST['tanggal']) ? $_POST['tanggal'] : null;
        $jamMulai   = !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : null;
        $jamSelesai = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;

        if ($namaKeg === '') {
            setFlash('error', 'Nama kegiatan wajib diisi.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        if ($proker && !empty($tanggal)) {
            $errTgl = validasiTanggalDalamProker($tanggal, $proker, true, 'Tanggal kegiatan');
            if ($errTgl !== null) {
                setFlash('error', $errTgl);
                header('Location: kelola.php?proker_id=' . $prokerId);
                exit;
            }
        }
        $errJam = validasiJadwalWaktuKegiatan($tanggal, $jamMulai, $jamSelesai);
        if ($errJam !== null) {
            setFlash('error', $errJam);
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $pelaksanaan = in_array($_POST['pelaksanaan'] ?? $_POST['mode_kegiatan'] ?? '', ['Online', 'Offline'], true) ? ($_POST['pelaksanaan'] ?? $_POST['mode_kegiatan']) : 'Offline';
        $prokerModel->updateDetailKegiatan($idKegiatan, [
            'nama_kegiatan'    => $namaKeg,
            'jenis_kegiatan'   => $jenisKeg,
            'bobot_poin'       => $bobotPoin,
            'id_divisi'        => $idDivisi,
            'tanggal'          => $tanggal,
            'jam_mulai'        => $jamMulai,
            'jam_selesai'      => $jamSelesai,
            'pelaksanaan'      => $pelaksanaan,
            'tempat_atau_link' => trim($_POST['tempat_atau_link'] ?? ''),
        ]);

        setFlash('success', 'Data sesi kegiatan berhasil diperbarui.');
        header('Location: kelola.php?proker_id=' . $prokerId);
        exit;
    } elseif ($action === 'tambah_kegiatan') {
        $prokerId  = (int) ($_POST['proker_id'] ?? 0);
        $namaKeg   = trim($_POST['nama_kegiatan'] ?? '');
        $jenisKeg  = $_POST['jenis_kegiatan'] ?? 'Rapat';
        $bobotPoin = max(1, (int) ($_POST['bobot_poin'] ?? 10));

        $panitiaUser  = $prokerModel->getPanitiaUser($currentUserId, $prokerId);
        $isKoorProker = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
        $isAdmin      = isAdminRole($_SESSION['role'] ?? 'anggota');

        if (!$isAdmin && !$isKoorProker) {
            setFlash('error', 'Akses ditolak.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $proker = $prokerModel->getById($prokerId);
        if (!$proker) {
            setFlash('error', 'Program kerja tidak ditemukan.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $idDivisi = ($isKoorProker && !$isAdmin) ? (int) ($panitiaUser['id_divisi'] ?? 0) : (!empty($_POST['id_divisi']) ? (int) $_POST['id_divisi'] : null);

        if ($namaKeg === '') {
            setFlash('error', 'Nama kegiatan wajib diisi.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $tanggal    = !empty($_POST['tanggal']) ? $_POST['tanggal'] : null;
        $jamMulai   = !empty($_POST['jam_mulai']) ? $_POST['jam_mulai'] : null;
        $jamSelesai = !empty($_POST['jam_selesai']) ? $_POST['jam_selesai'] : null;
        if (!empty($tanggal)) {
            $errTgl = validasiTanggalDalamProker($tanggal, $proker, true, 'Tanggal kegiatan');
            if ($errTgl !== null) {
                setFlash('error', $errTgl);
                header('Location: kelola.php?proker_id=' . $prokerId);
                exit;
            }
        }
        $errJam = validasiJadwalWaktuKegiatan($tanggal, $jamMulai, $jamSelesai);
        if ($errJam !== null) {
            setFlash('error', $errJam);
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        if (!consumeSubmitToken('tambah_kegiatan')) {
            setFlash('success', 'Sesi kegiatan sudah diproses sebelumnya (duplikasi pengiriman dicegah).');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $pelaksanaan = in_array($_POST['pelaksanaan'] ?? $_POST['mode_kegiatan'] ?? '', ['Online', 'Offline'], true) ? ($_POST['pelaksanaan'] ?? $_POST['mode_kegiatan']) : 'Offline';
        $prokerModel->createKegiatan([
            'id_proker'        => $prokerId,
            'id_divisi'        => $idDivisi,
            'nama_kegiatan'    => $namaKeg,
            'jenis_kegiatan'   => $jenisKeg,
            'bobot_poin'       => $bobotPoin,
            'tanggal'          => $tanggal,
            'jam_mulai'        => $jamMulai,
            'jam_selesai'      => $jamSelesai,
            'pelaksanaan'      => $pelaksanaan,
            'tempat_atau_link' => !empty($_POST['tempat_atau_link']) ? trim($_POST['tempat_atau_link']) : null,
        ]);

        setFlash('success', 'Sesi kegiatan baru berhasil ditambahkan.');
        header('Location: kelola.php?proker_id=' . $prokerId);
        exit;
    } elseif ($action === 'hapus_kegiatan') {
        $idKegiatan = (int) ($_POST['id_kegiatan'] ?? 0);
        $prokerId   = (int) ($_POST['proker_id'] ?? 0);
        $isAdmin    = isAdminRole($_SESSION['role'] ?? 'anggota');

        if (!$isAdmin) {
            setFlash('error', 'Akses ditolak. Hanya Administrator yang dapat menghapus sesi kegiatan.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $existingKeg = $prokerModel->getDetailKegiatan($idKegiatan);
        if ($existingKeg && isKegiatanBerakhir($existingKeg)) {
            setFlash('error', 'Sesi kegiatan "' . $existingKeg['nama_kegiatan'] . '" sudah berakhir dan terkunci sehingga tidak dapat dihapus.');
            header('Location: kelola.php?proker_id=' . $prokerId);
            exit;
        }

        $prokerModel->deleteKegiatan($idKegiatan);
        setFlash('success', 'Sesi kegiatan berhasil dihapus.');
        header('Location: kelola.php?proker_id=' . $prokerId);
        exit;
    } elseif ($action === 'validasi_presensi') {
        $idPresensi = (int) ($_POST['id_presensi'] ?? 0);
        $prokerId   = (int) ($_POST['proker_id'] ?? 0);
        $kegiatanId = (int) ($_POST['kegiatan_id'] ?? 0);
        $queryParts = [];
        if ($prokerId > 0) {
            $queryParts[] = 'proker_id=' . $prokerId;
        }
        if ($kegiatanId > 0) {
            $queryParts[] = 'kegiatan_id=' . $kegiatanId;
        }
        $redirectUrl = 'validasi.php' . (!empty($queryParts) ? '?' . implode('&', $queryParts) : '');

        $keputusan  = $_POST['keputusan'] ?? 'Disetujui';
        if ($keputusan === 'Sah') {
            $keputusan = 'Disetujui';
        }
        $catatan    = trim($_POST['catatan_penolakan'] ?? '');

        if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
            setFlash('error', 'Keputusan validasi tidak dikenali.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        if ($keputusan === 'Ditolak' && $catatan === '') {
            setFlash('error', 'Harap tuliskan alasan/catatan penolakan agar anggota dapat memperbaiki presensinya.');
            header('Location: ' . $redirectUrl);
            exit;
        }

        $berhasil = $presensiModel->validasiPresensiACID($idPresensi, $keputusan, $catatan, $currentUserId);
        if ($berhasil) {
            if ($keputusan === 'Disetujui') {
                setFlash('success', 'Presensi berhasil disetujui.');
            } else {
                setFlash('success', 'Presensi berhasil ditolak.');
            }
        } else {
            setFlash('error', 'Gagal memproses validasi presensi.');
        }

        header('Location: ' . $redirectUrl);
        exit;
    }
} catch (InvalidArgumentException $e) {
    setFlash('error', $e->getMessage());
    $prokerId = (int) ($_POST['proker_id'] ?? 0);
    header('Location: kelola.php' . ($prokerId > 0 ? '?proker_id=' . $prokerId : ''));
    exit;
} catch (Throwable $e) {
    setFlash('error', 'Terjadi kesalahan saat memproses data presensi.');
}

header('Location: index.php');
exit;
