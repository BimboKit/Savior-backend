<?php
/* Halaman chat lama (berdiri sendiri) sudah digantikan popup chat di dalam
   dashboard / pekerja / admin. File ini hanya mengalihkan tautan lama. */
require __DIR__ . '/../shared/helpers.php';
$idStruk = (int)($_GET['struk_id'] ?? 0);
$peran   = $_SESSION['role'] ?? 'user';
if ($peran === 'pekerja')    header('Location: ../pekerja/pekerja.php?p=chat&id=' . $idStruk);
elseif ($peran === 'admin')  header('Location: ../admin/admin.php?p=chat&id=' . $idStruk);
else                         header('Location: ../dashboard/dashboard.php?p=chat&id=' . $idStruk);
exit;
