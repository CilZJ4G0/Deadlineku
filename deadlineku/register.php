<?php
require __DIR__ . '/includes/fungsi.php';
if (login_user()) { header('Location: dashboard.php'); exit; }

$error = [];
$nama = $email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $nama  = trim($_POST['nama'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $konf  = $_POST['konfirmasi'] ?? '';

    if ($nama === '') $error[] = 'Nama wajib diisi.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $error[] = 'Format email tidak valid.';
    if (mb_strlen($nama) > 100) $error[] = 'Nama maksimal 100 karakter.';
    if (mb_strlen($email) > 100) $error[] = 'Email maksimal 100 karakter.';
    if (strlen($pass) < 6) $error[] = 'Password minimal 6 karakter.';
    if ($pass !== $konf) $error[] = 'Konfirmasi password tidak sama.';
    if (!$error && ambil($db, 'SELECT id FROM users WHERE email = ?', 's', [$email])) $error[] = 'Email sudah terdaftar.';

    if (!$error) {
        // Pendaftaran publik selalu berperan "user"; admin hanya bisa diangkat oleh admin.
        jalankan($db, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')", 'sss',
                 [$nama, $email, password_hash($pass, PASSWORD_DEFAULT)]);
        flash('Pendaftaran berhasil, silakan masuk.');
        header('Location: login.php'); exit;
    }
}
$judul = 'Daftar';
include __DIR__ . '/includes/header.php';
?>
<div class="card auth">
  <h1>Buat Akun</h1>
  <?php foreach ($error as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="f"><label>Nama</label><input name="nama" maxlength="100" value="<?= e($nama) ?>" required></div>
    <div class="f"><label>Email</label><input type="email" maxlength="100" name="email" value="<?= e($email) ?>" required></div>
    <div class="f"><label>Password</label><input type="password" name="password" required></div>
    <div class="f"><label>Konfirmasi Password</label><input type="password" name="konfirmasi" required></div>
    <button class="btn" style="width:100%">Daftar</button>
  </form>
  <p class="mut" style="text-align:center">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
