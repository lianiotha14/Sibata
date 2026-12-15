<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/helpers.php';

function pelanggan_login(): bool
{
    return !empty($_SESSION['id_pelanggan_login']);
}

function id_pelanggan_saya(): int
{
    return (int)($_SESSION['id_pelanggan_login'] ?? 0);
}

function wajib_pelanggan(): void
{
    if (!pelanggan_login()) {
        flash('error', 'Silakan masuk terlebih dahulu.');
        redirect_ke('toko/login.php');
    }
}
