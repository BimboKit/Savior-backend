<?php
/* <head> bersama. Halaman mengisi sebelum meng-include file ini:
     $judul   = 'Nama Halaman';
     $css     = ['login/login.css'];      // css tambahan, relatif terhadap folder php/
     $refresh = '3;url=...';              // (opsional) pindah halaman otomatis
*/
$judul = $judul ?? 'Student Savior';
$css = $css ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#07A4F2">
    <title><?= e($judul) ?> - Student Savior</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="icon" href="../../assets/logo_icon_color.svg">
    <link rel="stylesheet" href="../shared/css/base.css">
<?php foreach ($css as $berkas): ?>
    <link rel="stylesheet" href="../<?= e($berkas) ?>">
<?php endforeach; ?>
<?php if (!empty($refresh)): ?>
    <meta http-equiv="refresh" content="<?= e($refresh) ?>">
<?php endif; ?>
</head>
