<?php
date_default_timezone_set('Asia/Jakarta');

// Mencegah XSS
function e($value)
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Format angka ribuan (contoh: 1250 -> 1.250)
function formatPoin($angka)
{
    return number_format((int) $angka, 0, ',', '.');
}

// Nama bulan singkat Bahasa Indonesia (1..12)
function namaBulanSingkat(int $bulan): string
{
    $bulanIndo = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    return $bulanIndo[$bulan] ?? '';
}

// Format tanggal Indonesia singkat (contoh: 2026-10-26 -> 26 Okt 2026)
function formatTanggal($tanggal, $denganHari = false)
{
    if (empty($tanggal)) {
        return 'Belum diatur';
    }
    $hariIndo = [
        'Sunday'    => 'Minggu',
        'Monday'    => 'Senin',
        'Tuesday'   => 'Selasa',
        'Wednesday' => 'Rabu',
        'Thursday'  => 'Kamis',
        'Friday'    => 'Jumat',
        'Saturday'  => 'Sabtu'
    ];

    $ts = strtotime($tanggal);
    if (!$ts) {
        return e($tanggal);
    }

    $tgl = (int) date('j', $ts);
    $bln = namaBulanSingkat((int) date('n', $ts));
    $thn = date('Y', $ts);

    if ($denganHari) {
        $hari = $hariIndo[date('l', $ts)] ?? '';
        return "$hari, $tgl $bln $thn";
    }
    return "$tgl $bln $thn";
}

// Format jam (contoh: "2026-11-01 20:29:33" -> 20:29 WIB)
function formatJam($mulai, $selesai = null)
{
    if (empty($mulai)) {
        return 'Jam belum diatur';
    }

    $parseJam = function ($val) {
        if (empty($val)) return '';
        $val = trim((string) $val);
        if (strpos($val, '-') !== false || strlen($val) > 8) {
            $ts = strtotime($val);
            if ($ts !== false) return date('H:i', $ts);
        }
        return substr($val, 0, 5);
    };

    $m = $parseJam($mulai);
    if (!empty($selesai)) {
        $s = $parseJam($selesai);
        return "$m – $s WIB";
    }
    return "$m WIB";
}

// Inisial Nama (contoh: "Farel Maulana" -> "FM") untuk avatar
function inisialNama($nama)
{
    $kata = preg_split('/\s+/', trim((string) $nama));
    if (count($kata) >= 2) {
        return strtoupper(substr($kata[0], 0, 1) . substr($kata[1], 0, 1));
    }
    return strtoupper(substr($nama, 0, 2));
}

// Render Komponen Badge Status Solid Fill
function renderBadge($teks, $tipe = 'auto')
{
    $labelTampil = ($teks === 'Sah') ? 'Disetujui' : $teks;

    if ($tipe === 'auto') {
        $map = [
            'Sah'                 => 'badge-success',
            'Disetujui'           => 'badge-success',
            'Berjalan'            => 'badge-success',
            'Berlangsung'         => 'badge-success',
            'Aktif'               => 'badge-dark',
            'Menunggu'            => 'badge-warning',
            'Menunggu Validasi'   => 'badge-warning',
            'Ditolak'             => 'badge-danger',
            'Revisi'              => 'badge-warning',
            'Belum Presensi'      => 'badge-neutral',
            'Online'              => 'badge-primary',
            'Offline'             => 'badge-neutral',
            'Rapat'               => 'badge-dark',
            'Hari-H'              => 'badge-primary-dark',
            'Selesai'             => 'badge-neutral',
            'Nonaktif'            => 'badge-neutral',
            'Koreksi Admin'       => 'badge-primary-dark',
            'Koordinator'         => 'badge-dark',
            'Anggota'             => 'badge-primary',
            'To Do'               => 'badge-neutral',
            'In Progress'         => 'badge-primary',
            'Review'              => 'badge-warning',
            'Done'                => 'badge-success',
            'Closed'              => 'badge-dark',
        ];
        $kelas = $map[$teks] ?? 'badge-neutral';
    } else {
        $kelas = 'badge-' . $tipe;
    }

    return '<span class="oes-badge ' . e($kelas) . '">' . e($labelTampil) . '</span>';
}

// Label Role Bahasa Indonesia
function labelRole($role)
{
    $map = [
        'anggota'     => 'Anggota',
        'koordinator' => 'Koordinator',
        'admin'       => 'Admin',
        'super_admin' => 'Super Admin',
    ];
    return $map[$role] ?? ucfirst((string) $role);
}

// Format angka peringkat ordinal (1st, 2nd, 3rd, 4th, ...)
function formatOrdinal(int $peringkat): string
{
    if ($peringkat % 100 >= 11 && $peringkat % 100 <= 13) {
        return $peringkat . 'th';
    }
    return $peringkat . ([1 => 'st', 2 => 'nd', 3 => 'rd'][$peringkat % 10] ?? 'th');
}

// Kelas warna avatar leaderboard berbasis ID pengguna
function kelasAvatarLeaderboard(int $userId): string
{
    return 'lb-avatar-' . ($userId % 6);
}

