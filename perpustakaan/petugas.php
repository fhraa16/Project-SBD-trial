<?php
// ============================================================
// Daftar petugas + proses hapus
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

if (isPost()) {
    cekCsrf();

    $idPetugas = nilaiPost('id_petugas');

    if ($idPetugas === '') {
        setFlash('error', 'ID petugas tidak ditemukan.');
        redirect('petugas.php');
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM petugas WHERE id_petugas = ?');
        $stmt->execute([$idPetugas]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Data petugas berhasil dihapus.');
        } else {
            setFlash('error', 'Data petugas tidak ditemukan.');
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451 || stripos($e->getMessage(), 'FOREIGN KEY') !== false) {
            setFlash('error', 'Petugas tidak dapat dihapus karena memiliki riwayat peminjaman atau pengembalian.');
        } else {
            setFlash('error', 'Data petugas gagal dihapus. Silakan coba lagi.');
        }
    }

    redirect('petugas.php');
}

$daftarPetugas = $pdo->query('SELECT * FROM petugas ORDER BY id_petugas ASC')->fetchAll();

$pageTitle = 'Data Petugas';
$activeMenu = 'petugas';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1>Data Petugas</h1>
        <p>Kelola data petugas yang melayani proses peminjaman dan pengembalian buku.</p>
    </div>
    <a class="btn btn-primary" href="petugas_form.php">+ Tambah Petugas</a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Daftar Petugas</h2>
            <p>Total <?= count($daftarPetugas) ?> petugas terdaftar.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Petugas</th>
                    <th>Nama Petugas</th>
                    <th>No. Telepon</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPetugas)): ?>
                    <tr class="empty-row">
                        <td colspan="4">Belum ada data petugas. Klik tombol <strong>Tambah Petugas</strong> untuk mulai mengisi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPetugas as $petugas): ?>
                        <tr>
                            <td class="mono nowrap"><?= e($petugas['id_petugas']) ?></td>
                            <td><span class="cell-title"><?= e($petugas['nama_petugas']) ?></span></td>
                            <td class="nowrap"><?= $petugas['no_telepon'] !== null && $petugas['no_telepon'] !== '' ? e($petugas['no_telepon']) : '-' ?></td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="petugas_form.php?id=<?= rawurlencode($petugas['id_petugas']) ?>">Ubah</a>
                                    <form class="inline-form" method="post" action="petugas.php" onsubmit="return confirm('Hapus petugas ini?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_petugas" value="<?= e($petugas['id_petugas']) ?>">
                                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
