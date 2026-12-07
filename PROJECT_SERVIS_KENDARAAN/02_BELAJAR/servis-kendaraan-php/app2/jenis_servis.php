<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];

// ---------- HAPUS ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        set_flash('danger', 'Permintaan tidak valid.');
    } else {
        try {
            $stmt = $pdo->prepare('DELETE FROM jenis_servis WHERE id_jenis = ? AND id_user = ?');
            $stmt->execute([(int) $_POST['id'], $id_user]);
            set_flash('success', 'Jenis servis berhasil dihapus!');
        } catch (PDOException $e) {
            set_flash('danger', 'Jenis servis tidak dapat dihapus karena masih digunakan dalam riwayat servis.');
        }
    }
    redirect('jenis_servis.php');
}

// ---------- TAMPIL + CARI (sekaligus menghitung pemakaian tiap jenis) ----------
$q      = trim($_GET['q'] ?? '');
$sql    = "SELECT j.*, COUNT(s.id_servis) AS dipakai
           FROM jenis_servis j
           LEFT JOIN servis s ON s.id_jenis = j.id_jenis
           WHERE j.id_user = ?";
$params = [$id_user];

if ($q !== '') {
    $sql .= " AND (j.nama_servis LIKE ? OR j.keterangan LIKE ?)";
    array_push($params, "%$q%", "%$q%");
}

$stmt = $pdo->prepare($sql . " GROUP BY j.id_jenis ORDER BY j.id_jenis");
$stmt->execute($params);
$jenis = $stmt->fetchAll();

$judul = 'Jenis Servis';
$menu  = 'jenis';
require 'includes/header.php';
?>

<section class="table-section">
    <div class="section-heading">
        <h2>Daftar Jenis Servis</h2>
        <a href="jenis_servis_form.php" class="add-button">+ Tambah Jenis Servis</a>
    </div>

    <form method="get" class="filter-group">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau keterangan...">
        <button type="submit" class="save-button">Cari</button>
        <a href="jenis_servis.php" class="cancel-button">Reset</a>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr><th>No</th><th>Nama Servis</th><th>Keterangan</th><th>Dipakai</th><th>Aksi</th></tr>
            </thead>
            <tbody>
            <?php if (!$jenis): ?>
                <tr><td colspan="5">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($jenis as $i => $j): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($j['nama_servis']) ?></td>
                    <td><?= e($j['keterangan']) ?></td>
                    <td><?= $j['dipakai'] ?>x</td>
                    <td class="action-buttons">
                        <a href="jenis_servis_form.php?id=<?= $j['id_jenis'] ?>"
                           class="edit-button" title="Edit">✎</a>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $j['id_jenis'] ?>">
                            <button type="submit" class="delete-button" title="Hapus"
                                    data-confirm="Hapus jenis servis <?= e($j['nama_servis']) ?>?">✕</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
