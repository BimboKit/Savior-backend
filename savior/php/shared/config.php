<?php
/* ==========================================================
   CONFIG — pengaturan umum Student Savior (ubah di sini saja)
   File ini dibaca otomatis oleh helpers.php
   ========================================================== */

// Muat .env dari root proyek (TIDAK di-commit). Prioritas: config.local.php > .env > default di bawah.
function env_get($kunci, $default = '')
{
    $v = getenv($kunci);
    if ($v === false || $v === '') {
        $v = $_ENV[$kunci] ?? $_SERVER[$kunci] ?? '';
    }
    return ($v === false || $v === '') ? $default : $v;
}
function env_bool($kunci, $default = false)
{
    $v = strtolower((string)env_get($kunci, $default ? 'true' : 'false'));
    return in_array($v, ['1', 'true', 'yes', 'on'], true);
}
$envFile = dirname(__DIR__, 2) . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $baris) {
        $baris = trim($baris);
        if ($baris === '' || $baris[0] === '#' || strpos($baris, '=') === false) continue;
        [$kunci, $nilai] = array_map('trim', explode('=', $baris, 2));
        $nilai = trim($nilai, "\"'");
        // Gunakan nilai dari .env jika env belum diset ATAU masih kosong.
        // Kondisi `=== false` saja tidak cukup karena Laragon/Apache bisa pre-set env
        // sebagai string kosong (""), yang tidak sama dengan false.
        if (getenv($kunci) === false || getenv($kunci) === '') {
            putenv($kunci . '=' . $nilai);
            $_ENV[$kunci] = $nilai;
            $_SERVER[$kunci] = $nilai;
        }
    }
}

// Muat kredensial lokal jika ada (TIDAK di-commit ke git)
$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    require_once $local;
}

/* ---------- Akun & verifikasi ---------- */

// Domain email kampus yang boleh mendaftar (dicek pada akhiran email)
if (!defined('DOMAIN_KAMPUS')) define('DOMAIN_KAMPUS', 'horizon.ac.id');
if (!defined('DOMAIN_EMAIL_USER')) define('DOMAIN_EMAIL_USER', 'krw.horizon.ac.id');   // email mahasiswa: nama.fakultas@krw.horizon.ac.id


/* ---------- Kontak ---------- */

// Tautan Instagram untuk tombol "Hubungi Kami"
if (!defined('IG_URL')) define('IG_URL', 'https://instagram.com/');
if (!defined('IG_NAMA')) define('IG_NAMA', 'Instagram');

/* ---------- Pengembangan ---------- */

// false = error PHP tidak pernah tampil di browser (hanya alert ramah).
// true  = tampilkan pesan error asli (hanya untuk programmer).
// Default false (aman). Nyalakan lewat config.local.php: const MODE_DEBUG = true;
if (!defined('MODE_DEBUG')) define('MODE_DEBUG', env_bool('APP_DEBUG', false));

/* ---------- Email (diisi dari config.local.php) ---------- */
// MAILGUN_KEY, MAILGUN_DOMAIN, SMTP_HOST, SMTP_PORT, SMTP_USER, SMTP_PASS, SMTP_FROM, SMTP_FROMNAME, RESEND_KEY
// Jika config.local.php tidak ada, gunakan nilai placeholder (harus diisi di production)
if (!defined('MAILGUN_KEY')) define('MAILGUN_KEY', env_get('MAILGUN_KEY', ''));
if (!defined('MAILGUN_DOMAIN')) define('MAILGUN_DOMAIN', env_get('MAILGUN_DOMAIN', ''));
if (!defined('SMTP_HOST')) define('SMTP_HOST', env_get('SMTP_HOST', 'smtp.gmail.com'));
if (!defined('SMTP_PORT')) define('SMTP_PORT', env_get('SMTP_PORT', 587));
if (!defined('SMTP_USER')) define('SMTP_USER', env_get('SMTP_USER', ''));
if (!defined('SMTP_PASS')) define('SMTP_PASS', env_get('SMTP_PASS', ''));
if (!defined('SMTP_FROM')) define('SMTP_FROM', env_get('SMTP_FROM', ''));
if (!defined('SMTP_FROMNAME')) define('SMTP_FROMNAME', env_get('SMTP_FROMNAME', 'Student Savior'));
if (!defined('RESEND_KEY')) define('RESEND_KEY', env_get('RESEND_KEY', ''));

/* ---------- Tarif contoh (rupiah) untuk estimasi biaya ----------
   Tarif dasar tetap (jarak tidak dihitung lagi; pemesan memberi link lokasi,
   harga pasti dikonfirmasi pekerja). */

// Keamanan login: akun terkunci sementara bila salah kata sandi berulang kali
if (!defined('BATAS_GAGAL_LOGIN')) define('BATAS_GAGAL_LOGIN', 5);
if (!defined('DURASI_KUNCI_MENIT')) define('DURASI_KUNCI_MENIT', 15);

if (!defined('TARIF_ANJEM_MOTOR_DASAR')) define('TARIF_ANJEM_MOTOR_DASAR', 5000);
if (!defined('TARIF_JASTIP_ONGKIR')) define('TARIF_JASTIP_ONGKIR', 7000);
if (!defined('TARIF_BERKAS_DASAR')) define('TARIF_BERKAS_DASAR', 5000);
if (!defined('TARIF_JASTIP_LAIN_DASAR')) define('TARIF_JASTIP_LAIN_DASAR', 5000);
if (!defined('TARIF_PAKET_DASAR')) define('TARIF_PAKET_DASAR', 5000);
if (!defined('TARIF_PAKET_KG')) define('TARIF_PAKET_KG', 1000);
