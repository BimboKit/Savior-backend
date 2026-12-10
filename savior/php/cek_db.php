<?php
$c = @mysqli_connect('localhost', 'savior_app', 'SaviorApp2026', 'db_savior', 3306);
echo $c ? 'BERHASIL' : 'GAGAL: ' . mysqli_connect_errno() . ' - ' . mysqli_connect_error();