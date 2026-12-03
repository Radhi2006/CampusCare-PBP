-- =====================================================================
--  Database  : campus_service
--  Aplikasi  : CampusCare - Campus Service & Facility Management
--  DBMS      : MySQL 8.x
-- =====================================================================

CREATE DATABASE IF NOT EXISTS campus_service
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campus_service;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS ratings, notifications, comments, report_logs, reports, facilities, buildings, categories, users;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- 1. users : data pengguna & hak akses
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name            VARCHAR(100) NOT NULL,
  email           VARCHAR(120) NOT NULL UNIQUE,
  password        VARCHAR(255) NOT NULL,
  role            ENUM('admin','petugas','pelapor') NOT NULL DEFAULT 'pelapor',
  user_type       ENUM('mahasiswa','dosen','tendik') NOT NULL DEFAULT 'mahasiswa',
  identity_number VARCHAR(30) NULL COMMENT 'NIM / NIP',
  phone           VARCHAR(20) NULL,
  created_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 2. categories : kategori pengaduan (dua bahasa)
-- ---------------------------------------------------------------------
CREATE TABLE categories (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name_id     VARCHAR(60) NOT NULL,
  name_en     VARCHAR(60) NOT NULL,
  icon        VARCHAR(30) NOT NULL DEFAULT 'squares',
  color       VARCHAR(10) NOT NULL DEFAULT '#6366f1',
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 3. buildings : gedung kampus (jumlah lantai dipakai untuk validasi lokasi)
-- ---------------------------------------------------------------------
CREATE TABLE buildings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code        VARCHAR(10) NOT NULL UNIQUE,
  name        VARCHAR(100) NOT NULL,
  floors      TINYINT UNSIGNED NOT NULL DEFAULT 1,
  description TEXT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 4. facilities : data fasilitas (lokasi = gedung + lantai + ruangan)
-- ---------------------------------------------------------------------
CREATE TABLE facilities (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name         VARCHAR(100) NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  building_id  INT UNSIGNED NOT NULL,
  floor        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  room         VARCHAR(50) NOT NULL,
  `condition`  ENUM('baik','rusak_ringan','rusak_berat') NOT NULL DEFAULT 'baik',
  description  TEXT NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_fac_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_fac_building FOREIGN KEY (building_id) REFERENCES buildings(id) ON DELETE RESTRICT
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 5. reports : laporan / pengaduan kerusakan
-- ---------------------------------------------------------------------
CREATE TABLE reports (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code         VARCHAR(20) NULL UNIQUE,
  user_id      INT UNSIGNED NOT NULL,
  category_id  INT UNSIGNED NOT NULL,
  building_id  INT UNSIGNED NOT NULL,
  facility_id  INT UNSIGNED NULL,
  floor        TINYINT UNSIGNED NOT NULL DEFAULT 1,
  room         VARCHAR(50) NOT NULL,
  title        VARCHAR(150) NOT NULL,
  description  TEXT NOT NULL,
  photo        VARCHAR(255) NOT NULL,
  priority     ENUM('rendah','sedang','tinggi') NOT NULL DEFAULT 'sedang',
  status       ENUM('menunggu','diproses','selesai','ditolak') NOT NULL DEFAULT 'menunggu',
  assigned_to  INT UNSIGNED NULL,
  created_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_status (status),
  INDEX idx_created (created_at),
  CONSTRAINT fk_rep_user     FOREIGN KEY (user_id)     REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_rep_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE RESTRICT,
  CONSTRAINT fk_rep_building FOREIGN KEY (building_id) REFERENCES buildings(id)  ON DELETE RESTRICT,
  CONSTRAINT fk_rep_facility FOREIGN KEY (facility_id) REFERENCES facilities(id) ON DELETE SET NULL,
  CONSTRAINT fk_rep_assigned FOREIGN KEY (assigned_to) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 6. report_logs : riwayat perubahan status (timeline)
-- ---------------------------------------------------------------------
CREATE TABLE report_logs (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id   INT UNSIGNED NOT NULL,
  status      ENUM('menunggu','diproses','selesai','ditolak') NOT NULL,
  note        TEXT NULL,
  changed_by  INT UNSIGNED NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_report FOREIGN KEY (report_id)  REFERENCES reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_log_user   FOREIGN KEY (changed_by) REFERENCES users(id)   ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 7. comments : komunikasi pelapor <-> petugas
-- ---------------------------------------------------------------------
CREATE TABLE comments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id   INT UNSIGNED NOT NULL,
  user_id     INT UNSIGNED NOT NULL,
  message     TEXT NOT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_com_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_com_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 8. notifications : notifikasi perubahan status / komentar baru
-- ---------------------------------------------------------------------
CREATE TABLE notifications (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NOT NULL,
  report_id   INT UNSIGNED NULL,
  type        ENUM('status','comment','new_report','rating') NOT NULL,
  message_id  VARCHAR(255) NOT NULL,
  message_en  VARCHAR(255) NOT NULL,
  is_read     TINYINT(1) NOT NULL DEFAULT 0,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_user_read (user_id, is_read),
  CONSTRAINT fk_notif_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE,
  CONSTRAINT fk_notif_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- 9. ratings : penilaian hasil penanganan (1 laporan = 1 rating)
-- ---------------------------------------------------------------------
CREATE TABLE ratings (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  report_id   INT UNSIGNED NOT NULL UNIQUE,
  user_id     INT UNSIGNED NOT NULL,
  score       TINYINT UNSIGNED NOT NULL CHECK (score BETWEEN 1 AND 5),
  feedback    TEXT NULL,
  created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_rate_report FOREIGN KEY (report_id) REFERENCES reports(id) ON DELETE CASCADE,
  CONSTRAINT fk_rate_user   FOREIGN KEY (user_id)   REFERENCES users(id)   ON DELETE CASCADE
) ENGINE=InnoDB;
