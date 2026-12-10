<?php
/* ==========================================================
   DB — query untuk skema database_v3_final.sql (7 tabel)
   Tabel: customer, pekerja, admin, struk, otp_verifikasi, chat, struk_log
   ========================================================== */

function db_jalankan($sql, $tipe, array $nilai)
{
    global $koneksi, $db_error;
    if (!$koneksi) return false;
    try {
        $stmt = mysqli_prepare($koneksi, $sql);
        if (!$stmt) throw new RuntimeException(mysqli_error($koneksi));
        if ($tipe !== '') mysqli_stmt_bind_param($stmt, $tipe, ...$nilai);
        if (!mysqli_stmt_execute($stmt)) throw new RuntimeException(mysqli_stmt_error($stmt));
        return $stmt;
    } catch (Throwable $e) {
        error_log('Student Savior DB: ' . $e->getMessage());
        $db_error = 'Query database gagal. Pastikan database "db_savior" sudah dibuat (impor php/database_v3_final.sql).';
        return false;
    }
}

function db_semua($sql, $tipe = '', array $nilai = [])
{
    $stmt = db_jalankan($sql, $tipe, $nilai);
    if (!$stmt) return false;
    $rows = [];
    $res = mysqli_stmt_get_result($stmt);
    while ($res && ($r = mysqli_fetch_assoc($res))) $rows[] = $r;
    return $rows;
}

function db_satu($sql, $tipe = '', array $nilai = [])
{
    $rows = db_semua($sql, $tipe, $nilai);
    if ($rows === false) return false;
    return $rows ? $rows[0] : null;
}

function db_id_terakhir() { global $koneksi; return (int)mysqli_insert_id($koneksi); }
function db_terpengaruh($stmt) { return $stmt ? (int)mysqli_stmt_affected_rows($stmt) : 0; }

/* CUSTOMER */

function db_cari_customer($email)
{
    $row = db_satu(
        "SELECT email, fullname, password, is_verified, failed_attempts, lockout_time, deleted_at, created_at, updated_at
         FROM customer WHERE email = ?",
        's', [$email]
    );
    return $row === false ? false : ($row ?: null);
}

function db_cari_customer_login($email)
{
    // Khusus login: cek is_verified=1, tidak deleted, tidak terkunci
    $row = db_satu(
        "SELECT email, fullname, password, failed_attempts, lockout_time
         FROM customer WHERE email = ? AND is_verified = 1 AND deleted_at IS NULL",
        's', [$email]
    );
    return $row === false ? false : ($row ?: null);
}

function db_email_terdaftar($email)
{
    $row = db_cari_customer($email);
    return $row === false ? null : (bool)$row;
}

function db_tambah_customer($email, $hash, $nama, $verified = 0)
{
    $ok = db_jalankan("INSERT INTO customer (email, fullname, password, is_verified) VALUES (?, ?, ?, ?)", 'sssi', [$email, $nama, $hash, (int)$verified]);
    return $ok ? $email : false;
}

function db_semua_customer()
{
    return db_semua(
        "SELECT email, fullname, is_verified, failed_attempts, lockout_time, created_at
         FROM customer WHERE deleted_at IS NULL ORDER BY created_at DESC"
    ) ?: [];
}

function db_ubah_nama_customer($email, $nama)
{
    return (bool)db_jalankan("UPDATE customer SET fullname = ?, updated_at = NOW() WHERE email = ?", 'ss', [$nama, $email]);
}

function db_ubah_sandi_customer($email, $hash)
{
    return (bool)db_jalankan("UPDATE customer SET password = ?, updated_at = NOW() WHERE email = ?", 'ss', [$hash, $email]);
}

/* Lockout helpers */
function db_login_gagal_customer($email)
{
    $durasi = defined('DURASI_KUNCI_MENIT') ? DURASI_KUNCI_MENIT : 15;
    $batas  = defined('BATAS_GAGAL_LOGIN') ? BATAS_GAGAL_LOGIN : 5;
    db_jalankan(
        "UPDATE customer SET failed_attempts = failed_attempts + 1,
         lockout_time = IF(failed_attempts + 1 >= $batas, DATE_ADD(NOW(), INTERVAL $durasi MINUTE), lockout_time)
         WHERE email = ?",
        's', [$email]
    );
}

