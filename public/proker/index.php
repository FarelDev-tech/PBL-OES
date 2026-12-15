<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';

requireLogin();

$pageTitle         = 'Program Kerja Organisasi';
$activeMenu        = 'proker';
$activeProker      = null;
unset($_SESSION['active_proker_id'], $_SESSION['active_role']);
$activeRole        = $_SESSION['role'] ?? 'anggota';
$currentUserId     = (int) ($_SESSION['user_id'] ?? 0);
$prokerModel   = new ProkerModel($pdo);
$presensiModel = new PresensiModel($pdo);

$isAdmin           = isAdminRole($activeRole);
$countPresensiWait = $presensiModel->getAntreanCount($activeRole, $currentUserId);

$viewMode     = ($_GET['view'] ?? '') === 'arsip' ? 'arsip' : 'aktif';
$statusFilter = $_GET['status'] ?? '';
$keyword      = trim($_GET['q'] ?? '');
if ($statusFilter === 'Nonaktif') {
    $viewMode = 'arsip';
    $statusFilter = '';
}
$daftarProker = $prokerModel->getAll($statusFilter, false, $keyword);
$countAktif   = count($prokerModel->getAll('', false));
$arsipGrouped = $prokerModel->getArsipGroupedByPeriode($keyword);
$countArsip   = $prokerModel->countArsip();

$prokerUserMap = [];
if (!$isAdmin) {
    $listProkerUser = $prokerModel->getProkerByUser($currentUserId, 'ALL');
    foreach ($listProkerUser as $pu) {
        $prokerUserMap[(int) $pu['id_proker']] = $pu;
    }
}

include __DIR__ . '/../../includes/header.php';
?>

<div class="oes-page-head">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Program Kerja Organisasi</h1>
        <p class="text-sm text-oes-neutral-500">Daftar program kerja dan kepanitiaan organisasi periode berjalan.</p>
    </div>
    <?php if ($isAdmin): ?>
        <div>
            <button type="button" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-oes-primary-950 hover:bg-oes-primary-900 text-white text-sm font-medium transition-colors cursor-pointer" onclick="bukaModalTambahProker()">
                + Tambah Program Kerja
            </button>
        </div>
    <?php endif; ?>
</div>

<div class="oes-tabs" style="margin-bottom: 20px;">
    <a href="index.php" class="oes-tab <?php echo $viewMode === 'aktif' ? 'active' : ''; ?>">
        Proker Aktif (<?php echo $countAktif; ?>)
    </a>
    <a href="index.php?view=arsip" class="oes-tab <?php echo $viewMode === 'arsip' ? 'active' : ''; ?>">
        Arsip Nonaktif (<?php echo $countArsip; ?>)
    </a>
</div>

