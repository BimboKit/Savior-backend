<?php
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();
$judul = 'Mulai';
$css = ['onboarding/onboarding.css'];

/* Tampilan: lihat onboarding.html (gaya: onboarding.css) */
include __DIR__ . '/onboarding.html';
