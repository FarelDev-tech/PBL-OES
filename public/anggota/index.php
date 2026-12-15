<?php
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/helpers.php';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../models/AnggotaModel.php';
require_once __DIR__ . '/../../models/ProkerModel.php';
require_once __DIR__ . '/../../models/PresensiModel.php';

requireRole(['admin', 'super_admin']);

$pageTitle         = 'Kelola Anggota';
$activeMenu        = 'anggota';
$activeRole        = $_SESSION['role'] ?? 'admin';
$currentUserId = (int) ($_SESSION['user_id'] ?? 0);

$anggotaModel  = new AnggotaModel($pdo);
$prokerModel   = new ProkerModel($pdo);
$presensiModel = new PresensiModel($pdo);

$countPresensiWait = $presensiModel->getAntreanCount($activeRole, $currentUserId);

$keyword      = trim($_GET['q'] ?? '');
$roleFilter   = $_GET['role'] ?? '';
$statusFilter = $_GET['status'] ?? '';

$daftarAnggota = $anggotaModel->getAll($keyword, $roleFilter, $statusFilter);
$prokerAktif   = $prokerModel->getAll('Berjalan');

$formTambahState  = $_SESSION['form_tambah_anggota'] ?? null;
unset($_SESSION['form_tambah_anggota']);
$oldTambah        = $formTambahState['old'] ?? [];
$errTambah        = $formTambahState['errors'] ?? [];
$autoOpenTambah   = !empty($errTambah);

include __DIR__ . '/../../includes/header.php';
?>

<div class="oes-page-head">
    <div>
        <h1 class="text-xl sm:text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Kelola Anggota</h1>
        <p class="text-sm text-oes-neutral-500">Manajemen akun fungsionaris, penetapan peran, status aktif, reset password, dan koreksi poin.</p>
    </div>
    <div>
        <button type="button" class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-oes-primary-950 hover:bg-oes-primary-900 text-white text-sm font-medium transition-colors cursor-pointer" onclick="bukaPopup('modal-tambah-anggota')">
            + Tambah Anggota
        </button>
    </div>
</div>

<form method="get" action="" class="oes-filter-bar">
    <div class="relative w-full sm:flex-1 sm:min-w-[240px]">
        <svg class="absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-oes-neutral-500 pointer-events-none" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
        <input type="text" name="q" id="input-cari-anggota" autocomplete="off" class="w-full pl-10 pr-4 py-2 text-[13px] bg-white border border-oes-neutral-300 rounded-md text-oes-neutral-900 placeholder:text-oes-neutral-400 focus:outline-none focus:border-oes-primary-700 transition-colors" placeholder="Cari nama, NIM, atau email..." value="<?php echo e($keyword); ?>">
    </div>

    <select name="role" class="form-select" onchange="this.form.submit()">
        <option value="">Semua Role</option>
        <option value="anggota" <?php echo $roleFilter === 'anggota' ? 'selected' : ''; ?>>Anggota</option>
        <option value="admin" <?php echo $roleFilter === 'admin' ? 'selected' : ''; ?>>Admin</option>
        <option value="super_admin" <?php echo $roleFilter === 'super_admin' ? 'selected' : ''; ?>>Super Admin</option>
    </select>

    <select name="status" class="form-select" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <option value="Aktif" <?php echo $statusFilter === 'Aktif' ? 'selected' : ''; ?>>Aktif</option>
        <option value="Nonaktif" <?php echo $statusFilter === 'Nonaktif' ? 'selected' : ''; ?>>Nonaktif</option>
    </select>

    <?php if ($keyword !== '' || $roleFilter !== '' || $statusFilter !== ''): ?>
        <a href="index.php" class="btn btn-outline">Reset</a>
    <?php endif; ?>
</form>

