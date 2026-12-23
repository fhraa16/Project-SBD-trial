<?php
// ============================================================
// Daftar anggota + proses hapus
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

if (isPost()) {
    cekCsrf();

    $idAnggota = nilaiPost('id_anggota');

    if ($idAnggota === '') {
        setFlash('error', 'ID anggota tidak ditemukan.');
        redirect('anggota.php');
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM anggota WHERE id_anggota = ?');
        $stmt->execute([$idAnggota]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Data anggota berhasil dihapus.');
        } else {
            setFlash('error', 'Data anggota tidak ditemukan.');
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451 || stripos($e->getMessage(), 'FOREIGN KEY') !== false) {
            setFlash('error', 'Anggota tidak dapat dihapus karena memiliki riwayat peminjaman.');
        } else {
            setFlash('error', 'Data anggota gagal dihapus. Silakan coba lagi.');
        }
    }

    redirect('anggota.php');
}

$daftarAnggota = $pdo->query('SELECT * FROM anggota ORDER BY id_anggota ASC')->fetchAll();

$pageTitle = 'Data Anggota';
$activeMenu = 'anggota';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1>Data Anggota</h1>
        <p>Kelola data anggota perpustakaan. Hanya anggota berstatus aktif yang dapat meminjam buku.</p>
    </div>
    <a class="btn btn-primary" href="anggota_form.php">+ Tambah Anggota</a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Daftar Anggota</h2>
            <p>Total <?= count($daftarAnggota) ?> anggota terdaftar.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Anggota</th>
                    <th>Nama Anggota</th>
                    <th>Alamat</th>
                    <th>No. Telepon</th>
                    <th>Tanggal Daftar</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAnggota)): ?>
                    <tr class="empty-row">
                        <td colspan="7">Belum ada data anggota. Klik tombol <strong>Tambah Anggota</strong> untuk mulai mengisi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAnggota as $anggota): ?>
                        <tr>
                            <td class="mono nowrap"><?= e($anggota['id_anggota']) ?></td>
                            <td><span class="cell-title"><?= e($anggota['nama_anggota']) ?></span></td>
                            <td><?= $anggota['alamat'] !== null && $anggota['alamat'] !== '' ? e($anggota['alamat']) : '-' ?></td>
                            <td class="nowrap"><?= $anggota['no_telepon'] !== null && $anggota['no_telepon'] !== '' ? e($anggota['no_telepon']) : '-' ?></td>
                            <td class="nowrap"><?= e(formatTanggal($anggota['tanggal_daftar'])) ?></td>
                            <td>
                                <?php if ($anggota['status_anggota'] === 'A'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-muted">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="anggota_form.php?id=<?= rawurlencode($anggota['id_anggota']) ?>">Ubah</a>
                                    <form class="inline-form" method="post" action="anggota.php" onsubmit="return confirm('Hapus anggota ini?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_anggota" value="<?= e($anggota['id_anggota']) ?>">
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
