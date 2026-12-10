<?php
/* ==========================================================
   GET CHAT — ambil daftar pesan chat untuk struk tertentu
   Wajib login; validasi kepemilikan struk.
   ========================================================== */
require __DIR__ . '/../shared/helpers.php';
include __DIR__ . '/../koneksi.php';

header('Content-Type: application/json');

if (!$koneksi) {
    http_response_code(500);
    echo json_encode(['error' => 'Database connection failed']);
    exit;
}

$role = $_SESSION['role'] ?? 'user';
$isAdmin = $role === 'admin';

// Customer wajib punya uid; admin cukup punya user (session admin tidak set uid)
if (empty($_SESSION['user']) || (!$isAdmin && empty($_SESSION['uid']))) {
    http_response_code(403);
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

if (!sesi_sandi_valid()) {
    http_response_code(403);
    echo json_encode(['error' => 'Sesi berakhir, silakan masuk kembali']);
    exit;
}

$struk_id = isset($_GET['struk_id']) ? intval($_GET['struk_id']) : 0;
if ($struk_id <= 0) {
    echo json_encode(['status_struk' => 'COMPLETED', 'chats' => []]);
    exit;
}

// Cek kepemilikan struk
$struk = db_satu("SELECT customer_email, status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [$struk_id]);
if (!$struk) {
    echo json_encode(['status_struk' => 'COMPLETED', 'chats' => []]);
    exit;
}

if ($role === 'user' && $struk['customer_email'] !== $_SESSION['uid']) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak']);
    exit;
}

if ($role === 'pekerja' && !db_pekerja_aktif((int)($_SESSION['pekerja_id'] ?? 0))) {
    http_response_code(403);
    echo json_encode(['error' => 'Akun pekerja dinonaktifkan oleh admin']);
    exit;
}

if ($role === 'pekerja' && (int)$struk['pekerja_id'] !== (int)($_SESSION['pekerja_id'] ?? 0)) {
    http_response_code(403);
    echo json_encode(['error' => 'Akses ditolak (hanya pekerja yang ditugaskan)']);
    exit;
}

$status_struk = $struk['status_struk'];

// V-07: setiap admin yang membuka chat pesanan dicatat (sekali per pesanan per sesi)
if ($role === 'admin' && !isset($_SESSION['log_chat'][$struk_id])) {
    error_log('Student Savior AKSES CHAT: admin=' . ($_SESSION['user'] ?? '') . ' struk=' . $struk_id . ' waktu=' . date('c'));
    $_SESSION['log_chat'][$struk_id] = 1;
}

$chatsRaw = db_chat_daftar($struk_id);
$chats = [];
foreach ($chatsRaw as $row) {
    $dbRole = $row['role'] ?? '';
    if ($dbRole === 'customer') {
        $rolePengirim = 'Pelanggan';
    } elseif ($dbRole === 'pekerja') {
        $rolePengirim = 'Pekerja';
    } elseif ($dbRole === 'admin') {
        $rolePengirim = 'Admin';
    } else {
        $rolePengirim = ($row['pengirim_email'] === $struk['customer_email']) ? 'Pelanggan' : 'Pekerja';
    }

    $chats[] = [
        'id'       => (int)$row['id'],
        'pengirim' => $row['pengirim_email'],
        'role_raw' => $dbRole,
        'pesan'    => $row['pesan'],   // mentah: tampilan wajib escape (textContent / esc())
        'waktu'    => date('Y-m-d H:i:s', $row['waktu']),
        'role'     => $rolePengirim
    ];
}

echo json_encode([
    'status_struk' => $status_struk,
    'chats'        => $chats
]);