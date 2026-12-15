<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/JobdeskModel.php';

requireLogin();

$pageTitle     = 'Kanban Jobdesk Saya';
$activeMenu    = 'kanban_jobdesk';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);
$sessionRole   = $_SESSION['role'] ?? 'anggota';
$isAdmin       = isAdminRole($sessionRole);

if ($isAdmin) {
    setFlash('error', 'Halaman Kanban Jobdesk adalah tampilan personal. Admin menggunakan halaman Validasi Jobdesk.');
    header('Location: validasi.php');
    exit;
}

$prokerModel  = new ProkerModel($pdo);
$jobdeskModel = new JobdeskModel($pdo);

$daftarProkerUser   = $prokerModel->getProkerByUser($currentUserId);
$daftarProkerTopbar = $daftarProkerUser;

$selectedProkerId = 0;
if (isset($_GET['proker_id'])) {
    $selectedProkerId = (int) $_GET['proker_id'];
} elseif (isset($_SESSION['active_proker_id'])) {
    $selectedProkerId = (int) $_SESSION['active_proker_id'];
} elseif (!empty($daftarProkerUser)) {
    $selectedProkerId = (int) $daftarProkerUser[0]['id_proker'];
}
$_SESSION['active_proker_id'] = $selectedProkerId;

$jabatanDiProker = 'Anggota';
$idDivisiKoor    = 0;
$namaDivisiKoor  = '';
foreach ($daftarProkerUser as $pk) {
    if ((int) $pk['id_proker'] === $selectedProkerId) {
        $jabatanDiProker = $pk['jabatan'] ?? 'Anggota';
        $idDivisiKoor    = (int) ($pk['id_divisi'] ?? 0);
        $namaDivisiKoor  = $pk['nama_divisi'] ?? '';
        break;
    }
}

$isKoor       = ($jabatanDiProker === 'Koordinator');
$activeProker = $selectedProkerId > 0 ? $prokerModel->getById($selectedProkerId) : null;

$semuaJobdesk = $jobdeskModel->getKanbanByUser(
    $currentUserId,
    $selectedProkerId,
    $isKoor ? $idDivisiKoor : 0
);

$progressMap = $jobdeskModel->getProgressMap(array_column($semuaJobdesk, 'id_jobdesk'));

$formError = $_SESSION['kanban_form_error'] ?? null;
unset($_SESSION['kanban_form_error']);

$labelPeran = $isKoor
    ? 'Koordinator ' . ($namaDivisiKoor ?: 'Divisi Anda')
    : 'Anggota';

$kolom = [
    'To Do'       => [],
    'In Progress' => [],
    'Review'      => [],
    'Done'        => [],
    'Closed'      => [],
];
foreach ($semuaJobdesk as $jd) {
    $st = $jd['status_kanban'] ?? 'To Do';
    if (!isset($kolom[$st])) $kolom[$st] = [];
    $kolom[$st][] = $jd;
}

$kolomTampil = ['To Do', 'In Progress', 'Review', 'Done'];
if (!empty($kolom['Closed'])) {
    $kolomTampil[] = 'Closed';
}

$kolomWarna = [
    'To Do'       => '#475569', // Neutral 700
    'In Progress' => '#2D5477', // Primary 700 (Big Stone)
    'Review'      => '#4983AE', // Primary 500 (Big Stone)
    'Done'        => '#15803D', // Semantic Success
    'Closed'      => '#1C2C3D', // Primary 950 (Big Stone)
];
$kolomSubjudul = [
    'To Do'       => 'Belum dimulai — klik Mulai',
    'In Progress' => 'Sedang dikerjakan',
    'Review'      => 'Menunggu validasi',
    'Done'        => 'Selesai & disetujui',
    'Closed'      => 'Ditutup',
];

include __DIR__ . '/../../includes/header.php';
?>

