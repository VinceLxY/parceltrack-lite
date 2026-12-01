-- =====================================================================
-- ParcelTrack Lite - database schema (MySQL / MariaDB)
-- STTCK3033 Secure Software Development
--
-- Replaces the survey tables of the starter kit.
-- All sample data below is FAKE (policy P4: no real recipient data).
--
-- Demo accounts (passwords are stored as bcrypt hashes, never plain text):
--   admin@example.com    Admin@2026    (Admin)
--   seller@example.com   Seller@2026   (Seller)
--   seller2@example.com  Seller2@2026  (Seller)
--   rider@example.com    Rider@2026    (Rider)
--   rider2@example.com   Rider2@2026   (Rider)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS parceltrack_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE parceltrack_db;

DROP TABLE IF EXISTS audit_log;
DROP TABLE IF EXISTS status_history;
DROP TABLE IF EXISTS parcels;
DROP TABLE IF EXISTS users;

-- ---------------------------------------------------------------------
-- users : Admin, Seller and Rider accounts (Module 1)
-- ---------------------------------------------------------------------
CREATE TABLE users (
  id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  fullname             VARCHAR(100)  NOT NULL,
  email                VARCHAR(150)  NOT NULL UNIQUE,
  phone                VARCHAR(20)   NOT NULL,
  password_hash        VARCHAR(255)  NOT NULL,              -- bcrypt (password_hash)
  role                 ENUM('admin','seller','rider') NOT NULL DEFAULT 'seller',
  status               ENUM('active','disabled') NOT NULL DEFAULT 'active',  -- P1: disable leavers
  failed_attempts      TINYINT UNSIGNED NOT NULL DEFAULT 0, -- brute-force lockout
  locked_until         DATETIME NULL,
  must_change_password TINYINT(1) NOT NULL DEFAULT 0,       -- riders created by Admin get a temporary password
  created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- parcels : one row per parcel (Module 2, assigned in Module 3)
-- ---------------------------------------------------------------------
CREATE TABLE parcels (
  id                INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  tracking_no       CHAR(14)      NOT NULL UNIQUE,     -- cryptographically random
  seller_id         INT UNSIGNED  NOT NULL,
  rider_id          INT UNSIGNED  NULL,
  recipient_name    VARCHAR(100)  NOT NULL,
  recipient_phone   VARCHAR(20)   NOT NULL,
  recipient_address VARCHAR(255)  NOT NULL,
  weight_kg         DECIMAL(6,2)  NOT NULL,
  current_status    ENUM('Registered','Assigned','Out for Delivery','Delivered','Failed')
                    NOT NULL DEFAULT 'Registered',
  created_at        DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  delivered_at      DATETIME NULL,                     -- P3: anonymised 12 months after
  CONSTRAINT fk_parcel_seller FOREIGN KEY (seller_id) REFERENCES users(id),
  CONSTRAINT fk_parcel_rider  FOREIGN KEY (rider_id)  REFERENCES users(id),
  INDEX idx_parcel_status (current_status)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- status_history : who changed each status and when (Module 3)
-- ---------------------------------------------------------------------
CREATE TABLE status_history (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  parcel_id   INT UNSIGNED NOT NULL,
  status      ENUM('Registered','Assigned','Out for Delivery','Delivered','Failed') NOT NULL,
  changed_by  INT UNSIGNED NOT NULL,
  photo_path  VARCHAR(255) NULL,                       -- random file name; file stored outside web root
  changed_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_hist_parcel FOREIGN KEY (parcel_id)  REFERENCES parcels(id) ON DELETE CASCADE,
  CONSTRAINT fk_hist_user   FOREIGN KEY (changed_by) REFERENCES users(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- audit_log : logins, failed logins, status changes, tracking lookups (P5)
-- never stores passwords or full addresses
-- ---------------------------------------------------------------------
CREATE TABLE audit_log (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  user_id     INT UNSIGNED NULL,
  event       VARCHAR(30)  NOT NULL,   -- LOGIN_OK, LOGIN_FAIL, LOGIN_LOCKED, LOGOUT, PASSWORD_CHANGE,
                                       -- USER_CREATE, USER_DISABLE, USER_ENABLE, USER_UNLOCK,
                                       -- PARCEL_CREATE, PARCEL_ASSIGN, STATUS_CHANGE, UPLOAD_REJECTED,
                                       -- TRACK_LOOKUP, TRACK_BLOCKED, ACCESS_DENIED, ANONYMISE
  detail      VARCHAR(255) NULL,
  ip_address  VARCHAR(45)  NOT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  INDEX idx_log_event_ip (event, ip_address, created_at)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- Fake sample data
-- ---------------------------------------------------------------------
INSERT INTO users (id, fullname, email, phone, password_hash, role) VALUES
(1, 'Demo Admin',   'admin@example.com',   '0100000001', '$2y$12$gf0qy9bwQJAUf6QBm22NfughIgQpQRfkZl2BlFGNK5oOWbX0AY9se', 'admin'),
(2, 'Demo Seller',  'seller@example.com',  '0100000002', '$2y$12$BnleSPbCPAsmrrJ1258TSetRu1ziMA8fceX1tTrq7gIvWr97pXVnG', 'seller'),
(3, 'Other Seller', 'seller2@example.com', '0100000003', '$2y$12$yilq53oXnBqxnCuJBXAwPeAVFnUBae0l/t9Hde1AwA/E8O8DlzR5.', 'seller'),
(4, 'Demo Rider',   'rider@example.com',   '0100000004', '$2y$12$/Xo3./etrnsipjAs36KxluiW8GqqwK/gHuoRFNkBikkc5Y.SELGZy', 'rider'),
(5, 'Other Rider',  'rider2@example.com',  '0100000005', '$2y$12$DSFX7ywwnHKsOxwJQ0LeE.WUdRm/7hiMahOCgc5q6Ng17zxOjKqqm', 'rider');

INSERT INTO parcels (id, tracking_no, seller_id, rider_id, recipient_name, recipient_phone, recipient_address, weight_kg, current_status, created_at, delivered_at) VALUES
(1, 'PTK5T8DVQ742YU', 2, NULL, 'Test Recipient A', '0121111111', '1 Jalan Ujian, Alor Setar, Kedah',  1.20, 'Registered',       '2026-10-20 09:10:00', NULL),
(2, 'PTPNTFKSEGHSUN', 2, 4,    'Test Recipient B', '0122222222', '2 Jalan Contoh, Sintok, Kedah',     0.80, 'Assigned',         '2026-10-20 09:30:00', NULL),
(3, 'PT96HJK2VBHDKV', 2, 4,    'Test Recipient C', '0123333333', '3 Lorong Demo, Jitra, Kedah',        2.50, 'Out for Delivery', '2026-10-19 14:00:00', NULL),
(4, 'PT6TEWNNUN7QEM', 3, 5,    'Test Recipient D', '0124444444', '4 Jalan Palsu, Kangar, Perlis',      3.00, 'Delivered',        '2026-10-18 10:00:00', '2026-10-19 16:20:00'),
(5, 'PTQEE93FCTMBJA', 3, 5,    'Test Recipient E', '0125555555', '5 Jalan Sampel, Sungai Petani',      0.50, 'Failed',           '2026-10-18 11:00:00', NULL),
(6, 'PT4QNKYSRQBW5L', 3, NULL, 'Test Recipient F', '0126666666', '6 Jalan Rekaan, Pulau Pinang',       1.00, 'Registered',       '2026-10-21 08:00:00', NULL);

INSERT INTO status_history (parcel_id, status, changed_by, changed_at) VALUES
(1, 'Registered',       2, '2026-10-20 09:10:00'),
(2, 'Registered',       2, '2026-10-20 09:30:00'),
(2, 'Assigned',         1, '2026-10-20 11:00:00'),
(3, 'Registered',       2, '2026-10-19 14:00:00'),
(3, 'Assigned',         1, '2026-10-19 15:00:00'),
(3, 'Out for Delivery', 4, '2026-10-20 08:30:00'),
(4, 'Registered',       3, '2026-10-18 10:00:00'),
(4, 'Assigned',         1, '2026-10-18 12:00:00'),
(4, 'Out for Delivery', 5, '2026-10-19 09:00:00'),
(4, 'Delivered',        5, '2026-10-19 16:20:00'),
(5, 'Registered',       3, '2026-10-18 11:00:00'),
(5, 'Assigned',         1, '2026-10-18 12:05:00'),
(5, 'Out for Delivery', 5, '2026-10-19 09:00:00'),
(5, 'Failed',           5, '2026-10-19 17:45:00'),
(6, 'Registered',       3, '2026-10-21 08:00:00');

-- ---------------------------------------------------------------------
-- Dedicated least-privilege database account (P4: do NOT use root on the server).
-- Run these lines as root on the CLOUD server, with your own strong password,
-- then put the same values in config.local.php (or PT_DB_USER / PT_DB_PASS).
-- ---------------------------------------------------------------------
-- CREATE USER 'parceltrack_app'@'localhost' IDENTIFIED BY 'CHANGE_ME_Strong#Pass2026';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON parceltrack_db.* TO 'parceltrack_app'@'localhost';
-- FLUSH PRIVILEGES;
