# Log Perbaikan & Code Polish — Student Savior

Dokumen ini mencatat seluruh pembersihan kode, perbaikan sintaks, dan penanganan *error* yang telah dilakukan pada proyek Student Savior. Seluruh fitur eksisting tetap dipertahankan tanpa penambahan atau pengurangan fungsionalitas.

---

## 1. Modul Koneksi & Konfigurasi

### `php/koneksi.php`
- **Pencegahan Koneksi Berulang**: Menambahkan pengecekan `if (isset($koneksi) && $koneksi instanceof mysqli) return;` agar tidak terjadi pembukaan koneksi MySQL berulang kali saat berkas di-*include* dari berbagai tempat.
- **Dukungan `.env` Dinamis**: Menggunakan `env_get` dengan fallback yang aman ke `localhost`, `root`, ``, `db_savior`, dan port `3306`.
- **Koreksi Pesan Error**: Memperbaiki teks instruksi impor skema database yang sebelumnya salah mereferensikan `php/database.sql` menjadi `php/database_v3_final.sql`.

### `php/shared/config.php`
- **Penyempurnaan `env_get()`**: Memperbaiki penanganan `env_get` agar memeriksa nilai di `$_ENV` dan `$_SERVER` selain `getenv()`.
- **Sinkronisasi Variabel Lingkungan**: Nilai hasil baca `.env` kini secara otomatis disinkronkan ke `putenv()`, `$_ENV`, dan `$_SERVER`.
- **Format Berkas**: Memperbaiki ketiadaan karakter *newline* di akhir berkas (EOF).

---

## 2. Helper & Layanan Email

### `php/shared/helpers.php`
- **Perbaikan Format Pengiriman Email (PHPMailer)**: Menambahkan instruksi `$mail->isHTML(true)` pada fungsi `kirim_email_smtp()`. Sebelumnya, tanpa instruksi ini, PHPMailer mengirimkan konten secara *plain text*, mengakibatkan tag-tag HTML kode OTP tampil mentah di kotak masuk email pengguna.
- **Registrasi Ikon Booking**: Menambahkan pemetaan kunci `'cal'` dan `'booking'` yang mengarah ke `assets/icon_booking.svg` di dalam fungsi `icon_aset()`. Sebelumnya, pemanggilan `icon('cal', 34)` di `booking.html` menghasilkan elemen `<svg>` kosong.

---

## 3. Query Database & Keamanan Transaksi

### `php/shared/db.php`
- **Perbaikan Rate Limit OTP**:
  - Mengubah query `db_otp_rate_limit_check` menggunakan `SELECT COUNT(*) AS request_count` dalam jendela 1 jam.
  - Memperbaiki `db_otp_rate_limit_increment` agar pencatatan *attempt* tidak bermasalah dengan batasan *unique index*.
- **Pencegahan Foreign Key Violation (`db_terima_struk`)**:
  - Saat pesanan diterima tanpa menetapkan pekerja (`$pekerjaId = null`), binding tipe integer `'i'` pada mysqli sebelumnya dapat memasukkan nilai `0` yang melanggar *foreign key constraint* tabel `pekerja`. Query disesuaikan menjadi eksplisit `pekerja_id = NULL` bila parameter kosong.
- **Perbaikan Undefined Index di `db_struk_customer`**:
  - Menambahkan kolom `s.customer_email` pada klausa `SELECT` agar pemformatan struk oleh `db_format_struk()` tidak mengakses indeks yang belum terdefinisi.
- **Pembersihan Referensi Memori (`daftar_notifikasi`)**:
  - Menambahkan `unset($r)` setelah perulangan referensi `foreach ($rows as &$r)` untuk mencegah mutasi variabel memori yang tidak diinginkan pada eksekusi lanjutan.

---

## 4. Ruang Chat & Real-Time

### `php/chat/chat.php`
- **Validasi Akses Sesi**: Menambahkan pengecekan login di baris awal untuk menolak akses pengguna anonim dan mengarahkannya ke halaman login.
- **Penanganan Error JavaScript (`loadChat`)**:
  - Menambahkan pengujian `if (data.error)` sebelum memproses array percakapan. Hal ini mencegah error fatal runtime JavaScript (`TypeError: Cannot read properties of undefined (reading 'length')`) ketika API mengembalikan respons gagal.
- **Koreksi Alur Posisi Bubble Chat**:
  - Mengaktifkan variabel `isMe` untuk mendeteksi apakah pengirim pesan adalah akun yang sedang aktif. Bubble pesan milik sendiri kini konsisten berada di sisi kanan (`self-end`) dan pesan lawan bicara di sisi kiri (`self-start`), berlaku untuk peran pelanggan maupun admin.

### `php/popup/riwayat/riwayat.html` & `php/popup/riwayat/riwayat.css`
- **Isolasi Styling Tombol Chat**:
  - Mengganti class utility pihak ketiga yang tidak dimuat di dashboard dengan class CSS lokal (`.riwayat-kanan`, `.chat-btn`) yang telah didefinisikan secara mandiri di `riwayat.css`.

---

## 5. Alur Otentikasi & Validasi Input

### `php/register/register.php`
- **Pembersihan Pesan Error Ter-escape**: Mengubah pesan `$error` yang sebelumnya mengandung tag `<a href="...">` menjadi teks murni yang ramah pengguna, karena tampilan `register.html` menggunakan `e($error)` yang meng-escape karakter HTML.

### `php/lupa/lupa.php` & `php/password_baru/password_baru.php`
- **Perapian Indentasi**: Memperbaiki indentasi blok kondisi logika formulir.
- **Penanganan Galat Ubah Sandi**: Menambahkan cabang `else` pada pengecekan `db_ubah_sandi` di `password_baru.php` sehingga kegagalan eksekusi database memberikan umpan balik visual dan tidak terjadi *silent failure*.

### `php/admin/admin.php`
- **Pembersihan Pengecekan CSRF Redundan**: Menghapus verifikasi `if (!csrf_ok())` berulang di dalam cabang `aksi` karena sudah divalidasi di awal blok penanganan `POST`.

### `php/popup/checkout/checkout.php` & `php/dashboard/dashboard.php`
- **Pencegahan Undefined Key**: Menambahkan validasi `isset($menu[$id])` pada `checkout.php` dan aksi POST `jastip` di `dashboard.php` guna mencegah PHP notice saat menu tidak ditemukan.

---

## 6. Frontend & Script CLI

### `script.js`
- **Null Safety DOM Elements**: Menambahkan pemeriksaan keberadaan elemen sebelum mendaftarkan *event listener* pada `notice`, `noticeClose`, `menuBtn`, `closeBtn`, dan `overlay`.

### `php/popup/booking/booking.html`
- **Kerapian Sintaks PHP**: Menambahkan tag penutup `?>` pada baris akhir pemanggilan `sheet_tutup()`.

### `php/jan push ke git(test)/tes_smtp.php`
- **Perbaikan Path Import**: Mengubah pemanggilan `require_once __DIR__ . '/shared/helpers.php'` menjadi `dirname(__DIR__) . '/shared/helpers.php'` agar berkas pembantu dapat dimuat dengan tepat saat dijalankan melalui terminal CLI.

---

## 7. Status Verifikasi

| Komponen | Alat Uji | Status |
| :--- | :--- | :--- |
| Seluruh berkas PHP | PHP 8.3 CLI (`php -l`) | **100% Bebas Syntax Error** |
| Seluruh skrip JavaScript | Node.js Engine (`node -c`) | **100% Valid & Lolos Lint** |
| Muatan Helper & Koneksi | PHP Runtime Test | **Lolos & Bebas Fatal Error** |

