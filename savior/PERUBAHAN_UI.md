# Perubahan tampilan (menyesuaikan frontend, logika backend tetap)

Versi: A — login dua pintu (Pelanggan / Pekerja & Admin) seperti frontend

## Dikerjakan
- Semua teks "driver" -> "pekerja"; Pusat Bantuan & landing page disamakan dengan frontend.
- Checkout Jastip: tanpa ongkir & total (harga menu = harga penjual, ongkir/deal lewat chat). Total di database kini = harga menu x jumlah.
- Kartu pesanan (beranda) & Riwayat: tanpa baris total; tombol Chat Pekerja ABU-ABU (tidak bisa diklik) saat "Menunggu Konfirmasi", aktif setelah pekerja menerima, hilang bila dibatalkan. Tombol Batalkan & Beri Rating satu baris aksi. Toast "Buka chat" setelah pesan dihapus.
- Rating: form inline di Riwayat tetap dipakai (tombol "Beri Rating" di kartu mengarah ke Riwayat).
- Link lokasi (Anjem, Ambil Paket, Makanan Lain): hanya link Google Maps (maps.app.goo.gl, goo.gl/maps, google.*/maps). Dicek di browser (pesan langsung muncul) dan di server.
- "Urus Berkas" -> "Urusan Kampus" (judul, teks, placeholder, default judul pesanan).
- Atas Nama: otomatis dari akun (tidak bisa diedit); struk/admin/pekerja/chat membaca nama akun terbaru via JOIN customer.
- Admin: tab Pekerja Aktif | Pesanan Hari Ini | Riwayat, admin hanya memantau (tombol terima/ubah status admin dihilangkan; pekerja yang menerima lewat "Ambil Pesanan"). Chat per pesanan lewat chat/chat.php.
- Pekerja: baris total biaya dihapus, teks banner disesuaikan.

## Sengaja tidak diubah
- Estimasi biaya (Anjem / Ambil Paket / Makanan Lain / Urusan Kampus), chip ringkasan layanan, ganti sandi/layanan oleh admin, rating pekerja.
- Frontend yang belum ada backend-nya dilewati: status "Ditolak", popup rating (localStorage), kanal Chat Admin<->Pekerja.