<?php if ($viewMode === 'arsip'): ?>
    <form method="get" action="" class="oes-filter-bar">
        <input type="hidden" name="view" value="arsip">
        <div class="relative w-full sm:flex-1 sm:min-w-[240px]">
            <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-oes-neutral-500 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="q" class="w-full pl-10 pr-4 py-2 text-[13px] bg-white border border-oes-neutral-300 rounded-md text-oes-neutral-900 placeholder:text-oes-neutral-400 focus:outline-none focus:border-oes-primary-700 transition-colors" placeholder="Cari arsip proker, deskripsi, atau periode..." value="<?php echo e($keyword); ?>">
        </div>
        <?php if ($keyword !== ''): ?>
            <a href="index.php?view=arsip" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (empty($arsipGrouped)): ?>
        <div class="empty-state">
            <div class="empty-state-icon">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="21 8 21 21 3 21 3 8"/><rect x="1" y="3" width="22" height="5"/><line x1="10" y1="12" x2="14" y2="12"/></svg>
            </div>
            <div class="empty-state-title"><?php echo $keyword !== '' ? 'Arsip Tidak Ditemukan' : 'Arsip Masih Kosong'; ?></div>
            <div class="empty-state-desc">
                <?php echo $keyword !== '' ? 'Tidak ada arsip program kerja yang cocok dengan kata kunci "' . e($keyword) . '".' : 'Program kerja yang dinonaktifkan akan tampil di sini, dikelompokkan berdasarkan periode kepengurusan.'; ?>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($arsipGrouped as $periodeLabel => $itemsPeriode): ?>
            <div class="bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden mb-5">
                <div class="bg-oes-canvas-50 border-b border-oes-neutral-200 px-5 py-3 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <span class="text-sm font-bold text-oes-neutral-900">Periode <?php echo e($periodeLabel); ?></span>
                    </div>
                    <span class="oes-badge badge-neutral"><?php echo count($itemsPeriode); ?> Proker</span>
                </div>

                <div class="divide-y divide-oes-neutral-200">
                    <?php foreach ($itemsPeriode as $pk): ?>
                        <?php
                        $idPk = (int) $pk['id_proker'];
                        $infoKepanitiaan = $prokerUserMap[$idPk] ?? null;
                        ?>
                        <div class="oes-row-clickable px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:flex-wrap sm:items-center justify-between gap-3 sm:gap-4 hover:bg-oes-canvas-50 transition-colors"
                             data-card-href="detail.php?id=<?php echo $idPk; ?>"
                             tabindex="0"
                             role="link"
                             aria-label="Lihat histori <?php echo e($pk['nama_proker']); ?>">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="text-sm font-semibold text-oes-neutral-900"><?php echo e($pk['nama_proker']); ?></span>
                                    <?php echo renderBadge('Nonaktif'); ?>
                                    <?php if ($infoKepanitiaan): ?>
                                        <span class="oes-badge <?php echo $infoKepanitiaan['jabatan'] === 'Koordinator' ? 'badge-dark' : 'badge-primary'; ?>">
                                            <?php echo e($infoKepanitiaan['jabatan']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($pk['deskripsi'])): ?>
                                    <div class="text-xs text-oes-neutral-500 mt-0.5 truncate max-w-full sm:max-w-[520px]"><?php echo e($pk['deskripsi']); ?></div>
                                <?php endif; ?>
                            </div>

                            <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-oes-neutral-600">
                                <span>📅 <?php echo formatTanggal($pk['tanggal_mulai']); ?> – <?php echo formatTanggal($pk['tanggal_selesai']); ?></span>
                                <span>•</span>
                                <span><?php echo (int) $pk['total_kegiatan']; ?> Kegiatan &middot; <?php echo (int) $pk['total_panitia']; ?> Panitia</span>
                            </div>

                            <div class="flex flex-wrap items-center gap-2">
                                <a href="detail.php?id=<?php echo $idPk; ?>" class="btn btn-outline btn-sm">
                                    Lihat Histori
                                </a>
                                <?php if ($isAdmin): ?>
                                    <button type="button" class="btn btn-primary btn-sm"
                                            onclick="bukaPopupKonfirmasi({
                                                judul: 'Aktifkan Kembali Proker?',
                                                deskripsi: 'Program kerja <?php echo e(addslashes($pk['nama_proker'])); ?> akan dikembalikan ke daftar Proker Aktif dengan status Berjalan.',
                                                action: 'proses.php',
                                                fields: { action: 'aktifkan_proker', id_proker: <?php echo $idPk; ?>, status_proker: 'Berjalan' },
                                                teksTombol: 'Ya, Aktifkan',
                                                berbahaya: false
                                            })">
                                        Aktifkan
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>

