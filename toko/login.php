<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';

if (pelanggan_login()) redirect_ke('toko/index.php');

$errors = [];
$g = $_SESSION['gagal_login_toko'] ?? ['n' => 0, 'sampai' => 0];
if ($g['n'] >= 5 && time() >= $g['sampai']) $g = ['n' => 0, 'sampai' => 0];
$terkunci = $g['n'] >= 5 && time() < $g['sampai'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($terkunci) {
        $errors[] = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ($g['sampai'] - time()) . ' detik.';
    } elseif (!csrf_valid()) {
        $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    } else {
        $u  = trim($_POST['username'] ?? '');
        $pw = $_POST['password'] ?? '';
        $s = $pdo->prepare(
            "SELECT a.password, a.status_akun, p.id_pelanggan, p.nama
             FROM akun_pelanggan a JOIN pelanggan p ON p.id_pelanggan = a.id_pelanggan
             WHERE a.username = :u LIMIT 1"
        );
        $s->execute([':u' => $u]);
        $a = $s->fetch(PDO::FETCH_ASSOC);

        if ($a && $a['status_akun'] === 'aktif' && password_verify($pw, $a['password'])) {
            session_regenerate_id(true);
            unset($_SESSION['gagal_login_toko']);
            $_SESSION['id_pelanggan_login']   = (int)$a['id_pelanggan'];
            $_SESSION['nama_pelanggan_login'] = $a['nama'];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            redirect_ke(!empty($_SESSION['keranjang']) ? 'toko/keranjang.php' : 'toko/index.php');
        }
        $g['n']++;
        if ($g['n'] >= 5) $g['sampai'] = time() + 60;
        $_SESSION['gagal_login_toko'] = $g;
        $errors[] = 'Username atau password salah, atau akun tidak aktif.';
    }
}

$judul = 'Masuk Pelanggan';
require __DIR__ . '/../includes/toko_header.php';
?>
<div class="card" style="max-width:420px">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <form method="POST">
        <?= csrf_field() ?>
        <label>Username</label><input type="text" name="username" required autocomplete="username">
        <label>Password</label><input type="password" name="password" required autocomplete="current-password">
        <p style="margin-top:20px"><button class="btn">Masuk</button> <a class="btn abu" href="<?= e(url('toko/daftar.php')) ?>">Daftar akun baru</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
