<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';
wajib_pelanggan();

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare("SELECT j.*, pl.nama AS nama_pelanggan FROM penjualan j JOIN pelanggan pl ON pl.id_pelanggan = j.id_pelanggan
                     WHERE j.id_penjualan = :id AND j.id_pelanggan = :p");
$st->execute([':id' => $id, ':p' => id_pelanggan_saya()]);
$t = $st->fetch(PDO::FETCH_ASSOC);
if (!$t) { flash('error', 'Nota tidak ditemukan.'); redirect_ke('toko/pembelian.php'); }

$d = $pdo->prepare("SELECT p.nama_produk, p.ukuran, d.harga_satuan, d.jumlah, d.subtotal
                    FROM detail_penjualan d JOIN produk p ON p.id_produk = d.id_produk WHERE d.id_penjualan = :id ORDER BY d.id_detail");
$d->execute([':id' => $id]);
$detail = $d->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Nota ' . $t['kode_penjualan'];
require __DIR__ . '/../includes/toko_header.php';
?>
<div class="card">
    <p class="no-print"><button class="btn" onclick="window.print()">Cetak Nota</button> <a class="btn abu" href="<?= e(url('toko/pembelian.php')) ?>">Kembali</a></p>
    <div class="nota">
        <h2>SiBata</h2><div class="sub">Penjualan Batu Bata Merah</div>
        <?php if ($t['status_transaksi'] === 'dibatalkan'): ?><div class="batal">TRANSAKSI DIBATALKAN</div><?php endif; ?>
        <table>
            <tr><td>No. Nota</td><td class="right"><b><?= e($t['kode_penjualan']) ?></b></td></tr>
            <tr><td>Tanggal</td><td class="right"><?= e(tgl($t['tanggal'])) ?></td></tr>
            <tr><td>Pelanggan</td><td class="right"><?= e($t['nama_pelanggan']) ?></td></tr>
            <tr><td>Pembayaran</td><td class="right"><?= $t['status_pembayaran'] === 'lunas' ? 'LUNAS' : 'BELUM BAYAR' ?></td></tr>
        </table>
        <table style="margin-top:12px">
            <thead><tr><th>Produk</th><th class="right">Qty</th><th class="right">Harga</th><th class="right">Subtotal</th></tr></thead>
            <tbody>
            <?php foreach ($detail as $r): ?>
                <tr><td><?= e(label_produk($r)) ?></td><td class="right"><?= (int)$r['jumlah'] ?></td><td class="right"><?= e(rupiah($r['harga_satuan'])) ?></td><td class="right"><?= e(rupiah($r['subtotal'])) ?></td></tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="3" class="right"><b>Total</b></td><td class="right"><b><?= e(rupiah($t['total'])) ?></b></td></tr></tfoot>
        </table>
        <p class="sub" style="margin-top:18px">Terima kasih atas pembelian Anda</p>
    </div>
</div>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
