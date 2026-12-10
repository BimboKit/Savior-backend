<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup profil — tampilan di profil.html, gaya di profil.css.
   Data (User ID & nama) dibaca langsung dari $_SESSION di tampilan. */

/* Muat tampilan popup */
include __DIR__ . '/profil.html';
