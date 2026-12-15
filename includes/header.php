<?php
/**
 * Layout bersama. Set sebelum require:
 *   $judul       = 'Judul Halaman';
 *   $menu_aktif  = 'pengguna';   // kunci dari menu_items()
 */
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';

$judul      = $judul ?? 'SiBata';
$menu_aktif = $menu_aktif ?? '';
$flash      = flash_ambil();
$menu       = menu_items($_SESSION['peran']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($judul) ?> - SiBata</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Arial, sans-serif; background: #f3eee9; color: #333; display: flex; min-height: 100vh; }
        aside { width: 230px; background: #8b3f25; color: #fff; padding: 20px 0; flex-shrink: 0; }
        aside .brand { font-size: 20px; font-weight: bold; padding: 0 20px 4px; }
        aside .peran { font-size: 12px; opacity: .8; padding: 0 20px 18px; text-transform: capitalize; }
        aside a, aside span.off { display: block; padding: 11px 20px; color: #fff; text-decoration: none; font-size: 14px; }
        aside a:hover { background: rgba(255,255,255,.12); }
        aside a.aktif { background: rgba(255,255,255,.22); font-weight: bold; }
        aside span.off { opacity: .45; cursor: not-allowed; }
        .konten { flex: 1; min-width: 0; }
        .topbar { background: #fff; padding: 14px 24px; display: flex; justify-content: space-between; align-items: center; box-shadow: 0 1px 4px rgba(0,0,0,.06); }
        .topbar a { color: #8b3f25; text-decoration: none; font-weight: bold; }
        main { padding: 24px; }
        h1 { margin: 0 0 18px; font-size: 22px; color: #8b3f25; }
        .card { background: #fff; border-radius: 10px; padding: 20px; box-shadow: 0 2px 8px rgba(0,0,0,.05); margin-bottom: 18px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 16px; }
        .stat b { display: block; font-size: 28px; color: #8b3f25; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th, td { padding: 10px 8px; border-bottom: 1px solid #eee; text-align: left; }
        th { background: #faf6f2; }
        .btn { display: inline-block; padding: 8px 14px; border: 0; border-radius: 6px; background: #8b3f25; color: #fff; text-decoration: none; font-size: 13px; cursor: pointer; }
        .btn.abu { background: #777; } .btn.merah { background: #a32121; }
        .btn.kecil { padding: 5px 10px; font-size: 12px; }
        .badge { padding: 3px 9px; border-radius: 12px; font-size: 12px; background: #e6e6e6; }
        .badge.hijau { background: #dff3e1; color: #1d6b2b; } .badge.merah { background: #ffe1e1; color: #a32121; }
        .alert { padding: 11px 14px; border-radius: 7px; margin-bottom: 16px; font-size: 14px; }
        .alert.sukses { background: #dff3e1; color: #1d6b2b; } .alert.error { background: #ffe9e9; color: #a32121; }
        label { display: block; margin: 14px 0 6px; font-size: 14px; }
        input[type=text], input[type=password], input[type=number], input[type=date], select, textarea { width: 100%; max-width: 420px; padding: 10px; border: 1px solid #ddd; border-radius: 7px; }
        .hint { font-size: 12px; color: #888; margin-top: 4px; }
        form.inline { display: inline; }
        textarea { min-height: 80px; font-family: inherit; }
        .right { text-align: right; } .muted { color: #888; font-size: 13px; }
        .filter { display: flex; gap: 12px; flex-wrap: wrap; align-items: flex-end; margin-bottom: 16px; }
        .filter label { margin: 0 0 4px; } .filter input, .filter select { width: auto; }
        .nota { max-width: 560px; margin: 0 auto; font-size: 14px; position: relative; }
        .nota h2 { margin: 0; text-align: center; color: #8b3f25; } .nota .sub { text-align: center; color: #777; font-size: 12px; margin-bottom: 14px; }
        .nota .batal { color: #a32121; font-weight: bold; text-align: center; border: 2px solid #a32121; padding: 6px; margin: 10px 0; }
        @media print {
            aside, .topbar, .no-print, h1, .alert { display: none !important; }
            body { background: #fff; display: block; } main { padding: 0; }
            .card { box-shadow: none; padding: 0; }
        }
        @media (max-width: 720px) { body { flex-direction: column; } aside { width: 100%; } }
    </style>
</head>
<body>
    <aside>
        <div class="brand">SiBata</div>
        <div class="peran"><?= e($_SESSION['peran']) ?></div>
        <?php foreach ($menu as $kunci => [$label, $path, $ada]): ?>
            <?php if ($ada): ?>
                <a href="<?= e(url($path)) ?>" class="<?= $kunci === $menu_aktif ? 'aktif' : '' ?>"><?= e($label) ?></a>
            <?php else: ?>
                <span class="off" title="Segera hadir"><?= e($label) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
    </aside>
    <div class="konten">
        <div class="topbar">
            <span>Halo, <b><?= e($_SESSION['nama']) ?></b></span>
            <a href="<?= e(url('logout.php')) ?>">Keluar</a>
        </div>
        <main>
            <h1><?= e($judul) ?></h1>
            <?php if ($flash): ?>
                <div class="alert <?= $flash['tipe'] === 'sukses' ? 'sukses' : 'error' ?>"><?= e($flash['pesan']) ?></div>
            <?php endif; ?>