<div class="oes-page-head">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Kanban Jobdesk Saya</h1>
        <p class="text-sm text-oes-neutral-500">
            <?php if ($activeProker): ?>
                Pantau dan laporkan progress tugasmu di <strong><?php echo e($activeProker['nama_proker']); ?></strong>
                sebagai <strong><?php echo e($labelPeran); ?></strong>.
            <?php else: ?>
                Pilih program kerja untuk melihat tugasmu.
            <?php endif; ?>
        </p>
    </div>

    <?php if (!empty($daftarProkerUser)): ?>
    <form method="get" action="" class="kanban-filter-form">
        <select name="proker_id" class="form-select" onchange="this.form.submit()">
            <?php foreach ($daftarProkerUser as $pk): ?>
                <option value="<?php echo (int) $pk['id_proker']; ?>"
                    <?php echo ((int) $pk['id_proker'] === $selectedProkerId) ? 'selected' : ''; ?>>
                    <?php echo e($pk['nama_proker']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
    <?php endif; ?>
</div>

<?php if ($activeProker && isProkerTerkunci($activeProker)): ?>
    <div class="alert-box-neutral mb-5" style="font-size: 12px; background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border: 1px solid var(--oes-warning-border);">
        <?php echo e(alasanProkerTerkunci($activeProker)); ?>
    </div>
<?php endif; ?>

<?php if (empty($semuaJobdesk)): ?>
    <div class="bg-white border border-oes-neutral-200 rounded-2xl shadow-xs px-5 py-16 text-center kanban-empty-box">
        <div style="font-size: 36px; margin-bottom: 10px;">📋</div>
        <div class="font-semibold text-oes-neutral-800 mb-1">Belum Ada Tugas Untukmu</div>
        <div class="text-sm text-oes-neutral-500">Belum ada jobdesk yang ditugaskan kepadamu pada program kerja ini.</div>
    </div>
<?php else: ?>

<div class="kanban-col-tabs" id="kanban-col-tabs" role="tablist" aria-label="Navigasi Kolom Kanban">
    <?php foreach ($kolomTampil as $idx => $namaKolom): ?>
        <?php $cards = $kolom[$namaKolom]; $warna = $kolomWarna[$namaKolom]; ?>
        <button type="button"
                class="kanban-col-tab <?php echo $idx === 0 ? 'active' : ''; ?>"
                role="tab"
                aria-selected="<?php echo $idx === 0 ? 'true' : 'false'; ?>"
                data-col-index="<?php echo $idx; ?>">
            <span><?php echo e($namaKolom); ?></span>
            <span class="kanban-col-tab-count" style="--tab-count-bg: <?php echo $warna; ?>;"><?php echo count($cards); ?></span>
        </button>
    <?php endforeach; ?>
</div>

<div class="kanban-board <?php echo count($kolomTampil) === 5 ? 'kanban-cols-5' : ''; ?>" id="kanban-board">
    <?php foreach ($kolomTampil as $idx => $namaKolom): ?>
        <?php $cards = $kolom[$namaKolom]; $warna = $kolomWarna[$namaKolom]; ?>
        <div class="kanban-col<?php echo count($cards) > 1 ? ' kanban-col-scrollable' : ''; ?>" data-col-index="<?php echo $idx; ?>">
            <div class="kanban-col-header">
                <span class="kanban-col-title" style="color: <?php echo $warna; ?>;"><?php echo e($namaKolom); ?></span>
                <span class="kanban-count" style="background: <?php echo $warna; ?>;"><?php echo count($cards); ?></span>
            </div>
            <div class="kanban-col-subtitle"><?php echo e($kolomSubjudul[$namaKolom] ?? ''); ?></div>

            <div class="kanban-cards">
                <?php if (empty($cards)): ?>
                    <div style="text-align: center; padding: 24px 12px; color: var(--oes-neutral-400); font-size: 12px; border: 2px dashed var(--oes-neutral-200); border-radius: 10px;">
                        Kosong
                    </div>
                <?php else: ?>
                    <?php foreach ($cards as $jd):
                        $jid         = (int) $jd['id_jobdesk'];
                        $logs        = $progressMap[$jid] ?? [];
                        $terlambat      = !empty($jd['deadline']) && $jd['deadline'] < date('Y-m-d') && !in_array($jd['status_kanban'], ['Done', 'Closed'], true);
                        $isLocked       = isJobdeskTerkunci($jd, $activeProker);
                        $lockReason     = alasanJobdeskTerkunci($jd, $activeProker);
                        $ditolak        = ($jd['status_validasi'] ?? '') === 'Ditolak';
                        $labelValidasi  = $ditolak ? 'Revisi' : ($jd['status_validasi'] ?? '');
                        $cardClass      = $terlambat ? 'task-overdue' : '';
                        $cardStyle      = $ditolak ? 'background-color: var(--oes-warning-bg); border-color: var(--oes-warning-border);' : '';
                        $penerima    = !empty($jd['penerima']) ? implode(', ', array_column($jd['penerima'], 'nama')) : '—';
                        $persen      = isset($jd['persentase']) && $jd['persentase'] !== null ? (int) $jd['persentase'] : null;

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
                    ?>
                    <?php
                    $cardPayload = [
                        'id_jobdesk'       => $jid,
                        'judul'            => $jd['judul'],
                        'deskripsi'        => $jd['deskripsi'] ?? '',
                        'deadline'         => formatTanggal($jd['deadline']),
                        'poin'             => (int) $jd['bobot_poin'],
                        'persentase'       => $persen,
                        'status_kanban'         => $jd['status_kanban'],
                        'status_validasi'       => $jd['status_validasi'] ?? '',
                        'status_validasi_label' => $labelValidasi,
                        'catatan_validasi'      => $jd['catatan_validasi'] ?? '',
                        'penerima'         => $penerima,
                        'nama_proker'      => $jd['nama_proker'] ?? '',
                        'nama_divisi'      => $jd['nama_divisi'] ?? '',
                        'is_locked'        => $isLocked,
                        'lock_reason'      => $lockReason,
                        'riwayat_progress' => $logsJson,
                    ];
                    $kanbanMap[$jid] = $cardPayload;
                    ?>
                    <div class="task-card <?php echo $cardClass; ?>" style="<?php echo $cardStyle; ?>"
                         onclick='bukaDetailJobdesk(<?php echo json_encode($cardPayload, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>

                        <div class="task-card-title"><?php echo e($jd['judul']); ?></div>

                        <?php if (!empty($jd['deskripsi'])): ?>
                            <div class="task-card-meta"><?php echo e(mb_strimwidth($jd['deskripsi'], 0, 72, '…')); ?></div>
                        <?php endif; ?>

                        <?php if (!empty($jd['nama_divisi'])): ?>
                            <div class="task-card-meta" style="color: var(--oes-primary-700); font-weight: 500;">
                                <?php echo e($jd['nama_divisi']); ?>
                            </div>
                        <?php endif; ?>

                        <div class="task-card-deadline <?php echo $terlambat ? 'text-danger' : ''; ?>">
                            📅 <?php echo formatTanggal($jd['deadline']); ?>
                            <?php if ($terlambat): ?><span style="margin-left:4px;">⚠ Terlambat</span><?php endif; ?>
                        </div>

                        <?php if ($jd['status_kanban'] !== 'To Do' && ($persen !== null || !empty($logs))): ?>
                            <div style="margin-bottom: 14px;">
                                <div class="flex items-center justify-between text-[11px] text-oes-neutral-600" style="margin-bottom: 6px;">
                                    <span><?php echo count($logs); ?> laporan progress</span>
                                    <?php if ($persen !== null): ?>
                                        <span class="font-semibold text-oes-primary-800"><?php echo $persen; ?>%</span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($persen !== null): ?>
                                    <div style="width:100%; height:6px; background:var(--oes-neutral-200); border-radius:9999px; overflow:hidden;">
                                        <div style="width:<?php echo $persen; ?>%; height:100%; background:<?php echo $persen >= 100 ? 'var(--oes-success-text)' : 'var(--oes-primary-700)'; ?>;"></div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($ditolak && !empty($jd['catatan_validasi'])): ?>
                            <div class="task-card-note" style="color: var(--oes-warning-text); border: 1px solid var(--oes-warning-border);">
                                ↺ Revisi: <?php echo e(mb_strimwidth($jd['catatan_validasi'], 0, 80, '…')); ?>
                            </div>
                        <?php endif; ?>

                        <div class="task-card-footer">
                            <span class="task-poin">+<?php echo (int) $jd['bobot_poin']; ?> poin</span>
                            <?php if ($jd['status_kanban'] === 'To Do' && !$isLocked): ?>
                                <form method="post" action="proses_kanban.php" onclick="event.stopPropagation();">
                                    <?php echo csrfField(); ?>
                                    <input type="hidden" name="action" value="mulai_kerjakan">
                                    <input type="hidden" name="id_jobdesk" value="<?php echo $jid; ?>">
                                    <input type="hidden" name="proker_id" value="<?php echo $selectedProkerId; ?>">
                                    <button type="submit" class="btn btn-primary btn-sm kanban-btn-mulai">
                                        ▶ Mulai
                                    </button>
                                </form>
                            <?php elseif ($isLocked && !in_array($jd['status_kanban'], ['Done', 'Closed'], true)): ?>
                                <span class="oes-badge badge-neutral">Terkunci</span>
                            <?php elseif (!empty($labelValidasi)): ?>
                                <?php echo renderBadge($labelValidasi); ?>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<!-- Modal Detail, Progress & Ajukan Review -->
<div class="popup-backdrop modal-backdrop" id="modal-detail-jobdesk">
    <div class="popup-dialog modal-dialog" style="max-width: 600px; max-height: 90vh; overflow-y: auto;">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title" id="kd-judul">Detail Jobdesk</h3>
                <p class="popup-subtitle modal-subtitle" id="kd-proker-divisi"></p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-detail-jobdesk')">&times;</button>
        </div>

        <div class="mb-4 space-y-2">
            <p class="text-sm text-oes-neutral-700 leading-relaxed bg-oes-canvas-50 rounded-xl px-4 py-3 kanban-text-wrap" id="kd-deskripsi" style="display:none; white-space: pre-wrap;"></p>
            <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs text-oes-neutral-500">
                <span>📅 Tenggat: <strong id="kd-deadline"></strong></span>
                <span>⭐ Poin: <strong id="kd-poin"></strong></span>
                <span>👤 Penerima: <span id="kd-penerima"></span></span>
            </div>
            <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 12px 20px; margin-top: 8px; padding-top: 4px;">
                <div style="display: inline-flex; align-items: center; gap: 8px;">
                    <span class="text-xs text-oes-neutral-500">Status Kanban:</span>
                    <span id="kd-badge-kanban" class="oes-badge"></span>
                </div>
                <div style="display: inline-flex; align-items: center; gap: 8px;">
                    <span class="text-xs text-oes-neutral-500">Validasi:</span>
                    <span id="kd-badge-validasi" class="oes-badge" style="display:none;"></span>
                    <span id="kd-no-validasi" class="text-xs text-oes-neutral-400">—</span>
                </div>
            </div>
            <div id="kd-catatan-wrap" style="display:none;" class="text-xs text-oes-warning-text bg-oes-warning-bg rounded-lg px-3 py-2 leading-relaxed">
                <strong>Catatan revisi:</strong> <span id="kd-catatan"></span>
            </div>
            <div id="kd-locked-wrap" style="display:none; background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border: 1px solid var(--oes-warning-border);" class="text-xs rounded-lg px-3 py-2.5 leading-relaxed">
                <strong>Terkunci:</strong> <span id="kd-locked-reason"></span>
            </div>
        </div>

        <!-- Aksi To Do: Mulai Kerjakan -->
        <div id="kd-todo-wrap" style="display:none;" class="mb-4">
            <form method="post" action="proses_kanban.php">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="mulai_kerjakan">
                <input type="hidden" name="id_jobdesk" id="kd-todo-id">
                <input type="hidden" name="proker_id" value="<?php echo $selectedProkerId; ?>">
                <button type="submit" class="btn btn-primary btn-block">▶ Mulai Kerjakan Tugas Ini</button>
            </form>
        </div>

        <!-- Aksi In Progress: Form Update Progress & Ajukan Review -->
        <div id="kd-progress-wrap" style="display:none;" class="mb-5 border border-oes-neutral-200 rounded-xl p-4 bg-oes-canvas-50">
            <div class="text-sm font-semibold text-oes-neutral-900 mb-3">Laporkan Progress / Ajukan Review</div>
            <form method="post" action="proses_kanban.php" enctype="multipart/form-data" id="kd-progress-form" novalidate onsubmit="return validasiFormProgress(event)">
                <?php echo csrfField(); ?>
                <input type="hidden" name="id_jobdesk" id="kd-prog-id">
                <input type="hidden" name="proker_id" value="<?php echo $selectedProkerId; ?>">

                <div class="form-group">
                    <label class="form-label">Catatan Progress <span class="text-xs font-normal text-oes-neutral-500">(Wajib saat Simpan Progress)</span></label>
                    <textarea name="catatan" id="kd-prog-catatan" class="form-control w-full" rows="2"
                              placeholder="Jelaskan apa yang sudah dikerjakan..."></textarea>
                    <p class="text-xs text-oes-danger-text mt-1" id="err-kd-catatan" style="display:none;"></p>
                </div>

                <div class="form-group">
                    <label class="form-label">Persentase Pengerjaan <span class="text-xs font-normal text-oes-neutral-500">(Opsional, otomatis 100% saat Ajukan Review)</span></label>
                    <input type="number" name="persentase" id="kd-prog-persen" class="form-control w-full" min="0" max="100"
                           placeholder="Boleh dikosongkan (misal: 50)">
                    <p class="text-xs text-oes-danger-text mt-1" id="err-kd-persentase" style="display:none;"></p>
                </div>

                <div class="form-group">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
                        <label class="form-label" style="margin-bottom:0;">Link Hasil / Referensi <span class="text-xs font-normal text-oes-neutral-500">(Opsional, bisa lebih dari 1)</span></label>
                        <button type="button" class="btn btn-outline btn-sm" style="padding: 4px 10px; font-size: 11px;" onclick="tambahBarisLink()">+ Tambah Link</button>
                    </div>
                    <div id="kd-links-container" class="space-y-2">
                        <input type="url" name="links[]" class="form-control w-full" placeholder="https://drive.google.com/... atau link Canva/Figma">
                    </div>
                    <p class="text-xs text-oes-danger-text mt-1" id="err-kd-links" style="display:none;"></p>
                </div>

                <div class="form-group">
                    <label class="form-label">Lampiran Foto / File <span class="text-xs font-normal text-oes-neutral-500">(Bisa pilih lebih dari 1 file, maks 10 MB/file)</span></label>
                    <input type="file" name="files[]" id="kd-prog-files" class="form-control w-full kanban-file-input" multiple
                           accept="image/*,.pdf,.doc,.docx,.xls,.xlsx,.ppt,.pptx,.csv,.zip,.rar,.txt">
                    <p class="text-xs text-oes-neutral-500 mt-1" id="kd-files-saved-hint" style="display:none;"></p>
                    <p class="text-xs text-oes-danger-text mt-1" id="err-kd-files" style="display:none;"></p>
                </div>

                <p class="text-xs text-oes-danger-text mb-2" id="err-kd-bukti" style="display:none;"></p>

                <div class="kanban-progress-actions pt-2">
                    <button type="submit" name="action" value="update_progress" class="btn btn-outline">
                        Simpan Progress
                    </button>
                    <button type="submit" name="action" value="ajukan_review" class="btn btn-dark">
                        Ajukan Review (100%)
                    </button>
                </div>
            </form>
        </div>

        <!-- Aksi Review: Tarik kembali untuk revisi -->
        <div id="kd-review-wrap" style="display:none;" class="mb-4 kanban-review-banner bg-oes-warning-bg rounded-xl px-4 py-3 text-xs text-oes-warning-text">
            <span>Menunggu validasi Koordinator/Admin.</span>
            <form method="post" action="proses_kanban.php" class="kanban-review-form">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="pindah_kolom">
                <input type="hidden" name="status_baru" value="In Progress">
                <input type="hidden" name="id_jobdesk" id="kd-rev-id">
                <input type="hidden" name="proker_id" value="<?php echo $selectedProkerId; ?>">
                <button type="submit" class="btn btn-outline btn-sm">Tarik ke In Progress</button>
            </form>
        </div>

        <!-- Riwayat Progress -->
        <div class="border-t border-oes-neutral-200 pt-4">
            <div class="text-sm font-semibold text-oes-neutral-900 mb-3">Riwayat Progress</div>
            <div id="kd-riwayat-list" class="space-y-3"></div>
        </div>
    </div>
</div>

<script>
const BADGE_MAP = {
    'To Do':            'oes-badge badge-neutral',
    'In Progress':      'oes-badge badge-primary',
    'Review':           'oes-badge badge-warning',
    'Done':             'oes-badge badge-success',
    'Closed':           'oes-badge badge-dark',
    'Menunggu':         'oes-badge badge-warning',
    'Disetujui':        'oes-badge badge-success',
    'Ditolak':          'oes-badge badge-warning',
    'Revisi':           'oes-badge badge-warning',
    'Belum Divalidasi': 'oes-badge badge-neutral',
};

function escapeHtml(str) {
    return String(str ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function tambahBarisLink(val = '') {
    const container = document.getElementById('kd-links-container');
    const row = document.createElement('div');
    row.className = 'flex gap-2 items-center';
    row.innerHTML = '<input type="url" name="links[]" class="form-control w-full min-w-0 flex-1" placeholder="https://...">' +
        '<button type="button" class="btn btn-outline btn-sm" style="flex-shrink:0;" onclick="this.parentElement.remove()" title="Hapus">&times;</button>';
    if (val) row.querySelector('input').value = val;
    container.appendChild(row);
}

let currentJobdeskData = null;

function resetErrorFormProgress() {
    ['catatan', 'persentase', 'links', 'files', 'bukti'].forEach(function (k) {
        const el = document.getElementById('err-kd-' + k);
        if (el) { el.style.display = 'none'; el.textContent = ''; }
    });
    ['kd-prog-catatan', 'kd-prog-persen', 'kd-prog-files'].forEach(function (id) {
        const inp = document.getElementById(id);
        if (inp) inp.style.borderColor = '';
    });
    document.querySelectorAll('#kd-links-container input').forEach(function (inp) {
        inp.style.borderColor = '';
    });
}

function tampilErrorField(field, pesan) {
    const errEl = document.getElementById('err-kd-' + field);
    if (errEl) {
        errEl.textContent = pesan;
        errEl.style.display = 'block';
    }
    const mapInput = {
        catatan: 'kd-prog-catatan',
        persentase: 'kd-prog-persen',
        files: 'kd-prog-files',
    };
    if (mapInput[field]) {
        const inp = document.getElementById(mapInput[field]);
        if (inp) {
            inp.style.borderColor = 'var(--oes-danger-text)';
            inp.focus();
        }
    } else if (field === 'links') {
        const firstLink = document.querySelector('#kd-links-container input');
        if (firstLink) {
            firstLink.style.borderColor = 'var(--oes-danger-text)';
            firstLink.focus();
        }
    }
}

let isBufferingFiles = false;
let isSwappingBufferedFiles = false;

function kompresFotoKeWebp(file, maxDim, quality) {
    return new Promise(function (resolve) {
        const mime = (file.type || '').toLowerCase();
        const ext  = file.name.includes('.') ? file.name.split('.').pop().toLowerCase() : '';
        const isConvertible =
            ['image/jpeg', 'image/jpg', 'image/png', 'image/webp'].includes(mime) ||
            ['jpg', 'jpeg', 'jfif', 'png', 'webp'].includes(ext);

        if (!isConvertible || typeof HTMLCanvasElement === 'undefined') {
            resolve(null);
            return;
        }

        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = function () {
            try {
                let w = img.naturalWidth || img.width;
                let h = img.naturalHeight || img.height;
                if (!w || !h) {
                    URL.revokeObjectURL(url);
                    resolve(null);
                    return;
                }
                if (w > maxDim || h > maxDim) {
                    const ratio = Math.min(maxDim / w, maxDim / h);
                    w = Math.max(1, Math.round(w * ratio));
                    h = Math.max(1, Math.round(h * ratio));
                }
                const canvas = document.createElement('canvas');
                canvas.width  = w;
                canvas.height = h;
                const ctx = canvas.getContext('2d');
                ctx.drawImage(img, 0, 0, w, h);
                canvas.toBlob(function (blob) {
                    URL.revokeObjectURL(url);
                    if (!blob || blob.type !== 'image/webp') {
                        resolve(null);
                        return;
                    }
                    const baseName = file.name.replace(/\.[^.]+$/, '') || 'lampiran';
                    resolve(new File([blob], baseName + '.webp', {
                        type: 'image/webp',
                        lastModified: Date.now()
                    }));
                }, 'image/webp', quality);
            } catch (e) {
                URL.revokeObjectURL(url);
                resolve(null);
            }
        };
        img.onerror = function () {
            URL.revokeObjectURL(url);
            resolve(null);
        };
        img.src = url;
    });
}

(function initKanbanFileBuffering() {
    const filesEl = document.getElementById('kd-prog-files');
    if (!filesEl || typeof DataTransfer === 'undefined') return;

    filesEl.addEventListener('change', async function () {
        if (isSwappingBufferedFiles) return;
        const rawList = filesEl.files ? Array.from(filesEl.files) : [];
        if (rawList.length === 0) return;

        const errFilesEl = document.getElementById('err-kd-files');
        if (errFilesEl) {
            errFilesEl.style.display = 'none';
            errFilesEl.textContent = '';
        }
        filesEl.style.borderColor = '';

        isBufferingFiles = true;
        const submitBtns = document.querySelectorAll('#kd-progress-form button[type="submit"]');
        submitBtns.forEach(function (btn) { btn.disabled = true; });

        try {
            const dt = new DataTransfer();
            for (const f of rawList) {
                if (f.size > 10 * 1024 * 1024) {
                    dt.items.add(f);
                    continue;
                }
                // Salin ke RAM terlebih dahulu agar aman dari ERR_UPLOAD_FILE_CHANGED di Android
                const buf = await f.arrayBuffer();
                const inMemFile = new File([buf], f.name, {
                    type: f.type || 'application/octet-stream',
                    lastModified: Date.now()
                });
                // Jika foto statis, konversi ke WebP ringan sebelum upload
                const webpFile = await kompresFotoKeWebp(inMemFile, 1600, 0.82);
                dt.items.add(webpFile || inMemFile);
            }
            isSwappingBufferedFiles = true;
            filesEl.files = dt.files;
            isSwappingBufferedFiles = false;
        } catch (err) {
            isSwappingBufferedFiles = false;
            filesEl.value = '';
            tampilErrorField(
                'files',
                'File tidak dapat dibaca langsung dari WhatsApp/Google Drive. Simpan atau unduh file ke penyimpanan lokal HP terlebih dahulu lalu pilih ulang.'
            );
        } finally {
            isBufferingFiles = false;
            submitBtns.forEach(function (btn) { btn.disabled = false; });
        }
    });
})();

function validasiFormProgress(e) {
    if (isBufferingFiles) {
        e.preventDefault();
        tampilErrorField('files', 'Sedang menyiapkan file lampiran, mohon tunggu sebentar lalu klik kirim kembali.');
        return false;
    }

    resetErrorFormProgress();
    const action = (e.submitter && e.submitter.value) ? e.submitter.value : 'update_progress';

    const catatanEl = document.getElementById('kd-prog-catatan');
    const persenEl  = document.getElementById('kd-prog-persen');
    const filesEl   = document.getElementById('kd-prog-files');
    const linkEls   = Array.from(document.querySelectorAll('#kd-links-container input'));

    let adaError = false;

    if (action === 'update_progress' && catatanEl.value.trim() === '') {
        tampilErrorField('catatan', 'Catatan progress wajib diisi agar Koordinator/Admin tahu apa yang sudah dikerjakan.');
        adaError = true;
    }

    const rawPersen = persenEl.value.trim();
    if (rawPersen !== '') {
        const num = Number(rawPersen);
        if (!Number.isInteger(num) || num < 0 || num > 100) {
            tampilErrorField('persentase', 'Persentase harus berupa angka bulat antara 0 sampai 100.');
            adaError = true;
        }
    }

    let adaLinkValid = false;
    for (const inp of linkEls) {
        const v = inp.value.trim();
        if (v === '') continue;
        if (!/^https?:\/\/.+/i.test(v)) {
            inp.style.borderColor = 'var(--oes-danger-text)';
            tampilErrorField('links', 'Format link tidak valid (harus diawali http:// atau https://).');
            adaError = true;
            break;
        }
        adaLinkValid = true;
    }

    const allowedExt   = ['jpg', 'jpeg', 'jfif', 'png', 'webp', 'gif', 'heic', 'heif', 'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'zip', 'rar', 'txt'];
    const blockedExt   = ['php', 'phtml', 'phar', 'exe', 'bat', 'cmd', 'sh', 'js', 'mjs', 'html', 'htm', 'svg'];
    const allowedMimes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'text/plain', 'text/csv', 'application/csv',
        'application/zip', 'application/x-zip-compressed',
        'application/x-rar-compressed', 'application/vnd.rar',
        'application/octet-stream'
    ];
    const selectedFiles = filesEl.files ? Array.from(filesEl.files) : [];
    for (const f of selectedFiles) {
        const hasDot = f.name.includes('.');
        const ext    = hasDot ? f.name.split('.').pop().toLowerCase() : '';
        const mime   = (f.type || '').toLowerCase();
        const isAllowedImageMime = mime.startsWith('image/') && mime !== 'image/svg+xml';
        const isAllowedMime      = isAllowedImageMime || allowedMimes.includes(mime) || mime === '';
        const isBlocked          = ext !== '' && blockedExt.includes(ext);
        const isValid            = !isBlocked && (allowedExt.includes(ext) || ((!hasDot || ext.length > 5) && isAllowedMime) || isAllowedImageMime || allowedMimes.includes(mime));

        if (!isValid) {
            tampilErrorField('files', 'Format file "' + f.name + '" tidak didukung. Gunakan gambar, PDF, Office, ZIP/RAR, CSV, atau TXT.');
            adaError = true;
            break;
        }
        if (f.size > 10 * 1024 * 1024) {
            tampilErrorField('files', 'Ukuran file "' + f.name + '" melebihi 10 MB.');
            adaError = true;
            break;
        }
    }

    if (action === 'ajukan_review' && !adaError) {
        const adaFileBaru = selectedFiles.length > 0;
        const logs = (currentJobdeskData && currentJobdeskData.riwayat_progress) ? currentJobdeskData.riwayat_progress : [];
        const adaBuktiLama = logs.some(function (l) {
            return (l.links && l.links.length > 0) || (l.files && l.files.length > 0);
        });
        if (!adaLinkValid && !adaFileBaru && !adaBuktiLama) {
            tampilErrorField('bukti', 'Lampirkan minimal 1 file/foto atau link hasil kerja sebelum mengajukan Review.');
            adaError = true;
        }
    }

    if (adaError) {
        e.preventDefault();
        return false;
    }
    return true;
}

function renderRiwayatHtml(logs) {
    if (!logs || logs.length === 0) {
        return '<div class="text-xs text-oes-neutral-400 py-2">Belum ada laporan progress yang dikirim.</div>';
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
                return '<a href="' + escapeHtml(u) + '" target="_blank" rel="noopener noreferrer" class="text-xs text-oes-primary-700 underline break-all">🔗 ' + escapeHtml(u) + '</a>';
            }).join(' ') + '</div>';
        }

        let filesHtml = '';
        if (l.files && l.files.length > 0) {
            filesHtml = '<div class="mt-2 flex flex-wrap gap-2">' + l.files.map(function (f) {
                if (f.is_image) {
                    return '<a href="' + escapeHtml(f.url) + '" target="_blank" class="block border border-oes-neutral-200 rounded-lg overflow-hidden" title="' + escapeHtml(f.nama_asli) + '">' +
                        '<img src="' + escapeHtml(f.url) + '" alt="' + escapeHtml(f.nama_asli) + '" loading="lazy" decoding="async" style="width:72px;height:56px;object-fit:cover;display:block;">' +
                        '</a>';
                }
                return '<a href="' + escapeHtml(f.url) + '" target="_blank" class="btn btn-outline btn-sm max-w-full truncate" style="font-size:11px;padding:4px 8px;">📎 ' + escapeHtml(f.nama_asli) + '</a>';
            }).join('') + '</div>';
        }

        const badgesRow = (persenBadge || reviewBadge)
            ? '<div class="flex flex-wrap items-center gap-1.5 mt-1.5">' + persenBadge + reviewBadge + '</div>'
            : '';

        return '<div class="border border-oes-neutral-200 rounded-xl p-3 bg-white">' +
            '<div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">' +
                '<div class="text-xs font-semibold text-oes-neutral-800">' + escapeHtml(l.nama_user) + '</div>' +
                '<span class="text-[11px] text-oes-neutral-400 whitespace-nowrap">' + escapeHtml(l.waktu) + '</span>' +
            '</div>' +
            badgesRow +
            '<div class="text-xs text-oes-neutral-700 leading-relaxed kanban-text-wrap mt-2" style="white-space:pre-wrap;">' + escapeHtml(l.catatan) + '</div>' +
            linksHtml + filesHtml +
        '</div>';
    }).join('');
}

