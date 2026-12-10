-- migrasi_03_rating.sql
-- Jalankan SEKALI di db_savior yang SUDAH ada (phpMyAdmin / HeidiSQL).
-- Database baru cukup impor database_v3_final.sql (sudah memuat tabel ini).
USE db_savior;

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
