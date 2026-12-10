<?php
/* ==========================================================
   SEND CHAT — kirim pesan chat untuk struk tertentu
   Wajib login; validasi kepemilikan struk; CSRF token.
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
include __DIR__ . '/../koneksi.php';

header('Content-Type: application/json');

if (!$koneksi) {
    echo json_encode(['success' => false, 'error' => 'Database error']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Invalid method']);
    exit;
}

// CSRF check (token di header X-CSRF-Token atau body csrf)
$csrfToken = $_POST['csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if (!$csrfToken || !hash_equals($_SESSION['csrf'] ?? '', $csrfToken)) {
    echo json_encode(['success' => false, 'error' => 'Token tidak valid']);
    exit;
}

// Wajib login
if (empty($_SESSION['user'])) {
    echo json_encode(['success' => false, 'error' => 'Belum login']);
    exit;
}

$struk_id = isset($_POST['struk_id']) ? intval($_POST['struk_id']) : 0;
$pesan    = isset($_POST['pesan']) ? trim($_POST['pesan']) : '';

if ($struk_id <= 0 || $pesan === '') {
    echo json_encode(['success' => false, 'error' => 'Data tidak lengkap']);
    exit;
}

// Batasi panjang pesan
if (mb_strlen($pesan) > 2000) {
    echo json_encode(['success' => false, 'error' => 'Pesan terlalu panjang (maks 2000 karakter)']);
    exit;
}

// V-10: sesi dengan kata sandi lama tidak boleh mengirim pesan
if (!sesi_sandi_valid()) {
    echo json_encode(['success' => false, 'error' => 'Sesi berakhir, silakan masuk kembali.']);
    exit;
}

// Cek kepemilikan struk sesuai peran
$role = $_SESSION['role'] ?? 'user';
if ($role === 'user') {
    $row = db_satu("SELECT customer_email FROM struk WHERE id = ?", 'i', [$struk_id]);
    if (!$row || $row['customer_email'] !== $_SESSION['uid']) {
        echo json_encode(['success' => false, 'error' => 'Akses ditolak']);
        exit;
    }
    $pengirim_email = $_SESSION['uid'];
    $roleDb = 'customer';
} elseif ($role === 'pekerja') {
    if (!db_pekerja_aktif((int)($_SESSION['pekerja_id'] ?? 0))) {
        echo json_encode(['success' => false, 'error' => 'Akun pekerja Anda dinonaktifkan oleh admin.']);
        exit;
    }
    $row = db_satu("SELECT pekerja_id FROM struk WHERE id = ?", 'i', [$struk_id]);
    if (!$row || (int)$row['pekerja_id'] !== (int)($_SESSION['pekerja_id'] ?? 0)) {
        echo json_encode(['success' => false, 'error' => 'Akses ditolak (hanya pekerja yang ditugaskan)']);
        exit;
    }
    $pengirim_email = $_SESSION['user'];
    $roleDb = 'pekerja';
} elseif ($role === 'admin') {
    echo json_encode(['success' => false, 'error' => 'Admin hanya dapat memantau percakapan, tidak bisa mengirim pesan.']);
    exit;
} else {
    echo json_encode(['success' => false, 'error' => 'Peran tidak dikenal']);
    exit;
}

// Cek status struk apakah masih aktif
$row = db_satu("SELECT status_struk FROM struk WHERE id = ?", 'i', [$struk_id]);
$sesi = $row ? status_chat($row['status_struk']) : 'tutup';
if ($sesi !== 'aktif') {
    $pesanTutup = $sesi === 'selesai'
        ? 'Pesanan sudah selesai, percakapan hanya bisa dibaca.'
        : 'Chat belum tersedia. Chat dibuka setelah pesanan diterima pekerja.';
    echo json_encode(['success' => false, 'error' => $pesanTutup]);
    exit;
}

// Simpan chat via prepared statement (lengkap dengan role)
$ok = db_chat_kirim($struk_id, $pengirim_email, $pesan, $roleDb);
if ($ok) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'error' => 'Gagal menyimpan pesan. Coba lagi; jika terus gagal hubungi admin (cek log error Apache).']);
}