<div class="bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden">
    <div class="w-full overflow-x-auto">
        <table class="w-full min-w-[900px] border-collapse text-left">
            <thead>
                <tr class="bg-oes-canvas-50 border-b border-oes-neutral-200 text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">
                    <th class="py-3.5 px-5">Nama &amp; Email</th>
                    <th class="py-3.5 px-5">NIM</th>
                    <th class="py-3.5 px-5">Role Sistem</th>
                    <th class="py-3.5 px-5">Total Poin</th>
                    <th class="py-3.5 px-5">Status</th>
                    <th class="py-3.5 px-5">Aksi</th>
                </tr>
            </thead>
            <tbody id="tbody-anggota" class="divide-y divide-oes-neutral-200 text-sm">
                <?php if (empty($daftarAnggota)): ?>
                    <tr>
                        <td colspan="6" class="py-10 px-5 text-center text-oes-neutral-500">
                            Tidak ada data anggota yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAnggota as $u): ?>
                        <?php
                        $isNonaktif = ($u['status_akun'] === 'Nonaktif');
                        $isDiriSendiri = ((int) $u['id_user'] === $currentUserId);
                        $searchKey = strtolower(($u['nama'] ?? '') . ' ' . ($u['nim'] ?? '') . ' ' . ($u['email'] ?? ''));
                        ?>
                        <tr data-search="<?php echo e($searchKey); ?>" class="<?php echo $isNonaktif ? 'bg-oes-secondary-50 text-oes-neutral-500' : 'hover:bg-oes-canvas-50 text-oes-neutral-900'; ?> transition-colors">
                            <td class="py-4 px-5">
                                <div class="font-semibold text-oes-neutral-900">
                                    <?php echo e($u['nama']); ?>
                                    <?php if ($isDiriSendiri): ?>
                                        <span class="text-[11px] text-oes-primary-700 font-semibold ml-1">(Anda)</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-xs text-oes-neutral-500"><?php echo e($u['email']); ?></div>
                            </td>
                            <td class="py-4 px-5 text-oes-neutral-700"><?php echo e($u['nim']); ?></td>
                            <td class="py-4 px-5">
                                <?php if ($u['role'] === 'super_admin'): ?>
                                    <span class="oes-badge badge-primary-dark">Super Admin</span>
                                <?php elseif ($u['role'] === 'admin'): ?>
                                    <span class="oes-badge badge-dark">Admin</span>
                                <?php else: ?>
                                    <span class="oes-badge badge-neutral">Anggota</span>
                                <?php endif; ?>
                            </td>
                            <td class="py-4 px-5 font-bold text-oes-primary-800">
                                <?php echo formatPoin($u['total_poin']); ?> poin
                            </td>
                            <td class="py-4 px-5">
                                <?php echo renderBadge($u['status_akun']); ?>
                            </td>
                            <td class="py-4 px-5">
                                <?php
                                $canResetPass       = ($u['role'] !== 'super_admin' || $activeRole === 'super_admin');
                                $canEditRoleStatus  = (!$isDiriSendiri && $u['role'] !== 'super_admin' && ($u['role'] !== 'admin' || $activeRole === 'super_admin'));
                                $canDeleteAdmin     = (!$isDiriSendiri && $activeRole === 'super_admin' && $u['role'] === 'admin');
                                $canDeleteAnggota   = (!$isDiriSendiri && $u['role'] === 'anggota' && in_array($activeRole, ['admin', 'super_admin'], true));
                                ?>
                                <button type="button" class="btn btn-outline btn-sm"
                                        onclick='bukaModalEditAnggota(<?php echo json_encode([
                                            "id_user"              => (int) $u["id_user"],
                                            "nama"                 => $u["nama"],
                                            "nim"                  => $u["nim"],
                                            "role"                 => $u["role"],
                                            "status_akun"          => $u["status_akun"],
                                            "poin"                 => (int) $u["total_poin"],
                                            "can_reset_pass"       => $canResetPass,
                                            "can_edit_role_status" => $canEditRoleStatus,
                                            "can_delete_admin"     => $canDeleteAdmin,
                                            "can_delete_anggota"   => $canDeleteAnggota,
                                        ], JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                    Edit
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="row-kosong-cari" style="display: none;">
                        <td colspan="6" class="py-10 px-5 text-center text-oes-neutral-500">
                            Tidak ada data anggota yang sesuai dengan filter pencarian.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="popup-backdrop modal-backdrop" id="modal-tambah-anggota">
    <div class="popup-dialog modal-dialog">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title">Tambah Anggota Baru</h3>
                <p class="popup-subtitle modal-subtitle">Daftarkan akun fungsionaris baru ke dalam sistem OES.</p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-tambah-anggota')">&times;</button>
        </div>

        <form method="post" action="proses.php" id="form-tambah-anggota" novalidate onsubmit="return submitTambahAnggota(event)">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="tambah_anggota">

            <div class="form-row-2">
                <div class="form-group">
                    <label class="form-label">NIM</label>
                    <input type="text" name="nim" id="tambah-nim" class="form-control w-full <?php echo !empty($errTambah['nim']) ? 'is-invalid' : ''; ?>"
                           placeholder="Contoh: 24410706001" value="<?php echo e($oldTambah['nim'] ?? ''); ?>" required>
                    <div class="form-error-text" id="err-tambah-nim" style="<?php echo !empty($errTambah['nim']) ? '' : 'display:none;'; ?>"><?php echo e($errTambah['nim'] ?? ''); ?></div>
                </div>
                <div class="form-group">
                    <label class="form-label">Role Sistem</label>
                    <select name="role" id="tambah-role" class="form-select w-full <?php echo !empty($errTambah['role']) ? 'is-invalid' : ''; ?>" required>
                        <option value="anggota" <?php echo (($oldTambah['role'] ?? 'anggota') === 'anggota') ? 'selected' : ''; ?>>Anggota</option>
                        <?php if ($activeRole === 'super_admin'): ?>
                            <option value="admin" <?php echo (($oldTambah['role'] ?? '') === 'admin') ? 'selected' : ''; ?>>Admin (Pengurus Inti)</option>
                        <?php endif; ?>
                    </select>
                    <div class="form-error-text" id="err-tambah-role" style="<?php echo !empty($errTambah['role']) ? '' : 'display:none;'; ?>"><?php echo e($errTambah['role'] ?? ''); ?></div>
                </div>
            </div>

            <div class="form-group">
                <label class="form-label">Nama Lengkap</label>
                <input type="text" name="nama" id="tambah-nama" class="form-control w-full <?php echo !empty($errTambah['nama']) ? 'is-invalid' : ''; ?>"
                       placeholder="Masukkan nama lengkap mahasiswa" value="<?php echo e($oldTambah['nama'] ?? ''); ?>" required>
                <div class="form-error-text" id="err-tambah-nama" style="<?php echo !empty($errTambah['nama']) ? '' : 'display:none;'; ?>"><?php echo e($errTambah['nama'] ?? ''); ?></div>
            </div>

            <div class="form-group">
                <label class="form-label">Email Kampus</label>
                <input type="email" name="email" id="tambah-email" class="form-control w-full <?php echo !empty($errTambah['email']) ? 'is-invalid' : ''; ?>"
                       placeholder="nama@student.polinema.ac.id" value="<?php echo e($oldTambah['email'] ?? ''); ?>" required>
                <div class="form-error-text" id="err-tambah-email" style="<?php echo !empty($errTambah['email']) ? '' : 'display:none;'; ?>"><?php echo e($errTambah['email'] ?? ''); ?></div>
            </div>

            <div class="p-3 bg-oes-canvas-50 border border-oes-neutral-200 rounded-lg text-xs text-oes-neutral-700 mb-4">
                <strong>Informasi Password:</strong> Password awal akun fungsionaris otomatis diatur sama dengan <strong>NIM</strong> yang didaftarkan. Anggota dapat mengganti password setelah login.
            </div>

            <div class="popup-footer modal-footer">
                <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-tambah-anggota')">Batal</button>
                <button type="submit" class="btn btn-dark" id="btn-submit-tambah-anggota">Simpan Anggota</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Terpadu Edit Anggota -->
