
<?php
require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/config/auth.php';

// Jika staf sudah login, arahkan ke dashboard sesuai peran.
if (sudah_login()) {
    redirect_ke(dashboard_sesuai_peran($_SESSION['peran']));
}

// Jika belum login, arahkan ke katalog pelanggan.
redirect_ke('toko/index.php');
