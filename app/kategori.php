<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('error', 'Sesi tidak valid.'); redirect_ke('app/kategori.php'); }
    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($aksi === 'simpan') {
        $nama = trim($_POST['nama_kategori'] ?? '');
        $ket  = trim($_POST['keterangan'] ?? '');
        if ($nama === '') {
            flash('error', 'Nama kategori wajib diisi.');
        } elseif ($id > 0) {
            $pdo->prepare("UPDATE kategori SET nama_kategori=:n, keterangan=:k WHERE id_kategori=:id")
                ->execute([':n' => $nama, ':k' => $ket !== '' ? $ket : null, ':id' => $id]);
            flash('sukses', 'Kategori diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO kategori (nama_kategori, keterangan) VALUES (:n,:k)")
                ->execute([':n' => $nama, ':k' => $ket !== '' ? $ket : null]);
            flash('sukses', 'Kategori ditambahkan.');
        }
    } elseif ($aksi === 'hapus') {
        $c = $pdo->prepare("SELECT COUNT(*) FROM produk WHERE id_kategori = :id");
        $c->execute([':id' => $id]);
        if ((int)$c->fetchColumn() > 0) {
            flash('error', 'Kategori masih dipakai produk, tidak bisa dihapus.');
        } else {
            $pdo->prepare("DELETE FROM kategori WHERE id_kategori = :id")->execute([':id' => $id]);
            flash('sukses', 'Kategori dihapus.');
        }
    }
    redirect_ke('app/kategori.php');
}

$edit = null;
if (isset($_GET['edit'])) {
    $s = $pdo->prepare("SELECT * FROM kategori WHERE id_kategori = :id");
    $s->execute([':id' => (int)$_GET['edit']]);
    $edit = $s->fetch(PDO::FETCH_ASSOC) ?: null;
}
$rows = $pdo->query("SELECT k.*, (SELECT COUNT(*) FROM produk p WHERE p.id_kategori = k.id_kategori) AS jml
                     FROM kategori k ORDER BY k.nama_kategori")->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Kategori Produk';
$menu_aktif = 'kategori';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <h3 style="margin-top:0"><?= $edit ? 'Edit Kategori' : 'Tambah Kategori' ?></h3>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="simpan"><input type="hidden" name="id" value="<?= (int)($edit['id_kategori'] ?? 0) ?>">
        <label>Nama kategori</label><input type="text" name="nama_kategori" value="<?= e($edit['nama_kategori'] ?? '') ?>" required>
        <label>Keterangan (opsional)</label><input type="text" name="keterangan" value="<?= e($edit['keterangan'] ?? '') ?>">
        <p style="margin-top:18px"><button class="btn">Simpan</button>
        <?php if ($edit): ?><a class="btn abu" href="<?= e(url('app/kategori.php')) ?>">Batal</a><?php endif; ?></p>
    </form>
</div>
<div class="card">
    <table>
        <thead><tr><th>Kategori</th><th>Keterangan</th><th class="right">Jumlah produk</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['nama_kategori']) ?></td><td><?= e($r['keterangan']) ?></td><td class="right"><?= (int)$r['jml'] ?></td>
                <td>
                    <a class="btn kecil abu" href="<?= e(url('app/kategori.php?edit=' . (int)$r['id_kategori'])) ?>">Edit</a>
                    <form class="inline" method="POST" onsubmit="return confirm('Hapus kategori ini?')">
                        <?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id_kategori'] ?>">
                        <button class="btn kecil merah">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="4" class="muted">Belum ada kategori. Tambahkan dulu sebelum membuat produk.</td></tr><?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
