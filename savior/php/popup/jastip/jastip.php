<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan
   konstanta DASHBOARD). Kalau file ini dibuka langsung lewat alamat browser,
   pengunjung dialihkan kembali ke dashboard. */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Logika popup jastip — tampilan di jastip.html, gaya di jastip.css */

/* Ambil daftar kartu opsi jastip untuk ditampilkan */
$daftar_opsi = opsi_jastip();   // kartu menu dari tabel menu_jastip + 2 opsi tetap

/* Tab aktif: 'makanan' (bawaan) atau 'paket' */
$tab = ($_GET['tab'] ?? '') === 'paket' ? 'paket' : 'makanan';

/* Muat tampilan popup */
include __DIR__ . '/jastip.html';
