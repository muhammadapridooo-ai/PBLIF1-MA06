-- Struktur database Aplikasi Pencatatan Servis Kendaraan Pribadi
CREATE DATABASE IF NOT EXISTS servis_kendaraan
    CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE servis_kendaraan;

-- Akun pengguna (registrasi & login)
CREATE TABLE users (
    id_user  INT AUTO_INCREMENT PRIMARY KEY,
    nama     VARCHAR(100) NOT NULL,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Data kendaraan
CREATE TABLE kendaraan (
    id_kendaraan INT AUTO_INCREMENT PRIMARY KEY,
    id_user      INT NOT NULL,
    no_polisi    VARCHAR(15) NOT NULL,
    merk         VARCHAR(50) NOT NULL,
    tipe         VARCHAR(50) NOT NULL,
    tahun        YEAR NOT NULL,
    kilometer    INT NOT NULL DEFAULT 0,
    UNIQUE (id_user, no_polisi),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Master jenis servis
CREATE TABLE jenis_servis (
    id_jenis    INT AUTO_INCREMENT PRIMARY KEY,
    id_user     INT NOT NULL,
    nama_servis VARCHAR(100) NOT NULL,
    keterangan  VARCHAR(150) NOT NULL,
    UNIQUE (id_user, nama_servis),
    FOREIGN KEY (id_user) REFERENCES users(id_user) ON DELETE CASCADE
) ENGINE=InnoDB;

-- Riwayat servis (transaksi).
-- RESTRICT: kendaraan / jenis servis yang masih dipakai tidak bisa dihapus.
CREATE TABLE servis (
    id_servis    INT AUTO_INCREMENT PRIMARY KEY,
    id_user      INT NOT NULL,
    id_kendaraan INT NOT NULL,
    id_jenis     INT NOT NULL,
    tanggal      DATE NOT NULL,
    kilometer    INT NOT NULL,
    bengkel      VARCHAR(100) NOT NULL,
    biaya        DECIMAL(12,2) NOT NULL,
    catatan      TEXT NULL,
    FOREIGN KEY (id_user)      REFERENCES users(id_user)             ON DELETE CASCADE,
    FOREIGN KEY (id_kendaraan) REFERENCES kendaraan(id_kendaraan)    ON DELETE RESTRICT,
    FOREIGN KEY (id_jenis)     REFERENCES jenis_servis(id_jenis)     ON DELETE RESTRICT
) ENGINE=InnoDB;
