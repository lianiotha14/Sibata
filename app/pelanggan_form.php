<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0;
$data = ['nama' => '', 'no_telepon' => '', 'alamat' => ''];

if ($edit) {
    $stmt = $pdo->prepare("SELECT * FROM pelanggan WHERE id_pelanggan = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) { flash('error', 'Pelanggan tidak ditemukan.'); redirect_ke('app/pelanggan.php'); }
    $data = $row;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama'] ?? '');
    $hp     = trim($_POST['no_telepon'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');

    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    if ($nama === '') $errors[] = 'Nama pelanggan wajib diisi.';
    if ($hp !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $hp)) $errors[] = 'No. telepon tidak valid.';

    if (!$errors) {
        $par = [':n' => $nama, ':h' => $hp !== '' ? $hp : null, ':a' => $alamat !== '' ? $alamat : null];
        if ($edit) {
            $par[':id'] = $id;
            $pdo->prepare("UPDATE pelanggan SET nama=:n, no_telepon=:h, alamat=:a WHERE id_pelanggan=:id")->execute($par);
            flash('sukses', 'Data pelanggan diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO pelanggan (nama, no_telepon, alamat) VALUES (:n,:h,:a)")->execute($par);
            flash('sukses', 'Pelanggan ditambahkan.');
        }
        redirect_ke('app/pelanggan.php');
    }
    $data = ['nama' => $nama, 'no_telepon' => $hp, 'alamat' => $alamat];
}

$judul = $edit ? 'Edit Pelanggan' : 'Tambah Pelanggan';
$menu_aktif = 'pelanggan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <label>Nama pelanggan</label><input type="text" name="nama" value="<?= e($data['nama']) ?>" required>
        <label>No. telepon</label><input type="text" name="no_telepon" value="<?= e($data['no_telepon']) ?>">
        <label>Alamat</label><textarea name="alamat"><?= e($data['alamat']) ?></textarea>
        <p style="margin-top:22px"><button class="btn">Simpan</button> <a class="btn abu" href="<?= e(url('app/pelanggan.php')) ?>">Batal</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
