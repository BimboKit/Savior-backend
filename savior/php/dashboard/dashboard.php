<?php
require __DIR__ . '/../shared/helpers.php';
include __DIR__ . '/../koneksi.php';        // menyiapkan $koneksi & $db_error
wajib_login();
define('DASHBOARD', true);   // popup hanya boleh dibuka lewat dashboard
require __DIR__ . '/../shared/sheet.php';
require __DIR__ . '/../shared/data_opsi.php';

$nama = $_SESSION['nama'] ?? $_SESSION['user'];

/* ---------- Proses formulir (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        if (is_ajax_request()) kirim_json(['ok' => false, 'pesan' => 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'], 403);
        flash_set('toast', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        header('Location: dashboard.php');
        exit;
    }
    $aksi  = $_POST['aksi'] ?? '';
    $atasNama = $nama;   // selalu nama akun (kolom "Atas Nama" di form hanya tampilan); struk membaca nama akun terbaru lewat email
    $cat   = mb_substr(trim($_POST['catatan'] ?? ''), 0, 200);
    $rute  = trim(trim($_POST['ambil'] ?? '') . ' > ' . trim($_POST['tujuan'] ?? ''), ' >');
    $link  = link_lokasi_valid($_POST['link_lokasi'] ?? '');   // '' bila tidak valid
    $perluLink = in_array($aksi, ['makananlain', 'ambilpaket', 'anjem'], true);
    $id    = null;   // id struk bila berhasil, false bila gagal, null bila aksi tidak dikenal
    $pesan = null;   // pesan khusus (toast) untuk aksi non-pesanan
    $ajaxOk = false;

    if ($perluLink && $link === '') {
        $id = false;
        $pesan = 'Link lokasi tidak valid. Tempel link lengkap (diawali https://), misalnya dari Google Maps.';
    } elseif ($aksi === 'jastip') {
        $menu = menu_jastip();
        $mid = (int)($_POST['item'] ?? 0);
        $qty = max(1, min(20, (int)($_POST['jumlah'] ?? 1)));
        if (isset($menu[$mid])) {
            $m = $menu[$mid];
            $id = tambah_pesanan('jastip-makanan', $m['nama'] . ($qty > 1 ? " ($qty)" : ''), $m['harga'] * $qty, $cat, $atasNama);
        } else {
            $id = false;
            $pesan = 'Menu yang dipilih tidak valid.';
        }
    } elseif ($aksi === 'makananlain') {
        $id = tambah_pesanan('jastip-makanan-lain', trim($_POST['makanan'] ?? '') ?: 'Makanan Lain', TARIF_JASTIP_LAIN_DASAR, $rute . ($cat !== '' ? ' | ' . $cat : ''), $atasNama, $link);
    } elseif ($aksi === 'ambilpaket') {
        $kg = max(0.1, min(30, (float)str_replace(',', '.', $_POST['berat'] ?? '1')));
        $total = TARIF_PAKET_DASAR + (int)ceil($kg) * TARIF_PAKET_KG;
        $id = tambah_pesanan('jastip-paket', 'Ambil Paket/Barang (' . $kg . ' Kg)', $total, $rute . ($cat !== '' ? ' | ' . $cat : ''), $atasNama, $link);
    } elseif ($aksi === 'anjem') {
        $id = tambah_pesanan('anjem', 'Antar Jemput (Motor)', TARIF_ANJEM_MOTOR_DASAR, trim(trim($_POST['jemput'] ?? '') . ' > ' . trim($_POST['antar'] ?? ''), ' >'), $atasNama, $link);
    } elseif ($aksi === 'berkas') {
        $id = tambah_pesanan('urusan', trim($_POST['berkas'] ?? '') ?: 'Urusan Kampus', TARIF_BERKAS_DASAR, trim($_POST['deskripsi'] ?? ''), $atasNama);
    } elseif ($aksi === 'rating') {
        // Penilaian pekerja oleh customer (hanya untuk pesanan COMPLETED milik sendiri)
        $pesan = rating_simpan((int)($_POST['struk_id'] ?? 0), $_POST['nilai'] ?? 0, $_POST['komentar'] ?? '');
    } elseif ($aksi === 'batal') {
        // Pembatalan pesanan sendiri: hanya sah selama status masih "Menunggu Konfirmasi"
        $ajaxOk = batalkan_pesanan((int)($_POST['id'] ?? 0));
        $pesan = $ajaxOk
            ? 'Pesanan berhasil dibatalkan.'
            : 'Pesanan tidak bisa dibatalkan karena sudah diproses admin.';
    } elseif ($aksi === 'ubahnama') {
        $baru = preg_replace('/\s+/', ' ', trim($_POST['nama_baru'] ?? ''));
        if (mb_strlen($baru) < 2 || mb_strlen($baru) > 60 || !preg_match("/^[\p{L}][\p{L} .,'-]*$/u", $baru)) {
            $pesan = 'Nama harus 2-60 karakter dan hanya berisi huruf, spasi, titik, atau tanda hubung.';
        } elseif (db_ubah_nama_customer($_SESSION['uid'], $baru)) {
            $_SESSION['nama'] = $baru;
            $ajaxOk = true;
            $pesan = 'Nama berhasil diperbarui.';
        } else {
            $pesan = 'Nama gagal disimpan. Periksa koneksi database lalu coba lagi.';
        }
    } elseif ($aksi === 'ubahsandi') {
        $sandiLama  = $_POST['sandi_lama'] ?? '';
        $sandiBaru  = trim((string)($_POST['sandi_baru'] ?? ''));
        $konfirmasi = trim((string)($_POST['konfirmasi_sandi'] ?? ''));

        if (!db_verifikasi_password($_SESSION['uid'], $sandiLama, 'customer')) {
            $pesan = 'Kata sandi lama tidak sesuai.';
        } elseif (strlen($sandiBaru) < 8) {
            $pesan = 'Kata sandi baru minimal 8 karakter.';
        } elseif ($sandiBaru !== $konfirmasi) {
            $pesan = 'Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
            if (db_ubah_sandi_customer($_SESSION['uid'], $hash)) {
                // Perbarui sidik jari sandi di sesi agar user tidak otomatis logout setelah ganti sandi sendiri
                $_SESSION['sandi_fp'] = sandi_fingerprint($hash);
                $ajaxOk = true;
                $pesan = 'Kata sandi berhasil diperbarui.';
            } else {
                $pesan = 'Gagal memperbarui kata sandi. Silakan coba lagi.';
            }
        }
    }

    if (is_ajax_request()) {
        kirim_json([
            'ok'    => $ajaxOk || (bool)$id,
            'pesan' => $pesan ?? ($id ? 'Pesanan berhasil dibuat.' : 'Permintaan gagal diproses.'),
            'nama'  => $_SESSION['nama'] ?? $nama,
        ]);
    }

    if ($pesan !== null) {
        flash_set('toast', $pesan);
    } elseif ($id) {
        flash_set('toast', 'Pesanan berhasil dibuat.');
    } elseif ($id === false) {
        flash_set('toast', 'Pesanan gagal disimpan. Periksa koneksi database lalu coba lagi.');
    }
    $kembali = 'dashboard.php';
    if ($aksi === 'ubahnama' || $aksi === 'ubahsandi') $kembali .= '?p=profil';
    elseif ($aksi === 'rating') $kembali .= '?p=rating&id=' . (int)($_POST['struk_id'] ?? 0);   // setelah kirim, tampilkan hasil di popup
    header('Location: ' . $kembali);
    exit;
}

/* ---------- Popup ---------- */
$popup = [   // ?p=<kunci>  =>  folder di popup/ (nama folder = nama file .php/.html/.css)
    'jastip'     => 'jastip',
    'chat'       => 'chat',      // chat per pesanan: ?p=chat&id=<id struk>
    'checkout'   => 'checkout',
    'makananlain' => 'makananlain',
    'anjem'      => 'anjem',
    'urusan'     => 'urusankampus',
    'notifikasi' => 'notifikasi',
    'riwayat'    => 'riwayat',
    'rating'     => 'rating',    // rating pekerja: ?p=rating&id=<id struk> (hanya pesanan selesai)
    'bantuan'    => 'pusatbantuan',
    'profil'     => 'profil',
];
$p = $_GET['p'] ?? '';
if ($p === 'checkout' && !isset(menu_jastip()[(int)($_GET['item'] ?? 0)])) { header('Location: dashboard.php?p=jastip'); exit; }
if ($p === 'notifikasi') { $notifList = daftar_notifikasi(); notif_tandai_dibaca(); }   // daftar diambil dulu, lalu ditandai dibaca
$notifBaru = notif_belum_dibaca();   // titik merah di lonceng

