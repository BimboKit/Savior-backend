<?php
/* Kartu opsi di popup Jastip.
   - Menu makanan diambil dari tabel menu_jastip (tambah baris di database = kartu baru).
   - Satu opsi tetap di bawahnya (Makanan Lain). Ambil Paket adalah tab sendiri di popup Jastip. Mau opsi baru? Tambahkan satu baris di sini,
     buat folder popup-nya, lalu daftarkan di $popup pada dashboard.php. */
function opsi_jastip() {
    $opsi = [];
    foreach (menu_jastip() as $id => $m) {
        $opsi[] = ['judul' => $m['nama'], 'ket' => rupiah($m['harga']), 'foto' => $m['foto'], 'href' => 'dashboard.php?p=checkout&item=' . $id];
    }
    $opsi[] = ['judul' => 'Makanan Lain', 'ket' => 'Titip beli makanan pilihanmu', 'ikon' => 'cart', 'href' => 'dashboard.php?p=makananlain'];
    return $opsi;
}
