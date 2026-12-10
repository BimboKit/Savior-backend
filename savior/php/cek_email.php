<?php

require __DIR__ . '/shared/helpers.php';
$ok = kirim_email_smtp('yarma.zarco12@gmail.com', 'tes smtp', 'tes berhasil.</p>');
echo $ok ? 'terkirim' : 'gagal:lihat pesan error.log';

?>