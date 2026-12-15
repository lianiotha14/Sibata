<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0;
$data = ['id_kategori' => 0, 'nama_produk' => '', 'ukuran' => '', 'harga' => '', 'status_produk' => 'aktif', 'stok_awal' => 0];

if ($edit) {
    $stmt = $pdo->prepare("SELECT * FROM produk WHERE id_produk = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { flash('error', 'Produk tidak ditemukan.'); redirect_ke('app/produk.php'); }
    $data = array_merge($data, $row);
}
$kategori = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori")->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kat    = (int)($_POST['id_kategori'] ?? 0);
    $nama   = trim($_POST['nama_produk'] ?? '');
    $ukuran = trim($_POST['ukuran'] ?? '');
    $harga  = $_POST['harga'] ?? '';
    $status = $_POST['status_produk'] ?? 'aktif';
    $awal   = $_POST['stok_awal'] ?? '0';

    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    $ck = $pdo->prepare("SELECT 1 FROM kategori WHERE id_kategori = :id");
    $ck->execute([':id' => $kat]);
    if (!$ck->fetchColumn()) $errors[] = 'Pilih kategori yang valid.';
    if ($nama === '') $errors[] = 'Nama produk wajib diisi.';
    if (mb_strlen($ukuran) > 50) $errors[] = 'Ukuran maksimal 50 karakter.';
    if (!is_numeric($harga) || $harga < 0) $errors[] = 'Harga harus angka 0 atau lebih.';
    if (!in_array($status, ['aktif', 'nonaktif'], true)) $errors[] = 'Status tidak valid.';
    if (!$edit && !ctype_digit((string)$awal)) $errors[] = 'Stok awal harus bilangan bulat 0 atau lebih.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($edit) {
                $pdo->prepare("UPDATE produk SET id_kategori=:k, nama_produk=:n, ukuran=:u, harga=:h, status_produk=:s WHERE id_produk=:id")
                    ->execute([':k' => $kat, ':n' => $nama, ':u' => $ukuran !== '' ? $ukuran : null, ':h' => $harga, ':s' => $status, ':id' => $id]);
                flash('sukses', 'Produk diperbarui.');
            } else {
                $pdo->prepare("INSERT INTO produk (id_kategori, nama_produk, ukuran, harga, stok, status_produk) VALUES (:k,:n,:u,:h,:st,:s)")
                    ->execute([':k' => $kat, ':n' => $nama, ':u' => $ukuran !== '' ? $ukuran : null, ':h' => $harga, ':st' => (int)$awal, ':s' => $status]);
                $newId = (int)$pdo->lastInsertId();
                if ((int)$awal > 0) {
                    $pdo->prepare("INSERT INTO stok_log (id_produk, jenis, jumlah, keterangan, id_pengguna) VALUES (:p,'masuk',:j,'Stok awal',:u)")
                        ->execute([':p' => $newId, ':j' => (int)$awal, ':u' => $_SESSION['id_pengguna']]);
                }
                flash('sukses', 'Produk ditambahkan.');
            }
            $pdo->commit();
            redirect_ke('app/produk.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan produk.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
    $data = array_merge($data, ['id_kategori' => $kat, 'nama_produk' => $nama, 'ukuran' => $ukuran, 'harga' => $harga, 'status_produk' => $status, 'stok_awal' => $awal]);
}

$judul = $edit ? 'Edit Produk' : 'Tambah Produk';
$menu_aktif = 'produk';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <?php if (!$kategori): ?>
        <div class="alert error">Belum ada kategori. <a href="<?= e(url('app/kategori.php')) ?>">Buat kategori dulu</a>.</div>
    <?php endif; ?>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <label>Kategori</label>
        <select name="id_kategori" required>
            <option value="">-- pilih kategori --</option>
            <?php foreach ($kategori as $k): ?>
                <option value="<?= (int)$k['id_kategori'] ?>" <?= (int)$data['id_kategori'] === (int)$k['id_kategori'] ? 'selected' : '' ?>><?= e($k['nama_kategori']) ?></option>
            <?php endforeach; ?>
        </select>
        <label>Nama produk</label><input type="text" name="nama_produk" value="<?= e($data['nama_produk']) ?>" required>
        <label>Ukuran (opsional)</label><input type="text" name="ukuran" value="<?= e($data['ukuran']) ?>" maxlength="50" placeholder="Mis. 5x10x20 cm">
        <label>Harga per satuan (Rp)</label><input type="number" name="harga" min="0" step="1" value="<?= e($data['harga']) ?>" required>
        <?php if (!$edit): ?>
            <label>Stok awal</label><input type="number" name="stok_awal" min="0" step="1" value="<?= e($data['stok_awal']) ?>" required>
        <?php else: ?>
            <div class="hint">Stok diubah lewat tombol "Stok" di daftar produk.</div>
        <?php endif; ?>
        <label>Status</label>
        <select name="status_produk">
            <option value="aktif" <?= $data['status_produk'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="nonaktif" <?= $data['status_produk'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <p style="margin-top:22px"><button class="btn">Simpan</button> <a class="btn abu" href="<?= e(url('app/produk.php')) ?>">Batal</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
