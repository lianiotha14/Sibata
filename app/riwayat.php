<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();
$admin = is_admin();

// Tandai lunas
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi tidak valid.');
    } else {
        $sql = "UPDATE penjualan SET status_pembayaran = 'lunas'
                WHERE id_penjualan = :id AND status_transaksi = 'selesai' AND status_pembayaran = 'belum_bayar'";
        $par = [':id' => (int)($_POST['id'] ?? 0)];
        if (!$admin) { $sql .= " AND id_pengguna = :u"; $par[':u'] = $_SESSION['id_pengguna']; }
        $st = $pdo->prepare($sql);
        $st->execute($par);
        flash($st->rowCount() ? 'sukses' : 'error', $st->rowCount() ? 'Transaksi ditandai lunas.' : 'Transaksi tidak bisa diubah.');
    }
    redirect_ke('app/riwayat.php?' . http_build_query(['dari' => $_POST['dari'] ?? '', 'sampai' => $_POST['sampai'] ?? '']));
}

$dari   = tanggal_valid($_GET['dari'] ?? null, date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? null, date('Y-m-d'));
$status = $_GET['status'] ?? '';
$bayar  = $_GET['bayar'] ?? '';
$q      = trim($_GET['q'] ?? '');

$sql = "SELECT j.id_penjualan, j.kode_penjualan, j.tanggal, j.total, j.status_pembayaran, j.status_transaksi,
               pl.nama AS nama_pelanggan, u.nama AS kasir
        FROM penjualan j
        LEFT JOIN pelanggan pl ON pl.id_pelanggan = j.id_pelanggan
        LEFT JOIN pengguna u ON u.id_pengguna = j.id_pengguna
        WHERE DATE(j.tanggal) BETWEEN :dari AND :sampai";
$par = [':dari' => $dari, ':sampai' => $sampai];
if (!$admin) { $sql .= " AND j.id_pengguna = :usr"; $par[':usr'] = $_SESSION['id_pengguna']; }
if (in_array($status, ['selesai', 'dibatalkan'], true)) { $sql .= " AND j.status_transaksi = :st"; $par[':st'] = $status; }
if (in_array($bayar, ['lunas', 'belum_bayar'], true))   { $sql .= " AND j.status_pembayaran = :by"; $par[':by'] = $bayar; }
if ($q !== '') { $sql .= " AND j.kode_penjualan LIKE :q"; $par[':q'] = "%$q%"; }
$sql .= " ORDER BY j.tanggal DESC, j.id_penjualan DESC LIMIT 500";

$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Riwayat Transaksi';
$menu_aktif = 'riwayat';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <form class="filter" method="GET">
        <div><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <div><label>Status</label>
            <select name="status"><option value="">Semua</option>
                <option value="selesai" <?= $status === 'selesai' ? 'selected' : '' ?>>Selesai</option>
                <option value="dibatalkan" <?= $status === 'dibatalkan' ? 'selected' : '' ?>>Dibatalkan</option></select></div>
        <div><label>Pembayaran</label>
            <select name="bayar"><option value="">Semua</option>
                <option value="lunas" <?= $bayar === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                <option value="belum_bayar" <?= $bayar === 'belum_bayar' ? 'selected' : '' ?>>Belum bayar</option></select></div>
        <div><label>No. nota</label><input type="text" name="q" value="<?= e($q) ?>"></div>
        <button class="btn">Tampilkan</button>
    </form>
    <?php if (!$admin): ?><p class="muted">Menampilkan transaksi yang kamu input sendiri.</p><?php endif; ?>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>No. Nota</th><th>Tanggal</th><th>Pelanggan</th><?php if ($admin): ?><th>Kasir</th><?php endif; ?><th class="right">Total</th><th>Pembayaran</th><th>Status</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['kode_penjualan']) ?></td>
                <td><?= e(tgl($r['tanggal'])) ?></td>
                <td><?= e($r['nama_pelanggan']) ?></td>
                <?php if ($admin): ?><td><?= e($r['kasir']) ?></td><?php endif; ?>
                <td class="right"><?= e(rupiah($r['total'])) ?></td>
                <td><span class="badge <?= $r['status_pembayaran'] === 'lunas' ? 'hijau' : 'merah' ?>"><?= $r['status_pembayaran'] === 'lunas' ? 'lunas' : 'belum bayar' ?></span></td>
                <td><span class="badge <?= $r['status_transaksi'] === 'selesai' ? 'hijau' : 'merah' ?>"><?= e($r['status_transaksi']) ?></span></td>
                <td>
                    <a class="btn kecil abu" href="<?= e(url('app/nota.php?id=' . (int)$r['id_penjualan'])) ?>">Nota</a>
                    <?php if ($r['status_transaksi'] === 'selesai' && $r['status_pembayaran'] === 'belum_bayar'): ?>
                        <form class="inline" method="POST" onsubmit="return confirm('Tandai transaksi ini lunas?')">
                            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id_penjualan'] ?>">
                            <input type="hidden" name="dari" value="<?= e($dari) ?>"><input type="hidden" name="sampai" value="<?= e($sampai) ?>">
                            <button class="btn kecil">Tandai lunas</button>
                        </form>
                    <?php endif; ?>
                    <?php if ($admin && $r['status_transaksi'] === 'selesai'): ?>
                        <a class="btn kecil merah" href="<?= e(url('app/batal.php?id=' . (int)$r['id_penjualan'])) ?>">Batalkan</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="8" class="muted">Tidak ada transaksi pada filter ini.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
