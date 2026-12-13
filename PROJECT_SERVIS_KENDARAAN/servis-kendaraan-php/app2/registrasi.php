<?php
require 'config.php';

$error    = '';
$nama     = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama      = trim($_POST['nama'] ?? '');
    $username  = trim($_POST['username'] ?? '');
    $password  = $_POST['password'] ?? '';
    $konfirmasi = $_POST['konfirmasi'] ?? '';

    if (!csrf_valid()) {
        $error = 'Permintaan tidak valid.';
    } elseif ($nama === '' || $username === '' || $password === '') {
        $error = 'Semua kolom wajib diisi!';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter!';
    } elseif ($password !== $konfirmasi) {
        $error = 'Konfirmasi password tidak sama!';
    } else {
        $stmt = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
        $stmt->execute([$username]);

        if ($stmt->fetch()) {
            $error = 'Username sudah digunakan!';
        } else {
            // Password disimpan dalam bentuk hash, bukan teks asli
            $stmt = $pdo->prepare('INSERT INTO users (nama, username, password) VALUES (?, ?, ?)');
            $stmt->execute([$nama, $username, password_hash($password, PASSWORD_DEFAULT)]);

            set_flash('success', 'Registrasi berhasil! Silakan login.');
            redirect('index.php');
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi - Aplikasi Servis Kendaraan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-card">

            <img src="assets/logo.jpg" alt="Logo Aplikasi" class="logo">
            <h1>Aplikasi Pencatatan Servis Kendaraan Pribadi</h1>

            <h2>Registrasi</h2>
            <p class="subtitle">Buat akun baru untuk mulai mencatat servis kendaraan Anda.</p>

            <?php if ($error): ?>
                <p class="error-message"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="nama">Nama Lengkap *</label>
                    <input type="text" id="nama" name="nama" value="<?= e($nama) ?>"
                           placeholder="Masukkan nama lengkap Anda" required>
                </div>

                <div class="form-group">
                    <label for="username">Username *</label>
                    <input type="text" id="username" name="username" value="<?= e($username) ?>"
                           placeholder="Masukkan username" required>
                </div>

                <div class="form-group">
                    <label for="password">Password *</label>
                    <input type="password" id="password" name="password"
                           placeholder="Minimal 6 karakter" required>
                </div>

                <div class="form-group">
                    <label for="konfirmasi">Konfirmasi Password *</label>
                    <input type="password" id="konfirmasi" name="konfirmasi"
                           placeholder="Masukkan kembali password" required>
                </div>

                <div class="terms-group">
                    <input type="checkbox" id="terms" required>
                    <label for="terms">Saya setuju dengan Syarat dan Ketentuan yang berlaku.</label>
                </div>

                <button type="submit">Daftar</button>
            </form>

            <p class="auth-link">
                Sudah punya akun? <a href="index.php">Login</a>
            </p>

        </section>
    </main>
</body>
</html>
