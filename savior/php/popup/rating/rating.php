<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Popup "Rating Pekerja": hanya untuk pesanan milik pengguna yang sudah selesai
   (dicek di dashboard.php). Tampilan: rating.html | Gaya: rating.css | Logika kecil: rating.js
   Penyimpanan: aksi=rating di dashboard.php -> rating_simpan() (satu rating per pesanan). */
$o = $ratingOrder;
$temaRating = ['Antar Pesanan' => 'jastip', 'Antar Jemput' => 'anjem', 'Urusan Kampus' => 'urusan'][$o['jenis']] ?? 'urusan';

include __DIR__ . '/rating.html';
