<?php
// Splash screen: logo beranimasi lalu otomatis menuju onboarding.
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();   // sudah login? langsung ke beranda sesuai peran (user/admin)
$judul = 'Selamat Datang';
$refresh = '3;url=../onboarding/onboarding.php';
$css = ['splash/splash.css'];

/* Tampilan: lihat splash.html (gaya: splash.css) */
include __DIR__ . '/splash.html';
