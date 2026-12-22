<?php
# Tujuan: Menyiapkan sesi, zona waktu, dan sambungan ke MySQL.
#Kegunaan: Dimuat oleh fungsi.php sehingga tersedia di semua halaman melalui variabel $db
// Sesuaikan dengan pengaturan MySQL Anda (XAMPP default: root tanpa password)
if (session_status() === PHP_SESSION_NONE) session_start(); #Memulai session bila belum aktif
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Jakarta');

$db = new mysqli('localhost', 'root', '', 'deadlineku');
$db->set_charset('utf8mb4');
$db->query("SET time_zone = '+07:00'"); #agar NOW() cocok dengan waktu PHP