// Render HTML indikator perubahan tren peringkat leaderboard
function renderTrenPeringkat(?int $perubahan): string
{
    if ($perubahan === null || $perubahan === 0) {
        return '<span class="lb-trend lb-trend-flat">–</span>';
    }
    if ($perubahan > 0) {
        return '<span class="lb-trend lb-trend-up">▲ ' . $perubahan . '</span>';
    }
    return '<span class="lb-trend lb-trend-down">▼ ' . abs($perubahan) . '</span>';
}

// Flash Message Session
function setFlash($type, $pesan)
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $_SESSION['flash'] = [
        'type'  => $type,
        'pesan' => $pesan,
    ];
}

// ============================================================
// Helper Validasi Kunci Tanggal (Proker, Kegiatan, Jobdesk)
// ============================================================

function isProkerTerkunci(?array $proker): bool
{
    if (empty($proker)) {
        return false;
    }
    $status = (string) ($proker['status_proker'] ?? '');
    if (in_array($status, ['Selesai', 'Nonaktif'], true)) {
        return true;
    }
    $tglSelesai = !empty($proker['tanggal_selesai']) ? substr((string) $proker['tanggal_selesai'], 0, 10) : '';
    return ($tglSelesai !== '' && $tglSelesai < date('Y-m-d'));
}

function alasanProkerTerkunci(?array $proker): string
{
    if (empty($proker)) {
        return '';
    }
    $status = (string) ($proker['status_proker'] ?? '');
    if ($status === 'Nonaktif') {
        return 'Program kerja ini berstatus Nonaktif (arsip) sehingga terkunci (hanya lihat).';
    }
    if ($status === 'Selesai') {
        return 'Program kerja ini berstatus Selesai sehingga terkunci (hanya lihat).';
    }
    $tglSelesai = !empty($proker['tanggal_selesai']) ? substr((string) $proker['tanggal_selesai'], 0, 10) : '';
    if ($tglSelesai !== '' && $tglSelesai < date('Y-m-d')) {
        return 'Program kerja ini telah melewati tanggal selesai (' . formatTanggal($tglSelesai) . ') sehingga otomatis terkunci (hanya lihat).';
    }
    return '';
}

function isKegiatanBerakhir(?array $keg): bool
{
    if (empty($keg) || empty($keg['tanggal'])) {
        return false;
    }
    $tgl   = substr((string) $keg['tanggal'], 0, 10);
    $today = date('Y-m-d');
    if ($tgl < $today) {
        return true;
    }
    if ($tgl === $today && !empty($keg['jam_selesai'])) {
        $tsSelesai = strtotime($tgl . ' ' . $keg['jam_selesai']);
        if ($tsSelesai !== false && time() > $tsSelesai) {
            return true;
        }
    }
    return false;
}

function isJobdeskTerkunci(?array $jobdesk, ?array $proker = null): bool
{
    if ($proker !== null && isProkerTerkunci($proker)) {
        return true;
    }
    if (empty($jobdesk)) {
        return false;
    }
    $statusKanban = (string) ($jobdesk['status_kanban'] ?? '');
    if ($statusKanban === 'Closed') {
        return true;
    }
    $deadline = !empty($jobdesk['deadline']) ? substr((string) $jobdesk['deadline'], 0, 10) : '';
    if ($deadline !== '' && $deadline < date('Y-m-d') && !in_array($statusKanban, ['Done', 'Closed'], true)) {
        return true;
    }
    return false;
}

function alasanJobdeskTerkunci(?array $jobdesk, ?array $proker = null): string
{
    if ($proker !== null && isProkerTerkunci($proker)) {
        return alasanProkerTerkunci($proker);
    }
    if (empty($jobdesk)) {
        return '';
    }
    $statusKanban = (string) ($jobdesk['status_kanban'] ?? '');
    if ($statusKanban === 'Closed') {
        return 'Jobdesk ini sudah ditutup (Closed) sehingga tidak dapat diubah lagi.';
    }
    $deadline = !empty($jobdesk['deadline']) ? substr((string) $jobdesk['deadline'], 0, 10) : '';
    if ($deadline !== '' && $deadline < date('Y-m-d') && !in_array($statusKanban, ['Done', 'Closed'], true)) {
        return 'Tenggat waktu jobdesk (' . formatTanggal($deadline) . ') telah berakhir sehingga otomatis terkunci.';
    }
    return '';
}

function tanggalMinimalBaru(?array $proker): string
{
    $today = date('Y-m-d');
    $mulai = !empty($proker['tanggal_mulai']) ? substr((string) $proker['tanggal_mulai'], 0, 10) : '';
    if ($mulai !== '' && $mulai > $today) {
        return $mulai;
    }
    return $today;
}

