<?php
const STATUS_AKTIF    = 'aktif';
const STATUS_NONAKTIF = 'nonaktif';   // SESUAIKAN dengan nilai enum/isi kolom status_akun di database kamu

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    return isset($_POST['csrf'], $_SESSION['csrf'])
        && hash_equals($_SESSION['csrf'], $_POST['csrf']);
}

function flash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

function flash_ambil(): ?array
{
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function rupiah($n): string
{
    return 'Rp ' . number_format((float)$n, 0, ',', '.');
}

function tgl($s, bool $jam = true): string
{
    if (!$s) return '-';
    return date($jam ? 'd/m/Y H:i' : 'd/m/Y', strtotime($s));
}

function is_admin(): bool
{
    return ($_SESSION['peran'] ?? '') === 'admin';
}

function tanggal_valid(?string $t, string $default): string
{
    return ($t && preg_match('/^\d{4}-\d{2}-\d{2}$/', $t)) ? $t : $default;
}

function label_produk(array $r): string
{
    $u = trim((string)($r['ukuran'] ?? ''));
    return $r['nama_produk'] . ($u !== '' ? ' (' . $u . ')' : '');
}

/** Menu sidebar. Format: kunci => [label, path, sudah_tersedia] */
function menu_items(string $peran): array
{
    if ($peran === 'admin') {
        return [
            'dashboard' => ['Dashboard',           'admin/dashboard.php', true],
            'pengguna'  => ['Manajemen Pengguna',  'admin/pengguna.php',  true],
            'kategori'  => ['Kategori Produk',     'app/kategori.php',    true],
            'produk'    => ['Produk & Stok',       'app/produk.php',      true],
            'pelanggan' => ['Pelanggan',           'app/pelanggan.php',   true],
            'transaksi' => ['Transaksi Penjualan', 'app/transaksi.php',   true],
            'pesanan'   => ['Pesanan Online',      'app/pesanan.php',     true],
            'riwayat'   => ['Riwayat Transaksi',   'app/riwayat.php',     true],
            'laporan'   => ['Laporan',             'app/laporan.php',     true],
        ];
    }
    return [
        'dashboard' => ['Dashboard',           'petugas/dashboard.php', true],
        'produk'    => ['Stok Produk',         'app/produk.php',        true],
        'pelanggan' => ['Pelanggan',           'app/pelanggan.php',     true],
        'transaksi' => ['Transaksi Penjualan', 'app/transaksi.php',     true],
        'pesanan'   => ['Pesanan Online',      'app/pesanan.php',       true],
        'riwayat'   => ['Riwayat Transaksi',   'app/riwayat.php',       true],
    ];
}
