<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';
wajib_pelanggan();

$st = $pdo->prepare("SELECT id_penjualan, kode_penjualan, tanggal, total, status_pembayaran, status_transaksi
                     FROM penjualan WHERE id_pelanggan = :p ORDER BY tanggal DESC, id_penjualan DESC LIMIT 300");
$st->execute([':p' => id_pelanggan_saya()]);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Riwayat Pembelian';
require __DIR__ . '/../includes/toko_header.php';
?>
<div class="card">
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>No. Nota</th><th>Tanggal</th><th class="right">Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['kode_penjualan']) ?></td>
                <td><?= e(tgl($r['tanggal'])) ?></td>
                <td class="right"><?= e(rupiah($r['total'])) ?></td>
                <td><span class="badge <?= $r['status_pembayaran'] === 'lunas' ? 'hijau' : 'kuning' ?>"><?= $r['status_pembayaran'] === 'lunas' ? 'lunas' : 'belum bayar' ?></span></td>
                <td><span class="badge <?= $r['status_transaksi'] === 'selesai' ? 'hijau' : 'merah' ?>"><?= e($r['status_transaksi']) ?></span></td>
                <td><a class="btn kecil abu" href="<?= e(url('toko/nota.php?id=' . (int)$r['id_penjualan'])) ?>">Nota</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted">Belum ada riwayat pembelian.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
