<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';
wajib_pelanggan();
$saya = id_pelanggan_saya();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    } elseif (($_POST['aksi'] ?? '') === 'profil') {
        $nama = trim($_POST['nama'] ?? '');
        $hp   = trim($_POST['no_telepon'] ?? '');
        $alm  = trim($_POST['alamat'] ?? '');
        if ($nama === '') $errors[] = 'Nama wajib diisi.';
        if ($hp !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $hp)) $errors[] = 'No. telepon tidak valid.';
        if (!$errors) {
            $pdo->prepare("UPDATE pelanggan SET nama=:n, no_telepon=:h, alamat=:a WHERE id_pelanggan=:id")
                ->execute([':n' => $nama, ':h' => $hp ?: null, ':a' => $alm ?: null, ':id' => $saya]);
            $_SESSION['nama_pelanggan_login'] = $nama;
            flash('sukses', 'Profil diperbarui.');
            redirect_ke('toko/profil.php');
        }
    } elseif (($_POST['aksi'] ?? '') === 'password') {
        $lama = $_POST['lama'] ?? ''; $baru = $_POST['baru'] ?? ''; $baru2 = $_POST['baru2'] ?? '';
        $s = $pdo->prepare("SELECT password FROM akun_pelanggan WHERE id_pelanggan = :id");
        $s->execute([':id' => $saya]);
        $hash = (string)$s->fetchColumn();
        if (!password_verify($lama, $hash)) $errors[] = 'Password lama salah.';
        if (strlen($baru) < 6) $errors[] = 'Password baru minimal 6 karakter.';
        if ($baru !== $baru2) $errors[] = 'Konfirmasi password baru tidak sama.';
        if (!$errors) {
            $pdo->prepare("UPDATE akun_pelanggan SET password = :p WHERE id_pelanggan = :id")
                ->execute([':p' => password_hash($baru, PASSWORD_DEFAULT), ':id' => $saya]);
            flash('sukses', 'Password diganti.');
            redirect_ke('toko/profil.php');
        }
    }
}

$s = $pdo->prepare("SELECT p.nama, p.no_telepon, p.alamat, a.username FROM pelanggan p JOIN akun_pelanggan a ON a.id_pelanggan = p.id_pelanggan WHERE p.id_pelanggan = :id");
$s->execute([':id' => $saya]);
$u = $s->fetch(PDO::FETCH_ASSOC);

$judul = 'Profil Saya';
require __DIR__ . '/../includes/toko_header.php';
?>
<?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
<div class="card" style="max-width:520px">
    <h3 style="margin-top:0">Data diri</h3>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="profil">
        <label>Username</label><input type="text" value="<?= e($u['username'] ?? '') ?>" disabled>
        <label>Nama lengkap</label><input type="text" name="nama" value="<?= e($u['nama'] ?? '') ?>" required>
        <label>No. telepon</label><input type="text" name="no_telepon" value="<?= e($u['no_telepon'] ?? '') ?>">
        <label>Alamat</label><textarea name="alamat"><?= e($u['alamat'] ?? '') ?></textarea>
        <p style="margin-top:18px"><button class="btn">Simpan</button></p>
    </form>
</div>
<div class="card" style="max-width:520px">
    <h3 style="margin-top:0">Ganti password</h3>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="password">
        <label>Password lama</label><input type="password" name="lama" required autocomplete="current-password">
        <label>Password baru</label><input type="password" name="baru" required autocomplete="new-password">
        <label>Ulangi password baru</label><input type="password" name="baru2" required autocomplete="new-password">
        <p style="margin-top:18px"><button class="btn">Ganti Password</button></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
