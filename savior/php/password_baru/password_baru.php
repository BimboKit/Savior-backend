<?php
/* ==========================================================
   KATA SANDI BARU — Dinonaktifkan (alur OTP dihapus).
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();

header('Location: ../login/login.php');
exit;
