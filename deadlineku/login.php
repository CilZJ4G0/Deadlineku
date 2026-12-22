<?php
require __DIR__ . '/includes/fungsi.php';
if (login_user()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $email = trim($_POST['email'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $row = ambil($db, 'SELECT * FROM users WHERE email = ?', 's', [$email])[0] ?? null;
    if ($row && password_verify($pass, $row['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['id'], 'nama' => $row['nama'], 'role' => $row['role']];
        header('Location: dashboard.php'); exit;
    }
    $error = 'Email atau password salah.';
}
$judul = 'Masuk';
include __DIR__ . '/includes/header.php';
?>
<div class="auth-shell">
  <section class="auth-hero">
    <span class="auth-pill"><span class="auth-pill-dot" aria-hidden="true"></span> Manajemen Tugas &amp; Jadwal</span>
    <h1 class="auth-title">Jangan Biarkan <span>Deadline</span> Terlewat Lagi.</h1>
    <p class="auth-desc">
      <strong>DeadlineKu</strong> membantu mahasiswa mencatat tugas tiap mata kuliah, memantau progres pengerjaan, hingga mencetak laporan periode dengan rapi.
    </p>

    <div class="auth-preview">
      <div class="auth-preview-head">
        <span>Pantauan Deadline</span>
        <span class="mut">Contoh Tampilan</span>
      </div>
      <table class="tbl auth-preview-tbl">
        <thead>
          <tr><th>Tugas</th><th>Sisa Waktu</th><th>Status</th></tr>
        </thead>
        <tbody>
          <tr>
            <td><b>Laporan Basis Data</b><br><small>IF204 · Pemodelan ER</small></td>
            <td><span class="tag danger">Besok, 23:59</span></td>
            <td><span class="badge belum">Belum</span></td>
          </tr>
          <tr>
            <td><b>Presentasi Web Lanjut</b><br><small>IF302 · REST API</small></td>
            <td><span class="tag warn">3 hari lagi</span></td>
            <td><span class="badge proses">Proses</span></td>
          </tr>
          <tr>
            <td><b>Resume Sistem Operasi</b><br><small>IF201 · Bab 4</small></td>
            <td><span class="tag ok">Terkumpul</span></td>
            <td><span class="badge selesai">Selesai</span></td>
          </tr>
        </tbody>
      </table>
    </div>

    <div class="auth-features">
      <span>Pengingat otomatis H-3</span>
      <span>Progres per mata kuliah</span>
      <span>Ekspor &amp; cetak laporan</span>
    </div>
  </section>

  <div class="card auth">
    <h1>Masuk ke DeadlineKu</h1>
    <p class="auth-sub mut">Masuk untuk melanjutkan pengelolaan tugasmu.</p>
    <?php if ($error): ?><div class="alert error"><?= e($error) ?></div><?php endif; ?>
    <form method="post">
      <?= csrf_field() ?>
      <div class="f"><label>Email</label><input type="email" name="email" value="<?= e($_POST['email'] ?? '') ?>" placeholder="nama@email.com" required></div>
      <div class="f"><label>Password</label><input type="password" name="password" placeholder="Masukkan password" required></div>
      <button class="btn" style="width:100%">Masuk</button>
    </form>
    <p class="mut" style="text-align:center;margin-top:16px">Belum punya akun? <a href="register.php">Daftar</a></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
