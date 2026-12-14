<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/JobdeskModel.php';

requireLogin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: kanban.php');
    exit;
}
requireCsrf();

$action        = $_POST['action'] ?? '';
$idJobdesk     = (int) ($_POST['id_jobdesk'] ?? 0);
$idProker      = (int) ($_POST['proker_id'] ?? 0);
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

$backUrl = 'kanban.php' . ($idProker > 0 ? '?proker_id=' . $idProker : '');

function kembaliKanban(string $type, string $pesan, string $url): void
{
    setFlash($type, $pesan);
    header('Location: ' . $url);
    exit;
}

function kembaliErrorForm(int $idJobdesk, string $field, string $pesan, string $url): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['kanban_form_error'] = [
        'id_jobdesk' => $idJobdesk,
        'field'      => $field,
        'pesan'      => $pesan,
        'old'        => [
            'catatan'    => (string) ($_POST['catatan'] ?? ''),
            'persentase' => (string) ($_POST['persentase'] ?? ''),
            'links'      => array_values(array_map('strval', (array) ($_POST['links'] ?? []))),
        ],
    ];
    header('Location: ' . $url);
    exit;
}

if ($idJobdesk <= 0) {
    kembaliKanban('error', 'Jobdesk tidak ditemukan.', $backUrl);
}

$prokerModel  = new ProkerModel($pdo);
$jobdeskModel = new JobdeskModel($pdo);

$jobdesk = $jobdeskModel->getById($idJobdesk);
if (!$jobdesk) {
    kembaliKanban('error', 'Jobdesk tidak ditemukan.', $backUrl);
}

$proker = $prokerModel->getById((int) $jobdesk['id_proker']);
if (isJobdeskTerkunci($jobdesk, $proker)) {
    kembaliKanban('error', alasanJobdeskTerkunci($jobdesk, $proker), $backUrl);
}

// Validasi akses:
// - Penerima eksplisit di jobdesk_anggota (Anggota maupun Koordinator) selalu diizinkan
// - Koordinator divisi juga diizinkan pada jobdesk divisinya yang belum punya penerima Anggota
$stmt = $pdo->prepare("SELECT 1 FROM jobdesk_anggota WHERE id_jobdesk = :j AND id_user = :u LIMIT 1");
$stmt->execute(['j' => $idJobdesk, 'u' => $currentUserId]);
$iaPenerima = (bool) $stmt->fetchColumn();

if (!$iaPenerima) {
    $panitiaUser  = $prokerModel->getPanitiaUser($currentUserId, (int) $jobdesk['id_proker']);
    $isKoor       = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
    $isKoorDivisi = $isKoor && ((int) ($panitiaUser['id_divisi'] ?? 0) === (int) ($jobdesk['id_divisi'] ?? -1));

    if (!$isKoorDivisi) {
        kembaliKanban('error', 'Akses ditolak. Kamu bukan penerima jobdesk ini.', $backUrl);
    }

    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM jobdesk_anggota ja
         JOIN panitia_proker pp ON pp.id_user = ja.id_user AND pp.id_proker = :proker
         WHERE ja.id_jobdesk = :j AND pp.jabatan = 'Anggota'"
    );
    $stmt->execute(['j' => $idJobdesk, 'proker' => (int) $jobdesk['id_proker']]);
    if ((int) $stmt->fetchColumn() > 0) {
        kembaliKanban('error', 'Jobdesk ini sudah ditugaskan ke anggota. Status dikelola oleh anggota.', $backUrl);
    }
}

$statusSekarang = $jobdesk['status_kanban'];

/**
 * Helper parsing multi-link & upload multi-file progress.
 */
