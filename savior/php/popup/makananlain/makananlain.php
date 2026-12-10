<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup "Makanan Lain" — tampilan di makananlain.html, gaya di makananlain.css */
include __DIR__ . '/makananlain.html';
