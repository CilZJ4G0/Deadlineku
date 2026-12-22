<?php
require __DIR__ . '/includes/fungsi.php';
wajib_login();

$u      = login_user();
$dari   = tanggal_valid($_GET['dari'] ?? null, date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? null, date('Y-m-t'));
if ($dari > $sampai) [$dari, $sampai] = [$sampai, $dari];
$fs = $_GET['status'] ?? '';
$label_status = isset(STATUS[$fs]) ? STATUS[$fs] : 'Semua Status';

[$sc, $st, $sp] = scope('user_id');
$sql = "SELECT * FROM v_tugas_detail WHERE DATE(deadline) BETWEEN ? AND ? $sc";
$types = 'ss' . $st; $params = array_merge([$dari, $sampai], $sp);
if (isset(STATUS[$fs])) { $sql .= ' AND status = ?'; $types .= 's'; $params[] = $fs; }
$sql .= ' ORDER BY deadline ASC';
$rows = ambil($db, $sql, $types, $params);

$hitung = ['belum' => 0, 'proses' => 0, 'selesai' => 0];
foreach ($rows as $r) $hitung[$r['status']]++;
$total = count($rows);
$query_kembali = http_build_query(['dari' => $dari, 'sampai' => $sampai, 'status' => $fs]);
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Cetak Laporan Tugas - DeadlineKu</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body class="print-page">
  <div class="print-toolbar noprint">
    <div class="wrap print-toolbar-in">
      <strong>Pratinjau Cetak Laporan</strong>
      <div class="print-actions">
        <button type="button" class="btn btn-ico" onclick="window.print()">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <polyline points="6 9 6 2 18 2 18 9"></polyline>
            <path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path>
            <rect x="6" y="14" width="12" height="8"></rect>
          </svg>
          Cetak / Simpan PDF
        </button>
        <a class="btn abu" href="laporan.php?<?= e($query_kembali) ?>">Kembali</a>
        <button type="button" class="btn abu" onclick="window.close()">Tutup</button>
      </div>
    </div>
  </div>

  <div class="print-sheet">
    <div class="print-head-sheet">
      <div>
        <h1>DeadlineKu</h1>
        <p>Laporan Tugas per Periode</p>
      </div>
      <div class="print-head-right">
        <div><b>Tanggal Cetak</b></div>
        <div><?= e(tgl(date('Y-m-d H:i:s'))) ?></div>
      </div>
    </div>

    <div class="print-meta">
      <div><span>Periode Deadline</span><b><?= e(tgl($dari . ' 00:00:00')) ?> s/d <?= e(tgl($sampai . ' 23:59:00')) ?></b></div>
      <div><span>Filter Status</span><b><?= e($label_status) ?></b></div>
      <div><span>Dicetak Oleh</span><b><?= e($u['nama']) ?> (<?= e($u['role']) ?>)</b></div>
      <div><span>Cakupan Data</span><b><?= is_admin() ? 'Semua Pengguna' : 'Tugas Pribadi' ?></b></div>
    </div>

    <div class="grid print-grid">
      <div class="stat"><b><?= $total ?></b><span>Total tugas</span></div>
      <div class="stat belum"><b><?= $hitung['belum'] ?></b><span>Belum dikerjakan</span></div>
      <div class="stat proses"><b><?= $hitung['proses'] ?></b><span>Proses</span></div>
      <div class="stat selesai"><b><?= $hitung['selesai'] ?></b><span>Selesai</span></div>
    </div>

    <?php if (!$rows): ?>
      <p class="mut" style="padding:16px 0">Tidak ada tugas pada periode ini.</p>
    <?php else: ?>
    <table class="tbl print-tbl">
      <thead>
        <tr>
          <th style="width:40px">No</th>
          <th>Tugas</th>
          <th>Mata Kuliah</th>
          <?php if (is_admin()): ?><th>Pemilik</th><?php endif; ?>
          <th>Deadline</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><b><?= e($r['judul']) ?></b></td>
          <td><?= e($r['nama_matkul']) ?></td>
          <?php if (is_admin()): ?><td><?= e($r['nama_user']) ?></td><?php endif; ?>
          <td><?= e(tgl($r['deadline'])) ?></td>
          <td><?= badge_status($r['status']) ?></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>

    <div class="print-sign show">
      <div>
        <p>Dicetak pada <?= e(tgl(date('Y-m-d H:i:s'))) ?></p>
        <p class="print-sign-line"><?= e($u['nama']) ?></p>
      </div>
    </div>
  </div>
</body>
</html>
