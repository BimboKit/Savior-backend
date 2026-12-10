<?php
/* ==========================================================
   KONEKSI DATABASE (MySQL)
   Dipanggil dengan: include __DIR__ . '/../koneksi.php';

   Hasil:
     $koneksi  = objek mysqli, atau null bila gagal terhubung
     $db_error = pesan ramah bila gagal (ditampilkan lewat alert_db())

   APP_ENV=production: koneksi ditolak bila memakai user 'root' atau tanpa sandi (V-03).
   Detail teknis hanya tampil saat MODE_DEBUG aktif; selebihnya ditulis ke log (V-09).
   ========================================================== */

// PHP 8.1+ biasanya melempar exception saat koneksi gagal -> kita matikan
mysqli_report(MYSQLI_REPORT_OFF);

if (isset($koneksi) && $koneksi instanceof mysqli) {
    return;
}

// Pengaturan koneksi (mendukung .env bila helper sudah dimuat)
$host = function_exists('env_get') ? env_get('DB_HOST', 'localhost') : (getenv('DB_HOST') ?: 'localhost');
$user = function_exists('env_get') ? env_get('DB_USER', 'root') : (getenv('DB_USER') ?: 'root');
$pass = function_exists('env_get') ? env_get('DB_PASS', '') : (getenv('DB_PASS') ?: '');
$db   = function_exists('env_get') ? env_get('DB_NAME', 'db_savior') : (getenv('DB_NAME') ?: 'db_savior');
$port = (int)(function_exists('env_get') ? env_get('DB_PORT', 3306) : (getenv('DB_PORT') ?: 3306));
$lingkungan = function_exists('env_get') ? env_get('APP_ENV', 'local') : (getenv('APP_ENV') ?: 'local');

$db_error = '';
$koneksi  = null;

// N-09: sambungan 'root' tanpa sandi hanya diizinkan dari localhost (XAMPP).
// Di host lain atau di produksi -> ditolak (fail closed).
$hostHttp = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? 'localhost');
$hostLokal = in_array(strtolower($hostHttp), ['localhost', '127.0.0.1', '[::1]'], true) || PHP_SAPI === 'cli';
$lemah = $user === 'root' || $pass === '';

if ($lemah && ($lingkungan === 'production' || !$hostLokal)) {
    // V-03: fail closed. Jangan pernah menyambung ke produksi dengan root tanpa sandi.
    error_log('Student Savior: konfigurasi database tidak aman (DB_USER harus user khusus dan DB_PASS wajib diisi di luar localhost).');
    $db_error = 'Layanan sedang tidak tersedia. Silakan hubungi admin.';
} else {
    $koneksi = @mysqli_connect($host, $user, $pass, $db, $port);   // @ = jangan tampilkan warning

    if (!$koneksi) {
        // V-09: detail hanya untuk pengembang; pengguna hanya melihat pesan umum
        error_log('Student Savior DB: ' . mysqli_connect_error());
        $koneksi = null;
        $detail  = 'Database belum terhubung. Pastikan MySQL sudah menyala dan database "' . $db . '" sudah dibuat (impor php/database_v3_final.sql).';
        $db_error = (defined('MODE_DEBUG') && MODE_DEBUG)
            ? $detail
            : 'Layanan sedang tidak tersedia. Silakan coba lagi nanti.';
    } else {
        mysqli_set_charset($koneksi, "utf8mb4");   // agar huruf/emoji tersimpan benar
    }
}
