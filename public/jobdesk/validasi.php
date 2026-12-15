<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/JobdeskModel.php';

requireLogin();

$pageTitle     = 'Validasi Jobdesk';
$activeMenu    = 'validasi_jobdesk';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$sessionRole   = $_SESSION['role'] ?? 'anggota';
$isAdmin       = isAdminRole($sessionRole);

$prokerModel  = new ProkerModel($pdo);
$jobdeskModel = new JobdeskModel($pdo);

$selectedProkerId = (int) ($_GET['proker_id'] ?? 0);
$selectedDivisiId = (int) ($_GET['div'] ?? 0);
$keywordProker    = trim($_GET['q'] ?? '');
$forceProkerList  = (($_GET['view'] ?? '') === 'proker');

if ($forceProkerList) {
    $selectedProkerId = 0;
    $selectedDivisiId = 0;
}

$activeProker    = null;
$idDivisiKoor    = 0;
$namaDivisiKoor  = '';
$ringkasanProker = [];
$antreanJobdesk  = [];
$semuaDivisi     = [];
$subJudulHalaman = '';

if ($isAdmin) {
    $countJobdeskWait = $jobdeskModel->getAntreanCount($sessionRole, $currentUserId);
    $subJudulHalaman  = 'Pilih program kerja untuk meninjau dan menyetujui penyelesaian jobdesk koordinator yang belum di-assign ke anggota.';

    if ($selectedProkerId > 0) {
        $activeProker = $prokerModel->getById($selectedProkerId);
        if (!$activeProker) {
            setFlash('error', 'Program kerja tidak ditemukan.');
            header('Location: validasi.php');
            exit;
        }
        $subJudulHalaman = 'Tinjau dan setujui penyelesaian jobdesk koordinator pada proker ini.';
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
        setFlash('error', 'Halaman Validasi Jobdesk hanya dapat diakses oleh Koordinator Divisi atau Admin.');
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

    $countJobdeskWait = $jobdeskModel->getAntreanCount('koordinator', $currentUserId);
    $subJudulHalaman  = $namaDivisiKoor !== ''
        ? 'Validasi penyelesaian jobdesk anggota ' . $namaDivisiKoor . ' (status Review/Done).'
        : 'Pilih program kerja untuk memeriksa dan memvalidasi jobdesk anggota divisi Anda.';
}

// Tahap tampilan: 1 = Daftar Kartu Proker, 2 = Antrean Validasi Jobdesk Proker Terpilih
$viewLevel = ($selectedProkerId > 0 && $activeProker) ? 2 : 1;

if ($viewLevel === 1) {
    $ringkasanProker = $jobdeskModel->getRingkasanProkerValidasi($isAdmin, $currentUserId, $keywordProker);
} else {
    $antreanJobdesk = $isAdmin
        ? $jobdeskModel->getAntreanAdmin($selectedProkerId)
        : $jobdeskModel->getAntreanKoordinator($selectedProkerId, $idDivisiKoor);
    $progressMap = $jobdeskModel->getProgressMap(array_column($antreanJobdesk, 'id_jobdesk'));
    if ($isAdmin) {
        $semuaDivisi = $prokerModel->getDivisi($selectedProkerId);
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<?php if ($viewLevel === 2): ?>
    <div style="margin-bottom: 16px;">
        <a href="validasi.php?view=proker" class="link-action" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 500; text-decoration: none; color: var(--oes-neutral-600); font-size: 13px;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
            Kembali ke Daftar Program Kerja
        </a>
    </div>
<?php endif; ?>

<div class="mb-6 val-page-header">
    <h1 class="text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Validasi Jobdesk</h1>
    <p class="text-sm text-oes-neutral-500"><?php echo e($subJudulHalaman); ?></p>
</div>

<?php if ($viewLevel === 1): ?>
    <!-- TAHAP 1: DAFTAR KARTU PROGRAM KERJA -->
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
                <?php echo $keywordProker !== '' ? 'Program Kerja Tidak Ditemukan' : 'Belum Ada Program Kerja Aktif'; ?>
            </div>
            <div class="empty-state-desc">
                <?php echo $keywordProker !== ''
                    ? 'Tidak ada program kerja yang cocok dengan kata kunci "' . e($keywordProker) . '".'
                    : 'Program kerja aktif yang menjadi wewenang validasi jobdesk Anda akan muncul di sini.'; ?>
            </div>
        </div>
    <?php else: ?>
        <div class="val-proker-grid">
            <?php foreach ($ringkasanProker as $pk): ?>
                <?php
                $idPk       = (int) $pk['id_proker'];
                $totalJd    = (int) ($pk['total_jobdesk'] ?? 0);
                $jmlTunggu  = (int) ($pk['menunggu'] ?? 0);
                $jmlSetuju  = (int) ($pk['disetujui'] ?? 0);
                $jmlTolak   = (int) ($pk['ditolak'] ?? 0);
                $prokerUrl  = 'validasi.php?proker_id=' . $idPk;
                ?>
                <article class="val-proker-card oes-card-clickable"
                         data-card-href="<?php echo e($prokerUrl); ?>"
                         tabindex="0"
                         role="link"
                         aria-label="Buka daftar validasi jobdesk <?php echo e($pk['nama_proker']); ?>">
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
                        <?php elseif ($totalJd > 0 && $jmlSetuju === $totalJd): ?>
                            <span class="val-pill-status is-success">Semua Tervalidasi</span>
                        <?php elseif ($jmlTolak > 0): ?>
                            <span class="val-pill-status is-neutral"><?php echo $jmlTolak; ?> Perlu Revisi</span>
                        <?php elseif ($totalJd > 0): ?>
                            <span class="val-pill-status is-neutral"><?php echo $totalJd; ?> Jobdesk Berjalan</span>
                        <?php else: ?>
                            <span class="val-pill-status is-neutral">Belum Ada Jobdesk</span>
                        <?php endif; ?>
                    </div>

                    <div class="val-proker-stats">
                        <div class="val-proker-stat-box">
                            <span class="val-proker-stat-label">Total Jobdesk</span>
                            <strong class="val-proker-stat-val"><?php echo $totalJd; ?> Jobdesk</strong>
                        </div>
                        <div class="val-proker-stat-box">
                            <span class="val-proker-stat-label">Jobdesk Disetujui</span>
                            <strong class="val-proker-stat-val"><?php echo $jmlSetuju; ?> dari <?php echo $totalJd; ?></strong>
                        </div>
                    </div>

                    <div class="val-proker-footer">
                        <a href="<?php echo e($prokerUrl); ?>" class="btn <?php echo $jmlTunggu > 0 ? 'btn-primary' : 'btn-outline'; ?> btn-sm val-proker-btn">
                            Buka Daftar Jobdesk
                            <span aria-hidden="true">&rsaquo;</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

<?php else: ?>
    <!-- TAHAP 2: DAFTAR ANTREAN VALIDASI JOBDESK PROKER TERPILIH -->
    <?php
    $cntMenunggu  = 0;
    $cntDisetujui = 0;
    $cntRevisi    = 0;
    $antreanItems = [];
    $divCountMap  = [];
    $divWaitMap   = [];

    foreach ($antreanJobdesk as $jd) {
        $namaPenerima = !empty($jd['penerima'])
            ? implode(', ', array_column($jd['penerima'], 'nama'))
            : ($jd['nama_koordinator'] ?? '—');
        $statusValidasi = $jd['status_validasi'] ?? null;
        $isMenunggu     = ($statusValidasi === 'Menunggu');
        $bisaDivalidasi = in_array($jd['status_kanban'], ['Review', 'Done'], true);
        $idDiv          = (int) ($jd['id_divisi'] ?? 0);

        if ($statusValidasi === 'Menunggu') {
            $cntMenunggu++;
        } elseif ($statusValidasi === 'Disetujui') {
            $cntDisetujui++;
        } elseif ($statusValidasi === 'Ditolak') {
            $cntRevisi++;
        }

        $divCountMap[$idDiv] = ($divCountMap[$idDiv] ?? 0) + 1;
        if ($isMenunggu) {
            $divWaitMap[$idDiv] = ($divWaitMap[$idDiv] ?? 0) + 1;
        }

        $logs     = $progressMap[(int) $jd['id_jobdesk']] ?? [];
        $logsJson = array_map(function ($l) use ($basePath) {
            return [
                'nama_user'        => $l['nama_user'] ?? 'Pengguna',
                'catatan'          => $l['catatan'] ?? '',
                'persentase'       => $l['persentase'] !== null ? (int) $l['persentase'] : null,
                'links'            => $l['links'] ?? [],
                'files'            => array_map(function ($f) use ($basePath) {
                    return [
                        'nama_asli' => $f['nama_asli'] ?? 'Lampiran',
                        'url'       => urlMediaUpload($f['file'] ?? '', 'jobdesk', $basePath),
                        'is_image'  => !empty($f['is_image']),
                    ];
                }, $l['files'] ?? []),
                'is_review_submit' => !empty($l['is_review_submit']) && $l['is_review_submit'] !== 'f',
                'waktu'            => formatTanggal($l['created_at']) . ' • ' . formatJam($l['created_at']),
            ];
        }, $logs);

        $antreanItems[] = [
            'raw'             => $jd,
            'id_divisi'       => $idDiv,
            'nama_penerima'   => $namaPenerima,
            'status_validasi' => $statusValidasi,
            'is_menunggu'     => $isMenunggu,
            'bisa_divalidasi' => $bisaDivalidasi,
            'payload_json'    => json_encode([
                'id_jobdesk'       => (int) $jd['id_jobdesk'],
                'judul'            => $jd['judul'],
                'deskripsi'        => $jd['deskripsi'] ?? '',
                'penerima'         => $namaPenerima,
                'deadline'         => formatTanggal($jd['deadline']),
                'poin'             => (int) $jd['bobot_poin'],
                'status_kanban'    => $jd['status_kanban'],
                'status_validasi'  => $statusValidasi ?? '',
                'catatan_validasi' => $jd['catatan_validasi'] ?? '',
                'riwayat_progress' => $logsJson,
            ], JSON_HEX_APOS | JSON_HEX_QUOT),
        ];
    }

    // Pastikan divisi awal dari URL valid di daftar divisi
    $validDivIds = array_map(fn($d) => (int) $d['id_divisi'], $semuaDivisi);
    if ($selectedDivisiId > 0 && !in_array($selectedDivisiId, $validDivIds, true)) {
        $selectedDivisiId = 0;
    }
    ?>

    <div class="val-section-bar val-context-card">
        <div class="val-section-title-group">
            <div class="val-section-heading">
                <h2><?php echo e($activeProker['nama_proker']); ?></h2>
                <?php echo renderBadge($activeProker['status_proker'] ?? 'Berjalan'); ?>
                <?php if (!$isAdmin && $namaDivisiKoor !== ''): ?>
                    <span class="oes-badge badge-dark"><?php echo e($namaDivisiKoor); ?></span>
                <?php endif; ?>
            </div>
            <p class="val-section-sub">
                Periode <?php echo e($activeProker['periode'] ?? '2026/2027'); ?>
                <?php if (!empty($activeProker['tanggal_mulai']) && !empty($activeProker['tanggal_selesai'])): ?>
                    &middot; <?php echo formatTanggal($activeProker['tanggal_mulai']); ?> – <?php echo formatTanggal($activeProker['tanggal_selesai']); ?>
                <?php endif; ?>
                &middot; <?php echo count($antreanItems); ?> Jobdesk
            </p>
            <div class="val-summary-chips">
                <span class="val-pill-status <?php echo $cntMenunggu > 0 ? 'is-warning' : 'is-neutral'; ?>"><?php echo $cntMenunggu; ?> Menunggu</span>
                <span class="val-pill-status is-success"><?php echo $cntDisetujui; ?> Disetujui</span>
                <span class="val-pill-status is-neutral"><?php echo $cntRevisi; ?> Revisi</span>
            </div>
        </div>
    </div>

    <?php if ($isAdmin && !empty($semuaDivisi)): ?>
        <div class="val-divisi-filter" id="val-jobdesk-divisi-filter" role="tablist" aria-label="Filter kategori per divisi">
            <button type="button"
                    class="btn btn-sm <?php echo $selectedDivisiId === 0 ? 'btn-dark' : 'btn-outline'; ?> panitia-div-btn"
                    data-div-filter="0"
                    onclick="filterValidasiJobdeskDivisi(0, this)">
                <span>Semua Divisi (<?php echo count($antreanItems); ?>)</span>
                <?php if ($cntMenunggu > 0): ?>
                    <span class="val-div-wait-badge" title="<?php echo $cntMenunggu; ?> menunggu validasi"><?php echo $cntMenunggu; ?></span>
                <?php endif; ?>
            </button>
            <?php foreach ($semuaDivisi as $div): ?>
                <?php
                $did       = (int) $div['id_divisi'];
                $cntDiv    = $divCountMap[$did] ?? 0;
                $waitDiv   = $divWaitMap[$did] ?? 0;
                ?>
                <button type="button"
                        class="btn btn-sm <?php echo $selectedDivisiId === $did ? 'btn-dark' : 'btn-outline'; ?> panitia-div-btn"
                        data-div-filter="<?php echo $did; ?>"
                        onclick="filterValidasiJobdeskDivisi(<?php echo $did; ?>, this)">
                    <span><?php echo e($div['nama_divisi']); ?> (<?php echo $cntDiv; ?>)</span>
                    <?php if ($waitDiv > 0): ?>
                        <span class="val-div-wait-badge" title="<?php echo $waitDiv; ?> menunggu validasi"><?php echo $waitDiv; ?></span>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Tampilan Desktop (Tabel) -->
    <div class="val-desktop-table bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden">
        <div class="w-full overflow-x-auto">
            <table class="w-full min-w-[960px] border-collapse text-left">
                <thead>
                    <tr class="bg-oes-canvas-50 border-b border-oes-neutral-200 text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">
                        <th class="py-3.5 px-5">Jobdesk</th>
                        <?php if ($isAdmin): ?>
                            <th class="py-3.5 px-5">Divisi</th>
                        <?php endif; ?>
                        <th class="py-3.5 px-5">Penerima Tugas</th>
                        <th class="py-3.5 px-5">Tenggat</th>
                        <th class="py-3.5 px-5">Poin</th>
                        <th class="py-3.5 px-5">Status Kanban</th>
                        <th class="py-3.5 px-5">Status Validasi</th>
                        <th class="py-3.5 px-5">Aksi Validasi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-oes-neutral-200 text-sm" id="val-jobdesk-tbody">
                    <?php if (empty($antreanItems)): ?>
                        <tr>
                            <td colspan="<?php echo $isAdmin ? 8 : 7; ?>" class="py-10 px-5 text-center text-oes-neutral-500">
                                Belum ada jobdesk dalam antrean validasi pada program kerja ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($antreanItems as $item): ?>
                            <?php
                            $jd             = $item['raw'];
                            $namaPenerima   = $item['nama_penerima'];
                            $statusValidasi = $item['status_validasi'];
                            $isMenunggu     = $item['is_menunggu'];
                            $bisaDivalidasi = $item['bisa_divalidasi'];
                            $itemDivId      = (int) $item['id_divisi'];
                            ?>
                            <tr class="hover:bg-oes-canvas-50 transition-colors val-jobdesk-row"
                                data-divisi-id="<?php echo $itemDivId; ?>">
                                <td class="py-4 px-5">
                                    <div class="font-semibold text-oes-neutral-900"><?php echo e($jd['judul']); ?></div>
                                    <?php if (!empty($jd['deskripsi'])): ?>
                                        <div class="text-xs text-oes-neutral-500 mt-0.5 max-w-[240px] truncate"><?php echo e($jd['deskripsi']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($isAdmin): ?>
                                    <td class="py-4 px-5">
                                        <span class="text-xs font-medium text-oes-neutral-700"><?php echo e($jd['nama_divisi'] ?? '—'); ?></span>
                                    </td>
                                <?php endif; ?>
                                <td class="py-4 px-5 text-oes-neutral-700 text-xs"><?php echo e($namaPenerima); ?></td>
                                <td class="py-4 px-5 text-oes-neutral-700"><?php echo formatTanggal($jd['deadline']); ?></td>
                                <td class="py-4 px-5 font-bold text-oes-primary-800">+<?php echo (int) $jd['bobot_poin']; ?> poin</td>
                                <td class="py-4 px-5"><?php echo renderBadge($jd['status_kanban']); ?></td>
                                <td class="py-4 px-5">
                                    <?php if ($statusValidasi): ?>
                                        <?php echo renderBadge($statusValidasi === 'Ditolak' ? 'Revisi' : $statusValidasi); ?>
                                    <?php else: ?>
                                        <span class="oes-badge badge-neutral">Belum Divalidasi</span>
                                    <?php endif; ?>
                                </td>
                                <td class="py-4 px-5">
                                    <?php if (!$bisaDivalidasi): ?>
                                        <span class="text-xs text-oes-neutral-400"
                                              title="Jobdesk harus berstatus Review atau Done agar bisa divalidasi">
                                            Belum siap
                                        </span>
                                    <?php else: ?>
                                        <button type="button"
                                                class="btn <?php echo $isMenunggu ? 'btn-primary' : 'btn-outline'; ?> btn-sm"
                                                onclick='bukaModalValidasiJobdesk(<?php echo $item['payload_json']; ?>)'>
                                            <?php echo $isMenunggu ? 'Periksa &amp; Validasi' : 'Tinjau Ulang'; ?>
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="val-jobdesk-empty-div-row" style="display: none;">
                            <td colspan="<?php echo $isAdmin ? 8 : 7; ?>" class="py-10 px-5 text-center text-oes-neutral-500">
                                Belum ada jobdesk antrean validasi untuk divisi ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- Tampilan Tablet & Mobile (Kartu Responsif) -->
    <div class="val-card-list" id="val-jobdesk-card-list">
        <?php if (empty($antreanItems)): ?>
            <div class="val-card-empty">
                Belum ada jobdesk dalam antrean validasi pada program kerja ini.
            </div>
        <?php else: ?>
            <?php foreach ($antreanItems as $item): ?>
                <?php
                $jd             = $item['raw'];
                $namaPenerima   = $item['nama_penerima'];
                $statusValidasi = $item['status_validasi'];
                $isMenunggu     = $item['is_menunggu'];
                $bisaDivalidasi = $item['bisa_divalidasi'];
                $itemDivId      = (int) $item['id_divisi'];
                ?>
                <article class="val-card val-jobdesk-card <?php echo $bisaDivalidasi ? 'oes-card-clickable' : ''; ?>"
                         data-divisi-id="<?php echo $itemDivId; ?>"
                         <?php if ($bisaDivalidasi): ?>
                             data-card-trigger=".val-card-action-btn"
                             tabindex="0"
                             role="button"
                             aria-label="Periksa jobdesk <?php echo e($jd['judul']); ?>"
                         <?php endif; ?>>
                    <div class="val-card-top">
                        <div class="val-card-heading">
                            <h3 class="val-card-title"><?php echo e($jd['judul']); ?></h3>
                            <?php if (!empty($jd['deskripsi'])): ?>
                                <p class="val-card-desc"><?php echo e($jd['deskripsi']); ?></p>
                            <?php endif; ?>
                        </div>
                        <span class="val-card-poin">+<?php echo (int) $jd['bobot_poin']; ?> poin</span>
                    </div>

                    <div class="val-card-badges">
                        <?php echo renderBadge($jd['status_kanban']); ?>
                        <?php if ($statusValidasi): ?>
                            <?php echo renderBadge($statusValidasi === 'Ditolak' ? 'Revisi' : $statusValidasi); ?>
                        <?php else: ?>
                            <span class="oes-badge badge-neutral">Belum Divalidasi</span>
                        <?php endif; ?>
                    </div>

                    <div class="val-card-meta">
                        <?php if ($isAdmin): ?>
                            <div class="val-meta-item">
                                <span class="val-meta-label">Divisi</span>
                                <span class="val-meta-value"><?php echo e($jd['nama_divisi'] ?? '—'); ?></span>
                            </div>
                        <?php endif; ?>
                        <div class="val-meta-item">
                            <span class="val-meta-label">Penerima Tugas</span>
                            <span class="val-meta-value"><?php echo e($namaPenerima); ?></span>
                        </div>
                        <div class="val-meta-item">
                            <span class="val-meta-label">Tenggat</span>
                            <span class="val-meta-value"><?php echo formatTanggal($jd['deadline']); ?></span>
                        </div>
                    </div>

                    <div class="val-card-footer">
                        <?php if (!$bisaDivalidasi): ?>
                            <span class="val-card-not-ready"
                                  title="Jobdesk harus berstatus Review atau Done agar bisa divalidasi">
                                Belum siap divalidasi (Status: <?php echo e($jd['status_kanban']); ?>)
                            </span>
                        <?php else: ?>
                            <button type="button"
                                    class="btn <?php echo $isMenunggu ? 'btn-primary' : 'btn-outline'; ?> btn-sm val-card-action-btn"
                                    onclick='bukaModalValidasiJobdesk(<?php echo $item['payload_json']; ?>)'>
                                <?php echo $isMenunggu ? 'Periksa &amp; Validasi' : 'Tinjau Ulang'; ?>
                            </button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            <div class="val-card-empty" id="val-jobdesk-empty-div-card" style="display: none;">
                Belum ada jobdesk antrean validasi untuk divisi ini.
            </div>
        <?php endif; ?>
    </div>

    <!-- Modal Validasi Jobdesk -->
    <div class="popup-backdrop modal-backdrop" id="modal-validasi-jobdesk">
        <div class="popup-dialog modal-dialog val-modal-dialog" style="max-width: 580px; max-height: 90vh; overflow-y: auto;">
            <div class="popup-header modal-header">
                <div>
                    <h3 class="popup-title modal-title" id="vjd-judul">Validasi Jobdesk</h3>
                    <p class="popup-subtitle modal-subtitle" id="vjd-penerima"></p>
                </div>
                <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-validasi-jobdesk')">&times;</button>
            </div>

            <!-- Info detail jobdesk -->
            <div class="mb-4 space-y-2">
                <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 10px 18px;">
                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                        <span class="text-xs text-oes-neutral-500">Status Kanban:</span>
                        <span id="vjd-badge-kanban"></span>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                        <span class="text-xs text-oes-neutral-500">Tenggat:</span>
                        <span class="text-xs font-medium text-oes-neutral-800" id="vjd-deadline"></span>
                    </div>
                    <div style="display: inline-flex; align-items: center; gap: 8px;">
                        <span class="text-xs text-oes-neutral-500">Poin:</span>
                        <span class="text-xs font-bold text-oes-primary-800" id="vjd-poin"></span>
                    </div>
                </div>
                <p class="text-xs text-oes-neutral-600 leading-relaxed bg-oes-canvas-50 rounded-xl px-4 py-3" id="vjd-deskripsi" style="display:none;"></p>
            </div>

            <!-- Riwayat Progress & Bukti -->
            <div class="mb-4">
                <div class="text-xs font-semibold text-oes-neutral-700 uppercase tracking-wider mb-2">Riwayat Progress &amp; Bukti Pengerjaan</div>
                <div id="vjd-riwayat-list" class="space-y-2.5"></div>
            </div>

            <form method="post" action="proses_validasi.php" novalidate onsubmit="return validasiFormValidasiJobdesk(event)">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="validasi_jobdesk">
                <input type="hidden" name="id_jobdesk" id="vjd-id">
                <input type="hidden" name="proker_id" value="<?php echo (int) $selectedProkerId; ?>">
                <input type="hidden" name="div" id="vjd-div-filter" value="<?php echo (int) $selectedDivisiId; ?>">

                <div class="form-group">
                    <label class="form-label">Catatan Revisi <span class="text-xs font-normal text-oes-neutral-500">(Wajib diisi jika meminta Revisi)</span></label>
                    <textarea name="catatan_validasi" id="vjd-catatan" class="form-control w-full" rows="2"
                              placeholder="Contoh: Jobdesk belum selesai dikerjakan / bukti tidak lengkap..."></textarea>
                    <p class="text-xs text-oes-warning-text mt-1" id="err-vjd-catatan" style="display:none;"></p>
                </div>

                <div class="popup-footer modal-footer">
                    <button type="submit" name="keputusan" value="Ditolak" class="btn btn-outline"
                            style="background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border-color: var(--oes-warning-border);">
                        Revisi
                    </button>
                    <button type="submit" name="keputusan" value="Disetujui" class="btn btn-dark" id="vjd-btn-setujui">
                        Setujui
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
    const badgeMap = {
        'To Do':       'oes-badge badge-neutral',
        'In Progress': 'oes-badge badge-primary',
        'Review':      'oes-badge badge-warning',
        'Done':        'oes-badge badge-success',
        'Closed':      'oes-badge badge-dark',
        'Menunggu':    'oes-badge badge-warning',
        'Disetujui':   'oes-badge badge-success',
        'Ditolak':     'oes-badge badge-warning',
        'Revisi':      'oes-badge badge-warning',
    };

    function escapeHtmlVal(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function filterValidasiJobdeskDivisi(divId, btnEl) {
        const filterBar = document.getElementById('val-jobdesk-divisi-filter');
        if (filterBar) {
            filterBar.querySelectorAll('.panitia-div-btn').forEach(function (b) {
                b.classList.remove('btn-dark');
                b.classList.add('btn-outline');
            });
            if (btnEl) {
                btnEl.classList.remove('btn-outline');
                btnEl.classList.add('btn-dark');
                if (typeof btnEl.scrollIntoView === 'function') {
                    btnEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                }
            }
        }

        const hiddenDiv = document.getElementById('vjd-div-filter');
        if (hiddenDiv) {
            hiddenDiv.value = String(divId);
        }

        const rows = document.querySelectorAll('#val-jobdesk-tbody .val-jobdesk-row');
        let visibleRowCount = 0;
        rows.forEach(function (tr) {
            const match = (divId === 0) || (parseInt(tr.getAttribute('data-divisi-id') || '0', 10) === divId);
            tr.style.display = match ? '' : 'none';
            if (match) visibleRowCount++;
        });
        const emptyRow = document.getElementById('val-jobdesk-empty-div-row');
        if (emptyRow) {
            emptyRow.style.display = (rows.length > 0 && visibleRowCount === 0) ? '' : 'none';
        }

        const cards = document.querySelectorAll('#val-jobdesk-card-list .val-jobdesk-card');
        let visibleCardCount = 0;
        cards.forEach(function (card) {
            const match = (divId === 0) || (parseInt(card.getAttribute('data-divisi-id') || '0', 10) === divId);
            card.style.display = match ? '' : 'none';
            if (match) visibleCardCount++;
        });
        const emptyCard = document.getElementById('val-jobdesk-empty-div-card');
        if (emptyCard) {
            emptyCard.style.display = (cards.length > 0 && visibleCardCount === 0) ? '' : 'none';
        }
    }

    (function initValidasiJobdeskDivisiBar() {
        const bar = document.getElementById('val-jobdesk-divisi-filter');
        if (!bar) return;

        bar.addEventListener('wheel', function (e) {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX) && bar.scrollWidth > bar.clientWidth) {
                e.preventDefault();
                bar.scrollLeft += e.deltaY;
            }
        }, { passive: false });

        const initialDiv = <?php echo (int) $selectedDivisiId; ?>;
        if (initialDiv > 0) {
            const targetBtn = bar.querySelector('.panitia-div-btn[data-div-filter="' + initialDiv + '"]');
            if (targetBtn) {
                filterValidasiJobdeskDivisi(initialDiv, targetBtn);
            }
        }
    })();

    function renderRiwayatValidasi(logs) {
        if (!logs || logs.length === 0) {
            return '<div class="text-xs text-oes-neutral-400 bg-oes-canvas-50 rounded-xl px-3 py-3">Belum ada riwayat progress yang dikirim.</div>';
        }
        return logs.map(function (l) {
            let persenBadge = l.persentase !== null && l.persentase !== undefined
                ? '<span class="oes-badge badge-primary" style="font-size:10px;padding:2px 8px;">' + l.persentase + '%</span>'
                : '';
            let reviewBadge = l.is_review_submit
                ? '<span class="oes-badge badge-warning" style="font-size:10px;padding:2px 8px;">Ajukan Review</span>'
                : '';

            let linksHtml = '';
            if (l.links && l.links.length > 0) {
                linksHtml = '<div class="mt-2 flex flex-wrap gap-1.5">' + l.links.map(function (u) {
                    return '<a href="' + escapeHtmlVal(u) + '" target="_blank" rel="noopener noreferrer" class="text-xs text-oes-primary-700 underline break-all">🔗 ' + escapeHtmlVal(u) + '</a>';
                }).join(' ') + '</div>';
            }

            let filesHtml = '';
            if (l.files && l.files.length > 0) {
                filesHtml = '<div class="mt-2 flex flex-wrap gap-2">' + l.files.map(function (f) {
                    if (f.is_image) {
                        return '<a href="' + escapeHtmlVal(f.url) + '" target="_blank" class="block border border-oes-neutral-200 rounded-lg overflow-hidden" title="' + escapeHtmlVal(f.nama_asli) + '">' +
                            '<img src="' + escapeHtmlVal(f.url) + '" alt="' + escapeHtmlVal(f.nama_asli) + '" loading="lazy" decoding="async" style="width:72px;height:56px;object-fit:cover;display:block;">' +
                            '</a>';
                    }
                    return '<a href="' + escapeHtmlVal(f.url) + '" target="_blank" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;">📎 ' + escapeHtmlVal(f.nama_asli) + '</a>';
                }).join('') + '</div>';
            }

            const badgesRow = (persenBadge || reviewBadge)
                ? '<div class="flex flex-wrap items-center gap-1.5 mt-1.5">' + persenBadge + reviewBadge + '</div>'
                : '';

            return '<div class="border border-oes-neutral-200 rounded-xl p-3 bg-oes-canvas-50">' +
                '<div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">' +
                    '<div class="text-xs font-semibold text-oes-neutral-800">' + escapeHtmlVal(l.nama_user) + '</div>' +
                    '<span class="text-[11px] text-oes-neutral-400 whitespace-nowrap">' + escapeHtmlVal(l.waktu) + '</span>' +
                '</div>' +
                badgesRow +
                '<div class="text-xs text-oes-neutral-700 leading-relaxed mt-2 break-words" style="white-space:pre-wrap;">' + escapeHtmlVal(l.catatan) + '</div>' +
                linksHtml + filesHtml +
            '</div>';
        }).join('');
    }

    function validasiFormValidasiJobdesk(e) {
        const errEl     = document.getElementById('err-vjd-catatan');
        const catatanEl = document.getElementById('vjd-catatan');
        errEl.style.display = 'none';
        errEl.textContent   = '';
        catatanEl.style.borderColor = '';

        const keputusan = (e.submitter && e.submitter.value) ? e.submitter.value : '';
        if (keputusan === 'Ditolak' && catatanEl.value.trim() === '') {
            errEl.textContent = 'Catatan revisi wajib diisi jika memilih Revisi.';
            errEl.style.display = 'block';
            catatanEl.style.borderColor = 'var(--oes-warning-text)';
            catatanEl.focus();
            e.preventDefault();
            return false;
        }
        return true;
    }

    function bukaModalValidasiJobdesk(data) {
        document.getElementById('err-vjd-catatan').style.display = 'none';
        document.getElementById('vjd-catatan').style.borderColor = '';
        document.getElementById('vjd-id').value          = data.id_jobdesk;
        document.getElementById('vjd-judul').textContent = data.judul;
        document.getElementById('vjd-penerima').textContent = data.penerima ? 'Penerima: ' + data.penerima : '';
        document.getElementById('vjd-deadline').textContent = data.deadline || 'Belum diatur';
        document.getElementById('vjd-poin').textContent     = '+' + data.poin + ' poin';
        document.getElementById('vjd-catatan').value        = data.catatan_validasi || '';
        document.getElementById('vjd-btn-setujui').textContent = 'Setujui (+' + data.poin + ' Poin)';

        // Badge Kanban
        const badgeEl = document.getElementById('vjd-badge-kanban');
        badgeEl.className = badgeMap[data.status_kanban] || 'oes-badge badge-neutral';
        badgeEl.textContent = data.status_kanban;

        // Deskripsi (sembunyikan jika kosong)
        const deskripsiEl = document.getElementById('vjd-deskripsi');
        if (data.deskripsi) {
            deskripsiEl.textContent = data.deskripsi;
            deskripsiEl.style.display = '';
        } else {
            deskripsiEl.style.display = 'none';
        }

        // Riwayat Progress
        document.getElementById('vjd-riwayat-list').innerHTML = renderRiwayatValidasi(data.riwayat_progress);

        bukaPopup('modal-validasi-jobdesk');
    }
    </script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
