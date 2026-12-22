<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();

$q  = trim($_GET['q'] ?? '');
$fs = $_GET['status'] ?? '';
$fm = (int)($_GET['matkul'] ?? 0);

[$sc, $st, $sp] = scope('user_id');
$sql = "SELECT * FROM v_tugas_detail WHERE 1=1 $sc";
$types = $st; $params = $sp;
if ($q !== '') {                       // fitur pencarian
    $sql .= ' AND (judul LIKE ? OR deskripsi LIKE ? OR nama_matkul LIKE ?)';
    $like = "%$q%"; $types .= 'sss'; array_push($params, $like, $like, $like);
}
if (isset(STATUS[$fs])) { $sql .= ' AND status = ?'; $types .= 's'; $params[] = $fs; }
if ($fm > 0)            { $sql .= ' AND matkul_id = ?'; $types .= 'i'; $params[] = $fm; }
$sql .= " ORDER BY (status = 'selesai'), deadline ASC";
$daftar = ambil($db, $sql, $types, $params);

[$sc2, $st2, $sp2] = scope('user_id');
$listMatkul = ambil($db, "SELECT id, kode, nama FROM mata_kuliah WHERE 1=1 $sc2 ORDER BY nama", $st2, $sp2);
$kembali = url_sekarang();

$judul = 'Daftar Tugas';
include __DIR__ . '/includes/header.php';
?>
<div class="bar">
  <h1>Daftar Tugas</h1>
  <a class="btn" href="tugas_form.php">+ Tambah Tugas</a>
</div>

<div class="card">
  <form class="filter" method="get">
    <div><label>Cari</label><input name="q" value="<?= e($q) ?>" placeholder="Judul / deskripsi / mata kuliah"></div>
    <div><label>Status</label>
      <select name="status"><option value="">Semua</option>
        <?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $fs === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <div><label>Mata Kuliah</label>
      <select name="matkul"><option value="0">Semua</option>
        <?php foreach ($listMatkul as $m): ?><option value="<?= $m['id'] ?>" <?= $fm === (int)$m['id'] ? 'selected' : '' ?>><?= e($m['kode'] . ' - ' . $m['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn">Cari</button>
    <a class="btn abu" href="tugas.php">Reset</a>
  </form>
</div>

<div class="card">
  <?php if (!$daftar): ?>
    <p class="mut">Tidak ada tugas yang cocok.</p>
  <?php else: ?>
  <div class="scroll"><table class="tbl">
    <tr><th>Tugas</th><th>Mata Kuliah</th><?php if (is_admin()): ?><th>Pemilik</th><?php endif; ?><th>Deadline</th><th>Status</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): [$teks, $kelas] = sisa_waktu($r['deadline'], $r['status']); ?>
    <tr>
      <td><b><?= e($r['judul']) ?></b><?php if ($r['deskripsi']): ?><br><small><?= e(mb_strimwidth($r['deskripsi'], 0, 80, '...')) ?></small><?php endif; ?></td>
      <td><?= e($r['nama_matkul']) ?></td>
      <?php if (is_admin()): ?><td><?= e($r['nama_user']) ?></td><?php endif; ?>
      <td><?= e(tgl($r['deadline'])) ?><br><span class="tag <?= $kelas ?>"><?= e($teks) ?></span></td>
      <td>
        <form class="inline" method="post" action="tugas_status.php">
          <?= csrf_field() ?>
          <input type="hidden" name="id" value="<?= $r['id'] ?>">
          <input type="hidden" name="kembali" value="<?= e($kembali) ?>">
          <select name="status" onchange="this.form.submit()">
            <?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $r['status'] === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
          </select>
        </form>
      </td>
      <td>
        <a class="btn kecil abu" href="tugas_form.php?id=<?= $r['id'] ?>">Edit</a>
        <form class="inline" method="post" action="tugas_hapus.php" onsubmit="return confirm('Hapus tugas ini?')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id'] ?>">
          <button class="btn kecil merah">Hapus</button>
        </form>
      </td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
