<?php
/* ==========================================================
   SHEET — kerangka popup (dialog) + potongan form yang dipakai
   bersama oleh popup Jastip, Anjem, dan Administrasi.
   Menutup popup = kembali ke dashboard.php
   ========================================================== */

/* Membuka popup. Tutup dengan sheet_tutup().
   $judul  : judul di bagian atas popup
   $kembali: tidak dipakai lagi (popup hanya punya tombol X)
   $ket    : (opsional) deskripsi singkat di bawah judul
   $tema   : (opsional) warna fitur: 'jastip' | 'anjem' | 'urusan' */
function sheet_buka($judul, $kembali = null, $tema = '', $ket = '')
{
    $kelas = 'sheet' . ($tema ? ' t-' . e($tema) : '');
    $GLOBALS['sheet_kembali'] = $kembali ?: 'dashboard.php';   // tujuan saat popup ditutup
    $tujuan = e($GLOBALS['sheet_kembali']);

    echo '<div class="sheet-layer">';
    echo '<a class="scrim" href="' . $tujuan . '" aria-label="Tutup"></a>';   // latar gelap
    echo '<section class="' . $kelas . '" role="dialog" aria-modal="true" '
       . 'aria-label="' . e($judul) . '">';

    // Kepala popup: judul [X tutup] (tanpa panah kembali)
    echo '<div class="sheet-head">';
    echo '<h2>' . e($judul) . '</h2>';
    echo '<a class="back close" href="' . $tujuan . '" aria-label="Tutup">'
       . icon('close', 20) . '</a>';
    echo '</div>';
    if ($ket) {
        echo '<p class="sheet-desc">' . e($ket) . '</p>';
    }
}

/* Menutup popup yang dibuka sheet_buka().
   Juga mencetak kotak peringatan "Tutup formulir?" (tersembunyi). js/app.js menampilkannya
   bila pengguna menekan area gelap di sekitar popup, tombol X, atau tombol kembali
   padahal formulir sudah terisi, supaya data tidak hilang dan tidak perlu diisi berulang. */
function sheet_tutup()
{
    echo '</section>';
    ?>
    <div class="konfirmasi" hidden role="alertdialog" aria-modal="true" aria-labelledby="kf-judul">
        <div class="konfirmasi-box">
            <h3 id="kf-judul">Tutup formulir?</h3>
            <p>Data yang sudah kamu isi belum dikirim dan akan hilang.</p>
            <div class="konfirmasi-aksi">
                <button class="btn btn-primary" type="button" data-kf="tetap">Lanjut mengisi</button>
                <a class="btn btn-outline" href="<?= e($GLOBALS['sheet_kembali'] ?? 'dashboard.php') ?>" data-kf="tutup">Ya, tutup</a>
            </div>
        </div>
    </div>
    <?php
    echo '</div>';
}

/* Kotak "Atas Nama" — terisi otomatis dari nama akun (tidak bisa diedit).
   Struk selalu menampilkan nama akun terbaru, jadi ubah namanya lewat Profil. */
function blok_nama($nilai = '')
{
    ?>
    <div class="box">
        <h3>Atas Nama</h3>
        <div class="input-wrap">
            <span class="field-icon"><?= icon('user', 18) ?></span>
            <input class="input has-icon-l" type="text" value="<?= e($nilai) ?>" readonly
                   aria-label="Atas nama (sesuai akun)">
        </div>
        <p class="hint">Nama mengikuti akunmu. Ingin mengubahnya? Buka menu <b>Profil</b>.</p>
    </div>
    <?php
}

/* Blok "Cari Lokasi & Rute".
   $labelA/$nameA  : placeholder & name input pertama (titik awal)
   $labelB/$nameB  : placeholder & name input kedua (tujuan)
   $nilaiA/$nilaiB : isi awal input (opsional)
   $peta           : true = tampilkan gambar peta statis
   $link           : true = tampilkan kolom "Link Lokasi" (pemesan menempel tautan Google Maps dsb.) */