function bukaDetailJobdesk(data, formError = null) {
    currentJobdeskData = data;
    resetErrorFormProgress();

    document.getElementById('kd-todo-id').value = data.id_jobdesk;
    document.getElementById('kd-prog-id').value = data.id_jobdesk;
    document.getElementById('kd-rev-id').value  = data.id_jobdesk;
    document.getElementById('kd-judul').textContent    = data.judul;
    document.getElementById('kd-deadline').textContent = data.deadline || 'Belum diatur';
    document.getElementById('kd-poin').textContent     = '+' + data.poin + ' poin';
    document.getElementById('kd-penerima').textContent = data.penerima || '—';

    document.getElementById('kd-proker-divisi').textContent =
        [data.nama_proker, data.nama_divisi].filter(Boolean).join(' · ');

    const deskEl = document.getElementById('kd-deskripsi');
    if (data.deskripsi) {
        deskEl.textContent = data.deskripsi;
        deskEl.style.display = '';
    } else {
        deskEl.style.display = 'none';
    }

    const badgeKanban = document.getElementById('kd-badge-kanban');
    badgeKanban.className   = BADGE_MAP[data.status_kanban] || 'oes-badge badge-neutral';
    badgeKanban.textContent = data.status_kanban;

    const badgeVal = document.getElementById('kd-badge-validasi');
    const noVal    = document.getElementById('kd-no-validasi');
    const labelVal = data.status_validasi_label || (data.status_validasi === 'Ditolak' ? 'Revisi' : data.status_validasi);
    if (labelVal) {
        badgeVal.className     = BADGE_MAP[labelVal] || 'oes-badge badge-neutral';
        badgeVal.textContent   = labelVal;
        badgeVal.style.display = '';
        noVal.style.display    = 'none';
    } else {
        badgeVal.style.display = 'none';
        noVal.style.display    = '';
    }

    const catatanWrap = document.getElementById('kd-catatan-wrap');
    if (data.catatan_validasi && data.status_validasi === 'Ditolak') {
        document.getElementById('kd-catatan').textContent = data.catatan_validasi;
        catatanWrap.style.display = '';
    } else {
        catatanWrap.style.display = 'none';
    }

    function isiDaftarLinkProgress(listLinks) {
        const c = document.getElementById('kd-links-container');
        c.innerHTML = '<input type="url" name="links[]" class="form-control w-full" placeholder="https://drive.google.com/... atau link Canva/Figma">';
        const validLinks = (listLinks || []).map(function (v) { return String(v || '').trim(); }).filter(function (v) { return v !== ''; });
        if (validLinks.length > 0) {
            c.querySelector('input').value = validLinks[0];
            for (let i = 1; i < validLinks.length; i++) {
                tambahBarisLink(validLinks[i]);
            }
        }
    }

    document.getElementById('kd-prog-catatan').value = '';
    document.getElementById('kd-prog-persen').value  = '';
    document.getElementById('kd-prog-files').value   = '';
    isiDaftarLinkProgress([]);

    const logsArr = Array.isArray(data.riwayat_progress) ? data.riwayat_progress : [];
    const savedFilesCount = logsArr.reduce(function (acc, item) {
        return acc + (Array.isArray(item.files) ? item.files.length : 0);
    }, 0);
    const savedHintEl = document.getElementById('kd-files-saved-hint');
    if (savedHintEl) {
        if (savedFilesCount > 0) {
            savedHintEl.textContent = 'Sudah ada ' + savedFilesCount + ' lampiran file tersimpan di riwayat (unggah lagi hanya jika ingin menambah file baru).';
            savedHintEl.style.display = 'block';
        } else {
            savedHintEl.textContent = '';
            savedHintEl.style.display = 'none';
        }
    }

    // Auto-prefill dari progress terakhir agar tidak perlu mengetik ulang dari awal
    if (logsArr.length > 0) {
        const lastLog = logsArr[0];
        if (lastLog.catatan) {
            document.getElementById('kd-prog-catatan').value = lastLog.catatan;
        }
        if (lastLog.persentase !== null && lastLog.persentase !== undefined) {
            document.getElementById('kd-prog-persen').value = String(lastLog.persentase);
        }
        const lastLinks = (Array.isArray(lastLog.links) && lastLog.links.length > 0)
            ? lastLog.links
            : (logsArr.find(function (l) { return Array.isArray(l.links) && l.links.length > 0; })?.links || []);
        if (lastLinks.length > 0) {
            isiDaftarLinkProgress(lastLinks);
        }
    }

    const lockedWrap = document.getElementById('kd-locked-wrap');
    const isLocked = Boolean(data.is_locked);
    if (isLocked) {
        document.getElementById('kd-locked-reason').textContent = data.lock_reason || 'Tenggat waktu jobdesk atau program kerja telah berakhir.';
        lockedWrap.style.display = '';
    } else {
        lockedWrap.style.display = 'none';
    }

    document.getElementById('kd-todo-wrap').style.display     = (!isLocked && data.status_kanban === 'To Do') ? '' : 'none';
    document.getElementById('kd-progress-wrap').style.display = (!isLocked && data.status_kanban === 'In Progress') ? '' : 'none';
    document.getElementById('kd-review-wrap').style.display   = (!isLocked && data.status_kanban === 'Review') ? '' : 'none';

    document.getElementById('kd-riwayat-list').innerHTML = renderRiwayatHtml(data.riwayat_progress);

    if (formError && formError.old) {
        document.getElementById('kd-prog-catatan').value = formError.old.catatan || '';
        document.getElementById('kd-prog-persen').value  = formError.old.persentase || '';
        isiDaftarLinkProgress(formError.old.links || []);
        tampilErrorField(formError.field, formError.pesan);
    }

    bukaPopup('modal-detail-jobdesk');
}

