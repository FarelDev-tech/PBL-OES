<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';

requireLogin();

$pageTitle         = 'Kelola Sesi Presensi';
$activeMenu        = 'kelola_presensi';
$currentUserId     = (int) ($_SESSION['user_id'] ?? 0);

$prokerModel   = new ProkerModel($pdo);
$presensiModel = new PresensiModel($pdo);

$sessionRole       = $_SESSION['role'] ?? 'anggota';
$isAdmin           = isAdminRole($sessionRole);
$countPresensiWait = $presensiModel->getAntreanCount($isAdmin ? 'admin' : 'koordinator', $currentUserId);

$daftarProkerUser = $isAdmin ? $prokerModel->getAll() : $prokerModel->getProkerByUser($currentUserId);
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

$jabatanDiProker = $isAdmin ? 'Admin' : 'Anggota';
$idDivisiKoor    = 0;
$namaDivisiKoor  = $isAdmin ? 'Semua Divisi' : '';
if (!$isAdmin) {
    foreach ($daftarProkerUser as $pk) {
        if ((int) $pk['id_proker'] === $selectedProkerId) {
            $jabatanDiProker = $pk['jabatan'] ?? 'Anggota';
            $idDivisiKoor    = (int) ($pk['id_divisi'] ?? 0);
            $namaDivisiKoor  = $pk['nama_divisi'] ?? '';
            break;
        }
    }
}

if (!$isAdmin && $jabatanDiProker !== 'Koordinator') {
    setFlash('error', 'Halaman Kelola Presensi hanya dapat diakses oleh Koordinator Divisi pada proker ini atau Administrator.');
    header('Location: ../dashboard/index.php');
    exit;
}

$activeProker     = $prokerModel->getById($selectedProkerId);
$isProkerReadOnly = ($activeProker && in_array($activeProker['status_proker'] ?? '', ['Selesai', 'Nonaktif'], true));
$daftarDivisi     = $isAdmin ? $prokerModel->getDivisi($selectedProkerId) : [];

$semuaKegiatan = $prokerModel->getKegiatan($selectedProkerId);
$kegiatanDivisi = $isAdmin ? $semuaKegiatan : array_filter($semuaKegiatan, function ($k) use ($idDivisiKoor) {
    return empty($k['id_divisi']) || (int) $k['id_divisi'] === $idDivisiKoor;
});

include __DIR__ . '/../../includes/header.php';
?>

<div class="oes-page-head">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Kelola Jadwal &amp; Sesi Presensi</h1>
        <p class="text-sm text-oes-neutral-500">
            Kelola sesi rapat dan kegiatan presensi untuk <strong><?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?></strong>.
        </p>
    </div>
    <?php if (!$isProkerReadOnly): ?>
    <button type="button" class="btn btn-primary" onclick="bukaModalSesi(null)">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="margin-right: 4px;"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
        Tambah Sesi Kegiatan
    </button>
    <?php endif; ?>
</div>

<?php if ($isProkerReadOnly): ?>
    <div class="alert-box-neutral mb-5" style="font-size: 12px; background-color: var(--oes-warning-bg); color: var(--oes-warning-text); border: 1px solid var(--oes-warning-border);">
        Program kerja ini berstatus <strong><?php echo e($activeProker['status_proker']); ?></strong>. Sesi presensi hanya dapat dilihat (mode baca saja).
    </div>
<?php endif; ?>

