<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/csrf.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';
require_once __DIR__ . '/../../models/JobdeskModel.php';

requireLogin();

$idProker  = (int) ($_GET['id'] ?? 0);
$activeTab = trim($_GET['tab'] ?? 'kegiatan');
if (!in_array($activeTab, ['kegiatan', 'panitia', 'jobdesk'], true)) {
    $activeTab = 'kegiatan';
}

$prokerModel = new ProkerModel($pdo);
$proker = $prokerModel->getById($idProker);
if (!$proker) {
    setFlash('error', 'Program kerja tidak ditemukan.');
    header('Location: index.php');
    exit;
}

$pageTitle     = 'Detail Proker: ' . $proker['nama_proker'];
$activeMenu    = 'proker';
$activeProker  = $proker;
$_SESSION['active_proker_id'] = $idProker;

$activeRole       = $_SESSION['role'] ?? 'anggota';
$currentUserId    = (int) ($_SESSION['user_id'] ?? 0);
$isAdmin          = isAdminRole($activeRole);
$isProkerReadOnly = isProkerTerkunci($proker);
$minTglBaru       = tanggalMinimalBaru($proker);

$panitiaUser    = $prokerModel->getPanitiaUser($currentUserId, $idProker);
$isKoorProker   = ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator');
$idDivisiKoor   = $isKoorProker ? (int) ($panitiaUser['id_divisi'] ?? 0) : 0;
$namaDivisiKoor = $isKoorProker ? ($panitiaUser['nama_divisi'] ?? '') : '';

$daftarDivisi       = $prokerModel->getDivisi($idProker);
$daftarKegiatan     = $prokerModel->getKegiatan($idProker);
$daftarPanitia      = $prokerModel->getPanitia($idProker);
$userBelumTerdaftar = $isAdmin ? $prokerModel->getUserBelumPanitia($idProker) : [];

$jobdeskModel  = new JobdeskModel($pdo);
$koorJob       = (!$isAdmin && $isKoorProker && $idDivisiKoor > 0);   // Koordinator: edit jobdesk divisinya + pilih penerima, tanpa hapus
$filterJobdesk = (!$isAdmin && ($_GET['filter'] ?? '') === 'saya') ? 'saya' : 'semua';
$divisiJobdesk = $jobdeskModel->getDivisiBerjobdesk($idProker);
$divFilter     = (int) ($_GET['div'] ?? 0);
if (!in_array($divFilter, array_map('intval', array_column($divisiJobdesk, 'id_divisi')), true)) {
    $divFilter = 0; // 0 = Umum (semua divisi, terakhir diedit di atas)
}
$daftarJobdesk = $jobdeskModel->getByProker($idProker, $filterJobdesk === 'saya' ? $currentUserId : 0, $divFilter, $divFilter === 0 ? 'terbaru' : 'tenggat');
$totalJobdesk  = $jobdeskModel->countByProker($idProker);
$calonPenerima = $koorJob ? $jobdeskModel->getCalonPenerima($idProker, $idDivisiKoor) : [];

include __DIR__ . '/../../includes/header.php';
?>

<div style="margin-bottom: 16px;">
    <a href="index.php" class="link-action" style="display: inline-flex; align-items: center; gap: 6px; font-weight: 500; text-decoration: none; color: var(--oes-neutral-600); font-size: 13px;">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
        Kembali ke Daftar Program Kerja
    </a>
</div>

<div class="oes-card" style="margin-bottom: 20px;">
    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap;">
        <div style="min-width: 0; flex: 1;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 6px; flex-wrap: wrap;">
                <h1 class="page-title" style="font-size: 22px; margin: 0;"><?php echo e($proker['nama_proker']); ?></h1>
                <?php echo renderBadge($proker['status_proker']); ?>
            </div>
            <div style="font-size: 13px; color: var(--oes-neutral-500);">
                Periode <?php echo e($proker['periode'] ?? '2026/2027'); ?> &middot;
                Pelaksanaan: <?php echo formatTanggal($proker['tanggal_mulai']); ?> – <?php echo formatTanggal($proker['tanggal_selesai']); ?>
            </div>
            <?php if (!empty($proker['deskripsi'])): ?>
                <div class="proker-desc-wrap">
                    <p class="proker-desc-text is-clamped"><?php echo e($proker['deskripsi']); ?></p>
                    <button type="button" class="proker-desc-toggle" aria-expanded="false" hidden>Selengkapnya</button>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?php if ($isProkerReadOnly): ?>
        <div class="alert-box-neutral" style="margin-top: 14px; font-size: 12px; background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border: 1px solid var(--oes-warning-border);">
            <?php echo e(alasanProkerTerkunci($proker)); ?>
        </div>
    <?php endif; ?>
</div>

<div class="oes-tabs" id="proker-tabs" style="margin-bottom: 20px;">
    <a href="detail.php?id=<?php echo $idProker; ?>&tab=kegiatan"
       class="oes-tab <?php echo $activeTab === 'kegiatan' ? 'active' : ''; ?>">
        Kegiatan &amp; Bobot Poin (<?php echo count($daftarKegiatan); ?>)
    </a>
    <a href="detail.php?id=<?php echo $idProker; ?>&tab=panitia"
       class="oes-tab <?php echo $activeTab === 'panitia' ? 'active' : ''; ?>">
        Kepanitiaan &amp; Divisi (<?php echo count($daftarPanitia); ?>)
    </a>
    <a href="detail.php?id=<?php echo $idProker; ?>&tab=jobdesk"
       class="oes-tab <?php echo $activeTab === 'jobdesk' ? 'active' : ''; ?>">
        Jobdesk (<?php echo $totalJobdesk; ?>)
    </a>
</div>

