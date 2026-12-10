<?php
/* ==========================================================
   DATA_APP — jembatan antara tampilan lama (dashboard/admin)
   dan database MySQL (db.php).

   Fungsi-fungsi di sini dulu ada di data_dummy.php (versi session/demo).
   Setelah pindah ke database, data_dummy.php tidak pernah di-include lagi,
   sehingga muncul error "Call to undefined function tambah_pesanan()".
   File ini dimuat otomatis oleh helpers.php.
   ========================================================== */

/* ---------- Label status (tampilan) <-> enum database ---------- */
const STATUS_MENUNGGU  = 'Menunggu Konfirmasi';   // PENDING
const STATUS_DITERIMA  = 'Pesanan Diterima';      // ACCEPTED
const STATUS_PROSES    = 'Sedang Diproses';       // ON_PROGRESS
const STATUS_SELESAI   = 'Pesanan Tiba';          // COMPLETED
const STATUS_BATAL     = 'Dibatalkan';            // CANCELLED

function label_status($enum)
{
    static $peta = [
        'PENDING'     => STATUS_MENUNGGU,
        'ACCEPTED'    => STATUS_DITERIMA,
        'ON_PROGRESS' => STATUS_PROSES,
        'COMPLETED'   => STATUS_SELESAI,
        'CANCELLED'   => STATUS_BATAL,
    ];
    return $peta[$enum] ?? (string)$enum;
}

/* kolom struk.kategori (slug) -> label "Jenis Jasa" di kartu pesanan */
function label_jenis($kategori)
{
    switch ($kategori) {
        case 'jastip-makanan':
        case 'jastip-makanan-lain':
        case 'jastip-paket':
            return 'Antar Pesanan';
        case 'anjem':
            return 'Antar Jemput';
        case 'urusan':
            return 'Urusan Kampus';
    }
    return (string)$kategori;
}

/* ---------- Menu jastip ---------- */

/* Daftar menu: [id => nama, deskripsi, harga, terjual, foto].
   Dibaca dari tabel menu_jastip; bila tabel kosong/belum ada, pakai menu bawaan. */
function menu_jastip()
{
    static $cache = null;
    if ($cache !== null) return $cache;

    $cache = [];
    $rows = db_semua("SELECT id, nama, deskripsi, harga, terjual, foto FROM menu_jastip WHERE aktif = 1 ORDER BY id");
    foreach ($rows ?: [] as $r) {
        $cache[(int)$r['id']] = [
            'nama'      => $r['nama'],
            'deskripsi' => $r['deskripsi'],
            'harga'     => (int)$r['harga'],
            'terjual'   => $r['terjual'],
            'foto'      => $r['foto'],
        ];
    }
    if (!$cache) {
        $dasar = ['nama' => 'Ayam Geprek Kampus', 'deskripsi' => 'Nasi plus ayam', 'harga' => 10000,
                  'terjual' => '2RB+ terjual', 'foto' => '../../assets/gambar_ayam_geprek.svg'];
        $cache = [1 => $dasar, 2 => $dasar, 3 => $dasar, 4 => $dasar];
    }
    return $cache;
}

/* ---------- Pesanan ---------- */

/* Simpan pesanan baru milik customer yang login.
   Return: id struk (int) bila berhasil, false bila gagal. */
function tambah_pesanan($kategori, $judul, $total, $catatan = '', $atasNama = null, $link = '')
{
    $email = $_SESSION['uid'] ?? '';
    if ($email === '') return false;
    $judul = mb_substr((string)$judul, 0, 255);
    return db_tambah_struk($email, $kategori, $judul, (int)$total, (string)$catatan, $atasNama, (string)$link);
}

/* Admin: semua pesanan (yang menunggu tampil paling atas) */
function semua_pesanan_admin()
{
    return db_struk_semua_admin();
}

/* ---------- Penugasan pekerja & status (admin) ---------- */

