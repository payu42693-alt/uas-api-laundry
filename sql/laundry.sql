-- Aplikasi Laundry (UAS PMI 1326) - struktur dan data awal
CREATE DATABASE IF NOT EXISTS laundry CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE laundry;

DROP TABLE IF EXISTS pesanan;
DROP TABLE IF EXISTS pelanggan;
DROP TABLE IF EXISTS pengguna;

-- Petugas (4 orang). Pelanggan tidak punya akun.
CREATE TABLE pengguna (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(30) NOT NULL UNIQUE,
  nama VARCHAR(60) NOT NULL,
  sandi_hash VARCHAR(255) NOT NULL
) ENGINE=InnoDB;

-- Satu nomor HP = satu pelanggan (UNIQUE). Nama boleh kembar.
CREATE TABLE pelanggan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  nama VARCHAR(80) NOT NULL,
  no_hp VARCHAR(15) NOT NULL UNIQUE,
  alamat VARCHAR(255) NOT NULL,
  dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (nama)
) ENGINE=InnoDB;

CREATE TABLE pesanan (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pelanggan_id INT NOT NULL,
  berat_kg DECIMAL(5,2) NOT NULL,
  paket ENUM('reguler','kilat') NOT NULL DEFAULT 'reguler',
  catatan VARCHAR(1000) NOT NULL DEFAULT '',
  kategori ENUM('biasa','noda','rawan_luntur') NOT NULL DEFAULT 'biasa',
  kategori_ai ENUM('biasa','noda','rawan_luntur') NULL,
  saran_ai VARCHAR(255) NULL,
  status ENUM('diterima','dicuci','disetrika','siap_diambil','diambil','batal') NOT NULL DEFAULT 'diterima',
  dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pesanan_pelanggan FOREIGN KEY (pelanggan_id) REFERENCES pelanggan(id),
  INDEX idx_kerja (status, paket, dibuat),
  INDEX idx_pelanggan (pelanggan_id)
) ENGINE=InnoDB;

-- Akun awal: petugas1..petugas4, sandi: laundry (ganti nama/sandi sesuai kebutuhan)
INSERT INTO pengguna (username, nama, sandi_hash) VALUES
('petugas1','Petugas 1','$2y$10$9PNQOWKKzOIY/pbUdzEdF.embVUOVbVngjm6HP64qM71XHa2ifqqu'),
('petugas2','Petugas 2','$2y$10$9PNQOWKKzOIY/pbUdzEdF.embVUOVbVngjm6HP64qM71XHa2ifqqu'),
('petugas3','Petugas 3','$2y$10$9PNQOWKKzOIY/pbUdzEdF.embVUOVbVngjm6HP64qM71XHa2ifqqu'),
('petugas4','Petugas 4','$2y$10$9PNQOWKKzOIY/pbUdzEdF.embVUOVbVngjm6HP64qM71XHa2ifqqu');
