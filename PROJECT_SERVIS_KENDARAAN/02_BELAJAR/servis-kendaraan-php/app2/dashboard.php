<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];

// Total biaya servis bulan ini
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(biaya), 0) FROM servis
     WHERE id_user = ? AND YEAR(tanggal) = YEAR(CURDATE()) AND MONTH(tanggal) = MONTH(CURDATE())"
);
$stmt->execute([$id_user]);
$total_bulan_ini = $stmt->fetchColumn();

// Servis terakhir
$stmt = $pdo->prepare('SELECT MAX(tanggal) FROM servis WHERE id_user = ?');
$stmt->execute([$id_user]);
$servis_terakhir = $stmt->fetchColumn();

// Daftar kendaraan (beserta servis terakhirnya) dan 5 riwayat terbaru
$kendaraan = daftar_kendaraan($pdo, $id_user);

$stmt = $pdo->prepare(
    "SELECT s.tanggal, k.no_polisi, j.nama_servis, s.bengkel, s.biaya
     FROM servis s
     JOIN kendaraan k   ON k.id_kendaraan = s.id_kendaraan
     JOIN jenis_servis j ON j.id_jenis = s.id_jenis
     WHERE s.id_user = ?
     ORDER BY s.tanggal DESC, s.id_servis DESC
     LIMIT 5"
);
$stmt->execute([$id_user]);
$terbaru = $stmt->fetchAll();

$judul = 'Dashboard';
$menu  = 'dashboard';
require 'includes/header.php';
?>

<section class="stats-container">
    <div class="stat-card">
        <h3>Total Biaya Servis Bulan Ini</h3>
        <p><?= rupiah($total_bulan_ini) ?></p>
    </div>
    <div class="stat-card">
        <h3>Jumlah Kendaraan</h3>
        <p><?= count($kendaraan) ?> Unit</p>
    </div>
    <div class="stat-card">
        <h3>Servis Terakhir</h3>
        <p><?= $servis_terakhir ? tanggal($servis_terakhir) : 'Belum ada servis' ?></p>
    </div>
</section>

<section class="table-section">
    <h2>Daftar Kendaraan</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th><th>No. Polisi</th><th>Merk / Tipe</th><th>Tahun</th>
                    <th>Servis Terakhir</th><th>Kilometer Terakhir</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$kendaraan): ?>
                <tr><td colspan="6">Belum ada kendaraan yang terdaftar.</td></tr>
            <?php endif; ?>
            <?php foreach ($kendaraan as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($k['no_polisi']) ?></td>
                    <td><?= e($k['merk'] . ' ' . $k['tipe']) ?></td>
                    <td><?= e($k['tahun']) ?></td>
                    <td><?= $k['tgl_terakhir']
                            ? e($k['servis_terakhir']) . ' – ' . tanggal($k['tgl_terakhir'])
                            : 'Belum ada servis' ?></td>
                    <td><?= number_format($k['km_terakhir'] ?? $k['kilometer'], 0, ',', '.') ?> km</td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="table-section">
    <div class="section-heading">
        <h2>Riwayat Servis Terbaru</h2>
        <a href="servis.php">Lihat Semua</a>
    </div>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Kendaraan</th><th>Jenis Servis</th><th>Bengkel</th><th>Biaya</th></tr>
            </thead>
            <tbody>
            <?php if (!$terbaru): ?>
                <tr><td colspan="5">Belum ada riwayat servis.</td></tr>
            <?php endif; ?>
            <?php foreach ($terbaru as $s): ?>
                <tr>
                    <td><?= tanggal($s['tanggal']) ?></td>
                    <td><?= e($s['no_polisi']) ?></td>
                    <td><?= e($s['nama_servis']) ?></td>
                    <td><?= e($s['bengkel']) ?></td>
                    <td><?= rupiah($s['biaya']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
