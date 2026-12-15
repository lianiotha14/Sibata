<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();
$admin = is_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$admin || !csrf_valid()) {
        flash('error', 'Aksi tidak diizinkan atau sesi tidak valid.');
        redirect_ke('app/pelanggan.php');
    }
    $id = (int)($_POST['id'] ?? 0);
    $c = $pdo->prepare("SELECT COUNT(*) FROM penjualan WHERE id_pelanggan = :id");
    $c->execute([':id' => $id]);
    if ((int)$c->fetchColumn() > 0) {
        flash('error', 'Pelanggan sudah punya transaksi, tidak bisa dihapus.');
    } else {
        try {
            $pdo->prepare("DELETE FROM pelanggan WHERE id_pelanggan = :id")->execute([':id' => $id]);
            flash('sukses', 'Pelanggan dihapus.');
        } catch (Throwable $ex) {
            flash('error', 'Pelanggan tidak bisa dihapus karena masih punya akun atau pesanan online.');
        }
    }
    redirect_ke('app/pelanggan.php');
}

$q = trim($_GET['q'] ?? '');
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE nama LIKE :q1 OR no_telepon LIKE :q2 ORDER BY nama");
    $stmt->execute([':q1' => "%$q%", ':q2' => "%$q%"]);
} else {
    $stmt = $pdo->query("SELECT * FROM pelanggan ORDER BY nama");
}
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Pelanggan';
$menu_aktif = 'pelanggan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <form class="filter" method="GET">
        <div><label>Cari pelanggan</label><input type="text" name="q" value="<?= e($q) ?>" placeholder="Nama atau no. telepon"></div>
        <button class="btn">Cari</button>
        <a class="btn" href="<?= e(url('app/pelanggan_form.php')) ?>">+ Tambah Pelanggan</a>
    </form>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Nama</th><th>No. Telepon</th><th>Alamat</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['nama']) ?></td><td><?= e($r['no_telepon']) ?></td><td><?= e($r['alamat']) ?></td>
                <td>
                    <a class="btn kecil abu" href="<?= e(url('app/pelanggan_form.php?id=' . (int)$r['id_pelanggan'])) ?>">Edit</a>
                    <?php if ($admin): ?>
                    <form class="inline" method="POST" onsubmit="return confirm('Hapus pelanggan ini?')">
                        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id_pelanggan'] ?>">
                        <button class="btn kecil merah">Hapus</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada pelanggan.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
