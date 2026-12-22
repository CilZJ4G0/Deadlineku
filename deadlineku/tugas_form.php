<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();

$id = (int)($_GET['id'] ?? 0);
$data = ['judul' => '', 'deskripsi' => '', 'matkul_id' => 0, 'status' => 'belum',
         'deadline' => date('Y-m-d\TH:i', strtotime('+1 day')), 'user_id' => login_user()['id']];

if ($id) {   // mode edit: ambil data lama (dibatasi pemilik, kecuali admin)
    [$sc, $st, $sp] = scope('user_id');
    $row = ambil($db, "SELECT * FROM tugas WHERE id = ? $sc", 'i' . $st, array_merge([$id], $sp))[0] ?? null;
    if (!$row) { flash('Tugas tidak ditemukan.', 'error'); header('Location: tugas.php'); exit; }
    $data = $row;
    $data['deadline'] = date('Y-m-d\TH:i', strtotime($row['deadline']));
}

$pemilik = (int)$data['user_id'];
$matkul  = ambil($db, 'SELECT id, kode, nama FROM mata_kuliah WHERE user_id = ? ORDER BY nama', 'i', [$pemilik]);
$error = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    cek_csrf();
    $data['judul']     = trim($_POST['judul'] ?? '');
    $data['deskripsi'] = trim($_POST['deskripsi'] ?? '');
    $data['matkul_id'] = (int)($_POST['matkul_id'] ?? 0);
    $data['deadline']  = $_POST['deadline'] ?? '';
    $data['status']    = $_POST['status'] ?? 'belum';

    $ts = strtotime(str_replace('T', ' ', $data['deadline']));
    $idMatkul = array_map('intval', array_column($matkul, 'id'));

    if ($data['judul'] === '') $error[] = 'Judul tugas wajib diisi.';
    if (mb_strlen($data['judul']) > 150) $error[] = 'Judul tugas maksimal 150 karakter.';
    if (strlen($data['deskripsi']) > 65535) $error[] = 'Deskripsi terlalu panjang.';
    if (!in_array($data['matkul_id'], $idMatkul, true)) $error[] = 'Pilih mata kuliah yang valid.';
    if (!$ts) $error[] = 'Deadline tidak valid.';
    if (!isset(STATUS[$data['status']])) $error[] = 'Status tidak valid.';

    if (!$error) {
        $dl = date('Y-m-d H:i:s', $ts);
        if ($id) {
            // Batasi update ke tugas milik sendiri (admin: semua tugas).
            [$sc, $st, $sp] = scope('user_id');
            jalankan($db, "UPDATE tugas SET judul = ?, deskripsi = ?, matkul_id = ?, deadline = ?, status = ? WHERE id = ? $sc",
                     'ssissi' . $st, array_merge([$data['judul'], $data['deskripsi'], $data['matkul_id'], $dl, $data['status'], $id], $sp));
            flash('Tugas berhasil diperbarui.');
        } else {
            jalankan($db, 'INSERT INTO tugas (user_id, matkul_id, judul, deskripsi, deadline, status) VALUES (?, ?, ?, ?, ?, ?)',
                     'iissss', [login_user()['id'], $data['matkul_id'], $data['judul'], $data['deskripsi'], $dl, $data['status']]);
            flash('Tugas berhasil ditambahkan.');
        }
        header('Location: tugas.php'); exit;
    }
}
$judul = $id ? 'Edit Tugas' : 'Tambah Tugas';
include __DIR__ . '/includes/header.php';
?>
<h1><?= e($judul) ?></h1>
<div class="card" style="max-width:640px">
  <?php foreach ($error as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
  <?php if (!$matkul): ?>
    <div class="alert error">Belum ada mata kuliah. <a href="matkul_form.php">Tambah mata kuliah</a> terlebih dahulu.</div>
  <?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="f"><label>Judul Tugas</label><input name="judul" maxlength="150" value="<?= e($data['judul']) ?>" required></div>
    <div class="f"><label>Mata Kuliah</label>
      <select name="matkul_id" required>
        <option value="">-- Pilih --</option>
        <?php foreach ($matkul as $m): ?><option value="<?= $m['id'] ?>" <?= (int)$data['matkul_id'] === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['kode'] . ' - ' . $m['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="f"><label>Deadline</label><input type="datetime-local" name="deadline" value="<?= e($data['deadline']) ?>" required></div>
    <div class="f"><label>Status</label>
      <select name="status"><?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $data['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?></select></div>
    <div class="f"><label>Deskripsi</label><textarea name="deskripsi" rows="4"><?= e($data['deskripsi']) ?></textarea></div>
    <button class="btn">Simpan</button> <a class="btn abu" href="tugas.php">Batal</a>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
