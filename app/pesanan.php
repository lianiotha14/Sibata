<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$status = $_GET['status'] ?? 'menunggu';
$sql = "SELECT s.id_pesanan, s.kode_pesanan, s.tanggal, s.total, s.status, pl.nama
        FROM pesanan s JOIN pelanggan pl ON pl.id_pelanggan = s.id_pelanggan";
$par = [];
if (in_array($status, ['menunggu', 'diproses', 'ditolak', 'dibatalkan'], true)) { $sql .= " WHERE s.status = :st"; $par[':st'] = $status; }
else $status = '';
$sql .= " ORDER BY s.tanggal DESC, s.id_pesanan DESC LIMIT 300";
$st = $pdo->prepare($sql);
$st->execute($par);
$rows = $st->fetchAll(PDO::FETCH_ASSOC);
$warna = ['menunggu' => 'kuning', 'diproses' => 'hijau', 'ditolak' => 'merah', 'dibatalkan' => 'merah'];

$judul = 'Pesanan Online';
$menu_aktif = 'pesanan';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <form class="filter" method="GET">
        <div><label>Status</label>
            <select name="status">
                <option value="">Semua</option>
                <?php foreach (['menunggu', 'diproses', 'ditolak', 'dibatalkan'] as $s): ?>
                    <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option>
                <?php endforeach; ?>
            </select></div>
        <button class="btn">Tampilkan</button>
    </form>
    <div style="overflow-x:auto">
    <table>
        <thead><tr><th>Kode</th><th>Tanggal</th><th>Pelanggan</th><th class="right">Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><?= e($r['kode_pesanan']) ?></td><td><?= e(tgl($r['tanggal'])) ?></td><td><?= e($r['nama']) ?></td>
                <td class="right"><?= e(rupiah($r['total'])) ?></td>
                <td><span class="badge <?= $warna[$r['status']] ?? '' ?>"><?= e($r['status']) ?></span></td>
                <td><a class="btn kecil" href="<?= e(url('app/pesanan_detail.php?id=' . (int)$r['id_pesanan'])) ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rows): ?><tr><td colspan="6" class="muted">Tidak ada pesanan.</td></tr><?php endif; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