<?php else: ?>
<form method="get" action="" class="oes-filter-bar">
    <div class="relative w-full sm:flex-1 sm:min-w-[240px]">
        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-oes-neutral-500 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="q" class="w-full pl-10 pr-4 py-2 text-[13px] bg-white border border-oes-neutral-300 rounded-md text-oes-neutral-900 placeholder:text-oes-neutral-400 focus:outline-none focus:border-oes-primary-700 transition-colors" placeholder="Cari nama proker, deskripsi, atau periode..." value="<?php echo e($keyword); ?>">
    </div>

    <select name="status" class="form-select" onchange="this.form.submit()">
        <option value="">Semua Proker Aktif</option>
        <option value="Berjalan" <?php echo $statusFilter === 'Berjalan' ? 'selected' : ''; ?>>Berjalan</option>
        <option value="Perencanaan" <?php echo $statusFilter === 'Perencanaan' ? 'selected' : ''; ?>>Perencanaan</option>
        <option value="Selesai" <?php echo $statusFilter === 'Selesai' ? 'selected' : ''; ?>>Selesai</option>
    </select>

    <?php if ($keyword !== '' || $statusFilter !== ''): ?>
        <a href="index.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>

<?php if (empty($daftarProker)): ?>
    <div class="empty-state">
        <div class="empty-state-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 19a2 2 0 0 1-2 2H4a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2z"/></svg>
        </div>
        <div class="empty-state-title"><?php echo $keyword !== '' ? 'Program Kerja Tidak Ditemukan' : 'Belum Ada Program Kerja'; ?></div>
        <div class="empty-state-desc">
            <?php echo $keyword !== '' ? 'Tidak ada program kerja aktif yang cocok dengan kata kunci "' . e($keyword) . '".' : 'Tidak ada program kerja aktif yang tercatat untuk filter ini.'; ?>
        </div>
    </div>
