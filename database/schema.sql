-- Skema database Aplikasi Kas Donasi
-- MySQL 5.7+ / MariaDB 10.3+
-- Import lewat phpMyAdmin atau: mysql -u USER -p NAMA_DB < schema.sql

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS pengguna (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  username      VARCHAR(50)  NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  peran         ENUM('bendahara','ketua') NOT NULL DEFAULT 'bendahara',
  aktif         TINYINT(1) NOT NULL DEFAULT 1,
  dibuat        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tempat uang disimpan: kas tunai dan rekening bank
CREATE TABLE IF NOT EXISTS akun (
  id      INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nama    VARCHAR(100) NOT NULL,
  jenis   ENUM('tunai','bank') NOT NULL DEFAULT 'tunai',
  urut    INT NOT NULL DEFAULT 0,
  dibuat  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pos dana: 2 pos tetap (operasional, pembangunan) + program/kegiatan yang bisa ditutup
CREATE TABLE IF NOT EXISTS pos (
  kode          VARCHAR(30) PRIMARY KEY,
  nama          VARCHAR(100) NOT NULL,
  jenis         ENUM('tetap','kegiatan') NOT NULL DEFAULT 'kegiatan',
  deskripsi     VARCHAR(500) NULL,
  target        BIGINT UNSIGNED NOT NULL DEFAULT 0,
  mulai         DATE NULL,
  selesai       DATE NULL,
  warna         VARCHAR(7) NULL,
  status        ENUM('aktif','ditutup') NOT NULL DEFAULT 'aktif',
  ditutup_pada  DATETIME NULL,
  ditutup_oleh  INT UNSIGNED NULL,
  catatan_tutup VARCHAR(500) NULL,
  urut          INT NOT NULL DEFAULT 0,
  dibuat        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Rencana alokasi (anggaran) per pos/program
CREATE TABLE IF NOT EXISTS alokasi (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pos_kode    VARCHAR(30) NOT NULL,
  nama        VARCHAR(100) NOT NULL,
  jumlah      BIGINT UNSIGNED NOT NULL DEFAULT 0,
  keterangan  VARCHAR(300) NULL,
  urut        INT NOT NULL DEFAULT 0,
  KEY idx_pos (pos_kode),
  CONSTRAINT fk_alokasi_pos FOREIGN KEY (pos_kode) REFERENCES pos(kode) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- pos: kode pos dana (ops = operasional, bang = pembangunan, k... = program)
-- jenis pindah: dari (pos, akun_id) ke (pos_ke, akun_ke_id)
CREATE TABLE IF NOT EXISTS transaksi (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tgl        DATE NOT NULL,
  jenis      ENUM('masuk','keluar','pindah') NOT NULL,
  pos        VARCHAR(30) NOT NULL,
  akun_id    INT UNSIGNED NOT NULL,
  pos_ke     VARCHAR(30) NULL,
  akun_ke_id INT UNSIGNED NULL,
  kategori   VARCHAR(100) NULL,
  alokasi_id INT UNSIGNED NULL,
  jumlah     BIGINT UNSIGNED NOT NULL,
  ket        VARCHAR(500) NULL,
  perlu_persetujuan TINYINT(1) NOT NULL DEFAULT 0,
  dibuat_oleh INT UNSIGNED NULL,
  dibuat     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah     DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_tgl (tgl),
  KEY idx_pos (pos),
  CONSTRAINT fk_trx_akun    FOREIGN KEY (akun_id)    REFERENCES akun(id),
  CONSTRAINT fk_trx_akun_ke FOREIGN KEY (akun_ke_id) REFERENCES akun(id),
  CONSTRAINT fk_trx_pos     FOREIGN KEY (pos)        REFERENCES pos(kode),
  CONSTRAINT fk_trx_pos_ke  FOREIGN KEY (pos_ke)     REFERENCES pos(kode),
  CONSTRAINT fk_trx_alokasi FOREIGN KEY (alokasi_id) REFERENCES alokasi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Foto / PDF nota
CREATE TABLE IF NOT EXISTS bukti (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  transaksi_id INT UNSIGNED NOT NULL,
  file         VARCHAR(100) NOT NULL,
  mime         VARCHAR(50)  NOT NULL,
  ukuran       INT UNSIGNED NOT NULL DEFAULT 0,
  nama_asli    VARCHAR(255) NULL,
  dibuat       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_trx (transaksi_id),
  CONSTRAINT fk_bukti_trx FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Keputusan ketua atas pengeluaran. jumlah = nominal saat diputuskan.
CREATE TABLE IF NOT EXISTS persetujuan (
  transaksi_id INT UNSIGNED PRIMARY KEY,
  status       ENUM('setuju','tolak') NOT NULL,
  jumlah       BIGINT UNSIGNED NOT NULL,
  catatan      VARCHAR(500) NULL,
  oleh         INT UNSIGNED NOT NULL,
  dibuat       DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_apv_trx  FOREIGN KEY (transaksi_id) REFERENCES transaksi(id) ON DELETE CASCADE,
  CONSTRAINT fk_apv_user FOREIGN KEY (oleh) REFERENCES pengguna(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kabar kegiatan untuk halaman Beranda (tulisan + foto, bisa dikaitkan ke program)
CREATE TABLE IF NOT EXISTS kegiatan (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  judul       VARCHAR(150) NOT NULL,
  tanggal     DATE NOT NULL,
  pos_kode    VARCHAR(30) NULL,
  ringkasan   VARCHAR(300) NULL,
  isi         TEXT NULL,
  status      ENUM('terbit','draf') NOT NULL DEFAULT 'terbit',
  dibuat_oleh INT UNSIGNED NULL,
  dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  diubah      DATETIME NULL ON UPDATE CURRENT_TIMESTAMP,
  KEY idx_tanggal (tanggal),
  CONSTRAINT fk_kegiatan_pos FOREIGN KEY (pos_kode) REFERENCES pos(kode) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS kegiatan_foto (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kegiatan_id INT UNSIGNED NOT NULL,
  file        VARCHAR(100) NOT NULL,
  mime        VARCHAR(50) NOT NULL,
  ukuran      INT UNSIGNED NOT NULL DEFAULT 0,
  urut        INT NOT NULL DEFAULT 0,
  KEY idx_kegiatan (kegiatan_id),
  CONSTRAINT fk_foto_kegiatan FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS pengaturan (
  k VARCHAR(50) PRIMARY KEY,
  v TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Jejak siapa mengubah apa
CREATE TABLE IF NOT EXISTS log_aktivitas (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  pengguna_id INT UNSIGNED NULL,
  aksi        VARCHAR(50) NOT NULL,
  ref_id      INT UNSIGNED NULL,
  detail      TEXT NULL,
  dibuat      DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY idx_dibuat (dibuat)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO pengaturan (k, v) VALUES
  ('nama', ''),
  ('target', '0'),
  ('persetujuan', '0'),
  ('batas', '0'),
  ('publik', '1'),
  ('tagline', ''),
  ('alamat', ''),
  ('kontak', ''),
  ('info_donasi', ''),
  ('db_versi', '3');

INSERT IGNORE INTO pos (kode, nama, jenis, deskripsi, warna, urut) VALUES
  ('ops',  'Operasional', 'tetap', 'Listrik, air, kebersihan, honor petugas, dan kegiatan rutin', '#0d7680', 1),
  ('bang', 'Pembangunan', 'tetap', 'Pembangunan dan renovasi gedung', '#a3123f', 2);
