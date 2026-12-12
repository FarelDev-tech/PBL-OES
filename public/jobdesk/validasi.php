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

$antreanJobdesk  = [];
$subJudulHalaman = '';

if ($isAdmin) {
    $prokerFilter    = (int) ($_GET['proker_id'] ?? 0);
    $semuaProker     = $prokerModel->getAll();
    $antreanJobdesk  = $jobdeskModel->getAntreanAdmin($prokerFilter);
    $countJobdeskWait = $jobdeskModel->getAntreanCount($sessionRole, $currentUserId);
    $subJudulHalaman = 'Tinjau dan setujui status penyelesaian jobdesk koordinator yang belum di-assign ke anggota.';
} else {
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

    if ($jabatanDiProker !== 'Koordinator') {
        setFlash('error', 'Halaman Validasi Jobdesk hanya dapat diakses oleh Koordinator Divisi atau Admin.');
        header('Location: ../dashboard/index.php');
        exit;
    }

    $activeProker    = $prokerModel->getById($selectedProkerId);
    $antreanJobdesk  = $jobdeskModel->getAntreanKoordinator($selectedProkerId, $idDivisiKoor);
    $countJobdeskWait = $jobdeskModel->getAntreanCount('koordinator', $currentUserId);
    $subJudulHalaman = 'Periksa dan validasi penyelesaian jobdesk anggota pada ' . ($namaDivisiKoor ?: 'Divisi Anda') . '. Hanya jobdesk yang sudah berstatus Review yang bisa disetujui.';
}

$progressMap = $jobdeskModel->getProgressMap(array_column($antreanJobdesk, 'id_jobdesk'));

include __DIR__ . '/../../includes/header.php';
?>

<div class="mb-6 val-page-header">
    <h1 class="text-2xl font-bold text-oes-neutral-900 tracking-tight mb-1">Validasi Jobdesk</h1>
    <p class="text-sm text-oes-neutral-500"><?php echo e($subJudulHalaman); ?></p>
</div>

<?php if ($isAdmin && !empty($semuaProker)): ?>
    <form method="get" action="" class="val-filter-bar flex flex-wrap items-center gap-3 mb-5">
        <select name="proker_id" class="form-select val-filter-select" onchange="this.form.submit()">
            <option value="0">Semua Program Kerja</option>
            <?php foreach ($semuaProker as $sp): ?>
                <option value="<?php echo (int) $sp['id_proker']; ?>" <?php echo ((int) ($prokerFilter ?? 0) === (int) $sp['id_proker']) ? 'selected' : ''; ?>>
                    <?php echo e($sp['nama_proker']); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </form>
<?php endif; ?>

