<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/JobdeskModel.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../proker/index.php');
    exit;
}
requireCsrf();

$action        = $_POST['action'] ?? '';
$idJobdesk     = (int) ($_POST['id_jobdesk'] ?? 0);
$keputusan     = $_POST['keputusan'] ?? '';
$catatan       = trim($_POST['catatan_validasi'] ?? '') ?: null;
$idProker      = (int) ($_POST['proker_id'] ?? 0);
$idDivFilter   = (int) ($_POST['div'] ?? 0);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$sessionRole   = $_SESSION['role'] ?? 'anggota';
$isAdmin       = isAdminRole($sessionRole);

$queryParts = [];
if ($idProker > 0) {
    $queryParts[] = 'proker_id=' . $idProker;
}
if ($idDivFilter > 0) {
    $queryParts[] = 'div=' . $idDivFilter;
}
$backUrl = 'validasi.php' . (!empty($queryParts) ? '?' . implode('&', $queryParts) : '');

function kembaliValidasi(string $type, string $pesan, string $url): void
{
    setFlash($type, $pesan);
    header('Location: ' . $url);
    exit;
}

if ($action !== 'validasi_jobdesk') {
    kembaliValidasi('error', 'Aksi tidak dikenali.', $backUrl);
}

if ($idJobdesk <= 0) {
    kembaliValidasi('error', 'Jobdesk tidak ditemukan.', $backUrl);
}

if (!in_array($keputusan, ['Disetujui', 'Ditolak'], true)) {
    kembaliValidasi('error', 'Keputusan validasi tidak valid.', $backUrl);
}

if ($keputusan === 'Ditolak' && $catatan === null) {
    kembaliValidasi('error', 'Catatan revisi wajib diisi jika memilih Revisi.', $backUrl);
}

$prokerModel  = new ProkerModel($pdo);
$jobdeskModel = new JobdeskModel($pdo);

$jobdesk = $jobdeskModel->getById($idJobdesk);
if (!$jobdesk) {
    kembaliValidasi('error', 'Jobdesk tidak ditemukan.', $backUrl);
}

// Hanya jobdesk berstatus Review atau Done yang bisa divalidasi
if (!in_array($jobdesk['status_kanban'], ['Review', 'Done'], true)) {
    kembaliValidasi('error', 'Jobdesk hanya dapat divalidasi jika statusnya sudah Review atau Done. Minta anggota/koordinator untuk memindahkan ke kolom Review terlebih dahulu.', $backUrl);
}

// Cek komposisi penerima jobdesk (apakah ada Anggota, apakah ada Koordinator yang ikut mengerjakan)
$stmtCekTipe = $pdo->prepare(
    "SELECT
        COUNT(*) FILTER (WHERE pp.jabatan = 'Anggota')     AS jml_anggota,
        COUNT(*) FILTER (WHERE pp.jabatan = 'Koordinator') AS jml_koor,
        COUNT(*) FILTER (WHERE ja.id_user = :uid)          AS saya_ikut
     FROM jobdesk_anggota ja
     JOIN panitia_proker pp ON pp.id_user = ja.id_user AND pp.id_proker = :proker
     WHERE ja.id_jobdesk = :j"
);
$stmtCekTipe->execute([
    'j'      => $idJobdesk,
    'proker' => (int) $jobdesk['id_proker'],
    'uid'    => $currentUserId,
]);
$tipe = $stmtCekTipe->fetch() ?: ['jml_anggota' => 0, 'jml_koor' => 0, 'saya_ikut' => 0];
$punyaPenerimaAnggota = (int) $tipe['jml_anggota'] > 0;
$adaKoordinatorIkut   = (int) $tipe['jml_koor'] > 0;
$sayaIkutMengerjakan  = (int) $tipe['saya_ikut'] > 0;

// Cek hak akses sesuai aturan:
// - Jika Koordinator ikut mengerjakan (atau belum ada penerima anggota), hanya Admin yang boleh validasi
// - Jika hanya Anggota yang mengerjakan, Koordinator divisi yang memvalidasi
if ($isAdmin) {
    if (!$adaKoordinatorIkut && $punyaPenerimaAnggota) {
        kembaliValidasi('error', 'Jobdesk ini dikerjakan oleh anggota tanpa keterlibatan koordinator. Validasi dilakukan oleh Koordinator divisi.', $backUrl);
    }
} else {
    $panitiaUser = $prokerModel->getPanitiaUser($currentUserId, (int) $jobdesk['id_proker']);
    if (!$panitiaUser || $panitiaUser['jabatan'] !== 'Koordinator') {
        kembaliValidasi('error', 'Akses ditolak. Hanya Koordinator atau Admin yang dapat memvalidasi jobdesk.', $backUrl);
    }
    if ((int) ($panitiaUser['id_divisi'] ?? 0) !== (int) ($jobdesk['id_divisi'] ?? -1)) {
        kembaliValidasi('error', 'Akses ditolak. Jobdesk ini bukan milik divisi Anda.', $backUrl);
    }
    if ($adaKoordinatorIkut || $sayaIkutMengerjakan) {
        kembaliValidasi('error', 'Anda tidak dapat memvalidasi jobdesk yang melibatkan Koordinator dalam pengerjaannya. Validasi dilakukan oleh Admin.', $backUrl);
    }
    if (!$punyaPenerimaAnggota) {
        kembaliValidasi('error', 'Jobdesk ini tidak memiliki penerima anggota. Validasi dilakukan oleh Admin.', $backUrl);
    }
}

try {
    $berhasil = $jobdeskModel->validasiJobdesk($idJobdesk, $keputusan, $catatan, $currentUserId);

    if ($berhasil) {
        $pesan = $keputusan === 'Disetujui'
            ? 'Jobdesk berhasil disetujui. Poin akan diberikan kepada penerima tugas.'
            : 'Jobdesk dikembalikan untuk revisi. Catatan telah disimpan.';
        kembaliValidasi('success', $pesan, $backUrl);
    } else {
        kembaliValidasi('error', 'Gagal memproses validasi. Silakan coba lagi.', $backUrl);
    }
} catch (Throwable $e) {
    kembaliValidasi('error', 'Terjadi kesalahan sistem saat memvalidasi jobdesk.', $backUrl);
}
