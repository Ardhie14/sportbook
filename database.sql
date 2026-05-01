-- ============================================================
-- DATABASE: sportbook
-- Versi PHP Murni (Tanpa Framework) + 2FA Support
-- ============================================================

CREATE DATABASE IF NOT EXISTS sportbook CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE sportbook;

-- ─── TABEL USERS ─────────────────────────────────────────────
-- Ditambahkan kolom untuk 2FA (Two-Factor Authentication)
CREATE TABLE users (
    user_id         INT AUTO_INCREMENT PRIMARY KEY,
    nama            VARCHAR(100) NOT NULL,
    email           VARCHAR(100) NOT NULL UNIQUE,
    password        VARCHAR(255) NULL,
    no_hp           VARCHAR(15)  NULL,
    alamat          TEXT         NULL,
    google_id       VARCHAR(255) NULL,
    google_avatar   VARCHAR(500) NULL,
    role            VARCHAR(20)  NOT NULL DEFAULT 'user',
    tanggal_daftar  DATE         NULL,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    -- KOLOM BARU UNTUK 2FA
    twofa_enabled   TINYINT(1)   DEFAULT 0,           -- 0 = Nonaktif, 1 = Aktif
    twofa_secret    VARCHAR(255) NULL                  -- Secret key untuk 2FA
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── TABEL LAPANGAN ──────────────────────────────────────────
CREATE TABLE lapangan (
    lapangan_id     INT AUTO_INCREMENT PRIMARY KEY,
    nama_lapangan   VARCHAR(100) NOT NULL,
    jenis_lapangan  VARCHAR(50)  NOT NULL,
    lokasi          VARCHAR(150) NULL,
    harga_per_jam   INT          NOT NULL DEFAULT 0,
    status_lapangan VARCHAR(20)  NOT NULL DEFAULT 'Tersedia',
    keterangan      TEXT         NULL,
    foto            VARCHAR(255) NULL,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── TABEL BOOKING ───────────────────────────────────────────
CREATE TABLE booking (
    booking_id      INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT          NOT NULL,
    lapangan_id     INT          NOT NULL,
    tanggal_booking DATE         NOT NULL,
    jam_mulai       TIME         NOT NULL,
    jam_selesai     TIME         NOT NULL,
    total_harga     INT          NOT NULL DEFAULT 0,
    status_booking  VARCHAR(20)  NOT NULL DEFAULT 'Menunggu',
    catatan         TEXT         NULL,
    created_at      DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id)     REFERENCES users(user_id) ON DELETE CASCADE,
    FOREIGN KEY (lapangan_id) REFERENCES lapangan(lapangan_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── TABEL PEMBAYARAN ────────────────────────────────────────
CREATE TABLE pembayaran (
    pembayaran_id       INT AUTO_INCREMENT PRIMARY KEY,
    booking_id          INT          NOT NULL UNIQUE,
    metode_pembayaran   VARCHAR(50)  NOT NULL,
    jumlah_bayar        INT          NOT NULL DEFAULT 0,
    bukti_pembayaran    VARCHAR(255) NULL,
    status_pembayaran   VARCHAR(20)  NOT NULL DEFAULT 'Pending',
    tanggal_bayar       DATE         NULL,
    created_at          DATETIME     DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (booking_id) REFERENCES booking(booking_id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── TABEL BACKUP CODES UNTUK 2FA (OPSIONAL) ─────────────────
-- Digunakan jika user kehilangan akses ke aplikasi authenticator
CREATE TABLE IF NOT EXISTS twofa_backup_codes (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    backup_code     VARCHAR(16) NOT NULL,
    used            TINYINT(1) DEFAULT 0,
    created_at      DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_backup_code (backup_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ─── DATA AWAL ───────────────────────────────────────────────
-- Admin default (password: password)
-- twofa_enabled = 0 (2FA nonaktif untuk admin default)
INSERT INTO users (nama, email, password, role, tanggal_daftar, twofa_enabled, twofa_secret) VALUES
('Administrator', 'admin@sportbook.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', CURDATE(), 0, NULL);

-- Sample lapangan
INSERT INTO lapangan (nama_lapangan, jenis_lapangan, lokasi, harga_per_jam, keterangan) VALUES
('Lapangan Futsal A', 'Futsal', 'Gedung Utama Lt.1', 75000, 'Lapangan futsal indoor dengan rumput sintetis'),
('Lapangan Futsal B', 'Futsal', 'Gedung Utama Lt.1', 75000, 'Lapangan futsal indoor dengan pencahayaan LED'),
('Lapangan Badminton 1', 'Badminton', 'Gedung Serbaguna', 40000, 'Lapangan badminton standar internasional'),
('Lapangan Badminton 2', 'Badminton', 'Gedung Serbaguna', 40000, 'Lapangan badminton dengan AC'),
('Lapangan Basket', 'Basket', 'Outdoor Area', 100000, 'Lapangan basket outdoor dengan permukaan aspal'),
('Lapangan Tenis', 'Tenis', 'Outdoor Area', 80000, 'Lapangan tenis dengan permukaan beton');

-- ─── QUERY UNTUK UPDATE DATABASE LAMA (JIKA SUDAH PUNYA DATABASE) ───
-- Jalankan query di bawah ini jika Anda sudah memiliki database sportbook
-- dan hanya ingin menambahkan kolom 2FA tanpa menghapus data yang ada
/*
ALTER TABLE users ADD COLUMN twofa_enabled TINYINT(1) DEFAULT 0;
ALTER TABLE users ADD COLUMN twofa_secret VARCHAR(255) NULL;
CREATE TABLE IF NOT EXISTS twofa_backup_codes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    backup_code VARCHAR(16) NOT NULL,
    used TINYINT(1) DEFAULT 0,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE,
    UNIQUE KEY unique_backup_code (backup_code)
);
*/