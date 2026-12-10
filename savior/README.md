# Student Savior — struktur & cara pasang

Setiap halaman punya foldernya sendiri berisi tiga file dengan nama yang sama:
`nama.php` (logika), `nama.html` (tampilan), `nama.css` (gaya).
`nama.php` menyiapkan data lalu men-`include` `nama.html`, jadi untuk mengubah tampilan cukup buka `.html` dan `.css` di folder itu.

```
student-savior/                     <- taruh di htdocs (XAMPP) / folder web
├── index.html  style.css  script.js    Landing page (buka lewat http://localhost/student-savior/)
├── assets/                             Semua gambar, ikon, dan logo SVG
└── php/
    ├── koneksi.php                     Koneksi database
    ├── database.sql                    Skema tim (6 tabel) + data awal (jalankan sekali)
    ├── logout.php                      Keluar (tidak punya tampilan)
    │
    ├── splash/            splash.php        splash.html        splash.css          Splash screen -> otomatis ke onboarding
    ├── onboarding/        onboarding.php    onboarding.html    onboarding.css      Layar sambutan: Masuk / Daftar
    ├── login/             login.php         login.html         login.css           Email + kata sandi
    ├── register/          register.php      register.html      register.css        Daftar akun
    ├── otp/               otp.php           otp.html           otp.css             Kode OTP (daftar & lupa sandi)
    ├── lupa/              lupa.php          lupa.html          lupa.css            Lupa kata sandi
    ├── password_baru/     password_baru.php password_baru.html password_baru.css   Atur kata sandi baru
    ├── dashboard/         dashboard.php     dashboard.html     dashboard.css       Beranda
    │
    ├── popup/                          Popup yang terbuka di atas beranda (dashboard.php?p=...)
    │   ├── jastip/          (?p=jastip)       ├── checkout/       (?p=checkout&item=1)
    │   ├── anjem/           (?p=anjem)        ├── urusankampus/   (?p=urusan)
    │   ├── notifikasi/     (?p=notifikasi)
    │   ├── riwayat/         (?p=riwayat)      ├── pusatbantuan/   (?p=bantuan)
    │   ├── profil/          (?p=profil)       └── humberger/      (menu hamburger)
    │   (tiap folder: nama.php + nama.html + nama.css)
    │
    └── shared/                         Dipakai banyak halaman
        ├── css/base.css                Warna, font, tombol, form, animasi (semua halaman)
        ├── css/auth.css                Kerangka halaman masuk/daftar/OTP/sandi
        ├── css/sheet.css               Kerangka popup + komponen form bersama
        ├── js/app.js                   Lihat sandi, kotak OTP, hitung estimasi biaya
        ├── config.php                  Domain email kampus, kode OTP demo, link Instagram, tarif
        ├── helpers.php                 Fungsi bantu + ikon
        ├── head.php                    <head> bersama (memuat base.css + css halaman)
        ├── sheet.php                   Kerangka popup
        ├── db.php                      Semua query (akun, lockout, menu, struk, notifikasi)
        └── data_opsi.php               Kartu opsi popup Jastip
```

## Langkah pasang
1. Salin folder ke `htdocs`, buka `http://localhost/student-savior/` (jangan klik dua kali `index.html`).
2. Jalankan `php/database.sql` di phpMyAdmin (database `db_savior`).
3. Sesuaikan `php/shared/config.php` (domain email kampus, link Instagram).
4. Kode OTP demo: `1330 2026` (selama `MODE_DEMO = true`).

## Alur
- Landing: tombol **Mulai Sekarang** dan **Masuk** -> `php/login/login.php`.
- Pintu masuk aplikasi dengan splash: `php/splash/splash.php` -> onboarding -> login.
- Daftar -> OTP -> beranda. Lupa sandi -> OTP -> sandi baru -> login.

## Menambah popup/halaman baru
- Popup: buat folder `popup/<nama>/` berisi `<nama>.php`, `<nama>.html`, `<nama>.css`, lalu daftarkan di array `$popup` pada `dashboard/dashboard.php`.
- Halaman: buat folder `<nama>/` dengan tiga file yang sama; di `.php` isi `$css` dan `$judul`, lalu `include` `.html`-nya (lihat `login/login.php` sebagai contoh).

## Layout desktop vs mobile