function db_login_sukses_customer($email)
{
    return (bool)db_jalankan(
        "UPDATE customer SET failed_attempts = 0, lockout_time = NULL WHERE email = ?",
        's', [$email]
    );
}

function db_cek_lockout_customer($email)
{
    $row = db_satu("SELECT failed_attempts, lockout_time FROM customer WHERE email = ?", 's', [$email]);
    if (!$row) return ['locked' => false];
    $batas  = defined('BATAS_GAGAL_LOGIN') ? BATAS_GAGAL_LOGIN : 5;
    if ((int)$row['failed_attempts'] >= $batas && $row['lockout_time'] && strtotime($row['lockout_time']) > time()) {
        return ['locked' => true, 'remaining_seconds' => strtotime($row['lockout_time']) - time()];
    }
    return ['locked' => false];
}

/* ADMIN */

function db_cari_admin($email)
{
    $row = db_satu("SELECT id, email, fullname, password, failed_attempts, lockout_time, created_at FROM admin WHERE email = ?", 's', [$email]);
    return $row === false ? false : ($row ?: null);
}

function db_login_gagal_admin($email)
{
    $durasi = defined('DURASI_KUNCI_MENIT') ? DURASI_KUNCI_MENIT : 15;
    $batas  = defined('BATAS_GAGAL_LOGIN') ? BATAS_GAGAL_LOGIN : 5;
    db_jalankan(
        "UPDATE admin SET failed_attempts = failed_attempts + 1,
         lockout_time = IF(failed_attempts + 1 >= $batas, DATE_ADD(NOW(), INTERVAL $durasi MINUTE), lockout_time)
         WHERE email = ?",
        's', [$email]
    );
}

function db_login_sukses_admin($email)
{
    return (bool)db_jalankan("UPDATE admin SET failed_attempts = 0, lockout_time = NULL WHERE email = ?", 's', [$email]);
}

function db_cek_lockout_admin($email)
{
    $row = db_satu("SELECT failed_attempts, lockout_time FROM admin WHERE email = ?", 's', [$email]);
    if (!$row) return ['locked' => false];
    $batas  = defined('BATAS_GAGAL_LOGIN') ? BATAS_GAGAL_LOGIN : 5;
    if ((int)$row['failed_attempts'] >= $batas && $row['lockout_time'] && strtotime($row['lockout_time']) > time()) {
        return ['locked' => true, 'remaining_seconds' => strtotime($row['lockout_time']) - time()];
    }
    return ['locked' => false];
}

/* PEKERJA */

function db_cari_pekerja($email)
{
    $row = db_satu("SELECT id, email, fullname, password, nim, jenis_kelamin, status_aktif, layanan FROM pekerja WHERE email = ?", 's', [$email]);
    return $row === false ? false : ($row ?: null);
}

function db_semua_pekerja($hanyaAktif = true)
{
    $sql = "SELECT id, fullname, email, jenis_kelamin, status_aktif FROM pekerja";
    if ($hanyaAktif) $sql .= " WHERE status_aktif = 1";
    return db_semua($sql . " ORDER BY id DESC") ?: [];
}

function db_tambah_pekerja($nama, $email, $password, $jenisKelamin, $adminId = null)
{
    $ok = db_jalankan("INSERT INTO pekerja (fullname, email, password, jenis_kelamin) VALUES (?, ?, ?, ?)", 'ssss', [$nama, $email, $password, $jenisKelamin]);
    return $ok ? db_id_terakhir() : false;
}

/* Pekerja ada DAN aktif? (dicek langsung ke database, bukan dari sesi)
   Jika query gagal (DB error sesaat), anggap masih aktif agar sesi tidak terputus mendadak. */
function db_pekerja_aktif($id)
{
    $row = db_satu("SELECT status_aktif FROM pekerja WHERE id = ?", 'i', [(int)$id]);
    if ($row === false) return true;
    return $row && (int)$row['status_aktif'] === 1;
}

