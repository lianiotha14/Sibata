
<?php
require_once __DIR__ . '/app.php';

// Memulai session jika belum aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Peran pengguna yang diizinkan
const PERAN_VALID = ['admin', 'petugas'];

// Memeriksa apakah pengguna sudah login
function sudah_login(): bool
{
    return isset($_SESSION['id_pengguna'], $_SESSION['peran'])
        && in_array($_SESSION['peran'], PERAN_VALID, true);
}

// Mengarahkan pengguna ke halaman tertentu
function redirect_ke(string $path): void
{
    header('Location: ' . url($path));
    exit;
}

// Menentukan dashboard berdasarkan peran pengguna
function dashboard_sesuai_peran(string $peran): string
{
    return $peran === 'admin'
        ? 'admin/dashboard.php'
        : 'petugas/dashboard.php';
}

// Memastikan pengguna sudah login dan memiliki peran yang sesuai
function wajib_login(?string $peran = null): void
{
    if (!sudah_login()) {
        redirect_ke('login.php');
    }

    if ($peran !== null && $_SESSION['peran'] !== $peran) {
        redirect_ke(dashboard_sesuai_peran($_SESSION['peran']));
    }
}
