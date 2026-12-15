<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';

requireLogin();

$pageTitle     = 'Validasi Presensi';
$activeMenu    = 'validasi';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$sessionRole   = $_SESSION['role'] ?? 'anggota';
$isAdmin       = isAdminRole($sessionRole);

$prokerModel   = new ProkerModel($pdo);
$presensiModel = new PresensiModel($pdo);

$selectedProkerId   = (int) ($_GET['proker_id'] ?? 0);
$selectedKegiatanId = (int) ($_GET['kegiatan_id'] ?? 0);
$keywordProker      = trim($_GET['q'] ?? '');
$keywordSesi        = trim($_GET['q_sesi'] ?? '');
$tanggalFilter      = trim($_GET['tgl'] ?? '');
$forceProkerList    = (($_GET['view'] ?? '') === 'proker');

if ($forceProkerList) {
    $selectedProkerId   = 0;
    $selectedKegiatanId = 0;
}

$activeProker      = null;
$activeKegiatan    = null;
$idDivisiKoor      = 0;
$namaDivisiKoor    = '';
$ringkasanProker   = [];
$ringkasanSesi     = [];
$antreanPresensi   = [];
$subJudulHalaman   = '';

if ($isAdmin) {
    $countPresensiWait = $presensiModel->getAntreanCount($sessionRole, $currentUserId);
    $subJudulHalaman   = 'Pilih program kerja dan sesi kegiatan untuk memvalidasi bukti selfie kehadiran para Koordinator Divisi.';

    if ($selectedProkerId > 0) {
        $activeProker = $prokerModel->getById($selectedProkerId);
        if (!$activeProker) {
            setFlash('error', 'Program kerja tidak ditemukan.');
            header('Location: validasi.php');
            exit;
        }
    }
} else {
    $daftarProkerUser   = $prokerModel->getProkerByUser($currentUserId);
    $daftarProkerTopbar = $daftarProkerUser;

    $prokerKoorMap = [];
    foreach ($daftarProkerUser as $pk) {
        if (($pk['jabatan'] ?? '') === 'Koordinator') {
            $prokerKoorMap[(int) $pk['id_proker']] = $pk;
        }
    }

    if (empty($prokerKoorMap)) {
        setFlash('error', 'Halaman Validasi Presensi hanya dapat diakses oleh Koordinator Divisi atau Admin.');
        header('Location: ../dashboard/index.php');
        exit;
    }

    if ($selectedProkerId > 0) {
        if (!isset($prokerKoorMap[$selectedProkerId])) {
            setFlash('error', 'Anda bukan Koordinator pada program kerja tersebut.');
            header('Location: validasi.php?view=proker');
            exit;
        }
        $_SESSION['active_proker_id'] = $selectedProkerId;
        $koorInfo       = $prokerKoorMap[$selectedProkerId];
        $idDivisiKoor   = (int) ($koorInfo['id_divisi'] ?? 0);
        $namaDivisiKoor = $koorInfo['nama_divisi'] ?? '';
        $activeProker   = $prokerModel->getById($selectedProkerId);
    }

    $countPresensiWait = $presensiModel->getAntreanCount('koordinator', $currentUserId);
    $subJudulHalaman   = $namaDivisiKoor !== ''
        ? 'Pilih sesi kegiatan untuk memeriksa bukti selfie kehadiran anggota pada ' . $namaDivisiKoor . '.'
        : 'Pilih program kerja dan sesi kegiatan untuk memeriksa bukti selfie kehadiran anggota divisi Anda.';
}

// Tentukan tahap tampilan: 1 = Daftar Proker, 2 = Daftar Tanggal/Sesi, 3 = Daftar Antrean Presensi
$viewLevel = 1;
if ($selectedProkerId > 0 && $activeProker) {
    if ($selectedKegiatanId > 0) {
        $cekKeg = $prokerModel->getDetailKegiatan($selectedKegiatanId);
        $validKeg = $cekKeg && (int) $cekKeg['id_proker'] === $selectedProkerId;
        if ($validKeg && !$isAdmin) {
            $validKeg = empty($cekKeg['id_divisi']) || (int) $cekKeg['id_divisi'] === $idDivisiKoor;
        }
        if ($validKeg) {
            $activeKegiatan = $cekKeg;
            $viewLevel      = 3;
        } else {
            setFlash('error', 'Sesi kegiatan tidak ditemukan pada program kerja ini.');
            header('Location: validasi.php?proker_id=' . $selectedProkerId);
            exit;
        }
    } else {
        $viewLevel = 2;
    }
}

