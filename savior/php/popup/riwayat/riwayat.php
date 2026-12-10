<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup riwayat transaksi — tampilan di riwayat.html,
   gaya di riwayat.css */

/* Ambil semua pesanan untuk ditampilkan sebagai daftar aktivitas */
$daftar = db_struk_customer($_SESSION['uid']);

/* Muat tampilan popup */
include __DIR__ . '/riwayat.html';
