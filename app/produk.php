<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();
$admin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin || !csrf_valid()) {
        flash('error', 'Aksi tidak diizinkan atau sesi tidak valid.');
        redirect_ke('app/produk.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $stmt = $pdo->prepare("SELECT status_produk FROM produk WHERE id_produk = :id");
    $stmt->execute([':id' => $id]);
    $cur = $stmt->fetchColumn();
    if ($cur !== false) {
        $baru = $cur === 'aktif' ? 'nonaktif' : 'aktif';
        $pdo->prepare("UPDATE produk SET status_produk = :s WHERE id_produk = :id")->execute([':s' => $baru, ':id' => $id]);
        flash('sukses', 'Status produk diubah menjadi ' . $baru . '.');
    }
    redirect_ke('app/produk.php');
}

$q = trim($_GET['q'] ?? '');
$sql = "SELECT p.*, k.nama_kategori FROM produk p JOIN kategori k ON k.id_kategori = p.id_kategori";
$par = [];
if ($q !== '') {
    $sql .= " WHERE p.nama_produk LIKE :q1 OR k.nama_kategori LIKE :q2 OR p.ukuran LIKE :q3";
    $par = [':q1' => "%$q%", ':q2' => "%$q%", ':q3' => "%$q%"];
}
$sql .= " ORDER BY p.nama_produk";
$stmt = $pdo->prepare($sql);
$stmt->execute($par);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$judul = $admin ? 'Produk & Stok' : 'Stok Produk';
$menu_aktif = 'produk';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <form class="filter" method="GET">
        <div><label>Cari produk</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Nama, ukuran, kategori"></div>
        <button class="btn">Cari</button>
        <?php if ($admin): ?><a class="btn" href="<?= e(url('app/produk_form.php')) ?>">+ Tambah Produk</a><?php endif; ?>
    </form>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Produk</th><th>Kategori</th><th class="right">Harga</th><th class="right">Stok</th><th>Status</th><?php if ($admin): ?><th>Aksi</th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e(label_produk($r)) ?></td>
                <td><?= e($r['nama_kategori']) ?></td>
                <td class="right"><?= e(rupiah($r['harga'])) ?></td>
                <td class="right"><?= (int)$r['stok'] ?>
                    <?php if ((int)$r['stok'] <= STOK_MENIPIS): ?><span class="badge merah">menipis</span><?php endif; ?></td>
                <td><span class="badge <?= $r['status_produk'] === 'aktif' ? 'hijau' : 'merah' ?>"><?= e($r['status_produk']) ?></span></td>
                <?php if ($admin): ?>
                <td>
                    <a class="btn kecil abu" href="<?= e(url('app/produk_form.php?id=' . (int)$r['id_produk'])) ?>">Edit</a>
                    <a class="btn kecil" href="<?= e(url('app/stok_form.php?id=' . (int)$r['id_produk'])) ?>">Stok</a>
                    <form class="inline" method="POST">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id_produk'] ?>">
                        <button class="btn kecil abu"><?= $r['status_produk'] === 'aktif' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                    </form>
                </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted">Belum ada produk.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
    <p class="muted">Stok dianggap menipis jika &le; <?= (int)STOK_MENIPIS ?> (atur di config/app.php).</p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
