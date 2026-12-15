<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';
wajib_pelanggan();
$saya = id_pelanggan_saya();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi tidak valid, coba lagi.');
    } else {
        $st = $pdo->prepare("UPDATE pesanan SET status = 'dibatalkan' WHERE id_pesanan = :id AND id_pelanggan = :p AND status = 'menunggu'");
        $st->execute([':id' => (int)($_POST['id'] ?? 0), ':p' => $saya]);
        flash($st->rowCount() ? 'sukses' : 'error', $st->rowCount() ? 'Pesanan dibatalkan.' : 'Pesanan tidak bisa dibatalkan.');
    }
    redirect_ke('toko/pesanan.php');
}

$st = $pdo->prepare("SELECT * FROM pesanan WHERE id_pelanggan = :p ORDER BY tanggal DESC, id_pesanan DESC LIMIT 200");
$st->execute([':p' => $saya]);
$pesanan = $st->fetchAll(PDO::FETCH_ASSOC);

$items = [];
if ($pesanan) {
    $ids = array_column($pesanan, 'id_pesanan');
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $d = $pdo->prepare("SELECT d.id_pesanan, p.nama_produk, p.ukuran, d.jumlah, d.harga_satuan, d.subtotal
                        FROM detail_pesanan d JOIN produk p ON p.id_produk = d.id_produk
                        WHERE d.id_pesanan IN ($in) ORDER BY d.id_detail");
    $d->execute($ids);
    foreach ($d->fetchAll(PDO::FETCH_ASSOC) as $r) $items[(int)$r['id_pesanan']][] = $r;
}
$label = ['menunggu' => ['Menunggu konfirmasi', 'kuning'], 'diproses' => ['Diproses', 'hijau'], 'ditolak' => ['Ditolak', 'merah'], 'dibatalkan' => ['Dibatalkan', 'merah']];

$judul = 'Pesanan Saya';
require __DIR__ . '/../includes/toko_header.php';
?>
<?php foreach ($pesanan as $p): [$lbl, $warna] = $label[$p['status']] ?? [$p['status'], '']; ?>
<div class="card">
    <div style="display:flex; justify-content:space-between; flex-wrap:wrap; gap:8px">
        <div><b><?= e($p['kode_pesanan']) ?></b> <span class="muted">&middot; <?= e(tgl($p['tanggal'])) ?></span></div>
        <span class="badge <?= $warna ?>"><?= e($lbl) ?></span>
    </div>
    <table style="margin-top:10px">
        <tbody>
        <?php foreach ($items[(int)$p['id_pesanan']] ?? [] as $r): ?>
            <tr><td><?= e(label_produk($r)) ?></td><td class="right"><?= (int)$r['jumlah'] ?> x <?= e(rupiah($r['harga_satuan'])) ?></td><td class="right"><?= e(rupiah($r['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="2" class="right"><b>Total</b></td><td class="right"><b><?= e(rupiah($p['total'])) ?></b></td></tr></tfoot>
    </table>
    <?php if ($p['catatan']): ?><p class="muted">Catatan: <?= e($p['catatan']) ?></p><?php endif; ?>
    <?php if ($p['status'] === 'ditolak' && $p['alasan_penolakan']): ?><p class="muted">Alasan penolakan: <?= e($p['alasan_penolakan']) ?></p><?php endif; ?>
    <?php if ($p['status'] === 'diproses' && $p['id_penjualan']): ?>
        <a class="btn kecil abu" href="<?= e(url('toko/nota.php?id=' . (int)$p['id_penjualan'])) ?>">Lihat Nota</a>
    <?php endif; ?>
    <?php if ($p['status'] === 'menunggu'): ?>
        <form class="inline" method="POST" onsubmit="return confirm('Batalkan pesanan ini?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_pesanan'] ?>">
            <button class="btn kecil merah">Batalkan Pesanan</button>
        </form>
    <?php endif; ?>
</div>
<?php endforeach; ?>
<?php if (!$pesanan): ?><div class="card">Belum ada pesanan. <a href="<?= e(url('toko/index.php')) ?>">Lihat katalog</a></div><?php endif; ?>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
