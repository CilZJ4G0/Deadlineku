<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tugas.php'); exit; }
cek_csrf();

[$sc, $st, $sp] = scope('user_id');
$n = jalankan($db, "DELETE FROM tugas WHERE id = ? $sc", 'i' . $st, array_merge([(int)($_POST['id'] ?? 0)], $sp));
$n ? flash('Tugas berhasil dihapus.') : flash('Tugas tidak ditemukan.', 'error');
header('Location: tugas.php');
