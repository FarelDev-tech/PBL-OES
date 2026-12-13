<?php
/**
 * Komponen Leaderboard: kartu juara Top 3 dan daftar peringkat.
 * Dipakai di leaderboard/index.php dan boleh di-include di dashboard.
 *
 * Variabel yang dibutuhkan (set sebelum include):
 *   $peringkat           array   hasil LeaderboardModel::getPeringkatDenganTren()
 *   $userId              int     id user yang login
 *   $isAdmin             bool    admin/super_admin (boleh melihat NIM)
 *   $namaCakupan         string  label cakupan, mis. "Semua Proker"
 * Opsional:
 *   $lbBatasBaris        ?int    mode ringkas: hanya N baris setelah Top 3 (null = semua)
 *   $lbLinkSelengkapnya  ?string URL tombol "Lihat selengkapnya"
 */
include_once __DIR__ . '/leaderboard_styles.php';

if (!function_exists('lbTren')) {
    function lbTren($perubahan): string
    {
        if ($perubahan === null || $perubahan === 0) {
            return '<span class="lb-tren lb-tren-flat">–</span>';
        }
        if ($perubahan > 0) {
            return '<span class="lb-tren lb-tren-up">▲ ' . (int) $perubahan . '</span>';
        }
        return '<span class="lb-tren lb-tren-down">▼ ' . abs((int) $perubahan) . '</span>';
    }
    function lbWarna(int $id): string
    {
        $pal = [['#e8eff6','#1c2c3d'],['#9fc0da','#1c2c3d'],['#4983ae','#ffffff'],['#2d5477','#ffffff'],['#cfe0ee','#294863'],['#d6e3ee','#263e54']];
        $c = $pal[$id % count($pal)];
        return 'background:' . $c[0] . ';color:' . $c[1] . ';';
    }
    function lbOrdinal(int $n): string
    {
        if ($n % 100 >= 11 && $n % 100 <= 13) return $n . 'th';
        return $n . ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th');
    }
}

$lbBatasBaris       = $lbBatasBaris ?? null;
$lbLinkSelengkapnya = $lbLinkSelengkapnya ?? null;
$namaCakupan        = $namaCakupan ?? 'Semua Proker';
$isAdmin            = $isAdmin ?? false;
$ringkas            = $lbBatasBaris !== null;

?>
<style>.lb-tools,.lb-head .lb-sub{display:none !important;}</style>
<div class="lb-stage">
    <div class="lb-watermark" aria-hidden="true">Juara</div>
</div>

<!-- Kartu juara -->
<div class="lb-champs">
    <?php foreach ([1, 0, 2] as $i):          // urutan tampil: juara 2 - juara 1 - juara 3
        $r = $peringkat[$i] ?? null; ?>
        <?php if ($r): ?>
        <?php $tagChamp = ($ringkas && $lbLinkSelengkapnya) ? 'a href="' . e($lbLinkSelengkapnya) . '"' : 'div'; ?>
        <<?php echo $tagChamp; ?> class="lb-champ c<?php echo $i + 1; ?><?php echo $ringkas && $lbLinkSelengkapnya ? ' lb-champ-link' : ''; ?>">
            <div class="lb-champ-top">
                <span class="lb-ord"><?php echo e(lbOrdinal((int) $r['peringkat'])); ?></span>
                <div class="lb-av lb-champ-av" style="<?php echo e(lbWarna((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></div>
                <span class="lb-score"><?php echo formatPoin($r['total_poin']); ?> poin</span>
            </div>
            <div class="lb-champ-body">
                <div class="lb-champ-name" title="<?php echo e($r['nama']); ?>">
                    <span><?php echo e($r['nama']); ?></span>
                    <svg class="lb-check" viewBox="0 0 24 24"><circle cx="12" cy="12" r="11" fill="#2f80ed"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="lb-champ-sub"><?php echo e(labelRole($r['role'])); ?><?php echo (int) $r['id_user'] === (int) $userId ? ' · Kamu' : ''; ?></div>
                <div class="lb-champ-stats">
                    <div><b><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></b><small>Presensi</small></div>
                    <div><b><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></b><small>Jobdesk</small></div>
                    <div><b><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></b><small>Poin Lainnya</small></div>
                </div>
                <div class="lb-champ-btn"><?php echo lbTren($r['perubahan']); ?> dibanding awal minggu</div>
            </div>
        </<?php echo $ringkas && $lbLinkSelengkapnya ? 'a' : 'div'; ?>>
        <?php else: ?>
        <div class="lb-champ c<?php echo $i + 1; ?> lb-champ-empty">Belum ada juara <?php echo $i + 1; ?></div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

