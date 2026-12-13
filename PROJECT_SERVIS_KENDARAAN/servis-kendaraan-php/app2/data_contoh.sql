-- Data contoh: akun demo (username: demo / password: demo123), 3 kendaraan, 8 jenis servis, 24 riwayat servis
USE servis_kendaraan;

INSERT INTO users (id_user, nama, username, password) VALUES
(1, 'Pengguna Demo', 'demo', '$6$Dem0SaLt12345678$SX1o7sIL2GMdSahoBlONORxCB6vwRUGSTcE7SQDQ3bYgJ4xjTrMw/dTjeNTA7lcoM4FW7OK1NQRaXlET1Sjkz0');

INSERT INTO kendaraan (id_kendaraan, id_user, no_polisi, merk, tipe, tahun, kilometer) VALUES
(1, 1, 'BP 1234 AB', 'Honda', 'Vario 150', 2021, 24500),
(2, 1, 'BP 5678 CD', 'Toyota', 'Avanza', 2019, 68200),
(3, 1, 'BP 9012 EF', 'Yamaha', 'NMAX', 2022, 15300);

INSERT INTO jenis_servis (id_jenis, id_user, nama_servis, keterangan) VALUES
(1, 1, 'Ganti Oli', 'Penggantian oli mesin'),
(2, 1, 'Servis Berkala', 'Pemeriksaan rutin sesuai jadwal pabrikan'),
(3, 1, 'Ganti Ban', 'Penggantian ban depan / belakang'),
(4, 1, 'Tune Up', 'Penyetelan mesin dan pembersihan karburator / injektor'),
(5, 1, 'Ganti Aki', 'Penggantian aki / baterai'),
(6, 1, 'Ganti Kampas Rem', 'Penggantian kampas rem depan / belakang'),
(7, 1, 'Ganti Filter Udara', 'Penggantian filter udara'),
(8, 1, 'Cuci dan Pelumasan', 'Pencucian dan pelumasan rantai / sasis');

INSERT INTO servis (id_servis, id_user, id_kendaraan, id_jenis, tanggal, kilometer, bengkel, biaya, catatan) VALUES
(1, 1, 1, 1, '2026-01-22', 19908, 'Bengkel Putra Mandiri', 51000.00, NULL),
(2, 1, 2, 1, '2026-01-31', 60748, 'Bengkel Maju Jaya', 116000.00, NULL),
(3, 1, 3, 1, '2026-02-14', 12793, 'Bengkel Sinar Motor', 46000.00, NULL),
(4, 1, 1, 2, '2026-02-26', 20584, 'Yamaha Mataram Sakti', 126000.00, NULL),
(5, 1, 2, 2, '2026-03-13', 61491, 'Bengkel Maju Jaya', 279000.00, NULL),
(6, 1, 3, 2, '2026-03-30', 14262, 'Bengkel Sinar Motor', 124000.00, NULL),
(7, 1, 2, 6, '2026-04-09', 62548, 'Bengkel Putra Mandiri', 327000.00, NULL),
(8, 1, 1, 7, '2026-04-18', 22365, 'Yamaha Mataram Sakti', 73000.00, NULL),
(9, 1, 2, 4, '2026-04-27', 63600, 'Bengkel Sinar Motor', 282000.00, NULL),
(10, 1, 3, 1, '2026-05-08', 15455, 'AHASS Batam Center', 52000.00, NULL),
(11, 1, 1, 1, '2026-05-25', 23206, 'Auto2000 Batam', 54000.00, NULL),
(12, 1, 2, 1, '2026-06-11', 64570, 'Bengkel Sinar Motor', 88000.00, NULL),
(13, 1, 2, 3, '2026-06-23', 65932, 'Bengkel Sinar Motor', 555000.00, NULL),
(14, 1, 1, 3, '2026-07-03', 24961, 'Bengkel Sinar Motor', 296000.00, NULL),
(15, 1, 3, 7, '2026-07-15', 17071, 'Bengkel Sinar Motor', 80000.00, NULL),
(16, 1, 1, 6, '2026-07-30', 26204, 'Bengkel Sinar Motor', 151000.00, NULL),
(17, 1, 2, 5, '2026-08-15', 67272, 'AHASS Batam Center', 607000.00, NULL),
(18, 1, 3, 2, '2026-08-26', 18170, 'Bengkel Sinar Motor', 125000.00, NULL),
(19, 1, 1, 8, '2026-09-08', 27879, 'Auto2000 Batam', 46000.00, NULL),
(20, 1, 2, 1, '2026-09-24', 68461, 'Bengkel Maju Jaya', 86000.00, NULL),
(21, 1, 3, 1, '2026-10-11', 19626, 'Auto2000 Batam', 48000.00, NULL),
(22, 1, 1, 1, '2026-10-22', 29480, 'Bengkel Maju Jaya', 52000.00, NULL),
(23, 1, 3, 8, '2026-12-03', 21243, 'Yamaha Mataram Sakti', 49000.00, NULL),
(24, 1, 2, 2, '2026-12-05', 70203, 'Auto2000 Batam', 298000.00, NULL);

-- Samakan kilometer kendaraan dengan servis terakhirnya
UPDATE kendaraan k SET kilometer = (SELECT MAX(s.kilometer) FROM servis s WHERE s.id_kendaraan = k.id_kendaraan);
