<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$stmt = $pdo->prepare("SELECT id_produk, nama_produk, ukuran, stok FROM produk WHERE id_produk = :id");
$stmt->execute([':id' => $id]);
$p = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$p) { flash('error', 'Produk tidak ditemukan.'); redirect_ke('app/produk.php'); }

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jenis  = $_POST['jenis'] ?? '';
    $jumlah = $_POST['jumlah'] ?? '';
    $ket    = trim($_POST['keterangan'] ?? '');

    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    if (!in_array($jenis, ['masuk', 'penyesuaian'], true)) $errors[] = 'Jenis perubahan tidak valid.';
    if (!ctype_digit((string)$jumlah)) $errors[] = 'Jumlah harus bilangan bulat 0 atau lebih.';
    if ($jenis === 'masuk' && ctype_digit((string)$jumlah) && (int)$jumlah < 1) $errors[] = 'Jumlah stok masuk minimal 1.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $s = $pdo->prepare("SELECT stok FROM produk WHERE id_produk = :id FOR UPDATE");
            $s->execute([':id' => $id]);
            $stokNow = (int)$s->fetchColumn();
            $delta = $jenis === 'masuk' ? (int)$jumlah : (int)$jumlah - $stokNow;

            if ($delta === 0) throw new RuntimeException('Stok tidak berubah.');
            if ($stokNow + $delta < 0) throw new RuntimeException('Stok tidak boleh negatif.');

            $pdo->prepare("UPDATE produk SET stok = stok + :d WHERE id_produk = :id")->execute([':d' => $delta, ':id' => $id]);
            $pdo->prepare("INSERT INTO stok_log (id_produk, jenis, jumlah, keterangan, id_pengguna) VALUES (:p,:j,:d,:k,:u)")
                ->execute([':p' => $id, ':j' => $jenis, ':d' => $delta, ':k' => $ket !== '' ? $ket : null, ':u' => $_SESSION['id_pengguna']]);
            $pdo->commit();
            flash('sukses', 'Stok ' . $p['nama_produk'] . ' diperbarui (' . ($delta > 0 ? '+' : '') . $delta . ').');
            redirect_ke('app/produk.php');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal memperbarui stok.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
}

$judul = 'Ubah Stok';
$menu_aktif = 'produk';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <p><b><?= e(label_produk($p)) ?></b><br>Stok saat ini: <b><?= (int)$p['stok'] ?></b></p>
    <form method="POST">
        <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$id ?>">
        <label>Jenis perubahan</label>
        <select name="jenis">
            <option value="masuk">Stok masuk (ditambahkan ke stok)</option>
            <option value="penyesuaian">Penyesuaian (stok jadi sebesar angka di bawah)</option>
        </select>
        <label>Jumlah</label><input type="number" name="jumlah" min="0" step="1" required>
        <label>Keterangan (opsional)</label><input type="text" name="keterangan" maxlength="200" placeholder="Mis. hasil produksi, stok opname">
        <p style="margin-top:22px"><button class="btn">Simpan</button> <a class="btn abu" href="<?= e(url('app/produk.php')) ?>">Batal</a></p>
    </form>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