<div style="height:24px;"></div>

<!-- Daftar peringkat -->
<div class="lb-list" id="lb-list">
    <?php if (!$ringkas || count($peringkat) > 3): ?>
    <div class="lb-list-head">
        <span>#</span>
        <span>Nama</span>
        <span class="hide-m">Peran</span>
        <span class="hide-m">Poin Presensi</span>
        <span class="hide-m">Poin Jobdesk</span>
        <span class="hide-m">Poin Lainnya</span>
        <span>Skor</span>
        <span class="hide-m">Tren</span>
    </div>
    <?php endif; ?>
    <?php if (empty($peringkat)): ?>
        <div class="lb-empty">Belum ada anggota pada peringkat ini.</div>
    <?php else: foreach ($peringkat as $i => $r):
        if ($ringkas && $i < 3) continue;                       // mode ringkas: 1-3 sudah jadi kartu
        if ($ringkas && $i >= 3 + $lbBatasBaris) break;
        $saya_ini = (int) $r['id_user'] === (int) $userId; ?>
        <div class="lb-row <?php echo $i < 3 ? 'lb-top' : ''; ?> <?php echo $saya_ini ? 'lb-me' : ''; ?>"
             data-role="<?php echo e($r['role']); ?>"
             data-cari="<?php echo e(strtolower($r['nama'] . ($isAdmin ? ' ' . $r['nim'] : ''))); ?>">
            <span class="lb-row-rank"><?php echo (int) $r['peringkat']; ?></span>
            <span class="lb-row-id">
                <span class="lb-av lb-row-av" style="<?php echo e(lbWarna((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></span>
                <span class="lb-row-name">
                    <span><?php echo e($r['nama']); ?><?php if ($saya_ini): ?> <span class="oes-badge badge-dark" style="display:inline-block;">Kamu</span><?php endif; ?></span>
                    <small><?php echo $isAdmin ? e($r['nim']) : e(labelRole($r['role'])); ?></small>
                    <small class="lb-row-meta">Presensi <?php echo formatPoin($r['poin_presensi'] ?? 0); ?> · Jobdesk <?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?> · Lainnya <?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></small>
                </span>
            </span>
            <span class="lb-pill hide-m <?php echo $r['role'] === 'koordinator' ? 'koor' : ''; ?>"><?php echo e(labelRole($r['role'])); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></span>
            <span class="lb-badge-score"><?php echo formatPoin($r['total_poin']); ?></span>
            <span class="hide-m"><?php echo lbTren($r['perubahan']); ?></span>
        </div>
    <?php endforeach; endif; ?>
    <?php if ($ringkas && $lbLinkSelengkapnya): ?>
        <a class="lb-more" href="<?php echo e($lbLinkSelengkapnya); ?>">
            <?php echo count($peringkat) > 3 + $lbBatasBaris ? 'Lihat selengkapnya (' . count($peringkat) . ' anggota)' : 'Buka halaman Leaderboard'; ?> →
        </a>
    <?php endif; ?>
    <div class="lb-empty lb-noprint" id="lb-tidak-ada" style="display:none;">Tidak ada anggota yang cocok.</div>
</div>

<?php if (!$ringkas): ?>
<script>
(function () {
    var rows = document.querySelectorAll('#lb-list .lb-row[data-cari]');
    var info = document.getElementById('lb-tidak-ada');
    var cari = document.getElementById('lb-cari');
    var role = '';
    function terapkan() {
        var q = cari ? cari.value.trim().toLowerCase() : '', tampil = 0;
        rows.forEach(function (tr) {
            var ok = (role === '' || tr.getAttribute('data-role') === role) && tr.getAttribute('data-cari').indexOf(q) !== -1;
            tr.style.display = ok ? '' : 'none';
            if (ok) tampil++;
        });
        info.style.display = tampil === 0 ? 'block' : 'none';
    }
    document.querySelectorAll('#lb-tabs .lb-tab').forEach(function (b) {
        b.addEventListener('click', function () {
            document.querySelectorAll('#lb-tabs .lb-tab').forEach(function (x) { x.classList.remove('active'); });
            b.classList.add('active'); role = b.getAttribute('data-role'); terapkan();
        });
    });
    if (cari) cari.addEventListener('input', terapkan);
})();
</script>
<?php endif; ?>
