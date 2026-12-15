<?php
require_once __DIR__ . '/../config/toko.php';
$judul  = $judul ?? 'Toko SiBata';
$flash  = flash_ambil();
$jmlKeranjang = array_sum($_SESSION['keranjang'] ?? []);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> - SiBata</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f3eee9; color: #333; }
        nav { background: #8b3f25; color: #fff; padding: 0 20px; display: flex; flex-wrap: wrap; align-items: center; gap: 4px; }
        nav .brand { font-weight: bold; font-size: 20px; padding: 14px 16px 14px 0; color: #fff; text-decoration: none; }
        nav a.m { color: #fff; text-decoration: none; padding: 16px 12px; font-size: 14px; }
        nav a.m:hover, nav a.m.aktif { background: rgba(255,255,255,.18); }
        nav .sp { flex: 1; }
        .wrap { max-width: 1040px; margin: 0 auto; padding: 24px 16px; }
        h1 { margin: 0 0 18px; font-size: 22px; color: #8b3f25; }
        .card { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.05); margin-bottom: 18px; }
        .produk-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 16px; }
        .produk-grid .card { margin: 0; display: flex; flex-direction: column; gap: 6px; }
        .harga { font-size: 18px; font-weight: bold; color: #8b3f25; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #faf6f2; } .right { text-align: right; } .muted { color: #888; font-size: 13px; }
        .btn { display: inline-block; padding: 8px 14px; border: 0; border-radius: 6px; background: #8b3f25; color: #fff; text-decoration: none; font-size: 13px; cursor: pointer; }
        .btn.abu { background: #777; } .btn.merah { background: #a32121; } .btn.kecil { padding: 5px 10px; font-size: 12px; }
        .badge { padding: 3px 9px; border-radius: 12px; font-size: 12px; background: #e6e6e6; }
        .badge.hijau { background: #dff3e1; color: #1d6b2b; } .badge.merah { background: #ffe1e1; color: #a32121; } .badge.kuning { background: #fff3cd; color: #7a5b00; }
        .alert { padding: 11px 14px; border-radius: 7px; margin-bottom: 16px; font-size: 14px; }
        .alert.sukses { background: #dff3e1; color: #1d6b2b; } .alert.error { background: #ffe9e9; color: #a32121; }
        label { display: block; margin: 14px 0 6px; font-size: 14px; }
        input[type=text], input[type=password], input[type=number], select, textarea { width: 100%; max-width: 420px; padding: 10px; border: 1px solid #ddd; border-radius: 7px; font-family: inherit; }
        .filter { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 18px; }
        .filter label { margin: 0 0 4px; } .filter input, .filter select { width: auto; }
        form.inline { display: inline; }
        .nota { max-width: 560px; margin: 0 auto; font-size: 14px; }
        .nota h2 { margin: 0; text-align: center; color: #8b3f25; } .nota .sub { text-align: center; color: #777; font-size: 12px; margin-bottom: 14px; }
        .nota .batal { color: #a32121; font-weight: bold; text-align: center; border: 2px solid #a32121; padding: 6px; margin: 10px 0; }
        footer { text-align: center; color: #888; font-size: 12px; padding: 20px; }
        footer a { color: #8b3f25; }
        @media print { nav, .no-print, h1, .alert, footer { display: none !important; } body { background: #fff; } .card { box-shadow: none; } }
    </style>
</head>
<body>
<nav>
    <a class="brand" href="<?= e(url('toko/index.php')) ?>">SiBata</a>
    <a class="m" href="<?= e(url('toko/index.php')) ?>">Katalog</a>
    <a class="m" href="<?= e(url('toko/keranjang.php')) ?>">Keranjang<?= $jmlKeranjang ? ' (' . (int)$jmlKeranjang . ')' : '' ?></a>
    <?php if (pelanggan_login()): ?>
        <a class="m" href="<?= e(url('toko/pesanan.php')) ?>">Pesanan Saya</a>
        <a class="m" href="<?= e(url('toko/pembelian.php')) ?>">Riwayat Pembelian</a>
        <span class="sp"></span>
        <a class="m" href="<?= e(url('toko/profil.php')) ?>"><?= e($_SESSION['nama_pelanggan_login'] ?? 'Profil') ?></a>
        <a class="m" href="<?= e(url('toko/logout.php')) ?>">Keluar</a>
    <?php else: ?>
        <span class="sp"></span>
        <a class="m" href="<?= e(url('toko/login.php')) ?>">Masuk</a>
        <a class="m" href="<?= e(url('toko/daftar.php')) ?>">Daftar</a>
    <?php endif; ?>
</nav>
<div class="wrap">
    <h1><?= e($judul) ?></h1>
    <?php if ($flash): ?><div class="alert <?= $flash['tipe'] === 'sukses' ? 'sukses' : 'error' ?>"><?= e($flash['pesan']) ?></div><?php endif; ?>
