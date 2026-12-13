<?php
/**
 * Komponen Leaderboard: podium kartu juara Top 3 dan daftar peringkat.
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

$lbBatasBaris       = $lbBatasBaris ?? null;
$lbLinkSelengkapnya = $lbLinkSelengkapnya ?? null;
$isAdmin            = $isAdmin ?? false;
$ringkas            = $lbBatasBaris !== null;
?>
<section aria-label="Podium Juara Leaderboard">
    <div class="lb-stage">
        <div class="lb-watermark" aria-hidden="true">Juara</div>
    </div>

    <!-- Kartu juara Top 3 (urutan tampil: juara 2 - juara 1 - juara 3) -->
    <div class="lb-champs">
        <?php foreach ([1, 0, 2] as $i):
            $r      = $peringkat[$i] ?? null;
            $posisi = $i + 1;
            $isLink = ($ringkas && !empty($lbLinkSelengkapnya));
        ?>
            <?php if ($r): ?>
            <article class="lb-champ lb-champ-<?php echo $posisi; ?><?php echo $isLink ? ' lb-champ-interactive' : ''; ?>">
                <?php if ($isLink): ?>
                <a class="lb-champ-link" href="<?php echo e($lbLinkSelengkapnya); ?>">
                <?php endif; ?>
                    <div class="lb-champ-top">
                        <span class="lb-ordinal"><?php echo e(formatOrdinal((int) $r['peringkat'])); ?></span>
                        <div class="lb-avatar lb-champ-avatar <?php echo e(kelasAvatarLeaderboard((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></div>
                        <span class="lb-score"><?php echo formatPoin($r['total_poin']); ?> poin</span>
                    </div>
                    <div class="lb-champ-body">
                        <div class="lb-champ-name" title="<?php echo e($r['nama']); ?>">
                            <span><?php echo e($r['nama']); ?></span>
                            <svg class="lb-check" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="11" fill="currentColor"/><path d="M7 12.5l3.2 3.2L17 9" fill="none" stroke="var(--oes-white)" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg>
                        </div>
                        <div class="lb-champ-sub"><?php echo e(labelRole($r['role'])); ?><?php echo (int) $r['id_user'] === (int) $userId ? ' · Kamu' : ''; ?></div>
                        <div class="lb-champ-stats">
                            <div><strong><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></strong><small>Presensi</small></div>
                            <div><strong><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></strong><small>Jobdesk</small></div>
                            <div><strong><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></strong><small>Poin Lainnya</small></div>
                        </div>
                        <div class="lb-champ-trend"><?php echo renderTrenPeringkat($r['perubahan']); ?> dibanding awal minggu</div>
                    </div>
                <?php if ($isLink): ?>
                </a>
                <?php endif; ?>
            </article>
            <?php else: ?>
            <article class="lb-champ lb-champ-<?php echo $posisi; ?> lb-champ-empty">Belum ada juara <?php echo $posisi; ?></article>
            <?php endif; ?>
        <?php endforeach; ?>
    </div>
</section>

<!-- Daftar peringkat -->
<section class="lb-list" id="lb-list" aria-label="Daftar Peringkat Anggota">
    <?php if (!$ringkas || count($peringkat) > 3): ?>
    <div class="lb-list-head">
        <span>#</span>
        <span>Nama</span>
        <span class="lb-hide-mobile">Peran</span>
        <span class="lb-hide-mobile">Poin Presensi</span>
        <span class="lb-hide-mobile">Poin Jobdesk</span>
        <span class="lb-hide-mobile">Poin Lainnya</span>
        <span>Skor</span>
        <span class="lb-hide-mobile">Tren</span>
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
                <span class="lb-avatar lb-row-avatar <?php echo e(kelasAvatarLeaderboard((int) $r['id_user'])); ?>"><?php echo e(inisialNama($r['nama'])); ?></span>
                <span class="lb-row-name">
                    <span>
                        <?php echo e($r['nama']); ?>
                        <?php if ($sayaIni): ?>
                            <span class="oes-badge badge-dark">Kamu</span>
                        <?php endif; ?>
                    </span>
                    <small><?php echo $isAdmin ? e($r['nim']) : e(labelRole($r['role'])); ?></small>
                    <small class="lb-row-meta">Presensi <?php echo formatPoin($r['poin_presensi'] ?? 0); ?> · Jobdesk <?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?> · Lainnya <?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></small>
                </span>
            </span>
            <span class="lb-pill lb-hide-mobile <?php echo $r['role'] === 'koordinator' ? 'lb-pill-koor' : ''; ?>"><?php echo e(labelRole($r['role'])); ?></span>
            <span class="lb-cell lb-hide-mobile"><?php echo formatPoin($r['poin_presensi'] ?? 0); ?></span>
            <span class="lb-cell lb-hide-mobile"><?php echo formatPoin($r['poin_jobdesk'] ?? 0); ?></span>
            <span class="lb-cell lb-hide-mobile"><?php echo formatPoin($r['poin_lainnya'] ?? 0); ?></span>
            <span class="lb-badge-score"><?php echo formatPoin($r['total_poin']); ?></span>
            <span class="lb-hide-mobile"><?php echo renderTrenPeringkat($r['perubahan']); ?></span>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>

    <?php if ($ringkas && !empty($lbLinkSelengkapnya)): ?>
        <a class="lb-more" href="<?php echo e($lbLinkSelengkapnya); ?>">
            <?php echo count($peringkat) > 3 + $lbBatasBaris ? 'Lihat selengkapnya (' . count($peringkat) . ' anggota)' : 'Buka halaman Leaderboard'; ?> →
        </a>
    <?php endif; ?>
</section>
