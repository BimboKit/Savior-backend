<?php
/* ==========================================================
   REGISTER — Pendaftaran mandiri dinonaktifkan.
   Akun customer hanya dibuat oleh admin lewat panel admin.
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();

// Pendaftaran mandiri tidak tersedia — arahkan ke login
header('Location: ../login/login.php');
exit;