<?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <?php foreach ($daftarProker as $pk): ?>
            <?php
            $idPk = (int) $pk['id_proker'];
            $infoKepanitiaan = $prokerUserMap[$idPk] ?? null;
            ?>
            <div class="oes-card-clickable bg-white border border-oes-neutral-200 rounded-2xl p-5 sm:p-6 shadow-xs flex flex-col justify-between gap-4"
                 data-card-href="detail.php?id=<?php echo $idPk; ?>"
                 tabindex="0"
                 role="link"
                 aria-label="Lihat detail <?php echo e($pk['nama_proker']); ?>">
                <div>
                    <div class="flex flex-wrap items-start justify-between gap-2 sm:gap-3 mb-2">
                        <div>
                            <div class="oes-card-title text-base font-bold text-oes-neutral-900 mb-0.5 transition-colors"><?php echo e($pk['nama_proker']); ?></div>
                            <div class="text-xs text-oes-neutral-500">Periode <?php echo e($pk['periode'] ?? '2026/2027'); ?></div>
                        </div>
                        <div class="flex items-center gap-1.5 flex-wrap justify-end">
                            <?php if ($infoKepanitiaan): ?>
                                <span class="oes-badge <?php echo $infoKepanitiaan['jabatan'] === 'Koordinator' ? 'badge-dark' : 'badge-primary'; ?>">
                                    <?php echo e($infoKepanitiaan['jabatan']); ?>
                                    <?php echo !empty($infoKepanitiaan['nama_divisi']) ? ' • ' . e($infoKepanitiaan['nama_divisi']) : ''; ?>
                                </span>
                            <?php endif; ?>
                            <?php echo renderBadge($pk['status_proker']); ?>
                        </div>
                    </div>

                    <?php if (!empty($pk['deskripsi'])): ?>
                        <div class="proker-desc-wrap proker-desc-card">
                            <p class="proker-desc-text is-clamped"><?php echo e($pk['deskripsi']); ?></p>
                            <button type="button" class="proker-desc-toggle" aria-expanded="false" hidden>Selengkapnya</button>
                        </div>
                    <?php endif; ?>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mt-3">
                        <div class="border border-oes-neutral-200 rounded-xl p-3 bg-oes-canvas-50">
                            <div class="text-[11px] font-medium text-oes-neutral-500 mb-0.5">Rentang Pelaksanaan</div>
                            <div class="text-[13px] font-semibold text-oes-neutral-900"><?php echo formatTanggal($pk['tanggal_mulai']); ?></div>
                            <div class="text-xs text-oes-neutral-700">s/d <?php echo formatTanggal($pk['tanggal_selesai']); ?></div>
                        </div>
                        <div class="border border-oes-neutral-200 rounded-xl p-3 bg-oes-canvas-50">
                            <div class="text-[11px] font-medium text-oes-neutral-500 mb-0.5">Statistik Proker</div>
                            <div class="text-[13px] font-semibold text-oes-primary-800"><?php echo (int) $pk['total_kegiatan']; ?> Kegiatan</div>
                            <div class="text-xs text-oes-neutral-700"><?php echo (int) $pk['total_panitia']; ?> Anggota Panitia</div>
                        </div>
                    </div>
                </div>

                <div class="oes-card-actions pt-3.5 border-t border-oes-neutral-200">
                    <a href="detail.php?id=<?php echo $idPk; ?>" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-oes-primary-800 hover:bg-oes-primary-950 text-white text-xs font-medium transition-colors">
                        Lihat Detail &amp; Kepanitiaan
                    </a>

                    <?php if ($isAdmin): ?>
                        <div class="inline-flex items-center gap-2 flex-wrap">
                            <button type="button" class="btn btn-outline btn-sm"
                                    onclick='bukaModalEditProker(<?php echo json_encode([
                                        "id_proker"       => $idPk,
                                        "nama_proker"     => $pk["nama_proker"],
                                        "periode"         => $pk["periode"] ?? "2026/2027",
                                        "deskripsi"       => $pk["deskripsi"] ?? "",
                                        "tanggal_mulai"   => $pk["tanggal_mulai"],
                                        "tanggal_selesai" => $pk["tanggal_selesai"],
                                        "status_proker"   => $pk["status_proker"],
                                    ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                Edit
                            </button>
                            <button type="button" class="btn btn-outline btn-sm"
                                    style="background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border-color: var(--oes-warning-border);"
                                    onclick="bukaPopupKonfirmasi({
                                        judul: 'Nonaktifkan Program Kerja?',
                                        deskripsi: 'Proker <?php echo e(addslashes($pk['nama_proker'])); ?> akan dipindahkan ke Arsip Nonaktif. Seluruh histori kegiatan, presensi, jobdesk, dan poin tetap tersimpan.',
                                        action: 'proses.php',
                                        fields: { action: 'nonaktifkan_proker', id_proker: <?php echo $idPk; ?> },
                                        teksTombol: 'Ya, Nonaktifkan',
                                        berbahaya: false
                                    })">
                                Nonaktifkan
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php endif; ?>

<?php if ($isAdmin): ?>
<div class="popup-backdrop modal-backdrop" id="modal-tambah-proker">
    <div class="popup-dialog modal-dialog">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title">Tambah Program Kerja</h3>
                <p class="popup-subtitle modal-subtitle">Sistem otomatis membuat 4 divisi standar (Acara, Humas, Dokumentasi, Perlengkapan).</p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-tambah-proker')">&times;</button>
        </div>

        <form method="post" action="proses.php" onsubmit="return validasiProker(this)">
            <?php echo csrfField(); ?>
            <?php echo submitTokenField('tambah_proker'); ?>
            <input type="hidden" name="action" value="tambah_proker">

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Nama Program Kerja *</label>
                    <input type="text" name="nama_proker" class="form-control w-full" placeholder="Contoh: Rapat Kerja 2026" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Periode Kepengurusan *</label>
                    <input type="text" name="periode" class="form-control w-full" value="2026/2027" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi Singkat</label>
                <textarea name="deskripsi" class="form-control w-full" rows="2" placeholder="Tujuan dan cakupan program kerja..."></textarea>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" id="tambah-mulai-proker" class="form-control w-full" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai *</label>
                    <input type="date" name="tanggal_selesai" id="tambah-selesai-proker" class="form-control w-full" min="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <p id="err-tambah-proker-tgl" class="text-xs text-oes-danger-text mb-3" style="display:none; margin-top:-6px;"></p>

            <div class="form-group">
                <label class="form-label">Status Proker</label>
                <select name="status_proker" class="form-select w-full">
                    <option value="Berjalan">Berjalan</option>
                    <option value="Perencanaan">Perencanaan</option>
                    <option value="Selesai">Selesai</option>
                </select>
            </div>

            <div class="popup-footer modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-proker')">Batal</button>
                <button type="submit" class="btn btn-dark">Simpan Proker</button>
            </div>
        </form>
    </div>
