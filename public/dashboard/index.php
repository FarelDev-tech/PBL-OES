<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/LeaderboardModel.php';

// Leaderboard bersifat transparan: semua pengguna yang login boleh melihat.
requireLogin();

$lbModel = new LeaderboardModel($pdo);
$userId  = (int) $_SESSION['user_id'];
$isAdmin = isAdminRole();

// Filter proker (kosong = semua proker)
$filterProker = isset($_GET['proker_id']) && ctype_digit((string) $_GET['proker_id']) && (int) $_GET['proker_id'] > 0
    ? (int) $_GET['proker_id']
    : null;
$prokerTerpilih = $filterProker ? $lbModel->findProker($filterProker) : null;
if ($filterProker && !$prokerTerpilih) {
    $filterProker = null;
}

// Pertahankan konteks proker aktif untuk header/sidebar (sama seperti halaman lain).
$activeProker = null;
if (!empty($_SESSION['active_proker_id'])) {
    $activeProker = $lbModel->findProker((int) $_SESSION['active_proker_id']);
}

$daftarProker = $lbModel->listProker();
$peringkat    = $lbModel->getPeringkatDenganTren($filterProker);
$totalPeserta = count($peringkat);

// Baris milik user yang sedang login (admin tidak masuk peringkat)
$saya = null;
foreach ($peringkat as $r) {
    if ((int) $r['id_user'] === $userId) {
        $saya = $r;
        break;
    }
}
$mingguan = $saya ? $lbModel->getPoinMingguan($userId, $filterProker, 8) : [];
$maxMingguan = 1;
foreach ($mingguan as $m) {
    $maxMingguan = max($maxMingguan, $m['poin']);
}
$podium = array_slice($peringkat, 0, 3);

$pageTitle  = 'Leaderboard';
$activeMenu = 'leaderboard';
include __DIR__ . '/../../includes/header.php';
include __DIR__ . '/../../includes/leaderboard_styles.php';

