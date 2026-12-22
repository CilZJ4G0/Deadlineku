<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();
[$sc, $st, $sp] = scope('user_id');

$ringkas = ambil($db, "SELECT COUNT(*) AS total,
        COALESCE(SUM(status = 'belum'), 0)   AS belum,
        COALESCE(SUM(status = 'proses'), 0)  AS proses,
        COALESCE(SUM(status = 'selesai'), 0) AS selesai,
        COALESCE(SUM(status <> 'selesai' AND deadline < NOW()), 0) AS terlambat
    FROM v_tugas_detail WHERE 1=1 $sc", $st, $sp)[0];

$mendekati = ambil($db, "SELECT * FROM v_tugas_detail
    WHERE status <> 'selesai' AND deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY) $sc
    ORDER BY (deadline < NOW()), deadline ASC LIMIT 10", $st, $sp);

$perMatkul = ambil($db, "SELECT nama_matkul, kode, nama_user, COUNT(*) AS total, SUM(status = 'selesai') AS selesai
    FROM v_tugas_detail WHERE 1=1 $sc
    GROUP BY matkul_id, nama_matkul, kode, nama_user ORDER BY nama_matkul", $st, $sp);

$judul = 'Dashboard';
include __DIR__ . '/includes/header.php';
?>
<div class="bar">
  <h1>Halo, <?= e(login_user()['nama']) ?></h1>
  <a class="btn" href="tugas_form.php">+ Tambah Tugas</a>
</div>

<div class="grid">
  <div class="stat"><b><?= (int)$ringkas['total'] ?></b><span>Total tugas</span></div>
  <div class="stat belum"><b><?= (int)$ringkas['belum'] ?></b><span>Belum dikerjakan</span></div>
  <div class="stat proses"><b><?= (int)$ringkas['proses'] ?></b><span>Sedang proses</span></div>
  <div class="stat selesai"><b><?= (int)$ringkas['selesai'] ?></b><span>Selesai</span></div>
  <div class="stat terlambat"><b><?= (int)$ringkas['terlambat'] ?></b><span>Terlambat</span></div>
</div>

<div class="card">
  <h2>Pengingat deadline (3 hari ke depan &amp; terlambat)</h2>
  <?php if (!$mendekati): ?>
    <p class="mut">Tidak ada deadline mendesak. Aman!</p>
  <?php else: ?>
  <div class="scroll"><table class="tbl">
    <tr><th>Tugas</th><th>Mata Kuliah</th><th>Deadline</th><th>Sisa Waktu</th><th>Status</th></tr>
    <?php foreach ($mendekati as $r): [$teks, $kelas] = sisa_waktu($r['deadline'], $r['status']); ?>
    <tr>
      <td><a href="tugas_form.php?id=<?= $r['id'] ?>"><?= e($r['judul']) ?></a></td>
      <td><?= e($r['nama_matkul']) ?></td>
      <td><?= e(tgl($r['deadline'])) ?></td>
      <td><span class="tag <?= $kelas ?>"><?= e($teks) ?></span></td>
      <td><?= badge_status($r['status']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>

<div class="card">
  <h2>Tugas per mata kuliah</h2>
  <?php if (!$perMatkul): ?>
    <p class="mut">Belum ada tugas. <a href="matkul_form.php">Tambah mata kuliah</a> lalu <a href="tugas_form.php">catat tugas pertama</a>.</p>
  <?php else: ?>
  <div class="scroll"><table class="tbl">
    <tr><th>Mata Kuliah</th><?php if (is_admin()): ?><th>Pemilik</th><?php endif; ?><th>Selesai / Total</th><th>Progres</th></tr>
    <?php foreach ($perMatkul as $m): $pct = $m['total'] ? round($m['selesai'] / $m['total'] * 100) : 0; ?>
    <tr>
      <td><?= e($m['kode']) ?> - <?= e($m['nama_matkul']) ?></td>
      <?php if (is_admin()): ?><td><?= e($m['nama_user']) ?></td><?php endif; ?>
      <td><?= (int)$m['selesai'] ?> / <?= (int)$m['total'] ?></td>
      <td><div class="progress"><i style="width:<?= $pct ?>%"></i></div></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
