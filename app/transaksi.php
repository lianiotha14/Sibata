<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login();

$defaultPel = (int)$pdo->query("SELECT id_pelanggan FROM pelanggan WHERE nama = 'Pelanggan Umum' ORDER BY id_pelanggan LIMIT 1")->fetchColumn();

$errors = [];
$oldRows = [];
$oldPelanggan = $defaultPel;
$oldStatus = 'lunas';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ids = $_POST['id_produk'] ?? [];
    $jml = $_POST['jumlah'] ?? [];
    $oldPelanggan = (int)($_POST['id_pelanggan'] ?? 0);
    $oldStatus    = $_POST['status_pembayaran'] ?? 'lunas';

    $item = [];
    if (is_array($ids) && is_array($jml)) {
        foreach ($ids as $i => $pid) {
            $pid = (int)$pid;
            $q   = (int)($jml[$i] ?? 0);
            if ($pid > 0 && $q > 0) $item[$pid] = ($item[$pid] ?? 0) + $q;
        }
    }
    foreach ($item as $pid => $q) $oldRows[] = ['id' => $pid, 'qty' => $q];

    if (!csrf_valid()) $errors[] = 'Sesi tidak valid, muat ulang halaman.';
    if (!$item) $errors[] = 'Tambahkan minimal satu produk dengan jumlah lebih dari 0.';
    if (!in_array($oldStatus, ['lunas', 'belum_bayar'], true)) $errors[] = 'Status pembayaran tidak valid.';

    $cp = $pdo->prepare("SELECT 1 FROM pelanggan WHERE id_pelanggan = :id");
    $cp->execute([':id' => $oldPelanggan]);
    if (!$cp->fetchColumn()) $errors[] = 'Pilih pelanggan yang valid.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            ksort($item);
            $in = implode(',', array_fill(0, count($item), '?'));
            $st = $pdo->prepare("SELECT id_produk, nama_produk, ukuran, harga, stok, status_produk FROM produk WHERE id_produk IN ($in) ORDER BY id_produk FOR UPDATE");
            $st->execute(array_keys($item));
            $db = [];
            foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $r) $db[(int)$r['id_produk']] = $r;

            $total = 0.0;
            foreach ($item as $pid => $q) {
                if (!isset($db[$pid]) || $db[$pid]['status_produk'] !== 'aktif') {
                    throw new RuntimeException('Ada produk yang tidak ditemukan atau sudah nonaktif.');
                }
                if ($q > (int)$db[$pid]['stok']) {
                    throw new RuntimeException('Stok ' . label_produk($db[$pid]) . ' tidak cukup (sisa ' . (int)$db[$pid]['stok'] . ').');
                }
                $total += (float)$db[$pid]['harga'] * $q;
            }

            $pdo->prepare(
                "INSERT INTO penjualan (kode_penjualan, id_pengguna, id_pelanggan, tanggal, total, status_pembayaran, status_transaksi)
                 VALUES (:kode, :usr, :pel, NOW(), :total, :bayar, 'selesai')"
            )->execute([
                ':kode' => bin2hex(random_bytes(8)), ':usr' => $_SESSION['id_pengguna'],
                ':pel' => $oldPelanggan, ':total' => $total, ':bayar' => $oldStatus,
            ]);
            $idJual = (int)$pdo->lastInsertId();
            $kode   = sprintf('PJ%s-%05d', date('Ymd'), $idJual);
            $pdo->prepare("UPDATE penjualan SET kode_penjualan = :k WHERE id_penjualan = :id")->execute([':k' => $kode, ':id' => $idJual]);

            $insDet = $pdo->prepare("INSERT INTO detail_penjualan (id_penjualan, id_produk, jumlah, harga_satuan, subtotal) VALUES (:j,:p,:q,:h,:s)");
            $updStk = $pdo->prepare("UPDATE produk SET stok = stok - :q WHERE id_produk = :p");
            $insLog = $pdo->prepare("INSERT INTO stok_log (id_produk, jenis, jumlah, keterangan, id_pengguna, id_penjualan) VALUES (:p,'keluar',:q,:k,:u,:j)");

            foreach ($item as $pid => $q) {
                $h = (float)$db[$pid]['harga'];
                $insDet->execute([':j' => $idJual, ':p' => $pid, ':q' => $q, ':h' => $h, ':s' => $h * $q]);
                $updStk->execute([':q' => $q, ':p' => $pid]);
                $insLog->execute([':p' => $pid, ':q' => -$q, ':k' => 'Penjualan ' . $kode, ':u' => $_SESSION['id_pengguna'], ':j' => $idJual]);
            }
            $pdo->commit();
            flash('sukses', 'Transaksi ' . $kode . ' berhasil disimpan.');
            redirect_ke('app/nota.php?id=' . $idJual);
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = $ex->getMessage();
        } catch (Throwable $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            $errors[] = 'Gagal menyimpan transaksi.' . (APP_DEBUG ? ' ' . $ex->getMessage() : '');
        }
    }
}

$produk = $pdo->query("SELECT id_produk, nama_produk, ukuran, harga, stok FROM produk WHERE status_produk = 'aktif' AND stok > 0 ORDER BY nama_produk")->fetchAll(PDO::FETCH_ASSOC);
$produkJs = array_map(fn($r) => [
    'id' => (int)$r['id_produk'], 'nama' => label_produk($r), 'harga' => (float)$r['harga'], 'stok' => (int)$r['stok'],
], $produk);
$pelanggan = $pdo->query("SELECT id_pelanggan, nama FROM pelanggan ORDER BY nama")->fetchAll(PDO::FETCH_ASSOC);
$jsonFlags = JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT;

