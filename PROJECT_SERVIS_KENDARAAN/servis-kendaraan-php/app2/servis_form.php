<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];
$id      = (int) ($_GET['id'] ?? 0);
$errors  = [];

$data = [
    'id_kendaraan' => '', 'id_jenis' => '', 'tanggal' => date('Y-m-d'),
    'kilometer' => '', 'bengkel' => '', 'biaya' => '', 'catatan' => '',
];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM servis WHERE id_servis = ? AND id_user = ?');
    $stmt->execute([$id, $id_user]);
    $data = $stmt->fetch();

    if (!$data) {
        set_flash('danger', 'Data servis tidak ditemukan.');
        redirect('servis.php');
    }
    $data['biaya'] = (float) $data['biaya'];   // 85000.00 -> 85000
}

// Pilihan dropdown (diambil dari database)
$stmt = $pdo->prepare('SELECT id_kendaraan, no_polisi, merk, tipe FROM kendaraan WHERE id_user = ? ORDER BY no_polisi');
$stmt->execute([$id_user]);
$daftar_kendaraan = $stmt->fetchAll();

$stmt = $pdo->prepare('SELECT id_jenis, nama_servis FROM jenis_servis WHERE id_user = ? ORDER BY nama_servis');
$stmt->execute([$id_user]);
$daftar_jenis = $stmt->fetchAll();

// Memastikan id yang dipilih benar-benar milik pengguna ini
function milik_user($pdo, $tabel, $kolom, $nilai, $id_user)
{
    $stmt = $pdo->prepare("SELECT 1 FROM $tabel WHERE $kolom = ? AND id_user = ?");
    $stmt->execute([$nilai, $id_user]);
    return (bool) $stmt->fetch();
}

// ---------- SIMPAN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'id_kendaraan' => (int) ($_POST['id_kendaraan'] ?? 0),
        'id_jenis'     => (int) ($_POST['id_jenis'] ?? 0),
        'tanggal'      => $_POST['tanggal'] ?? '',
        'kilometer'    => trim($_POST['kilometer'] ?? ''),
        'bengkel'      => trim($_POST['bengkel'] ?? ''),
        'biaya'        => trim($_POST['biaya'] ?? ''),
        'catatan'      => trim($_POST['catatan'] ?? ''),
    ];

    if (!csrf_valid()) {
        $errors[] = 'Permintaan tidak valid.';
    }
    if (!milik_user($pdo, 'kendaraan', 'id_kendaraan', $data['id_kendaraan'], $id_user)) {
        $errors[] = 'Silakan pilih kendaraan.';
    }
    if (!milik_user($pdo, 'jenis_servis', 'id_jenis', $data['id_jenis'], $id_user)) {
        $errors[] = 'Silakan pilih jenis servis.';
    }
    if (!tanggal_valid($data['tanggal'])) {
        $errors[] = 'Tanggal tidak valid.';
    }
    if (!ctype_digit($data['kilometer'])) {
        $errors[] = 'Kilometer harus berupa angka 0 atau lebih.';
    }
    if ($data['bengkel'] === '' || strlen($data['bengkel']) > 100) {
        $errors[] = 'Nama bengkel wajib diisi (maksimal 100 karakter).';
    }
    if (!is_numeric($data['biaya']) || $data['biaya'] < 0) {
        $errors[] = 'Biaya harus berupa angka 0 atau lebih.';
    }
    if ($data['catatan'] === '') {
        $errors[] = 'Catatan wajib diisi.';
    }
    if (!$errors) {
        $catatan = $data['catatan'] === '' ? null : $data['catatan'];

        if ($id) {
            $sql = 'UPDATE servis SET id_kendaraan=?, id_jenis=?, tanggal=?, kilometer=?,
                                      bengkel=?, biaya=?, catatan=?
                    WHERE id_servis=? AND id_user=?';
            $params = [$data['id_kendaraan'], $data['id_jenis'], $data['tanggal'], $data['kilometer'],
                       $data['bengkel'], $data['biaya'], $catatan, $id, $id_user];
            $pesan = 'Data servis berhasil diperbarui!';
        } else {
            $sql = 'INSERT INTO servis (id_kendaraan, id_jenis, tanggal, kilometer, bengkel, biaya, catatan, id_user)
                    VALUES (?,?,?,?,?,?,?,?)';
            $params = [$data['id_kendaraan'], $data['id_jenis'], $data['tanggal'], $data['kilometer'],
                       $data['bengkel'], $data['biaya'], $catatan, $id_user];
            $pesan = 'Data servis berhasil disimpan!';
        }

        try {
            $pdo->prepare($sql)->execute($params);
            set_flash('success', $pesan);
            redirect('servis.php');
        } catch (PDOException $e) {
            $errors[] = 'Gagal menyimpan data.';
        }
    }
}

$judul = $id ? 'Edit Riwayat Servis' : 'Tambah Riwayat Servis';
$menu  = 'servis';
$css   = ['dashboard.css', 'form.css'];
require 'includes/header.php';
?>

<section class="form-section">
    <h2><?= $judul ?></h2>

    <?php if (!$daftar_kendaraan || !$daftar_jenis): ?>
        <p class="alert alert-danger">
            Daftarkan minimal satu <a href="kendaraan_form.php">kendaraan</a> dan satu
            <a href="jenis_servis_form.php">jenis servis</a> terlebih dahulu.
        </p>
    <?php endif; ?>

    <?php foreach ($errors as $err): ?>
        <p class="alert alert-danger"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="id_kendaraan">Kendaraan *</label>
                <select id="id_kendaraan" name="id_kendaraan" required>
                    <option value="">-- Pilih kendaraan --</option>
                    <?php foreach ($daftar_kendaraan as $k): ?>
                        <option value="<?= $k['id_kendaraan'] ?>"
                            <?= $data['id_kendaraan'] == $k['id_kendaraan'] ? 'selected' : '' ?>>
                            <?= e($k['no_polisi'] . ' – ' . $k['merk'] . ' ' . $k['tipe']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="tanggal">Tanggal *</label>
                <input type="date" id="tanggal" name="tanggal" value="<?= e($data['tanggal']) ?>" required>
            </div>

            <div class="form-group">
                <label for="kilometer">Kilometer *</label>
                <input type="number" id="kilometer" name="kilometer" min="0"
                       value="<?= e($data['kilometer']) ?>" placeholder="Contoh: 24500" required>
            </div>

            <div class="form-group">
                <label for="id_jenis">Jenis Servis *</label>
                <select id="id_jenis" name="id_jenis" required>
                    <option value="">-- Pilih jenis servis --</option>
                    <?php foreach ($daftar_jenis as $j): ?>
                        <option value="<?= $j['id_jenis'] ?>"
                            <?= $data['id_jenis'] == $j['id_jenis'] ? 'selected' : '' ?>>
                            <?= e($j['nama_servis']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="bengkel">Bengkel *</label>
                <input type="text" id="bengkel" name="bengkel" maxlength="100"
                       value="<?= e($data['bengkel']) ?>" placeholder="Nama bengkel" required>
            </div>

            <div class="form-group">
                <label for="biaya">Biaya (Rp) *</label>
                <input type="number" id="biaya" name="biaya" min="0" step="any"
                       value="<?= e($data['biaya']) ?>" placeholder="Contoh: 85000" required>
            </div>

            <div class="form-group full-width">
                <label for="catatan">Catatan *</label>
                <textarea id="catatan" name="catatan" rows="4"
                          placeholder="Masukkan catatan tambahan..." required><?= e($data['catatan']) ?></textarea>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="save-button">Simpan</button>
            <a href="servis.php" class="cancel-button">Batal</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
