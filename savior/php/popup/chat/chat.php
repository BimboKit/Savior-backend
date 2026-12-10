<?php
/* Pengaman: popup hanya boleh dibuka lewat dashboard.php (yang mendefinisikan DASHBOARD). */
if (!defined('DASHBOARD')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

/* Popup chat pesanan (customer <-> pekerja/admin).
   $chatOrder diisi dashboard.php (sudah divalidasi kepemilikannya).
   Tampilan: chat.html | gaya: chat.css | logika: chat.js (memanggil ../chat/get_chat.php & send_chat.php) */
$o = $chatOrder;
$statusChat = status_chat($o['status_db']);   // tutup | aktif | selesai
$temaChat = ['Antar Pesanan' => 'jastip', 'Antar Jemput' => 'anjem', 'Urusan Kampus' => 'urusan'][$o['jenis']] ?? 'urusan';

include __DIR__ . '/chat.html';
