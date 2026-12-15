<?php
require_once __DIR__ . '/../config/toko.php';

unset($_SESSION['id_pelanggan_login'], $_SESSION['nama_pelanggan_login'], $_SESSION['keranjang']);
session_regenerate_id(true);
flash('sukses', 'Kamu sudah keluar.');
redirect_ke('toko/index.php');
