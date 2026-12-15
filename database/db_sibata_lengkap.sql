-- =====================================================================
-- SiBata - pembuatan ulang database db_sibata (struktur + data awal)
-- Jalankan di HeidiSQL: koneksi Laragon.MySQL -> tab Query -> paste -> F9
-- (jangan pilih database dulu; skrip ini membuatnya sendiri)
-- CATATAN: ini hanya struktur + akun awal. Data lama (produk, pelanggan,
-- transaksi) tidak ikut kembali kecuali kamu punya file backup.
-- =====================================================================

CREATE DATABASE IF NOT EXISTS db_sibata CHARACTER SET utf8mb4;
USE db_sibata;

SET FOREIGN_KEY_CHECKS = 0;

-- ---------------------------------------------------------------------
-- pengguna
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengguna (
  id_pengguna  INT NOT NULL AUTO_INCREMENT,
  nama         VARCHAR(100) NOT NULL,
  username     VARCHAR(50)  NOT NULL,
  password     VARCHAR(255) NOT NULL,
  peran        ENUM('admin','petugas') NOT NULL,
  status_akun  ENUM('aktif','nonaktif') DEFAULT 'aktif',
  created_at   TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pengguna),
  UNIQUE KEY username (username)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- kategori
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS kategori (
  id_kategori    INT NOT NULL AUTO_INCREMENT,
  nama_kategori  VARCHAR(100) NOT NULL,
  keterangan     TEXT NULL,
  PRIMARY KEY (id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- pelanggan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pelanggan (
  id_pelanggan  INT NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  no_telepon    VARCHAR(20) NULL,
  alamat        TEXT NULL,
  created_at    TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- produk
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS produk (
  id_produk      INT NOT NULL AUTO_INCREMENT,
  id_kategori    INT NOT NULL,
  nama_produk    VARCHAR(100) NOT NULL,
  ukuran         VARCHAR(50) NULL,
  harga          DECIMAL(12,2) NOT NULL,
  stok           INT NOT NULL DEFAULT 0,
  status_produk  ENUM('aktif','nonaktif') DEFAULT 'aktif',
  created_at     TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_produk),
  KEY id_kategori (id_kategori),
  CONSTRAINT produk_ibfk_1 FOREIGN KEY (id_kategori) REFERENCES kategori (id_kategori)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- penjualan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS penjualan (
  id_penjualan       INT NOT NULL AUTO_INCREMENT,
  kode_penjualan     VARCHAR(30) NOT NULL,
  id_pengguna        INT NOT NULL,
  id_pelanggan       INT NOT NULL,
  tanggal            DATETIME NULL DEFAULT CURRENT_TIMESTAMP,
  total              DECIMAL(14,2) NOT NULL DEFAULT 0.00,
  status_pembayaran  ENUM('belum_bayar','lunas') DEFAULT 'belum_bayar',
  status_transaksi   ENUM('selesai','dibatalkan') DEFAULT 'selesai',
  alasan_pembatalan  TEXT NULL,
  created_at         TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_penjualan),
  UNIQUE KEY kode_penjualan (kode_penjualan),
  KEY id_pengguna (id_pengguna),
  KEY id_pelanggan (id_pelanggan),
  CONSTRAINT penjualan_ibfk_1 FOREIGN KEY (id_pengguna)  REFERENCES pengguna (id_pengguna),
  CONSTRAINT penjualan_ibfk_2 FOREIGN KEY (id_pelanggan) REFERENCES pelanggan (id_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- detail_penjualan
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS detail_penjualan (
  id_detail     INT NOT NULL AUTO_INCREMENT,
  id_penjualan  INT NOT NULL,
  id_produk     INT NOT NULL,
  jumlah        INT NOT NULL,
  harga_satuan  DECIMAL(12,2) NOT NULL,
  subtotal      DECIMAL(14,2) NOT NULL,
  PRIMARY KEY (id_detail),
  KEY id_penjualan (id_penjualan),
  KEY id_produk (id_produk),
  CONSTRAINT detail_penjualan_ibfk_1 FOREIGN KEY (id_penjualan) REFERENCES penjualan (id_penjualan),
  CONSTRAINT detail_penjualan_ibfk_2 FOREIGN KEY (id_produk)    REFERENCES produk (id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- stok_log (tabel tambahan modul stok)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS stok_log (
  id_log        INT AUTO_INCREMENT PRIMARY KEY,
  id_produk     INT NOT NULL,
  jenis         ENUM('masuk','keluar','penyesuaian','batal') NOT NULL,
  jumlah        INT NOT NULL,
  keterangan    VARCHAR(200) NULL,
  id_pengguna   INT NULL,
  id_penjualan  INT NULL,
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_created (created_at),
  CONSTRAINT fk_stoklog_produk FOREIGN KEY (id_produk) REFERENCES produk(id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------------------------------------------------------------
-- akun pelanggan + pesanan online
-- ---------------------------------------------------------------------

CREATE TABLE IF NOT EXISTS akun_pelanggan (
  id_akun       INT AUTO_INCREMENT PRIMARY KEY,
  id_pelanggan  INT NOT NULL,
  username      VARCHAR(50)  NOT NULL,
  password      VARCHAR(255) NOT NULL,
  status_akun   ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_akun_pelanggan (id_pelanggan),
  UNIQUE KEY uq_akun_username (username),
  CONSTRAINT fk_akun_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS pesanan (
  id_pesanan        INT AUTO_INCREMENT PRIMARY KEY,
  kode_pesanan      VARCHAR(30) NOT NULL,
  id_pelanggan      INT NOT NULL,
  tanggal           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  total             DECIMAL(14,2) NOT NULL DEFAULT 0,
  catatan           VARCHAR(200) NULL,
  status            ENUM('menunggu','diproses','ditolak','dibatalkan') NOT NULL DEFAULT 'menunggu',
  alasan_penolakan  VARCHAR(255) NULL,
  id_penjualan      INT NULL,
  UNIQUE KEY uq_kode_pesanan (kode_pesanan),
  INDEX idx_pesanan_pelanggan (id_pelanggan),
  INDEX idx_pesanan_status (status),
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (id_pelanggan) REFERENCES pelanggan(id_pelanggan),
  CONSTRAINT fk_pesanan_penjualan FOREIGN KEY (id_penjualan) REFERENCES penjualan(id_penjualan)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS detail_pesanan (
  id_detail     INT AUTO_INCREMENT PRIMARY KEY,
  id_pesanan    INT NOT NULL,
  id_produk     INT NOT NULL,
  jumlah        INT NOT NULL,
  harga_satuan  DECIMAL(12,2) NOT NULL,
  subtotal      DECIMAL(14,2) NOT NULL,
  CONSTRAINT fk_dpesanan_pesanan FOREIGN KEY (id_pesanan) REFERENCES pesanan(id_pesanan) ON DELETE CASCADE,
  CONSTRAINT fk_dpesanan_produk  FOREIGN KEY (id_produk)  REFERENCES produk(id_produk)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- =====================================================================
-- DATA AWAL
-- Password akun awal (SEGERA GANTI lewat menu Manajemen Pengguna):
--   admin   -> admin123
--   petugas -> petugas123
-- =====================================================================
INSERT INTO pengguna (nama, username, password, peran, status_akun)
SELECT 'Administrator SiBata', 'admin',
       '$2y$10$8QYMkwenZaYfUN.l8NxvCuYuUexINFTSeFPifmxX8NWrACiZ7vHdO', 'admin', 'aktif'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM pengguna WHERE username = 'admin');

INSERT INTO pengguna (nama, username, password, peran, status_akun)
SELECT 'Petugas SiBata', 'petugas',
       '$2y$10$KhGsOhRfjP6S5.zOVy6oqOi9w2vSDg7YClQqNZevpLbhl3jZ3l.Ee', 'petugas', 'aktif'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM pengguna WHERE username = 'petugas');

INSERT INTO pelanggan (nama)
SELECT 'Pelanggan Umum' FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM pelanggan WHERE nama = 'Pelanggan Umum');

INSERT INTO kategori (nama_kategori, keterangan)
SELECT 'Batu Bata Merah', 'Contoh kategori, boleh diubah atau dihapus'
FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM kategori);