function blok_lokasi($labelA, $nameA, $labelB, $nameB,
                     $nilaiA = '', $nilaiB = '', $peta = true, $link = true)
{
    ?>
    <span class="label-sm" style="margin-top:0">Cari Lokasi &amp; Rute</span>
    <div class="box">
        <div class="stack-sm">
            <div class="input-wrap">
                <span class="field-icon"><?= icon('pin', 18) ?></span>
                <input class="input has-icon-l" type="text" name="<?= $nameA ?>"
                       value="<?= e($nilaiA) ?>" placeholder="<?= e($labelA) ?>" required>
            </div>
            <div class="input-wrap">
                <span class="field-icon"><?= icon('nav', 18) ?></span>
                <input class="input has-icon-l" type="text" name="<?= $nameB ?>"
                       value="<?= e($nilaiB) ?>" placeholder="<?= e($labelB) ?>" required>
            </div>
        </div>
    </div>

    <?php if ($peta): ?>
        <div class="map"><img src="../../assets/maps.svg" alt="Peta lokasi kampus"></div>
    <?php endif; ?>

    <?php if ($link): ?>
        <span class="label-sm" style="margin-top:0">Link Lokasi</span>
        <div class="box">
            <div class="input-wrap">
                <span class="field-icon"><?= icon('pin', 18) ?></span>
                <input class="input has-icon-l" type="url" name="link_lokasi" maxlength="500"
                       inputmode="url" autocomplete="off" required data-link-maps
                       placeholder="Contoh: https://maps.app.goo.gl/...">
            </div>
            <p class="hint">Buka Google Maps, pilih titik lokasimu, tekan <b>Bagikan</b>, salin
               link-nya, lalu tempel di sini. Link hanya perlu dikirim <b>sekali di sini</b>
               (tidak perlu dikirim ulang lewat chat) agar pekerja bisa cek jarak sebelum deal harga.</p>
        </div>
    <?php endif; ?>
    <?php
}

/* Blok "Berat item" (Kg) — dipakai fitur ambil paket/barang */
function blok_berat()
{
    ?>
    <span class="label-sm" style="margin-top:0">Berat Item</span>
    <div class="box">
        <div class="unit">
            <input class="input" type="number" name="berat" min="0.1" max="30" step="0.1"
                   placeholder="Contoh: 2" required>
            <em>Kg</em>
        </div>
    </div>
    <?php
}

/* Blok "Catatan" (opsional) */
function blok_catatan($placeholder = 'Tulis catatan untuk pekerja', $wajib = false)
{
    ?>
    <span class="label-sm" style="margin-top:0">Catatan</span>
    <div class="box">
        <textarea class="input" name="catatan" placeholder="<?= e($placeholder) ?>"
                  <?= $wajib ? 'required' : '' ?>></textarea>
    </div>
    <?php
}

/* Kartu "Estimasi Biaya" (satu gaya untuk semua fitur) — angka dihitung ulang oleh js/app.js.
   $o['dasar'] : tarif dasar tetap
   $o['perkg'] : tambahan per Kg (0 = tanpa baris berat)
   $o['tetap'] : teks baris untuk biaya tetap, mis. 'Biaya Jasa' (tanpa berat) */
function blok_estimasi(array $o)
{
    $dasar = (int)($o['dasar'] ?? 0);
    $perkg = (int)($o['perkg'] ?? 0);
    $tetap = $o['tetap'] ?? '';
    ?>
    <div class="estimate" data-estimasi data-dasar="<?= $dasar ?>" data-perkg="<?= $perkg ?>">
        <small>Estimasi Biaya</small>
        <div class="big" id="est-total"><?= rupiah_titik($dasar) ?></div>
        <div class="est-rows">
            <div class="line"><span><?= e($tetap ?: 'Tarif Dasar') ?></span><b><?= rupiah_titik($dasar) ?></b></div>
        <?php if ($perkg && !$tetap): ?>
            <div class="line"><span>Tarif Berat <span id="est-kg">(0 Kg)</span></span><b
                id="est-berat"><?= rupiah_titik(0) ?></b></div>
        <?php endif; ?>
        </div>
        <p>Harga ini berupa estimasi. Jarak, faktor cuaca, waktu, dan kondisi lain dapat
           mempengaruhi perubahan harga. Silahkan tanyakan ke pekerja untuk detail pastinya</p>
    </div>
    <?php
}