/* Kategori struk -> kunci layanan pekerja (jastip / anjem / urusan) */
function kategori_ke_layanan($kategori)
{
    if (strpos((string)$kategori, 'jastip') === 0) return 'jastip';
    if ($kategori === 'anjem') return 'anjem';
    if ($kategori === 'urusan') return 'urusan';
    return '';
}

/* Pekerja hanya boleh ditugaskan bila AKTIF dan melayani kategori pesanan */
function pekerja_bisa_melayani($pekerjaId, $kategori)
{
    $kunci = kategori_ke_layanan($kategori);
    if ($kunci === '') return false;
    foreach (daftar_pekerja(true) as $w) {
        if ($w['id'] === (int)$pekerjaId) return isset($w['layanan'][$kunci]);
    }
    return false;
}

/* Admin: terima pesanan PENDING dan tugaskan pekerja.
   Return: 'ok' | 'pekerja' (pekerja tidak valid) | 'status' (pesanan bukan lagi PENDING) */
function terima_pesanan($id, $pekerjaId)
{
    $struk = db_satu("SELECT kategori, status_struk FROM struk WHERE id = ?", 'i', [(int)$id]);
    if (!$struk || $struk['status_struk'] !== STATUS_PENDING) return 'status';
    if (!db_pekerja_aktif($pekerjaId) || !pekerja_bisa_melayani($pekerjaId, $struk['kategori'])) return 'pekerja';
    $admin = $_SESSION['user'] ?? '';
    return db_terima_struk((int)$id, $admin, (int)$pekerjaId) ? 'ok' : 'status';
}

