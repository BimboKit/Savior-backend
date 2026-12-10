<?php
/* ==========================================================
   PEKERJA — halaman portal untuk mahasiswa pekerja / savior
   Melihat tugas yang ditugaskan, mengambil pesanan (self-assign),
   mengubah status pengerjaan, melepas task, dan mengatur layanan.
   Hanya akun dengan role 'pekerja' yang bisa masuk (wajib_pekerja()).
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
require __DIR__ . '/../shared/sheet.php';
define('STAF', true);
include __DIR__ . '/../koneksi.php';
wajib_pekerja();

$pekerjaId = (int)($_SESSION['pekerja_id'] ?? 0);
$userEmail = $_SESSION['user'] ?? '';
$pekerjaAkun = db_cari_pekerja($userEmail);

// Jika belum ketemu via email user, coba cari via id
if (!$pekerjaAkun && $pekerjaId > 0) {
    $pekerjaAkun = db_satu("SELECT id, email, fullname, nim, jenis_kelamin, status_aktif, layanan FROM pekerja WHERE id = ?", 'i', [$pekerjaId]);
}

$namaPekerja  = $pekerjaAkun['fullname'] ?? $_SESSION['nama'] ?? 'Pekerja';
$nimPekerja   = !empty($pekerjaAkun['nim']) ? $pekerjaAkun['nim'] : '-';
$emailPekerja = $pekerjaAkun['email'] ?? $userEmail;

$semuaLayanan = layanan_pekerja();
$pekerjaKunciLayanan = array_filter(explode(',', (string)($pekerjaAkun['layanan'] ?? '')));
$pekerjaLayananMap = array_intersect_key($semuaLayanan, array_flip($pekerjaKunciLayanan));

/* ---------- Proses formulir (POST) ---------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_ok()) {
        if (is_ajax_request()) kirim_json(['ok' => false, 'pesan' => 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.'], 403);
        flash_set('toast', 'Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
        header('Location: pekerja.php');
        exit;
    }

    $aksi  = $_POST['aksi'] ?? '';
    $pesan = null;
    $ajaxOk = false;

    if ($aksi === 'ambil') {
        $hasil = pekerja_ambil_pesanan((int)($_POST['id'] ?? 0), $pekerjaId);
        $ajaxOk = ($hasil === 'ok');
        $pesanMap = [
            'ok'                  => 'Pesanan berhasil diambil! Silakan segera proses pesanan.',
            'sibuk'               => 'Selesaikan atau lepas tugas aktif Anda terlebih dahulu sebelum mengambil pesanan lain.',
            'tidak_tersedia'      => 'Pesanan ini sudah tidak tersedia atau telah diambil pekerja lain.',
            'nonaktif'            => 'Akun pekerja Anda dinonaktifkan oleh admin, jadi tidak dapat mengambil pesanan.',
            'layanan_tidak_cocok' => 'Pesanan ini tidak sesuai dengan kategori layanan yang Anda aktifkan.',
            'gagal'               => 'Gagal mengambil pesanan. Coba lagi beberapa saat lagi.',
        ];
        $pesan = $pesanMap[$hasil] ?? 'Gagal memproses pesanan.';
    } elseif ($aksi === 'status') {
        $statusTujuan = (string)($_POST['status'] ?? '');
        if (in_array($statusTujuan, [STATUS_ONPROG, STATUS_COMPLETED], true)) {
            $ajaxOk = pekerja_ubah_status((int)($_POST['id'] ?? 0), $pekerjaId, $statusTujuan);
            $pesan = $ajaxOk
                ? 'Status pesanan berhasil diperbarui.'
                : 'Status pesanan tidak dapat diubah ke tahap tersebut.';
        } else {
            $pesan = 'Status tidak valid.';
        }
    } elseif ($aksi === 'lepas') {
        $alasan = trim((string)($_POST['alasan'] ?? ''));
        if ($alasan === '') {
            $pesan = 'Harap sertakan alasan melepas pesanan.';
        } else {
            $hasil = pekerja_lepas_pesanan((int)($_POST['id'] ?? 0), $pekerjaId, $alasan);
            $ajaxOk = ($hasil === 'ok');
            $pesan = $ajaxOk
                ? 'Pesanan telah dilepas dan dikembalikan ke antrean.'
                : 'Gagal melepas pesanan. Periksa kembali status pesanan.';
        }
    } elseif ($aksi === 'ubahlayanan') {
        $layananBaru = (array)($_POST['layanan'] ?? []);
        $pesan = pekerja_ubah_layanan_sendiri($pekerjaId, $layananBaru);
        $ajaxOk = true;
    }

    if (is_ajax_request()) {
        kirim_json(['ok' => $ajaxOk, 'pesan' => $pesan ?? 'Permintaan diproses.']);
    }

    if ($pesan !== null) {
        flash_set('toast', $pesan);
    }
    header('Location: pekerja.php');
    exit;
}

$toast = flash_get('toast');

// Data pesanan untuk pekerja
$semuaDitugaskan = db_struk_pekerja_ditugaskan($pekerjaId);
$tugasAktif      = array_values(array_filter($semuaDitugaskan, fn($o) => in_array($o['status_db'], ['ACCEPTED', 'ON_PROGRESS'], true)));
$tugasSelesai    = array_values(array_filter($semuaDitugaskan, fn($o) => $o['status_db'] === 'COMPLETED'));
$sedangSibuk     = !empty($tugasAktif);

// Pesanan PENDING yang dapat diambil sendiri oleh pekerja
$pesananTersedia = db_struk_tersedia_pekerja($pekerjaId);

$pollSig = md5(json_encode([
    array_map(fn($o) => [$o['id'], $o['status_db']], $tugasAktif),
    array_map(fn($o) => $o['id'], $pesananTersedia),
]));
if (($_GET['ajax'] ?? '') === 'poll') {
    kirim_json(['ok' => true, 'sig' => $pollSig, 'tersedia' => count($pesananTersedia)]);
}

$judul = 'Dashboard Pekerja';
$css   = ['dashboard/dashboard.css', 'pekerja/pekerja.css'];

/* Popup chat pesanan: ?p=chat&id=<id struk>, hanya untuk pesanan yang ditugaskan ke pekerja ini */
$p = $_GET['p'] ?? '';
$chatOrder = null;
if ($p === 'chat') {
    foreach ($semuaDitugaskan as $o) {
        if ($o['id'] === (int)($_GET['id'] ?? 0)) { $chatOrder = $o; break; }
    }
    if (!$chatOrder || $chatOrder['status_db'] === 'CANCELLED') {
        flash_set('toast', 'Chat untuk pesanan ini tidak tersedia.');
        header('Location: pekerja.php');
        exit;
    }
    $peran = 'pekerja';
    $saya  = $userEmail;
    $kembali = 'pekerja.php';
    $css[] = 'shared/css/sheet.css';
    $css[] = 'popup/chat/chat.css';
}

include __DIR__ . '/pekerja.html';

