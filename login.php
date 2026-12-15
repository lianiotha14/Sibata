
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';


// Jika sudah login, arahkan ke dashboard sesuai peran
if (sudah_login()) {
    redirect_ke(dashboard_sesuai_peran($_SESSION['peran']));
}

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$pesan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf'] ?? '';

    if (!hash_equals($_SESSION['csrf'], $token)) {
        $pesan = 'Sesi tidak valid, silakan muat ulang halaman.';
    } else {
        $stmt = $pdo->prepare(
            "SELECT id_pengguna, nama, username, password, peran, status_akun
             FROM pengguna
             WHERE username = :username
             LIMIT 1"
        );

        $stmt->execute([':username' => $username]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        $valid = $user
            && password_verify($password, $user['password'])
            && strtolower(trim($user['status_akun'])) === 'aktif'
            && in_array(
                strtolower(trim($user['peran'])),
                PERAN_VALID,
                true
            );

        if ($valid) {
            session_regenerate_id(true);

            $_SESSION['id_pengguna'] = $user['id_pengguna'];
            $_SESSION['nama'] = $user['nama'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['peran'] = strtolower(trim($user['peran']));
            $_SESSION['csrf'] = bin2hex(random_bytes(32));

            redirect_ke(dashboard_sesuai_peran($_SESSION['peran']));
        }

        $pesan = 'Username atau password salah, atau akun tidak aktif.';
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login SiBata</title>
    <style>
        * { box-sizing: border-box; }
        body {
            margin: 0;
            font-family: Arial, sans-serif;
            background: #f3eee9;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }
        .login-box {
            background: #fff;
            width: 360px;
            max-width: 90%;
            padding: 32px;
            border-radius: 14px;
            box-shadow: 0 8px 25px rgba(0,0,0,.08);
        }
        h2 { color: #8b3f25; margin-top: 0; }
        p { color: #666; }
        label { display: block; margin: 16px 0 6px; }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 7px;
        }
        button {
            width: 100%;
            margin-top: 22px;
            padding: 12px;
            background: #8b3f25;
            color: #fff;
            border: 0;
            border-radius: 7px;
            cursor: pointer;
        }
        .error {
            color: #a32121;
            background: #ffe9e9;
            padding: 10px;
            border-radius: 6px;
            font-size: 14px;
        }
    </style>
</head>
<body>
    <div class="login-box">
        <h2>SiBata</h2>
        <p>Sistem Informasi Penjualan Batu Bata Merah</p>

        <?php if ($pesan): ?>
            <div class="error">
                <?= htmlspecialchars($pesan) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= htmlspecialchars(url('login.php')) ?>">
            <input type="hidden" name="csrf"
                   value="<?= htmlspecialchars($_SESSION['csrf']) ?>">

            <label for="username">Username</label>
            <input type="text" id="username" name="username"
                   required autocomplete="username">

            <label for="password">Password</label>
            <input type="password" id="password" name="password"
                   required autocomplete="current-password">

            <button type="submit">Masuk</button>
        </form>

        <p style="text-align:center; margin-bottom:0">
            <a href="<?= htmlspecialchars(url('toko/index.php')) ?>"
               style="color:#8b3f25">
                Pelanggan? Lihat katalog / masuk di sini
            </a>
        </p>
    </div>
</body>
</html>
