<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$dari   = tanggal_valid($_GET['dari'] ?? null, date('Y-m-01'));
$sampai = tanggal_valid($_GET['sampai'] ?? null, date('Y-m-d'));
$par    = [':dari' => $dari, ':sampai' => $sampai];

function ambil(PDO $pdo, string $sql, array $par): array {
    $s = $pdo->prepare($sql); $s->execute($par); return $s->fetchAll(PDO::FETCH_ASSOC);
}

$rg = ambil($pdo, "SELECT COUNT(*) AS jml, COALESCE(SUM(total),0) AS omzet,
                   COALESCE(SUM(CASE WHEN status_pembayaran='lunas' THEN total END),0) AS lunas,
                   COALESCE(SUM(CASE WHEN status_pembayaran='belum_bayar' THEN total END),0) AS piutang
                   FROM penjualan WHERE status_transaksi='selesai' AND DATE(tanggal) BETWEEN :dari AND :sampai", $par)[0];
$batal = (int)ambil($pdo, "SELECT COUNT(*) AS c FROM penjualan
                   WHERE status_transaksi='dibatalkan' AND DATE(tanggal) BETWEEN :dari AND :sampai", $par)[0]['c'];
$item = (int)ambil($pdo, "SELECT COALESCE(SUM(d.jumlah),0) AS c FROM detail_penjualan d
                   JOIN penjualan j ON j.id_penjualan = d.id_penjualan
                   WHERE j.status_transaksi='selesai' AND DATE(j.tanggal) BETWEEN :dari AND :sampai", $par)[0]['c'];

$perHari = ambil($pdo, "SELECT DATE(tanggal) AS hari, COUNT(*) AS jml, SUM(total) AS omzet FROM penjualan
                   WHERE status_transaksi='selesai' AND DATE(tanggal) BETWEEN :dari AND :sampai
                   GROUP BY DATE(tanggal) ORDER BY hari", $par);

$terlaris = ambil($pdo, "SELECT p.nama_produk, p.ukuran, SUM(d.jumlah) AS qty, SUM(d.subtotal) AS omzet
                   FROM detail_penjualan d
                   JOIN penjualan j ON j.id_penjualan = d.id_penjualan
                   JOIN produk p ON p.id_produk = d.id_produk
                   WHERE j.status_transaksi='selesai' AND DATE(j.tanggal) BETWEEN :dari AND :sampai
                   GROUP BY p.id_produk, p.nama_produk, p.ukuran ORDER BY qty DESC LIMIT 10", $par);

$stok = ambil($pdo, "SELECT p.nama_produk, p.ukuran, k.nama_kategori, p.stok,
                   COALESCE(SUM(CASE WHEN l.jumlah > 0 THEN l.jumlah END),0) AS tambah,
                   COALESCE(SUM(CASE WHEN l.jumlah < 0 THEN -l.jumlah END),0) AS kurang
                   FROM produk p
                   JOIN kategori k ON k.id_kategori = p.id_kategori
                   LEFT JOIN stok_log l ON l.id_produk = p.id_produk AND DATE(l.created_at) BETWEEN :dari AND :sampai
                   GROUP BY p.id_produk, p.nama_produk, p.ukuran, k.nama_kategori, p.stok
                   ORDER BY p.nama_produk", $par);

$judul = 'Laporan Penjualan & Stok';
$menu_aktif = 'laporan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card no-print">
    <form class="filter" method="GET" style="margin:0">
        <div><label>Dari</label><input type="date" name="dari" value="<?= e($dari) ?>"></div>
        <div><label>Sampai</label><input type="date" name="sampai" value="<?= e($sampai) ?>"></div>
        <button class="btn">Tampilkan</button>
        <button type="button" class="btn abu" onclick="window.print()">Cetak</button>
    </form>
</div>

<p class="muted">Periode: <?= e(tgl($dari, false)) ?> s/d <?= e(tgl($sampai, false)) ?></p>

<div class="grid">
    <div class="card stat"><b><?= e(rupiah($rg['omzet'])) ?></b>Total penjualan</div>
    <div class="card stat"><b><?= e(rupiah($rg['lunas'])) ?></b>Sudah lunas</div>
    <div class="card stat"><b><?= e(rupiah($rg['piutang'])) ?></b>Belum dibayar</div>
    <div class="card stat"><b><?= (int)$rg['jml'] ?></b>Transaksi selesai</div>
    <div class="card stat"><b><?= $item ?></b>Item terjual</div>
    <div class="card stat"><b><?= $batal ?></b>Transaksi dibatalkan</div>
</div>

<div class="card">
    <h3 style="margin-top:0">Penjualan per hari</h3>
    <table>
        <thead><tr><th>Tanggal</th><th class="right">Transaksi</th><th class="right">Total</th></tr></thead>
        <tbody>
        <?php foreach ($perHari as $r): ?>
            <tr><td><?= e(tgl($r['hari'], false)) ?></td><td class="right"><?= (int)$r['jml'] ?></td><td class="right"><?= e(rupiah($r['omzet'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$perHari): ?><tr><td colspan="3" class="muted">Tidak ada penjualan pada periode ini.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0">Produk terlaris</h3>
    <table>
        <thead><tr><th>Produk</th><th class="right">Terjual</th><th class="right">Total</th></tr></thead>
        <tbody>
        <?php foreach ($terlaris as $r): ?>
            <tr><td><?= e(label_produk($r)) ?></td><td class="right"><?= (int)$r['qty'] ?></td><td class="right"><?= e(rupiah($r['omzet'])) ?></td></tr>
        <?php endforeach; ?>
        <?php if (!$terlaris): ?><tr><td colspan="3" class="muted">Belum ada data.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>

<div class="card">
    <h3 style="margin-top:0">Laporan stok</h3>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Produk</th><th>Kategori</th><th class="right">Stok sekarang</th><th class="right">Bertambah</th><th class="right">Berkurang</th><th>Keterangan</th></tr></thead>
        <tbody>
        <?php foreach ($stok as $r): ?>
            <tr>
                <td><?= e(label_produk($r)) ?></td><td><?= e($r['nama_kategori']) ?></td>
                <td class="right"><?= (int)$r['stok'] ?></td>
                <td class="right"><?= (int)$r['tambah'] ?></td><td class="right"><?= (int)$r['kurang'] ?></td>
                <td><?php if ((int)$r['stok'] <= STOK_MENIPIS): ?><span class="badge merah">menipis</span><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$stok): ?><tr><td colspan="6" class="muted">Belum ada produk.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <p class="muted">Bertambah = stok masuk, penyesuaian naik, dan pengembalian dari pembatalan. Berkurang = penjualan dan penyesuaian turun. Dihitung sejak tabel stok_log dibuat.</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
