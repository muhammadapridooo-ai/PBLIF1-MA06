<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];
$id      = (int) ($_GET['id'] ?? 0);   // 0 = tambah, > 0 = edit
$errors  = [];

$data = ['no_polisi' => '', 'merk' => '', 'tipe' => '', 'tahun' => '', 'kilometer' => ''];

// Mode edit: ambil data lama dari database
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM kendaraan WHERE id_kendaraan = ? AND id_user = ?');
    $stmt->execute([$id, $id_user]);
    $data = $stmt->fetch();

    if (!$data) {
        set_flash('danger', 'Data kendaraan tidak ditemukan.');
        redirect('kendaraan.php');
    }
}

// ---------- SIMPAN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'no_polisi' => strtoupper(trim($_POST['no_polisi'] ?? '')),
        'merk'      => trim($_POST['merk'] ?? ''),
        'tipe'      => trim($_POST['tipe'] ?? ''),
        'tahun'     => trim($_POST['tahun'] ?? ''),
        'kilometer' => trim($_POST['kilometer'] ?? ''),
    ];

    // Validasi
    if (!csrf_valid()) {
        $errors[] = 'Permintaan tidak valid.';
    }
    if ($data['no_polisi'] === '' || $data['merk'] === '' || $data['tipe'] === '') {
        $errors[] = 'No. polisi, merk, dan tipe wajib diisi.';
    }
    if (strlen($data['no_polisi']) > 15) {
        $errors[] = 'No. polisi maksimal 15 karakter.';
    }
    if (!preg_match('/^\d{4}$/', $data['tahun']) || $data['tahun'] < 1900 || $data['tahun'] > 2100) {
        $errors[] = 'Tahun harus berupa 4 angka yang valid.';
    }
    if (!ctype_digit($data['kilometer'])) {
        $errors[] = 'Kilometer harus berupa angka 0 atau lebih.';
    }

    if (!$errors) {
        try {
            if ($id) {
                $sql = 'UPDATE kendaraan SET no_polisi=?, merk=?, tipe=?, tahun=?, kilometer=?
                        WHERE id_kendaraan=? AND id_user=?';
                $params = [$data['no_polisi'], $data['merk'], $data['tipe'], $data['tahun'],
                           $data['kilometer'], $id, $id_user];
                $pesan = 'Data kendaraan berhasil diperbarui!';
            } else {
                $sql = 'INSERT INTO kendaraan (no_polisi, merk, tipe, tahun, kilometer, id_user)
                        VALUES (?,?,?,?,?,?)';
                $params = [$data['no_polisi'], $data['merk'], $data['tipe'], $data['tahun'],
                           $data['kilometer'], $id_user];
                $pesan = 'Data kendaraan berhasil ditambahkan!';
            }
            $pdo->prepare($sql)->execute($params);

            set_flash('success', $pesan);
            redirect('kendaraan.php');
        } catch (PDOException $e) {
            // Kode 23000 = pelanggaran UNIQUE (no. polisi kembar)
            $errors[] = $e->getCode() == '23000'
                ? 'Nomor polisi tersebut sudah terdaftar.'
                : 'Gagal menyimpan data.';
        }
    }
}

$judul = $id ? 'Edit Kendaraan' : 'Tambah Kendaraan';
$menu  = 'kendaraan';
$css   = ['dashboard.css', 'form.css'];
require 'includes/header.php';
?>

<section class="form-section">
    <h2><?= $judul ?></h2>

    <?php foreach ($errors as $err): ?>
        <p class="alert alert-danger"><?= e($err) ?></p>
    <?php endforeach; ?>

    <form method="post">
        <?= csrf_field() ?>

        <div class="form-grid">
            <div class="form-group">
                <label for="no_polisi">Nomor Polisi *</label>
                <input type="text" id="no_polisi" name="no_polisi" maxlength="15"
                       value="<?= e($data['no_polisi']) ?>" placeholder="Contoh: BP 1234 AB" required>
            </div>
            <div class="form-group">
                <label for="merk">Merk *</label>
                <input type="text" id="merk" name="merk" maxlength="50"
                       value="<?= e($data['merk']) ?>" placeholder="Contoh: Toyota" required>
            </div>
            <div class="form-group">
                <label for="tipe">Tipe *</label>
                <input type="text" id="tipe" name="tipe" maxlength="50"
                       value="<?= e($data['tipe']) ?>" placeholder="Contoh: Avanza" required>
            </div>
            <div class="form-group">
                <label for="tahun">Tahun *</label>
                <input type="number" id="tahun" name="tahun" min="1900" max="2100"
                       value="<?= e($data['tahun']) ?>" placeholder="Contoh: 2022" required>
            </div>
            <div class="form-group">
                <label for="kilometer">Kilometer *</label>
                <input type="number" id="kilometer" name="kilometer" min="0"
                       value="<?= e($data['kilometer']) ?>" placeholder="Contoh: 15000" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="save-button">Simpan</button>
            <a href="kendaraan.php" class="cancel-button">Batal</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
