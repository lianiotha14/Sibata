<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi tidak valid, coba lagi.');
    } else {
        $id  = (int)($_POST['id'] ?? 0);
        $qty = max(1, (int)($_POST['jumlah'] ?? 1));
        $s = $pdo->prepare("SELECT nama_produk, stok, status_produk FROM produk WHERE id_produk = :id");
        $s->execute([':id' => $id]);
        $p = $s->fetch(PDO::FETCH_ASSOC);
        if (!$p || $p['status_produk'] !== 'aktif' || (int)$p['stok'] < 1) {
            flash('error', 'Produk tidak tersedia.');
        } else {
            $_SESSION['keranjang'][$id] = min((int)$p['stok'], ($_SESSION['keranjang'][$id] ?? 0) + $qty);
            flash('sukses', $p['nama_produk'] . ' ditambahkan ke keranjang.');
        }
    }
    redirect_ke('toko/index.php');
}

$q   = trim($_GET['q'] ?? '');
$kat = (int)($_GET['kat'] ?? 0);
$sql = "SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON k.id_kategori = p.id_kategori WHERE p.status_produk = 'aktif'";
$par = [];
if ($q !== '')  { $sql .= " AND (p.nama_produk LIKE :q1 OR p.ukuran LIKE :q2)"; $par[':q1'] = "%$q%"; $par[':q2'] = "%$q%"; }
if ($kat > 0)   { $sql .= " AND p.id_kategori = :k"; $par[':k'] = $kat; }
$sql .= " ORDER BY p.nama_produk";
$st = $pdo->prepare($sql);
$st->execute($par);
$produk = $st->fetchAll(PDO::FETCH_ASSOC);
$kategori = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Katalog Produk';
require __DIR__ . '/../includes/toko_header.php';
?>
<form class="filter" method="GET">
    <div><label>Cari</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Nama atau ukuran"></div>
    <div><label>Kategori</label>
        <select name="kat"><option value="0">Semua</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= $kat === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select></div>
    <button class="btn">Tampilkan</button>
</form>

<div class="produk-grid">
<?php foreach ($produk as $p): $ada = (int)$p['stok'] > 0; ?>
    <div class="card">
        <span class="muted"><?= e($p['nama_kategori']) ?></span>
        <b><?= e(label_produk($p)) ?></b>
        <span class="harga"><?= e(rupiah($p['harga'])) ?></span>
        <span class="muted">Stok: <?= $ada ? (int)$p['stok'] : 'habis' ?></span>
        <?php if ($ada): ?>
        <form method="POST" style="display:flex; gap:8px; margin-top:6px">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$p['id_produk'] ?>">
            <input type="number" name="jumlah" value="1" min="1" max="<?= (int)$p['stok'] ?>" style="width:90px">
            <button class="btn">+ Keranjang</button>
        </form>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
</div>
<?php if (!$produk): ?><div class="card muted">Tidak ada produk yang cocok.</div><?php endif; ?>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
