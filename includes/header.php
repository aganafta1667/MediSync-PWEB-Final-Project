<?php
$u = user();
$pageTitle = $pageTitle ?? 'MediSync';
$active = $active ?? '';
$fullWidth = !empty($fullWidth);
$publicNav = !empty($publicNav) || !$u;
$publicLinks = [
    ['index.php#beranda', 'Beranda'], ['index.php#tentang', 'Tentang'], ['index.php#layanan', 'Layanan'],
    ['index.php#dokter', 'Dokter'], ['index.php#kontak', 'Kontak'],
];
$menus = [
    'admin' => [
        ['dashboard', 'dashboard.php', 'Dashboard'], ['dokter', 'admin/users.php?role=dokter', 'Dokter'],
        ['pasien', 'admin/users.php?role=pasien', 'Pasien'], ['jadwal', 'admin/jadwal.php', 'Jadwal Praktik'],
        ['kunjungan', 'admin/kunjungan.php', 'Kunjungan'], ['profil', 'profil.php', 'Profil'],
    ],
    'dokter' => [
        ['dashboard', 'dashboard.php', 'Dashboard'], ['kunjungan', 'dokter/kunjungan.php', 'Kunjungan Pasien'],
        ['profil', 'profil.php', 'Profil'],
    ],
    'pasien' => [
        ['dashboard', 'dashboard.php', 'Dashboard'], ['jadwal', 'pasien/jadwal.php', 'Jadwal Dokter'],
        ['daftar', 'pasien/daftar.php', 'Daftar Kunjungan'], ['riwayat', 'pasien/riwayat.php', 'Riwayat'],
        ['profil', 'profil.php', 'Profil'],
    ],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> - MediSync</title>
    <link rel="icon" href="<?= url('assets/images/icon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Public+Sans:wght@400;500;600&family=Plus+Jakarta+Sans:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="<?= url('assets/css/style.css') ?>" rel="stylesheet">
</head>
<body>
<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="brand" href="<?= url('index.php') ?>">
                <img src="<?= url('assets/images/icon.png') ?>" alt="MediSync" class="brand-logo">
                <span class="brand-text"><strong>MediSync</strong><small>Layanan Rawat Jalan</small></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu"><span class="navbar-toggler-icon"></span></button>
            <div class="collapse navbar-collapse" id="nav">
                <ul class="navbar-nav mx-lg-auto">
                    <?php if ($publicNav): foreach ($publicLinks as $l): ?>
                        <li class="nav-item"><a class="nav-link" href="<?= url($l[0]) ?>"><?= $l[1] ?></a></li>
                    <?php endforeach; else: foreach ($menus[$u['role']] as $m): ?>
                        <li class="nav-item"><a class="nav-link <?= $active === $m[0] ? 'active' : '' ?>" href="<?= url($m[1]) ?>"><?= $m[2] ?></a></li>
                    <?php endforeach; endif; ?>
                </ul>
                <div class="header-actions">
                    <?php if ($u): ?>
                        <?php if ($publicNav): ?>
                            <a class="btn btn-primary btn-sm" href="<?= url('dashboard.php') ?>">Dashboard</a>
                        <?php else: ?>
                            <a class="user-chip text-decoration-none text-reset" href="<?= url('profil.php') ?>" title="Profil Saya"><span class="user-name"><?= e($u['nama']) ?></span><small><?= e($u['role']) ?></small></a>
                        <?php endif; ?>
                        <form method="POST" action="<?= url('logout.php') ?>" class="d-inline">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-outline-primary btn-sm">Keluar</button>
                        </form>
                    <?php else: ?>
                        <a class="btn btn-outline-primary btn-sm" href="<?= url('login.php') ?>">Masuk</a>
                        <a class="btn btn-primary btn-sm" href="<?= url('register.php') ?>">Daftar</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
</header>
<main class="<?= $fullWidth ? '' : 'container py-4' ?>">
<?php if ($f = flash()): ?>
    <div class="<?= $fullWidth ? 'container pt-3' : '' ?>"><div class="alert alert-<?= e($f[0]) ?> alert-dismissible fade show"><?= e($f[1]) ?><button type="button" class="btn-close" data-bs-dismiss="alert"></button></div></div>
<?php endif; ?>