function db_ubah_status_pekerja($id, $aktif)
{
    $ok = (bool)db_jalankan("UPDATE pekerja SET status_aktif = ? WHERE id = ?", 'ii', [$aktif ? 1 : 0, (int)$id]);
    /* Pekerja yang dinonaktifkan tidak boleh menahan pesanan: kembalikan ke antrean (PENDING) agar bisa diambil pekerja aktif lain */
    if ($ok && !$aktif) {
        $tugas = db_semua("SELECT id, status_struk FROM struk WHERE pekerja_id = ? AND status_struk IN ('ACCEPTED','ON_PROGRESS')", 'i', [(int)$id]) ?: [];
        foreach ($tugas as $t) {
            $st = db_jalankan("UPDATE struk SET status_struk = 'PENDING', pekerja_id = NULL WHERE id = ?", 'i', [(int)$t['id']]);
            if ($st) {
                db_jalankan("INSERT INTO struk_log (struk_id, old_status, new_status, changed_by_email, dibaca) VALUES (?, ?, ?, ?, 0)",
                    'isss', [(int)$t['id'], $t['status_struk'], 'DILEPAS: pekerja dinonaktifkan admin', $_SESSION['user'] ?? 'admin']);
            }
        }
    }
    return $ok;
}

function db_ubah_sandi_pekerja($id, $hash)
{
    return (bool)db_jalankan("UPDATE pekerja SET password = ?, updated_at = NOW() WHERE id = ?", 'si', [$hash, (int)$id]);
}

function db_ubah_layanan_pekerja($id, array $layanan)
{
    $strLayanan = implode(',', array_filter($layanan));
    return (bool)db_jalankan("UPDATE pekerja SET layanan = ?, updated_at = NOW() WHERE id = ?", 'si', [$strLayanan, (int)$id]);
}

function db_hapus_pekerja($id)
{
    return (bool)db_jalankan("DELETE FROM pekerja WHERE id = ?", 'i', [(int)$id]);
}

/* OTP VERIFIKASI */

function db_simpan_otp($email, $kodeHash, $tujuan = 'daftar')
{
    // Satu kode aktif per email+tujuan: hapus lama, simpan baru
    db_jalankan("DELETE FROM otp_verifikasi WHERE email = ? AND tujuan = ?", 'ss', [$email, $tujuan]);
    return (bool)db_jalankan(
        "INSERT INTO otp_verifikasi (email, kode_hash, tujuan, expired_at, attempts, resend_count, last_resend_at)
         VALUES (?, ?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0, 0, NULL)",
        'sss', [$email, $kodeHash, $tujuan]
    );
}

function db_verifikasi_otp($email, $kodeInput, $tujuan = 'daftar')
{
    $row = db_satu(
        "SELECT id, kode_hash, attempts FROM otp_verifikasi WHERE email = ? AND tujuan = ? AND expired_at > NOW()",
        'ss', [$email, $tujuan]
    );
    if (!$row) return false;

    // Sudah 5x salah: tolak. Baris dibiarkan supaya otp.php bisa menampilkan
    // pesan "terlalu banyak salah"; kode hangus sendiri lewat expired_at / kirim ulang.
    if ((int)$row['attempts'] >= 5) {
        return false;
    }

    // kode_hash dibuat dengan password_hash() (bcrypt), jadi HARUS password_verify().
    if (password_verify((string)$kodeInput, (string)$row['kode_hash'])) {
        db_jalankan("DELETE FROM otp_verifikasi WHERE email = ? AND tujuan = ?", 'ss', [$email, $tujuan]);
        return true;
    }

    // Salah: increment attempts
    db_jalankan("UPDATE otp_verifikasi SET attempts = attempts + 1 WHERE email = ? AND tujuan = ?", 'ss', [$email, $tujuan]);
    return false;
}

function db_hapus_otp($email, $tujuan = null)
{
    if ($tujuan) {
        return (bool)db_jalankan("DELETE FROM otp_verifikasi WHERE email = ? AND tujuan = ?", 'ss', [$email, $tujuan]);
    }
    return (bool)db_jalankan("DELETE FROM otp_verifikasi WHERE email = ?", 's', [$email]);
}

