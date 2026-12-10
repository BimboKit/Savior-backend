<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup urus berkas kampus — tampilan di urusankampus.html,
   gaya di urusankampus.css. Formulirnya diproses oleh dashboard.php. */

/* Muat tampilan popup */
include __DIR__ . '/urusankampus.html';
