<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Menu hamburger — tampilan di humberger.html, gaya di humberger.css.
   Buka/tutup menu dikendalikan murni CSS (checkbox #menu-toggle). */

/* Muat tampilan menu */
include __DIR__ . '/humberger.html';
