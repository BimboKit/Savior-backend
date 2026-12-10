-- database_v3_final.sql
-- Student Savior / Innofest Semester 3
-- Versi Final: 8 Tabel, Index, Enum, Audit Trail, Soft Delete Ready, OTP Aman

CREATE DATABASE IF NOT EXISTS db_savior;
USE db_savior;

-- 1. Customer / Pengguna Umum
CREATE TABLE customer (
    email VARCHAR(255) PRIMARY KEY,
    fullname VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    is_verified TINYINT(1) DEFAULT 0,
    failed_attempts TINYINT UNSIGNED DEFAULT 0,
    lockout_time TIMESTAMP NULL DEFAULT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 2. Pekerja (Terpisah Murni)
CREATE TABLE pekerja (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    fullname VARCHAR(100) NOT NULL,
    password VARCHAR(255) NOT NULL,
    jenis_kelamin VARCHAR(20) DEFAULT 'Laki-laki',
    nim VARCHAR(20) UNIQUE DEFAULT NULL,
    layanan VARCHAR(100) DEFAULT NULL,   -- kunci dipisah koma: jastip,anjem,urusan
    status_aktif TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Admin (Terpisah Murni - Pakai Email Konsisten)
CREATE TABLE admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    fullname VARCHAR(100) NOT NULL,
    failed_attempts TINYINT UNSIGNED DEFAULT 0,
    lockout_time TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 4. Struk / Pesanan (Transaksi Utama)
CREATE TABLE struk (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_email VARCHAR(255) NOT NULL,
    pekerja_id INT DEFAULT NULL,
    status_struk ENUM('PENDING','ACCEPTED','ON_PROGRESS','COMPLETED','CANCELLED') DEFAULT 'PENDING',
    atas_nama VARCHAR(60) DEFAULT NULL,
    kategori VARCHAR(30) NOT NULL,         -- jastip-makanan | jastip-makanan-lain | jastip-paket | anjem | urusan
    judul VARCHAR(255) NOT NULL,
    deskripsi TEXT,
    total_harga INT NOT NULL DEFAULT 0,
    link_lokasi VARCHAR(500) DEFAULT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    diterima_pada TIMESTAMP NULL,
    selesai_pada TIMESTAMP NULL,
    FOREIGN KEY (customer_email) REFERENCES customer(email) ON DELETE CASCADE,
    FOREIGN KEY (pekerja_id) REFERENCES pekerja(id) ON DELETE SET NULL,
    INDEX idx_customer_email (customer_email),
    INDEX idx_pekerja_id (pekerja_id),
    INDEX idx_status_struk (status_struk)
);

-- 5. OTP Verifikasi (Registrasi & Reset Sandi Customer)
CREATE TABLE otp_verifikasi (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    kode_hash VARCHAR(255) NOT NULL,
    tujuan ENUM('daftar','lupa') NOT NULL DEFAULT 'daftar',
    attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
    resend_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    last_resend_at TIMESTAMP NULL DEFAULT NULL,
    expired_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE INDEX uk_email_tujuan (email, tujuan),
    INDEX idx_email_expired (email, expired_at),
    FOREIGN KEY (email) REFERENCES customer(email) ON DELETE CASCADE
);

-- 6. Chat per Struk (Sesi Terbatas)
CREATE TABLE chat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    struk_id INT NOT NULL,
    pengirim_email VARCHAR(255) NOT NULL,
    role ENUM('customer','pekerja','admin') NOT NULL DEFAULT 'customer',
    pesan TEXT NOT NULL,
    dikirim_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dibaca_pada TIMESTAMP NULL DEFAULT NULL,
    deleted_at TIMESTAMP NULL DEFAULT NULL,
    FOREIGN KEY (struk_id) REFERENCES struk(id) ON DELETE CASCADE,
    INDEX idx_struk_id_waktu (struk_id, dikirim_pada)
);

-- 7. Log Perubahan Status Struk (Audit Trail)
CREATE TABLE struk_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    struk_id INT NOT NULL,
    old_status VARCHAR(50),
    new_status VARCHAR(50) NOT NULL,
    changed_by_email VARCHAR(255) NOT NULL,
    changed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    dibaca TINYINT(1) DEFAULT 0,
    FOREIGN KEY (struk_id) REFERENCES struk(id) ON DELETE CASCADE,
    INDEX idx_struk_id_changed (struk_id, changed_at)
);

-- 8. Menu Jastip (kartu makanan di popup Jastip; tambah baris = kartu baru)
CREATE TABLE menu_jastip (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    deskripsi VARCHAR(255) DEFAULT NULL,
    harga INT NOT NULL,
    terjual VARCHAR(30) DEFAULT NULL,
    foto VARCHAR(255) DEFAULT NULL,
    aktif TINYINT(1) DEFAULT 1
);

-- 9. Rate Limit OTP (Anti Penyalahgunaan: per email + IP per jam)
CREATE TABLE otp_rate_limit (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL,
    ip VARCHAR(45) NOT NULL,
    request_count INT UNSIGNED NOT NULL DEFAULT 1,
    window_start TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE INDEX uk_email_ip_window (email, ip, window_start),
    INDEX idx_email_window (email, window_start),
    INDEX idx_ip_window (ip, window_start)
);

INSERT INTO admin (email, password, fullname) VALUES
('admin@krw.horizon.ac.id', '$2y$10$JMrUvaENos8AV8quJTh.NOMquhC/iIAmtNc6TEqVPZrkiXegHd.t6', 'Administrator');

INSERT INTO menu_jastip (nama, deskripsi, harga, terjual, foto) VALUES
('Ayam Geprek Kampus', 'Nasi plus ayam', 10000, '2RB+ terjual', '../../assets/gambar_ayam_geprek.svg'),
('Ayam Geprek Kampus', 'Nasi plus ayam', 10000, '2RB+ terjual', '../../assets/gambar_ayam_geprek.svg'),
('Ayam Geprek Kampus', 'Nasi plus ayam', 10000, '2RB+ terjual', '../../assets/gambar_ayam_geprek.svg'),
('Ayam Geprek Kampus', 'Nasi plus ayam', 10000, '2RB+ terjual', '../../assets/gambar_ayam_geprek.svg');

-- 9. Rating pekerja (satu penilaian per pesanan, diberikan customer setelah COMPLETED)
CREATE TABLE IF NOT EXISTS rating (
    id INT AUTO_INCREMENT PRIMARY KEY,
    struk_id INT NOT NULL UNIQUE,
    customer_email VARCHAR(255) NOT NULL,
    pekerja_id INT DEFAULT NULL,
    nilai TINYINT NOT NULL,
    komentar VARCHAR(500) DEFAULT NULL,
    dibuat_pada TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT chk_rating_nilai CHECK (nilai BETWEEN 1 AND 5),
    FOREIGN KEY (struk_id) REFERENCES struk(id) ON DELETE CASCADE,
    FOREIGN KEY (pekerja_id) REFERENCES pekerja(id) ON DELETE SET NULL,
    INDEX idx_rating_pekerja (pekerja_id)
);