<div class="popup-backdrop modal-backdrop" id="modal-edit-anggota">
    <div class="popup-dialog modal-dialog" style="max-width: 520px; max-height: 90vh; overflow-y: auto;">
        <div class="popup-header modal-header">
            <div>
                <h3 class="popup-title modal-title" id="edit-ang-judul">Kelola Anggota</h3>
                <p class="popup-subtitle modal-subtitle" id="edit-ang-sub"></p>
            </div>
            <button type="button" class="popup-close-btn modal-close-btn" onclick="tutupPopup('modal-edit-anggota')">&times;</button>
        </div>

        <div class="oes-tabs" style="margin-bottom: 16px;">
            <button type="button" class="oes-tab active" id="tab-btn-akun" onclick="pindahTabEditAnggota('akun')">Akun &amp; Peran</button>
            <button type="button" class="oes-tab" id="tab-btn-poin" onclick="pindahTabEditAnggota('poin')">Koreksi Poin</button>
        </div>

        <!-- Tab 1: Akun, Peran, Status, Reset Password & Hapus -->
        <div id="tab-panel-akun">
            <div id="edit-akun-form-wrap">
                <form method="post" action="proses.php">
                    <?php echo csrfField(); ?>
                    <input type="hidden" name="action" value="update_akun">
                    <input type="hidden" name="id_user" id="edit-ang-id">

                    <div class="form-row-2">
                        <div class="form-group">
                            <label class="form-label">Role Sistem</label>
                            <select name="role_baru" id="edit-ang-role" class="form-select w-full">
                                <option value="anggota">Anggota</option>
                                <?php if ($activeRole === 'super_admin'): ?>
                                    <option value="admin">Admin</option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label class="form-label">Status Akun</label>
                            <select name="status_baru" id="edit-ang-status" class="form-select w-full">
                                <option value="Aktif">Aktif</option>
                                <option value="Nonaktif">Nonaktif</option>
                            </select>
                        </div>
                    </div>

                    <div class="flex justify-end mb-4">
                        <button type="submit" class="btn btn-dark">Simpan Role &amp; Status</button>
                    </div>
                </form>
            </div>

            <div id="edit-akun-locked-note" style="display:none;" class="alert-box-neutral mb-4 text-xs">
                Peran dan status akun ini tidak dapat diubah dari akun Anda.
            </div>

            <div id="edit-akun-extra-wrap" class="border-t border-oes-neutral-200 pt-4 space-y-2.5">
                <div class="text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider mb-2">Keamanan &amp; Tindakan Akun</div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn btn-outline btn-sm" id="btn-edit-reset-pass" onclick="konfirmasiResetPasswordEdit()">
                        Reset Password ke NIM
                    </button>
                    <button type="button" class="btn btn-danger-outline btn-sm" id="btn-edit-hapus-akun" onclick="konfirmasiHapusAkunEdit()" style="display:none;">
                        Hapus Akun
                    </button>
                </div>
            </div>
        </div>

        <!-- Tab 2: Koreksi Poin -->
        <div id="tab-panel-poin" style="display:none;">
            <form method="post" action="proses.php">
                <?php echo csrfField(); ?>
                <input type="hidden" name="action" value="koreksi_poin">
                <input type="hidden" name="id_user" id="koreksi-id-user">

                <div class="form-group">
                    <label class="form-label">Terkait Program Kerja</label>
                    <select name="id_proker" class="form-select w-full" required>
                        <?php foreach ($prokerAktif as $pk): ?>
                            <option value="<?php echo (int) $pk['id_proker']; ?>"><?php echo e($pk['nama_proker']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label class="form-label">Nilai Perubahan Poin (Positif / Negatif)</label>
                    <input type="number" name="poin_delta" id="koreksi-poin-delta" class="form-control w-full" placeholder="Contoh: 10 atau -5" required>
                    <div class="text-xs text-oes-neutral-500 mt-1">Gunakan tanda minus (-) untuk pengurangan poin.</div>
                </div>

                <div class="form-group">
                    <label class="form-label">Alasan / Keterangan Koreksi</label>
                    <textarea name="keterangan" id="koreksi-keterangan" class="form-control w-full" rows="2" placeholder="Contoh: Bonus apresiasi kepanitiaan terbaik..." required></textarea>
                </div>

                <div class="popup-footer modal-footer">
                    <button type="button" class="btn btn-outline" onclick="tutupPopup('modal-edit-anggota')">Batal</button>
                    <button type="submit" class="btn btn-dark">Simpan Koreksi</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
let activeEditAnggota = null;

function setTambahAnggotaErrors(errors) {
    const fields = ['nim', 'nama', 'email', 'role'];
    let firstInvalid = null;
    fields.forEach(function (f) {
        const input = document.getElementById('tambah-' + f);
        const errEl = document.getElementById('err-tambah-' + f);
        const msg   = (errors && errors[f]) ? errors[f] : '';
        if (input) input.classList.toggle('is-invalid', msg !== '');
        if (errEl) {
            errEl.textContent = msg;
            errEl.style.display = msg ? 'block' : 'none';
        }
        if (msg && !firstInvalid && input) firstInvalid = input;
    });
    if (firstInvalid) firstInvalid.focus();
}

['nim', 'nama', 'email', 'role'].forEach(function (f) {
    const el = document.getElementById('tambah-' + f);
    if (!el) return;
    const clearErr = function () {
        el.classList.remove('is-invalid');
        const errEl = document.getElementById('err-tambah-' + f);
        if (errEl) { errEl.textContent = ''; errEl.style.display = 'none'; }
    };
    el.addEventListener('input', clearErr);
    el.addEventListener('change', clearErr);
});

async function submitTambahAnggota(e) {
    e.preventDefault();
    const form = e.target;
    const nim   = (document.getElementById('tambah-nim')?.value || '').trim();
    const nama  = (document.getElementById('tambah-nama')?.value || '').trim();
    const email = (document.getElementById('tambah-email')?.value || '').trim();

    const localErrors = {};
    if (!nim) localErrors.nim = 'NIM wajib diisi.';
    if (!nama) localErrors.nama = 'Nama lengkap wajib diisi.';
    if (!email) localErrors.email = 'Email kampus wajib diisi.';
    else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) localErrors.email = 'Format email tidak valid.';

    if (Object.keys(localErrors).length > 0) {
        setTambahAnggotaErrors(localErrors);
        return false;
    }

    const btn = document.getElementById('btn-submit-tambah-anggota');
    if (btn) { btn.disabled = true; btn.textContent = 'Menyimpan...'; }

    try {
        const res = await fetch(form.getAttribute('action') || 'proses.php', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
            body: new FormData(form),
        });
        const data = await res.json();
        if (data && data.ok) {
            window.location.href = 'index.php';
            return false;
        }
        setTambahAnggotaErrors((data && data.errors) ? data.errors : { nim: 'Gagal menyimpan anggota. Periksa kembali isian Anda.' });
    } catch (err) {
        form.onsubmit = null;
        form.submit();
    } finally {
        if (btn) { btn.disabled = false; btn.textContent = 'Simpan Anggota'; }
    }
    return false;
}