function validasiTanggalDalamProker(string $tanggal, ?array $proker, bool $minimalHariIni = true, string $label = 'Tanggal'): ?string
{
    $today = date('Y-m-d');
    if ($minimalHariIni && $tanggal < $today) {
        return $label . ' (' . formatTanggal($tanggal) . ') minimal hari ini (' . formatTanggal($today) . '), tidak boleh tanggal kemarin atau yang sudah lewat.';
    }
    if ($proker) {
        $mulai   = !empty($proker['tanggal_mulai']) ? substr((string) $proker['tanggal_mulai'], 0, 10) : '';
        $selesai = !empty($proker['tanggal_selesai']) ? substr((string) $proker['tanggal_selesai'], 0, 10) : '';
        if (($mulai !== '' && $tanggal < $mulai) || ($selesai !== '' && $tanggal > $selesai)) {
            return $label . ' (' . formatTanggal($tanggal) . ') harus berada dalam batas waktu program kerja (' . formatTanggal($mulai) . ' s/d ' . formatTanggal($selesai) . ').';
        }
    }
    return null;
}

function validasiJadwalWaktuKegiatan(?string $tanggal, ?string $jamMulai, ?string $jamSelesai): ?string
{
    $tgl = $tanggal ? substr(trim($tanggal), 0, 10) : '';
    $jm  = $jamMulai ? substr(trim($jamMulai), 0, 5) : '';
    $js  = $jamSelesai ? substr(trim($jamSelesai), 0, 5) : '';

    if ($tgl === '' && ($jm !== '' || $js !== '')) {
        return 'Harap pilih tanggal pelaksanaan jika mengisi jam mulai atau jam selesai kegiatan.';
    }
    if ($jm !== '' && $tgl === date('Y-m-d')) {
        $nowHm = date('H:i');
        if ($jm < $nowHm) {
            return 'Untuk kegiatan hari ini (' . formatTanggal($tgl) . '), jam mulai (' . $jm . ') tidak boleh lebih awal dari jam sekarang (' . $nowHm . ').';
        }
    }
    if ($jm !== '' && $js !== '' && $js <= $jm) {
        return 'Jam selesai kegiatan (' . $js . ') harus setelah jam mulai (' . $jm . ').';
    }
    return null;
}

// ============================================================
// Helper Konversi & Optimasi Gambar ke WebP (Ringan & Cepat)
// ============================================================

function _simpanGdKeWebp($src, string $destPath, int $maxDim, int $quality): bool
{
    if (!$src || !function_exists('imagewebp')) {
        return false;
    }

    $origW = imagesx($src);
    $origH = imagesy($src);
    if ($origW <= 0 || $origH <= 0) {
        return false;
    }

    // Pastikan palette image (PNG-8) diubah ke truecolor agar imagewebp tidak gagal
    if (!imageistruecolor($src) && function_exists('imagepalettetotruecolor')) {
        imagepalettetotruecolor($src);
    }

    $targetW = $origW;
    $targetH = $origH;
    if ($maxDim > 0 && ($origW > $maxDim || $origH > $maxDim)) {
        $ratio   = min($maxDim / $origW, $maxDim / $origH);
        $targetW = max(1, (int) round($origW * $ratio));
        $targetH = max(1, (int) round($origH * $ratio));
    }

    if ($targetW !== $origW || $targetH !== $origH) {
        $dst = imagecreatetruecolor($targetW, $targetH);
        if (!$dst) {
            return false;
        }
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        $transparent = imagecolorallocatealpha($dst, 0, 0, 0, 127);
        imagefilledrectangle($dst, 0, 0, $targetW, $targetH, $transparent);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);
        $ok = @imagewebp($dst, $destPath, $quality);
        unset($dst);
        return (bool) $ok;
    }

    imagealphablending($src, false);
    imagesavealpha($src, true);
    return (bool) @imagewebp($src, $destPath, $quality);
}

function konversiGambarKeWebp(string $sourcePath, string $destPath, int $maxDim = 1600, int $quality = 82): bool
{
    if (!is_file($sourcePath) || !function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
        return false;
    }

    $raw = @file_get_contents($sourcePath);
    if ($raw === false || $raw === '') {
        return false;
    }

    $src = @imagecreatefromstring($raw);
    if (!$src) {
        return false;
    }

    // Koreksi rotasi EXIF foto kamera HP (JPEG)
    if (function_exists('exif_read_data') && function_exists('imagerotate')) {
        $exif = @exif_read_data($sourcePath);
        $ori  = (int) ($exif['Orientation'] ?? 1);
        if ($ori === 3) {
            $rot = @imagerotate($src, 180, 0);
            if ($rot) $src = $rot;
        } elseif ($ori === 6) {
            $rot = @imagerotate($src, -90, 0);
            if ($rot) $src = $rot;
        } elseif ($ori === 8) {
            $rot = @imagerotate($src, 90, 0);
            if ($rot) $src = $rot;
        }
    }

    $ok = _simpanGdKeWebp($src, $destPath, $maxDim, $quality);
    unset($src);
    return $ok;
}

function konversiBinaryKeWebp(string $binaryData, string $destPath, int $maxDim = 960, int $quality = 82): bool
{
    if ($binaryData === '' || !function_exists('imagewebp') || !function_exists('imagecreatefromstring')) {
        return false;
    }

    $src = @imagecreatefromstring($binaryData);
    if (!$src) {
        return false;
    }

    $ok = _simpanGdKeWebp($src, $destPath, $maxDim, $quality);
    unset($src);
    return $ok;
}

require_once __DIR__ . '/storage.php';
