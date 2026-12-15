<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/toko.php';

$cart = $_SESSION['keranjang'] ?? [];

function muat_keranjang(PDO $pdo, array $cart): array
{
    if (!$cart) return [];
    $ids = array_keys($cart);
    $in  = implode(',', array_fill(0, count($ids), '?'));
    $st  = $pdo->prepare("SELECT id_produk, nama_produk, ukuran, harga, stok, status_produk FROM produk WHERE id_produk IN ($in)");
    $st->execute($ids);
    $rows = [];
    foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $rows[(int)$r['id_produk']] = $r;
    return $rows;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) { flash('error', 'Sesi tidak valid, coba lagi.'); redirect_ke('toko/keranjang.php'); }
    $aksi = $_POST['aksi'] ?? '';
    $db   = muat_keranjang($pdo, $cart);

    if ($aksi === 'ubah') {
        foreach ((array)($_POST['qty'] ?? []) as $id => $q) {
            $id = (int)$id; $q = (int)$q;
            if (!isset($cart[$id]) || !isset($db[$id])) continue;
            if ($q <= 0) unset($cart[$id]);
            else $cart[$id] = min($q, max(1, (int)$db[$id]['stok']));
        }
        $_SESSION['keranjang'] = $cart;
        flash('sukses', 'Keranjang diperbarui.');
    } elseif ($aksi === 'hapus') {
        unset($cart[(int)($_POST['id'] ?? 0)]);
        $_SESSION['keranjang'] = $cart;
    } elseif ($aksi === 'kirim') {
        wajib_pelanggan();
        $catatan = trim($_POST['catatan'] ?? '');
        $err = null;
        if (!$cart) $err = 'Keranjang masih kosong.';
        if (!$err && mb_strlen($catatan) > 200) $err = 'Catatan maksimal 200 karakter.';
        $total = 0.0;
        if (!$err) {
            foreach ($cart as $id => $q) {
                if (!isset($db[$id]) || $db[$id]['status_produk'] !== 'aktif') { $err = 'Ada produk yang sudah tidak tersedia, silakan periksa keranjang.'; break; }
                if ($q > (int)$db[$id]['stok']) { $err = 'Stok ' . label_produk($db[$id]) . ' tidak cukup (sisa ' . (int)$db[$id]['stok'] . ').'; break; }
                $total += (float)$db[$id]['harga'] * $q;
            }
        }
        if ($err) {
            flash('error', $err);
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare("INSERT INTO pesanan (kode_pesanan, id_pelanggan, tanggal, total, catatan, status) VALUES (:k,:p,NOW(),:t,:c,'menunggu')")
                    ->execute([':k' => bin2hex(random_bytes(8)), ':p' => id_pelanggan_saya(), ':t' => $total, ':c' => $catatan !== '' ? $catatan : null]);
                $idPes = (int)$pdo->lastInsertId();
                $kode  = sprintf('PO%s-%05d', date('Ymd'), $idPes);
                $pdo->prepare("UPDATE pesanan SET kode_pesanan = :k WHERE id_pesanan = :id")->execute([':k' => $kode, ':id' => $idPes]);
                $ins = $pdo->prepare("INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga_satuan, subtotal) VALUES (:o,:p,:q,:h,:s)");
                foreach ($cart as $id => $q) {
                    $h = (float)$db[$id]['harga'];
                    $ins->execute([':o' => $idPes, ':p' => $id, ':q' => $q, ':h' => $h, ':s' => $h * $q]);
                }
                $pdo->commit();
                unset($_SESSION['keranjang']);
                flash('sukses', 'Pesanan ' . $kode . ' terkirim. Tunggu konfirmasi dari kami.');
                redirect_ke('toko/pesanan.php');
            } catch (Throwable $ex) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('error', 'Gagal mengirim pesanan.' . (APP_DEBUG ? ' ' . $ex->getMessage() : ''));
            }
        }
    }
    redirect_ke('toko/keranjang.php');
}

$db = muat_keranjang($pdo, $cart);
$baris = [];
$total = 0.0;
foreach ($cart as $id => $q) {
    if (!isset($db[$id])) continue;
    $r = $db[$id];
    $sub = (float)$r['harga'] * $q;
    $baris[] = ['id' => $id, 'r' => $r, 'q' => $q, 'sub' => $sub, 'ok' => $r['status_produk'] === 'aktif' && $q <= (int)$r['stok']];
    $total += $sub;
}

$judul = 'Keranjang';
require __DIR__ . '/../includes/toko_header.php';
?>
<?php if (!$baris): ?>
    <div class="card">Keranjangmu kosong. <a href="<?= e(url('toko/index.php')) ?>">Lihat katalog</a></div>
<?php else: ?>
<div class="card">
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="aksi" value="ubah">
        <div style="overflow-x:auto">
        <table>
            <thead><tr><th>Produk</th><th class="right">Harga</th><th style="width:110px">Jumlah</th><th class="right">Subtotal</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($baris as $b): ?>
                <tr>
                    <td><?= e(label_produk($b['r'])) ?><?php if (!$b['ok']): ?> <span class="badge merah">stok kurang</span><?php endif; ?></td>
                    <td class="right"><?= e(rupiah($b['r']['harga'])) ?></td>
                    <td><input type="number" name="qty[<?= (int)$b['id'] ?>]" value="<?= (int)$b['q'] ?>" min="0" style="width:90px"></td>
                    <td class="right"><?= e(rupiah($b['sub'])) ?></td>
                    <td><button type="button" class="btn kecil merah" onclick="document.querySelector('[name=\'qty[<?= (int)$b['id'] ?>]\']').value=0; this.form.submit();">Hapus</button></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot><tr><td colspan="3" class="right"><b>Total</b></td><td class="right"><b><?= e(rupiah($total)) ?></b></td><td></td></tr></tfoot>
        </table>
        </div>
        <p><button class="btn abu">Perbarui jumlah</button></p>
    </form>
</div>

<div class="card">
    <?php if (pelanggan_login()): ?>
        <form method="POST">
            <?= csrf_field() ?><input type="hidden" name="aksi" value="kirim">
            <label>Catatan untuk penjual (opsional)</label>
            <input type="text" name="catatan" maxlength="200" placeholder="Mis. alamat pengiriman, jam antar">
            <p class="muted">Pesanan akan dikonfirmasi oleh petugas. Pembayaran diatur langsung dengan penjual.</p>
            <button class="btn">Kirim Pesanan</button>
        </form>
    <?php else: ?>
        <p>Silakan <a href="<?= e(url('toko/login.php')) ?>">masuk</a> atau <a href="<?= e(url('toko/daftar.php')) ?>">daftar</a> untuk mengirim pesanan. Isi keranjangmu tetap tersimpan.</p>
    <?php endif; ?>
</div>
<?php endif; ?>
<?php require __DIR__ . '/../includes/toko_footer.php'; ?>
