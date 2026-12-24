-- Skema database Lost & Found Kampus (MySQL 8.4)
-- Aman diulang: tabel yang sudah ada tidak dihapus.
-- Semua waktu disimpan dalam UTC, diubah ke WIB saat ditampilkan.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nama          VARCHAR(100) NOT NULL,
  email         VARCHAR(190) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,              -- hasil password_hash(), bukan password asli
  role          ENUM('mahasiswa','admin') NOT NULL DEFAULT 'mahasiswa',
  created_at    TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- jenis  : laporan awalnya apa (tidak berubah, dipakai untuk "Mungkin cocok")
-- status : aktif = badge mengikuti jenis (Hilang/Ditemukan), diambil = badge "Sudah diambil"
CREATE TABLE IF NOT EXISTS items (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id      INT UNSIGNED NOT NULL,               -- pelapor
  jenis        ENUM('hilang','ditemukan') NOT NULL,
  status       ENUM('aktif','diambil') NOT NULL DEFAULT 'aktif',
  nama         VARCHAR(120) NOT NULL,
  deskripsi    TEXT NOT NULL,
  lokasi       VARCHAR(150) NOT NULL,
  tanggal      DATE NOT NULL,                       -- tanggal hilang atau ditemukan
  ciri_rahasia TEXT NOT NULL,                       -- hanya untuk admin, tidak pernah tampil publik
  foto_key     VARCHAR(255) DEFAULT NULL,           -- lokasi objek di S3, bukan URL
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_items_galeri (status, jenis, created_at),
  KEY idx_items_user (user_id),
  CONSTRAINT fk_items_user FOREIGN KEY (user_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Label dari Rekognition: satu baris per label, supaya mudah dicari dan dihitung skor Jaccard-nya
CREATE TABLE IF NOT EXISTS item_labels (
  item_id    INT UNSIGNED NOT NULL,
  label      VARCHAR(100) NOT NULL,
  confidence DECIMAL(5,2) NOT NULL,
  PRIMARY KEY (item_id, label),
  KEY idx_labels_label (label),
  CONSTRAINT fk_labels_item FOREIGN KEY (item_id) REFERENCES items (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Satu pengguna hanya boleh satu klaim per barang, supaya ciri rahasia tidak bisa ditebak berulang kali
CREATE TABLE IF NOT EXISTS claims (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  item_id      INT UNSIGNED NOT NULL,
  user_id      INT UNSIGNED NOT NULL,               -- pengklaim
  jawaban_ciri TEXT NOT NULL,
  status       ENUM('menunggu','disetujui','ditolak') NOT NULL DEFAULT 'menunggu',
  admin_id     INT UNSIGNED DEFAULT NULL,           -- admin yang memutuskan
  diputus_pada TIMESTAMP NULL DEFAULT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_claims_item_user (item_id, user_id),
  KEY idx_claims_status (status, created_at),
  CONSTRAINT fk_claims_item  FOREIGN KEY (item_id)  REFERENCES items (id) ON DELETE CASCADE,
  CONSTRAINT fk_claims_user  FOREIGN KEY (user_id)  REFERENCES users (id),
  CONSTRAINT fk_claims_admin FOREIGN KEY (admin_id) REFERENCES users (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sesi login PHP, supaya login tetap berlaku di EC2 mana pun
CREATE TABLE IF NOT EXISTS sessions (
  id            VARCHAR(128) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
  data          MEDIUMBLOB NOT NULL,
  last_activity INT UNSIGNED NOT NULL,              -- detik sejak 1970, untuk hapus sesi kedaluwarsa
  PRIMARY KEY (id),
  KEY idx_sessions_activity (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hitungan login gagal, supaya password tidak bisa ditebak terus-menerus.
-- Di database, bukan di disk EC2, supaya batasnya sama di semua server.
CREATE TABLE IF NOT EXISTS login_gagal (
  kunci  CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,  -- hash dari email + IP, atau IP saja
  jumlah SMALLINT UNSIGNED NOT NULL,
  mulai  INT UNSIGNED NOT NULL,                                    -- detik sejak 1970
  PRIMARY KEY (kunci)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