function db_otp_resend_check($email, $tujuan = 'daftar')
{
    $row = db_satu(
        "SELECT resend_count, last_resend_at FROM otp_verifikasi WHERE email = ? AND tujuan = ?",
        'ss', [$email, $tujuan]
    );
    if (!$row) return ['allowed' => true, 'wait_seconds' => 0];

    $count = (int)$row['resend_count'];
    $last  = $row['last_resend_at'] ? strtotime($row['last_resend_at']) : 0;
    $now   = time();

    if ($count >= 3) return ['allowed' => false, 'wait_seconds' => 0, 'reason' => 'max_resend'];
    if ($last && ($now - $last < 60)) return ['allowed' => false, 'wait_seconds' => 60 - ($now - $last), 'reason' => 'cooldown'];

    return ['allowed' => true, 'wait_seconds' => 0];
}

function db_otp_increment_resend($email, $tujuan = 'daftar')
{
    return (bool)db_jalankan(
        "UPDATE otp_verifikasi SET resend_count = resend_count + 1, last_resend_at = NOW() WHERE email = ? AND tujuan = ?",
        'ss', [$email, $tujuan]
    );
}

function db_otp_rate_limit_check($email, $ip)
{
    // 5 permintaan per jam per email+IP
    $row = db_satu(
        "SELECT COUNT(*) AS request_count FROM otp_rate_limit WHERE email = ? AND ip = ? AND window_start >= DATE_SUB(NOW(), INTERVAL 1 HOUR)",
        'ss', [$email, $ip]
    );
    if ($row && (int)$row['request_count'] >= 5) return false;
    return true;
}

function db_otp_rate_limit_increment($email, $ip)
{
    $ok = db_jalankan(
        "INSERT INTO otp_rate_limit (email, ip, request_count, window_start) VALUES (?, ?, 1, NOW())",
        'ss', [$email, $ip]
    );
    return (bool)$ok;
}

/* STRUK / PESANAN */

define('STATUS_PENDING', 'PENDING');
define('STATUS_ACCEPTED', 'ACCEPTED');
define('STATUS_ONPROG', 'ON_PROGRESS');
define('STATUS_COMPLETED', 'COMPLETED');
define('STATUS_CANCELLED', 'CANCELLED');

function db_tambah_struk($customerEmail, $kategori, $judul, $total, $catatan = '', $atasNama = null, $linkLokasi = '')
{
    $ok = db_jalankan(
        "INSERT INTO struk (customer_email, pekerja_id, status_struk, atas_nama, kategori, judul, deskripsi, total_harga, link_lokasi)
         VALUES (?, NULL, ?, ?, ?, ?, ?, ?, ?)",
        'ssssssis', [$customerEmail, STATUS_PENDING, $atasNama, $kategori, $judul, $catatan, (int)$total, $linkLokasi ?: null]
    );
    if (!$ok) return false;
    $id = db_id_terakhir();
    db_jalankan("INSERT INTO struk_log (struk_id, new_status, changed_by_email) VALUES (?, ?, ?)", 'iss', [$id, STATUS_PENDING, $customerEmail]);
    return $id;
}

function db_struk_customer($customerEmail)
{
    $rows = db_semua(
        "SELECT s.id, s.customer_email, COALESCE(cu.fullname, s.atas_nama) AS atas_nama, s.kategori, s.judul, s.deskripsi, s.total_harga, s.status_struk, s.link_lokasi,
                UNIX_TIMESTAMP(s.dibuat_pada) AS waktu, DATE_FORMAT(s.dibuat_pada, '%d%m%Y') AS tgl,
                s.pekerja_id, p.fullname AS pekerja_nama, p.email AS pekerja_email, rt.nilai AS nilai_rating
         FROM struk s LEFT JOIN customer cu ON cu.email = s.customer_email
         LEFT JOIN pekerja p ON p.id = s.pekerja_id
         LEFT JOIN rating rt ON rt.struk_id = s.id
         WHERE s.customer_email = ? ORDER BY s.id DESC",
        's', [$customerEmail]
    );
    return array_map('db_format_struk', $rows ?: []);
}

