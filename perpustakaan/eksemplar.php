<?php
// ============================================================
// Daftar eksemplar + proses hapus
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

if (isPost()) {
    cekCsrf();

    $idEksemplar = nilaiPost('id_eksemplar');

    if ($idEksemplar === '') {
        setFlash('error', 'ID eksemplar tidak ditemukan.');
        redirect('eksemplar.php');
    }

    try {
        $stmt = $pdo->prepare('DELETE FROM eksemplar WHERE id_eksemplar = ?');
        $stmt->execute([$idEksemplar]);

        if ($stmt->rowCount() > 0) {
            setFlash('success', 'Data eksemplar berhasil dihapus.');
        } else {
            setFlash('error', 'Data eksemplar tidak ditemukan.');
        }
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1451 || stripos($e->getMessage(), 'FOREIGN KEY') !== false) {
            setFlash('error', 'Eksemplar tidak dapat dihapus karena sudah tercatat dalam transaksi peminjaman.');
        } else {
            setFlash('error', 'Data eksemplar gagal dihapus. Silakan coba lagi.');
        }
    }

    redirect('eksemplar.php');
}

$daftarEksemplar = $pdo->query(
    'SELECT e.id_eksemplar, e.kode_inventaris, e.tanggal_pengadaan, e.kondisi_buku,
            b.id_buku, b.judul_buku,
            EXISTS (
                SELECT 1
                FROM detail_peminjaman d
                LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
                WHERE d.id_eksemplar = e.id_eksemplar
                  AND k.id_pengembalian IS NULL
            ) AS sedang_dipinjam
     FROM eksemplar e
     JOIN buku b ON b.id_buku = e.id_buku
     ORDER BY e.id_eksemplar ASC'
)->fetchAll();

$pageTitle = 'Data Eksemplar';
$activeMenu = 'eksemplar';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1>Data Eksemplar</h1>
        <p>Kelola salinan fisik buku beserta kode inventaris dan kondisinya.</p>
    </div>
    <a class="btn btn-primary" href="eksemplar_form.php">+ Tambah Eksemplar</a>
</div>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Daftar Eksemplar</h2>
            <p>Total <?= count($daftarEksemplar) ?> eksemplar terdaftar.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Eksemplar</th>
                    <th>Kode Inventaris</th>
                    <th>Judul Buku</th>
                    <th>Tanggal Pengadaan</th>
                    <th>Kondisi</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarEksemplar)): ?>
                    <tr class="empty-row">
                        <td colspan="7">Belum ada data eksemplar. Klik tombol <strong>Tambah Eksemplar</strong> untuk mulai mengisi.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarEksemplar as $eksemplar): ?>
                        <?php
                        $dipinjam   = (int) $eksemplar['sedang_dipinjam'] === 1;
                        $rusakBerat = $eksemplar['kondisi_buku'] === 'Rusak Berat';
                        ?>
                        <tr>
                            <td class="mono nowrap"><?= e($eksemplar['id_eksemplar']) ?></td>
                            <td class="mono nowrap"><?= e($eksemplar['kode_inventaris']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($eksemplar['judul_buku']) ?></span>
                                <span class="cell-sub mono"><?= e($eksemplar['id_buku']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(formatTanggal($eksemplar['tanggal_pengadaan'])) ?></td>
                            <td>
                                <span class="badge badge-<?= e(kelasKondisi($eksemplar['kondisi_buku'])) ?>"><?= e($eksemplar['kondisi_buku']) ?></span>
                            </td>
                            <td>
                                <span class="badge-stack">
                                    <?php if ($dipinjam): ?>
                                        <span class="badge badge-info">Sedang Dipinjam</span>
                                    <?php endif; ?>
                                    <?php if ($rusakBerat): ?>
                                        <span class="badge badge-danger">Rusak Berat</span>
                                    <?php endif; ?>
                                    <?php if (!$dipinjam && !$rusakBerat): ?>
                                        <span class="badge badge-success">Tersedia</span>
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="btn btn-secondary btn-sm" href="eksemplar_form.php?id=<?= rawurlencode($eksemplar['id_eksemplar']) ?>">Ubah</a>
                                    <form class="inline-form" method="post" action="eksemplar.php" onsubmit="return confirm('Hapus eksemplar ini?');">
                                        <?= csrfField() ?>
                                        <input type="hidden" name="id_eksemplar" value="<?= e($eksemplar['id_eksemplar']) ?>">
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
