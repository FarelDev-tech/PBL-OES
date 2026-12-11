<?php
/**
 * Komponen Leaderboard: kartu juara Top 3 dan daftar peringkat.
 * Dipakai pada halaman leaderboard/index.php dan ringkasan dashboard/index.php.
 *
 * Variabel yang dibutuhkan sebelum include:
 *   $peringkat           array   hasil LeaderboardModel::getPeringkatDenganTren()
 *   $userId              int     id user yang sedang login
 *   $isAdmin             bool    admin/super_admin (boleh melihat NIM)
 * Opsional:
 *   $lbBatasBaris        ?int    mode ringkas: hanya N baris setelah Top 3 (null = semua)
 *   $lbLinkSelengkapnya  ?string URL tombol "Lihat selengkapnya"
 */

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

    function lbAvatarClass(int $id): string
    {
        return 'lb-av-' . ($id % 6);
    }

    function lbOrdinal(int $n): string
    {
        if ($n % 100 >= 11 && $n % 100 <= 13) {
            return $n . 'th';
        }
        return $n . ([1 => 'st', 2 => 'nd', 3 => 'rd'][$n % 10] ?? 'th');
    }
}

$lbBatasBaris       = $lbBatasBaris ?? null;
$lbLinkSelengkapnya = $lbLinkSelengkapnya ?? null;
$isAdmin            = $isAdmin ?? false;
$ringkas            = $lbBatasBaris !== null;
?>
<div class="lb-stage">
    <div class="lb-watermark" aria-hidden="true">Juara</div>
</div>

<!-- Kartu juara Top 3 (urutan tampil: juara 2 - juara 1 - juara 3) -->
<div class="lb-champs">
    <?php foreach ([1, 0, 2] as $i):
        $r = $peringkat[$i] ?? null; ?>
        <?php if ($r): ?>
        <?php
        $isLink   = ($ringkas && $lbLinkSelengkapnya);
        $openTag  = $isLink ? 'a href="' . e($lbLinkSelengkapnya) . '"' : 'div';
        $closeTag = $isLink ? 'a' : 'div';
        ?>
        <<?php echo $openTag; ?> class="lb-champ c<?php echo $i + 1; ?><?php echo $isLink ? ' lb-champ-link' : ''; ?>">
            <div class="lb-champ-top">
                <span class="lb-ord"><?php echo e(lbOrdinal((int) $r['peringkat'])); ?></span>
                <div class="lb-av lb-champ-av <?php echo e(lbAvatarClass((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></div>
                <span class="lb-score"><?php echo formatPoin($r['total_poin']); ?> poin</span>
            </div>
            <div class="lb-champ-body">
                <div class="lb-champ-name" title="<?php echo e($r['nama']); ?>">
                    <span><?php echo e($r['nama']); ?></span>
                    <svg class="lb-check" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="#ffffff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </div>
                <div class="lb-champ-sub"><?php echo e(labelRole($r['role'])); ?><?php echo (int) $r['id_user'] === (int) $userId ? ' · Kamu' : ''; ?></div>
                <div class="lb-champ-stats">
                    <div><b><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></b><small>Presensi</small></div>
                    <div><b><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></b><small>Jobdesk</small></div>
                    <div><b><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></b><small>Poin Lainnya</small></div>
                </div>
                <div class="lb-champ-trend"><?php echo lbTren($r['perubahan']); ?> dibanding awal minggu</div>
            </div>
        </<?php echo $closeTag; ?>>
        <?php else: ?>
        <div class="lb-champ c<?php echo $i + 1; ?> lb-champ-empty">Belum ada juara <?php echo $i + 1; ?></div>
        <?php endif; ?>
    <?php endforeach; ?>
</div>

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
    <?php else: ?>
        <?php foreach ($peringkat as $i => $r):
            if ($ringkas && $i < 3) {
                continue;
            }
            if ($ringkas && $i >= 3 + $lbBatasBaris) {
                break;
            }
            $sayaIni = (int) $r['id_user'] === (int) $userId;
        ?>
        <div class="lb-row <?php echo $i < 3 ? 'lb-top' : ''; ?> <?php echo $sayaIni ? 'lb-me' : ''; ?>">
            <span class="lb-row-rank"><?php echo (int) $r['peringkat']; ?></span>
            <span class="lb-row-id">
                <span class="lb-av lb-row-av <?php echo e(lbAvatarClass((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></span>
                <span class="lb-row-name">
                    <span>
                        <?php echo e($r['nama']); ?>
                        <?php if ($sayaIni): ?>
                            <span class="oes-badge badge-dark">Kamu</span>
                        <?php endif; ?>
                    </span>
                    <small><?php echo $isAdmin ? e($r['nim']) : e(labelRole($r['role'])); ?></small>
                </span>
            </span>
            <span class="lb-pill hide-m <?php echo $r['role'] === 'koordinator' ? 'koor' : ''; ?>"><?php echo e(labelRole($r['role'])); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></span>
            <span class="lb-cell hide-m"><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></span>
            <span class="lb-badge-score"><?php echo formatPoin($r['total_poin']); ?></span>
            <span class="hide-m"><?php echo lbTren($r['perubahan']); ?></span>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($ringkas && $lbLinkSelengkapnya): ?>
        <a class="lb-more" href="<?php echo e($lbLinkSelengkapnya); ?>">
            <?php echo count($peringkat) > 3 + $lbBatasBaris ? 'Lihat selengkapnya (' . count($peringkat) . ' anggota)' : 'Buka halaman Leaderboard'; ?> →
        </a>
    <?php endif; ?>
</div>