function prosesLampiranProgress(int $idJobdesk, int $userId, string $backUrl): array
{
    $rawLinks = (array) ($_POST['links'] ?? []);
    $links    = [];
    foreach ($rawLinks as $lnk) {
        $lnk = trim((string) $lnk);
        if ($lnk === '') {
            continue;
        }
        if (!filter_var($lnk, FILTER_VALIDATE_URL) || !preg_match('/^https?:\/\//i', $lnk)) {
            kembaliErrorForm($idJobdesk, 'links', 'Format link tidak valid (harus diawali http:// atau https://).', $backUrl);
        }
        $links[] = $lnk;
    }
    $links = array_values(array_unique($links));

    $files      = [];
    $allowedExt = ['jpg', 'jpeg', 'png', 'webp', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip', 'txt'];
    $maxSize    = 5 * 1024 * 1024;

    if (!empty($_FILES['files']) && is_array($_FILES['files']['name'])) {
        $uploadDir = __DIR__ . '/../uploads/jobdesk/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $total = count($_FILES['files']['name']);
        for ($i = 0; $i < $total; $i++) {
            $err = $_FILES['files']['error'][$i] ?? UPLOAD_ERR_NO_FILE;
            if ($err === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            if ($err !== UPLOAD_ERR_OK) {
                kembaliErrorForm($idJobdesk, 'files', 'Gagal mengunggah salah satu file lampiran.', $backUrl);
            }

            $namaAsli = basename((string) $_FILES['files']['name'][$i]);
            $tmpName  = $_FILES['files']['tmp_name'][$i];
            $size     = (int) ($_FILES['files']['size'][$i] ?? 0);
            $ext      = strtolower(pathinfo($namaAsli, PATHINFO_EXTENSION));

            if (!in_array($ext, $allowedExt, true)) {
                kembaliErrorForm($idJobdesk, 'files', "Format file \"$namaAsli\" tidak didukung. Gunakan gambar, PDF, Office, ZIP, atau TXT.", $backUrl);
            }
            if ($size <= 0 || $size > $maxSize) {
                kembaliErrorForm($idJobdesk, 'files', "Ukuran file \"$namaAsli\" maksimal 5 MB.", $backUrl);
            }

            $namaSimpan = 'jd' . $idJobdesk . '_u' . $userId . '_' . time() . '_' . $i . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
            if (!move_uploaded_file($tmpName, $uploadDir . $namaSimpan)) {
                kembaliErrorForm($idJobdesk, 'files', "Gagal menyimpan file \"$namaAsli\" ke server.", $backUrl);
            }

            $files[] = [
                'nama_asli' => $namaAsli,
                'file'      => $namaSimpan,
                'is_image'  => in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true),
            ];
        }
    }

    return ['links' => $links, 'files' => $files];
}

try {
    if ($action === 'mulai_kerjakan') {
        if ($statusSekarang !== 'To Do') {
            kembaliKanban('error', 'Hanya jobdesk berstatus To Do yang bisa dimulai.', $backUrl);
        }
        $jobdeskModel->pindahKolom($idJobdesk, 'In Progress');
        kembaliKanban('success', 'Jobdesk dimulai! Status dipindahkan ke "In Progress".', $backUrl);
    }

    if ($action === 'update_progress') {
        if ($statusSekarang !== 'In Progress') {
            kembaliKanban('error', 'Update progress hanya bisa dilakukan saat jobdesk berstatus In Progress.', $backUrl);
        }

        $catatan = trim($_POST['catatan'] ?? '');
        if ($catatan === '') {
            kembaliErrorForm($idJobdesk, 'catatan', 'Catatan progress wajib diisi agar Koordinator/Admin tahu apa yang sudah dikerjakan.', $backUrl);
        }

        $rawPersen  = trim((string) ($_POST['persentase'] ?? ''));
        $persentase = null;
        if ($rawPersen !== '') {
            if (!ctype_digit($rawPersen) || (int) $rawPersen < 0 || (int) $rawPersen > 100) {
                kembaliErrorForm($idJobdesk, 'persentase', 'Persentase harus berupa angka antara 0 sampai 100.', $backUrl);
            }
            $persentase = (int) $rawPersen;
        }

        $lampiran = prosesLampiranProgress($idJobdesk, $currentUserId, $backUrl);
        $jobdeskModel->tambahProgress(
            $idJobdesk,
            $currentUserId,
            $catatan,
            $persentase,
            $lampiran['links'],
            $lampiran['files'],
            false
        );

        kembaliKanban('success', 'Laporan progress berhasil disimpan.', $backUrl);
    }

    if ($action === 'ajukan_review') {
        if ($statusSekarang !== 'In Progress') {
            kembaliKanban('error', 'Hanya jobdesk berstatus In Progress yang dapat diajukan review.', $backUrl);
        }

        $catatan         = trim($_POST['catatan'] ?? '');
        $lampiran        = prosesLampiranProgress($idJobdesk, $currentUserId, $backUrl);
        $adaLampiranBaru = !empty($lampiran['links']) || !empty($lampiran['files']);
        $adaBuktiLama    = $jobdeskModel->hasBuktiProgress($idJobdesk);

        if (!$adaLampiranBaru && !$adaBuktiLama) {
            kembaliErrorForm($idJobdesk, 'bukti', 'Lampirkan minimal 1 file/foto atau link hasil kerja sebelum mengajukan Review.', $backUrl);
        }

        if ($catatan === '') {
            $catatan = 'Mengajukan review hasil akhir (100%).';
        }

        $jobdeskModel->pindahKolom($idJobdesk, 'Review');
        $pdo->prepare(
            "UPDATE jobdesk SET status_validasi = 'Menunggu', catatan_validasi = NULL WHERE id_jobdesk = :id"
        )->execute(['id' => $idJobdesk]);

        $jobdeskModel->tambahProgress(
            $idJobdesk,
            $currentUserId,
            $catatan,
            100,
            $lampiran['links'],
            $lampiran['files'],
            true
        );

        kembaliKanban('success', 'Jobdesk diajukan untuk Review (100%) dan masuk antrean validasi.', $backUrl);
    }

    if ($action === 'pindah_kolom') {
        $statusBaru = trim($_POST['status_baru'] ?? '');
        $transisiBoleh = [
            'To Do'       => ['In Progress'],
            'In Progress' => ['To Do', 'Review'],
            'Review'      => ['In Progress'],
            'Done'        => [],
            'Closed'      => [],
        ];
        if (!in_array($statusBaru, $transisiBoleh[$statusSekarang] ?? [], true)) {
            kembaliKanban('error', "Tidak dapat memindahkan jobdesk dari \"$statusSekarang\" ke \"$statusBaru\".", $backUrl);
        }
        $jobdeskModel->pindahKolom($idJobdesk, $statusBaru);
        kembaliKanban('success', "Jobdesk berhasil dipindahkan ke kolom \"$statusBaru\".", $backUrl);
    }

    kembaliKanban('error', 'Aksi tidak dikenali.', $backUrl);
} catch (Throwable $e) {
    kembaliKanban('error', 'Terjadi kesalahan sistem saat memproses jobdesk.', $backUrl);
}
