-- idzhaar-computer: skema dan data contoh.
-- Impor lewat phpMyAdmin (tab Import) atau: mysql -u root < database.sql

CREATE DATABASE IF NOT EXISTS db_idzhaar CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_idzhaar;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS tanya, laporan_catatan, komplain_balasan, komplain, penjualan_item, stok_mutasi, penjualan, laptop, users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
  id        INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama      VARCHAR(100) NOT NULL,
  email     VARCHAR(120) NOT NULL,
  password  VARCHAR(255) NOT NULL,
  peran     ENUM('admin','customer') NOT NULL DEFAULT 'customer',
  no_hp     VARCHAR(20) NULL,
  alamat    VARCHAR(255) NULL,
  dibuat    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laptop (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kode        VARCHAR(20) NOT NULL,
  nama        VARCHAR(120) NOT NULL,
  merek       VARCHAR(50) NOT NULL,
  kondisi     ENUM('Baru','Bekas') NOT NULL,
  kategori    ENUM('kuliah','kerja','desain-gaming') NOT NULL,
  prosesor    VARCHAR(60) NOT NULL,
  ram         VARCHAR(20) NOT NULL,
  penyimpanan VARCHAR(30) NOT NULL,
  gpu         VARCHAR(60) NOT NULL DEFAULT '',
  harga       INT UNSIGNED NOT NULL,
  garansi_bulan TINYINT UNSIGNED NOT NULL DEFAULT 0,
  stok        INT UNSIGNED NOT NULL DEFAULT 0,
  foto        VARCHAR(80) NULL,
  dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uk_laptop_kode (kode),
  KEY idx_laptop_kategori (kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penjualan (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_nota        VARCHAR(30) NOT NULL,
  tanggal        DATETIME NOT NULL,
  pelanggan_id   INT UNSIGNED NULL,
  nama_pelanggan VARCHAR(100) NOT NULL,
  no_hp          VARCHAR(20) NULL,
  alamat         VARCHAR(255) NULL,
  kasir_id       INT UNSIGNED NULL,
  sumber         ENUM('toko','online') NOT NULL DEFAULT 'toko',
  subtotal       INT UNSIGNED NOT NULL,
  diskon         INT UNSIGNED NOT NULL DEFAULT 0,
  total          INT UNSIGNED NOT NULL,
  metode         ENUM('tunai','transfer','qris') NOT NULL,
  dibayar        INT UNSIGNED NOT NULL DEFAULT 0,
  kembalian      INT UNSIGNED NOT NULL DEFAULT 0,
  status         ENUM('menunggu_bayar','dibayar','diproses','dikirim','selesai','dibatalkan') NOT NULL,
  catatan        VARCHAR(255) NULL,
  dibuat         DATETIME NOT NULL,
  diubah         DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_penjualan_nota (no_nota),
  KEY idx_penjualan_tanggal (tanggal),
  KEY idx_penjualan_status (status),
  KEY idx_penjualan_pelanggan (pelanggan_id),
  CONSTRAINT fk_penjualan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_penjualan_kasir FOREIGN KEY (kasir_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE stok_mutasi (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  laptop_id    INT UNSIGNED NOT NULL,
  jenis        ENUM('masuk','keluar') NOT NULL,
  jumlah       INT UNSIGNED NOT NULL,
  tanggal      DATE NOT NULL,
  keterangan   VARCHAR(150) NOT NULL DEFAULT '',
  user_id      INT UNSIGNED NULL,
  penjualan_id INT UNSIGNED NULL,
  dibuat       DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_mutasi_tanggal (tanggal),
  KEY idx_mutasi_laptop (laptop_id),
  CONSTRAINT fk_mutasi_laptop FOREIGN KEY (laptop_id) REFERENCES laptop (id) ON DELETE CASCADE,
  CONSTRAINT fk_mutasi_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL,
  CONSTRAINT fk_mutasi_penjualan FOREIGN KEY (penjualan_id) REFERENCES penjualan (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penjualan_item (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  penjualan_id INT UNSIGNED NOT NULL,
  laptop_id    INT UNSIGNED NULL,
  nama         VARCHAR(150) NOT NULL,
  keterangan   VARCHAR(200) NULL,
  no_seri      VARCHAR(60) NULL,
  garansi_bulan TINYINT UNSIGNED NOT NULL DEFAULT 0,
  qty          INT UNSIGNED NOT NULL,
  harga        INT UNSIGNED NOT NULL,
  subtotal     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY idx_item_penjualan (penjualan_id),
  CONSTRAINT fk_item_penjualan FOREIGN KEY (penjualan_id) REFERENCES penjualan (id) ON DELETE CASCADE,
  CONSTRAINT fk_item_laptop FOREIGN KEY (laptop_id) REFERENCES laptop (id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE komplain (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  no_tiket     VARCHAR(20) NOT NULL,
  pelanggan_id INT UNSIGNED NOT NULL,
  penjualan_id INT UNSIGNED NULL,
  jenis        VARCHAR(60) NOT NULL,
  isi          TEXT NOT NULL,
  foto         VARCHAR(80) NULL,
  status       ENUM('baru','diproses','selesai') NOT NULL DEFAULT 'baru',
  dibuat       DATETIME NOT NULL,
  diubah       DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_komplain_tiket (no_tiket),
  KEY idx_komplain_status (status),
  KEY idx_komplain_pelanggan (pelanggan_id),
  CONSTRAINT fk_komplain_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES users (id) ON DELETE CASCADE,
  CONSTRAINT fk_komplain_penjualan FOREIGN KEY (penjualan_id) REFERENCES penjualan (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE komplain_balasan (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  komplain_id INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NULL,
  isi         TEXT NOT NULL,
  dibuat      DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY idx_balasan_komplain (komplain_id),
  CONSTRAINT fk_balasan_komplain FOREIGN KEY (komplain_id) REFERENCES komplain (id) ON DELETE CASCADE,
  CONSTRAINT fk_balasan_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE laporan_catatan (
  id       INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jenis    ENUM('harian','bulanan') NOT NULL,
  periode  VARCHAR(10) NOT NULL,
  status   ENUM('draf','final') NOT NULL DEFAULT 'draf',
  catatan  TEXT NULL,
  diubah   DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uk_laporan (jenis, periode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tanya (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  nama       VARCHAR(100) NOT NULL,
  kontak     VARCHAR(120) NULL,
  pertanyaan TEXT NOT NULL,
  jawaban    TEXT NULL,
  tampil     TINYINT(1) NOT NULL DEFAULT 1,
  dibuat     DATETIME NOT NULL,
  dijawab    DATETIME NULL,
  PRIMARY KEY (id),
  KEY idx_tanya_dijawab (dijawab),
  CONSTRAINT fk_tanya_user FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DATA AWAL
INSERT INTO users (id, nama, email, password, peran, no_hp, alamat, dibuat) VALUES (1, 'Idzhaar Admin', 'admin@idzhaar.test', '$2y$10$QRK9phixAgtZwBEr3/yGF.0wxGKKXxsEY9JH1KJPfPrK4HCx8CW9e', 'admin', NULL, NULL, '2026-10-15 08:00:00');
INSERT INTO users (id, nama, email, password, peran, no_hp, alamat, dibuat) VALUES (2, 'Budi Santoso', 'budi@idzhaar.test', '$2y$10$lOAg/eJe1.bRLcQCtX8ZCOGRvD.9CUOShsAkXlNEeF/gXuZ4hcxAq', 'customer', '081234567890', 'Jl. Melati No. 5, Kota Anda', '2026-11-01 09:00:00');
INSERT INTO users (id, nama, email, password, peran, no_hp, alamat, dibuat) VALUES (3, 'Sari Lestari', 'sari@idzhaar.test', '$2y$10$GXFbLPtCYG7hfWDQAC0RYumTyK3eSM8CUbRyDNYXKSnbJBasJuN2i', 'customer', '081298765432', 'Jl. Kenanga No. 18, Kota Anda', '2026-11-10 10:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (1, 'LP-001', 'Asus Vivobook Go 14', 'Asus', 'Baru', 'kuliah', 'Ryzen 3 7320U', '8 GB', '512 GB SSD', '', 5299000, 12, 12, NULL, '2026-10-11 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (2, 'LP-002', 'Acer Aspire 5 A515', 'Acer', 'Baru', 'kuliah', 'Core i5-1235U', '8 GB', '512 GB SSD', '', 7499000, 12, 5, NULL, '2026-10-12 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (3, 'LP-003', 'Lenovo ThinkPad T480', 'Lenovo', 'Bekas', 'kerja', 'Core i5-8350U', '8 GB', '256 GB SSD', '', 3750000, 1, 2, NULL, '2026-10-13 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (4, 'LP-004', 'HP ProBook 440 G8', 'HP', 'Baru', 'kerja', 'Core i5-1135G7', '16 GB', '512 GB SSD', '', 9250000, 12, 8, NULL, '2026-10-14 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (5, 'LP-005', 'Dell Latitude 5420', 'Dell', 'Bekas', 'kerja', 'Core i5-1145G7', '16 GB', '256 GB SSD', '', 5950000, 3, 4, NULL, '2026-10-15 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (6, 'LP-006', 'Asus TUF Gaming F15', 'Asus', 'Baru', 'desain-gaming', 'Core i5-11400H', '16 GB', '512 GB SSD', 'RTX 3050 4 GB', 11999000, 12, 6, NULL, '2026-10-16 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (7, 'LP-007', 'Lenovo LOQ 15', 'Lenovo', 'Baru', 'desain-gaming', 'Ryzen 5 7235HS', '16 GB', '512 GB SSD', 'RTX 4050 6 GB', 14499000, 12, 3, NULL, '2026-10-17 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (8, 'LP-008', 'MacBook Air M1', 'Apple', 'Bekas', 'desain-gaming', 'Apple M1', '8 GB', '256 GB SSD', '', 9499000, 3, 0, NULL, '2026-10-18 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (9, 'LP-009', 'Acer Swift 3 SF314', 'Acer', 'Bekas', 'kuliah', 'Core i5-1135G7', '8 GB', '512 GB SSD', '', 5499000, 1, 2, NULL, '2026-10-19 09:00:00');
INSERT INTO laptop (id, kode, nama, merek, kondisi, kategori, prosesor, ram, penyimpanan, gpu, harga, garansi_bulan, stok, foto, dibuat) VALUES (10, 'LP-010', 'HP 14s-dq', 'HP', 'Bekas', 'kuliah', 'Core i3-1115G4', '8 GB', '256 GB SSD', '', 3299000, 3, 4, NULL, '2026-10-20 09:00:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (1, 'IC261103-0001', '2026-11-03 10:15:00', NULL, 'Rina Wulandari', '081311112222', NULL, 1, 'toko', 5599000, 0, 5599000, 'tunai', 5600000, 1000, 'selesai', NULL, '2026-11-03 10:15:00', '2026-11-03 10:15:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (2, 'IC261105-0002', '2026-11-05 14:02:00', '2', 'Budi Santoso', '081234567890', 'Jl. Melati No. 5, Kota Anda', 1, 'online', 3750000, 0, 3750000, 'transfer', 3750000, 0, 'selesai', NULL, '2026-11-05 14:02:00', '2026-11-05 14:02:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (3, 'IC261108-0003', '2026-11-08 11:30:00', NULL, 'Andi Pratama', '081355556666', NULL, 1, 'toko', 10598000, 0, 10598000, 'qris', 10598000, 0, 'selesai', NULL, '2026-11-08 11:30:00', '2026-11-08 11:30:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (4, 'IC261111-0004', '2026-11-11 15:45:00', NULL, 'CV Maju Jaya', '0215550123', 'Jl. Industri No. 7, Kota Anda', 1, 'toko', 18500000, 250000, 18250000, 'transfer', 18250000, 0, 'selesai', 'Pembelian kantor', '2026-11-11 15:45:00', '2026-11-11 15:45:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (5, 'IC261114-0005', '2026-11-14 09:50:00', '3', 'Sari Lestari', '081298765432', 'Jl. Kenanga No. 18, Kota Anda', 1, 'online', 7499000, 0, 7499000, 'transfer', 7499000, 0, 'selesai', NULL, '2026-11-14 09:50:00', '2026-11-14 09:50:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (6, 'IC261118-0006', '2026-11-18 16:20:00', NULL, 'Dewi Anggraini', '081377778888', NULL, 1, 'toko', 5950000, 0, 5950000, 'tunai', 6000000, 50000, 'selesai', NULL, '2026-11-18 16:20:00', '2026-11-18 16:20:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (7, 'IC261122-0007', '2026-11-22 13:10:00', NULL, 'Fajar Nugroho', '081322223333', NULL, 1, 'toko', 12449000, 0, 12449000, 'transfer', 12449000, 0, 'selesai', NULL, '2026-11-22 13:10:00', '2026-11-22 13:10:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (8, 'IC261125-0008', '2026-11-25 10:05:00', '2', 'Budi Santoso', '081234567890', 'Jl. Melati No. 5, Kota Anda', 1, 'online', 9499000, 0, 9499000, 'qris', 9499000, 0, 'selesai', NULL, '2026-11-25 10:05:00', '2026-11-25 10:05:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (9, 'IC261128-0009', '2026-11-28 17:00:00', NULL, 'Maya Sari', '081344445555', NULL, 1, 'toko', 6598000, 0, 6598000, 'tunai', 7000000, 402000, 'selesai', NULL, '2026-11-28 17:00:00', '2026-11-28 17:00:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (10, 'IC261201-0010', '2026-12-01 10:40:00', NULL, 'Toko Buku Cerdas', '081366667777', 'Jl. Pasar Baru No. 3, Kota Anda', 1, 'toko', 14998000, 100000, 14898000, 'transfer', 14898000, 0, 'selesai', NULL, '2026-12-01 10:40:00', '2026-12-01 10:40:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (11, 'IC261203-0011', '2026-12-03 14:25:00', '3', 'Sari Lestari', '081298765432', 'Jl. Kenanga No. 18, Kota Anda', 1, 'online', 14499000, 0, 14499000, 'transfer', 14499000, 0, 'dikirim', NULL, '2026-12-03 14:25:00', '2026-12-03 14:25:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (12, 'IC261204-0012', '2026-12-04 11:15:00', NULL, 'Hendra Wijaya', '081388889999', NULL, 1, 'toko', 3750000, 0, 3750000, 'tunai', 3800000, 50000, 'selesai', NULL, '2026-12-04 11:15:00', '2026-12-04 11:15:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (13, 'IC261205-0013', '2026-12-05 09:30:00', '2', 'Budi Santoso', '081234567890', 'Jl. Melati No. 5, Kota Anda', 1, 'online', 11999000, 0, 11999000, 'transfer', 11999000, 0, 'diproses', NULL, '2026-12-05 09:30:00', '2026-12-05 09:30:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (14, 'IC261206-0014', '2026-12-06 13:45:00', '2', 'Budi Santoso', '081234567890', 'Jl. Melati No. 5, Kota Anda', 1, 'online', 5299000, 0, 5299000, 'transfer', 0, 0, 'menunggu_bayar', NULL, '2026-12-06 13:45:00', '2026-12-06 13:45:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (15, 'IC261206-0015', '2026-12-06 15:10:00', '3', 'Sari Lestari', '081298765432', 'Jl. Kenanga No. 18, Kota Anda', 1, 'online', 5950000, 0, 5950000, 'qris', 0, 0, 'dibatalkan', 'Dibatalkan oleh pelanggan', '2026-12-06 15:10:00', '2026-12-06 15:10:00');
INSERT INTO penjualan (id, no_nota, tanggal, pelanggan_id, nama_pelanggan, no_hp, alamat, kasir_id, sumber, subtotal, diskon, total, metode, dibayar, kembalian, status, catatan, dibuat, diubah) VALUES (16, 'IC261207-0016', '2026-12-07 09:20:00', NULL, 'Rizky Ramadhan', '081399990000', NULL, 1, 'toko', 5499000, 0, 5499000, 'tunai', 5500000, 1000, 'selesai', NULL, '2026-12-07 09:20:00', '2026-12-07 09:20:00');
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (1, '9', 'Acer Swift 3 SF314', 'Core i5-1135G7 · 8 GB · 512 GB SSD', 'SN-SW3A91X2', 1, 1, 5499000, 5499000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (1, NULL, 'Instal ulang Windows', 'Termasuk driver dan Office', NULL, 0, 1, 100000, 100000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (2, '3', 'Lenovo ThinkPad T480', 'Core i5-8350U · 8 GB · 256 GB SSD', NULL, 1, 1, 3750000, 3750000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (3, '1', 'Asus Vivobook Go 14', 'Ryzen 3 7320U · 8 GB · 512 GB SSD', NULL, 12, 2, 5299000, 10598000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (4, '4', 'HP ProBook 440 G8', 'Core i5-1135G7 · 16 GB · 512 GB SSD', NULL, 12, 2, 9250000, 18500000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (5, '2', 'Acer Aspire 5 A515', 'Core i5-1235U · 8 GB · 512 GB SSD', NULL, 12, 1, 7499000, 7499000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (6, '5', 'Dell Latitude 5420', 'Core i5-1145G7 · 16 GB · 256 GB SSD', NULL, 3, 1, 5950000, 5950000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (7, '6', 'Asus TUF Gaming F15', 'Core i5-11400H · 16 GB · 512 GB SSD · RTX 3050 4 GB', NULL, 12, 1, 11999000, 11999000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (7, NULL, 'Upgrade RAM 32 GB', 'Kapasitas RAM ditambah', NULL, 0, 1, 450000, 450000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (8, '8', 'MacBook Air M1', 'Apple M1 · 8 GB · 256 GB SSD', NULL, 3, 1, 9499000, 9499000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (9, '10', 'HP 14s-dq', 'Core i3-1115G4 · 8 GB · 256 GB SSD', NULL, 3, 2, 3299000, 6598000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (10, '2', 'Acer Aspire 5 A515', 'Core i5-1235U · 8 GB · 512 GB SSD', NULL, 12, 2, 7499000, 14998000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (11, '7', 'Lenovo LOQ 15', 'Ryzen 5 7235HS · 16 GB · 512 GB SSD · RTX 4050 6 GB', NULL, 12, 1, 14499000, 14499000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (12, '3', 'Lenovo ThinkPad T480', 'Core i5-8350U · 8 GB · 256 GB SSD', NULL, 1, 1, 3750000, 3750000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (13, '6', 'Asus TUF Gaming F15', 'Core i5-11400H · 16 GB · 512 GB SSD · RTX 3050 4 GB', NULL, 12, 1, 11999000, 11999000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (14, '1', 'Asus Vivobook Go 14', 'Ryzen 3 7320U · 8 GB · 512 GB SSD', NULL, 12, 1, 5299000, 5299000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (15, '5', 'Dell Latitude 5420', 'Core i5-1145G7 · 16 GB · 256 GB SSD', NULL, 3, 1, 5950000, 5950000);
INSERT INTO penjualan_item (penjualan_id, laptop_id, nama, keterangan, no_seri, garansi_bulan, qty, harga, subtotal) VALUES (16, '9', 'Acer Swift 3 SF314', 'Core i5-1135G7 · 8 GB · 512 GB SSD', 'SN-SW3B77K4', 1, 1, 5499000, 5499000);
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (1, 'masuk', 10, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (2, 'masuk', 8, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (3, 'masuk', 4, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (4, 'masuk', 6, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (5, 'masuk', 5, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (6, 'masuk', 5, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (7, 'masuk', 4, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (8, 'masuk', 1, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (9, 'masuk', 4, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (10, 'masuk', 6, '2026-10-20', 'Stok awal', 1, NULL, '2026-10-20 09:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (9, 'keluar', 1, '2026-11-03', 'Penjualan IC261103-0001', 1, '1', '2026-11-03 10:15:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (3, 'keluar', 1, '2026-11-05', 'Penjualan IC261105-0002', 1, '2', '2026-11-05 14:02:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (1, 'keluar', 2, '2026-11-08', 'Penjualan IC261108-0003', 1, '3', '2026-11-08 11:30:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (4, 'keluar', 2, '2026-11-11', 'Penjualan IC261111-0004', 1, '4', '2026-11-11 15:45:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (1, 'masuk', 5, '2026-11-12', 'Supplier Nusantara Komputer', 1, NULL, '2026-11-12 10:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (2, 'keluar', 1, '2026-11-14', 'Penjualan IC261114-0005', 1, '5', '2026-11-14 09:50:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (5, 'keluar', 1, '2026-11-18', 'Penjualan IC261118-0006', 1, '6', '2026-11-18 16:20:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (6, 'masuk', 3, '2026-11-20', 'Supplier Mitra Laptop', 1, NULL, '2026-11-20 10:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (6, 'keluar', 1, '2026-11-22', 'Penjualan IC261122-0007', 1, '7', '2026-11-22 13:10:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (8, 'keluar', 1, '2026-11-25', 'Penjualan IC261125-0008', 1, '8', '2026-11-25 10:05:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (10, 'keluar', 2, '2026-11-28', 'Penjualan IC261128-0009', 1, '9', '2026-11-28 17:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (2, 'keluar', 2, '2026-12-01', 'Penjualan IC261201-0010', 1, '10', '2026-12-01 10:40:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (4, 'masuk', 4, '2026-12-02', 'Supplier Mitra Laptop', 1, NULL, '2026-12-02 10:00:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (7, 'keluar', 1, '2026-12-03', 'Penjualan IC261203-0011', 1, '11', '2026-12-03 14:25:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (3, 'keluar', 1, '2026-12-04', 'Penjualan IC261204-0012', 1, '12', '2026-12-04 11:15:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (6, 'keluar', 1, '2026-12-05', 'Penjualan IC261205-0013', 1, '13', '2026-12-05 09:30:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (1, 'keluar', 1, '2026-12-06', 'Penjualan IC261206-0014', 1, '14', '2026-12-06 13:45:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (5, 'keluar', 1, '2026-12-06', 'Penjualan IC261206-0015', 1, '15', '2026-12-06 15:10:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (5, 'masuk', 1, '2026-12-06', 'Pembatalan IC261206-0015', 1, '15', '2026-12-06 15:10:00');
INSERT INTO stok_mutasi (laptop_id, jenis, jumlah, tanggal, keterangan, user_id, penjualan_id, dibuat) VALUES (9, 'keluar', 1, '2026-12-07', 'Penjualan IC261207-0016', 1, '16', '2026-12-07 09:20:00');
INSERT INTO komplain (id, no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah) VALUES (1, 'KP261205-001', 2, 2, 'Laptop rusak atau bermasalah', 'Baterai laptop cepat habis, hanya tahan sekitar 1 jam padahal baru dibeli.', NULL, 'baru', '2026-12-05 19:20:00', '2026-12-05 19:20:00');
INSERT INTO komplain (id, no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah) VALUES (2, 'KP261202-002', 2, 8, 'Barang tidak sesuai', 'Charger yang diterima beda dengan yang tertulis di nota. Mohon dicek.', NULL, 'diproses', '2026-12-02 11:05:00', '2026-12-02 11:05:00');
INSERT INTO komplain_balasan (komplain_id, user_id, isi, dibuat) VALUES (2, 1, 'Terima kasih sudah melapor. Mohon kirim foto charger yang diterima lewat WhatsApp, tim kami cek hari ini.', '2026-12-02 13:30:00');
INSERT INTO komplain (id, no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah) VALUES (3, 'KP261206-003', 3, 5, 'Laptop rusak atau bermasalah', 'Layar sesekali berkedip saat dipakai lebih dari satu jam.', NULL, 'baru', '2026-12-06 08:45:00', '2026-12-06 08:45:00');
INSERT INTO komplain (id, no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah) VALUES (4, 'KP261120-004', 2, 2, 'Lainnya', 'Saya minta tanda terima garansi tertulis untuk laptop ini.', NULL, 'selesai', '2026-11-20 10:00:00', '2026-11-20 10:00:00');
INSERT INTO komplain_balasan (komplain_id, user_id, isi, dibuat) VALUES (4, 1, 'Tanda terima garansi sudah kami kirim lewat WhatsApp. Terima kasih.', '2026-11-20 14:10:00');
INSERT INTO komplain (id, no_tiket, pelanggan_id, penjualan_id, jenis, isi, foto, status, dibuat, diubah) VALUES (5, 'KP261114-005', 3, 5, 'Pembayaran', 'Transfer sudah dilakukan tetapi status pesanan belum berubah.', NULL, 'selesai', '2026-11-14 12:15:00', '2026-11-14 12:15:00');
INSERT INTO komplain_balasan (komplain_id, user_id, isi, dibuat) VALUES (5, 1, 'Pembayaran sudah kami terima dan status sudah diperbarui. Terima kasih sudah menunggu.', '2026-11-14 12:40:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Pengunjung', NULL, 'Apakah laptop bekas juga bergaransi?', 'Ya. Setiap laptop punya masa garansi sendiri yang tertera di halaman produk dan di struk, dihitung dari tanggal beli.', 1, '2026-11-02 09:00:00', '2026-11-02 10:00:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Pengunjung', NULL, 'Bagaimana cara memesan laptop?', 'Daftar akun customer, pilih laptop di katalog, tekan Pesan, lalu pilih metode pembayaran. Struk pesanan langsung tampil setelah pesanan berhasil.', 1, '2026-11-02 09:05:00', '2026-11-02 10:05:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Pengunjung', NULL, 'Apakah bisa servis dan upgrade RAM atau SSD di toko?', 'Bisa. Bawa laptopmu ke toko, teknisi kami cek dulu dan memberi estimasi biaya sebelum dikerjakan.', 1, '2026-11-02 09:10:00', '2026-11-02 10:10:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Pengunjung', NULL, 'Kapan komplain bisa diajukan?', 'Selama masa garansi barang masih aktif. Setelah garansi berakhir, komplain tidak bisa diajukan lewat website.', 1, '2026-11-02 09:15:00', '2026-11-02 10:15:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Pengunjung', NULL, 'Apakah bisa bayar di tempat?', 'Bisa bayar tunai langsung di toko. Untuk pesanan online tersedia transfer bank dan QRIS.', 1, '2026-11-02 09:20:00', '2026-11-02 10:20:00');
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES ('2', 'Budi Santoso', '081234567890', 'Apakah ada laptop gaming di bawah 12 juta?', NULL, 1, '2026-12-06 20:10:00', NULL);
INSERT INTO tanya (user_id, nama, kontak, pertanyaan, jawaban, tampil, dibuat, dijawab) VALUES (NULL, 'Rina Wulandari', 'rina@contoh.test', 'Apakah toko menerima tukar tambah laptop lama?', NULL, 1, '2026-12-07 08:30:00', NULL);
INSERT INTO laporan_catatan (jenis, periode, status, catatan, diubah) VALUES ('bulanan', '2026-11', 'final', 'Penjualan terbesar datang dari pembelian kantor di minggu kedua dan laptop gaming di minggu keempat.', '2026-12-01 09:00:00');
