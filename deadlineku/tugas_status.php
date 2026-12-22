<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') { header('Location: tugas.php'); exit; }
cek_csrf();

$status = $_POST['status'] ?? '';
if (isset(STATUS[$status])) {
    [$sc, $st, $sp] = scope('user_id');
    jalankan($db, "UPDATE tugas SET status = ? WHERE id = ? $sc", 'si' . $st, array_merge([$status, (int)($_POST['id'] ?? 0)], $sp));
    flash('Status tugas diperbarui.');
}
kembali_ke('tugas.php');