<div class="bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden">
    <div class="w-full overflow-x-auto">
        <table class="w-full min-w-[960px] border-collapse text-left">
            <thead>
                <tr class="bg-oes-canvas-50 border-b border-oes-neutral-200 text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">
                    <th class="py-3.5 px-5">Nama Kegiatan</th>
                    <th class="py-3.5 px-5">Cakupan</th>
                    <th class="py-3.5 px-5">Jenis</th>
                    <th class="py-3.5 px-5">Tanggal &amp; Jam</th>
                    <th class="py-3.5 px-5">Pelaksanaan</th>
                    <th class="py-3.5 px-5">Tempat / Link</th>
                    <th class="py-3.5 px-5">Bobot Poin</th>
                    <th class="py-3.5 px-5">Status Detail</th>
                    <?php if (!$isProkerReadOnly): ?>
                    <th class="py-3.5 px-5">Aksi</th>
                    <?php endif; ?>
                </tr>
            </thead>
            <tbody class="divide-y divide-oes-neutral-200 text-sm">
                <?php if (empty($kegiatanDivisi)): ?>
                    <tr>
                        <td colspan="<?php echo $isProkerReadOnly ? 8 : 9; ?>" class="py-10 px-5 text-center text-oes-neutral-500">
                            Belum ada kegiatan yang dibuat oleh Admin untuk proker/divisi ini.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($kegiatanDivisi as $k): ?>
                        <?php $belumLengkap = ($k['status_detail'] === 'Belum Dilengkapi'); ?>
                        <tr class="hover:bg-oes-canvas-50 transition-colors">
                            <td class="py-4 px-5 font-semibold text-oes-neutral-900"><?php echo e($k['nama_kegiatan']); ?></td>
                            <td class="py-4 px-5 text-oes-neutral-700"><?php echo !empty($k['nama_divisi']) ? e($k['nama_divisi']) : 'Semua Divisi'; ?></td>
                            <td class="py-4 px-5"><?php echo renderBadge($k['jenis_kegiatan']); ?></td>
                            <td class="py-4 px-5">
                                <?php if ($belumLengkap): ?>
                                    <span class="text-oes-neutral-500">Belum diatur</span>
                                <?php else: ?>
                                    <div class="font-medium text-oes-neutral-900"><?php echo formatTanggal($k['tanggal']); ?></div>
                                    <div class="text-xs text-oes-neutral-500"><?php echo formatJam($k['jam_mulai'], $k['jam_selesai']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-5">
                                <?php if ($belumLengkap): ?>
                                    <span class="text-oes-neutral-500">-</span>
                                <?php else: ?>
                                    <?php echo renderBadge($k['pelaksanaan'] ?? $k['mode_kegiatan'] ?? 'Offline'); ?>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-5 max-w-[200px] whitespace-normal text-xs text-oes-neutral-700">
                                <?php if ($belumLengkap): ?>
                                    <span class="text-oes-neutral-500">-</span>
                                <?php else: ?>
                                    <?php echo e($k['tempat_atau_link'] ?? '-'); ?>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-5 font-bold text-oes-primary-800">+<?php echo (int) $k['bobot_poin']; ?> poin</td>
                            <td class="py-4 px-5">
                                <?php if ($belumLengkap): ?>
                                    <span class="oes-badge badge-warning">Belum Dilengkapi</span>
                                <?php else: ?>
                                    <span class="oes-badge badge-success">Siap Presensi</span>
                                <?php endif; ?>
                            </td>
                            <?php if (!$isProkerReadOnly): ?>
                            <td class="py-4 px-5">
                                <div class="inline-flex items-center gap-2">
                                    <button type="button" class="btn <?php echo $belumLengkap ? 'btn-primary' : 'btn-outline'; ?> btn-sm"
                                            onclick='bukaModalAturJadwal(<?php echo json_encode([
                                                "id_kegiatan"      => (int) $k["id_kegiatan"],
                                                "nama_kegiatan"    => $k["nama_kegiatan"],
                                                "jenis_kegiatan"   => $k["jenis_kegiatan"] ?? "Rapat",
                                                "bobot_poin"       => (int) ($k["bobot_poin"] ?? 20),
                                                "id_divisi"        => (int) ($k["id_divisi"] ?? 0),
                                                "tanggal"          => $k["tanggal"] ?? (!empty($activeProker["tanggal_mulai"]) && date("Y-m-d") < $activeProker["tanggal_mulai"] ? $activeProker["tanggal_mulai"] : (!empty($activeProker["tanggal_selesai"]) && date("Y-m-d") > $activeProker["tanggal_selesai"] ? $activeProker["tanggal_selesai"] : date("Y-m-d"))),
                                                "jam_mulai"        => !empty($k["jam_mulai"]) ? substr($k["jam_mulai"], 0, 5) : "15:30",
                                                "jam_selesai"      => !empty($k["jam_selesai"]) ? substr($k["jam_selesai"], 0, 5) : "17:00",
                                                "pelaksanaan"      => $k["pelaksanaan"] ?? $k["mode_kegiatan"] ?? "Offline",
                                                "tempat_atau_link" => $k["tempat_atau_link"] ?? "",
                                            ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                        <?php echo $belumLengkap ? 'Lengkapi' : 'Ubah'; ?>
                                    </button>
                                    <?php if ($isAdmin): ?>
                                    <button type="button" class="btn btn-danger-outline btn-sm"
                                            onclick="konfirmasiHapusKegiatan(<?php echo (int) $k['id_kegiatan']; ?>, <?php echo htmlspecialchars(json_encode($k['nama_kegiatan']), ENT_QUOTES, 'UTF-8'); ?>)">
                                        Hapus
                                    </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="popup-backdrop modal-backdrop" id="modal-tambah-sesi">
    <div class="popup-dialog modal-dialog" style="max-width: 480px;">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title" id="sesi-modal-judul">Tambah Sesi Kegiatan</h3>
                <p class="popup-subtitle modal-subtitle" id="sesi-modal-subjudul" data-default-sub="Buat rapat atau kegiatan baru untuk <?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?>">Buat rapat atau kegiatan baru untuk <?php echo e($namaDivisiKoor ?: 'Divisi Anda'); ?></p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-tambah-sesi')">&times;</button>
        </div>

        <form method="post" action="proses.php" novalidate onsubmit="return validasiFormSesi(this)">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" id="sesi-action" value="tambah_kegiatan">
            <input type="hidden" name="id_kegiatan" id="sesi-id-kegiatan" value="">
            <input type="hidden" name="proker_id" value="<?php echo (int) $selectedProkerId; ?>">

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label">Nama Kegiatan *</label>
                <input type="text" name="nama_kegiatan" id="sesi-nama" class="form-control w-full" placeholder="Contoh: Rapat Internal Divisi 1" required>
            </div>

            <div class="form-row-2" style="margin-bottom: 14px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Jenis Kegiatan *</label>
                    <select name="jenis_kegiatan" id="sesi-jenis" class="form-select w-full" required>
                        <option value="Rapat">Rapat</option>
                        <option value="Hari-H">Hari-H</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Bobot Poin *</label>
                    <input type="number" name="bobot_poin" id="sesi-bobot" class="form-control w-full" value="20" min="1" max="500" required>
                </div>
            </div>

            <?php if ($isAdmin): ?>
            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label">Divisi Penyelenggara</label>
                <select name="id_divisi" id="sesi-divisi" class="form-select w-full">
                    <option value="0">Semua Divisi (Umum)</option>
                    <?php foreach ($daftarDivisi as $d): ?>
                        <option value="<?php echo (int) $d['id_divisi']; ?>"><?php echo e($d['nama_divisi']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <?php endif; ?>

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label">Tanggal Pelaksanaan *</label>
                <?php
                $defaultTglSesi = !empty($activeProker['tanggal_mulai']) && date('Y-m-d') < $activeProker['tanggal_mulai']
                    ? $activeProker['tanggal_mulai']
                    : (!empty($activeProker['tanggal_selesai']) && date('Y-m-d') > $activeProker['tanggal_selesai']
                        ? $activeProker['tanggal_selesai']
                        : date('Y-m-d'));
                ?>
                <input type="date" name="tanggal" id="sesi-tanggal" class="form-control w-full"
                       value="<?php echo htmlspecialchars($defaultTglSesi); ?>"
                       data-default-tgl="<?php echo htmlspecialchars($defaultTglSesi); ?>"
                       min="<?php echo htmlspecialchars($activeProker['tanggal_mulai'] ?? ''); ?>"
                       max="<?php echo htmlspecialchars($activeProker['tanggal_selesai'] ?? ''); ?>" required>
                <?php if (!empty($activeProker['tanggal_mulai']) && !empty($activeProker['tanggal_selesai'])): ?>
                    <p class="text-xs text-oes-neutral-500 mt-1">
                        Batas tanggal kegiatan: <strong><?php echo formatTanggal($activeProker['tanggal_mulai']); ?></strong> s/d <strong><?php echo formatTanggal($activeProker['tanggal_selesai']); ?></strong> (sesuai periode proker)
                    </p>
                <?php endif; ?>
            </div>

            <div class="form-row-2" style="margin-bottom: 14px;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Jam Mulai</label>
                    <input type="time" name="jam_mulai" id="sesi-jam-mulai" class="form-control w-full" value="15:30" required>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label class="form-label">Jam Selesai</label>
                    <input type="time" name="jam_selesai" id="sesi-jam-selesai" class="form-control w-full" value="17:00" required>
                </div>
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label">Pelaksanaan</label>
                <select name="pelaksanaan" id="sesi-mode" class="form-select w-full" required>
                    <option value="Offline">Offline (Tatap Muka)</option>
                    <option value="Online">Online (Zoom / Google Meet)</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 14px;">
                <label class="form-label">Tempat Ruangan / Tautan Meeting</label>
                <input type="text" name="tempat_atau_link" id="sesi-tempat" class="form-control w-full" placeholder="Contoh: Ruang Rapat Lt. 6 Gedung Sipil / Link Zoom" required>
            </div>

            <div class="popup-footer modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-sesi')">Batal</button>
                <button type="submit" class="btn btn-primary" id="sesi-btn-submit">Simpan Sesi</button>
            </div>
        </form>
    </div>
</div>

<?php if ($isAdmin): ?>
<form method="post" action="proses.php" id="form-hapus-kegiatan" style="display:none;">
    <?php echo csrfField(); ?>
    <input type="hidden" name="action" value="hapus_kegiatan">
    <input type="hidden" name="proker_id" value="<?php echo (int) $selectedProkerId; ?>">
    <input type="hidden" name="id_kegiatan" id="hapus-keg-id" value="">
</form>
<?php endif; ?>

<script>
function tambahSatuMenit(hhmm) {
    if (!hhmm || !/^\d{2}:\d{2}/.test(hhmm)) return '';
    const parts = hhmm.split(':');
    const total = parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + 1;
    if (total >= 1440) return '23:59';
    const h = String(Math.floor(total / 60)).padStart(2, '0');
    const m = String(total % 60).padStart(2, '0');
    return h + ':' + m;
}

function setFieldInlineErrorSesi(inputEl, cls, msg) {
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

document.querySelectorAll('form input[name="jam_mulai"]').forEach(function (inMulai) {
    const form = inMulai.closest('form');
    const inSelesai = form ? form.querySelector('input[name="jam_selesai"]') : null;
    if (!inSelesai) return;
    const syncMin = function () {
        inSelesai.min = tambahSatuMenit(inMulai.value);
        setFieldInlineErrorSesi(inMulai, 'err-jam-inline', '');
        setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', '');
    };
    inMulai.addEventListener('change', syncMin);
    inMulai.addEventListener('input', syncMin);
    inSelesai.addEventListener('input', function () {
        setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', '');
    });
    if (inMulai.value) syncMin();
});

function validasiFormSesi(form) {
    const inputTgl = form.querySelector('input[name="tanggal"]');
    if (inputTgl) {
        setFieldInlineErrorSesi(inputTgl, 'err-tanggal-inline', '');
        if (inputTgl.value) {
            const val = inputTgl.value;
            const min = inputTgl.min;
            const max = inputTgl.max;
            let msg = '';
            if (min && val < min) {
                msg = 'Tanggal kegiatan tidak boleh sebelum tanggal mulai program kerja (' + min + ').';
            } else if (max && val > max) {
                msg = 'Tanggal kegiatan tidak boleh melewati tanggal selesai program kerja (' + max + ').';
            }
            if (msg) {
                setFieldInlineErrorSesi(inputTgl, 'err-tanggal-inline', msg);
                inputTgl.focus();
                return false;
            }
        }
    }

    const inMulai   = form.querySelector('input[name="jam_mulai"]');
    const inSelesai = form.querySelector('input[name="jam_selesai"]');
    if (inMulai && inSelesai) {
        setFieldInlineErrorSesi(inMulai, 'err-jam-inline', '');
        setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', '');
        const m = inMulai.value.trim();
        const s = inSelesai.value.trim();
        if (m === '') {
            setFieldInlineErrorSesi(inMulai, 'err-jam-inline', 'Jam mulai wajib diisi.');
            inMulai.focus();
            return false;
        }
        if (s === '') {
            setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', 'Jam selesai wajib diisi.');
            inSelesai.focus();
            return false;
        }
        if (s <= m) {
            setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', 'Jam selesai harus setelah jam mulai (' + m + ').');
            inSelesai.focus();
            return false;
        }
    }

    return form.reportValidity();
}

function konfirmasiHapusKegiatan(idKegiatan, namaKegiatan) {
    bukaPopupKonfirmasi({
        judul: 'Hapus Sesi Kegiatan?',
        deskripsi: 'Apakah kamu yakin ingin menghapus sesi kegiatan "' + namaKegiatan + '"? Presensi terkait kegiatan ini juga akan dihapus.',
        teksTombol: 'Ya, Hapus Sesi',
        berbahaya: true,
        action: '#',
        onConfirm: function() {
            document.getElementById('hapus-keg-id').value = idKegiatan;
            document.getElementById('form-hapus-kegiatan').submit();
        }
    });
}

function bukaModalSesi(data) {
    const isEdit    = !!data;
    const inTanggal = document.getElementById('sesi-tanggal');
    const inMulai   = document.getElementById('sesi-jam-mulai');
    const inSelesai = document.getElementById('sesi-jam-selesai');
    const subEl     = document.getElementById('sesi-modal-subjudul');
    const divEl     = document.getElementById('sesi-divisi');

    setFieldInlineErrorSesi(inTanggal, 'err-tanggal-inline', '');
    setFieldInlineErrorSesi(inMulai, 'err-jam-inline', '');
    setFieldInlineErrorSesi(inSelesai, 'err-jam-inline', '');

    document.getElementById('sesi-modal-judul').textContent = isEdit ? 'Edit Sesi & Pelaksanaan Kegiatan' : 'Tambah Sesi Kegiatan';
    document.getElementById('sesi-btn-submit').textContent  = isEdit ? 'Simpan Perubahan' : 'Simpan Sesi';
    if (subEl) {
        subEl.textContent = isEdit
            ? 'Perbarui detail, bobot poin, jadwal, dan pelaksanaan kegiatan.'
            : (subEl.dataset.defaultSub || '');
    }

    document.getElementById('sesi-action').value      = isEdit ? 'update_jadwal_kegiatan' : 'tambah_kegiatan';
    document.getElementById('sesi-id-kegiatan').value = isEdit ? data.id_kegiatan : '';
    document.getElementById('sesi-nama').value        = isEdit ? (data.nama_kegiatan || '') : '';
    document.getElementById('sesi-jenis').value       = isEdit ? (data.jenis_kegiatan || 'Rapat') : 'Rapat';
    document.getElementById('sesi-bobot').value       = isEdit ? (data.bobot_poin || 20) : 20;
    if (divEl) {
        divEl.value = isEdit ? String(data.id_divisi || 0) : '0';
    }

    inTanggal.value = isEdit ? (data.tanggal || '') : (inTanggal.dataset.defaultTgl || '');
    inMulai.value   = isEdit ? (data.jam_mulai || '15:30') : '15:30';
    inSelesai.value = isEdit ? (data.jam_selesai || '17:00') : '17:00';
    inSelesai.min   = tambahSatuMenit(inMulai.value);

    document.getElementById('sesi-mode').value   = isEdit ? (data.pelaksanaan || data.mode_kegiatan || 'Offline') : 'Offline';
    document.getElementById('sesi-tempat').value = isEdit ? (data.tempat_atau_link || '') : '';

    bukaPopup('modal-tambah-sesi');
}

function bukaModalAturJadwal(data) {
    bukaModalSesi(data);
}
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
