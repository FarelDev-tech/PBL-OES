<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/LeaderboardModel.php';

// Leaderboard bersifat transparan: semua pengguna yang login boleh melihat.
requireLogin();

$prokerModel = new ProkerModel($pdo);
$lbModel     = new LeaderboardModel($pdo);
$userId      = (int) $_SESSION['user_id'];
$isAdmin     = isAdminRole();

// Pertahankan konteks proker aktif untuk header/sidebar bila ada.
$activeProker = null;
if (!empty($_SESSION['active_proker_id'])) {
    $activeProker = $prokerModel->getById((int) $_SESSION['active_proker_id']);
}

$peringkat    = $lbModel->getPeringkatDenganTren();
$totalPeserta = count($peringkat);

// Baris milik user yang sedang login (admin tidak masuk peringkat).
$saya = null;
foreach ($peringkat as $r) {
    if ((int) $r['id_user'] === $userId) {
        $saya = $r;
        break;
    }
}

$mingguan    = $saya ? $lbModel->getPoinMingguan($userId, 8) : [];
$maxMingguan = 1;
foreach ($mingguan as $m) {
    $maxMingguan = max($maxMingguan, $m['poin']);
}

$pageTitle  = 'Leaderboard';
$activeMenu = 'leaderboard';
include __DIR__ . '/../../includes/header.php';
?>

<header class="lb-head">
    <h1 class="lb-head-title">Leaderboard Keaktifan</h1>
    <p class="lb-sub">Peringkat keseluruhan anggota berdasarkan akumulasi poin presensi, jobdesk, dan kontribusi tervalidasi.</p>
</header>

<?php
$lbBatasBaris       = null;
$lbLinkSelengkapnya = null;
include __DIR__ . '/../../includes/leaderboard_podium.php';
?>

<!-- Ringkasan pribadi -->
<?php if ($saya): ?>
<section class="lb-cards" aria-label="Ringkasan Poin Pribadi">
    <article class="lb-card">
        <div class="lb-card-label">Peringkat Kamu</div>
        <div class="lb-card-value">
            #<?php echo (int) $saya['peringkat']; ?>
            <small class="lb-card-value-sub">dari <?php echo (int) $totalPeserta; ?></small>
        </div>
        <div class="lb-card-note"><?php echo renderTrenPeringkat($saya['perubahan']); ?> dibanding awal minggu</div>
    </article>
    <article class="lb-card">
        <div class="lb-card-label">Total Poin</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['total_poin']); ?></div>
        <div class="lb-card-note">Seluruh poin tervalidasi</div>
    </article>
    <article class="lb-card">
        <div class="lb-card-label">Poin Valid Presensi</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['poin_presensi']); ?></div>
        <div class="lb-card-note"><?php echo (int) $saya['kali_presensi']; ?> kehadiran disetujui</div>
    </article>
    <article class="lb-card">
        <div class="lb-card-label">Poin Valid Jobdesk</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['poin_jobdesk'] ?? 0); ?></div>
        <div class="lb-card-note"><?php echo (int) ($saya['kali_jobdesk'] ?? 0); ?> jobdesk disetujui</div>
    </article>
    <article class="lb-card">
        <div class="lb-card-label">Poin Lainnya</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['poin_lainnya']); ?></div>
        <div class="lb-card-note">Koreksi admin &amp; penghargaan</div>
    </article>
</section>

<section class="lb-panel" aria-label="Grafik Akumulasi Poin Mingguan">
    <h2>Akumulasi Poin Mingguan (Kamu)</h2>
    <div class="lb-chart" role="img" aria-label="Grafik poin per minggu, 8 minggu terakhir">
        <?php foreach ($mingguan as $m):
            $tinggi = $m['poin'] > 0 ? max(4, (int) round($m['poin'] / $maxMingguan * 100)) : 2; ?>
            <div class="lb-bar-col" title="Minggu <?php echo e($m['label']); ?>: <?php echo (int) $m['poin']; ?> poin (kumulatif <?php echo (int) $m['kumulatif']; ?>)">
                <span class="lb-bar-val"><?php echo $m['poin'] > 0 ? (int) $m['poin'] : ''; ?></span>
                <div class="lb-bar <?php echo $m['poin'] > 0 ? '' : 'lb-bar-empty'; ?>" style="height: <?php echo $tinggi; ?>%;"></div>
                <span class="lb-bar-lbl"><?php echo e($m['label']); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="lb-sub lb-panel-note">Poin yang kamu peroleh tiap minggu (8 minggu terakhir, label = hari Senin).</p>
</section>
<?php elseif ($isAdmin): ?>
<section class="lb-card lb-card-solo" aria-label="Informasi Akun Admin">
    <div class="lb-card-label">Akun <?php echo e(labelRole($_SESSION['role'] ?? 'admin')); ?></div>
    <div class="lb-card-note lb-card-note-plain">Akun admin tidak ikut dalam peringkat. Terdapat <strong><?php echo (int) $totalPeserta; ?></strong> anggota aktif yang tercatat pada leaderboard saat ini.</div>
</section>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
