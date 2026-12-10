<?php
/* Keluar: hanya lewat POST dengan token CSRF (mencegah logout dipicu dari situs lain).
   Setelah keluar, kembali ke halaman masuk sesuai peran terakhir
   (admin / pekerja -> jalur Pekerja / Admin, selain itu -> jalur Pelanggan). */
require __DIR__ . '/shared/helpers.php';   // memulai sesi dengan cookie aman (V-02)

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || !hash_equals($_SESSION['csrf'] ?? '', (string)($_POST['csrf'] ?? ''))) {
    header('Location: ../dashboard/dashboard.php');
    exit();
}

$peran = $_SESSION['role'] ?? '';
$staf  = in_array($peran, ['admin', 'pekerja'], true);
session_unset();
session_destroy();
header('Location: login/login.php' . ($staf ? '?sebagai=staf&peran=' . $peran : ''));
exit();
