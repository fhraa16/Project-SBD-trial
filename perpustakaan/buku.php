<?php
// ============================================================
// Daftar buku + proses hapus
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

if (isPost()) {
    cekCsrf();

    $idBuku = nilaiPost('id_buku');

    if ($idBuku === '') {
        setFlash('error', 'ID buku tidak ditemukan.');
        redirect('buku.php');
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM buku WHERE id_buku = ?');
        $stmt->execute([$idBuku]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Data buku berhasil dihapus.');
        } else {
            setFlash('error', 'Data buku tidak ditemukan.');
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451 || stripos($e->getMessage(), 'FOREIGN KEY') !== false) {
            setFlash('error', 'Buku tidak dapat dihapus karena masih memiliki data eksemplar.');
        } else {
            setFlash('error', 'Data buku gagal dihapus. Silakan coba lagi.');
        }
    }

    redirect('buku.php');
}

$daftarBuku = $pdo->query(
    'SELECT b.id_buku, b.isbn, b.judul_buku, b.tahun_terbit,
            (SELECT COUNT(*) FROM eksemplar e WHERE e.id_buku = b.id_buku) AS jumlah_eksemplar
     FROM buku b
     ORDER BY b.id_buku ASC'
)->fetchAll();

$pageTitle = 'Data Buku';
$activeMenu = 'buku';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1>Data Buku</h1>
        <p>Kelola daftar judul buku yang menjadi koleksi perpustakaan.</p>
    </div>
    <a class="btn btn-primary" href="buku_form.php">+ Tambah Buku</a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Daftar Judul Buku</h2>
            <p>Total <?= count($daftarBuku) ?> judul buku terdaftar.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Buku</th>
                    <th>ISBN</th>
                    <th>Judul Buku</th>
                    <th>Tahun Terbit</th>
                    <th>Eksemplar</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarBuku)): ?>
                    <tr class="empty-row">
                        <td colspan="6">Belum ada data buku. Klik tombol <strong>Tambah Buku</strong> untuk mulai mengisi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarBuku as $buku): ?>
                        <tr>
                            <td class="mono nowrap"><?= e($buku['id_buku']) ?></td>
                            <td class="mono nowrap"><?= $buku['isbn'] !== null && $buku['isbn'] !== '' ? e($buku['isbn']) : '-' ?></td>
                            <td>
                                <span class="cell-title"><?= e($buku['judul_buku']) ?></span>
                            </td>
                            <td class="nowrap"><?= e($buku['tahun_terbit']) ?></td>
                            <td class="nowrap"><?= e($buku['jumlah_eksemplar']) ?> eksemplar</td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="buku_form.php?id=<?= rawurlencode($buku['id_buku']) ?>">Ubah</a>
                                    <form class="inline-form" method="post" action="buku.php" onsubmit="return confirm('Hapus buku ini?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_buku" value="<?= e($buku['id_buku']) ?>">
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
