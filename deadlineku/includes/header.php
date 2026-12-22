<?php
require_once __DIR__ . '/fungsi.php';
$u = login_user();
$notif = $u ? ambil_notif_deadline($db) : ['total' => 0, 'terlambat' => 0, 'items' => []];
$judul = $judul ?? 'DeadlineKu';
$hal = basename($_SERVER['PHP_SELF']);
function aktif(array $files, string $hal): string { return in_array($hal, $files, true) ? ' class="aktif"' : ''; }
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> - DeadlineKu</title>
<script>
(function () {
  try {
    var saved = localStorage.getItem('deadlineku_theme');
    var theme = (saved === 'dark' || saved === 'light')
      ? saved
      : (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', theme);
  } catch (e) {}
})();
</script>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<canvas id="bgOrnaments" class="bg-ornaments" aria-hidden="true"></canvas>
<?php
$themeToggleSvg = '<svg class="icon-moon" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"></path></svg>'
  . '<svg class="icon-sun" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="5"></circle><line x1="12" y1="1" x2="12" y2="3"></line><line x1="12" y1="21" x2="12" y2="23"></line><line x1="4.22" y1="4.22" x2="5.64" y2="5.64"></line><line x1="18.36" y1="18.36" x2="19.78" y2="19.78"></line><line x1="1" y1="12" x2="3" y2="12"></line><line x1="21" y1="12" x2="23" y2="12"></line><line x1="4.22" y1="19.78" x2="5.64" y2="18.36"></line><line x1="18.36" y1="5.64" x2="19.78" y2="4.22"></line></svg>';
?>
<?php if ($u): ?>
<?php
$segera = $notif['total'] - $notif['terlambat'];
$ringkas_notif = [];
if ($notif['terlambat'] > 0) $ringkas_notif[] = $notif['terlambat'] . ' terlambat';
if ($segera > 0) $ringkas_notif[] = $segera . ' segera';
$teks_ringkas_notif = $ringkas_notif ? implode(' · ', $ringkas_notif) : 'Semua aman';
?>
<header class="nav">
  <div class="wrap nav-in">
    <a class="brand" href="dashboard.php">DeadlineKu</a>
    <nav>
      <a href="dashboard.php"<?= aktif(['dashboard.php'], $hal) ?>>Dashboard</a>
      <a href="tugas.php"<?= aktif(['tugas.php','tugas_form.php'], $hal) ?>>Tugas</a>
      <a href="matkul.php"<?= aktif(['matkul.php','matkul_form.php'], $hal) ?>>Mata Kuliah</a>
      <a href="laporan.php"<?= aktif(['laporan.php'], $hal) ?>>Laporan</a>
      <?php if (is_admin()): ?><a href="admin_users.php"<?= aktif(['admin_users.php'], $hal) ?>>Pengguna</a><?php endif; ?>
    </nav>
    <div class="user">
      <button type="button" class="theme-btn" id="themeToggle" aria-label="Ganti ke mode gelap" aria-pressed="false" title="Mode Gelap / Terang"><?= $themeToggleSvg ?></button>
      <div class="notif" id="notifBox">
        <button type="button"
                class="notif-btn<?= $notif['terlambat'] > 0 ? ' ada-terlambat' : '' ?>"
                id="notifBtn"
                aria-label="Pengingat Deadline<?= $notif['total'] > 0 ? ' (' . $notif['total'] . ' tugas mendesak)' : '' ?>"
                aria-expanded="false"
                aria-controls="notifPanel"
                title="Pengingat Deadline">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
          </svg>
          <?php if ($notif['total'] > 0): ?>
            <span class="notif-badge"><?= $notif['total'] > 99 ? '99+' : $notif['total'] ?></span>
          <?php endif; ?>
        </button>
        <div class="notif-panel" id="notifPanel" role="region" aria-label="Daftar Pengingat Deadline" hidden>
          <div class="notif-head">
            <strong>Pengingat Deadline</strong>
            <span class="notif-sub<?= $notif['terlambat'] > 0 ? ' danger' : '' ?>"><?= e($teks_ringkas_notif) ?></span>
          </div>
          <div class="notif-list">
            <?php if (!$notif['items']): ?>
              <div class="notif-empty">Tidak ada deadline mendesak dalam 3 hari ke depan. Aman!</div>
            <?php else: ?>
              <?php foreach ($notif['items'] as $n): [$teks, $kelas] = sisa_waktu($n['deadline'], $n['status']); ?>
              <a class="notif-item" href="tugas_form.php?id=<?= (int)$n['id'] ?>">
                <span class="notif-dot <?= e($kelas) ?>" aria-hidden="true"></span>
                <span class="notif-body">
                  <span class="notif-title"><?= e($n['judul']) ?></span>
                  <span class="notif-meta"><?= e($n['nama_matkul']) ?><?php if (is_admin()): ?> · <?= e($n['nama_user']) ?><?php endif; ?></span>
                  <span class="notif-meta"><?= e(tgl($n['deadline'])) ?> · <span class="tag <?= e($kelas) ?>"><?= e($teks) ?></span></span>
                </span>
              </a>
              <?php endforeach; ?>
            <?php endif; ?>
          </div>
          <div class="notif-foot">
            <?php if ($notif['total'] > count($notif['items'])): ?>
              <span class="mut">Menampilkan <?= count($notif['items']) ?> dari <?= $notif['total'] ?> tugas</span>
            <?php else: ?>
              <a href="dashboard.php">Dashboard</a>
            <?php endif; ?>
            <a href="tugas.php">Lihat semua tugas</a>
          </div>
        </div>
      </div>
      <span class="user-info"><?= e($u['nama']) ?> <span class="role"><?= e($u['role']) ?></span></span>
      <a class="user-logout" href="logout.php">Keluar</a>
    </div>
  </div>
</header>
<?php else: ?>
<button type="button" class="theme-btn theme-btn-float" id="themeToggle" aria-label="Ganti ke mode gelap" aria-pressed="false" title="Mode Gelap / Terang"><?= $themeToggleSvg ?></button>
<?php endif; ?>
<main class="wrap">
<?= flash() ?>
