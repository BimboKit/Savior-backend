<?php
/* ==========================================================
   LOGIN — halaman masuk (email + kata sandi dalam satu form)
   Dua pintu masuk (dari onboarding): pelanggan (tabel customer) dan staf (tab Pekerja | Admin).
   Tampilan : login.html   |   Gaya : login.css
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
sudah_login_ke_dashboard();                 // sudah login? langsung ke beranda
include __DIR__ . '/../koneksi.php';        // menyiapkan $koneksi & $db_error

$error  = flash_get('toast') ?: '';        // pesan salah di bawah kolom sandi (atau info dari sesi sebelumnya)
$email  = '';
$sukses = flash_get('sukses');

/* Dua pintu masuk dari halaman onboarding:
     sebagai=pelanggan (bawaan) -> hanya mahasiswa (tabel customer), ada tautan Daftar & Lupa sandi
     sebagai=staf               -> tab Pekerja | Admin */
$akses = ($_POST['sebagai'] ?? $_GET['sebagai'] ?? 'pelanggan') === 'staf' ? 'staf' : 'pelanggan';
$tab   = ($_POST['peran'] ?? $_GET['peran'] ?? 'pekerja') === 'admin' ? 'admin' : 'pekerja';   // tab pada mode staf
$peran = $akses === 'pelanggan' ? 'user' : $tab;                                               // user | pekerja | admin

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        $error = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
    } else {
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $password = $_POST['password'] ?? '';

        if ($peran === 'user' || $peran === 'pekerja') {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Masukkan alamat email yang valid.';
            } else {
                // Pintu pelanggan hanya mengecek customer; pintu staf (tab Pekerja) hanya mengecek pekerja
                $cust = $peran === 'user'    ? db_cari_customer_login($email) : null;
                $pek  = $peran === 'pekerja' ? db_cari_pekerja($email)        : null;

                if ($cust) {
                    // Alur Customer
                    $lock = db_cek_lockout_customer($email);
                    if ($lock['locked']) {
                        $menit = ceil($lock['remaining_seconds'] / 60);
                        $error = "Akun terkunci sementara. Coba lagi dalam $menit menit.";
                    } elseif (db_verifikasi_password($email, $password, 'customer')) {
                        db_login_sukses_customer($email);
                        session_regenerate_id(true);
                        $_SESSION['uid']  = $cust['email'];
                        $_SESSION['user'] = $cust['email'];
                        $_SESSION['nama'] = $cust['fullname'];
                        $_SESSION['sandi_fp'] = sandi_fingerprint($cust['password']);
                        $_SESSION['role'] = 'user';
                        header('Location: ' . halaman_awal());
                        exit;
                    } else {
                        db_login_gagal_customer($email);
                        $error = 'Email atau kata sandi salah.';
                    }
                } elseif ($pek) {
                    // Alur Pekerja
                    if ((int)$pek['status_aktif'] !== 1) {
                        $error = 'Akun pekerja Anda sedang dinonaktifkan oleh admin.';
                    } elseif (db_verifikasi_password($email, $password, 'pekerja')) {
                        session_regenerate_id(true);
                        $_SESSION['uid']        = $pek['email'];
                        $_SESSION['user']       = $pek['email'];
                        $_SESSION['nama']       = $pek['fullname'];
                        $_SESSION['pekerja_id'] = (int)$pek['id'];
                        $_SESSION['sandi_fp'] = sandi_fingerprint($pek['password']);
                        $_SESSION['role']       = 'pekerja';
                        header('Location: ' . halaman_awal());
                        exit;
                    } else {
                        $error = 'Email atau kata sandi salah.';
                    }
                } else {
                    $error = 'Email atau kata sandi salah.';
                }
            }
        } else {
            // Tab Admin: cek HANYA tabel admin
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Masukkan email admin yang valid.';
            } else {
                $akun = db_cari_admin($email);
                if (!$akun) {
                    $error = 'Email atau kata sandi salah.';
                } else {
                    $lock = db_cek_lockout_admin($email);
                    if ($lock['locked']) {
                        $menit = ceil($lock['remaining_seconds'] / 60);
                        $error = "Akun terkunci sementara. Coba lagi dalam $menit menit.";
                    } elseif (db_verifikasi_password($email, $password, 'admin')) {
                        db_login_sukses_admin($email);
                        session_regenerate_id(true);
                        $_SESSION['uid']  = $akun['id'];
                        $_SESSION['user'] = $akun['email'];
                        $_SESSION['nama'] = $akun['fullname'];
                        $_SESSION['role'] = 'admin';
                        header('Location: ' . halaman_awal());
                        exit;
                    } else {
                        db_login_gagal_admin($email);
                        $error = 'Email atau kata sandi salah.';
                    }
                }
            }
        }
    }
}

$judul = 'Masuk';
$css   = ['shared/css/auth.css', 'login/login.css'];

include __DIR__ . '/login.html';