$judul = 'Transaksi Penjualan';
$menu_aktif = 'transaksi';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <?php foreach ($errors as $er): ?><div class="alert error"><?= e($er) ?></div><?php endforeach; ?>
    <?php if (!$produk): ?><div class="alert error">Belum ada produk aktif dengan stok tersedia.</div><?php endif; ?>
    <?php if (!$pelanggan): ?><div class="alert error">Belum ada pelanggan. Jalankan skrip SQL tambahan atau <a href="<?= e(url('app/pelanggan_form.php')) ?>">tambah pelanggan</a> dulu.</div><?php endif; ?>

    <form method="POST">
        <?= csrf_field() ?>
        <label>Pelanggan</label>
        <select name="id_pelanggan" required>
            <?php foreach ($pelanggan as $pl): ?>
                <option value="<?= (int)$pl['id_pelanggan'] ?>" <?= (int)$pl['id_pelanggan'] === $oldPelanggan ? 'selected' : '' ?>><?= e($pl['nama']) ?></option>
            <?php endforeach; ?>
        </select>

        <div style="overflow-x:auto; margin-top:18px">
        <table>
            <thead><tr><th style="min-width:240px">Produk</th><th style="width:110px">Jumlah</th><th class="right">Harga</th><th class="right">Subtotal</th><th></th></tr></thead>
            <tbody id="baris"></tbody>
        </table>
        </div>
        <p><button type="button" class="btn kecil abu" id="tambah">+ Tambah produk</button></p>

        <div class="grid" style="max-width:700px">
            <div><label>Total</label><div style="font-size:22px;font-weight:bold;color:#8b3f25" id="total">Rp 0</div></div>
            <div><label>Status pembayaran</label>
                <select name="status_pembayaran">
                    <option value="lunas" <?= $oldStatus === 'lunas' ? 'selected' : '' ?>>Lunas</option>
                    <option value="belum_bayar" <?= $oldStatus === 'belum_bayar' ? 'selected' : '' ?>>Belum bayar</option>
                </select></div>
            <div><label>Uang diterima (kalkulator)</label><input type="number" id="uang" min="0" step="1">
                <div class="hint">Hanya untuk menghitung kembalian, tidak disimpan.</div></div>
            <div><label>Kembalian</label><div style="font-size:22px;font-weight:bold" id="kembali">Rp 0</div></div>
        </div>
        <p style="margin-top:22px"><button class="btn" <?= ($produk && $pelanggan) ? '' : 'disabled' ?>>Simpan Transaksi</button></p>
    </form>
</div>

<script>
const PRODUK = <?= json_encode($produkJs, $jsonFlags) ?>;
const INIT   = <?= json_encode($oldRows, $jsonFlags) ?>;
const tbody  = document.getElementById('baris');
const rp = n => 'Rp ' + Math.round(n).toLocaleString('id-ID');
let totalNow = 0;

function tambahBaris(pid, qty) {
    const tr = document.createElement('tr');
    const tdP = document.createElement('td');
    const sel = document.createElement('select');
    sel.name = 'id_produk[]'; sel.style.width = '100%'; sel.style.maxWidth = 'none';
    sel.appendChild(new Option('-- pilih produk --', ''));
    PRODUK.forEach(p => sel.appendChild(new Option(p.nama + ' (stok ' + p.stok + ')', p.id, false, p.id == pid)));
    tdP.appendChild(sel);

    const tdQ = document.createElement('td');
    const inp = document.createElement('input');
    inp.type = 'number'; inp.name = 'jumlah[]'; inp.min = 1; inp.step = 1; inp.value = qty || 1; inp.style.width = '100px';
    tdQ.appendChild(inp);

    const tdH = document.createElement('td'); tdH.className = 'right';
    const tdS = document.createElement('td'); tdS.className = 'right';
    const tdX = document.createElement('td');
    const del = document.createElement('button');
    del.type = 'button'; del.className = 'btn kecil merah'; del.textContent = 'Hapus';
    del.onclick = () => { tr.remove(); hitung(); };
    tdX.appendChild(del);

    tr.append(tdP, tdQ, tdH, tdS, tdX);
    tr._ref = { sel, inp, tdH, tdS };
    sel.onchange = inp.oninput = hitung;
    tbody.appendChild(tr);
    hitung();
}

function hitung() {
    let total = 0;
    tbody.querySelectorAll('tr').forEach(tr => {
        const { sel, inp, tdH, tdS } = tr._ref;
        const p = PRODUK.find(x => x.id == sel.value);
        if (p) {
            if ((parseInt(inp.value) || 0) > p.stok) inp.value = p.stok;
            const q = parseInt(inp.value) || 0;
            tdH.textContent = rp(p.harga);
            tdS.textContent = rp(p.harga * q);
            total += p.harga * q;
        } else { tdH.textContent = '-'; tdS.textContent = '-'; }
    });
    totalNow = total;
    document.getElementById('total').textContent = rp(total);
    const uang = parseFloat(document.getElementById('uang').value) || 0;
    document.getElementById('kembali').textContent = rp(Math.max(0, uang - total));
}

document.getElementById('tambah').onclick = () => tambahBaris();
document.getElementById('uang').oninput = hitung;
(INIT.length ? INIT : [{}]).forEach(r => tambahBaris(r.id, r.qty));
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