if ($viewLevel === 1) {
    $ringkasanProker = $presensiModel->getRingkasanProkerValidasi($isAdmin, $currentUserId, $keywordProker);
} elseif ($viewLevel === 2) {
    $ringkasanSesi = $presensiModel->getRingkasanSesiValidasi($selectedProkerId, $isAdmin, $idDivisiKoor, $keywordSesi, $tanggalFilter);
} else {
    $antreanPresensi = $isAdmin
        ? $presensiModel->getAntreanAdmin($selectedProkerId, $selectedKegiatanId)
        : $presensiModel->getAntreanKoordinator($selectedProkerId, $idDivisiKoor, $selectedKegiatanId);
}

$bulanSingkatMap = [
    '01' => 'JAN', '02' => 'FEB', '03' => 'MAR', '04' => 'APR',
    '05' => 'MEI', '06' => 'JUN', '07' => 'JUL', '08' => 'AGT',
    '09' => 'SEP', '10' => 'OKT', '11' => 'NOV', '12' => 'DES',
];

include __DIR__ . '/../../includes/header.php';
?>

<?php if ($viewLevel === 2): ?>
    <div style="margin-bottom: 16px;">
        <a href="validasi.php?view=proker" class="link-action" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 500; text-decoration: none; color: var(--oes-neutral-600); font-size: 13px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Kembali ke Daftar Program Kerja
        </a>
    </div>
<?php elseif ($viewLevel === 3): ?>
    <div style="margin-bottom: 16px;">
        <a href="validasi.php?proker_id=<?php echo $selectedProkerId; ?>" class="link-action" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 500; text-decoration: none; color: var(--oes-neutral-600); font-size: 13px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Kembali ke Daftar Sesi
        </a>
    </div>
<?php endif; ?>

<div class="mb-6 val-page-header">
    <h1 class="text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Validasi Presensi Kehadiran</h1>
    <p class="text-sm text-oes-neutral-500"><?php echo e($subJudulHalaman); ?></p>
</div>

