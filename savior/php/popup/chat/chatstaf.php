<?php
/* Popup chat untuk pekerja dan admin. Dibuka dari pekerja.php / admin.php (?p=chat&id=).
   Pemanggil sudah menyiapkan: $chatOrder (sudah divalidasi), $peran ('pekerja'|'admin'),
   $saya (email akun), dan $kembali (halaman tujuan saat popup ditutup).
   Tampilan & logika sama dengan popup chat pelanggan (chat.html / chat.js). */
if (!defined('STAF')) {
    header('Location: ../../dashboard/dashboard.php');
    exit;
}

$o = $chatOrder;
$statusChat = status_chat($o['status_db']);   // tutup | aktif | selesai
$temaChat = ['Antar Pesanan' => 'jastip', 'Antar Jemput' => 'anjem', 'Urusan Kampus' => 'urusan'][$o['jenis']] ?? 'urusan';

include __DIR__ . '/chat.html';