- Di bawah 960px: tampilan kolom ala mobile (sesuai desain Figma mobile).
- Mulai 960px (laptop/desktop): layout melebar, gaya visual tetap sama.
  - Login/Daftar/OTP/Lupa/Sandi baru: dua panel (kiri biru, kanan form) -> `php/shared/css/auth.css`
  - Onboarding: logo + kubah biru bulat (tanpa batik) -> `php/onboarding/onboarding.css`
  - Beranda: header dengan menu inline, kartu layanan 4 kolom, pesanan 2 kolom -> `php/dashboard/dashboard.css`
  - Popup: dialog di tengah layar (lebar 600px) -> `php/shared/css/sheet.css`; menu Jastip 3 kolom -> `php/popup/jastip/jastip.css`
  - Aturan dasar (body & .app tanpa batas lebar) -> `php/shared/css/base.css`
- Semua aturan desktop ada di blok `@media (min-width: 960px)` di bagian bawah tiap file CSS.

## Warna per fitur

Jastip oranye, Anjem hijau, Urusan Kampus/Administrasi biru. Biru #07A4F2 tetap warna merek (logo, tombol umum, login).
- Definisi warna: blok `.t-jastip / .t-anjem / .t-urusan` di `php/shared/css/base.css` (ganti hex di sini saja).
- Kartu beranda: class `t-...` di `php/dashboard/dashboard.html`.
- Popup: argumen ketiga `sheet_buka('Judul', 'kembali', 'jastip')` di tiap `php/popup/<nama>/<nama>.html`.

## Catatan terbaru

- Fitur: hanya 3 (Jastip, Antar Jemput, Administrasi). Booking dihapus (folder `popup/booking` & kartunya).
- Jastip tanpa peta; Antar Jemput hanya motor. Tiap form punya kotak "Atas Nama" (`blok_nama()` di `php/shared/sheet.php`) -> tampil sebagai "Atas Nama" di kartu pesanan.
- Database mati/belum dibuat: `php/koneksi.php` tidak lagi menampilkan error PHP; halaman login/daftar/lupa/OTP/sandi baru menampilkan alert merah (`alert_db()`).
- `php/.htaccess` menolak akses langsung ke file `.html` (file tampilan harus dibuka lewat file `.php` di foldernya).
- Logo tidak lagi memakai animasi melayang tak berujung (penyebab logo tampak bergetar).
- Landing: menu Kontak berupa dropdown WhatsApp/Instagram. TODO: isi nomor WhatsApp & akun Instagram di `index.html` (cari "TODO").

## Alur masuk, peran User/Admin, dan akun admin

- Alur: landing (tombol Masuk) -> `splash` (3 detik) -> `onboarding` -> `login`.
- Halaman login punya pilihan **Masuk sebagai: User | Admin**. Akun harus cocok dengan pilihan itu.
  - User -> `php/dashboard/dashboard.php`   |   Admin -> `php/admin/admin.php`
- Mahasiswa ada di tabel `user_pengguna`, admin di `user_admin` (pilihan "Masuk sebagai" menentukan tabel yang dicek).
- **Akun admin bawaan** (dibuat oleh `php/database.sql`):  `admin@horizon.ac.id`  /  `Admin#2026`  — segera ganti.
- Dashboard admin (`php/admin/`) sengaja kosong: tambahkan isinya di `admin.html` (gaya di `admin.css`).
  Admin tidak bisa membuka dashboard user dan sebaliknya (`wajib_login()` / `wajib_admin()` di `php/shared/helpers.php`).
- Antar Jemput: tanpa peta (kolom jarak manual tetap ada untuk estimasi biaya).
- Landing dibuka tanpa server PHP (klik dua kali file / server tanpa PHP): klik Masuk memunculkan peringatan, bukan kode PHP.

## Popup & form (pembaruan)

- Administrasi: tanpa peta, tanpa "Cari Lokasi & Rute", tanpa jarak. Biaya jasa tetap = `TARIF_BERKAS_DASAR` di `php/shared/config.php`.
- Jastip: jumlah pesanan diubah lewat anak panah di kolom angka (atau ketik); tombol + / - dihapus.
- Peringatan "Tutup formulir?": muncul bila pengguna menekan area gelap di sekitar popup, tombol X, atau tombol kembali setelah formulir terisi (kode di `php/shared/js/app.js`, tampilan di `php/shared/sheet.php` + `sheet.css`). Formulir kosong ditutup tanpa peringatan.
- Tombol "Pesan Sekarang" dikunci setelah ditekan sehingga pesanan tidak terkirim dobel.


