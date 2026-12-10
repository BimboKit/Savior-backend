-- ==========================================================
-- MIGRASI 04 — Perbaikan chat "Gagal menyimpan pesan"
-- Penyebab: kode (db_chat_kirim / db_chat_daftar) memakai kolom `role`
-- pada tabel `chat`, padahal database_v3_final.sql belum membuatnya,
-- sehingga INSERT/SELECT gagal ("Unknown column 'role'").
-- Jalankan di database db_savior (phpMyAdmin > SQL). Aman dijalankan ulang (MariaDB/XAMPP).
-- ==========================================================
USE db_savior;

-- 1. Kolom role pengirim
ALTER TABLE chat
    ADD COLUMN IF NOT EXISTS role ENUM('customer','pekerja','admin') NOT NULL DEFAULT 'customer'
    AFTER pengirim_email;

-- 2. Isi role untuk pesan lama berdasarkan email pengirim
UPDATE chat c
    JOIN struk s ON s.id = c.struk_id
SET c.role = CASE
        WHEN c.pengirim_email = s.customer_email THEN 'customer'
        WHEN c.pengirim_email IN (SELECT email FROM pekerja) THEN 'pekerja'
        ELSE 'admin'
    END;

-- 3. Pastikan tabel chat mendukung emoji / karakter 4-byte (koneksi PHP memakai utf8mb4)
ALTER TABLE chat CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
