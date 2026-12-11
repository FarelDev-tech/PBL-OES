<?php
// === DIAGNOSA SEMENTARA: hapus 3 baris ini setelah masalah ketemu ===
ini_set('display_errors','1'); error_reporting(E_ALL); set_time_limit(10);
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/PresensiModel.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/LeaderboardModel.php';

requireLogin();

$userId      = (int) $_SESSION['user_id'];
$currentRole = $_SESSION['role'] ?? 'anggota';

$presensiModel = new PresensiModel($pdo);
$stats         = $presensiModel->getStatistikUser($userId);
$globalSummary = $presensiModel->getDashboardSummary();

// Data leaderboard (komponen baru: Top 3 + 5 peringkat berikutnya)
$peringkat   = (new LeaderboardModel($pdo))->getPeringkatDenganTren();
$isAdmin     = isAdminRole($currentRole);
$namaCakupan = 'Semua Proker';

$pageTitle    = 'Dashboard';
$activeMenu   = 'dashboard';
$activeProker = null;
unset($_SESSION['active_proker_id'], $_SESSION['active_role']);

include __DIR__ . '/../../includes/header.php';
?>

<div class="mb-6">
    <h1 class="text-2xl font-bold text-oes-neutral-900">Selamat Datang, <?php echo e($_SESSION['nama'] ?? 'Fungsionaris'); ?>!</h1>
    <p class="text-sm text-oes-neutral-500 mt-1">Pantau keaktifan presensi kehadiran dan perolehan poin kontribusimu di organisasi.</p>
</div>

<?php if (isAdminRole($currentRole)): ?>
<div class="mb-8">
    <div class="flex items-center justify-between mb-3">
        <h2 class="text-xs font-bold text-oes-neutral-500 uppercase tracking-wider">Ringkasan Eksekutif Organisasi (Materialized View)</h2>
        <span class="text-xs font-medium text-oes-neutral-400 bg-oes-neutral-100 px-2 py-0.5 rounded">mv_dashboard_summary</span>
    </div>
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
        <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-5 shadow-sm">
            <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Proker Aktif</span>
            <div class="text-2xl lg:text-3xl font-bold text-oes-primary-800 mt-2"><?php echo (int) ($globalSummary['total_proker_aktif'] ?? 0); ?></div>
        </div>
        <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-5 shadow-sm">
            <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Anggota Aktif</span>
            <div class="text-2xl lg:text-3xl font-bold text-oes-primary-800 mt-2"><?php echo (int) ($globalSummary['total_anggota_aktif'] ?? 0); ?></div>
        </div>
        <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-5 shadow-sm">
            <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Presensi Disetujui</span>
            <div class="text-2xl lg:text-3xl font-bold text-oes-primary-800 mt-2"><?php echo (int) ($globalSummary['total_presensi_disetujui'] ?? 0); ?></div>
        </div>
        <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-5 shadow-sm">
            <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Total Poin Organisasi</span>
            <div class="text-2xl lg:text-3xl font-bold text-oes-primary-800 mt-2"><?php echo formatPoin((int) ($globalSummary['total_poin_terdistribusi'] ?? 0)); ?></div>
        </div>
    </div>
</div>
<?php endif; ?>

<?php $isSuperAdmin = ($currentRole === 'super_admin'); ?>
<!-- Kartu statistik ringkas -->
<div class="grid grid-cols-1 <?php echo $isSuperAdmin ? 'md:grid-cols-2' : 'md:grid-cols-3'; ?> gap-6 mb-8">
    <?php if (!$isSuperAdmin): ?>
    <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-6 shadow-sm">
        <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Total Poin Anda</span>
        <div class="flex items-baseline gap-2 mt-3">
            <span class="text-3xl lg:text-4xl font-bold text-oes-primary-800"><?php echo formatPoin($stats['total_poin']); ?></span>
            <span class="text-sm font-medium text-oes-neutral-500">poin</span>
        </div>
    </div>
    <?php endif; ?>

    <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-6 shadow-sm">
        <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Kegiatan Dihadiri (Disetujui)</span>
        <div class="flex items-baseline gap-2 mt-3">
            <span class="text-3xl lg:text-4xl font-bold text-oes-primary-800"><?php echo $stats['total_hadir']; ?></span>
            <span class="text-sm font-medium text-oes-neutral-500">kegiatan</span>
        </div>
    </div>

    <div class="bg-white border border-oes-neutral-200 rounded-oes-lg p-6 shadow-sm">
        <span class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">Menunggu Validasi</span>
        <div class="flex items-baseline gap-2 mt-3">
            <span class="text-3xl lg:text-4xl font-bold text-oes-primary-800"><?php echo $stats['total_menunggu']; ?></span>
            <span class="text-sm font-medium text-oes-neutral-500">antrean</span>
        </div>
    </div>
</div>

<!-- Leaderboard (Top 3 + ringkasan; versi lengkap di halaman Leaderboard) -->
<div class="mb-8">
    <div class="mb-3">
        <h2 class="text-lg font-bold text-oes-neutral-900">Leaderboard Poin</h2>
        <p class="text-xs text-oes-neutral-500 mt-1">Peringkat transparansi keaktifan anggota berdasarkan akumulasi presensi valid.</p>
    </div>
    <?php
    $lbBatasBaris       = 5;
    $lbLinkSelengkapnya = $basePath . 'leaderboard/index.php';
    include __DIR__ . '/../../includes/leaderboard_podium.php';
    ?>
</div>

<?php
include __DIR__ . '/../../includes/footer.php';
?>