$hariIni = array_values(array_filter(db_struk_customer($_SESSION['uid']), fn($o) => date('Ymd', $o['waktu']) === date('Ymd')));
$pollSig = md5(json_encode([
    $notifBaru,
    array_map(fn($o) => [$o['id'], $o['status_db'], $o['pekerja_id'], $o['rating']], $hariIni),
]));
if (($_GET['ajax'] ?? '') === 'poll') {
    kirim_json(['ok' => true, 'sig' => $pollSig, 'notifBaru' => $notifBaru]);
}
$toast = flash_get('toast');
$pekerjaAktif = daftar_pekerja(true);   // kartu "Layanan Sedang Aktif" (daftar yang bisa dibuka)
$ringkasan    = ringkasan_layanan_aktif();   // jumlah per layanan

$judul = 'Beranda';

// CSS: dashboard + menu; popup yang sedang terbuka menambah css-nya sendiri
$css = ['dashboard/dashboard.css', 'popup/humberger/humberger.css'];
if ($p === 'jastip') $css[] = 'popup/ambilpaket/ambilpaket.css';   // gaya form ambil paket (tab di popup jastip)
// Chat per pesanan: hanya pesanan milik pengguna sendiri dan belum dibatalkan
if ($p === 'chat') {
    $chatOrder = null;
    foreach (db_struk_customer($_SESSION['uid'] ?? '') as $o) {
        if ($o['id'] === (int)($_GET['id'] ?? 0)) { $chatOrder = $o; break; }
    }
    if (!$chatOrder || $chatOrder['status_db'] === 'CANCELLED') {
        flash_set('toast', 'Chat untuk pesanan ini tidak tersedia.');
        header('Location: dashboard.php');
        exit;
    }
}

if ($p === 'rating') {
    // Rating hanya untuk pesanan milik sendiri yang sudah selesai dan punya pekerja
    $ratingOrder = null;
    foreach (db_struk_customer($_SESSION['uid'] ?? '') as $o) {
        if ($o['id'] === (int)($_GET['id'] ?? 0)) { $ratingOrder = $o; break; }
    }
    if (!$ratingOrder || $ratingOrder['status_db'] !== STATUS_COMPLETED || empty($ratingOrder['pekerja_id'])) {
        flash_set('toast', 'Rating hanya bisa diberikan untuk pesanan yang sudah selesai.');
        header('Location: dashboard.php');
        exit;
    }
    $css[] = 'popup/chat/chat.css';   // gaya ringkasan pesanan (.chat-info) di popup rating
}

if (isset($popup[$p])) {
    $css[] = 'shared/css/sheet.css';
    $css[] = 'popup/' . $popup[$p] . '/' . $popup[$p] . '.css';
}

/* Tampilan: lihat dashboard.html (gaya: dashboard.css) */
include __DIR__ . '/dashboard.html';