<?php if ($viewLevel === 1): ?>
    <!-- TAHAP 1: DAFTAR PROGRAM KERJA -->
    <form method="get" action="" class="oes-filter-bar mb-5">
        <input type="hidden" name="view" value="proker">
        <input type="text" name="q" class="form-control w-full sm:flex-1 sm:min-w-[240px]"
               placeholder="Cari nama program kerja atau periode..."
               value="<?php echo e($keywordProker); ?>">
        <button type="submit" class="btn btn-dark btn-sm">Cari</button>
        <?php if ($keywordProker !== ''): ?>
            <a href="validasi.php?view=proker" class="btn btn-outline btn-sm">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($ringkasanProker)): ?>
        <div class="empty-state">
            <div class="empty-state-title">
                <?php echo $keywordProker !== '' ? 'Program Kerja Tidak Ditemukan' : 'Belum Ada Program Kerja'; ?>
            </div>
            <div class="empty-state-desc">
                <?php echo $keywordProker !== ''
                    ? 'Tidak ada program kerja yang cocok dengan kata kunci "' . e($keywordProker) . '".'
                    : 'Belum ada program kerja aktif untuk divalidasi saat ini.'; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="val-proker-grid">
            <?php foreach ($ringkasanProker as $pk): ?>
                <?php
                $idPk       = (int) $pk['id_proker'];
                $totalSesi  = (int) ($pk['total_sesi'] ?? 0);
                $totalPr    = (int) ($pk['total_presensi'] ?? 0);
                $jmlTunggu  = (int) ($pk['menunggu'] ?? 0);
                $jmlSetuju  = (int) ($pk['disetujui'] ?? 0);
                $jmlTolak   = (int) ($pk['ditolak'] ?? 0);
                ?>
                <article class="val-proker-card oes-card-clickable"
                         data-card-href="validasi.php?proker_id=<?php echo $idPk; ?>"
                         tabindex="0"
                         role="link"
                         aria-label="Buka daftar sesi <?php echo e($pk['nama_proker']); ?>">
                    <div class="val-proker-card-head">
                        <div class="min-w-0 flex-1">
                            <h2 class="val-proker-title"><?php echo e($pk['nama_proker']); ?></h2>
                            <div class="val-proker-sub">
                                Periode <?php echo e($pk['periode'] ?? '2026/2027'); ?>
                                <?php if (!empty($pk['tanggal_mulai']) && !empty($pk['tanggal_selesai'])): ?>
                                    &middot; <?php echo formatTanggal($pk['tanggal_mulai']); ?> – <?php echo formatTanggal($pk['tanggal_selesai']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <div class="val-proker-badges">
                            <?php if (!$isAdmin && !empty($pk['nama_divisi_koor'])): ?>
                                <span class="oes-badge badge-dark"><?php echo e($pk['nama_divisi_koor']); ?></span>
                            <?php endif; ?>
                            <?php echo renderBadge($pk['status_proker']); ?>
                        </div>
                    </div>

                    <div class="val-proker-status-row">
                        <?php if ($jmlTunggu > 0): ?>
                            <span class="val-pill-status is-warning"><?php echo $jmlTunggu; ?> Menunggu Validasi</span>
                        <?php elseif ($totalPr > 0 && $jmlTolak === 0): ?>
                            <span class="val-pill-status is-success">Semua Tervalidasi</span>
                        <?php elseif ($totalPr > 0): ?>
                            <span class="val-pill-status is-neutral"><?php echo $jmlTolak; ?> Ditolak / Perlu Perbaikan</span>
                        <?php else: ?>
                            <span class="val-pill-status is-neutral">Belum Ada Presensi Masuk</span>
                        <?php endif; ?>
                    </div>

                    <div class="val-proker-stats">
                        <div class="val-proker-stat-box">
                            <span class="val-proker-stat-label">Sesi Kegiatan</span>
                            <strong class="val-proker-stat-val"><?php echo $totalSesi; ?> Sesi</strong>
                        </div>
                        <div class="val-proker-stat-box">
                            <span class="val-proker-stat-label">Presensi Disetujui</span>
                            <strong class="val-proker-stat-val"><?php echo $jmlSetuju; ?> dari <?php echo $totalPr; ?></strong>
                        </div>
                    </div>

                    <div class="val-proker-footer">
                        <a href="validasi.php?proker_id=<?php echo $idPk; ?>" class="btn <?php echo $jmlTunggu > 0 ? 'btn-primary' : 'btn-outline'; ?> btn-sm val-proker-btn">
                            Buka Daftar Sesi
                            <span aria-hidden="true">&rsaquo;</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php elseif ($viewLevel === 2): ?>
    <!-- TAHAP 2: PILIH TANGGAL / SESI KEGIATAN -->
    <div class="val-section-bar val-context-card">
        <div class="val-section-title-group">
            <div class="val-section-heading">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                </svg>
                <h2>Pilih Tanggal / Sesi Kegiatan (<?php echo count($ringkasanSesi); ?>)</h2>
            </div>
            <p class="val-section-sub">
                Program Kerja: <strong><?php echo e($activeProker['nama_proker']); ?></strong>
                <?php if (!$isAdmin && $namaDivisiKoor !== ''): ?>
                    &middot; <?php echo e($namaDivisiKoor); ?>
                <?php endif; ?>
            </p>
        </div>

        <form method="get" action="" class="val-sesi-filter-form">
            <input type="hidden" name="proker_id" value="<?php echo $selectedProkerId; ?>">
            <input type="text" name="q_sesi" class="form-control val-sesi-search"
                   placeholder="Cari nama kegiatan..."
                   value="<?php echo e($keywordSesi); ?>">
            <input type="date" name="tgl" class="form-control val-sesi-date"
                   aria-label="Filter tanggal kegiatan"
                   title="Filter tanggal kegiatan"
                   value="<?php echo e($tanggalFilter); ?>"
                   onchange="this.form.submit()">
            <button type="submit" class="btn btn-dark btn-sm">Cari</button>
            <?php if ($keywordSesi !== '' || $tanggalFilter !== ''): ?>
                <a href="validasi.php?proker_id=<?php echo $selectedProkerId; ?>" class="btn btn-outline btn-sm">Reset</a>
            <?php endif; ?>
        </form>
    </div>

    <?php if (empty($ringkasanSesi)): ?>
        <div class="empty-state">
            <div class="empty-state-title">
                <?php echo ($keywordSesi !== '' || $tanggalFilter !== '') ? 'Sesi Kegiatan Tidak Ditemukan' : 'Belum Ada Sesi Kegiatan'; ?>
            </div>
            <div class="empty-state-desc">
                <?php echo ($keywordSesi !== '' || $tanggalFilter !== '')
                    ? 'Tidak ada sesi kegiatan yang cocok dengan filter pencarian atau tanggal tersebut.'
                    : 'Belum ada sesi rapat atau kegiatan yang terdaftar pada program kerja ini.'; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="val-sesi-list">
            <?php foreach ($ringkasanSesi as $idx => $sesi): ?>
                <?php
                $idKeg     = (int) $sesi['id_kegiatan'];
                $totalPr   = (int) ($sesi['total_presensi'] ?? 0);
                $jmlTunggu = (int) ($sesi['menunggu'] ?? 0);
                $jmlSetuju = (int) ($sesi['disetujui'] ?? 0);
                $persen    = $totalPr > 0 ? (int) round(($jmlSetuju / $totalPr) * 100) : 0;

                $tglRaw   = trim((string) ($sesi['tanggal'] ?? ''));
                $blnLabel = 'TBD';
                $tglAngka = '—';
                $tglTeks  = 'Jadwal belum diatur';
                if ($tglRaw !== '' && strtotime($tglRaw) !== false) {
                    $ts       = strtotime($tglRaw);
                    $blnLabel = $bulanSingkatMap[date('m', $ts)] ?? strtoupper(date('M', $ts));
                    $tglAngka = date('d', $ts);
                    $tglTeks  = formatTanggal($tglRaw);
                }

                $statusWaktu = $presensiModel->cekWaktuPresensi($sesi);
                $statusKey   = $statusWaktu['status'] ?? 'dibuka';
                if ($statusKey === 'belum_dilengkapi') {
                    $statusLabel = 'Belum Diatur';
                    $statusClass = 'is-neutral';
                } elseif ($statusKey === 'dibuka') {
                    $statusLabel = 'Sedang Berjalan';
                    $statusClass = 'is-active';
                } elseif ($statusKey === 'belum_mulai') {
                    $statusLabel = 'Mendatang';
                    $statusClass = 'is-neutral';
                } else {
                    $statusLabel = 'Selesai';
                    $statusClass = 'is-success';
                }

                $metaDetail = [];
                if (!empty($sesi['jenis_kegiatan'])) {
                    $metaDetail[] = $sesi['jenis_kegiatan'];
                }
                if (!empty($sesi['jam_mulai']) && !empty($sesi['jam_selesai'])) {
                    $metaDetail[] = formatJam($sesi['jam_mulai'], $sesi['jam_selesai']);
                }
                $pelaksanaan = $sesi['pelaksanaan'] ?? $sesi['mode_kegiatan'] ?? '';
                if ($pelaksanaan !== '') {
                    $metaDetail[] = $pelaksanaan;
                }
                if (!empty($sesi['tempat_atau_link'])) {
                    $metaDetail[] = $sesi['tempat_atau_link'];
                }
                $metaDetail[] = !empty($sesi['nama_divisi']) ? $sesi['nama_divisi'] : 'Semua Divisi';
                ?>
                <article class="val-sesi-card oes-card-clickable"
                         data-card-href="validasi.php?proker_id=<?php echo $selectedProkerId; ?>&kegiatan_id=<?php echo $idKeg; ?>"
                         tabindex="0"
                         role="link"
                         aria-label="Buka daftar presensi <?php echo e($sesi['nama_kegiatan']); ?>">
                    <div class="val-sesi-left">
                        <div class="val-date-box <?php echo $tglRaw === '' ? 'is-tbd' : ''; ?>">
                            <span class="val-date-month"><?php echo e($blnLabel); ?></span>
                            <strong class="val-date-day"><?php echo e($tglAngka); ?></strong>
                        </div>
                        <div class="val-sesi-body">
                            <div class="val-sesi-meta-row">
                                <span class="val-sesi-seq">Sesi #<?php echo count($ringkasanSesi) - $idx; ?> &bull; <?php echo e($tglTeks); ?></span>
                                <span class="val-pill-status <?php echo $statusClass; ?>"><?php echo e($statusLabel); ?></span>
                                <?php if ($jmlTunggu > 0): ?>
                                    <span class="val-pill-status is-warning"><?php echo $jmlTunggu; ?> Menunggu Validasi</span>
                                <?php endif; ?>
                            </div>
                            <h3 class="val-sesi-title"><?php echo e($sesi['nama_kegiatan']); ?></h3>
                            <p class="val-sesi-desc"><?php echo e(implode(' • ', $metaDetail)); ?></p>
                        </div>
                    </div>

                    <div class="val-sesi-right">
                        <div class="val-sesi-progress">
                            <span class="val-sesi-progress-label">Validasi Presensi</span>
                            <strong class="val-sesi-progress-val">
                                <?php if ($totalPr > 0): ?>
                                    <?php echo $jmlSetuju; ?> dari <?php echo $totalPr; ?> Disetujui (<?php echo $persen; ?>%)
                                <?php else: ?>
                                    Belum ada presensi
                                <?php endif; ?>
                            </strong>
                        </div>
                        <a href="validasi.php?proker_id=<?php echo $selectedProkerId; ?>&kegiatan_id=<?php echo $idKeg; ?>"
                           class="btn <?php echo $jmlTunggu > 0 ? 'btn-primary' : 'btn-outline'; ?> btn-sm val-sesi-btn">
                            Buka Daftar Presensi
                            <span aria-hidden="true">&rsaquo;</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- TAHAP 3: DAFTAR ANTREAN VALIDASI PRESENSI SESI TERPILIH -->
    <?php
    $cntMenunggu  = 0;
    $cntDisetujui = 0;
    $cntDitolak   = 0;
    $presensiItems = [];
    foreach ($antreanPresensi as $pr) {
        $st = $pr['status_validasi'] ?? '';
        if ($st === 'Menunggu') {
            $cntMenunggu++;
        } elseif ($st === 'Disetujui' || $st === 'Sah') {
            $cntDisetujui++;
        } elseif ($st === 'Ditolak') {
            $cntDitolak++;
        }

        $namaPeserta = $pr['nama_anggota'] ?? ($pr['nama_koordinator'] ?? '-');
        $presensiItems[] = [
            'raw'          => $pr,
            'nama_peserta' => $namaPeserta,
            'is_menunggu'  => ($st === 'Menunggu'),
            'payload_json' => json_encode([
                "id_presensi"       => (int) $pr["id_presensi"],
                "nama"              => $namaPeserta,
                "nim"               => $pr["nim"],
                "kegiatan"          => $pr["nama_kegiatan"],
                "waktu"             => formatTanggal($pr["waktu_presensi"], true) . " • " . formatJam($pr["waktu_presensi"]),
                "poin"              => (int) $pr["bobot_poin"],
                "status"            => $pr["status_validasi"],
                "catatan_penolakan" => $pr["catatan_penolakan"] ?? "",
                "foto"              => urlMediaUpload($pr["foto_selfie"], "presensi", $basePath),
            ], JSON_HEX_APOS | JSON_HEX_QUOT),
        ];
    }
    ?>

    <div class="val-section-bar val-context-card">
        <div class="val-section-title-group">
            <div class="val-section-heading">
                <h2><?php echo e($activeKegiatan['nama_kegiatan']); ?></h2>
                <span class="val-card-poin">+<?php echo (int) $activeKegiatan['bobot_poin']; ?> poin</span>
            </div>
            <p class="val-section-sub">
                <?php echo e($activeProker['nama_proker']); ?>
                <?php if (!empty($activeKegiatan['tanggal'])): ?>
                    &middot; <?php echo formatTanggal($activeKegiatan['tanggal']); ?>
                <?php endif; ?>
                <?php if (!empty($activeKegiatan['jam_mulai']) && !empty($activeKegiatan['jam_selesai'])): ?>
                    &middot; <?php echo formatJam($activeKegiatan['jam_mulai'], $activeKegiatan['jam_selesai']); ?>
                <?php endif; ?>
            </p>
            <div class="val-summary-chips">
                <span class="val-pill-status is-warning"><?php echo $cntMenunggu; ?> Menunggu</span>
                <span class="val-pill-status is-success"><?php echo $cntDisetujui; ?> Disetujui</span>
                <span class="val-pill-status is-neutral"><?php echo $cntDitolak; ?> Ditolak</span>
            </div>
        </div>
    </div>

    <!-- Tampilan Desktop (Tabel) -->
    <div class="val-desktop-table bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden">
        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[920px] border-collapse text-left">
                <thead>
                    <tr class="bg-oes-canvas-50 border-b border-oes-neutral-200 text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">
                        <th class="py-3.5 px-5">Nama &amp; NIM</th>
                        <?php if ($isAdmin): ?>
                            <th class="py-3.5 px-5">Divisi</th>
                        <?php endif; ?>
                        <th class="py-3.5 px-5">Waktu Presensi</th>
                        <th class="py-3.5 px-5">Poin</th>
                        <th class="py-3.5 px-5">Status</th>
                        <th class="py-3.5 px-5">Aksi Validasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-oes-neutral-200 text-sm">
                    <?php if (empty($presensiItems)): ?>
                        <tr>
                            <td colspan="<?php echo $isAdmin ? 6 : 5; ?>" class="py-10 px-5 text-center text-oes-neutral-500">
                                Belum ada data presensi yang masuk pada sesi kegiatan ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($presensiItems as $item): ?>
                            <?php
                            $pr          = $item['raw'];
                            $namaPeserta = $item['nama_peserta'];
                            $isMenunggu  = $item['is_menunggu'];
                            ?>
                            <tr class="hover:bg-oes-canvas-50 transition-colors">
                                <td class="py-4 px-5">
                                    <div class="font-semibold text-oes-neutral-900"><?php echo e($namaPeserta); ?></div>
                                    <div class="text-xs text-oes-neutral-500">NIM: <?php echo e($pr['nim']); ?></div>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="py-4 px-5">
                                        <div class="font-medium text-oes-neutral-900"><?php echo e($pr['nama_divisi'] ?? '-'); ?></div>
                                    </td>
                                <?php endif; ?>
                                <td class="py-4 px-5 text-oes-neutral-700">
                                    <?php echo formatTanggal($pr['waktu_presensi']); ?> • <?php echo formatJam($pr['waktu_presensi']); ?>
                                </td>
                                <td class="py-4 px-5 font-bold text-oes-primary-800">+<?php echo (int) $pr['bobot_poin']; ?> poin</td>
                                <td class="py-4 px-5"><?php echo renderBadge($pr['status_validasi']); ?></td>
                                <td class="py-4 px-5">
                                    <button type="button" class="btn <?php echo $isMenunggu ? 'btn-primary' : 'btn-outline'; ?> btn-sm"
                                            onclick='bukaModalPeriksaPresensi(<?php echo $item['payload_json']; ?>)'>
                                        <?php echo $isMenunggu ? 'Periksa &amp; Validasi' : 'Tinjau Ulang'; ?>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tampilan Tablet & Mobile (Kartu Responsif) -->
    <div class="val-card-list">
        <?php if (empty($presensiItems)): ?>
            <div class="val-card-empty">
                Belum ada data presensi yang masuk pada sesi kegiatan ini.
            </div>
        <?php else: ?>
            <?php foreach ($presensiItems as $item): ?>
                <?php
                $pr          = $item['raw'];
                $namaPeserta = $item['nama_peserta'];
                $isMenunggu  = $item['is_menunggu'];
                ?>
                <article class="val-card oes-card-clickable"
                         data-card-trigger=".val-card-action-btn"
                         tabindex="0"
                         role="button"
                         aria-label="Periksa presensi <?php echo e($namaPeserta); ?>">
                    <div class="val-card-top">
                        <div class="val-card-heading">
                            <h3 class="val-card-title"><?php echo e($namaPeserta); ?></h3>
                            <p class="val-card-sub">NIM: <?php echo e($pr['nim']); ?></p>
                        </div>
                        <span class="val-card-poin">+<?php echo (int) $pr['bobot_poin']; ?> poin</span>
                    </div>

                    <div class="val-card-badges">
                        <?php echo renderBadge($pr['status_validasi']); ?>
                    </div>

                    <div class="val-card-meta">
                        <?php if ($isAdmin): ?>
                            <div class="val-meta-item">
                                <span class="val-meta-label">Divisi</span>
                                <span class="val-meta-value"><?php echo e($pr['nama_divisi'] ?? '-'); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="val-meta-item">
                            <span class="val-meta-label">Waktu Presensi</span>
                            <span class="val-meta-value"><?php echo formatTanggal($pr['waktu_presensi']); ?> • <?php echo formatJam($pr['waktu_presensi']); ?></span>
                        </div>
                    </div>

                    <div class="val-card-footer">
                        <button type="button"
                                class="btn <?php echo $isMenunggu ? 'btn-primary' : 'btn-outline'; ?> btn-sm val-card-action-btn"
                                onclick='bukaModalPeriksaPresensi(<?php echo $item['payload_json']; ?>)'>
                            <?php echo $isMenunggu ? 'Periksa &amp; Validasi' : 'Tinjau Ulang'; ?>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <div class="popup-backdrop modal-backdrop" id="modal-validasi-presensi">
        <div class="popup-dialog modal-dialog val-modal-dialog" style="max-width: 500px;">
            <div class="popup-header modal-header">
                <div>
                    <h3 class="popup-title modal-title" id="val-nama">Validasi Bukti Selfie</h3>
                    <p class="popup-subtitle modal-subtitle" id="val-kegiatan"></p>
                </div>
                <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-validasi-presensi')">&times;</button>
            </div>

            <div class="val-foto-frame mb-3.5" id="val-foto-frame">
                <div class="val-foto-loading" id="val-foto-loading" role="status" aria-live="polite">
                    <span class="val-spinner" aria-hidden="true"></span>
                    <span class="val-foto-loading-text">Memuat foto bukti selfie...</span>
                </div>
                <div class="val-foto-error" id="val-foto-error" hidden>
                    <span>Foto bukti selfie gagal dimuat. Periksa koneksi lalu coba buka ulang.</span>
                </div>
                <img id="val-foto" src="" alt="Bukti Selfie" class="val-foto-img is-loading">
            </div>

            <div class="text-xs text-oes-neutral-500 mb-3.5" id="val-waktu"></div>

            <form method="post" action="proses.php" id="form-validasi-presensi">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="validasi_presensi">
                <input type="hidden" name="id_presensi" id="val-id-presensi">
                <input type="hidden" name="proker_id" value="<?php echo (int) $selectedProkerId; ?>">
                <input type="hidden" name="kegiatan_id" value="<?php echo (int) $selectedKegiatanId; ?>">
                <input type="hidden" name="keputusan" id="val-keputusan-hidden" value="">

                <div id="val-error-alert" class="auth-error-alert" role="alert" style="display: none; margin-bottom: 14px;">
                    <span id="val-error-text">Harap isi catatan terlebih dahulu jika ingin menolak foto presensi.</span>
                </div>

                <div class="form-group">
                    <label class="form-label" for="val-catatan">Catatan Penolakan (Wajib diisi jika Ditolak)</label>
                    <textarea name="catatan_penolakan" id="val-catatan" class="form-control w-full" rows="2" placeholder="Contoh: Foto buram / tidak berada di lokasi rapat..."></textarea>
                </div>

                <div class="popup-footer modal-footer">
                    <button type="submit" name="keputusan" value="Ditolak" class="btn btn-danger-outline" id="val-btn-tolak">
                        Tolak Presensi
                    </button>
                    <button type="submit" name="keputusan" value="Disetujui" class="btn btn-dark" id="val-btn-sah">
                        Setujui
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    function resetErrorValidasiPresensi() {
        const errorBox = document.getElementById('val-error-alert');
        const catatanEl = document.getElementById('val-catatan');
        if (errorBox) errorBox.style.display = 'none';
        if (catatanEl) catatanEl.classList.remove('input-error');
    }

    function tampilkanNotifValidasiPresensi(pesan) {
        const errorBox = document.getElementById('val-error-alert');
        const errorText = document.getElementById('val-error-text');
        const catatanEl = document.getElementById('val-catatan');

        if (errorText) errorText.textContent = pesan;
        if (errorBox) errorBox.style.display = 'flex';
        if (catatanEl) {
            catatanEl.classList.add('input-error');
            catatanEl.focus();
        }

        const existingToast = document.getElementById('val-toast-notif');
        if (existingToast) existingToast.remove();

        const toast = document.createElement('div');
        toast.id = 'val-toast-notif';
        toast.className = 'flash-banner flash-error';
        toast.setAttribute('role', 'alert');

        const msgSpan = document.createElement('span');
        msgSpan.textContent = pesan;

        const closeBtn = document.createElement('button');
        closeBtn.type = 'button';
        closeBtn.innerHTML = '&times;';
        closeBtn.onclick = function () { toast.remove(); };

        toast.appendChild(msgSpan);
        toast.appendChild(closeBtn);
        document.body.appendChild(toast);

        setTimeout(function () {
            if (!toast.parentElement) return;
            toast.classList.add('hide-toast');
            setTimeout(function () {
                if (toast.parentElement) toast.remove();
            }, 300);
        }, 4000);
    }

    let valFotoReqId = 0;

    function setValFotoState(state) {
        const imgEl     = document.getElementById('val-foto');
        const loadingEl = document.getElementById('val-foto-loading');
        const errorEl   = document.getElementById('val-foto-error');
        if (!imgEl || !loadingEl || !errorEl) return;

        if (state === 'loading') {
            imgEl.classList.add('is-loading');
            loadingEl.hidden = false;
            errorEl.hidden   = true;
        } else if (state === 'loaded') {
            imgEl.classList.remove('is-loading');
            loadingEl.hidden = true;
            errorEl.hidden   = true;
        } else {
            imgEl.classList.add('is-loading');
            loadingEl.hidden = true;
            errorEl.hidden   = false;
        }
    }

    function bukaModalPeriksaPresensi(data) {
        const form = document.getElementById('form-validasi-presensi');
        if (typeof unlockFormSubmit === 'function' && form) {
            unlockFormSubmit(form);
        }

        document.getElementById('val-id-presensi').value = data.id_presensi;
        document.getElementById('val-nama').textContent = data.nama + ' (' + data.nim + ')';
        document.getElementById('val-kegiatan').textContent = data.kegiatan + ' • +' + data.poin + ' poin';
        document.getElementById('val-waktu').textContent = 'Waktu Presensi: ' + data.waktu;
        document.getElementById('val-catatan').value = data.catatan_penolakan || '';
        document.getElementById('val-keputusan-hidden').value = '';

        const btnTolak = document.getElementById('val-btn-tolak');
        const btnSah   = document.getElementById('val-btn-sah');
        if (btnTolak) {
            btnTolak.disabled = false;
            btnTolak.textContent = 'Tolak Presensi';
        }
        if (btnSah) {
            btnSah.disabled = false;
            btnSah.textContent = 'Setujui (+' + data.poin + ' Poin)';
        }

        const imgEl = document.getElementById('val-foto');
        const reqId = ++valFotoReqId;
        setValFotoState('loading');
        imgEl.onload = null;
        imgEl.onerror = null;
        imgEl.removeAttribute('src');

        imgEl.onload = function () {
            if (reqId !== valFotoReqId) return;
            setValFotoState('loaded');
        };
        imgEl.onerror = function () {
            if (reqId !== valFotoReqId) return;
            setValFotoState('error');
        };

        resetErrorValidasiPresensi();
        bukaPopup('modal-validasi-presensi');

        imgEl.src = data.foto;
        if (imgEl.complete && imgEl.naturalWidth > 0) {
            setValFotoState('loaded');
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const form = document.getElementById('form-validasi-presensi');
        const catatanEl = document.getElementById('val-catatan');
        const btnTolak = document.getElementById('val-btn-tolak');
        const btnSah = document.getElementById('val-btn-sah');
        const hiddenKep = document.getElementById('val-keputusan-hidden');
        let lastKeputusan = '';

        if (btnTolak) {
            btnTolak.addEventListener('click', function () {
                lastKeputusan = 'Ditolak';
            });
        }
        if (btnSah) {
            btnSah.addEventListener('click', function () {
                lastKeputusan = 'Disetujui';
            });
        }
        if (catatanEl) {
            catatanEl.addEventListener('input', function () {
                if (catatanEl.value.trim() !== '') {
                    resetErrorValidasiPresensi();
                }
            });
        }
        if (form) {
            form.addEventListener('submit', function (e) {
                if (form.dataset.submitting === '1') {
                    e.preventDefault();
                    return;
                }
                const keputusan = (e.submitter && e.submitter.value) ? e.submitter.value : lastKeputusan;
                if (keputusan === 'Ditolak' && (!catatanEl || catatanEl.value.trim() === '')) {
                    e.preventDefault();
                    tampilkanNotifValidasiPresensi('Harap isi catatan penolakan terlebih dahulu jika ingin menolak foto presensi.');
                    return;
                }
                if (hiddenKep) {
                    hiddenKep.value = keputusan || 'Disetujui';
                }
                form.dataset.submitting = '1';
                if (btnTolak) btnTolak.disabled = true;
                if (btnSah) btnSah.disabled = true;
                const activeBtn = keputusan === 'Ditolak' ? btnTolak : btnSah;
                if (activeBtn) {
                    activeBtn.textContent = 'Memproses...';
                }
            });
        }
    });
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
