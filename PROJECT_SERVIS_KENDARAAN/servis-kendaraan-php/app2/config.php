<?php
// ============================================================
// config.php - koneksi database + fungsi bantu (dipakai semua halaman)
// ============================================================
session_start();

// Pengaturan database (sesuaikan dengan MySQL Anda)
$host   = 'localhost';
$dbname = 'servis_kendaraan';
$dbuser = 'root';
$dbpass = '';

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
        $dbuser,
        $dbpass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Koneksi database gagal. Periksa pengaturan di config.php.');
}

// Menampilkan teks dengan aman (mencegah XSS)
function e($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// Format angka menjadi Rupiah, contoh: Rp 85.000
function rupiah($angka)
{
    return 'Rp ' . number_format((float) $angka, 0, ',', '.');
}

// Format tanggal 2026-12-07 menjadi 07/12/2026
function tanggal($tgl)
{
    return $tgl ? date('d/m/Y', strtotime($tgl)) : '-';
}

// Nama bulan Indonesia untuk laporan, contoh: "2026-12" menjadi "Desember 2026"
function nama_periode($periode)
{
    $bulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
              'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    [$tahun, $bln] = explode('-', $periode);
    return $bulan[(int) $bln] . ' ' . $tahun;
}

// Memeriksa format tanggal YYYY-MM-DD
function tanggal_valid($tgl)
{
    $d = DateTime::createFromFormat('Y-m-d', $tgl);
    return $d && $d->format('Y-m-d') === $tgl;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

// Halaman wajib login: jika belum login, kembali ke halaman login
function wajib_login()
{
    if (empty($_SESSION['id_user'])) {
        redirect('index.php');
    }
}

// ---------- Notifikasi berhasil / gagal ----------
function set_flash($jenis, $pesan)
{
    $_SESSION['flash'] = [$jenis, $pesan];
}

function tampil_flash()
{
    if (!empty($_SESSION['flash'])) {
        [$jenis, $pesan] = $_SESSION['flash'];
        unset($_SESSION['flash']);
        echo '<p class="alert alert-' . e($jenis) . '">' . e($pesan) . '</p>';
    }
}

// ---------- Token CSRF untuk setiap form POST ----------
function csrf_field()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function csrf_valid()
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

// ---------- Query yang dipakai di dua halaman ----------
// Daftar kendaraan + servis terakhir masing-masing (FR-05).
// $q = kata kunci pencarian (kosong = tampilkan semua)
function daftar_kendaraan($pdo, $id_user, $q = '')
{
    $sql = "SELECT k.*, s.tanggal AS tgl_terakhir, s.kilometer AS km_terakhir,
                   j.nama_servis AS servis_terakhir
            FROM kendaraan k
            LEFT JOIN servis s ON s.id_servis = (
                SELECT s2.id_servis FROM servis s2
                WHERE s2.id_kendaraan = k.id_kendaraan
                ORDER BY s2.tanggal DESC, s2.id_servis DESC LIMIT 1)
            LEFT JOIN jenis_servis j ON j.id_jenis = s.id_jenis
            WHERE k.id_user = ?";
    $params = [$id_user];

    if ($q !== '') {
        $sql .= " AND (k.no_polisi LIKE ? OR k.merk LIKE ? OR k.tipe LIKE ?)";
        $like = "%$q%";
        array_push($params, $like, $like, $like);
    }

    $stmt = $pdo->prepare($sql . " ORDER BY k.id_kendaraan");
    $stmt->execute($params);
    return $stmt->fetchAll();
}
