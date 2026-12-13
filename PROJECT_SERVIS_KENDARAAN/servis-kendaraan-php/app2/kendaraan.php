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
            $stmt = $pdo->prepare('DELETE FROM kendaraan WHERE id_kendaraan = ? AND id_user = ?');
            $stmt->execute([(int) $_POST['id'], $id_user]);
            set_flash('success', 'Data kendaraan berhasil dihapus!');
        } catch (PDOException $e) {
            // Gagal karena foreign key: kendaraan masih dipakai di tabel servis
            set_flash('danger', 'Kendaraan tidak dapat dihapus karena masih memiliki riwayat servis.');
        }
    }
    redirect('kendaraan.php');
}

// ---------- TAMPIL + CARI ----------
$q         = trim($_GET['q'] ?? '');
$kendaraan = daftar_kendaraan($pdo, $id_user, $q);

$judul = 'Kendaraan';
$menu  = 'kendaraan';
require 'includes/header.php';
?>

<section class="table-section">
    <div class="section-heading">
        <h2>Daftar Kendaraan</h2>
        <a href="kendaraan_form.php" class="add-button">+ Tambah Kendaraan</a>
    </div>

    <form method="get" class="filter-group">
        <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari no. polisi, merk, atau tipe...">
        <button type="submit" class="save-button">Cari</button>
        <a href="kendaraan.php" class="cancel-button">Reset</a>
    </form>

    <div class="table-wrapper">
        <table>
            <thead>
                <tr>
                    <th>No</th><th>No Polisi</th><th>Merk</th><th>Tipe</th><th>Tahun</th>
                    <th>Kilometer</th><th>Servis Terakhir</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php if (!$kendaraan): ?>
                <tr><td colspan="8">Data tidak ditemukan.</td></tr>
            <?php endif; ?>
            <?php foreach ($kendaraan as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= e($k['no_polisi']) ?></td>
                    <td><?= e($k['merk']) ?></td>
                    <td><?= e($k['tipe']) ?></td>
                    <td><?= e($k['tahun']) ?></td>
                    <td><?= number_format($k['km_terakhir'] ?? $k['kilometer'], 0, ',', '.') ?> km</td>
                    <td><?= $k['tgl_terakhir']
                            ? e($k['servis_terakhir']) . ' – ' . tanggal($k['tgl_terakhir'])
                            : '-' ?></td>
                    <td class="action-buttons">
                        <a href="kendaraan_form.php?id=<?= $k['id_kendaraan'] ?>"
                           class="edit-button" title="Edit">✎</a>
                        <form method="post">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= $k['id_kendaraan'] ?>">
                            <button type="submit" class="delete-button" title="Hapus"
                                    data-confirm="Hapus kendaraan <?= e($k['no_polisi']) ?>?">✕</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require 'includes/footer.php'; ?>
