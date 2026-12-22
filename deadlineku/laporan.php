<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();

$dari   = tanggal_valid($_GET['dari'] ?? null, date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? null, date('Y-m-t'));
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
$fs = $_GET['status'] ?? '';
$label_status = isset(STATUS[$fs]) ? STATUS[$fs] : 'Semua Status';

// Laporan per periode (berdasarkan tanggal deadline), data dari VIEW v_tugas_detail
[$sc, $st, $sp] = scope('user_id');
$sql = "SELECT * FROM v_tugas_detail WHERE DATE(deadline) BETWEEN ? AND ? $sc";
$types = 'ss' . $st; $params = array_merge([$dari, $sampai], $sp);
if (isset(STATUS[$fs])) { $sql .= ' AND status = ?'; $types .= 's'; $params[] = $fs; }
$sql .= ' ORDER BY deadline ASC';
$rows = ambil($db, $sql, $types, $params);

$hitung = ['belum' => 0, 'proses' => 0, 'selesai' => 0];
foreach ($rows as $r) $hitung[$r['status']]++;
$total = count($rows);
$query_cetak = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $fs]);

$judul = 'Laporan Tugas';
include __DIR__ . '/includes/header.php';
?>
<div class="print-only print-head">
  <strong>DeadlineKu</strong>
  <div class="print-sub">Laporan Tugas per Periode &middot; Dicetak oleh: <?= e(login_user()['nama']) ?> (<?= e(login_user()['role']) ?>) &middot; <?= e(tgl(date('Y-m-d H:i:s'))) ?></div>
  <div class="print-sub">Filter status: <?= e($label_status) ?></div>
</div>

<div class="bar">
  <h1>Laporan Tugas per Periode</h1>
  <div class="print-actions noprint">
    <button type="button" class="btn btn-ico" onclick="window.print()">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <polyline points="6 9 6 2 18 2 18 9"></polyline>
        <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
        <rect x="6" y="14" width="12" height="8"></rect>
      </svg>
      Cetak
    </button>
    <a class="btn abu btn-ico" href="laporan_cetak.php?<?= e($query_cetak) ?>" target="_blank" rel="noopener">
      <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
        <polyline points="14 2 14 8 20 8"></polyline>
        <line x1="16" y1="13" x2="8" y2="13"></line>
        <line x1="16" y1="17" x2="8" y2="17"></line>
      </svg>
      Pratinjau Cetak
    </a>
  </div>
</div>

<div class="card noprint">
  <form class="filter" method="get">
    <div><label>Dari tanggal</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
    <div><label>Sampai tanggal</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
    <div><label>Status</label>
      <select name="status"><option value="">Semua</option>
        <?php foreach (STATUS as $k => $v): ?><option value="<?= $k ?>" <?= $fs === $k ? 'selected' : '' ?>><?= e($v) ?></option><?php endforeach; ?>
      </select></div>
    <button class="btn">Tampilkan</button>
  </form>
</div>

<p class="mut">Periode deadline: <b><?= e(tgl($dari . ' 00:00:00')) ?></b> s/d <b><?= e(tgl($sampai . ' 23:59:00')) ?></b></p>
<div class="grid">
  <div class="stat"><b><?= $total ?></b><span>Total tugas</span></div>
  <div class="stat belum"><b><?= $hitung['belum'] ?></b><span>Belum dikerjakan</span></div>
  <div class="stat proses"><b><?= $hitung['proses'] ?></b><span>Proses</span></div>
  <div class="stat selesai"><b><?= $hitung['selesai'] ?></b><span>Selesai</span></div>
</div>

<div class="card">
  <?php if (!$rows): ?>
    <p class="mut">Tidak ada tugas pada periode ini.</p>
  <?php else: ?>
  <div class="scroll"><table class="tbl">
    <tr><th>No</th><th>Tugas</th><th>Mata Kuliah</th><?php if (is_admin()): ?><th>Pemilik</th><?php endif; ?><th>Deadline</th><th>Status</th></tr>
    <?php foreach ($rows as $i => $r): ?>
    <tr>
      <td><?= $i + 1 ?></td>
      <td><?= e($r['judul']) ?></td>
      <td><?= e($r['nama_matkul']) ?></td>
      <?php if (is_admin()): ?><td><?= e($r['nama_user']) ?></td><?php endif; ?>
      <td><?= e(tgl($r['deadline'])) ?></td>
      <td><?= badge_status($r['status']) ?></td>
    </tr>
    <?php endforeach; ?>
  </table></div>
  <?php endif; ?>
</div>
<div class="print-only print-sign">
  <div>
    <p>Dicetak pada <?= e(tgl(date('Y-m-d H:i:s'))) ?></p>
    <p class="print-sign-line"><?= e(login_user()['nama']) ?></p>
  </div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
