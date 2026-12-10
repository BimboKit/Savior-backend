<?php
/* ==========================================================
   KOMPONEN BERSAMA ADMIN & PEKERJA (tampilan)
   - staf_tab()           : baris tab navigasi
   - staf_kartu_pesanan() : kartu pesanan (admin: hanya memantau + tombol chat)
   Chat dibuka sebagai popup di halaman asal: admin.php?p=chat&id=<id> / pekerja.php?p=chat&id=<id>
   ========================================================== */

/* Tab navigasi: $tabs = [kunci => label], $aktif = kunci tab terbuka, $dasar = 'admin.php' | 'pekerja.php' */
function staf_tab(array $tabs, $aktif, $dasar)
{
    echo '<nav class="staf-tab" aria-label="Menu halaman">';
    foreach ($tabs as $k => $label) {
        echo '<a href="' . e($dasar) . '?tab=' . e($k) . '"' . ($k === $aktif ? ' class="on" aria-current="page"' : '') . '>' . e($label) . '</a>';
    }
    echo '</nav>';
}

/* Kartu satu pesanan. $chat = true -> tampil tombol "Buka Chat" (abu-abu bila pesanan belum diterima pekerja) */
function staf_kartu_pesanan(array $o, $i, $chat = true)
{
    $tema = ['Antar Pesanan' => 'jastip', 'Antar Jemput' => 'anjem', 'Urusan Kampus' => 'urusan'][$o['jenis']] ?? 'urusan';
    $bad  = $o['status'] === STATUS_BATAL;
    $cari = strtolower(trim($o['invoice'] . ' ' . $o['nama'] . ' ' . ($o['akun'] ?? '') . ' ' . $o['barang'] . ' ' . ($o['pekerja_nama'] ?? '')));
    ?>
    <article class="order-card reveal" style="--d:<?= min((int)$i, 8) + 2 ?>" data-cari="<?= e($cari) ?>" data-status="<?= e($o['status_db'] ?? '') ?>" data-waktu="<?= (int)$o['waktu'] ?>">
        <div class="order-head t-<?= e($tema) ?>"><b>Jenis Jasa : <?= e($o['jenis']) ?></b><small><?= e(tanggal_id($o['waktu'])) ?></small></div>
        <div class="order-rows">
            <div class="row"><span>Atas Nama</span><b><?= e($o['nama']) ?></b></div>
            <div class="row"><span>Akun Pemesan</span><b><?= e($o['akun'] ?: '-') ?></b></div>
            <div class="row"><span>Invoice</span><b><?= e($o['invoice']) ?></b></div>
            <div class="row"><span>Catatan</span><b><?= e($o['catatan']) ?></b></div>
            <div class="row"><span>Jenis Barang</span><b><?= e($o['barang']) ?></b></div>
            <?php if ($o['link'] !== ''): ?>
            <div class="row"><span>Link Lokasi</span><b><a class="link" href="<?= e($o['link']) ?>" target="_blank" rel="noopener noreferrer">Buka lokasi</a></b></div>
            <?php endif; ?>
            <div class="row"><span>Status</span><b class="status <?= e(status_kelas($o['status'])) ?>"><?= icon($bad ? 'close' : 'check', 16) ?><?= e($o['status']) ?></b></div>
            <?php if ($o['pekerja_nama'] !== ''): ?>
            <div class="row"><span>Pekerja</span><b><?= e($o['pekerja_nama']) ?></b></div>
            <?php endif; ?>
        </div>
        <?php if ($chat && !$bad): ?>
        <div class="order-actions">
            <?php if ($o['status'] === STATUS_MENUNGGU): ?>
                <span class="btn btn-outline btn-chat is-disabled" role="button" aria-disabled="true" title="Chat aktif setelah pesanan diterima pekerja">Buka Chat</span>
            <?php else: ?>
                <a class="btn btn-outline btn-chat" href="<?= basename($_SERVER['PHP_SELF']) === 'admin.php' ? 'admin.php' : 'pekerja.php' ?>?p=chat&amp;id=<?= (int)$o['id'] ?>">Buka Chat</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
    </article>
    <?php
}
