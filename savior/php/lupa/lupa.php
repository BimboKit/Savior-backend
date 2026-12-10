<?php
/* ==========================================================
   LUPA KATA SANDI — Dinonaktifkan.
   Reset kata sandi customer dilakukan melalui Admin Panel.
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();

header('Location: ../login/login.php');
exit;
