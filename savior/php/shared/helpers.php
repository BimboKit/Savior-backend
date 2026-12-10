<?php
/* ==========================================================
   HELPERS — fungsi bantu yang dipakai semua halaman PHP.
   Cara pakai (baris pertama setiap halaman):
       require __DIR__ . '/../shared/helpers.php';
   ========================================================== */

/* ---------- 1. Awal: session, config, penangkap error ---------- */

if (session_status() === PHP_SESSION_NONE) {
    // Simpan sesi di folder khusus aplikasi bila bisa ditulis agar tidak ikut terhapus
    // oleh garbage collector /tmp pada shared hosting (mis. InfinityFree).
    $sessDir = dirname(__DIR__) . '/.sessions';
    if (!is_dir($sessDir)) {
        @mkdir($sessDir, 0700, true);
    }
    if (is_dir($sessDir) && is_writable($sessDir)) {
        if (!is_file($sessDir . '/.htaccess')) {
            @file_put_contents($sessDir . '/.htaccess', "Require all denied\n");
        }
        ini_set('session.save_path', $sessDir);
    }

    ini_set('session.gc_maxlifetime', '86400');   // 24 jam
    // Cookie sesi: bertahan 24 jam, tidak bisa dibaca JS, dan pakai secure hanya bila HTTPS
    session_set_cookie_params([
        'lifetime' => 86400,
        'path'     => '/',
        'httponly' => true,
        'secure'   => koneksi_https(),
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    session_start();   // session menyimpan data login & pesanan contoh
}
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/data_app.php';   // menu_jastip(), tambah_pesanan(), dll.

// Inisialisasi zona waktu seragam ke Asia/Jakarta
date_default_timezone_set('Asia/Jakarta');
require_once __DIR__ . '/PHPMailer/src/PHPMailer.php';
require_once __DIR__ . '/PHPMailer/src/SMTP.php';
require_once __DIR__ . '/PHPMailer/src/Exception.php';
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Error handler native PHP HTTP 500
function tampil_error($e = null)
{
    if ($e) {
        error_log('Student Savior: ' . $e->getMessage());
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/plain; charset=UTF-8');
    }
    echo "500 Internal Server Error";
    if (defined('MODE_DEBUG') && MODE_DEBUG && $e) {
        echo ": " . $e->getMessage();
    }
    exit;
}

// Error PHP tidak boleh tampil di browser (kecuali MODE_DEBUG = true)
if (!MODE_DEBUG) {
    ini_set('display_errors', '0');
    set_exception_handler('tampil_error');
    register_shutdown_function(function () {
        $err = error_get_last();
        $fatal = [E_ERROR, E_PARSE, E_CORE_ERROR, E_COMPILE_ERROR];
        if ($err && in_array($err['type'], $fatal, true)) {
            tampil_error();
        }
    });
}

/* ---------- 2. Fungsi umum ---------- */

/* Mengamankan teks sebelum dicetak ke HTML (mencegah XSS) */
function e($s)
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/* Kode OTP boleh ditampilkan di layar (untuk uji lokal) hanya jika mode debug aktif
   DAN halaman dibuka dari localhost. Kode tidak pernah ditulis ke log. */
function debug_otp_boleh()
{
    return defined('MODE_DEBUG') && MODE_DEBUG
        && env_get('APP_ENV', 'local') !== 'production'      // N-07: tidak pernah di produksi
        && in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/* N-06: HTTPS terdeteksi langsung, atau dari header reverse proxy / Cloudflare */
function koneksi_https()
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') return true;
    if ((int)($_SERVER['SERVER_PORT'] ?? 0) === 443) return true;
    if (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') return true;
    return strpos(strtolower($_SERVER['HTTP_CF_VISITOR'] ?? ''), '"https"') !== false;
}

/* V-10: sidik jari kata sandi disimpan di sesi saat login. Jika kata sandi diganti
   (oleh pelanggan, atau admin untuk pekerja), sidik jari berubah dan sesi lama ditolak. */
function sandi_fingerprint($hashSandi)
{
    return hash('sha256', (string)$hashSandi);
}

function sesi_sandi_valid()
{
    global $koneksi;
    if (!$koneksi) return true;   // Jangan tendang user saat koneksi DB sedang bermasalah sesaat

    $peran = peran_login();
    if ($peran === 'admin') return true;   // admin tidak punya fitur ganti sandi di aplikasi
    if ($peran === 'pekerja') {
        $akun = db_satu("SELECT password FROM pekerja WHERE id = ?", 'i', [(int)($_SESSION['pekerja_id'] ?? 0)]);
    } else {
        $akun = db_satu("SELECT password FROM customer WHERE email = ? AND deleted_at IS NULL", 's', [$_SESSION['uid'] ?? '']);
    }
    if ($akun === false) return true;   // Query gagal sesaat -> pertahankan sesi
    return (bool)$akun && hash_equals((string)($_SESSION['sandi_fp'] ?? ''), sandi_fingerprint($akun['password']));
}

/* Mengosongkan sesi lalu mengalihkan ke halaman masuk (dengan pesan opsional) */
function paksa_keluar($tujuan, $pesan = '')
{
    $_SESSION = [];
    session_destroy();
    session_start();
    if ($pesan !== '') flash_set('toast', $pesan);
    header('Location: ' . $tujuan);
    exit;
}

/* Format kartu estimasi: 5000 -> Rp. 5.000 */
function rupiah_titik($n)
{
    return 'Rp. ' . number_format((int)$n, 0, ',', '.');
}

/* Mengubah angka menjadi format rupiah: 17000 -> Rp17.000 */
function rupiah($n)
{
    return 'Rp' . number_format((int)$n, 0, ',', '.');
}

/* Tanggal bahasa Indonesia: 9 Oktober 2026 */
function tanggal_id($ts = null)
{
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
              'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $ts = $ts ?: time();
    return date('j', $ts) . ' ' . $bulan[(int)date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/* ---------- 3. Login & akses halaman ---------- */

/* Peran akun yang sedang login: 'user'/'customer', 'pekerja', atau 'admin' */
function peran_login()
{
    $role = $_SESSION['role'] ?? 'user';
    if ($role === 'admin') return 'admin';
    if ($role === 'pekerja') return 'pekerja';
    return 'user';
}

/* Halaman awal sesuai peran (dipanggil dari folder halaman di dalam php/) */
function halaman_awal()
{
    $peran = peran_login();
    if ($peran === 'admin') return '../admin/admin.php';
    if ($peran === 'pekerja') return '../pekerja/pekerja.php';
    return '../dashboard/dashboard.php';
}

/* Dipasang di halaman CUSTOMER (User); selain customer dialihkan ke halaman masing-masing */
function wajib_login()
{
    if (empty($_SESSION['user']) || (peran_login() === 'user' && empty($_SESSION['uid']))) {
        header('Location: ../login/login.php');
        exit;
    }
    if (!empty($_SESSION['user']) && !sesi_sandi_valid()) {
        paksa_keluar('../login/login.php', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
    }
    if (peran_login() === 'admin') {
        header('Location: ../admin/admin.php');
        exit;
    }
    if (peran_login() === 'pekerja') {
        header('Location: ../pekerja/pekerja.php');
        exit;
    }
}

/* Dipasang di halaman PEKERJA; selain pekerja tidak boleh masuk */
function wajib_pekerja()
{
    if (empty($_SESSION['user'])) {
        header('Location: ../login/login.php?sebagai=staf&peran=pekerja');
        exit;
    }
    if (peran_login() !== 'pekerja') {
        header('Location: ' . halaman_awal());
        exit;
    }
    if (!sesi_sandi_valid()) {
        paksa_keluar('../login/login.php?sebagai=staf&peran=pekerja', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
    }
    /* Akun dinonaktifkan / dihapus admin saat sesi masih berjalan -> keluarkan sekarang juga */
    if (!db_pekerja_aktif((int)($_SESSION['pekerja_id'] ?? 0))) {
        $_SESSION = [];
        session_destroy();
        session_start();
        flash_set('toast', 'Akun pekerja Anda dinonaktifkan oleh admin.');
        header('Location: ../login/login.php?sebagai=staf&peran=pekerja');
        exit;
    }
}

/* Dipasang di halaman ADMIN; selain admin tidak boleh masuk */
function wajib_admin()
{
    if (empty($_SESSION['user'])) {
        header('Location: ../login/login.php?sebagai=staf&peran=admin');
        exit;
    }
    if (peran_login() !== 'admin') {
        header('Location: ' . halaman_awal());
        exit;
    }
}

/* Dipasang di halaman masuk/daftar; sudah login -> langsung ke beranda sesuai peran */
function sudah_login_ke_dashboard()
{
    if (!empty($_SESSION['user'])) {
        header('Location: ' . halaman_awal());
        exit;
    }
}

/* Email mahasiswa harus berbentuk nama.fakultas@krw.horizon.ac.id
   (domain = DOMAIN_EMAIL_USER di config.php; bagian depan minimal "nama.fakultas",
   boleh lebih dari satu titik, mis. shyam.adjie.fict) */
function email_kampus_valid($email)
{
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    [$lokal, $domain] = explode('@', $email, 2);
    return strtolower($domain) === DOMAIN_EMAIL_USER
        && preg_match('/^[A-Za-z0-9]+(\.[A-Za-z0-9]+)+$/', $lokal) === 1;
}

/* Cek kata sandi terhadap hash di database */
function password_cocok($input, $tersimpan)
{
    return password_verify($input, (string)$tersimpan);
}

/* Aturan kata sandi baru: minimal 10 karakter, ada huruf, angka, dan simbol.
   Hasil: '' bila sudah memenuhi, atau pesan galat. */
function sandi_galat($password)
{
    if (strlen($password) < 10
        || !preg_match('/[A-Za-z]/', $password)
        || !preg_match('/[0-9]/', $password)
        || !preg_match('/[\W_]/', $password)) {
        return 'Kata sandi minimal 10 karakter dan harus mengandung kombinasi huruf, angka, serta simbol.';
    }
    return '';
}

/* ---------- 4. Pesan sekali tampil (flash) ---------- */

/* Token anti-CSRF untuk formulir yang mengubah data (batal, terima pesanan, kelola pekerja) */

/* ---------- Email & OTP ---------- */

/* Kirim email via Mailgun cURL API (legacy) */
function kirim_email($to, $subject, $htmlBody, $textBody = '')
{
    $apiKey     = MAILGUN_KEY;
    $domain     = MAILGUN_DOMAIN;
    $apiUrl     = "https://api.mailgun.net/v3/{$domain}/messages";

    $postData = [
        'from'    => "Student Savior <postmaster@{$domain}>",
        'to'      => $to,
        'subject' => $subject,
        'html'    => $htmlBody,
        'text'    => $textBody ?: strip_tags($htmlBody)
    ];

    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPAUTH, CURLAUTH_BASIC);
    curl_setopt($ch, CURLOPT_USERPWD, "api:{$apiKey}");
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        error_log('Mailgun cURL Error: ' . $err);
        return false;
    }

    if ($httpCode >= 200 && $httpCode < 300) {
        return true;
    } else {
        error_log('Mailgun API Error (HTTP ' . $httpCode . '): ' . $response);
        return false;
    }
}

/* Kirim email via PHPMailer + SMTP (Gmail App Password dari config.local.php) */
function kirim_email_smtp($to, $subject, $htmlBody, $textBody = '')
{
    // Validasi config SMTP
    if (!defined('SMTP_USER') || !SMTP_USER || !defined('SMTP_PASS') || !SMTP_PASS) {
        error_log('SMTP config tidak lengkap (SMTP_USER/SMTP_PASS kosong)');
        return false;
    }

    $mail = new PHPMailer(true);
    try {
        $mail->isSMTP();
        $mail->Host       = SMTP_HOST;
        $mail->SMTPAuth   = true;
        $mail->Username   = SMTP_USER;
        $mail->Password   = SMTP_PASS;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
        $mail->Port       = SMTP_PORT;
        $mail->CharSet    = 'UTF-8';

        $mail->setFrom(SMTP_FROM ?: SMTP_USER, SMTP_FROMNAME);
        $mail->addAddress($to);
        $mail->Subject = $subject;
        $mail->isHTML(true);
        $mail->Body    = $htmlBody;
        $mail->AltBody = $textBody ?: strip_tags($htmlBody);

        $mail->send();
        return true;
    } catch (Exception $e) {
        error_log('PHPMailer SMTP Error: ' . $mail->ErrorInfo);
        return false;
    }
}

/* Generate kode OTP 8 digit */
function generate_otp()
{
    return str_pad(random_int(0, 99999999), 8, '0', STR_PAD_LEFT);
}

/* ---------- 4. Pesan sekali tampil (flash) ---------- */
/* Token anti-CSRF untuk formulir yang mengubah data (batal, terima pesanan, kelola pekerja) */
function csrf_token()
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field()
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_ok()
{
    return isset($_POST['csrf'], $_SESSION['csrf']) && hash_equals($_SESSION['csrf'], (string)$_POST['csrf']);
}

/* Menyimpan pesan; akan tampil sekali di halaman berikutnya */
function flash_set($key, $val)
{
    $_SESSION['flash'][$key] = $val;
}

/* Mengambil pesan lalu menghapusnya */
function flash_get($key)
{
    $v = $_SESSION['flash'][$key] ?? null;
    unset($_SESSION['flash'][$key]);
    return $v;
}

/* Cek apakah request berasal dari fetch/AJAX */
function is_ajax_request()
{
    return strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
}

/* Kirim respons JSON lalu hentikan eksekusi */
function kirim_json(array $data, $status = 200)
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
    }
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/* Alert merah bila database belum terhubung ($db_error dari koneksi.php) */
function alert_db()
{
    global $db_error;
    if (!empty($db_error)) {
        echo '<div class="alert err" role="alert">' . icon('alert', 18)
           . '<span>' . e($db_error) . '</span></div>';
    }
}

/* ---------- 5. Ikon & logo ---------- */

/* Ikon dari folder assets/ (SVG milik Anda), diwarnai lewat CSS mask
   sehingga warnanya mengikuti warna teks (currentColor).
   Format: 'nama-ikon' => 'nama-file.svg' */
function icon_aset()
{
    return [
        'menu'      => 'menu_hamburger.svg',
        'bell'      => 'icon_notifikasi.svg',
        'pin'       => 'icon_poin_lokasi.svg',
        'nav'       => 'icon_arrow.svg',
        'eyeoff'    => 'icon_mata.svg',
        'eye'       => 'icon_mata_buka.svg',
        'door'      => 'icon_keluar.svg',
        'user'      => 'person_icon.svg',
        'bag'       => 'icon_jastip.svg',
        'bike'      => 'icon_anjem.svg',
        'doc'       => 'icon_administrasi.svg',
        'check'     => 'check_icon.svg',
        'insta'     => 'icon_instagram.svg',
        'history'   => 'invoice_icon.svg',
        'help'      => 'icon_headset.svg',
        'logout'    => 'icon_keluar.svg',
        'lock'      => 'icon_key.svg',
        'cart'      => 'cart_icon.svg',
        'paper'     => 'paper_icon.svg',
        'usersearch' => 'user_search_icon.svg',
        'handshake' => 'handshake_icon.svg',
        'home'      => 'home_icon.svg',
        'pencil'    => 'icon_pencil.svg',
        'cal'       => 'icon_booking.svg',
        'booking'   => 'icon_booking.svg',
    ];
}

/* Logo horizontal (ikon + tulisan). Warna mengikuti `color` elemen induk. */
function logo_horizontal($lebar = 150)
{
    $url = '../../../assets/logo_student-savior.svg';
    return '<span class="mi" role="img" aria-label="Student Savior" '
         . 'style="--m:url(' . $url . ');width:' . (int)$lebar . 'px;aspect-ratio:518/136"></span>';
}

/* Logo bertumpuk (ikon di atas, tulisan di bawah) — dipakai di splash */
function logo_stack($lebar = 190)
{
    $ikon  = '../../../assets/logo_icon.svg';
    $teks  = '../../../assets/logo_text.svg';
    return '<span class="logo-stack" role="img" aria-label="Student Savior" '
         . 'style="width:' . (int)$lebar . 'px">'
         . '<span class="mi" style="--m:url(' . $ikon . ');aspect-ratio:588/549"></span>'
         . '<span class="mi" style="--m:url(' . $teks . ');aspect-ratio:370/136"></span>'
         . '</span>';
}

/* Mencetak ikon. Urutan: gambar khusus -> SVG dari assets -> SVG bawaan di bawah */
function icon($name, $size = 22)
{
    $aset = icon_aset();

    // Dua ikon ini berwarna, jadi dipakai sebagai gambar biasa
    $gambar = ['users' => 'icon_mahasiswa_aktif.svg', 'phone' => 'icon_telepon.svg'];
    if (isset($gambar[$name])) {
        return '<img class="ic" src="../../assets/' . $gambar[$name] . '" '
             . 'width="' . $size . '" height="' . $size . '" alt="">';
    }

    // Ikon dari folder assets (dapat diwarnai)
    if (isset($aset[$name])) {
        return '<span class="mi" aria-hidden="true" style="--m:url(../../../assets/'
             . $aset[$name] . ');width:' . $size . 'px;height:' . $size . 'px"></span>';
    }

    // Cadangan: SVG garis sederhana (hanya path-nya)
    $path = [
        'back'  => '<path d="M19 12H5M11 6l-6 6 6 6"/>',
        'close' => '<path d="M6 6l12 12M18 6L6 18"/>',
        'alert' => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5.5M12 16.5v.01"/>',
        'plus'  => '<path d="M12 5v14M5 12h14"/>',
        'minus' => '<path d="M5 12h14"/>',
        'upload' => '<path d="M12 16V5M7 10l5-5 5 5M5 19h14"/>',
        'mail'  => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 7l9 6 9-6"/>',
    ];
    $d = $path[$name] ?? '';

    return '<svg class="ic" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" '
         . 'fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" '
         . 'stroke-linejoin="round" aria-hidden="true">' . $d . '</svg>';
}

/* Memeriksa link lokasi dari pemesan: harus URL http(s) yang valid.
   Hasil: link yang sudah dirapikan, atau '' bila tidak valid. */
function link_lokasi_valid($link)
{
    $link = trim((string)$link);
    if ($link === '' || mb_strlen($link) > 500) {
        return '';
    }
    if (!filter_var($link, FILTER_VALIDATE_URL) || !preg_match('#^https://#i', $link)) {
        return '';
    }
    $host = strtolower((string)parse_url($link, PHP_URL_HOST));
    $path = (string)parse_url($link, PHP_URL_PATH);

    /* Hanya tautan Google Maps: maps.app.goo.gl/<kode>, goo.gl/maps/<kode>,
       google.<tld>/maps/..., maps.google.<tld>/... */
    $ok = false;
    if ($host === 'maps.app.goo.gl') {
        $ok = strlen(trim($path, '/')) > 0;
    } elseif ($host === 'goo.gl') {
        $ok = strpos($path, '/maps') === 0;
    } elseif (preg_match('/^(www\.)?google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host)) {
        $ok = strpos($path, '/maps') === 0;
    } elseif (preg_match('/^maps\.google\.[a-z]{2,3}(\.[a-z]{2})?$/', $host)) {
        $ok = true;
    }
    return $ok ? $link : '';
}

/* Kelas warna untuk label status pesanan */
function status_kelas($status)
{
    if ($status === 'Pesanan Tiba' || $status === 'Pesanan Diterima') return 'done';
    if ($status === 'Dibatalkan') return 'bad';
    return '';
}

/* ---------- 6. Potongan tampilan bersama ---------- */

/* Kepala card halaman masuk/daftar/OTP/sandi: logo + judul + keterangan.
   Dipakai SEMUA halaman auth supaya posisi & ukuran logo/teks selalu sama. */
function auth_kepala($judul, $ket = '')
{
    echo '<img class="auth-logo" src="../../assets/logo_icon_biru.svg" alt="Student Savior">';
    echo '<h1 class="auth-title">' . $judul . '</h1>';
    echo '<p class="auth-sub">' . $ket . '</p>';
}

/* Tombol mata (tampil/sembunyikan kata sandi) */
function tombol_mata()
{
    return '<button class="eye" type="button" aria-label="Tampilkan kata sandi">'
         . '<span class="on">' . icon('eyeoff', 20) . '</span>'
         . '<span class="off">' . icon('eye', 20) . '</span></button>';
}
