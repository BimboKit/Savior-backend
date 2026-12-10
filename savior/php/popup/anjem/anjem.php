<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup anjem — tampilan di anjem.html, gaya di anjem.css.
   Tidak ada data yang perlu disiapkan, jadi langsung memuat tampilan. */

/* Muat tampilan popup */
include __DIR__ . '/anjem.html';
