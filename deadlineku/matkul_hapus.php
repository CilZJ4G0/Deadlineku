<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: matkul.php'); exit; }
cek_csrf();

[$sc, $st, $sp] = scope('user_id');
$n = jalankan($db, "DELETE FROM mata_kuliah WHERE id = ? $sc", 'i' . $st, array_merge([(int)($_POST['id'] ?? 0)], $sp));
$n ? flash('Mata kuliah (dan tugas di dalamnya) berhasil dihapus.') : flash('Mata kuliah tidak ditemukan.', 'error');
header('Location: matkul.php');
