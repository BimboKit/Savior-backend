<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup pusat bantuan — tampilan di pusatbantuan.html,
   gaya di pusatbantuan.css. Isinya statis, jadi tidak ada data disiapkan. */

/* Muat tampilan popup */
include __DIR__ . '/pusatbantuan.html';
