<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT id_penjualan, kode_penjualan, tanggal, total, status_transaksi FROM penjualan WHERE id_penjualan = :id");
$stmt->execute([':id' => $id]);
$t = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$t || $t['status_transaksi'] !== 'selesai') {
    flash('error', 'Transaksi tidak ditemukan atau sudah dibatalkan.');
    redirect_ke('app/riwayat.php');
}

$d = $pdo->prepare("SELECT p.nama_produk, p.ukuran, d.jumlah, d.subtotal FROM detail_penjualan d JOIN produk p ON p.id_produk = d.id_produk WHERE d.id_penjualan = :id");
$d->execute([':id' => $id]);
$detail = $d->fetchAll(PDO::FETCH_ASSOC);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alasan = trim($_POST['alasan'] ?? '');
    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    if ($alasan === '') $errors[] = 'Alasan pembatalan wajib diisi.';
    if (mb_strlen($alasan) > 255) $errors[] = 'Alasan maksimal 255 karakter.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $k = $pdo->prepare("SELECT status_transaksi FROM penjualan WHERE id_penjualan = :id FOR UPDATE");
            $k->execute([':id' => $id]);
            if ($k->fetchColumn() !== 'selesai') throw new RuntimeException('Transaksi sudah dibatalkan sebelumnya.');

            $items = $pdo->prepare("SELECT id_produk, jumlah FROM detail_penjualan WHERE id_penjualan = :id ORDER BY id_produk");
            $items->execute([':id' => $id]);
            $upd = $pdo->prepare("UPDATE produk SET stok = stok + :j WHERE id_produk = :p");
            $log = $pdo->prepare("INSERT INTO stok_log (id_produk, jenis, jumlah, keterangan, id_pengguna, id_penjualan) VALUES (:p,'batal',:j,:k,:u,:t)");
            foreach ($items->fetchAll(PDO::FETCH_ASSOC) as $it) {
                $upd->execute([':j' => $it['jumlah'], ':p' => $it['id_produk']]);
                $log->execute([':p' => $it['id_produk'], ':j' => $it['jumlah'], ':k' => 'Pembatalan ' . $t['kode_penjualan'], ':u' => $_SESSION['id_pengguna'], ':t' => $id]);
            }
            $pdo->prepare("UPDATE penjualan SET status_transaksi='dibatalkan', alasan_pembatalan=:a WHERE id_penjualan=:id")
                ->execute([':a' => $alasan, ':id' => $id]);
            $pdo->commit();
            flash('sukses', 'Transaksi ' . $t['kode_penjualan'] . ' dibatalkan dan stok dikembalikan.');
            redirect_ke('app/riwayat.php');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal membatalkan transaksi.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
}

$judul = 'Batalkan Transaksi';
$menu_aktif = 'riwayat';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <p><b><?= e($t['kode_penjualan']) ?></b> &middot; <?= e(tgl($t['tanggal'])) ?> &middot; <?= e(rupiah($t['total'])) ?></p>
    <table style="max-width:520px">
        <thead><tr><th>Produk</th><th class="right">Qty</th><th class="right">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detail as $r): ?>
            <tr><td><?= e(label_produk($r)) ?></td><td class="right"><?= (int)$r['jumlah'] ?></td><td class="right"><?= e(rupiah($r['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <p class="muted">Stok semua produk di atas akan dikembalikan. Pembatalan tidak bisa diurungkan.</p>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <label>Alasan pembatalan</label><input type="text" name="alasan" maxlength="255" required>
        <p style="margin-top:22px"><button class="btn merah" onclick="return confirm('Yakin batalkan transaksi ini?')">Batalkan Transaksi</button>
        <a class="btn abu" href="<?= e(url('app/riwayat.php')) ?>">Kembali</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