/* Admin: ACCEPTED -> ON_PROGRESS -> COMPLETED. Tidak boleh melompat, dan wajib ada pekerja. */
function ubah_status_pesanan($id, $baru)
{
    $aturan = [STATUS_ACCEPTED => STATUS_ONPROG, STATUS_ONPROG => STATUS_COMPLETED];
    $struk = db_satu("SELECT status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [(int)$id]);
    if (!$struk || ($aturan[$struk['status_struk']] ?? null) !== $baru) return false;
    if (empty($struk['pekerja_id'])) return false;
    return db_update_status_struk((int)$id, $baru, $_SESSION['user'] ?? '');
}

/* ---------- Aksi Pekerja (Self-Assign, Update Status, Lepas Task) ---------- */

/* Cek apakah pekerja sedang memegang pesanan aktif (ACCEPTED atau ON_PROGRESS) */
function pekerja_sedang_ada_tugas_aktif($pekerjaId)
{
    $row = db_satu(
        "SELECT id FROM struk WHERE pekerja_id = ? AND status_struk IN ('ACCEPTED', 'ON_PROGRESS') LIMIT 1",
        'i', [(int)$pekerjaId]
    );
    return !empty($row);
}

/* Pekerja mengambil pesanan sendiri (Self-Assign): status langsung ACCEPTED tanpa perlu admin */
function pekerja_ambil_pesanan($strukId, $pekerjaId)
{
    if (!db_pekerja_aktif($pekerjaId)) {
        return 'nonaktif';   // akun dinonaktifkan admin (cek langsung ke database)
    }
    if (pekerja_sedang_ada_tugas_aktif($pekerjaId)) {
        return 'sibuk';   // Harus selesaikan/lepas pesanan aktif dulu
    }

    $struk = db_satu("SELECT kategori, status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [(int)$strukId]);
    if (!$struk || $struk['status_struk'] !== STATUS_PENDING || !empty($struk['pekerja_id'])) {
        return 'tidak_tersedia';
    }

    if (!pekerja_bisa_melayani($pekerjaId, $struk['kategori'])) {
        return 'layanan_tidak_cocok';
    }

    $emailPekerja = $_SESSION['user'] ?? '';
    // Simpan penugasan & update status ke ACCEPTED
    $ok = db_terima_struk((int)$strukId, $emailPekerja, (int)$pekerjaId);
    return $ok ? 'ok' : 'gagal';
}

/* Pekerja mengubah status pesanan yang ditugaskan kepadanya:
   ACCEPTED -> ON_PROGRESS atau ON_PROGRESS -> COMPLETED */
function pekerja_ubah_status($strukId, $pekerjaId, $baru)
{
    $aturan = [STATUS_ACCEPTED => STATUS_ONPROG, STATUS_ONPROG => STATUS_COMPLETED];
    $struk = db_satu("SELECT status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [(int)$strukId]);
    if (!$struk || (int)$struk['pekerja_id'] !== (int)$pekerjaId) return false;
    if (($aturan[$struk['status_struk']] ?? null) !== $baru) return false;

    return db_update_status_struk((int)$strukId, $baru, $_SESSION['user'] ?? '');
}

/* Pekerja melepas pesanan dengan alasan: status kembali ke PENDING */
function pekerja_lepas_pesanan($strukId, $pekerjaId, $alasan)
{
    $struk = db_satu("SELECT status_struk, pekerja_id FROM struk WHERE id = ?", 'i', [(int)$strukId]);
    if (!$struk || (int)$struk['pekerja_id'] !== (int)$pekerjaId) return 'bukan_milik';
    if (!in_array($struk['status_struk'], [STATUS_ACCEPTED, STATUS_ONPROG], true)) {
        return 'status_salah';
    }

    $alasan = mb_substr(trim((string)$alasan), 0, 255);
    if ($alasan === '') $alasan = 'Tidak ada alasan yang disertakan.';

    $emailPekerja = $_SESSION['user'] ?? '';
    $stOld = $struk['status_struk'];

    // Kembalikan ke PENDING dan kosongkan pekerja_id
    $ok = db_jalankan("UPDATE struk SET status_struk = 'PENDING', pekerja_id = NULL WHERE id = ?", 'i', [(int)$strukId]);
    if ($ok) {
        // Catat ke struk_log dengan keterangan pelepasan task
        db_jalankan(
            "INSERT INTO struk_log (struk_id, old_status, new_status, changed_by_email, dibaca) VALUES (?, ?, ?, ?, 0)",
            'isss', [(int)$strukId, $stOld, 'DILEPAS: ' . $alasan, $emailPekerja]
        );
        return 'ok';
    }
    return 'gagal';
}

/* Pekerja memperbarui layanan sendiri via profil */
function pekerja_ubah_layanan_sendiri($pekerjaId, array $layanan)
{
    $valid = array_intersect(array_keys(layanan_pekerja()), $layanan);
    return db_ubah_layanan_pekerja((int)$pekerjaId, array_values($valid))
        ? 'Ketersediaan layanan Anda berhasil diperbarui.'
        : 'Gagal memperbarui layanan.';
}

/* ---------- Aturan sesi chat (visi tim) ----------
   PENDING / CANCELLED -> tutup (belum ada pekerja / sudah batal)
   ACCEPTED, ON_PROGRESS -> aktif (boleh mengetik)
   COMPLETED -> selesai (hanya bisa dibaca) */
function status_chat($statusDb)
{
    if ($statusDb === 'ACCEPTED' || $statusDb === 'ON_PROGRESS') return 'aktif';
    if ($statusDb === 'COMPLETED') return 'selesai';
    return 'tutup';
}

/* ---------- Ringkasan pekerja aktif (kartu "Layanan Sedang Aktif") ---------- */

/* total  : jumlah pekerja aktif (satu pekerja bisa melayani lebih dari satu layanan)
   per_layanan : [['kunci' => 'jastip', 'nama' => 'Jastip', 'jumlah' => 2], ...] */
function ringkasan_layanan_aktif()
{
    $aktif = daftar_pekerja(true);
    $hitung = array_fill_keys(array_keys(layanan_pekerja()), 0);
    foreach ($aktif as $w) {
        foreach (array_keys($w['layanan']) as $kid) {
            $hitung[$kid] = ($hitung[$kid] ?? 0) + 1;
        }
    }
    $baris = [];
    foreach (layanan_pekerja() as $kid => $nama) {
        $baris[] = ['kunci' => $kid, 'nama' => $nama, 'jumlah' => $hitung[$kid]];
    }
    return ['total' => count($aktif), 'per_layanan' => $baris];
}

/* ---------- Rating (customer) ---------- */

/* Customer memberi nilai 1-5 untuk pekerja pada pesanannya yang sudah COMPLETED.
   Validasi berlapis:
   1. User harus benar-benar terdaftar di tabel customer (bukan admin / bukan pekerja).
   2. Pesanan harus benar-benar ada di tabel struk dan milik user yang sedang login.
   3. Status pesanan wajib COMPLETED.
   4. Pesanan wajib memiliki pekerja (pekerja_id tidak boleh kosong).
   5. Satu pesanan hanya dapat dinilai satu kali.
   Return: pesan untuk ditampilkan (toast). */
function rating_simpan($strukId, $nilai, $komentar)
{
    $email = $_SESSION['uid'] ?? $_SESSION['user'] ?? '';
    if ($email === '') {
        return 'Silakan masuk terlebih dahulu.';
    }

    // 1. Validasi ketat ke DB: Pastikan akun adalah customer terdaftar
    $cust = db_cari_customer($email);
    if (!$cust) {
        return 'Penilaian hanya dapat diberikan oleh akun pelanggan.';
    }

    // 2. Validasi input nilai bintang (1 - 5)
    $nilai = (int)$nilai;
    if ($nilai < 1 || $nilai > 5) {
        return 'Pilih nilai bintang antara 1 sampai 5.';
    }

    $strukId = (int)$strukId;
    if ($strukId <= 0) {
        return 'Data pesanan tidak valid.';
    }

    // 3. Validasi kepemilikan pesanan
    $struk = db_rating_cari_struk($strukId);
    if (!$struk || $struk['customer_email'] !== $email) {
        return 'Pesanan tidak ditemukan atau bukan milik Anda.';
    }

    // 4. Validasi status pesanan: Harus selesai
    if ($struk['status_struk'] !== STATUS_COMPLETED) {
        return 'Penilaian hanya bisa diberikan setelah pesanan berstatus selesai.';
    }

    // 5. Validasi pekerja: Wajib ada pekerja yang mengerjakan
    if (empty($struk['pekerja_id'])) {
        return 'Pesanan ini tidak memiliki pekerja yang ditugaskan.';
    }

    // 6. Cek apakah pesanan ini sudah pernah dinilai sebelumnya
    $sudah = db_satu("SELECT id FROM rating WHERE struk_id = ?", 'i', [$strukId]);
    if ($sudah) {
        return 'Pesanan ini sudah pernah Anda beri penilaian.';
    }

    $komentar = mb_substr(trim((string)$komentar), 0, 500);
    $ok = db_rating_simpan($strukId, $email, (int)$struk['pekerja_id'], $nilai, $komentar);

    return $ok
        ? 'Terima kasih, penilaian Anda berhasil tersimpan.'
        : 'Gagal menyimpan penilaian. Coba lagi beberapa saat lagi.';
}

/* ---------- Pekerja (dipakai admin.php) ---------- */

function layanan_pekerja()
{
    return ['jastip' => 'Jastip', 'anjem' => 'Antar Jemput', 'urusan' => 'Urusan Kampus'];
}

/* Return: array ['id' => int, 'password' => string] | 'duplikat_email' | false */
function tambah_pekerja($nama, array $layanan, $gender, $email, $adminId = 0, $sandiPlain = '')
{
    // 1. Cek unik email lintas tabel (customer, admin, pekerja)
    if (db_cari_customer($email) || db_cari_admin($email) || db_cari_pekerja($email)) {
        return 'duplikat_email';
    }

    $jk = $gender === 'P' ? 'Perempuan' : 'Laki-laki';

    // Kata sandi awal: gunakan input admin atau generate 10 karakter
    $sandiPlain = trim((string)$sandiPlain);
    if ($sandiPlain === '') {
        $sandiPlain = substr(bin2hex(random_bytes(8)), 0, 10);
    }

    // Simpan akun pekerja ke DB (tanpa NIM & tanpa SMTP)
    $sandiHash = password_hash($sandiPlain, PASSWORD_DEFAULT);
    $ok = db_jalankan(
        "INSERT INTO pekerja (fullname, email, password, jenis_kelamin, layanan) VALUES (?, ?, ?, ?, ?)",
        'sssss', [$nama, $email, $sandiHash, $jk, implode(',', array_filter($layanan))]
    );
    return $ok ? ['id' => db_id_terakhir(), 'password' => $sandiPlain] : false;
}

/* Admin mengubah sandi pekerja secara langsung (tanpa SMTP) */
function admin_ganti_sandi_pekerja($id, $sandiBaru)
{
    $row = db_satu("SELECT fullname, email FROM pekerja WHERE id = ?", 'i', [(int)$id]);
    if (!$row) return 'Pekerja tidak ditemukan.';

    $sandiBaru = trim((string)$sandiBaru);
    if (strlen($sandiBaru) < 8) return 'Kata sandi minimal 8 karakter.';

    $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
    return db_ubah_sandi_pekerja((int)$id, $hash)
        ? 'Kata sandi pekerja "' . $row['fullname'] . '" berhasil diperbarui.'
        : 'Gagal memperbarui kata sandi di database.';
}

function ubah_aktif_pekerja($id, $aktif)
{
    return db_ubah_status_pekerja($id, $aktif);
}

function hapus_pekerja($id)
{
    return db_hapus_pekerja($id);
}

/* password_baru.php memanggil nama ini */
function db_ubah_sandi($email, $hash)
{
    return db_ubah_sandi_customer($email, $hash);
}

/* ---------- Customer (dipakai admin.php) ---------- */

/* Return: array ['ok' => true, 'password' => string] | 'duplikat_email' | false */
function tambah_customer_admin($nama, $email, $sandiPlain = '')
{
    if (db_cari_customer($email) || db_cari_admin($email) || db_cari_pekerja($email)) {
        return 'duplikat_email';
    }

    $sandiPlain = trim((string)$sandiPlain);
    if ($sandiPlain === '') {
        $sandiPlain = substr(bin2hex(random_bytes(8)), 0, 10);
    }

    $hash = password_hash($sandiPlain, PASSWORD_DEFAULT);
    $ok = db_tambah_customer($email, $hash, $nama, 1);
    return $ok ? ['ok' => true, 'password' => $sandiPlain] : false;
}

/* Admin mereset kata sandi customer secara langsung (tanpa OTP / email) */
function admin_ganti_sandi_customer($email, $sandiBaru)
{
    $cust = db_cari_customer($email);
    if (!$cust || !empty($cust['deleted_at'])) {
        return 'Customer tidak ditemukan.';
    }

    $sandiBaru = trim((string)$sandiBaru);
    if (strlen($sandiBaru) < 8) {
        return 'Kata sandi minimal 8 karakter.';
    }

    $hash = password_hash($sandiBaru, PASSWORD_DEFAULT);
    if (!db_ubah_sandi_customer($email, $hash)) {
        return 'Gagal memperbarui kata sandi di database.';
    }

    // Pastikan aktif & bersihkan lockout jika ada
    db_jalankan("UPDATE customer SET is_verified = 1, failed_attempts = 0, lockout_time = NULL WHERE email = ?", 's', [$email]);
    return 'Kata sandi customer "' . $cust['fullname'] . '" berhasil direset.';
}
