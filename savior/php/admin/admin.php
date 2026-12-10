<?php
/* ==========================================================
   ADMIN — dashboard admin: tambah pekerja, daftar pekerja,
   dan pesanan masuk (struk pelanggan) yang bisa diterima.
   Hanya akun dengan role 'admin' yang bisa masuk (wajib_admin()).
   Tampilan : admin.html   |   Gaya : admin.css (+ dashboard.css)
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
require __DIR__ . '/../shared/staf_komponen.php';   // staf_tab(), staf_kartu_pesanan()
require __DIR__ . '/../shared/sheet.php';
define('STAF', true);
include __DIR__ . '/../koneksi.php';        // menyiapkan $koneksi & $db_error
wajib_admin();                              // bukan admin -> ditolak

$nama      = $_SESSION['nama'] ?? $_SESSION['user'];
$layanan   = layanan_pekerja();             // [id => nama] pilihan layanan pekerja
$errTambah   = '';                            // pesan galat formulir tambah pekerja
$errCustomer = '';                            // pesan galat formulir tambah customer
$lama        = ['nama' => '', 'layanan' => [], 'gender' => '', 'email' => ''];   // isian dipertahankan bila galat
$lamaCust    = ['nama' => '', 'email' => ''];
$redirectTab = '';

/* ---------- Proses formulir (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi       = $_POST['aksi'] ?? '';
    $pesan      = null;
    $ajaxOk     = false;
    $kredensial = null;

    if (!csrf_ok()) {
        $pesan = 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.';
        if (is_ajax_request()) kirim_json(['ok' => false, 'pesan' => $pesan], 403);
    } elseif ($aksi === 'tambahpekerja') {
        $lama = [
            'nama'    => preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? '')),
            'layanan' => array_values(array_intersect(array_keys($layanan), (array)($_POST['layanan'] ?? []))),
            'gender'  => $_POST['gender'] ?? '',
            'email'   => strtolower(trim($_POST['email'] ?? '')),
        ];
        $sandiInput = trim($_POST['password'] ?? '');
        if (mb_strlen($lama['nama']) < 2 || mb_strlen($lama['nama']) > 100 || !preg_match("/^[\p{L}][\p{L} .,'-]*$/u", $lama['nama'])) {
            $errTambah = 'Nama pekerja harus 2-100 karakter dan hanya berisi huruf.';
        } elseif (!$lama['layanan']) {
            $errTambah = 'Pilih minimal satu kategori layanan.';
        } elseif (!in_array($lama['gender'], ['L', 'P'], true)) {
            $errTambah = 'Pilih jenis kelamin.';
        } elseif (!filter_var($lama['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($lama['email']) > 100) {
            $errTambah = 'Masukkan alamat email yang valid (maksimal 100 karakter).';
        } elseif ($sandiInput !== '' && strlen($sandiInput) < 8) {
            $errTambah = 'Kata sandi minimal 8 karakter.';
        } else {
            $hasil = tambah_pekerja($lama['nama'], $lama['layanan'], $lama['gender'], $lama['email'], (int)($_SESSION['uid'] ?? 0), $sandiInput);
            if ($hasil === 'duplikat_email') {
                $errTambah = 'Email tersebut sudah terdaftar di sistem (sebagai customer, pekerja, atau admin).';
            } elseif (!is_array($hasil)) {
                $errTambah = 'Pekerja gagal disimpan. Periksa koneksi database lalu coba lagi.';
            } else {
                $ajaxOk = true;
                $kredensial = ['email' => $lama['email'], 'password' => $hasil['password'], 'label' => 'Pekerja'];
                $pesan = 'Pekerja "' . $lama['nama'] . '" berhasil didaftarkan! Kata sandi: ' . $hasil['password'];
            }
        }
    } elseif ($aksi === 'gantisandi') {
        $idPek = (int)($_POST['id'] ?? 0);
        $sandiBaru = trim((string)($_POST['password_baru'] ?? ''));
        $pesan = admin_ganti_sandi_pekerja($idPek, $sandiBaru);
        $ajaxOk = strpos($pesan, 'berhasil') !== false;
        if ($ajaxOk) {
            $rowPek = db_satu("SELECT email FROM pekerja WHERE id = ?", 'i', [$idPek]);
            if ($rowPek) $kredensial = ['email' => $rowPek['email'], 'password' => $sandiBaru, 'label' => 'Pekerja'];
        }
    } elseif ($aksi === 'tambahcustomer') {
        $lamaCust = [
            'nama'  => preg_replace('/\s+/', ' ', trim($_POST['nama'] ?? '')),
            'email' => strtolower(trim($_POST['email'] ?? '')),
        ];
        $sandiInput = trim($_POST['password'] ?? '');
        if (mb_strlen($lamaCust['nama']) < 2 || mb_strlen($lamaCust['nama']) > 100 || !preg_match("/^[\p{L}][\p{L} .,'-]*$/u", $lamaCust['nama'])) {
            $errCustomer = 'Nama customer harus 2-100 karakter dan hanya berisi huruf.';
        } elseif (!filter_var($lamaCust['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($lamaCust['email']) > 100) {
            $errCustomer = 'Masukkan alamat email yang valid (maksimal 100 karakter).';
        } elseif ($sandiInput !== '' && strlen($sandiInput) < 8) {
            $errCustomer = 'Kata sandi minimal 8 karakter.';
        } else {
            $hasil = tambah_customer_admin($lamaCust['nama'], $lamaCust['email'], $sandiInput);
            if ($hasil === 'duplikat_email') {
                $errCustomer = 'Email tersebut sudah terdaftar di sistem (sebagai customer, pekerja, atau admin).';
            } elseif (!is_array($hasil)) {
                $errCustomer = 'Customer gagal disimpan. Periksa koneksi database lalu coba lagi.';
            } else {
                $ajaxOk = true;
                $kredensial = ['email' => $lamaCust['email'], 'password' => $hasil['password'], 'label' => 'Customer'];
                $pesan = 'Customer "' . $lamaCust['nama'] . '" berhasil dibuat! Kata sandi: ' . $hasil['password'];
                $redirectTab = 'customer';
            }
        }
    } elseif ($aksi === 'gantisandi_customer') {
        $emailCust = strtolower(trim($_POST['email'] ?? ''));
        $sandiBaru = trim((string)($_POST['password_baru'] ?? ''));
        $pesan = admin_ganti_sandi_customer($emailCust, $sandiBaru);
        $ajaxOk = strpos($pesan, 'berhasil') !== false;
        if ($ajaxOk) {
            $kredensial = ['email' => $emailCust, 'password' => $sandiBaru, 'label' => 'Customer'];
        }
        $redirectTab = 'customer';
    } elseif ($aksi === 'ubahlayanan') {
        // Admin tidak lagi boleh mengubah layanan pekerja. Layanan diatur oleh pekerja sendiri.
        $pesan = 'Admin tidak dapat mengubah layanan pekerja. Layanan diatur oleh pekerja yang bersangkutan.';
    } elseif ($aksi === 'aktif') {
        $nyala = ($_POST['nilai'] ?? '') === '1';
        $ajaxOk = ubah_aktif_pekerja((int)($_POST['id'] ?? 0), $nyala);
        $pesan = $ajaxOk
            ? ($nyala ? 'Pekerja diaktifkan.' : 'Pekerja dinonaktifkan.')
            : 'Status pekerja gagal diubah.';
    } elseif ($aksi === 'hapus') {
        $ajaxOk = hapus_pekerja((int)($_POST['id'] ?? 0));
        $pesan = $ajaxOk ? 'Pekerja dihapus.' : 'Pekerja gagal dihapus.';
    } elseif ($aksi === 'terima') {
        $hasilTerima = terima_pesanan((int)($_POST['id'] ?? 0), (int)($_POST['pekerja_id'] ?? 0));
        $pesanTerima = [
            'ok'      => 'Pesanan diterima dan ditugaskan ke pekerja.',
            'pekerja' => 'Pekerja tidak aktif atau tidak melayani kategori pesanan ini.',
            'status'  => 'Pesanan tidak bisa diterima (sudah dibatalkan atau sudah diproses).',
        ];
        $pesan = $pesanTerima[$hasilTerima] ?? $pesanTerima['status'];
    } elseif ($aksi === 'status') {
        $baru  = (string)($_POST['status'] ?? '');
        $pesan = in_array($baru, [STATUS_ONPROG, STATUS_COMPLETED], true)
              && ubah_status_pesanan((int)($_POST['id'] ?? 0), $baru)
            ? 'Status pesanan diperbarui.'
            : 'Status pesanan tidak bisa diubah ke tahap itu.';
    }

    if (is_ajax_request()) {
        $errMsg = $errTambah ?: ($errCustomer ?: ($pesan ?? 'Permintaan gagal diproses.'));
        kirim_json([
            'ok'         => $ajaxOk && $errTambah === '' && $errCustomer === '',
            'pesan'      => $errMsg,
            'kredensial' => $kredensial,
        ]);
    }

    if ($pesan !== null && $errTambah === '' && $errCustomer === '') {
        flash_set('toast', $pesan);
        if ($kredensial) flash_set('kredensial', $kredensial);
        header('Location: admin.php' . ($redirectTab !== '' ? '?tab=' . urlencode($redirectTab) : ''));
        exit;
    }
}

$toast      = flash_get('toast');
$kredensial = flash_get('kredensial');
$pekerja = daftar_pekerja(false);                                   // semua pekerja (aktif & nonaktif)
$customers = db_semua_customer();                                   // semua customer aktif
$nAktif  = count(array_filter($pekerja, fn($w) => $w['aktif']));    // "Mahasiswa Tersedia"
$ringkasan = ringkasan_layanan_aktif();                              // rincian per layanan
$pesanan = semua_pesanan_admin();                                   // struk semua pelanggan
$nMenunggu = count(array_filter($pesanan, fn($o) => $o['status'] === STATUS_MENUNGGU));

/* Tab navigasi: Pekerja | Customer | Pesanan Hari Ini | Riwayat */
$tabs = ['pekerja' => 'Pekerja Aktif', 'customer' => 'Customer', 'hariini' => 'Pesanan Hari Ini', 'riwayat' => 'Riwayat'];
$tab  = $errCustomer !== '' ? 'customer' : ($_GET['tab'] ?? 'pekerja');
if (!isset($tabs[$tab])) $tab = 'pekerja';
$pesananHariIni = array_values(array_filter($pesanan, fn($o) => date('Ymd', $o['waktu']) === date('Ymd')));

$judul = 'Dashboard Admin';
$css   = ['dashboard/dashboard.css', 'admin/admin.css'];

/* Popup chat pesanan (baca saja untuk admin): ?p=chat&id=<id struk> */
$p = $_GET['p'] ?? '';
$chatOrder = null;
if ($p === 'chat') {
    foreach ($pesanan as $o) {
        if ($o['id'] === (int)($_GET['id'] ?? 0)) { $chatOrder = $o; break; }
    }
    if (!$chatOrder) {
        flash_set('toast', 'Chat untuk pesanan ini tidak ditemukan.');
        header('Location: admin.php');
        exit;
    }
    $peran = 'admin';
    $saya  = $_SESSION['user'] ?? '';
    $kembali = 'admin.php';
    $css[] = 'shared/css/sheet.css';
    $css[] = 'popup/chat/chat.css';
}

include __DIR__ . '/admin.html';