<?php if ($activeTab === 'kegiatan'): ?>
    <div class="oes-card oes-tab-panel" style="padding: 0; overflow: hidden; margin-bottom: 24px;">
        <div class="oes-card-actions" style="padding: 16px 20px; border-bottom: 1px solid var(--oes-neutral-200);">
            <div>
                <h2 class="section-title">Daftar Kegiatan Proker</h2>
                <div style="font-size: 12px; color: var(--oes-neutral-500);">
                    <?php if ($isAdmin): ?>
                        Admin menentukan nama kegiatan dan bobot poin presensi. Detail teknis pelaksanaan diatur oleh Koordinator di menu Kelola Presensi.
                    <?php else: ?>
                        Daftar rapat dan kegiatan Hari-H beserta bobot poin kontribusinya.
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!$isProkerReadOnly && ($isAdmin || $isKoorProker)): ?>
            <button type="button" class="btn btn-primary btn-sm" onclick="bukaModalKegiatan(null)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Kegiatan
            </button>
            <?php endif; ?>
        </div>

        <?php if (empty($daftarKegiatan)): ?>
            <div class="empty-state" style="border: none; padding: 48px 20px; text-align: center;">
                <div class="empty-state-title" style="font-weight: 600; font-size: 15px; color: var(--oes-neutral-800); margin-bottom: 4px;">Belum Ada Kegiatan</div>
                <div class="empty-state-desc" style="font-size: 13px; color: var(--oes-neutral-500);">
                    <?php echo ($isAdmin || $isKoorProker) ? 'Klik "Tambah Kegiatan" untuk menambahkan kegiatan Rapat atau Hari-H pada proker ini.' : 'Belum ada kegiatan pada program kerja ini.'; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="oes-table">
                    <thead>
                        <tr>
                            <th>Nama Kegiatan</th>
                            <th>Cakupan Divisi</th>
                            <th>Jenis</th>
                            <th>Pelaksanaan</th>
                            <th>Tempat / Tautan</th>
                            <th>Bobot Poin</th>
                            <th>Hadir Disetujui</th>
                            <?php if (!$isProkerReadOnly && ($isAdmin || $isKoorProker)): ?>
                            <th style="text-align: center;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarKegiatan as $keg): ?>
                            <tr>
                                <td style="font-weight: 600; color: var(--oes-neutral-900);">
                                    <?php echo e($keg['nama_kegiatan']); ?>
                                </td>
                                <td><?php echo !empty($keg['nama_divisi']) ? e($keg['nama_divisi']) : 'Semua Divisi'; ?></td>
                                <td><?php echo renderBadge($keg['jenis_kegiatan']); ?></td>
                                <td>
                                    <?php if ($keg['status_detail'] === 'Belum Dilengkapi'): ?>
                                        <span style="color: #b45309; font-size: 12px; font-weight: 500;">Menunggu Koordinator</span>
                                    <?php else: ?>
                                        <div style="font-weight: 500; color: var(--oes-neutral-900);"><?php echo formatTanggal($keg['tanggal']); ?></div>
                                        <div style="font-size: 12px; color: var(--oes-neutral-500);"><?php echo formatJam($keg['jam_mulai'], $keg['jam_selesai']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($keg['status_detail'] === 'Belum Dilengkapi'): ?>
                                        <span style="color: var(--oes-neutral-400);">-</span>
                                    <?php else: ?>
                                        <div style="margin-bottom: 4px;"><?php echo renderBadge($keg['pelaksanaan'] ?? $keg['mode_kegiatan'] ?? 'Offline'); ?></div>
                                        <div style="font-size: 12px; color: var(--oes-neutral-600); max-width: 220px; white-space: normal;"><?php echo e($keg['tempat_atau_link'] ?? '-'); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td style="font-weight: 700; color: var(--oes-primary-800);">
                                    +<?php echo (int) $keg['bobot_poin']; ?> poin
                                </td>
                                <td style="font-size: 13px; color: var(--oes-neutral-700);">
                                    <?php echo (int) ($keg['total_hadir'] ?? 0); ?> orang
                                </td>
                                <?php if (!$isProkerReadOnly && ($isAdmin || $isKoorProker)): ?>
                                <?php
                                $canKelolaKeg    = $isAdmin || ($isKoorProker && (empty($keg['id_divisi']) || (int) ($keg['id_divisi'] ?? 0) === $idDivisiKoor));
                                $kegBerakhir     = ($keg['status_detail'] !== 'Belum Dilengkapi' && isKegiatanBerakhir($keg));
                                $bisaValidasiKeg = $canKelolaKeg && ($keg['status_detail'] !== 'Belum Dilengkapi');
                                $urlValKeg       = '../presensi/validasi.php?proker_id=' . $idProker . '&kegiatan_id=' . (int) $keg['id_kegiatan'];
                                ?>
                                <td style="text-align: center;">
                                    <?php if ($kegBerakhir): ?>
                                        <?php if ($bisaValidasiKeg): ?>
                                            <div class="table-actions" style="justify-content: center;">
                                                <a href="<?php echo e($urlValKeg); ?>" class="btn btn-primary btn-sm">Validasi</a>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--oes-neutral-400); font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    <?php elseif ($canKelolaKeg): ?>
                                        <div class="table-actions" style="justify-content: center;">
                                            <?php if ($bisaValidasiKeg): ?>
                                                <a href="<?php echo e($urlValKeg); ?>" class="btn btn-primary btn-sm">Validasi</a>
                                            <?php endif; ?>
                                            <button type="button" class="btn <?php echo ($keg['status_detail'] === 'Belum Dilengkapi') ? 'btn-primary' : 'btn-outline'; ?> btn-sm"
                                                    onclick='bukaModalAturPelaksanaan(<?php echo json_encode([
                                                        "id_kegiatan"      => (int) $keg["id_kegiatan"],
                                                        "nama_kegiatan"    => $keg["nama_kegiatan"],
                                                        "jenis_kegiatan"   => $keg["jenis_kegiatan"] ?? "Rapat",
                                                        "bobot_poin"       => (int) ($keg["bobot_poin"] ?? 20),
                                                        "id_divisi"        => (int) ($keg["id_divisi"] ?? 0),
                                                        "nama_divisi"      => $keg["nama_divisi"] ?? "",
                                                        "tanggal"          => $keg["tanggal"] ?? (!empty($proker["tanggal_selesai"]) && $minTglBaru > $proker["tanggal_selesai"] ? $proker["tanggal_selesai"] : $minTglBaru),
                                                        "jam_mulai"        => !empty($keg["jam_mulai"]) ? substr($keg["jam_mulai"], 0, 5) : "",
                                                        "jam_selesai"      => !empty($keg["jam_selesai"]) ? substr($keg["jam_selesai"], 0, 5) : "",
                                                        "pelaksanaan"      => $keg["pelaksanaan"] ?? $keg["mode_kegiatan"] ?? "Offline",
                                                        "tempat_atau_link" => $keg["tempat_atau_link"] ?? "",
                                                    ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                                <?php echo ($keg['status_detail'] === 'Belum Dilengkapi') ? 'Atur Pelaksanaan' : 'Ubah'; ?>
                                            </button>
                                            <?php if ($isAdmin): ?>
                                            <button type="button" class="btn btn-danger-outline btn-sm"
                                                    onclick="konfirmasiHapusKegiatan(<?php echo (int) $keg['id_kegiatan']; ?>, <?php echo htmlspecialchars(json_encode($keg['nama_kegiatan']), ENT_QUOTES, 'UTF-8'); ?>)">
                                                Hapus
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--oes-neutral-400); font-size: 12px;">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php elseif ($activeTab === 'jobdesk'): ?>
    <?php
    $urlJob = function (int $div, string $filter) use ($idProker) {
        return 'detail.php?id=' . $idProker . '&tab=jobdesk' . ($div > 0 ? '&div=' . $div : '') . ($filter === 'saya' ? '&filter=saya' : '');
    };
    ?>
    <div class="oes-card oes-tab-panel" style="padding: 0; overflow: hidden; margin-bottom: 24px;">
        <div class="jd-card-head">
            <div>
                <h2 class="section-title">Jobdesk Proker</h2>
                <div style="font-size: 12px; color: var(--oes-neutral-500);">
                    <?php if ($isAdmin): ?>
                        Admin menentukan jobdesk, tenggat, dan bobot poin per divisi. Penugasan ke anggota dilakukan Koordinator divisi.
                    <?php elseif ($koorJob): ?>
                        Edit jobdesk divisi <?php echo e($namaDivisiKoor); ?> dan tugaskan ke koordinator atau anggota divisi.
                    <?php else: ?>
                        Daftar tugas proker beserta tenggat dan bobot poinnya.
                    <?php endif; ?>
                </div>
            </div>
            <?php if (!$isProkerReadOnly && $isAdmin): ?>
            <button type="button" class="btn btn-primary btn-sm jd-btn-add" onclick="bukaModalJobdesk(null)">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Jobdesk
            </button>
            <?php endif; ?>
        </div>

        <div class="jd-filter-row">
            <div class="jd-pills">
                <a href="<?php echo e($urlJob(0, $filterJobdesk)); ?>" class="btn btn-sm <?php echo $divFilter === 0 ? 'btn-dark' : 'btn-outline'; ?>">Umum (<?php echo $totalJobdesk; ?>)</a>
                <?php foreach ($divisiJobdesk as $dj): ?>
                    <a href="<?php echo e($urlJob((int) $dj['id_divisi'], $filterJobdesk)); ?>" class="btn btn-sm <?php echo $divFilter === (int) $dj['id_divisi'] ? 'btn-dark' : 'btn-outline'; ?>">
                        <?php echo e($dj['nama_divisi']); ?> (<?php echo (int) $dj['total']; ?>)
                    </a>
                <?php endforeach; ?>
            </div>
            <?php if (!$isAdmin): ?>
            <a href="../jobdesk/kanban.php?proker_id=<?php echo $idProker; ?>" class="btn btn-sm btn-outline">Tugas Saya</a>
            <?php endif; ?>
        </div>

        <?php if (empty($daftarJobdesk)): ?>
            <div class="empty-state" style="border: none; padding: 48px 20px; text-align: center;">
                <div class="empty-state-title" style="font-weight: 600; font-size: 15px; color: var(--oes-neutral-800); margin-bottom: 4px;">
                    <?php echo $filterJobdesk === 'saya' ? 'Belum Ada Tugas untuk Kamu' : 'Belum Ada Jobdesk'; ?>
                </div>
                <div class="empty-state-desc" style="font-size: 13px; color: var(--oes-neutral-500);">
                    <?php if ($filterJobdesk === 'saya'): ?>
                        Tugas yang ditujukan kepadamu akan muncul di sini.
                    <?php elseif ($isAdmin): ?>
                        Klik "Tambah Jobdesk" untuk membuat tugas pertama.
                    <?php else: ?>
                        Admin belum menambahkan jobdesk pada program kerja ini.
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="oes-table jd-table">
                    <thead>
                        <tr>
                            <th>Jobdesk</th>
                            <?php if ($divFilter === 0): ?><th>Divisi</th><?php endif; ?>
                            <th>Penerima</th>
                            <th>Tenggat</th>
                            <th>Bobot Poin</th>
                            <th>Status</th>
                            <?php if (!$isProkerReadOnly && ($isAdmin || $koorJob)): ?>
                            <th style="text-align: center;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarJobdesk as $job): ?>
                            <?php
                            $terlambat = !empty($job['deadline']) && $job['deadline'] < date('Y-m-d') && !in_array($job['status_kanban'], ['Done', 'Closed'], true);
                            $closed    = ($job['status_kanban'] === 'Closed');
                            $jsonJob = htmlspecialchars(json_encode([
                                'id_jobdesk' => (int) $job['id_jobdesk'],
                                'judul'      => $job['judul'],
                                'deskripsi'  => $job['deskripsi'] ?? '',
                                'deadline'   => $job['deadline'] ?? '',
                                'bobot_poin' => (int) $job['bobot_poin'],
                                'id_divisi'  => (int) ($job['id_divisi'] ?? 0),
                                'penerima'   => array_map('intval', array_column($job['penerima'], 'id_user')),
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr>
                                <td class="jd-cell-title">
                                    <div style="font-weight: 600; color: var(--oes-neutral-900);"><?php echo e($job['judul']); ?></div>
                                    <?php if (!empty($job['deskripsi'])): ?>
                                        <div style="font-size: 12px; color: var(--oes-neutral-500);"><?php echo e(mb_strimwidth($job['deskripsi'], 0, 90, '…')); ?></div>
                                    <?php endif; ?>
                                </td>
                                <?php if ($divFilter === 0): ?>
                                <td data-label="Divisi"><?php echo !empty($job['nama_divisi']) ? e($job['nama_divisi']) : '-'; ?></td>
                                <?php endif; ?>
                                <td class="jd-cell-penerima" data-label="Penerima">
                                    <?php if (empty($job['penerima'])): ?>
                                        <span style="color: var(--oes-neutral-400);">Belum ditugaskan</span>
                                    <?php else: ?>
                                        <?php echo e(implode(', ', array_column($job['penerima'], 'nama'))); ?>
                                    <?php endif; ?>
                                </td>
                                <td data-label="Tenggat">
                                    <?php if (empty($job['deadline'])): ?>
                                        <span style="color: var(--oes-neutral-400);">-</span>
                                    <?php else: ?>
                                        <div style="font-weight: 500; <?php echo $terlambat ? 'color: #b91c1c;' : ''; ?>"><?php echo formatTanggal($job['deadline']); ?></div>
                                        <?php if ($terlambat): ?><div style="font-size: 11px; color: #b91c1c;">Terlambat</div><?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td class="jd-cell-poin" data-label="Bobot Poin">+<?php echo (int) $job['bobot_poin']; ?> poin</td>
                                <td data-label="Status"><?php echo renderBadge($job['status_kanban']); ?></td>
                                <?php if (!$isProkerReadOnly && ($isAdmin || $koorJob)): ?>
                                <?php
                                $jobTerkunci     = isJobdeskTerkunci($job, $proker);
                                $canKelolaJob    = $isAdmin || ($koorJob && (int) ($job['id_divisi'] ?? 0) === $idDivisiKoor);
                                $bisaValidasiJob = $canKelolaJob && in_array($job['status_kanban'], ['Review', 'Done'], true);
                                $urlValJob       = '../jobdesk/validasi.php?proker_id=' . $idProker . ($isAdmin && !empty($job['id_divisi']) ? '&div=' . (int) $job['id_divisi'] : '');
                                ?>
                                <td class="jd-cell-actions" style="text-align: center;">
                                    <?php if ($closed || $jobTerkunci): ?>
                                        <?php if ($bisaValidasiJob): ?>
                                            <div class="table-actions" style="justify-content: center;">
                                                <a href="<?php echo e($urlValJob); ?>" class="btn btn-primary btn-sm">Validasi</a>
                                            </div>
                                        <?php else: ?>
                                            <span style="color: var(--oes-neutral-400); font-size: 12px;">-</span>
                                        <?php endif; ?>
                                    <?php elseif ($isAdmin): ?>
                                        <div class="table-actions" style="justify-content: center;">
                                            <?php if ($bisaValidasiJob): ?>
                                                <a href="<?php echo e($urlValJob); ?>" class="btn btn-primary btn-sm">Validasi</a>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline btn-sm" onclick='bukaModalJobdesk(<?php echo $jsonJob; ?>)'>Edit</button>
                                            <button type="button" class="btn btn-danger-outline btn-sm"
                                                    onclick="konfirmasiHapusJobdesk(<?php echo (int) $job['id_jobdesk']; ?>, <?php echo htmlspecialchars(json_encode($job['judul']), ENT_QUOTES, 'UTF-8'); ?>)">
                                                Hapus
                                            </button>
                                        </div>
                                    <?php elseif ($canKelolaJob): ?>
                                        <div class="table-actions" style="justify-content: center;">
                                            <?php if ($bisaValidasiJob): ?>
                                                <a href="<?php echo e($urlValJob); ?>" class="btn btn-primary btn-sm">Validasi</a>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline btn-sm" onclick='bukaModalJobdesk(<?php echo $jsonJob; ?>)'>Edit</button>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: var(--oes-neutral-400); font-size: 12px;">-</span>
                                    <?php endif; ?>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

<?php else: ?>
    <div class="oes-card" style="margin-bottom: 20px;">
        <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
            <div>
                <h2 class="section-title">Daftar Divisi Proker</h2>
                <div style="font-size: 12px; color: var(--oes-neutral-500);">Divisi yang tersedia dalam susunan panitia proker ini.</div>
            </div>
            <?php if (!$isProkerReadOnly && $isAdmin): ?>
            <button type="button" class="btn btn-outline btn-sm" onclick="bukaPopup('modal-tambah-divisi')">
                + Tambah Divisi
            </button>
            <?php endif; ?>
        </div>

        <div style="display: flex; flex-wrap: wrap; gap: 8px; margin-top: 14px;">
            <?php if (empty($daftarDivisi)): ?>
                <span style="font-size: 13px; color: var(--oes-neutral-500);">Belum ada divisi yang dibuat.</span>
            <?php else: ?>
                <?php foreach ($daftarDivisi as $d): ?>
                    <span class="oes-badge badge-outline" style="padding: 6px 12px; font-size: 12px; display: inline-flex; align-items: center; gap: 8px; border-radius: 9999px;">
                        <span><?php echo e($d['nama_divisi']); ?></span>
                        <?php if (!$isProkerReadOnly && $isAdmin): ?>
                        <button type="button"
                                onclick="konfirmasiHapusDivisi(<?php echo (int) $d['id_divisi']; ?>, <?php echo htmlspecialchars(json_encode($d['nama_divisi']), ENT_QUOTES, 'UTF-8'); ?>)"
                                title="Hapus divisi"
                                style="border: none; background: transparent; color: var(--oes-neutral-400); cursor: pointer; font-size: 15px; font-weight: bold; line-height: 1; padding: 0;">
                            &times;
                        </button>
                        <?php endif; ?>
                    </span>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="oes-card" style="padding: 0; overflow: hidden; margin-bottom: 24px;">
        <div class="oes-card-actions" style="padding: 16px 20px; border-bottom: 1px solid var(--oes-neutral-200);">
            <div>
                <h2 class="section-title">Susunan Panitia Proker</h2>
                <div style="font-size: 12px; color: var(--oes-neutral-500);">Daftar Koordinator dan Anggota divisi pada proker ini.</div>
            </div>
            <?php if (!$isProkerReadOnly && $isAdmin): ?>
            <button type="button" class="btn btn-primary btn-sm" onclick="bukaPopup('modal-tambah-panitia')">
                + Tambah ke Kepanitiaan
            </button>
            <?php endif; ?>
        </div>

        <?php
        // Hitung jumlah panitia per divisi untuk filter tombol
        $countPanitiaPerDivisi = [];
        $countPanitiaTanpaDiv  = 0;
        foreach ($daftarPanitia as $panItem) {
            $dId = (int) ($panItem['id_divisi'] ?? 0);
            if ($dId > 0) {
                $countPanitiaPerDivisi[$dId] = ($countPanitiaPerDivisi[$dId] ?? 0) + 1;
            } else {
                $countPanitiaTanpaDiv++;
            }
        }
        ?>

        <?php if (!empty($daftarPanitia) && (!empty($daftarDivisi) || $countPanitiaTanpaDiv > 0)): ?>
            <div class="panitia-divisi-filter" id="panitia-divisi-filter">
                <button type="button" class="btn btn-sm btn-dark panitia-div-btn" data-div-id="all" onclick="filterPanitiaByDivisi('all', this)">
                    Semua Divisi (<?php echo count($daftarPanitia); ?>)
                </button>
                <?php foreach ($daftarDivisi as $d): ?>
                    <?php $dId = (int) $d['id_divisi']; $cnt = $countPanitiaPerDivisi[$dId] ?? 0; ?>
                    <button type="button" class="btn btn-sm btn-outline panitia-div-btn" data-div-id="<?php echo $dId; ?>" onclick="filterPanitiaByDivisi('<?php echo $dId; ?>', this)">
                        <?php echo e($d['nama_divisi']); ?> (<?php echo $cnt; ?>)
                    </button>
                <?php endforeach; ?>
                <?php if ($countPanitiaTanpaDiv > 0): ?>
                    <button type="button" class="btn btn-sm btn-outline panitia-div-btn" data-div-id="0" onclick="filterPanitiaByDivisi('0', this)">
                        Belum Diatur (<?php echo $countPanitiaTanpaDiv; ?>)
                    </button>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($daftarPanitia)): ?>
            <div class="empty-state" style="border: none; padding: 48px 20px; text-align: center;">
                <div class="empty-state-title" style="font-weight: 600; font-size: 15px; color: var(--oes-neutral-800); margin-bottom: 4px;">Belum Ada Panitia</div>
                <div class="empty-state-desc" style="font-size: 13px; color: var(--oes-neutral-500);">
                    <?php echo (!$isProkerReadOnly && $isAdmin) ? 'Klik "+ Tambah ke Kepanitiaan" untuk menempatkan anggota dan koordinator.' : 'Belum ada panitia yang terdaftar.'; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="oes-table" id="tabel-susunan-panitia">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>NIM</th>
                            <th>Divisi</th>
                            <th>Jabatan di Proker</th>
                            <?php if (!$isProkerReadOnly && $isAdmin): ?>
                            <th style="text-align: right;">Aksi</th>
                            <?php endif; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($daftarPanitia as $pan): ?>
                            <?php
                            $jsonPan = htmlspecialchars(json_encode([
                                'id_panitia' => (int) $pan['id_panitia'],
                                'nama'       => $pan['nama'],
                                'id_divisi'  => (int) ($pan['id_divisi'] ?? 0),
                                'jabatan'    => $pan['jabatan'],
                            ], JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
                            ?>
                            <tr class="panitia-row" data-divisi-id="<?php echo (int) ($pan['id_divisi'] ?? 0); ?>">
                                <td style="font-weight: 600; color: var(--oes-neutral-900);"><?php echo e($pan['nama']); ?></td>
                                <td style="font-family: monospace; font-size: 12px; color: var(--oes-neutral-600); white-space: nowrap;"><?php echo e($pan['nim']); ?></td>
                                <td><?php echo renderBadge($pan['nama_divisi'] ?? 'Belum Diatur'); ?></td>
                                <td>
                                    <?php if ($pan['jabatan'] === 'Koordinator'): ?>
                                        <span class="oes-badge badge-dark">Koordinator</span>
                                    <?php else: ?>
                                        <span class="oes-badge badge-neutral">Anggota</span>
                                    <?php endif; ?>
                                </td>
                                <?php if (!$isProkerReadOnly && $isAdmin): ?>
                                <td style="text-align: right;">
                                    <div class="table-actions" style="justify-content: flex-end;">
                                        <button type="button" class="btn btn-outline btn-sm" onclick='bukaModalAturJabatan(<?php echo $jsonPan; ?>)'>
                                            Atur
                                        </button>
                                        <button type="button" class="btn btn-danger-outline btn-sm"
                                                onclick="konfirmasiKeluarkanPanitia(<?php echo (int) $pan['id_panitia']; ?>, <?php echo htmlspecialchars(json_encode($pan['nama']), ENT_QUOTES, 'UTF-8'); ?>)">
                                            Keluarkan
                                        </button>
                                    </div>
                                </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="panitia-filter-empty" style="display: none;">
                            <td colspan="<?php echo (!$isProkerReadOnly && $isAdmin) ? 5 : 4; ?>" style="text-align: center; padding: 32px 16px; color: var(--oes-neutral-500); font-size: 13px;">
                                Belum ada panitia pada divisi ini.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($isAdmin || $isKoorProker): ?>
    <div class="modal-backdrop" id="modal-tambah-kegiatan">
        <div class="modal-dialog" style="max-width: 480px;">
            <div class="modal-header">
                <h3 class="modal-title" id="keg-modal-judul">Tambah Kegiatan Proker</h3>
                <button type="button" class="modal-close" onclick="tutupPopup('modal-tambah-kegiatan')">&times;</button>
            </div>
            <form method="post" action="proses.php" novalidate onsubmit="return validasiFormKegiatan(this)">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" id="keg-aksi" value="tambah_kegiatan">
                <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
                <input type="hidden" name="id_kegiatan" id="keg-id" value="">
                <?php echo submitTokenField('tambah_kegiatan'); ?>
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Nama Kegiatan *</label>
                        <input type="text" name="nama_kegiatan" id="keg-nama" class="form-control w-full" placeholder="Contoh: Rapat Pleno 1" required>
                    </div>
                    <div class="form-row-2" style="margin-bottom: 14px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Jenis Kegiatan *</label>
                            <select name="jenis_kegiatan" id="keg-jenis" class="form-select w-full" required>
                                <option value="Rapat">Rapat</option>
                                <option value="Hari-H">Hari-H</option>
                            </select>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Bobot Poin *</label>
                            <input type="number" name="bobot_poin" id="keg-bobot" class="form-control w-full" value="20" min="1" max="500" required>
                        </div>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Divisi Penyelenggara</label>
                        <?php if ($isKoorProker && !$isAdmin): ?>
                            <input type="hidden" name="id_divisi" id="keg-divisi" value="<?php echo $idDivisiKoor; ?>">
                            <input type="text" id="keg-divisi-label" class="form-control w-full" value="<?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?>" data-default-label="<?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
                        <?php else: ?>
                            <select name="id_divisi" id="keg-divisi" class="form-select w-full">
                                <option value="0">Semua Divisi (Umum)</option>
                                <?php foreach ($daftarDivisi as $d): ?>
                                    <option value="<?php echo (int) $d['id_divisi']; ?>"><?php echo e($d['nama_divisi']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endif; ?>
                    </div>

                    <div style="border-top: 1px dashed var(--oes-neutral-200); padding-top: 12px; margin-top: 4px; margin-bottom: 14px;">
                        <div style="font-size: 12px; font-weight: 600; color: var(--oes-neutral-700); margin-bottom: 10px;">Jadwal &amp; Pelaksanaan (Opsional)</div>
                        <div class="form-group" style="margin-bottom: 10px;">
                            <label class="form-label">Tanggal Pelaksanaan</label>
                            <input type="date" name="tanggal" id="keg-tanggal" class="form-control w-full"
                                   min="<?php echo htmlspecialchars($minTglBaru); ?>"
                                   max="<?php echo htmlspecialchars($proker['tanggal_selesai'] ?? ''); ?>">
                            <?php if (!empty($proker['tanggal_mulai']) && !empty($proker['tanggal_selesai'])): ?>
                                <div style="font-size: 11px; color: var(--oes-neutral-500); margin-top: 4px;">
                                    Batas tanggal: <strong><?php echo formatTanggal($minTglBaru); ?></strong> s/d <strong><?php echo formatTanggal($proker['tanggal_selesai']); ?></strong> (minimal hari ini)
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="form-row-2" style="margin-bottom: 10px;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Jam Mulai</label>
                                <input type="time" name="jam_mulai" id="keg-jam-mulai" class="form-control w-full">
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Jam Selesai</label>
                                <input type="time" name="jam_selesai" id="keg-jam-selesai" class="form-control w-full">
                            </div>
                        </div>
                        <div class="form-row-2" style="margin-bottom: 0;">
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Pelaksanaan</label>
                                <select name="pelaksanaan" id="keg-pelaksanaan" class="form-select w-full">
                                    <option value="Offline">Offline</option>
                                    <option value="Online">Online</option>
                                </select>
                            </div>
                            <div class="form-group" style="margin-bottom: 0;">
                                <label class="form-label">Tempat / Ruangan / Link</label>
                                <input type="text" name="tempat_atau_link" id="keg-tempat" class="form-control w-full" placeholder="Contoh: Gedung Sipil Lt. 7">
                            </div>
                        </div>
                    </div>

                    <div class="alert-box-neutral" id="keg-helper-info" style="font-size: 12px; margin-bottom: 0;">
                        💡 Jadwal dan tempat dapat diisi langsung sekarang atau diatur kapan saja via tombol <strong>Atur Pelaksanaan</strong>.
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-kegiatan')">Batal</button>
                    <button type="submit" class="btn btn-primary" id="keg-btn-submit">Simpan Kegiatan</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($isAdmin): ?>

    <div class="modal-backdrop" id="modal-tambah-divisi">
        <div class="modal-dialog" style="max-width: 420px;">
            <div class="modal-header">
                <h3 class="modal-title">Tambah Divisi Baru</h3>
                <button type="button" class="modal-close" onclick="tutupPopup('modal-tambah-divisi')">&times;</button>
            </div>
            <form method="post" action="proses.php">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" value="tambah_divisi">
                <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Nama Divisi *</label>
                        <input type="text" name="nama_divisi" class="form-control" placeholder="Contoh: Divisi Konsumsi" required>
                    </div>
                </div>
                <div class="modal-footer" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-divisi')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-backdrop" id="modal-tambah-panitia">
        <div class="modal-dialog" style="max-width: 520px;">
            <div class="modal-header">
                <h3 class="modal-title">Tambah ke Kepanitiaan</h3>
                <button type="button" class="modal-close" onclick="tutupPopup('modal-tambah-panitia')">&times;</button>
            </div>
            <form method="post" action="proses.php" onsubmit="return cekSubmitPanitia(this);">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" value="tambah_panitia">
                <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Divisi Tujuan *</label>
                        <select name="id_divisi" id="tambah-panitia-divisi" class="form-select" style="width: 100%;" required onchange="cekInfoKoorTambah()">
                            <option value="">Pilih Divisi</option>
                            <?php foreach ($daftarDivisi as $d): ?>
                                <option value="<?php echo (int) $d['id_divisi']; ?>"><?php echo e($d['nama_divisi']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <div id="info-tambah-panitia-koor" class="bg-oes-warning-bg text-oes-warning-text" style="display: none; margin-top: 8px; padding: 8px 12px; border-radius: var(--radius-md); font-size: 12px; font-weight: 500;"></div>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Jabatan di Proker *</label>
                        <div class="panitia-mode-radios">
                            <label class="panitia-mode-option">
                                <input type="radio" name="jabatan" value="Anggota" checked onchange="gantiModePanitia('Anggota')">
                                <span>Anggota <span style="font-size: 11px; color: var(--oes-neutral-500);">(Pilih banyak)</span></span>
                            </label>
                            <label class="panitia-mode-option">
                                <input type="radio" name="jabatan" value="Koordinator" onchange="gantiModePanitia('Koordinator')">
                                <span>Koordinator <span style="font-size: 11px; color: var(--oes-neutral-500);">(Maks 1 orang)</span></span>
                            </label>
                        </div>
                    </div>

                    <div class="form-group" id="box-anggota" style="margin-bottom: 0;">
                        <div style="display: flex; justify-content: space-between; align-items: center; gap: 8px; flex-wrap: wrap; margin-bottom: 6px;">
                            <label class="form-label" style="margin: 0;">Pilih Calon Anggota *</label>
                            <div style="font-size: 11px; display: flex; gap: 8px;">
                                <button type="button" onclick="centangSemuaCalon(true)" style="background: none; border: none; padding: 0; color: var(--oes-primary-700); font-weight: 600; cursor: pointer;">Pilih Semua</button>
                                <span style="color: var(--oes-neutral-300);">|</span>
                                <button type="button" onclick="centangSemuaCalon(false)" style="background: none; border: none; padding: 0; color: var(--oes-neutral-500); cursor: pointer;">Batal Semua</button>
                            </div>
                        </div>

                        <div style="margin-bottom: 8px;">
                            <input type="text" id="cari-calon-anggota" class="form-control" placeholder="Cari nama atau NIM anggota..." style="font-size: 12px; padding: 7px 11px;" oninput="filterCalon(this.value)">
                        </div>

                        <div id="list-calon-anggota" class="calon-list-box">
                            <?php if (empty($userBelumTerdaftar)): ?>
                                <div class="calon-list-empty">
                                    Semua akun aktif sudah terdaftar di kepanitiaan proker ini.
                                </div>
                            <?php else: ?>
                                <?php foreach ($userBelumTerdaftar as $c): ?>
                                    <label class="item-calon calon-item-row">
                                        <input type="checkbox" name="user_ids[]" value="<?php echo (int) $c['id_user']; ?>" class="cb-calon calon-check" onchange="hitungTerpilih()">
                                        <span class="calon-info">
                                            <span class="nama-calon"><?php echo e($c['nama']); ?></span>
                                            <span class="nim-calon">NIM: <?php echo e($c['nim']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                                <div id="empty-calon-anggota" class="calon-list-empty" style="display: none;">
                                    Tidak ada anggota yang cocok dengan pencarian.
                                </div>
                            <?php endif; ?>
                        </div>
                        <div id="counter-terpilih" style="font-size: 11px; color: var(--oes-neutral-500); margin-top: 6px;">0 anggota dipilih</div>
                    </div>

                    <div class="form-group" id="box-koor" style="display: none; margin-bottom: 0;">
                        <label class="form-label" style="margin-bottom: 6px;">Pilih Koordinator Divisi *</label>
                        <div style="margin-bottom: 8px;">
                            <input type="text" id="cari-calon-koor" class="form-control" placeholder="Cari nama atau NIM calon koordinator..." style="font-size: 12px; padding: 7px 11px;" oninput="filterCalonKoor(this.value)">
                        </div>

                        <div id="list-calon-koor" class="calon-list-box">
                            <?php if (empty($userBelumTerdaftar)): ?>
                                <div class="calon-list-empty">
                                    Semua akun aktif sudah terdaftar di kepanitiaan proker ini.
                                </div>
                            <?php else: ?>
                                <?php foreach ($userBelumTerdaftar as $c): ?>
                                    <label class="item-calon-koor calon-item-row">
                                        <input type="radio" name="id_user_koor" value="<?php echo (int) $c['id_user']; ?>" class="rb-calon-koor calon-check" onchange="updateTerpilihKoor(this)" data-nama="<?php echo e($c['nama']); ?>" data-nim="<?php echo e($c['nim']); ?>">
                                        <span class="calon-info">
                                            <span class="nama-calon-koor nama-calon"><?php echo e($c['nama']); ?></span>
                                            <span class="nim-calon-koor nim-calon">NIM: <?php echo e($c['nim']); ?></span>
                                        </span>
                                    </label>
                                <?php endforeach; ?>
                                <div id="empty-calon-koor" class="calon-list-empty" style="display: none;">
                                    Tidak ada calon koordinator yang cocok dengan pencarian.
                                </div>
                            <?php endif; ?>
                        </div>
                        <div id="info-terpilih-koor" style="font-size: 11px; color: var(--oes-neutral-500); margin-top: 6px;">Belum ada koordinator dipilih</div>

                        <div class="alert-box-neutral" style="font-size: 12px; margin-top: 10px; margin-bottom: 0;">
                            💡 Setiap divisi hanya boleh memiliki <strong>1 Koordinator</strong>. Role sistem akun otomatis disesuaikan.
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-panitia')">Batal</button>
                    <button type="submit" class="btn btn-primary">Tambahkan</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal-backdrop" id="modal-atur-jabatan">
        <div class="modal-dialog" style="max-width: 440px;">
            <div class="modal-header">
                <h3 class="modal-title">Atur Divisi &amp; Jabatan</h3>
                <button type="button" class="modal-close" onclick="tutupPopup('modal-atur-jabatan')">&times;</button>
            </div>
            <form method="post" action="proses.php" onsubmit="return cekSubmitAturJabatan(this);">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" value="atur_jabatan">
                <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
                <input type="hidden" name="id_panitia" id="atur-id-panitia" value="">
                <div class="modal-body">
                    <div style="background-color: var(--oes-neutral-50); border-radius: var(--radius-md); padding: 12px 14px; margin-bottom: 14px;">
                        <div style="font-size: 11px; color: var(--oes-neutral-500); text-transform: uppercase;">Nama Panitia</div>
                        <strong id="atur-nama-panitia" style="font-size: 14px; color: var(--oes-neutral-900);">—</strong>
                    </div>

                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Divisi *</label>
                        <select name="id_divisi" id="atur-select-divisi" class="form-select" style="width: 100%;" required onchange="cekInfoAturJabatan()">
                            <?php foreach ($daftarDivisi as $d): ?>
                                <option value="<?php echo (int) $d['id_divisi']; ?>"><?php echo e($d['nama_divisi']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Jabatan *</label>
                        <select name="jabatan" id="atur-select-jabatan" class="form-select" style="width: 100%;" required onchange="cekInfoAturJabatan()">
                            <option value="Anggota">Anggota</option>
                            <option value="Koordinator">Koordinator</option>
                        </select>
                        <div id="info-atur-jabatan-koor" class="bg-oes-warning-bg text-oes-warning-text" style="display: none; margin-top: 8px; padding: 8px 12px; border-radius: var(--radius-md); font-size: 12px; font-weight: 500;"></div>
                    </div>
                </div>
                <div class="modal-footer" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-atur-jabatan')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <form method="post" action="proses.php" id="form-hapus-divisi" style="display:none;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="aksi" value="hapus_divisi">
        <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
        <input type="hidden" name="id_divisi" id="hapus-div-id" value="">
    </form>

    <form method="post" action="proses.php" id="form-keluarkan-panitia" style="display:none;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="aksi" value="keluarkan_panitia">
        <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
        <input type="hidden" name="id_panitia" id="keluarkan-pan-id" value="">
    </form>
<?php endif; ?>

<?php if ($isAdmin || $koorJob): ?>
    <div class="modal-backdrop" id="modal-jobdesk">
        <div class="modal-dialog" style="max-width: 480px;">
            <div class="modal-header">
                <h3 class="modal-title" id="jobdesk-modal-judul">Tambah Jobdesk</h3>
                <button type="button" class="modal-close" onclick="tutupPopup('modal-jobdesk')">&times;</button>
            </div>
            <form method="post" action="../jobdesk/proses.php" novalidate onsubmit="return validasiFormJobdesk(this)">
                <?php echo csrfField(); ?>
                <input type="hidden" name="aksi" id="jobdesk-aksi" value="tambah_jobdesk">
                <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
                <input type="hidden" name="id_jobdesk" id="jobdesk-id" value="">
                <input type="hidden" name="div" value="<?php echo $divFilter; ?>">
                <?php echo submitTokenField('tambah_jobdesk'); ?>
                <div class="modal-body">
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Judul Jobdesk *</label>
                        <input type="text" name="judul" id="jobdesk-judul" class="form-control" placeholder="Contoh: Desain poster publikasi" maxlength="150" required>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Deskripsi</label>
                        <textarea name="deskripsi" id="jobdesk-deskripsi" class="form-control" rows="3" placeholder="Detail tugas (opsional)"></textarea>
                    </div>
                    <div class="form-group" style="margin-bottom: 14px;">
                        <label class="form-label">Divisi *</label>
                        <?php if ($isAdmin): ?>
                        <select name="id_divisi" id="jobdesk-divisi" class="form-select" style="width: 100%;" required onchange="filterPenerimaJobdesk()">
                            <option value="">Pilih Divisi</option>
                            <?php foreach ($daftarDivisi as $d): ?>
                                <option value="<?php echo (int) $d['id_divisi']; ?>"><?php echo e($d['nama_divisi']); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <?php else: ?>
                        <input type="hidden" name="id_divisi" id="jobdesk-divisi" value="<?php echo $idDivisiKoor; ?>">
                        <input type="text" class="form-control" value="<?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?>" readonly style="background: #f1f5f9; cursor: not-allowed;">
                        <?php endif; ?>
                    </div>
                    <div class="form-row-2" style="margin-bottom: 14px;">
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Tenggat Waktu</label>
                            <input type="date" name="deadline" id="jobdesk-deadline" class="form-control"
                                   min="<?php echo htmlspecialchars($minTglBaru); ?>"
                                   max="<?php echo htmlspecialchars($proker['tanggal_selesai'] ?? ''); ?>">
                            <?php if (!empty($proker['tanggal_mulai']) && !empty($proker['tanggal_selesai'])): ?>
                                <div style="font-size: 11px; color: var(--oes-neutral-500); margin-top: 4px;">
                                    Batas tenggat: <strong><?php echo formatTanggal($minTglBaru); ?></strong> s/d <strong><?php echo formatTanggal($proker['tanggal_selesai']); ?></strong>
                                </div>
                            <?php endif; ?>
                            <div id="err-jobdesk-deadline" class="text-xs text-oes-danger-text" style="display:none; margin-top: 4px;"></div>
                        </div>
                        <div class="form-group" style="margin-bottom: 0;">
                            <label class="form-label">Bobot Poin *</label>
                            <input type="number" name="bobot_poin" id="jobdesk-bobot" class="form-control" value="10" min="0" max="500" required>
                        </div>
                    </div>
                    <?php if ($isAdmin): ?>
                    <div class="alert-box-neutral" style="font-size: 12px; margin-bottom: 0;">
                        💡 Penerima tugas dipilih oleh Koordinator.
                    </div>
                    <?php else: ?>
                    <div class="form-group" style="margin-bottom: 0;">
                        <label class="form-label">Ditugaskan Kepada <span style="font-weight: 400; color: var(--oes-neutral-500);">(sesuai divisi jobdesk)</span></label>
                        <div style="max-height: 180px; overflow-y: auto; border: 1px solid var(--oes-neutral-200); border-radius: var(--radius-md); padding: 6px 10px; background: #fff;">
                            <?php foreach ($calonPenerima as $c): ?>
                                <label class="item-penerima" data-divisi="<?php echo (int) ($c['id_divisi'] ?? 0); ?>" style="display: flex; align-items: center; gap: 10px; padding: 6px 4px; border-bottom: 1px solid var(--oes-neutral-100); font-size: 13px; cursor: pointer;">
                                    <input type="checkbox" name="user_ids[]" value="<?php echo (int) $c['id_user']; ?>" class="cb-penerima">
                                    <span style="font-weight: 500;"><?php echo e($c['nama']); ?><?php echo (int) $c['id_user'] === $currentUserId ? ' (Saya)' : ''; ?></span>
                                    <span style="font-size: 11px; color: var(--oes-neutral-500); margin-left: auto;"><?php echo e($c['jabatan']); ?></span>
                                </label>
                            <?php endforeach; ?>
                            <?php if (empty($calonPenerima)): ?>
                                <div style="font-size: 12px; color: var(--oes-neutral-400); text-align: center; padding: 14px;">Belum ada koordinator/anggota di divisi ini.</div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="modal-footer" style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-jobdesk')">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Jobdesk</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <form method="post" action="../jobdesk/proses.php" id="form-hapus-jobdesk" style="display:none;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="aksi" value="hapus_jobdesk">
        <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
        <input type="hidden" name="id_jobdesk" id="hapus-jobdesk-id" value="">
        <input type="hidden" name="div" value="<?php echo $divFilter; ?>">
    </form>
<?php endif; ?>

<?php if ($isAdmin): ?>
    <form method="post" action="proses.php" id="form-hapus-kegiatan" style="display:none;">
        <?php echo csrfField(); ?>
        <input type="hidden" name="aksi" value="hapus_kegiatan">
        <input type="hidden" name="id_proker" value="<?php echo $idProker; ?>">
        <input type="hidden" name="id_kegiatan" id="hapus-keg-id" value="">
    </form>
<?php endif; ?>

<?php
$koordinatorPerDivisiMap = [];
foreach ($daftarPanitia as $panKoor) {
    if (($panKoor['jabatan'] ?? '') === 'Koordinator' && !empty($panKoor['id_divisi'])) {
        $koordinatorPerDivisiMap[(int) $panKoor['id_divisi']] = [
            'id_panitia'  => (int) $panKoor['id_panitia'],
            'nama'        => $panKoor['nama'] ?? '',
            'nama_divisi' => $panKoor['nama_divisi'] ?? 'Divisi ini',
        ];
    }
}
?>
<script>
const koordinatorPerDivisi = <?php echo json_encode($koordinatorPerDivisiMap, JSON_UNESCAPED_UNICODE); ?>;

function cekInfoAturJabatan() {
    const idPanitia = parseInt(document.getElementById('atur-id-panitia')?.value || '0', 10);
    const idDivisi  = parseInt(document.getElementById('atur-select-divisi')?.value || '0', 10);
    const jabatan   = document.getElementById('atur-select-jabatan')?.value || 'Anggota';
    const infoEl    = document.getElementById('info-atur-jabatan-koor');
    const selJab    = document.getElementById('atur-select-jabatan');

    const existing = (jabatan === 'Koordinator' && idDivisi > 0) ? koordinatorPerDivisi[idDivisi] : null;
    const isConflict = !!(existing && existing.id_panitia !== idPanitia);

    if (infoEl) {
        if (isConflict) {
            infoEl.textContent = '⚠ Koordinator untuk ' + existing.nama_divisi + ' sudah ada (' + existing.nama + ').';
            infoEl.style.display = 'block';
        } else {
            infoEl.textContent = '';
            infoEl.style.display = 'none';
        }
    }
    if (selJab) selJab.style.borderColor = isConflict ? 'var(--oes-warning-text)' : '';
    return !isConflict;
}

function cekInfoKoorTambah() {
    const modeRadio = document.querySelector('#modal-tambah-panitia input[name="jabatan"]:checked');
    const jabatan   = modeRadio ? modeRadio.value : 'Anggota';
    const idDivisi  = parseInt(document.getElementById('tambah-panitia-divisi')?.value || '0', 10);
    const infoEl    = document.getElementById('info-tambah-panitia-koor');
    const selDiv    = document.getElementById('tambah-panitia-divisi');

    const existing = (jabatan === 'Koordinator' && idDivisi > 0) ? koordinatorPerDivisi[idDivisi] : null;
    if (infoEl) {
        if (existing) {
            infoEl.textContent = '⚠ Koordinator untuk ' + existing.nama_divisi + ' sudah ada (' + existing.nama + ').';
            infoEl.style.display = 'block';
        } else {
            infoEl.textContent = '';
            infoEl.style.display = 'none';
        }
    }
    if (selDiv) selDiv.style.borderColor = existing ? 'var(--oes-warning-text)' : '';
    return !existing;
}

function cekSubmitAturJabatan(form) {
    return cekInfoAturJabatan();
}

function validasiBatasTanggal(inputTgl, label, shouldFocus = true) {
    if (!inputTgl) return true;
    inputTgl.style.borderColor = '';
    const parent = inputTgl.closest('.form-group');
    let errEl = parent ? parent.querySelector('.err-tanggal-inline') : null;
    if (!errEl && parent) {
        errEl = document.createElement('div');
        errEl.className = 'err-tanggal-inline text-xs text-oes-danger-text';
        errEl.style.marginTop = '4px';
        parent.appendChild(errEl);
    }
    if (errEl) {
        errEl.style.display = 'none';
        errEl.textContent = '';
    }

    if (inputTgl.value) {
        const val = inputTgl.value;
        const min = inputTgl.min;
        const max = inputTgl.max;
        let msg = '';
        if (min && val < min) {
            msg = label + ' tidak boleh lebih awal dari batas minimal (' + min + ').';
        } else if (max && val > max) {
            msg = label + ' tidak boleh melewati tanggal selesai proker (' + max + ').';
        }
        if (msg) {
            inputTgl.style.borderColor = 'var(--oes-danger-text)';
            if (errEl) {
                errEl.textContent = msg;
                errEl.style.display = 'block';
            }
            if (shouldFocus) inputTgl.focus();
            return false;
        }
    }
    return true;
}

function getTanggalHariIni() {
    const d = new Date();
    const y = d.getFullYear();
    const m = String(d.getMonth() + 1).padStart(2, '0');
    const day = String(d.getDate()).padStart(2, '0');
    return y + '-' + m + '-' + day;
}

function getJamSekarang() {
    const d = new Date();
    return String(d.getHours()).padStart(2, '0') + ':' + String(d.getMinutes()).padStart(2, '0');
}

function tambahMenit(hhmm, menit) {
    if (!hhmm || !/^\d{2}:\d{2}/.test(hhmm)) return '';
    const parts = hhmm.split(':');
    const total = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + menit;
    if (total >= 1440) return '23:59';
    const h = String(Math.floor(total / 60)).padStart(2, '0');
    const m = String(total % 60).padStart(2, '0');
    return h + ':' + m;
}

function tambahSatuMenit(hhmm) {
    return tambahMenit(hhmm, 1);
}

function syncMinJamMulai(form) {
    if (!form) return;
    const inTgl   = form.querySelector('input[name="tanggal"]');
    const inMulai = form.querySelector('input[name="jam_mulai"]');
    if (!inMulai) return;
    const tglVal = inTgl ? inTgl.value.trim() : '';
    if (tglVal === '' || tglVal === getTanggalHariIni()) {
        inMulai.min = getJamSekarang();
    } else {
        inMulai.removeAttribute('min');
    }
    validasiRentangJam(form, false);
}

function setFieldInlineError(inputEl, cls, msg) {
    if (!inputEl) return;
    inputEl.style.borderColor = msg ? 'var(--oes-danger-text)' : '';
    const parent = inputEl.closest('.form-group');
    if (!parent) return;
    let errEl = parent.querySelector('.' + cls);
    if (!errEl && msg) {
        errEl = document.createElement('div');
        errEl.className = cls + ' text-xs text-oes-danger-text';
        errEl.style.marginTop = '4px';
        parent.appendChild(errEl);
    }
    if (errEl) {
        errEl.textContent = msg || '';
        errEl.style.display = msg ? 'block' : 'none';
    }
}

function validasiRentangJam(form, shouldFocus = true) {
    const inTgl     = form.querySelector('input[name="tanggal"]');
    const inMulai   = form.querySelector('input[name="jam_mulai"]');
    const inSelesai = form.querySelector('input[name="jam_selesai"]');
    if (!inMulai || !inSelesai) return true;

    setFieldInlineError(inMulai, 'err-jam-inline', '');
    setFieldInlineError(inSelesai, 'err-jam-inline', '');

    const tglVal = inTgl ? inTgl.value.trim() : '';
    const m = inMulai.value.trim();
    const s = inSelesai.value.trim();
    let valid = true;
    let firstInvalid = null;

    if (m === '' && s !== '') {
        setFieldInlineError(inMulai, 'err-jam-inline', 'Isi jam mulai terlebih dahulu.');
        valid = false;
        firstInvalid = firstInvalid || inMulai;
    } else if (m !== '' && (tglVal === '' || tglVal === getTanggalHariIni())) {
        const jamSkrg = getJamSekarang();
        if (m < jamSkrg) {
            const msgMulai = tglVal === ''
                ? 'Untuk hari ini, jam mulai minimal jam sekarang (' + jamSkrg + '). Pilih tanggal mendatang jika untuk hari lain.'
                : 'Untuk hari ini, jam mulai minimal jam sekarang (' + jamSkrg + ').';
            setFieldInlineError(inMulai, 'err-jam-inline', msgMulai);
            valid = false;
            firstInvalid = firstInvalid || inMulai;
        }
    }

    if (m !== '' && s === '' && shouldFocus) {
        setFieldInlineError(inSelesai, 'err-jam-inline', 'Isi jam selesai kegiatan.');
        valid = false;
        firstInvalid = firstInvalid || inSelesai;
    } else if (m !== '' && s !== '' && s <= m) {
        setFieldInlineError(inSelesai, 'err-jam-inline', 'Jam selesai harus setelah jam mulai (' + m + ').');
        valid = false;
        firstInvalid = firstInvalid || inSelesai;
    }

    if (!valid && shouldFocus && firstInvalid) {
        firstInvalid.focus();
    }
    return valid;
}

document.querySelectorAll('form input[name="jam_mulai"]').forEach(function (inMulai) {
    const form = inMulai.closest('form');
    const inTgl = form ? form.querySelector('input[name="tanggal"]') : null;
    const inSelesai = form ? form.querySelector('input[name="jam_selesai"]') : null;
    if (!inSelesai) return;
    const syncMin = function () {
        inSelesai.min = tambahSatuMenit(inMulai.value);
        validasiRentangJam(form, false);
    };
    if (inTgl) {
        inTgl.addEventListener('change', function () {
            validasiBatasTanggal(inTgl, 'Tanggal kegiatan', false);
            syncMinJamMulai(form);
        });
        inTgl.addEventListener('input', function () {
            validasiBatasTanggal(inTgl, 'Tanggal kegiatan', false);
            syncMinJamMulai(form);
        });
    }
    inMulai.addEventListener('change', syncMin);
    inMulai.addEventListener('input', syncMin);
    inSelesai.addEventListener('change', function () {
        validasiRentangJam(form, false);
    });
    inSelesai.addEventListener('input', function () {
        validasiRentangJam(form, false);
    });
    if (inMulai.value) syncMin();
    syncMinJamMulai(form);
});

function validasiFormKegiatan(form) {
    if (form.dataset.submitting === '1') {
        return false;
    }
    const inTgl     = form.querySelector('input[name="tanggal"]');
    const inMulai   = form.querySelector('input[name="jam_mulai"]');
    const inSelesai = form.querySelector('input[name="jam_selesai"]');
    if (inTgl && ((inMulai && inMulai.value.trim() !== '') || (inSelesai && inSelesai.value.trim() !== '')) && inTgl.value.trim() === '') {
        setFieldInlineError(inTgl, 'err-tanggal-inline', 'Pilih tanggal pelaksanaan jika mengisi jam kegiatan.');
        inTgl.focus();
        return false;
    }
    if (!validasiBatasTanggal(inTgl, 'Tanggal kegiatan')) {
        return false;
    }
    if (!validasiRentangJam(form)) {
        return false;
    }
    if (!form.reportValidity()) {
        return false;
    }
    return typeof lockFormSubmit === 'function' ? lockFormSubmit(form, 'Menyimpan...') : true;
}

function validasiFormJobdesk(form) {
    if (form.dataset.submitting === '1') {
        return false;
    }
    if (!validasiBatasTanggal(form.querySelector('input[name="deadline"]'), 'Tenggat jobdesk')) {
        return false;
    }
    if (!form.reportValidity()) {
        return false;
    }
    return typeof lockFormSubmit === 'function' ? lockFormSubmit(form, 'Menyimpan...') : true;
}

function bukaModalJobdesk(job) {
    const edit = !!job;
    const jobForm = document.querySelector('#modal-jobdesk form');
    if (typeof unlockFormSubmit === 'function') unlockFormSubmit(jobForm);
    const dlInput = document.getElementById('jobdesk-deadline');
    if (dlInput) {
        dlInput.style.borderColor = '';
        const errEl = dlInput.closest('.form-group')?.querySelector('.err-tanggal-inline');
        if (errEl) { errEl.style.display = 'none'; errEl.textContent = ''; }
    }
    document.getElementById('jobdesk-modal-judul').textContent = edit ? 'Edit Jobdesk' : 'Tambah Jobdesk';
    document.getElementById('jobdesk-aksi').value      = edit ? 'edit_jobdesk' : 'tambah_jobdesk';
    document.getElementById('jobdesk-id').value        = edit ? job.id_jobdesk : '';
    document.getElementById('jobdesk-judul').value     = edit ? job.judul : '';
    document.getElementById('jobdesk-deskripsi').value = edit ? job.deskripsi : '';
    document.getElementById('jobdesk-deadline').value  = edit ? job.deadline : '';
    document.getElementById('jobdesk-bobot').value     = edit ? job.bobot_poin : 10;
    document.getElementById('jobdesk-divisi').value    = edit ? job.id_divisi : '';
    document.querySelectorAll('#modal-jobdesk .cb-penerima').forEach(cb => {
        cb.checked = edit && job.penerima.includes(parseInt(cb.value, 10));
    });
    filterPenerimaJobdesk();
    bukaPopup('modal-jobdesk');
}

// Tampilkan hanya calon penerima dari divisi yang dipilih
function filterPenerimaJobdesk() {
    const sel = document.getElementById('jobdesk-divisi');
    const div = parseInt(sel.value, 10) || 0;
    const kunci = sel.tagName !== 'SELECT'; // Koordinator: divisi terkunci, daftar sudah khusus divisinya
    document.querySelectorAll('#modal-jobdesk .item-penerima').forEach(item => {
        const cocok = kunci || parseInt(item.dataset.divisi, 10) === div;
        item.style.display = cocok ? 'flex' : 'none';
        if (!cocok) item.querySelector('.cb-penerima').checked = false;
    });
}

function konfirmasiHapusJobdesk(id, judul) {
    bukaPopupKonfirmasi({
        judul: 'Hapus Jobdesk?',
        deskripsi: 'Hapus jobdesk "' + judul + '"? Penugasan ke anggota juga ikut terhapus.',
        teksTombol: 'Ya, Hapus Jobdesk',
        berbahaya: true,
        action: '#',
        onConfirm: function() {
            document.getElementById('hapus-jobdesk-id').value = id;
            document.getElementById('form-hapus-jobdesk').submit();
        }
    });
}

function konfirmasiHapusKegiatan(idKegiatan, namaKegiatan) {
    bukaPopupKonfirmasi({
        judul: 'Hapus Kegiatan?',
        deskripsi: 'Apakah kamu yakin ingin menghapus kegiatan "' + namaKegiatan + '"? Presensi terkait kegiatan ini juga akan dihapus.',
        teksTombol: 'Ya, Hapus Kegiatan',
        berbahaya: true,
        action: '#',
        onConfirm: function() {
            document.getElementById('hapus-keg-id').value = idKegiatan;
            document.getElementById('form-hapus-kegiatan').submit();
        }
    });
}

function bukaModalKegiatan(data) {
    const isEdit    = !!data;
    const modalForm = document.querySelector('#modal-tambah-kegiatan form');
    if (typeof unlockFormSubmit === 'function') unlockFormSubmit(modalForm);
    const inTanggal = document.getElementById('keg-tanggal');
    const inMulai   = document.getElementById('keg-jam-mulai');
    const inSelesai = document.getElementById('keg-jam-selesai');
    const divEl     = document.getElementById('keg-divisi');
    const divLabel  = document.getElementById('keg-divisi-label');

    setFieldInlineError(inTanggal, 'err-tanggal-inline', '');
    setFieldInlineError(inMulai, 'err-jam-inline', '');
    setFieldInlineError(inSelesai, 'err-jam-inline', '');

    document.getElementById('keg-modal-judul').textContent = isEdit ? 'Edit & Atur Pelaksanaan Kegiatan' : 'Tambah Kegiatan Proker';
    document.getElementById('keg-btn-submit').textContent  = isEdit ? 'Simpan Perubahan' : 'Simpan Kegiatan';
    document.getElementById('keg-aksi').value              = isEdit ? 'update_jadwal_kegiatan' : 'tambah_kegiatan';
    document.getElementById('keg-id').value                = isEdit ? data.id_kegiatan : '';
    document.getElementById('keg-nama').value              = isEdit ? (data.nama_kegiatan || '') : '';
    document.getElementById('keg-jenis').value             = isEdit ? (data.jenis_kegiatan || 'Rapat') : 'Rapat';
    document.getElementById('keg-bobot').value             = isEdit ? (data.bobot_poin || 20) : 20;

    if (divEl && divEl.tagName === 'SELECT') {
        divEl.value = isEdit ? String(data.id_divisi || 0) : '0';
    } else if (divLabel) {
        divLabel.value = isEdit
            ? (data.nama_divisi || 'Semua Divisi (Umum)')
            : (divLabel.dataset.defaultLabel || 'Divisi Anda');
    }

    const tglVal = isEdit ? (data.tanggal || '') : '';
    let jm = isEdit ? (data.jam_mulai || '') : '';
    let js = isEdit ? (data.jam_selesai || '') : '';
    if (isEdit && tglVal === getTanggalHariIni() && jm && jm < getJamSekarang()) {
        jm = getJamSekarang();
        js = tambahMenit(jm, 90);
    }
    inTanggal.value = tglVal;
    inMulai.value   = jm;
    inSelesai.value = js;
    inSelesai.min   = inMulai.value ? tambahSatuMenit(inMulai.value) : '';
    if (typeof syncMinJamMulai === 'function' && modalForm) {
        syncMinJamMulai(modalForm);
    }

    document.getElementById('keg-pelaksanaan').value = isEdit ? (data.pelaksanaan || data.mode_kegiatan || 'Offline') : 'Offline';
    document.getElementById('keg-tempat').value      = isEdit ? (data.tempat_atau_link || '') : '';

    const helperEl = document.getElementById('keg-helper-info');
    if (helperEl) {
        helperEl.style.display = isEdit ? 'none' : '';
    }

    bukaPopup('modal-tambah-kegiatan');
}

function bukaModalTambahKegiatan() {
    bukaModalKegiatan(null);
}

function bukaModalAturPelaksanaan(data) {
    bukaModalKegiatan(data);
}

function konfirmasiHapusDivisi(idDivisi, namaDivisi) {
    bukaPopupKonfirmasi({
        judul: 'Hapus Divisi?',
        deskripsi: 'Hapus divisi "' + namaDivisi + '"? Panitia pada divisi ini akan dipindahkan ke status tanpa divisi.',
        teksTombol: 'Ya, Hapus Divisi',
        berbahaya: true,
        action: '#',
        onConfirm: function() {
            document.getElementById('hapus-div-id').value = idDivisi;
            document.getElementById('form-hapus-divisi').submit();
        }
    });
}

function konfirmasiKeluarkanPanitia(idPanitia, nama) {
    bukaPopupKonfirmasi({
        judul: 'Keluarkan Panitia?',
        deskripsi: 'Keluarkan "' + nama + '" dari kepanitiaan proker ini?',
        teksTombol: 'Ya, Keluarkan',
        berbahaya: true,
        action: '#',
        onConfirm: function() {
            document.getElementById('keluarkan-pan-id').value = idPanitia;
            document.getElementById('form-keluarkan-panitia').submit();
        }
    });
}

function bukaModalAturJabatan(pan) {
    document.getElementById('atur-id-panitia').value      = pan.id_panitia;
    document.getElementById('atur-nama-panitia').textContent = pan.nama;
    document.getElementById('atur-select-divisi').value   = pan.id_divisi;
    document.getElementById('atur-select-jabatan').value  = pan.jabatan;
    cekInfoAturJabatan();
    bukaPopup('modal-atur-jabatan');
}

function filterPanitiaByDivisi(divId, btnEl) {
    document.querySelectorAll('#panitia-divisi-filter .panitia-div-btn').forEach(btn => {
        btn.classList.remove('btn-dark');
        btn.classList.add('btn-outline');
    });
    if (btnEl) {
        btnEl.classList.remove('btn-outline');
        btnEl.classList.add('btn-dark');
        const filterWrap = document.getElementById('panitia-divisi-filter');
        if (filterWrap && filterWrap.scrollWidth > filterWrap.clientWidth) {
            btnEl.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
        }
    }

    let visibleCount = 0;
    document.querySelectorAll('#tabel-susunan-panitia tbody tr.panitia-row').forEach(row => {
        const match = (divId === 'all' || row.dataset.divisiId === String(divId));
        row.style.display = match ? '' : 'none';
        if (match) visibleCount++;
    });

    const emptyRow = document.getElementById('panitia-filter-empty');
    if (emptyRow) emptyRow.style.display = visibleCount === 0 ? '' : 'none';
}

function gantiModePanitia(mode) {
    const boxAnggota = document.getElementById('box-anggota');
    const boxKoor    = document.getElementById('box-koor');
    setTimeout(cekInfoKoorTambah, 0);

    if (mode === 'Koordinator') {
        boxAnggota.style.display = 'none';
        boxKoor.style.display    = 'block';
    } else {
        boxAnggota.style.display = 'block';
        boxKoor.style.display    = 'none';
        document.querySelectorAll('.rb-calon-koor').forEach(r => { r.checked = false; });
        document.querySelectorAll('.item-calon-koor').forEach(el => el.classList.remove('is-selected'));
        const infoKoor = document.getElementById('info-terpilih-koor');
        if (infoKoor) infoKoor.textContent = 'Belum ada koordinator dipilih';
    }
}

function centangSemuaCalon(status) {
    const items = document.querySelectorAll('.item-calon');
    items.forEach(item => {
        if (item.style.display !== 'none') {
            const cb = item.querySelector('.cb-calon');
            if (cb) cb.checked = status;
        }
    });
    hitungTerpilih();
}

function filterCalon(q) {
    q = q.toLowerCase().trim();
    const items = document.querySelectorAll('.item-calon');
    let shown = 0;
    items.forEach(item => {
        const nama = item.querySelector('.nama-calon')?.textContent.toLowerCase() || '';
        const nim  = item.querySelector('.nim-calon')?.textContent.toLowerCase() || '';
        const match = (q === '' || nama.includes(q) || nim.includes(q));
        item.style.display = match ? 'flex' : 'none';
        if (match) shown++;
    });
    const emptyEl = document.getElementById('empty-calon-anggota');
    if (emptyEl) emptyEl.style.display = (items.length > 0 && shown === 0) ? 'block' : 'none';
}

function filterCalonKoor(q) {
    q = q.toLowerCase().trim();
    const items = document.querySelectorAll('.item-calon-koor');
    let shown = 0;
    items.forEach(item => {
        const nama = item.querySelector('.nama-calon-koor')?.textContent.toLowerCase() || '';
        const nim  = item.querySelector('.nim-calon-koor')?.textContent.toLowerCase() || '';
        const match = (q === '' || nama.includes(q) || nim.includes(q));
        item.style.display = match ? 'flex' : 'none';
        if (match) shown++;
    });
    const emptyEl = document.getElementById('empty-calon-koor');
    if (emptyEl) emptyEl.style.display = (items.length > 0 && shown === 0) ? 'block' : 'none';
}

function updateTerpilihKoor(radio) {
    document.querySelectorAll('.item-calon-koor').forEach(el => el.classList.remove('is-selected'));
    if (radio && radio.checked) {
        radio.closest('.item-calon-koor')?.classList.add('is-selected');
        const infoEl = document.getElementById('info-terpilih-koor');
        if (infoEl) {
            infoEl.innerHTML = 'Koordinator terpilih: <strong>' + escapeHtmlPanitia(radio.dataset.nama || '') + '</strong> (' + escapeHtmlPanitia(radio.dataset.nim || '') + ')';
        }
    }
}

function escapeHtmlPanitia(str) {
    return String(str).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;');
}

function hitungTerpilih() {
    const checked = document.querySelectorAll('.cb-calon:checked').length;
    document.querySelectorAll('.item-calon').forEach(item => {
        const cb = item.querySelector('.cb-calon');
        item.classList.toggle('is-selected', !!(cb && cb.checked));
    });
    const el = document.getElementById('counter-terpilih');
    if (el) el.textContent = checked + ' anggota dipilih';
}

function cekSubmitPanitia(form) {
    const radio = form.querySelector('input[name="jabatan"]:checked');
    const jabatan = radio ? radio.value : 'Anggota';
    if (jabatan === 'Anggota') {
        const count = form.querySelectorAll('.cb-calon:checked').length;
        if (count === 0) {
            bukaPopupKonfirmasi({
                judul: 'Pilih Calon Anggota',
                deskripsi: 'Silakan pilih minimal 1 orang calon anggota untuk ditambahkan ke kepanitiaan.',
                teksTombol: 'Mengerti',
                berbahaya: false,
                action: '#',
                onConfirm: function() {}
            });
            return false;
        }
    } else {
        if (!cekInfoKoorTambah()) {
            return false;
        }
        const koorChecked = form.querySelector('input[name="id_user_koor"]:checked');
        if (!koorChecked || !koorChecked.value) {
            bukaPopupKonfirmasi({
                judul: 'Pilih Calon Koordinator',
                deskripsi: 'Silakan pilih 1 orang calon Koordinator untuk divisi yang dipilih.',
                teksTombol: 'Mengerti',
                berbahaya: false,
                action: '#',
                onConfirm: function() {}
            });
            return false;
        }
    }
    return true;
}

(function initHorizontalPillWheelScroll() {
    document.querySelectorAll('.jd-pills, .panitia-divisi-filter').forEach(function (pills) {
        pills.addEventListener('wheel', function (e) {
            if (pills.scrollWidth <= pills.clientWidth) return;
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                e.preventDefault();
                pills.scrollLeft += e.deltaY;
            }
        }, { passive: false });
    });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>