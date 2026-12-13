<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];

// ---------- HAPUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Permintaan tidak valid.');
    } else {
        $stmt = $pdo->prepare('DELETE FROM servis WHERE id_servis = ? AND id_user = ?');
        $stmt->execute([(int) $_POST['id'], $id_user]);
        set_flash('success', 'Data servis berhasil dihapus!');
    }
    redirect('servis.php');
}

// ---------- FILTER (semua kondisi digabung ke satu query) ----------
$q      = trim($_GET['q'] ?? '');
$kend   = (int) ($_GET['kendaraan'] ?? 0);
$jenis  = (int) ($_GET['jenis'] ?? 0);
$dari   = $_GET['dari'] ?? '';
$sampai = $_GET['sampai'] ?? '';

$where  = ['s.id_user = ?'];
$params = [$id_user];

if ($q !== '') {
        $where[] = '(s.bengkel LIKE ? OR k.no_polisi LIKE ? OR k.merk LIKE ? OR k.tipe LIKE ? OR j.nama_servis LIKE ? OR s.catatan LIKE ?)';
    array_push($params, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%", "%$q%");
}
if ($kend) {
    $where[]  = 's.id_kendaraan = ?';
    $params[] = $kend;
}
if ($jenis) {
    $where[]  = 's.id_jenis = ?';
    $params[] = $jenis;
}
if (tanggal_valid($dari)) {
    $where[]  = 's.tanggal >= ?';
    $params[] = $dari;
}
if (tanggal_valid($sampai)) {
    $where[]  = 's.tanggal <= ?';
    $params[] = $sampai;
}

$stmt = $pdo->prepare(
    "SELECT s.*, k.no_polisi, k.merk, k.tipe, j.nama_servis
     FROM servis s
     JOIN kendaraan k    ON k.id_kendaraan = s.id_kendaraan
     JOIN jenis_servis j ON j.id_jenis = s.id_jenis
     WHERE " . implode(' AND ', $where) . "
     ORDER BY s.tanggal DESC, s.id_servis DESC"
);
$stmt->execute($params);
$riwayat = $stmt->fetchAll();
$total   = array_sum(array_column($riwayat, 'biaya'));

// Isi pilihan dropdown filter
$stmt = $pdo->prepare('SELECT id_kendaraan, no_polisi FROM kendaraan WHERE id_user = ? ORDER BY no_polisi');
$stmt->execute([$id_user]);
$daftar_kendaraan = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT id_jenis, nama_servis FROM jenis_servis WHERE id_user = ? ORDER BY nama_servis');
$stmt->execute([$id_user]);
$daftar_jenis = $stmt->fetchAll();

$judul = 'Riwayat Servis';
$menu  = 'servis';
require 'includes/header.php';
?>

<section class="table-section">
    <div class="section-heading">
        <h2>Daftar Riwayat Servis</h2>
        <a href="servis_form.php" class="add-button">+ Tambah Data</a>
    </div>

    <div class="filter-container">
        <h3>Filter Riwayat Servis</h3>
        <form method="get" class="filter-group">
            <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari bengkel / kendaraan / catatan...">

            <select name="kendaraan">
                <option value="">Semua Kendaraan</option>
                <?php foreach ($daftar_kendaraan as $k): ?>
                    <option value="<?= $k['id_kendaraan'] ?>" <?= $kend == $k['id_kendaraan'] ? 'selected' : '' ?>>
                        <?= e($k['no_polisi']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <select name="jenis">
                <option value="">Semua Jenis Servis</option>
                <?php foreach ($daftar_jenis as $j): ?>
                    <option value="<?= $j['id_jenis'] ?>" <?= $jenis == $j['id_jenis'] ? 'selected' : '' ?>>
                        <?= e($j['nama_servis']) ?>
                    </option>
                <?php endforeach; ?>
            </select>

            <label for="dari">Dari tanggal:</label>
            <input type="date" id="dari" name="dari" value="<?= e($dari) ?>">

            <label for="sampai">Sampai tanggal:</label>
            <input type="date" id="sampai" name="sampai" value="<?= e($sampai) ?>">

            <button type="submit" class="save-button">Cari</button>
            <a href="servis.php" class="cancel-button">Reset Filter</a>
        </form>
    </div>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th><th>Tanggal</th><th>Kendaraan</th><th>Km</th>
                    <th>Jenis Servis</th><th>Bengkel</th><th>Biaya</th><th>Catatan</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$riwayat): ?>
                <tr><td colspan="9">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($riwayat as $i => $s): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= tanggal($s['tanggal']) ?></td>
                    <td><?= e($s['no_polisi']) ?><br><small><?= e($s['merk'] . ' ' . $s['tipe']) ?></small></td>
                    <td><?= number_format($s['kilometer'], 0, ',', '.') ?></td>
                    <td><?= e($s['nama_servis']) ?></td>
                    <td><?= e($s['bengkel']) ?></td>
                    <td><?= rupiah($s['biaya']) ?></td>
                    <td><?= e($s['catatan'] ?: '-') ?></td>
                    <td class="action-buttons">
                        <a href="servis_form.php?id=<?= $s['id_servis'] ?>"
                           class="edit-button" title="Edit">✎</a>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $s['id_servis'] ?>">
                            <button type="submit" class="delete-button" title="Hapus"
                                    data-confirm="Hapus data servis ini?">✕</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <?php if ($riwayat): ?>
            <tfoot>
                <tr>
                    <th colspan="6">Total biaya (<?= count($riwayat) ?> servis)</th>
                    <th colspan="3"><?= rupiah($total) ?></th>
                </tr>
            </tfoot>
            <?php endif; ?>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
