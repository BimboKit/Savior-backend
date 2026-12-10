<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup "Makanan Lain" — tampilan di ambilpaket.html, gaya di ambilpaket.css */
include __DIR__ . '/ambilpaket.html';