## Catatan revisi terbaru
- Halaman auth (masuk, daftar, OTP, lupa, sandi baru) memakai satu card; kepala card dari `auth_kepala()` di `php/shared/helpers.php` sehingga logo/judul selalu di posisi sama.
- Popup hanya punya tombol X (tanpa panah kembali). Tombol Keluar ada di popup Profil.
- Jastip: kartu opsi dari `opsi_jastip()` di `php/shared/data_opsi.php` (menu makanan diambil dari tabel `menu_jastip`). Popup baru: `popup/makananlain`; form Ambil Paket (`popup/ambilpaket`) tampil sebagai tab di popup Jastip.
- Kartu estimasi satu gaya untuk semua fitur: `blok_estimasi([...])` di `php/shared/sheet.php`. Tarif di `php/shared/config.php` (angka masih contoh).

## Database (skema tim)
- Impor `php/database.sql` (isinya skema `db_savior.sql` dari tim + data awal). Perubahan dari file tim ditandai `[DITAMBAH]`: charset utf8mb4, `IF NOT EXISTS`, kolom `struk.atas_nama`, serta isi awal `kategori_pesanan`, `menu_jastip`, dan akun admin.
- Login: salah kata sandi `BATAS_GAGAL_LOGIN` (5) kali -> `lockout_time` diisi `DURASI_KUNCI_MENIT` (15) menit. Ubah angkanya di `php/shared/config.php`. Berhasil login / ganti sandi lewat "Lupa kata sandi" -> hitungan direset.
- Kata sandi baru (daftar & sandi baru): minimal 10 karakter, ada huruf, angka, dan simbol (`sandi_galat()` di `helpers.php`).
- Pesanan masuk ke tabel `struk`, notifikasi ke tabel `notifikasi` (lonceng merah = ada yang belum dibaca).


## Revisi 17 Oktober 2026

- **Kubah onboarding** kini lingkaran sempurna (`onboarding.css`, `::before` dengan `aspect-ratio: 1`).
- **Login**: teks "Belum memiliki akun?" tepat di tengah antara tombol Masuk dan Hubungi Kami.
- **Profil**: username (`user_pengguna.fullname`) bisa diubah lewat ikon pensil (`assets/icon_pencil.svg`) di dalam kolom.
- **Popup**: batang gulir disembunyikan, gulir tidak tembus ke halaman belakang (`overscroll-behavior`, halaman dikunci saat popup terbuka).
- **Link lokasi** menggantikan perkiraan jarak di Antar Jemput, Makanan Lain, dan Ambil Paket (disimpan di kolom `struk.link_lokasi`). Estimasi memakai tarif dasar tetap (+ tarif per Kg untuk Ambil Paket); harga pasti dikonfirmasi driver.
- **Batalkan pesanan**: tombol di kartu pesanan, hanya selama status `Menunggu Konfirmasi` (status baru: `Dibatalkan`).
- **Admin** (`php/admin/`): kartu Hi, Admin; Tambah Pekerja (nama, kategori layanan boleh lebih dari satu, jenis kelamin, NIM, email); daftar pekerja (aktif/nonaktif, hapus); daftar struk pelanggan + tombol **Terima Pesanan** dengan dialog "Terima pesanan ini ?" (status baru: `Pesanan Diterima`, pelanggan mendapat notifikasi).
- **User**: kartu "Layanan Sedang Aktif" menghitung pekerja aktif dari database dan punya panah untuk membuka daftar pekerja (nama, jenis kelamin, layanan). NIM dan email hanya terlihat admin.
- **Database**: tabel baru `pekerja`, `pekerja_layanan`, kolom `struk.link_lokasi`. Sudah pernah impor? Jalankan `php/database_update.sql`. Belum? Cukup impor `php/database.sql`.

### Penyesuaian ke database versi tim (feedback)
- `php/database.sql` kini memakai file terbaru dari tim (8 tabel: `pekerja`, `pekerja_kategori`, kolom `updated_at`/`deleted_at`/`diterima_pada`). Satu tambahan dari saya: kolom `struk.link_lokasi` (ditandai `[DITAMBAH]`) untuk fitur link lokasi.
- Login mengabaikan akun mahasiswa yang `deleted_at`-nya terisi; ubah nama memakai `updated_at` otomatis.
- Admin meng-ACC pesanan: `struk_status = 'Pesanan Diterima'` dan `diterima_pada = NOW()`. Pembatalan hanya bila status masih `Menunggu Konfirmasi` dan `diterima_pada` masih NULL; status menjadi `Dibatalkan` (pesanan tidak dihapus, tanpa batas waktu).
- Belum dikerjakan (tidak diminta): fitur hapus akun (soft delete).
- Sudah impor versi lama? `DROP DATABASE db_savior;` lalu impor ulang `database.sql` (data uji hilang). Sudah impor versi tim? Cukup jalankan `database_update.sql`.
