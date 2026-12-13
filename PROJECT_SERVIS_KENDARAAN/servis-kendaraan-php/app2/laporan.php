<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];

// ---------- FILTER ----------
$kend   = (int) ($_GET['kendaraan'] ?? 0);
$dari   = tanggal_valid($_GET['dari'] ?? '') ? $_GET['dari'] : '';
$sampai = tanggal_valid($_GET['sampai'] ?? '') ? $_GET['sampai'] : '';

// Kondisi filter untuk tabel servis (alias s)
$where  = ['s.id_user = ?'];
$params = [$id_user];

if ($kend)   { $where[] = 's.id_kendaraan = ?'; $params[] = $kend; }
if ($dari)   { $where[] = 's.tanggal >= ?';     $params[] = $dari; }
if ($sampai) { $where[] = 's.tanggal <= ?';     $params[] = $sampai; }

$kondisi = implode(' AND ', $where);

// ---------- KARTU RINGKASAN ----------
$stmt = $pdo->prepare("SELECT COUNT(*) AS jumlah, COALESCE(SUM(s.biaya), 0) AS total FROM servis s WHERE $kondisi");
$stmt->execute($params);
$ringkasan = $stmt->fetch();

// ---------- REKAP PER PERIODE (bulan) ----------
$stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(s.tanggal, '%Y-%m') AS periode, COUNT(*) AS jumlah, SUM(s.biaya) AS total
     FROM servis s WHERE $kondisi
     GROUP BY DATE_FORMAT(s.tanggal, '%Y-%m')
     ORDER BY periode DESC"
);
$stmt->execute($params);
$per_periode = $stmt->fetchAll();

// ---------- REKAP PER KENDARAAN ----------
// LEFT JOIN: kendaraan tanpa servis tetap tampil (jumlah 0).
// Filter tanggal diletakkan di ON agar kendaraan tetap muncul.
$on       = '';
$params_k = [];
if ($dari)   { $on .= ' AND s.tanggal >= ?'; $params_k[] = $dari; }
if ($sampai) { $on .= ' AND s.tanggal <= ?'; $params_k[] = $sampai; }

$sql = "SELECT k.no_polisi, k.merk, k.tipe, COUNT(s.id_servis) AS jumlah,
               COALESCE(SUM(s.biaya), 0) AS total
        FROM kendaraan k
        LEFT JOIN servis s ON s.id_kendaraan = k.id_kendaraan $on
        WHERE k.id_user = ?";
$params_k[] = $id_user;

if ($kend) { $sql .= ' AND k.id_kendaraan = ?'; $params_k[] = $kend; }

$stmt = $pdo->prepare($sql . ' GROUP BY k.id_kendaraan ORDER BY k.id_kendaraan');
$stmt->execute($params_k);
$per_kendaraan = $stmt->fetchAll();

// ---------- REKAP PER JENIS SERVIS ----------
$stmt = $pdo->prepare(
    "SELECT j.nama_servis, COUNT(*) AS jumlah, SUM(s.biaya) AS total
     FROM servis s
     JOIN jenis_servis j ON j.id_jenis = s.id_jenis
     WHERE $kondisi
     GROUP BY j.id_jenis, j.nama_servis
     ORDER BY jumlah DESC, j.nama_servis"
);
$stmt->execute($params);
$per_jenis = $stmt->fetchAll();
// ---------- RINCIAN RIWAYAT SERVIS (termasuk catatan) ----------
$stmt = $pdo->prepare(
    "SELECT s.tanggal, k.no_polisi, j.nama_servis, s.bengkel, s.biaya, s.catatan
     FROM servis s
     JOIN kendaraan k    ON k.id_kendaraan = s.id_kendaraan
     JOIN jenis_servis j ON j.id_jenis = s.id_jenis
     WHERE $kondisi
     ORDER BY s.tanggal DESC, s.id_servis DESC"
);
$stmt->execute($params);
$rincian = $stmt->fetchAll();
// Pilihan dropdown filter kendaraan
$stmt = $pdo->prepare('SELECT id_kendaraan, no_polisi, merk, tipe FROM kendaraan WHERE id_user = ? ORDER BY no_polisi');
$stmt->execute([$id_user]);
$daftar_kendaraan = $stmt->fetchAll();

