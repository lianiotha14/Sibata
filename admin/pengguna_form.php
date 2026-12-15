<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$id   = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$edit = $id > 0;
$diri = $edit && $id === (int)$_SESSION['id_pengguna'];

$data = ['nama' => '', 'username' => '', 'peran' => 'petugas', 'status_akun' => STATUS_AKTIF];

if ($edit) {
    $stmt = $pdo->prepare("SELECT id_pengguna, nama, username, peran, status_akun FROM pengguna WHERE id_pengguna = :id");
    $stmt->execute([':id' => $id]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$row) {
        flash('error', 'Pengguna tidak ditemukan.');
        redirect_ke('admin/pengguna.php');
    }
    $data = $row;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    } else {
        $nama     = trim($_POST['nama'] ?? '');
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';
        $peran    = $diri ? $data['peran']       : ($_POST['peran'] ?? '');
        $status   = $diri ? $data['status_akun'] : ($_POST['status_akun'] ?? '');

        if ($nama === '') $errors[] = 'Nama wajib diisi.';
        if (!preg_match('/^[A-Za-z0-9_.]{3,30}$/', $username)) {
            $errors[] = 'Username 3-30 karakter: huruf, angka, titik, atau underscore.';
        }
        if (!in_array($peran, PERAN_VALID, true)) $errors[] = 'Peran tidak valid.';
        if (!in_array($status, [STATUS_AKTIF, STATUS_NONAKTIF], true)) $errors[] = 'Status tidak valid.';
        if (!$edit && strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
        if ($edit && $password !== '' && strlen($password) < 6) $errors[] = 'Password baru minimal 6 karakter.';

        if (!$errors) {
            $cek = $pdo->prepare("SELECT 1 FROM pengguna WHERE username = :u AND id_pengguna <> :id LIMIT 1");
            $cek->execute([':u' => $username, ':id' => $id]);
            if ($cek->fetchColumn()) $errors[] = 'Username sudah dipakai.';
        }

        if (!$errors) {
            if ($edit) {
                $sql = "UPDATE pengguna SET nama = :n, username = :u, peran = :p, status_akun = :s"
                     . ($password !== '' ? ", password = :pw" : "")
                     . " WHERE id_pengguna = :id";
                $par = [':n' => $nama, ':u' => $username, ':p' => $peran, ':s' => $status, ':id' => $id];
                if ($password !== '') $par[':pw'] = password_hash($password, PASSWORD_DEFAULT);
                $pdo->prepare($sql)->execute($par);

                if ($diri) {
                    $_SESSION['nama'] = $nama;
                    $_SESSION['username'] = $username;
                }
                flash('sukses', 'Data pengguna diperbarui.');
            } else {
                $pdo->prepare(
                    "INSERT INTO pengguna (nama, username, password, peran, status_akun)
                     VALUES (:n, :u, :pw, :p, :s)"
                )->execute([
                    ':n' => $nama, ':u' => $username,
                    ':pw' => password_hash($password, PASSWORD_DEFAULT),
                    ':p' => $peran, ':s' => $status,
                ]);
                flash('sukses', 'Pengguna baru ditambahkan.');
            }
            redirect_ke('admin/pengguna.php');
        }

        $data = ['nama' => $nama, 'username' => $username, 'peran' => $peran, 'status_akun' => $status];
    }
}

$judul = $edit ? 'Edit Pengguna' : 'Tambah Pengguna';
$menu_aktif = 'pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?>
        <div class="alert error"><?= e($er) ?></div>
    <?php endforeach; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <input type="hidden" name="id" value="<?= (int)$id ?>">

        <label for="nama">Nama lengkap</label>
        <input type="text" id="nama" name="nama" value="<?= e($data['nama']) ?>" required>

        <label for="username">Username</label>
        <input type="text" id="username" name="username" value="<?= e($data['username']) ?>" required autocomplete="off">

        <label for="password">Password</label>
        <input type="password" id="password" name="password" autocomplete="new-password" <?= $edit ? '' : 'required' ?>>
        <?php if ($edit): ?><div class="hint">Kosongkan jika tidak ingin mengganti password.</div><?php endif; ?>

        <label for="peran">Peran</label>
        <select id="peran" name="peran" <?= $diri ? 'disabled' : '' ?>>
            <?php foreach (PERAN_VALID as $p): ?>
                <option value="<?= e($p) ?>" <?= $data['peran'] === $p ? 'selected' : '' ?>><?= e(ucfirst($p)) ?></option>
            <?php endforeach; ?>
        </select>

        <label for="status_akun">Status akun</label>
        <select id="status_akun" name="status_akun" <?= $diri ? 'disabled' : '' ?>>
            <option value="<?= STATUS_AKTIF ?>" <?= strtolower($data['status_akun']) === STATUS_AKTIF ? 'selected' : '' ?>>Aktif</option>
            <option value="<?= STATUS_NONAKTIF ?>" <?= strtolower($data['status_akun']) !== STATUS_AKTIF ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <?php if ($diri): ?><div class="hint">Peran dan status akunmu sendiri tidak bisa diubah.</div><?php endif; ?>

        <p style="margin-top:22px">
            <button class="btn" type="submit">Simpan</button>
            <a class="btn abu" href="<?= e(url('admin/pengguna.php')) ?>">Batal</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
