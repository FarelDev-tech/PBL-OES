<?php
require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../models/ProkerModel.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$pageTitle   = $pageTitle ?? 'Dashboard';
$currentUser = $_SESSION['nama'] ?? 'Pengguna';

// Sinkronkan nama user terbaru dari database jika sudah login
if (isset($pdo) && !empty($_SESSION['user_id'])) {
    $uSync = (new AuthModel($pdo))->findById((int) $_SESSION['user_id']);
    if ($uSync) {
        $_SESSION['nama'] = $uSync['nama'];
        $currentUser      = $uSync['nama'];
    }
}

$activeProker = $activeProker ?? null;

if (!empty($activeProker) && isset($pdo) && !empty($_SESSION['user_id'])) {
    $sessUid = (int) $_SESSION['user_id'];
    $userGlobalRole = $_SESSION['role'] ?? 'anggota';

    if (in_array($userGlobalRole, ['admin', 'super_admin'], true)) {
        $currentRole = $userGlobalRole;
        $badgeRole   = $userGlobalRole;
        $divisiLabel = '';
    } else {
        $panitiaUser = (new ProkerModel($pdo))->getPanitiaUser($sessUid, (int) $activeProker['id_proker']);
        if ($panitiaUser && $panitiaUser['jabatan'] === 'Koordinator') {
            $currentRole             = 'koordinator';
            $badgeRole               = 'koordinator';
            $divisiLabel             = $panitiaUser['nama_divisi'] ?? '';
            $activeRole              = 'koordinator';
            $_SESSION['active_role'] = 'koordinator';
        } else {
            $currentRole             = 'anggota';
            $badgeRole               = 'anggota';
            $divisiLabel             = $panitiaUser['nama_divisi'] ?? '';
            $activeRole              = 'anggota';
            $_SESSION['active_role'] = 'anggota';
        }
    }
} else {
    $userGlobalRole = $_SESSION['role'] ?? 'anggota';
    $isOnValidasi   = in_array($activeMenu ?? '', ['validasi', 'validasi_jobdesk'], true);
    if (in_array($userGlobalRole, ['admin', 'super_admin'], true)) {
        $currentRole = $userGlobalRole;
    } elseif ($isOnValidasi) {
        // Halaman validasi sudah memverifikasi bahwa user menjabat Koordinator di >= 1 proker aktif
        $currentRole = 'koordinator';
    } else {
        $currentRole = 'anggota';
    }
    $activeRole  = $currentRole;
    $badgeRole   = $currentRole;
    $divisiLabel = '';
    unset($_SESSION['active_proker_id'], $_SESSION['active_role']);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo e($pageTitle); ?> — Sistem OES</title>
    <link rel="stylesheet" href="<?php echo e($basePath); ?>assets/css/tailwind.css?v=<?php echo @filemtime(__DIR__ . '/../public/assets/css/tailwind.css') ?: 1; ?>">
    <link rel="stylesheet" href="<?php echo e($basePath); ?>assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../public/assets/css/style.css') ?: 1; ?>">
</head>
<body>
<div class="app-layout">
    <?php include __DIR__ . '/sidebar.php'; ?>
    <div class="sidebar-backdrop" id="sidebar-backdrop"></div>

    <div class="app-main">
        <header class="oes-topbar">
            <div class="topbar-left">
                <button type="button" id="btn-toggle-sidebar" class="topbar-hamburger" aria-label="Buka menu navigasi" aria-controls="oes-sidebar" aria-expanded="false">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <line x1="3" y1="6" x2="21" y2="6"/>
                        <line x1="3" y1="12" x2="21" y2="12"/>
                        <line x1="3" y1="18" x2="21" y2="18"/>
                    </svg>
                </button>
                <?php if (!empty($activeProker)): ?>
                    <a href="<?php echo e($basePath); ?>proker/detail.php?id=<?php echo (int) $activeProker['id_proker']; ?>"
                       class="topbar-proker-tag"
                       title="<?php echo e($activeProker['nama_proker']); ?>">
                        <span class="topbar-proker-name"><?php echo e($activeProker['nama_proker']); ?></span>
                    </a>
                <?php else: ?>
                    <span class="topbar-title"><?php echo e($pageTitle); ?></span>
                <?php endif; ?>
            </div>

            <div class="topbar-right">
                <span class="topbar-user-name"><?php echo e($currentUser); ?></span>

                <?php if ($badgeRole === 'koordinator'): ?>
                    <span class="oes-badge badge-dark">Koordinator</span>
                    <?php if (!empty($divisiLabel)): ?>
                        <span class="oes-badge badge-neutral topbar-divisi-badge"><?php echo e($divisiLabel); ?></span>
                    <?php endif; ?>
                <?php elseif ($badgeRole === 'admin'): ?>
                    <span class="oes-badge badge-dark">Admin</span>
                <?php elseif ($badgeRole === 'super_admin'): ?>
                    <span class="oes-badge badge-primary-dark">Super Admin</span>
                <?php else: ?>
                    <span class="oes-badge badge-neutral">Anggota</span>
                    <?php if (!empty($activeProker) && !empty($divisiLabel)): ?>
                        <span class="oes-badge badge-outline topbar-divisi-badge"><?php echo e($divisiLabel); ?></span>
                    <?php endif; ?>
                <?php endif; ?>

                <button type="button" id="topbar-avatar-btn" class="topbar-avatar-btn" aria-label="Menu Profil">
                    <span class="topbar-avatar"><?php echo e(inisialNama($currentUser)); ?></span>
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                </button>

                <div class="profile-dropdown" id="profile-dropdown">
                    <div class="profile-dropdown-user"><?php echo e($currentUser); ?></div>
                    <a href="<?php echo e($basePath); ?>auth/ganti_password.php">Ganti Password</a>
                    <a href="<?php echo e($basePath); ?>auth/logout.php">Keluar</a>
                </div>
            </div>
        </header>

        <main class="page-content">
            <?php if (!empty($_SESSION['flash'])): ?>
                <?php $fl = $_SESSION['flash']; unset($_SESSION['flash']); ?>
                <div class="flash-banner flash-<?php echo e($fl['type'] ?? 'success'); ?>">
                    <span><?php echo e($fl['pesan'] ?? ''); ?></span>
                    <button type="button" onclick="this.parentElement.remove()" style="background:none;border:none;cursor:pointer;font-weight:700;">&times;</button>
                </div>
            <?php endif; ?>