$namaCakupan = $prokerTerpilih ? $prokerTerpilih['nama_proker'] : 'Semua Proker';
?>
<style>
    .lb-head { display:flex; flex-wrap:wrap; gap:12px; align-items:flex-end; justify-content:space-between; margin-bottom:20px; }
    .lb-head h1 { font-size:22px; font-weight:700; margin:0 0 4px; color:var(--lb-p900); }
    .lb-sub { font-size:13px; color:var(--lb-n500); margin:0; }
    .lb-tools { display:flex; flex-wrap:wrap; gap:8px; align-items:center; }
    .lb-tools select, .lb-tools input[type=search] { padding:8px 14px; border:1px solid var(--lb-n200); border-radius:var(--lb-r-full); font-size:13px; font-family:inherit; color:var(--lb-p900); background:#fff; min-width:0; }
    .lb-tools select:focus, .lb-tools input[type=search]:focus { outline:none; border-color:var(--lb-p500); }
    .lb-tools .btn { text-decoration:none; display:inline-flex; align-items:center; font-size:13px; border-radius:var(--lb-r-full); }

    /* ===== Kartu ringkasan & grafik ===== */
    .lb-cards { display:grid; grid-template-columns:repeat(auto-fit, minmax(190px, 1fr)); gap:14px; margin:20px 0; }
    .lb-card { background:#fff; border:1px solid var(--lb-n200); border-radius:var(--lb-r-2xl); padding:16px; box-shadow:var(--lb-shadow); }
    .lb-card-label { font-size:12px; color:var(--lb-n500); margin-bottom:6px; }
    .lb-card-value { font-size:26px; font-weight:700; line-height:1.1; color:var(--lb-p900); }
    .lb-card-note { font-size:12px; color:var(--lb-n500); margin-top:6px; }
    .lb-panel { background:#fff; border:1px solid var(--lb-n200); border-radius:var(--lb-r-2xl); padding:16px; margin-bottom:20px; box-shadow:var(--lb-shadow); }
    .lb-panel h2 { font-size:15px; font-weight:600; margin:0 0 14px; color:var(--lb-p900); }
    .lb-chart { display:flex; align-items:flex-end; gap:8px; height:170px; padding-top:20px; }
    .lb-bar-col { flex:1; display:flex; flex-direction:column; align-items:center; justify-content:flex-end; height:100%; min-width:0; }
    .lb-bar-val { font-size:11px; font-weight:600; color:var(--lb-p900); margin-bottom:3px; }
    .lb-bar { width:100%; max-width:38px; background:var(--lb-p500); border-radius:6px 6px 0 0; min-height:2px; }
    .lb-bar.nol { background:var(--lb-n200); }
    .lb-bar-lbl { font-size:10px; color:var(--lb-n500); margin-top:6px; white-space:nowrap; }
    .lb-print-title { display:none; }

    @media print {
        .oes-sidebar, .oes-topbar, .lb-noprint, .flash-banner { display:none !important; }
        .app-main, .page-content { margin:0 !important; padding:0 !important; width:100% !important; }
        .lb-print-title { display:block; margin-bottom:12px; font-size:12px; }
        .lb-panel, .lb-card { break-inside:avoid; box-shadow:none; }
    }
</style>

<div class="lb-head">
    <div>
        <h1>Leaderboard Keaktifan</h1>
        <p class="lb-sub">Peringkat berdasarkan poin yang sudah divalidasi — <strong><?php echo e($namaCakupan); ?></strong></p>
    </div>

    <div class="lb-tools lb-noprint">
        <form method="get" action="" id="lb-filter-form" style="display:flex; gap:8px;">
            <select name="proker_id" onchange="this.form.submit()" aria-label="Filter proker">
                <option value="">Semua Proker</option>
                <?php foreach ($daftarProker as $p): ?>
                    <option value="<?php echo (int) $p['id_proker']; ?>" <?php echo $filterProker === (int) $p['id_proker'] ? 'selected' : ''; ?>>
                        <?php echo e($p['nama_proker']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
        <input type="search" id="lb-cari" placeholder="Cari nama<?php echo $isAdmin ? ' / NIM' : ''; ?>…" aria-label="Cari anggota">
        <?php if ($isAdmin): ?>
            <a class="btn btn-dark" href="export.php<?php echo $filterProker ? '?proker_id=' . $filterProker : ''; ?>">Ekspor Excel (CSV)</a>
        <?php endif; ?>
        <button type="button" class="btn btn-outline" onclick="window.print()">Cetak / PDF</button>
    </div>
</div>

<p class="lb-print-title">Rekap Leaderboard Keaktifan — <?php echo e($namaCakupan); ?> — dicetak <?php echo e(formatTanggal(date('Y-m-d'))); ?></p>

<?php
$lbBatasBaris = null;            // tampilkan seluruh anggota
$lbLinkSelengkapnya = null;
include __DIR__ . '/../../includes/leaderboard_podium.php';
?>

<!-- Ringkasan pribadi -->
<?php if ($saya): ?>
<div class="lb-cards">
    <div class="lb-card">
        <div class="lb-card-label">Peringkat Kamu</div>
        <div class="lb-card-value">#<?php echo (int) $saya['peringkat']; ?> <small style="font-size:13px; font-weight:400;">dari <?php echo (int) $totalPeserta; ?></small></div>
        <div class="lb-card-note"><?php echo lbTren($saya['perubahan']); ?> dibanding awal minggu</div>
    </div>
    <div class="lb-card">
        <div class="lb-card-label">Total Poin</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['total_poin']); ?></div>
        <div class="lb-card-note">Seluruh poin tervalidasi</div>
    </div>
    <div class="lb-card">
        <div class="lb-card-label">Poin Valid Presensi</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['poin_presensi']); ?></div>
        <div class="lb-card-note"><?php echo (int) $saya['kali_presensi']; ?> kehadiran disetujui</div>
    </div>
    <div class="lb-card">
        <div class="lb-card-label">Poin Lainnya</div>
        <div class="lb-card-value"><?php echo formatPoin($saya['poin_lainnya']); ?></div>
        <div class="lb-card-note">Koreksi admin &amp; penghargaan</div>
    </div>
</div>

<div class="lb-panel">
    <h2>Akumulasi Poin Mingguan (Kamu)</h2>
    <div class="lb-chart" role="img" aria-label="Grafik poin per minggu, 8 minggu terakhir">
        <?php foreach ($mingguan as $m):
            $tinggi = $m['poin'] > 0 ? max(4, (int) round($m['poin'] / $maxMingguan * 100)) : 2; ?>
            <div class="lb-bar-col" title="Minggu <?php echo e($m['label']); ?>: <?php echo (int) $m['poin']; ?> poin (kumulatif <?php echo (int) $m['kumulatif']; ?>)">
                <span class="lb-bar-val"><?php echo $m['poin'] > 0 ? (int) $m['poin'] : ''; ?></span>
                <div class="lb-bar <?php echo $m['poin'] > 0 ? '' : 'nol'; ?>" style="height:<?php echo $tinggi; ?>%;"></div>
                <span class="lb-bar-lbl"><?php echo e($m['label']); ?></span>
            </div>
        <?php endforeach; ?>
    </div>
    <p class="lb-sub" style="margin-top:10px;">Poin yang kamu peroleh tiap minggu (8 minggu terakhir, label = hari Senin).</p>
</div>
<?php elseif ($isAdmin): ?>
<div class="lb-card" style="margin:20px 0;">
    <div class="lb-card-label">Akun <?php echo e(labelRole($_SESSION['role'] ?? 'admin')); ?></div>
    <div class="lb-card-note" style="margin-top:0;">Akun admin tidak ikut dalam peringkat. Terdapat <strong><?php echo (int) $totalPeserta; ?></strong> anggota aktif pada cakupan ini; gunakan tombol ekspor untuk rekap LPJ.</div>
</div>
<?php elseif ($filterProker): ?>
<div class="lb-card" style="margin:20px 0;">
    <div class="lb-card-note" style="margin-top:0;">Kamu belum terdaftar sebagai panitia pada proker ini, sehingga tidak muncul di peringkatnya.</div>
</div>
<?php endif; ?>



<?php include __DIR__ . '/../../includes/footer.php'; ?>
