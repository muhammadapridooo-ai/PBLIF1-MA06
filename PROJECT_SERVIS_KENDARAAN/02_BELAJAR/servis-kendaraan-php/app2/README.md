# Aplikasi Pencatatan Servis Kendaraan Pribadi (PHP + MySQL)

PHP native (tanpa framework) + MySQL. JavaScript hanya satu file kecil (`js/app.js`)
untuk dialog konfirmasi hapus/logout.

## Cara menjalankan
1. Salin folder ini ke `htdocs` (XAMPP) / `www` (Laragon). Butuh PHP 7.4+.
2. phpMyAdmin → Import `database.sql`, lalu Import `data_contoh.sql` (data uji 24 servis).
3. Sesuaikan user/password MySQL di `config.php` bila perlu.
4. Letakkan logo di `assets/logo.jpg`.
5. Buka `http://localhost/<nama-folder>/` — login: **demo / demo123** (atau registrasi akun baru).

## Struktur file
| File | Fungsi |
|------|--------|
| `config.php` | Koneksi database + fungsi bantu |
| `includes/header.php`, `footer.php` | Kerangka halaman (header, sidebar) |
| `index.php`, `registrasi.php`, `logout.php` | Autentikasi |
| `dashboard.php` | Ringkasan |
| `kendaraan.php`, `kendaraan_form.php` | CRUD kendaraan + pencarian |
| `jenis_servis.php`, `jenis_servis_form.php` | CRUD jenis servis + pencarian |
| `servis.php`, `servis_form.php` | CRUD riwayat servis + filter |
| `laporan.php` | Rekap biaya per periode / kendaraan / jenis |
| `database.sql`, `data_contoh.sql` | Skema dan data uji |

## Pola yang dipakai di setiap halaman
`cek login → proses POST (simpan/hapus) → ambil data dengan SELECT → tampilkan HTML`
