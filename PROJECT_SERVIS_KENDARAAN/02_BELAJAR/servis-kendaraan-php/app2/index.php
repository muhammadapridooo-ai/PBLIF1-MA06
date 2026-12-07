<?php
require 'config.php';

// Jika sudah login, langsung ke dashboard
if (!empty($_SESSION['id_user'])) {
    redirect('dashboard.php');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // password_verify membandingkan password dengan hash di database
    if (csrf_valid() && $user && password_verify($password, $user['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_user'] = $user['id_user'];
        $_SESSION['nama']    = $user['nama'];
        redirect('dashboard.php');
    }

    $error = 'Username atau password salah';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Aplikasi Servis Kendaraan</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main class="auth-container">
        <section class="auth-card">

            <img src="assets/logo.jpg" alt="Logo Aplikasi" class="logo">
            <h1>Aplikasi Pencatatan Servis Kendaraan Pribadi</h1>

            <h2>Login</h2>
            <p class="subtitle">Masuk untuk mengakses akun Anda</p>

            <?php tampil_flash(); ?>
            <?php if ($error): ?>
                <p class="error-message"><?= e($error) ?></p>
            <?php endif; ?>

            <form method="post">
                <?= csrf_field() ?>

                <div class="form-group">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           placeholder="Masukkan username Anda" required>
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <input type="password" id="password" name="password"
                           placeholder="Masukkan password Anda" required>
                </div>

                <button type="submit">Masuk</button>
            </form>

            <p class="auth-link">
                Belum punya akun? <a href="registrasi.php">Registrasi</a>
            </p>

        </section>
    </main>
</body>
</html>