</div>

<div class="popup-backdrop modal-backdrop" id="modal-edit-proker">
    <div class="popup-dialog modal-dialog">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title">Edit Program Kerja</h3>
                <p class="popup-subtitle modal-subtitle">Perbarui informasi dan status pelaksanaan program kerja.</p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-edit-proker')">&times;</button>
        </div>

        <form method="post" action="proses.php" onsubmit="return validasiProker(this)">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="edit_proker">
            <input type="hidden" name="id_proker" id="edit-id-proker">

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Nama Program Kerja *</label>
                    <input type="text" name="nama_proker" id="edit-nama-proker" class="form-control w-full" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Periode Kepengurusan *</label>
                    <input type="text" name="periode" id="edit-periode-proker" class="form-control w-full" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Deskripsi Singkat</label>
                <textarea name="deskripsi" id="edit-deskripsi-proker" class="form-control w-full" rows="2"></textarea>
            </div>

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">Tanggal Mulai *</label>
                    <input type="date" name="tanggal_mulai" id="edit-mulai-proker" class="form-control w-full" required>
                </div>
                <div class="form-group">
                    <label class="form-label">Tanggal Selesai *</label>
                    <input type="date" name="tanggal_selesai" id="edit-selesai-proker" class="form-control w-full" required>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Status Proker</label>
                <select name="status_proker" id="edit-status-proker" class="form-select w-full">
                    <option value="Berjalan">Berjalan</option>
                    <option value="Perencanaan">Perencanaan</option>
                    <option value="Selesai">Selesai</option>
                    <option value="Nonaktif">Nonaktif (Arsip)</option>
                </select>
            </div>

            <div class="popup-footer modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-edit-proker')">Batal</button>
                <button type="submit" class="btn btn-dark">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<script>
const TANGGAL_HARI_INI = '<?php echo date('Y-m-d'); ?>';

function getTodayLocalYmd() {
    const now = new Date();
    const year = now.getFullYear();
    const month = String(now.getMonth() + 1).padStart(2, '0');
    const day = String(now.getDate()).padStart(2, '0');
    return year + '-' + month + '-' + day;
}

function syncMinTanggalMulaiTambah() {
    const tMulaiEl = document.getElementById('tambah-mulai-proker');
    const tSelesaiEl = document.getElementById('tambah-selesai-proker');
    const today = getTodayLocalYmd() || TANGGAL_HARI_INI;

    if (tMulaiEl) {
        tMulaiEl.min = today;
        if (tMulaiEl.value && tMulaiEl.value < today) {
            tMulaiEl.value = today;
        }
    }

    if (tSelesaiEl) {
        const minSelesai = (tMulaiEl && tMulaiEl.value && tMulaiEl.value >= today) ? tMulaiEl.value : today;
        tSelesaiEl.min = minSelesai;
        if (tSelesaiEl.value && tSelesaiEl.value < minSelesai) {
            tSelesaiEl.value = minSelesai;
        }
    }
}

function bukaModalTambahProker() {
    const form = document.querySelector('#modal-tambah-proker form');
    if (typeof unlockFormSubmit === 'function') unlockFormSubmit(form);
    syncMinTanggalMulaiTambah();
    bukaPopup('modal-tambah-proker');
}