function db_struk_semua_admin()
{
    $rows = db_semua(
        "SELECT s.id, s.customer_email, COALESCE(cu.fullname, s.atas_nama) AS atas_nama, s.kategori, s.judul, s.deskripsi, s.total_harga, s.status_struk, s.link_lokasi,
                UNIX_TIMESTAMP(s.dibuat_pada) AS waktu, DATE_FORMAT(s.dibuat_pada, '%d%m%Y') AS tgl,
                s.pekerja_id, p.fullname AS pekerja_nama, p.email AS pekerja_email
         FROM struk s LEFT JOIN customer cu ON cu.email = s.customer_email LEFT JOIN pekerja p ON p.id = s.pekerja_id
         ORDER BY (s.status_struk = 'PENDING') DESC, s.id DESC LIMIT 200"
    );
    return array_map('db_format_struk', $rows ?: []);
}

/* Pesanan yang ditugaskan ke pekerja tertentu (aktif & selesai) */
function db_struk_pekerja_ditugaskan($pekerjaId)
{
    $rows = db_semua(
        "SELECT s.id, s.customer_email, COALESCE(cu.fullname, s.atas_nama) AS atas_nama, s.kategori, s.judul, s.deskripsi, s.total_harga, s.status_struk, s.link_lokasi,
                UNIX_TIMESTAMP(s.dibuat_pada) AS waktu, DATE_FORMAT(s.dibuat_pada, '%d%m%Y') AS tgl,
                s.pekerja_id, p.fullname AS pekerja_nama, p.email AS pekerja_email, rt.nilai AS nilai_rating
         FROM struk s LEFT JOIN customer cu ON cu.email = s.customer_email
         JOIN pekerja p ON p.id = s.pekerja_id
         LEFT JOIN rating rt ON rt.struk_id = s.id
         WHERE s.pekerja_id = ?
         ORDER BY (s.status_struk IN ('ACCEPTED', 'ON_PROGRESS')) DESC, s.id DESC",
        'i', [(int)$pekerjaId]
    );
    return array_map('db_format_struk', $rows ?: []);
}

/* Pesanan PENDING yang sesuai dengan layanan aktif milik pekerja */
function db_struk_tersedia_pekerja($pekerjaId)
{
    $pekerja = db_satu("SELECT layanan FROM pekerja WHERE id = ? AND status_aktif = 1", 'i', [(int)$pekerjaId]);
    if (!$pekerja || empty($pekerja['layanan'])) return [];

    $layananKeys = array_filter(explode(',', (string)$pekerja['layanan']));
    if (!$layananKeys) return [];

    // Buat kondisi WHERE untuk kategori yang cocok
    $kondisi = [];
    $params = [];
    $types = '';
    foreach ($layananKeys as $k) {
        if ($k === 'jastip') {
            $kondisi[] = "s.kategori LIKE 'jastip%'";
        } elseif ($k === 'anjem') {
            $kondisi[] = "s.kategori = 'anjem'";
        } elseif ($k === 'urusan') {
            $kondisi[] = "s.kategori = 'urusan'";
        }
    }
    if (!$kondisi) return [];

    $sqlKondisi = '(' . implode(' OR ', $kondisi) . ')';
    $rows = db_semua(
        "SELECT s.id, s.customer_email, COALESCE(cu.fullname, s.atas_nama) AS atas_nama, s.kategori, s.judul, s.deskripsi, s.total_harga, s.status_struk, s.link_lokasi,
                UNIX_TIMESTAMP(s.dibuat_pada) AS waktu, DATE_FORMAT(s.dibuat_pada, '%d%m%Y') AS tgl,
                s.pekerja_id, NULL AS pekerja_nama, NULL AS pekerja_email
         FROM struk s LEFT JOIN customer cu ON cu.email = s.customer_email
         WHERE s.status_struk = 'PENDING' AND s.pekerja_id IS NULL AND $sqlKondisi
         ORDER BY s.id ASC LIMIT 50"
    );
    return array_map('db_format_struk', $rows ?: []);
}