$judul = 'Laporan Servis Kendaraan';
$menu  = 'laporan';
$css   = ['dashboard.css', 'laporan.css'];
require 'includes/header.php';
?>

<section class="report-section">
    <h2>Filter Laporan</h2>
    <form method="get" class="report-filter">
        <select name="kendaraan">
            <option value="">Semua Kendaraan</option>
            <?php foreach ($daftar_kendaraan as $k): ?>
                <option value="<?= $k['id_kendaraan'] ?>" <?= $kend == $k['id_kendaraan'] ? 'selected' : '' ?>>
                    <?= e($k['no_polisi'] . ' - ' . $k['merk'] . ' ' . $k['tipe']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="dari">Dari tanggal:</label>
        <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">

        <label for="sampai">Sampai tanggal:</label>
        <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">

        <button type="submit">Tampilkan</button>
        <a href="laporan.php" class="reset-link">Reset Filter</a>
    </form>
</section>

<section class="report-cards">
    <div class="report-card">
        <h3>Total Biaya Servis</h3>
        <p><?= rupiah($ringkasan['total']) ?></p>
    </div>
    <div class="report-card">
        <h3>Jumlah Transaksi Servis</h3>
        <p><?= $ringkasan['jumlah'] ?></p>
    </div>
    <div class="report-card">
        <h3>Jumlah Kendaraan</h3>
        <p><?= count($per_kendaraan) ?></p>
    </div>
</section>

<section class="report-section">
    <h2>Ringkasan Servis Berdasarkan Periode</h2>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>No</th><th>Periode</th><th>Jumlah Servis</th><th>Total Biaya</th></tr></thead>
            <tbody>
            <?php if (!$per_periode): ?>
                <tr><td colspan="4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($per_periode as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= nama_periode($r['periode']) ?></td>
                    <td><?= $r['jumlah'] ?></td>
                    <td><?= rupiah($r['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="report-section">
    <h2>Ringkasan Berdasarkan Kendaraan</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>No</th><th>No. Polisi</th><th>Merk / Tipe</th><th>Jumlah Servis</th><th>Total Biaya</th></tr>
            </thead>
            <tbody>
            <?php if (!$per_kendaraan): ?>
                <tr><td colspan="5">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($per_kendaraan as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['no_polisi']) ?></td>
                    <td><?= e($r['merk'] . ' ' . $r['tipe']) ?></td>
                    <td><?= $r['jumlah'] ?></td>
                    <td><?= rupiah($r['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="report-section">
    <h2>Ringkasan Berdasarkan Jenis Servis</h2>
    <div class="table-wrapper">
        <table>
            <thead><tr><th>No</th><th>Jenis Servis</th><th>Jumlah Transaksi</th><th>Total Biaya</th></tr></thead>
            <tbody>
            <?php if (!$per_jenis): ?>
                <tr><td colspan="4">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($per_jenis as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($r['nama_servis']) ?></td>
                    <td><?= $r['jumlah'] ?></td>
                    <td><?= rupiah($r['total']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="report-section">
    <h2>Rincian Riwayat Servis</h2>
    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th><th>Tanggal</th><th>Kendaraan</th><th>Jenis Servis</th>
                    <th>Bengkel</th><th>Biaya</th><th>Catatan</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$rincian): ?>
                <tr><td colspan="7">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($rincian as $i => $r): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= tanggal($r['tanggal']) ?></td>
                    <td><?= e($r['no_polisi']) ?></td>
                    <td><?= e($r['nama_servis']) ?></td>
                    <td><?= e($r['bengkel']) ?></td>
                    <td><?= rupiah($r['biaya']) ?></td>
                    <td><?= e($r['catatan'] ?: '-') ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require 'includes/footer.php'; ?>
