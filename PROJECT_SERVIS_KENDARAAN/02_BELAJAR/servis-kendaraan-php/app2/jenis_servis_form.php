<?php
require 'config.php';
wajib_login();

$id_user = $_SESSION['id_user'];
$id      = (int) ($_GET['id'] ?? 0);
$errors  = [];

$data = ['nama_servis' => '', 'keterangan' => ''];

if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM jenis_servis WHERE id_jenis = ? AND id_user = ?');
    $stmt->execute([$id, $id_user]);
    $data = $stmt->fetch();

    if (!$data) {
        set_flash('danger', 'Jenis servis tidak ditemukan.');
        redirect('jenis_servis.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'nama_servis' => trim($_POST['nama_servis'] ?? ''),
        'keterangan'  => trim($_POST['keterangan'] ?? ''),
    ];

    if (!csrf_valid()) {
        $errors[] = 'Permintaan tidak valid.';
    }
    if ($data['nama_servis'] === '' || $data['keterangan'] === '') {
        $errors[] = 'Nama servis dan keterangan wajib diisi.';
    }
    if (strlen($data['nama_servis']) > 100 || strlen($data['keterangan']) > 150) {
        $errors[] = 'Nama maksimal 100 karakter dan keterangan maksimal 150 karakter.';
    }

    if (!$errors) {
        try {
            if ($id) {
                $stmt = $pdo->prepare('UPDATE jenis_servis SET nama_servis=?, keterangan=?
                                       WHERE id_jenis=? AND id_user=?');
                $stmt->execute([$data['nama_servis'], $data['keterangan'], $id, $id_user]);
                set_flash('success', 'Jenis servis berhasil diperbarui!');
            } else {
                $stmt = $pdo->prepare('INSERT INTO jenis_servis (nama_servis, keterangan, id_user)
                                       VALUES (?,?,?)');
                $stmt->execute([$data['nama_servis'], $data['keterangan'], $id_user]);
                set_flash('success', 'Jenis servis berhasil ditambahkan!');
            }
            redirect('jenis_servis.php');
        } catch (PDOException $e) {
            $errors[] = $e->getCode() == '23000'
                ? 'Jenis servis tersebut sudah terdaftar.'
                : 'Gagal menyimpan data.';
        }
    }
}

$judul = $id ? 'Edit Jenis Servis' : 'Tambah Jenis Servis';
$menu  = 'jenis';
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
                <label for="nama_servis">Nama Jenis Servis *</label>
                <input type="text" id="nama_servis" name="nama_servis" maxlength="100"
                       value="<?= e($data['nama_servis']) ?>" placeholder="Contoh: Ganti Oli" required>
            </div>
            <div class="form-group">
                <label for="keterangan">Keterangan *</label>
                <input type="text" id="keterangan" name="keterangan" maxlength="150"
                       value="<?= e($data['keterangan']) ?>" placeholder="Keterangan jenis servis" required>
            </div>
        </div>

        <div class="form-actions">
            <button type="submit" class="save-button">Simpan</button>
            <a href="jenis_servis.php" class="cancel-button">Batal</a>
        </div>
    </form>
</section>

<?php require 'includes/footer.php'; ?>