function db_format_struk(array $r)
{
    return [
        'id'           => (int)$r['id'],
        'invoice'      => $r['tgl'] . str_pad($r['id'], 8, '0', STR_PAD_LEFT),
        'jenis'        => label_jenis($r['kategori']),
        'nama'         => $r['atas_nama'] ?: '-',
        'akun'         => $r['customer_email'] ?? '',
        'catatan'      => $r['deskripsi'] ?: '-',
        'barang'       => $r['judul'],
        'status'       => label_status($r['status_struk']),
        'status_db'    => $r['status_struk'],
        'total'        => (int)$r['total_harga'],
        'waktu'        => (int)$r['waktu'],
        'link'         => $r['link_lokasi'] ?? '',
        'pekerja_nama' => $r['pekerja_nama'] ?? '',
        'pekerja_email'=> $r['pekerja_email'] ?? '',
        'pekerja_id'   => isset($r['pekerja_id']) ? (int)$r['pekerja_id'] : null,
        'kategori'     => $r['kategori'] ?? '',
        'rating'       => isset($r['nilai_rating']) ? (int)$r['nilai_rating'] : null,
    ];
}

function db_batalkan_struk($id, $customerEmail)
{
    $st = db_jalankan(
        "UPDATE struk SET status_struk = ? WHERE id = ? AND customer_email = ? AND status_struk = ?",
        'siss', [STATUS_CANCELLED, (int)$id, $customerEmail, STATUS_PENDING]
    );
    if (!$st || db_terpengaruh($st) < 1) return false;
    db_jalankan("INSERT INTO struk_log (struk_id, old_status, new_status, changed_by_email) VALUES (?, ?, ?, ?)", 'isss', [$id, STATUS_PENDING, STATUS_CANCELLED, $customerEmail]);
    return true;
}

function db_terima_struk($id, $adminEmail, $pekerjaId = null)
{
    $pekerjaId = $pekerjaId ? (int)$pekerjaId : null;
    $st = $pekerjaId !== null
        ? db_jalankan(
            "UPDATE struk SET status_struk = ?, pekerja_id = ?, diterima_pada = NOW()
             WHERE id = ? AND status_struk = ?
               AND EXISTS (SELECT 1 FROM pekerja WHERE id = ? AND status_aktif = 1)",   /* penjaga terakhir: hanya pekerja AKTIF */
            'siisi', [STATUS_ACCEPTED, $pekerjaId, (int)$id, STATUS_PENDING, $pekerjaId]
        )
        : db_jalankan(
            "UPDATE struk SET status_struk = ?, pekerja_id = NULL, diterima_pada = NOW() WHERE id = ? AND status_struk = ?",
            'sis', [STATUS_ACCEPTED, (int)$id, STATUS_PENDING]
        );
    if (!$st || db_terpengaruh($st) < 1) return false;
    db_jalankan("INSERT INTO struk_log (struk_id, old_status, new_status, changed_by_email) VALUES (?, ?, ?, ?)", 'isss', [$id, STATUS_PENDING, STATUS_ACCEPTED, $adminEmail]);
    return true;
}

function db_update_status_struk($id, $statusBaru, $changedByEmail)
{
    $valid = [STATUS_ACCEPTED, STATUS_ONPROG, STATUS_COMPLETED];
    if (!in_array($statusBaru, $valid, true)) return false;
    $st = db_jalankan("UPDATE struk SET status_struk = ? WHERE id = ?", 'si', [$statusBaru, (int)$id]);
    if (!$st || db_terpengaruh($st) < 1) return false;
    if ($statusBaru === STATUS_COMPLETED) {
        db_jalankan("UPDATE struk SET selesai_pada = NOW() WHERE id = ?", 'i', [(int)$id]);
    }
    db_jalankan("INSERT INTO struk_log (struk_id, new_status, changed_by_email) VALUES (?, ?, ?)", 'iss', [$id, $statusBaru, $changedByEmail]);
    return true;
}

/* CHAT */

/* Memastikan tabel chat punya kolom `role` (database lama dari database_v3_final.sql belum punya).
   Dijalankan otomatis sekali per sesi; setara dengan migrasi_04_chat_role.sql. */
