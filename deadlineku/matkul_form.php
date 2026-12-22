<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);
$data = ['kode' => '', 'nama' => '', 'dosen' => ''];
if ($id) {
    [$sc, $st, $sp] = scope('user_id');
    $row = ambil($db, "SELECT * FROM mata_kuliah WHERE id = ? $sc", 'i' . $st, array_merge([$id], $sp))[0] ?? null;
    if (!$row) { flash('Mata kuliah tidak ditemukan.', 'error'); header('Location: matkul.php'); exit; }
    $data = $row;
}

$error = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['kode']  = trim($_POST['kode'] ?? '');
    $data['nama']  = trim($_POST['nama'] ?? '');
    $data['dosen'] = trim($_POST['dosen'] ?? '');
    if ($data['kode'] === '') $error[] = 'Kode wajib diisi.';
    if ($data['nama'] === '') $error[] = 'Nama mata kuliah wajib diisi.';

    if (mb_strlen($data['kode']) > 20) $error[] = 'Kode maksimal 20 karakter.';
    if (mb_strlen($data['nama']) > 100) $error[] = 'Nama mata kuliah maksimal 100 karakter.';
    if (mb_strlen($data['dosen']) > 100) $error[] = 'Nama dosen maksimal 100 karakter.';

    if (!$error) {
        if ($id) {
            // Batasi update ke data milik sendiri (admin: semua data).
            [$sc, $st, $sp] = scope('user_id');
            jalankan($db, "UPDATE mata_kuliah SET kode = ?, nama = ?, dosen = ? WHERE id = ? $sc", 'sssi' . $st,
                     array_merge([$data['kode'], $data['nama'], $data['dosen'], $id], $sp));
            flash('Mata kuliah berhasil diperbarui.');
        } else {
            jalankan($db, 'INSERT INTO mata_kuliah (user_id, kode, nama, dosen) VALUES (?, ?, ?, ?)', 'isss',
                     [login_user()['id'], $data['kode'], $data['nama'], $data['dosen']]);
            flash('Mata kuliah berhasil ditambahkan.');
        }
        header('Location: matkul.php'); exit;
    }
}
$judul = $id ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah';
include __DIR__ . '/includes/header.php';
?>
<h1><?= e($judul) ?></h1>
<div class="card" style="max-width:520px">
  <?php foreach ($error as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="f"><label>Kode</label><input name="kode" maxlength="20" value="<?= e($data['kode']) ?>" required></div>
    <div class="f"><label>Nama Mata Kuliah</label><input name="nama" maxlength="100" value="<?= e($data['nama']) ?>" required></div>
    <div class="f"><label>Dosen (opsional)</label><input name="dosen" maxlength="100" value="<?= e($data['dosen']) ?>"></div>
    <button class="btn">Simpan</button> <a class="btn abu" href="matkul.php">Batal</a>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
