<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';

if (pelanggan_login()) redirect_ke('toko/index.php');

$errors = [];
$d = ['nama' => '', 'no_telepon' => '', 'alamat' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d['nama']       = trim($_POST['nama'] ?? '');
    $d['no_telepon'] = trim($_POST['no_telepon'] ?? '');
    $d['alamat']     = trim($_POST['alamat'] ?? '');
    $d['username']   = trim($_POST['username'] ?? '');
    $pw  = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';

    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    if ($d['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if ($d['no_telepon'] !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $d['no_telepon'])) $errors[] = 'No. telepon tidak valid.';
    if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $d['username'])) $errors[] = 'Username 3-30 karakter: huruf, angka, titik, atau underscore.';
    if (strlen($pw) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($pw !== $pw2) $errors[] = 'Konfirmasi password tidak sama.';

    if (!$errors) {
        $c = $pdo->prepare("SELECT 1 FROM akun_pelanggan WHERE username = :u LIMIT 1");
        $c->execute([':u' => $d['username']]);
        if ($c->fetchColumn()) $errors[] = 'Username sudah dipakai.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO pelanggan (nama, no_telepon, alamat) VALUES (:n,:h,:a)")
                ->execute([':n' => $d['nama'], ':h' => $d['no_telepon'] ?: null, ':a' => $d['alamat'] ?: null]);
            $idPel = (int)$pdo->lastInsertId();
            $pdo->prepare("INSERT INTO akun_pelanggan (id_pelanggan, username, password) VALUES (:p,:u,:pw)")
                ->execute([':p' => $idPel, ':u' => $d['username'], ':pw' => password_hash($pw, PASSWORD_DEFAULT)]);
            $pdo->commit();
            flash('sukses', 'Pendaftaran berhasil. Silakan masuk.');
            redirect_ke('toko/login.php');
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Pendaftaran gagal.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
}

$judul = 'Daftar Akun Pelanggan';
require __DIR__ . '/../includes/toko_header.php';
?>
<div class="card" style="max-width:520px">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Nama lengkap</label><input type="text" name="nama" value="<?= e($d['nama']) ?>" required>
        <label>No. telepon</label><input type="text" name="no_telepon" value="<?= e($d['no_telepon']) ?>">
        <label>Alamat pengiriman</label><textarea name="alamat"><?= e($d['alamat']) ?></textarea>
        <label>Username</label><input type="text" name="username" value="<?= e($d['username']) ?>" required autocomplete="username">
        <label>Password</label><input type="password" name="password" required autocomplete="new-password">
        <label>Ulangi password</label><input type="password" name="password2" required autocomplete="new-password">
        <p style="margin-top:20px"><button class="btn">Daftar</button> <a class="btn abu" href="<?= e(url('toko/login.php')) ?>">Sudah punya akun</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