<?php if ($autoOpenTambah): ?>
document.addEventListener('DOMContentLoaded', function () {
    bukaPopup('modal-tambah-anggota');
    const firstErr = document.querySelector('#form-tambah-anggota .is-invalid');
    if (firstErr) firstErr.focus();
});
<?php endif; ?>

function pindahTabEditAnggota(tab) {
    const isAkun = (tab === 'akun');
    document.getElementById('tab-panel-akun').style.display = isAkun ? '' : 'none';
    document.getElementById('tab-panel-poin').style.display = isAkun ? 'none' : '';
    document.getElementById('tab-btn-akun').classList.toggle('active', isAkun);
    document.getElementById('tab-btn-poin').classList.toggle('active', !isAkun);
}

function bukaModalEditAnggota(data) {
    activeEditAnggota = data;
    pindahTabEditAnggota('akun');

    document.getElementById('edit-ang-judul').textContent = data.nama;
    document.getElementById('edit-ang-sub').textContent = 'NIM: ' + data.nim + ' • Total Poin: ' + data.poin + ' poin';

    document.getElementById('edit-ang-id').value     = data.id_user;
    document.getElementById('koreksi-id-user').value = data.id_user;
    document.getElementById('koreksi-poin-delta').value = '';
    document.getElementById('koreksi-keterangan').value = '';

    document.getElementById('edit-ang-role').value   = data.role;
    document.getElementById('edit-ang-status').value = data.status_akun;

    document.getElementById('edit-akun-form-wrap').style.display   = data.can_edit_role_status ? '' : 'none';
    document.getElementById('edit-akun-locked-note').style.display = data.can_edit_role_status ? 'none' : '';

    const btnReset = document.getElementById('btn-edit-reset-pass');
    const btnHapus = document.getElementById('btn-edit-hapus-akun');
    btnReset.style.display = data.can_reset_pass ? '' : 'none';

    if (data.can_delete_admin || data.can_delete_anggota) {
        btnHapus.style.display = '';
        btnHapus.textContent = data.can_delete_admin ? 'Hapus Akun Admin' : 'Hapus Akun Anggota';
    } else {
        btnHapus.style.display = 'none';
    }

    document.getElementById('edit-akun-extra-wrap').style.display =
        (data.can_reset_pass || data.can_delete_admin || data.can_delete_anggota) ? '' : 'none';

    bukaPopup('modal-edit-anggota');
}

