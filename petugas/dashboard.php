<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('petugas');

$s = $pdo->prepare("SELECT COUNT(*) AS jml, COALESCE(SUM(total),0) AS omzet FROM penjualan WHERE status_transaksi='selesai' AND id_pengguna=:u AND DATE(tanggal)=CURDATE()");
$s->execute([':u' => $_SESSION['id_pengguna']]);
$hari = $s->fetch(PDO::FETCH_ASSOC);
$m = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE status_produk='aktif' AND stok <= :m");
$m->execute([':m' => STOK_MENIPIS]);
$pesananBaru = (int)$pdo->query("SELECT COUNT(*) FROM pesanan WHERE status='menunggu'")->fetchColumn();

$judul = 'Dashboard Petugas';
$menu_aktif = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>
<div class="grid">
    <div class="card stat"><b><?= (int)$hari['jml'] ?></b>Transaksi saya hari ini</div>
    <div class="card stat"><b><?= e(rupiah($hari['omzet'])) ?></b>Total penjualan saya hari ini</div>
    <div class="card stat"><b><?= (int)$m->fetchColumn() ?></b>Produk stok menipis</div>
    <div class="card stat"><b><?= $pesananBaru ?></b><a href="<?= e(url('app/pesanan.php')) ?>" style="color:inherit">Pesanan online menunggu</a></div>
</div>
<div class="card">
    <a class="btn" href="<?= e(url('app/transaksi.php')) ?>">+ Transaksi Baru</a>
    <a class="btn abu" href="<?= e(url('app/riwayat.php')) ?>">Riwayat Saya</a>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
