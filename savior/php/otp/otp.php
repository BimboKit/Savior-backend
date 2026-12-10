<?php
/* ==========================================================
   OTP — Verifikasi OTP dinonaktifkan.
   Tidak ada lagi flow OTP di sistem ini.
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';

// OTP tidak dipakai lagi — arahkan ke login
header('Location: ../login/login.php');
exit;
