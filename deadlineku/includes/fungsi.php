<?php
#Tujuan: Menaruh logika yang dipakai berulang di satu tempat.
#Kegunaan: Setiap halaman memuat file ini untuk keamanan, akses database, dan format tampilan

require_once __DIR__ . '/koneksi.php';

const STATUS = ['belum' => 'Belum Dikerjakan', 'proses' => 'Proses', 'selesai' => 'Selesai'];
const BULAN  = [1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

function e($s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

// ---------- Auth & role ----------
function login_user(): ?array
{
    return $_SESSION['user'] ?? null;
}
function is_admin(): bool
{
    return (login_user()['role'] ?? '') === 'admin';
}
function wajib_login(): void
{
    global $db;
    if (!login_user()) {
        header('Location: login.php');
        exit;
    }
    // Ambil ulang dari database agar akun terhapus / role berubah langsung berlaku
    $row = ambil($db, 'SELECT nama, role FROM users WHERE id = ?', 'i', [login_user()['id']])[0] ?? null;
    if (!$row) {
        $_SESSION = [];
        header('Location: login.php');
        exit;
    }
    $_SESSION['user']['nama'] = $row['nama'];
    $_SESSION['user']['role'] = $row['role'];
}
function wajib_admin(): void
{
    wajib_login();
    if (!is_admin()) {
        http_response_code(403);
        exit('Akses ditolak: halaman ini khusus admin.');
    }
}

// ---------- CSRF & flash ----------
function csrf(): string
{
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf() . '">';
}
function cek_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        exit('Token keamanan tidak valid. Muat ulang halaman.');
    }
}
function flash(?string $pesan = null, string $tipe = 'sukses'): string
{
    if ($pesan !== null) {
        $_SESSION['flash'] = [$tipe, $pesan];
        return '';
    }
    if (!isset($_SESSION['flash'])) return '';
    [$t, $p] = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return '<div class="alert ' . $t . '">' . e($p) . '</div>';
}
function kembali_ke(string $default): void
{
    $k = $_POST['kembali'] ?? '';
    if (!preg_match('/^[a-z_]+\.php(\?[\w=&%+.\-]*)?$/i', $k)) $k = $default;
    header('Location: ' . $k);
    exit;
}
function url_sekarang(): string
{
    return basename($_SERVER['PHP_SELF']) . (empty($_SERVER['QUERY_STRING']) ? '' : '?' . $_SERVER['QUERY_STRING']);
}

// ---------- Database helper (prepared statement) ----------
function ambil(mysqli $db, string $sql, string $types = '', array $params = []): array
{
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $hasil = $st->get_result()->fetch_all(MYSQLI_ASSOC);
    $st->close();
    return $hasil;
}
function jalankan(mysqli $db, string $sql, string $types = '', array $params = []): int
{
    $st = $db->prepare($sql);
    if ($types !== '') $st->bind_param($types, ...$params);
    $st->execute();
    $n = $st->affected_rows;
    $st->close();
    return $n;
}
// User biasa hanya melihat datanya sendiri, admin melihat semua.
function scope(string $kolom = 'user_id'): array
{
    if (is_admin()) return ['', '', []];
    return [" AND $kolom = ?", 'i', [login_user()['id']]];
}

// ---------- Validasi & notifikasi ----------
function tanggal_valid(?string $s, string $default): string
{
    $d = DateTime::createFromFormat('Y-m-d', (string)$s);
    return ($d && $d->format('Y-m-d') === $s) ? $s : $default;
}

function ambil_notif_deadline(mysqli $db, int $limit = 10): array
{
    [$sc, $st, $sp] = scope('user_id');
    $hitung = ambil($db, "SELECT COUNT(*) AS total,
            COALESCE(SUM(deadline < NOW()), 0) AS terlambat
        FROM v_tugas_detail
        WHERE status <> 'selesai' AND deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY) $sc", $st, $sp)[0] ?? ['total' => 0, 'terlambat' => 0];
    $items = ambil($db, "SELECT id, judul, nama_matkul, nama_user, deadline, status
        FROM v_tugas_detail
        WHERE status <> 'selesai' AND deadline <= DATE_ADD(NOW(), INTERVAL 3 DAY) $sc
        ORDER BY (deadline < NOW()) DESC, deadline ASC
        LIMIT " . (int)$limit, $st, $sp);
    return [
        'total'     => (int)$hitung['total'],
        'terlambat' => (int)$hitung['terlambat'],
        'items'     => $items,
    ];
}

// ---------- Tampilan ----------
function tgl(string $dt): string
{
    $t = strtotime($dt);
    return date('d', $t) . ' ' . BULAN[(int)date('n', $t)] . ' ' . date('Y, H:i', $t);
}
function badge_status(string $s): string
{
    return '<span class="badge ' . e($s) . '">' . e(STATUS[$s] ?? $s) . '</span>';
}
function sisa_waktu(string $deadline, string $status): array
{
    if ($status === 'selesai') return ['Selesai', 'ok'];
    $selisih = strtotime($deadline) - time();
    $abs = abs($selisih);
    if ($abs >= 86400)    $teks = floor($abs / 86400) . ' hari';
    elseif ($abs >= 3600) $teks = floor($abs / 3600) . ' jam';
    else                  $teks = max(1, floor($abs / 60)) . ' menit';
    if ($selisih < 0) return ["Terlambat $teks", 'danger'];
    return [$teks . ' lagi', $selisih <= 3 * 86400 ? 'warn' : 'info'];
}
