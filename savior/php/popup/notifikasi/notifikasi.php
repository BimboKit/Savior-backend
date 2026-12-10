<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup notifikasi — tampilan di notifikasi.html,
   gaya di notifikasi.css */

/* Daftar notifikasi (sudah diambil di dashboard.php sebelum ditandai dibaca) */
$daftar = $notifList ?? [];

/* Muat tampilan popup */
include __DIR__ . '/notifikasi.html';
