<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();
[$sc, $st, $sp] = scope('m.user_id');

// JOIN 3 tabel: mata_kuliah + users + tugas (jumlah tugas per mata kuliah)
$daftar = ambil($db, "SELECT m.id, m.kode, m.nama, m.dosen, u.nama AS pemilik, COUNT(t.id) AS jml_tugas
    FROM mata_kuliah m
    JOIN users u ON u.id = m.user_id
    LEFT JOIN tugas t ON t.matkul_id = m.id
    WHERE 1=1 $sc
    GROUP BY m.id, m.kode, m.nama, m.dosen, u.nama
    ORDER BY m.nama", $st, $sp);

$judul = 'Mata Kuliah';
include __DIR__ . '/includes/header.php';
?>
<div class="bar">
  <h1>Mata Kuliah</h1>
  <a class="btn" href="matkul_form.php">+ Tambah Mata Kuliah</a>
</div>
<div class="card">
  <?php if (!$daftar): ?>
    <p class="mut">Belum ada mata kuliah.</p>
  <?php else: ?>
  <div class="scroll"><table class="tbl">
    <tr><th>Kode</th><th>Nama</th><th>Dosen</th><?php if (is_admin()): ?><th>Pemilik</th><?php endif; ?><th>Jumlah Tugas</th><th>Aksi</th></tr>
    <?php foreach ($daftar as $r): ?>
    <tr>
      <td><?= e($r['kode']) ?></td>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($r['dosen'] ?: '-') ?></td>
      <?php if (is_admin()): ?><td><?= e($r['pemilik']) ?></td><?php endif; ?>
      <td><?= (int)$r['jml_tugas'] ?></td>
      <td>
        <a class="btn kecil abu" href="matkul_form.php?id=<?= $r['id'] ?>">Edit</a>
        <form class="inline" method="post" action="matkul_hapus.php"
              onsubmit="return confirm('Hapus mata kuliah ini beserta SEMUA tugasnya?')">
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