function validasiProker(form) {
    if (form.dataset.submitting === '1') {
        return false;
    }
    const action  = (form.querySelector('input[name="action"]')?.value || '');
    const mulai   = form.querySelector('input[name="tanggal_mulai"]');
    const selesai = form.querySelector('input[name="tanggal_selesai"]');
    const errEl   = document.getElementById('err-tambah-proker-tgl');
    const today   = getTodayLocalYmd() || TANGGAL_HARI_INI;

    if (errEl && action === 'tambah_proker') {
        errEl.style.display = 'none';
        errEl.textContent = '';
    }
    if (mulai) mulai.style.borderColor = '';
    if (selesai) selesai.style.borderColor = '';

    if (action === 'tambah_proker' && mulai && mulai.value && mulai.value < today) {
        const pesan = 'Tanggal mulai program kerja baru minimal hari ini (' + today + '), tidak boleh tanggal yang sudah lewat.';
        if (errEl) {
            errEl.textContent = pesan;
            errEl.style.display = 'block';
        } else {
            alert(pesan);
        }
        mulai.style.borderColor = 'var(--oes-danger-text)';
        mulai.focus();
        return false;
    }

    if (mulai && selesai && mulai.value && selesai.value) {
        if (selesai.value < mulai.value) {
            const pesan = 'Tanggal selesai proker tidak boleh lebih awal dari tanggal mulai (' + mulai.value + ').';
            if (errEl && action === 'tambah_proker') {
                errEl.textContent = pesan;
                errEl.style.display = 'block';
            } else {
                alert(pesan);
            }
            selesai.style.borderColor = 'var(--oes-danger-text)';
            selesai.focus();
            return false;
        }
    }
    return typeof lockFormSubmit === 'function' ? lockFormSubmit(form, 'Menyimpan...') : true;
}

const tMulai = document.getElementById('tambah-mulai-proker');
const tSelesai = document.getElementById('tambah-selesai-proker');
if (tMulai && tSelesai) {
    syncMinTanggalMulaiTambah();
    tMulai.addEventListener('change', function() {
        const today = getTodayLocalYmd() || TANGGAL_HARI_INI;
        this.min = today;
        const minSelesai = (this.value && this.value >= today) ? this.value : today;
        tSelesai.min = minSelesai;
        if (tSelesai.value && tSelesai.value < minSelesai) {
            tSelesai.value = minSelesai;
        }
    });
    tSelesai.addEventListener('change', function() {
        const today = getTodayLocalYmd() || TANGGAL_HARI_INI;
        const minSelesai = (tMulai.value && tMulai.value >= today) ? tMulai.value : today;
        this.min = minSelesai;
        if (this.value && this.value < minSelesai) {
            this.value = minSelesai;
        }
    });
}

const eMulai = document.getElementById('edit-mulai-proker');
const eSelesai = document.getElementById('edit-selesai-proker');
if (eMulai && eSelesai) {
    eMulai.addEventListener('change', function() {
        eSelesai.min = this.value;
        if (eSelesai.value && eSelesai.value < this.value) {
            eSelesai.value = this.value;
        }
    });
}

function bukaModalEditProker(data) {
    document.getElementById('edit-id-proker').value = data.id_proker;
    document.getElementById('edit-nama-proker').value = data.nama_proker;
    document.getElementById('edit-periode-proker').value = data.periode;
    document.getElementById('edit-deskripsi-proker').value = data.deskripsi;
    document.getElementById('edit-mulai-proker').value = data.tanggal_mulai;
    document.getElementById('edit-selesai-proker').value = data.tanggal_selesai;
    document.getElementById('edit-selesai-proker').min = data.tanggal_mulai || '';
    document.getElementById('edit-status-proker').value = data.status_proker;
    bukaPopup('modal-edit-proker');
}
</script>
<?php endif; ?>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