<?php
$antreanItems = [];
foreach ($antreanJobdesk as $jd) {
    $namaPenerima = !empty($jd['penerima'])
        ? implode(', ', array_column($jd['penerima'], 'nama'))
        : ($jd['nama_koordinator'] ?? '—');
    $statusValidasi = $jd['status_validasi'] ?? null;
    $isMenunggu     = ($statusValidasi === 'Menunggu');
    $bisaDivalidasi = in_array($jd['status_kanban'], ['Review', 'Done'], true);
    $logs           = $progressMap[(int) $jd['id_jobdesk']] ?? [];
    $logsJson       = array_map(function ($l) use ($basePath) {
        return [
            'nama_user'        => $l['nama_user'] ?? 'Pengguna',
            'catatan'          => $l['catatan'] ?? '',
            'persentase'       => $l['persentase'] !== null ? (int) $l['persentase'] : null,
            'links'            => $l['links'] ?? [],
            'files'            => array_map(function ($f) use ($basePath) {
                return [
                    'nama_asli' => $f['nama_asli'] ?? 'Lampiran',
                    'url'       => $basePath . 'uploads/jobdesk/' . ($f['file'] ?? ''),
                    'is_image'  => !empty($f['is_image']),
                ];
            }, $l['files'] ?? []),
            'is_review_submit' => !empty($l['is_review_submit']) && $l['is_review_submit'] !== 'f',
            'waktu'            => formatTanggal($l['created_at']) . ' • ' . formatJam($l['created_at']),
        ];
    }, $logs);

    $antreanItems[] = [
        'raw'             => $jd,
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
?>

<!-- Tampilan Desktop (Tabel) -->
<div class="val-desktop-table bg-white border border-oes-neutral-200 rounded-2xl shadow-xs overflow-hidden">
    <div class="w-full overflow-x-auto">
        <table class="w-full min-w-[1000px] border-collapse text-left">
            <thead>
                <tr class="bg-oes-canvas-50 border-b border-oes-neutral-200 text-xs font-semibold text-oes-neutral-500 uppercase tracking-wider">
                    <th class="py-3.5 px-5">Jobdesk</th>
                    <?php if ($isAdmin): ?>
                        <th class="py-3.5 px-5">Proker &amp; Divisi</th>
                    <?php endif; ?>
                    <th class="py-3.5 px-5">Penerima Tugas</th>
                    <th class="py-3.5 px-5">Tenggat</th>
                    <th class="py-3.5 px-5">Poin</th>
                    <th class="py-3.5 px-5">Status Kanban</th>
                    <th class="py-3.5 px-5">Status Validasi</th>
                    <th class="py-3.5 px-5">Aksi Validasi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-oes-neutral-200 text-sm">
                <?php if (empty($antreanItems)): ?>
                    <tr>
                        <td colspan="<?php echo $isAdmin ? 8 : 7; ?>" class="py-10 px-5 text-center text-oes-neutral-500">
                            Belum ada jobdesk dalam antrean validasi.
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
                        ?>
                        <tr class="hover:bg-oes-canvas-50 transition-colors">
                            <td class="py-4 px-5">
                                <div class="font-semibold text-oes-neutral-900"><?php echo e($jd['judul']); ?></div>
                                <?php if (!empty($jd['deskripsi'])): ?>
                                    <div class="text-xs text-oes-neutral-500 mt-0.5 max-w-[240px] truncate"><?php echo e($jd['deskripsi']); ?></div>
                                <?php endif; ?>
                            </td>
                            <?php if ($isAdmin): ?>
                                <td class="py-4 px-5">
                                    <div class="font-medium text-oes-neutral-900"><?php echo e($jd['nama_proker'] ?? '—'); ?></div>
                                    <div class="text-xs text-oes-neutral-500"><?php echo e($jd['nama_divisi'] ?? '—'); ?></div>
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
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tampilan Tablet & Mobile (Kartu Responsif) -->
<div class="val-card-list">
    <?php if (empty($antreanItems)): ?>
        <div class="val-card-empty">
            Belum ada jobdesk dalam antrean validasi.
        </div>
    <?php else: ?>
        <?php foreach ($antreanItems as $item): ?>
            <?php
            $jd             = $item['raw'];
            $namaPenerima   = $item['nama_penerima'];
            $statusValidasi = $item['status_validasi'];
            $isMenunggu     = $item['is_menunggu'];
            $bisaDivalidasi = $item['bisa_divalidasi'];
            ?>
            <article class="val-card">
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
                            <span class="val-meta-label">Proker &amp; Divisi</span>
                            <span class="val-meta-value"><?php echo e($jd['nama_proker'] ?? '—'); ?> • <?php echo e($jd['nama_divisi'] ?? '—'); ?></span>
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
            <div id="vjd-riwayat-list" class="space-y-2.5 max-h-[260px] overflow-y-auto pr-1"></div>
        </div>

        <form method="post" action="proses_validasi.php" novalidate onsubmit="return validasiFormValidasiJobdesk(event)">
            <?php echo csrfField(); ?>
            <input type="hidden" name="action" value="validasi_jobdesk">
            <input type="hidden" name="id_jobdesk" id="vjd-id">
            <input type="hidden" name="proker_id" value="<?php echo (int) ($selectedProkerId ?? 0); ?>">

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
                        '<img src="' + escapeHtmlVal(f.url) + '" alt="' + escapeHtmlVal(f.nama_asli) + '" style="width:72px;height:56px;object-fit:cover;display:block;">' +
                        '</a>';
                }
                return '<a href="' + escapeHtmlVal(f.url) + '" target="_blank" class="btn btn-outline btn-sm" style="font-size:11px;padding:4px 8px;">📎 ' + escapeHtmlVal(f.nama_asli) + '</a>';
            }).join('') + '</div>';
        }

        return '<div class="border border-oes-neutral-200 rounded-xl p-3 bg-oes-canvas-50">' +
            '<div class="flex flex-wrap items-center justify-between gap-2 mb-1">' +
                '<div class="text-xs font-semibold text-oes-neutral-800">' + escapeHtmlVal(l.nama_user) + '</div>' +
                '<div class="flex items-center gap-1.5">' + persenBadge + reviewBadge +
                    '<span class="text-[11px] text-oes-neutral-400">' + escapeHtmlVal(l.waktu) + '</span>' +
                '</div>' +
            '</div>' +
            '<div class="text-xs text-oes-neutral-700 leading-relaxed" style="white-space:pre-wrap;">' + escapeHtmlVal(l.catatan) + '</div>' +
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

<?php include __DIR__ . '/../../includes/footer.php'; ?>
