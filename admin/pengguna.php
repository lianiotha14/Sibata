<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/auth.php';
require_once __DIR__ . '/../config/helpers.php';
wajib_login('admin');

$idSaya = (int)$_SESSION['id_pengguna'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_valid()) {
        flash('error', 'Sesi tidak valid, silakan coba lagi.');
        redirect_ke('admin/pengguna.php');
    }

    $aksi = $_POST['aksi'] ?? '';
    $id   = (int)($_POST['id'] ?? 0);

    if ($id === $idSaya) {
        flash('error', 'Akun yang sedang kamu pakai tidak bisa dinonaktifkan atau dihapus.');
        redirect_ke('admin/pengguna.php');
    }

    if ($aksi === 'status') {
        $stmt = $pdo->prepare("SELECT status_akun FROM pengguna WHERE id_pengguna = :id");
        $stmt->execute([':id' => $id]);
        $cur = $stmt->fetchColumn();

        if ($cur !== false) {
            $baru = (strtolower(trim($cur)) === STATUS_AKTIF) ? STATUS_NONAKTIF : STATUS_AKTIF;
            $up = $pdo->prepare("UPDATE pengguna SET status_akun = :s WHERE id_pengguna = :id");
            $up->execute([':s' => $baru, ':id' => $id]);
            flash('sukses', 'Status akun diubah menjadi ' . $baru . '.');
        }
    } elseif ($aksi === 'hapus') {
        try {
            $del = $pdo->prepare("DELETE FROM pengguna WHERE id_pengguna = :id");
            $ok  = $del->execute([':id' => $id]);
            flash($ok ? 'sukses' : 'error', $ok ? 'Pengguna dihapus.' : 'Pengguna gagal dihapus.');
        } catch (Throwable $ex) {
            flash('error', 'Pengguna tidak bisa dihapus karena sudah terpakai di data lain. Nonaktifkan saja akunnya.');
        }
    }
    redirect_ke('admin/pengguna.php');
}

$rows = $pdo->query(
    "SELECT id_pengguna, nama, username, peran, status_akun
     FROM pengguna ORDER BY peran, nama"
)->fetchAll(PDO::FETCH_ASSOC);

$judul = 'Manajemen Pengguna';
$menu_aktif = 'pengguna';
require __DIR__ . '/../includes/header.php';
?>
<div class="card">
    <p><a class="btn" href="<?= e(url('admin/pengguna_form.php')) ?>">+ Tambah Pengguna</a></p>
    <div style="overflow-x:auto">
    <table>
        <thead>
            <tr><th>#</th><th>Nama</th><th>Username</th><th>Peran</th><th>Status</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r): $aktif = strtolower(trim($r['status_akun'])) === STATUS_AKTIF; ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <td><?= e($r['nama']) ?></td>
                <td><?= e($r['username']) ?></td>
                <td><?= e(ucfirst($r['peran'])) ?></td>
                <td><span class="badge <?= $aktif ? 'hijau' : 'merah' ?>"><?= e($r['status_akun']) ?></span></td>
                <td>
                    <a class="btn kecil abu" href="<?= e(url('admin/pengguna_form.php?id=' . (int)$r['id_pengguna'])) ?>">Edit</a>
                    <?php if ((int)$r['id_pengguna'] !== $idSaya): ?>
                        <form class="inline" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id_pengguna'] ?>">
                            <input type="hidden" name="aksi" value="status">
                            <button class="btn kecil"><?= $aktif ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                        </form>
                        <form class="inline" method="POST" onsubmit="return confirm('Hapus pengguna ini?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int)$r['id_pengguna'] ?>">
                            <input type="hidden" name="aksi" value="hapus">
                            <button class="btn kecil merah">Hapus</button>
                        </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>
