<?php
require __DIR__ . '/includes/fungsi.php';
wajib_admin();
$saya = login_user()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $uid  = (int)($_POST['id'] ?? 0);
    $aksi = $_POST['aksi'] ?? '';
    if ($uid === $saya) {
        flash('Anda tidak bisa mengubah atau menghapus akun sendiri.', 'error');
    } elseif ($aksi === 'role' && in_array($_POST['role'] ?? '', ['admin', 'user'], true)) {
        jalankan($db, 'UPDATE users SET role = ? WHERE id = ?', 'si', [$_POST['role'], $uid]);
        flash('Role pengguna diperbarui.');
    } elseif ($aksi === 'hapus') {
        jalankan($db, 'DELETE FROM users WHERE id = ?', 'i', [$uid]);
        flash('Pengguna beserta data tugasnya dihapus.');
    }
    header('Location: admin_users.php'); exit;
}

$users = ambil($db, 'SELECT u.id, u.nama, u.email, u.role, u.created_at, COUNT(t.id) AS jml_tugas
    FROM users u LEFT JOIN tugas t ON t.user_id = u.id
    GROUP BY u.id, u.nama, u.email, u.role, u.created_at ORDER BY u.created_at');

$judul = 'Kelola Pengguna';
include __DIR__ . '/includes/header.php';
?>
<h1>Kelola Pengguna</h1>
<div class="card"><div class="scroll"><table class="tbl">
  <tr><th>Nama</th><th>Email</th><th>Role</th><th>Jumlah Tugas</th><th>Terdaftar</th><th>Aksi</th></tr>
  <?php foreach ($users as $r): ?>
  <tr>
    <td><?= e($r['nama']) ?></td>
    <td><?= e($r['email']) ?></td>
    <td>
      <?php if ((int)$r['id'] === $saya): ?>
        <?= e($r['role']) ?> <small>(Anda)</small>
      <?php else: ?>
      <form class="inline" method="post">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="aksi" value="role">
        <select name="role" onchange="this.form.submit()">
          <option value="user" <?= $r['role'] === 'user' ? 'selected' : '' ?>>user</option>
          <option value="admin" <?= $r['role'] === 'admin' ? 'selected' : '' ?>>admin</option>
        </select>
      </form>
      <?php endif; ?>
    </td>
    <td><?= (int)$r['jml_tugas'] ?></td>
    <td><?= e(tgl($r['created_at'])) ?></td>
    <td>
      <?php if ((int)$r['id'] !== $saya): ?>
      <form class="inline" method="post" onsubmit="return confirm('Hapus pengguna ini beserta semua datanya?')">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>"><input type="hidden" name="aksi" value="hapus">
        <button class="btn kecil merah">Hapus</button>
      </form>
      <?php endif; ?>
    </td>
  </tr>
  <?php endforeach; ?>
</table></div></div>
<?php include __DIR__ . '/includes/footer.php'; ?>