function db_pastikan_skema_chat()
{
    global $koneksi;
    static $selesai = false;
    if ($selesai || !$koneksi) return;
    if (!empty($_SESSION['skema_chat_ok'])) { $selesai = true; return; }
    try {
        $ada = mysqli_query($koneksi, "SHOW COLUMNS FROM chat LIKE 'role'");
        if ($ada && mysqli_num_rows($ada) === 0) {
            mysqli_query($koneksi, "ALTER TABLE chat ADD COLUMN role ENUM('customer','pekerja','admin') NOT NULL DEFAULT 'customer' AFTER pengirim_email");
            // pesan lama: tentukan role dari email pengirim
            mysqli_query($koneksi, "UPDATE chat c JOIN struk s ON s.id = c.struk_id
                SET c.role = CASE WHEN c.pengirim_email = s.customer_email THEN 'customer'
                                  WHEN c.pengirim_email IN (SELECT email FROM pekerja) THEN 'pekerja'
                                  ELSE 'admin' END");
            try { mysqli_query($koneksi, "ALTER TABLE chat CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"); } catch (Throwable $e) {}
        }
        $_SESSION['skema_chat_ok'] = true;
    } catch (Throwable $e) {
        error_log('Student Savior DB (skema chat): ' . $e->getMessage());
    }
    $selesai = true;
}

function db_chat_kirim($strukId, $pengirimEmail, $pesan, $role = 'customer')
{
    db_pastikan_skema_chat();
    return (bool)db_jalankan(
        "INSERT INTO chat (struk_id, pengirim_email, role, pesan) VALUES (?, ?, ?, ?)",
        'isss', [(int)$strukId, $pengirimEmail, $role, $pesan]
    );
}

function db_chat_daftar($strukId)
{
    db_pastikan_skema_chat();
    return db_semua(
        "SELECT c.id, c.pengirim_email, c.role, c.pesan, UNIX_TIMESTAMP(c.dikirim_pada) AS waktu, c.dibaca_pada
         FROM chat c WHERE c.struk_id = ? AND c.deleted_at IS NULL ORDER BY c.id",
        'i', [(int)$strukId]
    ) ?: [];
}

function db_chat_tandai_dibaca($strukId, $pengirimEmail)
{
    db_jalankan("UPDATE chat SET dibaca_pada = NOW() WHERE struk_id = ? AND pengirim_email = ? AND dibaca_pada IS NULL", 'is', [(int)$strukId, $pengirimEmail]);
}

/* STRUK LOG */

function db_struk_log($strukId)
{
    return db_semua(
        "SELECT id, old_status, new_status, changed_by_email, UNIX_TIMESTAMP(changed_at) AS waktu
         FROM struk_log WHERE struk_id = ? ORDER BY id",
        'i', [(int)$strukId]
    ) ?: [];
}

/* HELPER AUTH */

function db_cari_akun_login($email)
{
    $c = db_cari_customer($email);
    if ($c !== false && $c) return [$c, 'customer'];
    $a = db_cari_admin($email);
    if ($a !== false && $a) return [$a, 'admin'];
    $p = db_cari_pekerja($email);
    if ($p !== false && $p) return [$p, 'pekerja'];
    return null;
}

function db_verifikasi_password($email, $password, $role)
{
    $tabel = $role === 'admin' ? 'admin' : ($role === 'pekerja' ? 'pekerja' : 'customer');
    $row = db_satu("SELECT password FROM $tabel WHERE email = ?", 's', [$email]);
    return $row && password_verify($password, $row['password']);
}

/* RATING PEKERJA */

function db_rating_cari_struk($strukId)
{
    return db_satu("SELECT id, customer_email, status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [(int)$strukId]);
}

/* Satu pesanan hanya boleh punya satu penilaian (kolom struk_id UNIQUE). */
function db_rating_simpan($strukId, $customerEmail, $pekerjaId, $nilai, $komentar)
{
    return (bool)db_jalankan(
        "INSERT INTO rating (struk_id, customer_email, pekerja_id, nilai, komentar) VALUES (?, ?, ?, ?, ?)",
        'isiis', [(int)$strukId, $customerEmail, (int)$pekerjaId, (int)$nilai, $komentar === '' ? null : $komentar]
    );
}

/* Map [pekerja_id => ['rata' => float, 'jumlah' => int]] untuk daftar pekerja admin */
function db_rating_rerata_pekerja()
{
    $rows = db_semua("SELECT pekerja_id, ROUND(AVG(nilai), 1) AS rata, COUNT(*) AS jumlah FROM rating WHERE pekerja_id IS NOT NULL GROUP BY pekerja_id") ?: [];
    $map = [];
    foreach ($rows as $r) {
        $map[(int)$r['pekerja_id']] = ['rata' => (float)$r['rata'], 'jumlah' => (int)$r['jumlah']];
    }
    return $map;
}

function daftar_pekerja($hanyaAktif = true)
{
    $semua = layanan_pekerja();
    $ratingMap = db_rating_rerata_pekerja();
    $rows = db_semua(
        "SELECT id, fullname, email, nim, jenis_kelamin, layanan, status_aktif FROM pekerja"
        . ($hanyaAktif ? " WHERE status_aktif = 1" : "") . " ORDER BY id DESC"
    ) ?: [];
    $hasil = [];
    foreach ($rows as $w) {
        $kunci = array_filter(explode(',', (string)($w['layanan'] ?? '')));
        $layanan = $kunci ? array_intersect_key($semua, array_flip($kunci)) : $semua;
        $hasil[] = [
            'id'            => (int)$w['id'],
            'nama'          => $w['fullname'],
            'email'         => $w['email'],
            'nim'           => $w['nim'] ?? '',
            'jenis_kelamin' => $w['jenis_kelamin'] ?: 'Laki-laki',
            'aktif'         => (int)$w['status_aktif'] === 1,
            'layanan'       => $layanan,
            'rating_rata'   => $ratingMap[(int)$w['id']]['rata'] ?? 0.0,
            'rating_jumlah' => $ratingMap[(int)$w['id']]['jumlah'] ?? 0,
        ];
    }
    return $hasil;
}

function batalkan_pesanan($id)
{
    $email = $_SESSION['customer_email'] ?? $_SESSION['uid'] ?? '';
    return db_batalkan_struk((int)$id, $email);
}

function daftar_notifikasi()
{
    $email = $_SESSION['uid'] ?? $_SESSION['user'] ?? '';
    if (!$email) return [];
    $rows = db_semua(
        "SELECT l.id, l.old_status, l.new_status AS pesan, UNIX_TIMESTAMP(l.changed_at) AS waktu, s.judul, s.status_struk AS struk_status, l.dibaca
         FROM struk_log l 
         JOIN struk s ON s.id = l.struk_id 
         WHERE s.customer_email = ? 
         ORDER BY l.id DESC LIMIT 20",
        's', [$email]
    );
    if (!$rows) return [];
    foreach ($rows as &$r) {
        $lama = !empty($r['old_status']) ? label_status($r['old_status']) : '';
        $baru = !empty($r['pesan']) ? label_status($r['pesan']) : '';
        $kini = !empty($r['struk_status']) ? label_status($r['struk_status']) : '';

        if ($lama && $baru && $lama !== $baru) {
            $r['pesan'] = $lama . ' → ' . $baru;
        } elseif ($baru) {
            $r['pesan'] = ($baru === $kini) ? 'Pesanan dibuat' : $baru;
        } else {
            $r['pesan'] = 'Status pesanan diperbarui';
        }
        $r['struk_status'] = $kini;
    }
    unset($r);
    return $rows;
}

function notif_belum_dibaca()
{
    $email = $_SESSION['uid'] ?? $_SESSION['user'] ?? '';
    if (!$email) return 0;
    $row = db_satu(
        "SELECT COUNT(*) AS cnt FROM struk_log l
         JOIN struk s ON s.id = l.struk_id
         WHERE s.customer_email = ? AND l.dibaca = 0",
        's', [$email]
    );
    return $row ? (int)$row['cnt'] : 0;
}

function notif_tandai_dibaca()
{
    $email = $_SESSION['uid'] ?? $_SESSION['user'] ?? '';
    if (!$email) return;
    db_jalankan(
        "UPDATE struk_log l
         JOIN struk s ON s.id = l.struk_id
         SET l.dibaca = 1
         WHERE s.customer_email = ? AND l.dibaca = 0",
        's', [$email]
    );
}

