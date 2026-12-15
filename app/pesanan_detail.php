<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare("SELECT s.*, pl.nama AS nama_pelanggan, pl.no_telepon, pl.alamat
                     FROM pesanan s JOIN pelanggan pl ON pl.id_pelanggan = s.id_pelanggan WHERE s.id_pesanan = :id");
$st->execute([':id' => $id]);
$p = $st->fetch(PDO::FETCH_ASSOC);
if (!$p) { flash('error', 'Pesanan tidak ditemukan.'); redirect_ke('app/pesanan.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    if (!csrf_valid()) {
        $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    } elseif ($aksi === 'tolak') {
        $alasan = trim($_POST['alasan'] ?? '');
        if ($alasan === '' || mb_strlen($alasan) > 255) {
            $errors[] = 'Alasan penolakan wajib diisi (maksimal 255 karakter).';
        } else {
            $u = $pdo->prepare("UPDATE pesanan SET status='ditolak', alasan_penolakan=:a WHERE id_pesanan=:id AND status='menunggu'");
            $u->execute([':a' => $alasan, ':id' => $id]);
            flash($u->rowCount() ? 'sukses' : 'error', $u->rowCount() ? 'Pesanan ditolak.' : 'Pesanan sudah tidak berstatus menunggu.');
            redirect_ke('app/pesanan.php');
        }
    } elseif ($aksi === 'proses') {
        $bayar = in_array($_POST['status_pembayaran'] ?? '', ['lunas', 'belum_bayar'], true) ? $_POST['status_pembayaran'] : 'belum_bayar';
        try {
            $pdo->beginTransaction();
            $k = $pdo->prepare("SELECT status, id_pelanggan, kode_pesanan FROM pesanan WHERE id_pesanan = :id FOR UPDATE");
            $k->execute([':id' => $id]);
            $ps = $k->fetch(PDO::FETCH_ASSOC);
            if (!$ps || $ps['status'] !== 'menunggu') throw new RuntimeException('Pesanan sudah tidak berstatus menunggu.');

            $it = $pdo->prepare("SELECT d.id_produk, d.jumlah, d.harga_satuan, p.nama_produk, p.ukuran, p.stok, p.status_produk
                                 FROM detail_pesanan d JOIN produk p ON p.id_produk = d.id_produk
                                 WHERE d.id_pesanan = :id ORDER BY d.id_produk FOR UPDATE");
            $it->execute([':id' => $id]);
            $items = $it->fetchAll(PDO::FETCH_ASSOC);
            if (!$items) throw new RuntimeException('Pesanan tidak punya item.');

            $total = 0.0;
            foreach ($items as $r) {
                if ($r['status_produk'] !== 'aktif') throw new RuntimeException(label_produk($r) . ' sudah nonaktif.');
                if ((int)$r['jumlah'] > (int)$r['stok']) throw new RuntimeException('Stok ' . label_produk($r) . ' tidak cukup (sisa ' . (int)$r['stok'] . ').');
                $total += (float)$r['harga_satuan'] * (int)$r['jumlah'];
            }

            $pdo->prepare("INSERT INTO penjualan (kode_penjualan, id_pengguna, id_pelanggan, tanggal, total, status_pembayaran, status_transaksi)
                           VALUES (:k,:u,:p,NOW(),:t,:b,'selesai')")
                ->execute([':k' => bin2hex(random_bytes(8)), ':u' => $_SESSION['id_pengguna'], ':p' => $ps['id_pelanggan'], ':t' => $total, ':b' => $bayar]);
            $idJual = (int)$pdo->lastInsertId();
            $kode   = sprintf('PJ%s-%05d', date('Ymd'), $idJual);
            $pdo->prepare("UPDATE penjualan SET kode_penjualan = :k WHERE id_penjualan = :id")->execute([':k' => $kode, ':id' => $idJual]);

            $insD = $pdo->prepare("INSERT INTO detail_penjualan (id_penjualan, id_produk, jumlah, harga_satuan, subtotal) VALUES (:j,:p,:q,:h,:s)");
            $updS = $pdo->prepare("UPDATE produk SET stok = stok - :q WHERE id_produk = :p");
            $insL = $pdo->prepare("INSERT INTO stok_log (id_produk, jenis, jumlah, keterangan, id_pengguna, id_penjualan) VALUES (:p,'keluar',:q,:k,:u,:j)");
            foreach ($items as $r) {
                $q = (int)$r['jumlah']; $h = (float)$r['harga_satuan'];
                $insD->execute([':j' => $idJual, ':p' => $r['id_produk'], ':q' => $q, ':h' => $h, ':s' => $h * $q]);
                $updS->execute([':q' => $q, ':p' => $r['id_produk']]);
                $insL->execute([':p' => $r['id_produk'], ':q' => -$q, ':k' => 'Pesanan online ' . $ps['kode_pesanan'], ':u' => $_SESSION['id_pengguna'], ':j' => $idJual]);
            }
            $pdo->prepare("UPDATE pesanan SET status='diproses', id_penjualan=:j WHERE id_pesanan=:id")->execute([':j' => $idJual, ':id' => $id]);
            $pdo->commit();
            flash('sukses', 'Pesanan diproses menjadi transaksi ' . $kode . '.');
            redirect_ke('app/nota.php?id=' . $idJual);
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal memproses pesanan.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
}

$d = $pdo->prepare("SELECT p.nama_produk, p.ukuran, p.stok, d.jumlah, d.harga_satuan, d.subtotal
                    FROM detail_pesanan d JOIN produk p ON p.id_produk = d.id_produk WHERE d.id_pesanan = :id ORDER BY d.id_detail");
$d->execute([':id' => $id]);
$detail = $d->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Pesanan ' . $p['kode_pesanan'];
$menu_aktif = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <p><b><?= e($p['nama_pelanggan']) ?></b> &middot; <?= e($p['no_telepon'] ?: '-') ?><br>
       <span class="muted"><?= e($p['alamat'] ?: 'Alamat belum diisi') ?></span></p>
    <p class="muted">Dipesan: <?= e(tgl($p['tanggal'])) ?> &middot; Status: <b><?= e($p['status']) ?></b>
       <?php if ($p['catatan']): ?><br>Catatan: <?= e($p['catatan']) ?><?php endif; ?>
       <?php if ($p['alasan_penolakan']): ?><br>Alasan penolakan: <?= e($p['alasan_penolakan']) ?><?php endif; ?></p>
    <table>
        <thead><tr><th>Produk</th><th class="right">Qty</th><th class="right">Stok saat ini</th><th class="right">Harga</th><th class="right">Subtotal</th></tr></thead>
        <tbody>
        <?php foreach ($detail as $r): ?>
            <tr><td><?= e(label_produk($r)) ?></td><td class="right"><?= (int)$r['jumlah'] ?></td>
                <td class="right"><?= (int)$r['stok'] ?><?php if ((int)$r['jumlah'] > (int)$r['stok']): ?> <span class="badge merah">kurang</span><?php endif; ?></td>
                <td class="right"><?= e(rupiah($r['harga_satuan'])) ?></td><td class="right"><?= e(rupiah($r['subtotal'])) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
        <tfoot><tr><td colspan="4" class="right"><b>Total</b></td><td class="right"><b><?= e(rupiah($p['total'])) ?></b></td></tr></tfoot>
    </table>
    <?php if ($p['id_penjualan']): ?>
        <p><a class="btn abu" href="<?= e(url('app/nota.php?id=' . (int)$p['id_penjualan'])) ?>">Lihat Nota Transaksi</a></p>
    <?php endif; ?>
</div>

<?php if ($p['status'] === 'menunggu'): ?>
<div class="card">
    <h3 style="margin-top:0">Proses pesanan</h3>
    <p class="muted">Memproses akan membuat transaksi penjualan dan mengurangi stok.</p>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="aksi" value="proses">
        <label>Status pembayaran</label>
        <select name="status_pembayaran">
            <option value="belum_bayar">Belum bayar</option>
            <option value="lunas">Lunas</option>
        </select>
        <p style="margin-top:18px"><button class="btn" onclick="return confirm('Proses pesanan ini?')">Proses Pesanan</button></p>
    </form>
</div>
<div class="card">
    <h3 style="margin-top:0">Tolak pesanan</h3>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>"><input type="hidden" name="aksi" value="tolak">
        <label>Alasan penolakan</label><input type="text" name="alasan" maxlength="255" required>
        <p style="margin-top:18px"><button class="btn merah" onclick="return confirm('Tolak pesanan ini?')">Tolak Pesanan</button></p>
    </form>
</div>
<?php endif; ?>
<p><a class="btn abu" href="<?= e(url('app/pesanan.php')) ?>">Kembali</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>
