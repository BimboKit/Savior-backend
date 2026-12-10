<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup checkout — tampilan di checkout.html, gaya di checkout.css */

/* Ambil daftar menu, lalu pilih menu sesuai nomor di alamat (?item=...) */
$menu = menu_jastip();
$id = (int)($_GET['item'] ?? 0);   // nomor menu; dipaksa jadi angka
if (!isset($menu[$id])) {
    header('Location: dashboard.php?p=jastip');
    exit;
}
$m = $menu[$id];                  // data menu yang dipilih

/* Muat tampilan popup */
include __DIR__ . '/checkout.html';
