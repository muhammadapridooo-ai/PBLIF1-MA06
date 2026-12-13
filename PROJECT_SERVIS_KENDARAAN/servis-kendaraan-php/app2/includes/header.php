<?php
// Kerangka atas halaman: header, sidebar, dan pembuka konten.
// Variabel yang diisi oleh halaman: $judul, $menu, $css (opsional)
$css = $css ?? ['dashboard.css', 'pengelolaan.css'];

$daftar_menu = [
    'dashboard' => ['dashboard.php', 'Dashboard'],
    'kendaraan' => ['kendaraan.php', 'Kendaraan'],
    'jenis'     => ['jenis_servis.php', 'Jenis Servis'],
    'servis'    => ['servis.php', 'Riwayat Servis'],
    'laporan'   => ['laporan.php', 'Laporan'],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> - Aplikasi Servis Kendaraan</title>
<?php foreach ($css as $file): ?>
    <link rel="stylesheet" href="css/<?= e($file) ?>">
<?php endforeach; ?>
</head>
<body>

    <header class="header">
        <div class="brand">
            <img src="assets/logo.jpg" alt="Logo">
            <h2>Aplikasi Pencatatan Servis Kendaraan Pribadi</h2>
        </div>

        <div class="header-right">
            <!-- Pencarian cepat: mencari di riwayat servis -->
            <form action="servis.php" method="get">
                <input type="text" name="q" placeholder="Cari kendaraan, servis, bengkel...">
            </form>
            <div class="user-menu"><?= e($_SESSION['nama']) ?> ▾</div>
        </div>
    </header>

    <div class="layout">

        <aside class="sidebar">
            <nav>
<?php foreach ($daftar_menu as $kode => [$url, $nama]): ?>
                <a href="<?= $url ?>"<?= $kode === $menu ? ' class="active"' : '' ?>><?= $nama ?></a>
<?php endforeach; ?>
                <a href="logout.php" data-confirm="Apakah Anda yakin ingin Logout?">Logout</a>
            </nav>
        </aside>

        <main class="main-content">
            <p class="breadcrumb">Beranda &gt; <?= e($judul) ?></p>
            <h1><?= e($judul) ?></h1>
            <?php tampil_flash(); ?>