function konfirmasiResetPasswordEdit() {
    if (!activeEditAnggota) return;
    tutupPopup('modal-edit-anggota');
    bukaPopupKonfirmasi({
        judul: 'Reset Password ke NIM?',
        deskripsi: 'Password akun ' + activeEditAnggota.nama + ' akan direset kembali menjadi NIM (' + activeEditAnggota.nim + ').',
        action: 'proses.php',
        fields: { action: 'reset_password', id_user: activeEditAnggota.id_user },
        teksTombol: 'Ya, Reset Password',
        berbahaya: false
    });
}

function konfirmasiHapusAkunEdit() {
    if (!activeEditAnggota) return;
    tutupPopup('modal-edit-anggota');
    const isHapusAdmin = !!activeEditAnggota.can_delete_admin;
    bukaPopupKonfirmasi({
        judul: isHapusAdmin ? 'Hapus Akun Admin?' : 'Hapus Akun Anggota?',
        deskripsi: isHapusAdmin
            ? 'Tindakan ini hanya dimiliki oleh Super Admin. Akun Admin ' + activeEditAnggota.nama + ' akan dihapus permanen.'
            : 'Akun Anggota ' + activeEditAnggota.nama + ' (' + activeEditAnggota.nim + ') akan dihapus secara permanen beserta data presensi dan kepanitiaan terkait.',
        action: 'proses.php',
        fields: { action: isHapusAdmin ? 'hapus_admin' : 'hapus_anggota', id_user: activeEditAnggota.id_user },
        teksTombol: isHapusAdmin ? 'Ya, Hapus Admin' : 'Ya, Hapus Anggota',
        berbahaya: true
    });
}

(function () {
    const inputCari = document.getElementById('input-cari-anggota');
    const rows = Array.from(document.querySelectorAll('#tbody-anggota tr[data-search]'));
    const rowKosong = document.getElementById('row-kosong-cari');
    if (!inputCari || !rows.length) return;
    inputCari.addEventListener('input', function () {
        const q = this.value.trim().toLowerCase();
        let tampil = 0;
        rows.forEach(function (tr) {
            const cocok = !q || (tr.dataset.search || '').includes(q);
            tr.style.display = cocok ? '' : 'none';
            if (cocok) tampil++;
        });
        if (rowKosong) rowKosong.style.display = tampil === 0 ? '' : 'none';
    });
})();
</script>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