(function initKanbanHorizontalTabs() {
    const board = document.getElementById('kanban-board');
    const tabBar = document.getElementById('kanban-col-tabs');
    if (!board || !tabBar) return;

    const tabs = Array.from(tabBar.querySelectorAll('.kanban-col-tab'));
    const cols = Array.from(board.querySelectorAll('.kanban-col'));
    if (!tabs.length || !cols.length) return;

    function setActiveTab(idx, scrollTabIntoView) {
        tabs.forEach(function (t, i) {
            const isActive = (i === idx);
            t.classList.toggle('active', isActive);
            t.setAttribute('aria-selected', isActive ? 'true' : 'false');
            if (isActive && scrollTabIntoView) {
                t.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
            }
        });
    }

    tabs.forEach(function (tab, idx) {
        tab.addEventListener('click', function () {
            const targetCol = cols[idx];
            if (!targetCol) return;
            setActiveTab(idx, true);
            board.scrollTo({
                left: targetCol.offsetLeft - board.offsetLeft,
                behavior: 'smooth'
            });
        });
    });

    let scrollTimer = null;
    board.addEventListener('scroll', function () {
        if (scrollTimer) clearTimeout(scrollTimer);
        scrollTimer = setTimeout(function () {
            const boardLeft = board.scrollLeft + board.offsetLeft;
            let nearestIdx = 0;
            let minDist = Infinity;
            cols.forEach(function (col, i) {
                const dist = Math.abs(col.offsetLeft - boardLeft);
                if (dist < minDist) {
                    minDist = dist;
                    nearestIdx = i;
                }
            });
            setActiveTab(nearestIdx, true);
        }, 80);
    }, { passive: true });

    function syncKanbanScrollableHeight() {
        const isMobileOrTablet = window.innerWidth <= 1024;
        cols.forEach(function (col) {
            const cardsBox = col.querySelector('.kanban-cards');
            if (!cardsBox) return;
            if (!isMobileOrTablet || !col.classList.contains('kanban-col-scrollable')) {
                cardsBox.style.maxHeight = '';
                return;
            }
            const firstCard = cardsBox.querySelector('.task-card');
            if (firstCard && firstCard.offsetHeight > 0) {
                // Tampilkan kartu ke-1 utuh + sedikit intipan kartu ke-2 (24px) agar langsung bisa di-scroll di dalam kolom
                cardsBox.style.maxHeight = (firstCard.offsetHeight + 36) + 'px';
            }
        });
    }

    syncKanbanScrollableHeight();
    window.addEventListener('load', syncKanbanScrollableHeight);
    window.addEventListener('resize', syncKanbanScrollableHeight);
})();

<?php if (!empty($formError) && !empty($kanbanMap[(int) ($formError['id_jobdesk'] ?? 0)])): ?>
document.addEventListener('DOMContentLoaded', function () {
    bukaDetailJobdesk(
        <?php echo json_encode($kanbanMap[(int) $formError['id_jobdesk']], JSON_HEX_APOS | JSON_HEX_QUOT); ?>,
        <?php echo json_encode($formError, JSON_HEX_APOS | JSON_HEX_QUOT); ?>
    );
});
<?php endif; ?>
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
