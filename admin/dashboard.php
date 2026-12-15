<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$hari = $pdo->query("SELECT COUNT(*) AS jml, COALESCE(SUM(total),0) AS omzet FROM penjualan WHERE status_transaksi='selesai' AND DATE(tanggal)=CURDATE()")->fetch(PDO::FETCH_ASSOC);
$piutang = (float)$pdo->query("SELECT COALESCE(SUM(total),0) FROM penjualan WHERE status_transaksi='selesai' AND status_pembayaran='belum_bayar'")->fetchColumn();
$menipis = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE status_produk='aktif' AND stok <= :m");
$menipis->execute([':m' => STOK_MENIPIS]);
$produkAktif = (int)$pdo->query("SELECT COUNT(*) FROM produk WHERE status_produk='aktif'")->fetchColumn();
$petugas = (int)$pdo->query("SELECT COUNT(*) FROM pengguna WHERE peran='petugas'")->fetchColumn();
$pesananBaru = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status='menunggu'")->fetchColumn();

$judul = 'Dashboard Admin';
$menu_aktif = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid">
    <div class="card stat"><b><?= e(rupiah($hari['omzet'])) ?></b>Penjualan hari ini</div>
    <div class="card stat"><b><?= (int)$hari['jml'] ?></b>Transaksi hari ini</div>
    <div class="card stat"><b><?= e(rupiah($piutang)) ?></b>Total belum dibayar</div>
    <div class="card stat"><b><?= $produkAktif ?></b>Produk aktif</div>
    <div class="card stat"><b><?= (int)$menipis->fetchColumn() ?></b>Produk stok menipis</div>
    <div class="card stat"><b><?= $petugas ?></b>Petugas terdaftar</div>
    <div class="card stat"><b><?= $pesananBaru ?></b><a href="<?= e(url('app/pesanan.php')) ?>" style="color:inherit">Pesanan online menunggu</a></div>
</div>
<div class="card">
    <a class="btn" href="<?= e(url('app/transaksi.php')) ?>">+ Transaksi Baru</a>
    <a class="btn abu" href="<?= e(url('app/laporan.php')) ?>">Lihat Laporan</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
