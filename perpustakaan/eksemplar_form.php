<?php
// ============================================================
// Form tambah dan ubah eksemplar
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$daftarBuku = $pdo->query('SELECT id_buku, judul_buku FROM buku ORDER BY judul_buku ASC')->fetchAll();

$id = isPost() ? nilaiPost('id_eksemplar') : nilaiGet('id');
$edit = $id !== '';
$errors = [];

if ($edit) {
    $stmt = $pdo->prepare('SELECT * FROM eksemplar WHERE id_eksemplar = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if (!$data) {
        setFlash('error', 'Data eksemplar tidak ditemukan.');
        redirect('eksemplar.php');
    }
} else {
    $data = [
        'id_eksemplar'      => '',
        'kode_inventaris'   => '',
        'tanggal_pengadaan' => date('Y-m-d'),
        'kondisi_buku'      => 'Baik',
        'id_buku'           => '',
    ];
}

// Eksemplar harus terhubung ke satu buku. Jika belum ada buku, arahkan ke form buku.
if (!$edit && empty($daftarBuku)) {
    setFlash('info', 'Tambahkan data buku terlebih dahulu sebelum membuat eksemplar.');
    redirect('buku_form.php');
}

if (isPost()) {
    cekCsrf();

    $data = [
        'id_eksemplar'      => $id,
        'kode_inventaris'   => nilaiPost('kode_inventaris'),
        'tanggal_pengadaan' => nilaiPost('tanggal_pengadaan'),
        'kondisi_buku'      => nilaiPost('kondisi_buku'),
        'id_buku'           => nilaiPost('id_buku'),
    ];

    // ---- Validasi ----
    if ($data['kode_inventaris'] === '') {
        $errors[] = 'Kode inventaris wajib diisi.';
    } elseif (panjangTeks($data['kode_inventaris']) > 30) {
        $errors[] = 'Kode inventaris maksimal 30 karakter.';
    }

    if (!tanggalValid($data['tanggal_pengadaan'])) {
        $errors[] = 'Tanggal pengadaan wajib diisi dengan tanggal yang valid.';
    }

    if (!in_array($data['kondisi_buku'], pilihanKondisi(), true)) {
        $errors[] = 'Kondisi buku tidak valid. Pilih Baik, Rusak Ringan, atau Rusak Berat.';
    }

    $idBukuValid = array_column($daftarBuku, 'id_buku');
    if ($data['id_buku'] === '' || !in_array($data['id_buku'], $idBukuValid, true)) {
        $errors[] = 'Buku wajib dipilih dari daftar yang tersedia.';
    }

    // ---- Simpan ----
    if (empty($errors)) {
        try {
            if ($edit) {
                $stmt = $pdo->prepare(
                    'UPDATE eksemplar
                     SET kode_inventaris = ?, tanggal_pengadaan = ?, kondisi_buku = ?, id_buku = ?
                     WHERE id_eksemplar = ?'
                );
                $stmt->execute([
                    $data['kode_inventaris'],
                    $data['tanggal_pengadaan'],
                    $data['kondisi_buku'],
                    $data['id_buku'],
                    $id,
                ]);
                setFlash('success', 'Data eksemplar berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $idBaru = generateId($pdo, 'eksemplar');

                $stmt = $pdo->prepare(
                    'INSERT INTO eksemplar (id_eksemplar, kode_inventaris, tanggal_pengadaan, kondisi_buku, id_buku)
                     VALUES (?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $idBaru,
                    $data['kode_inventaris'],
                    $data['tanggal_pengadaan'],
                    $data['kondisi_buku'],
                    $data['id_buku'],
                ]);

                $pdo->commit();
                setFlash('success', 'Eksemplar berhasil ditambahkan dengan ID ' . $idBaru . '.');
            }

            redirect('eksemplar.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = pesanErrorDatabase($e, 'Kode inventaris sudah digunakan oleh eksemplar lain.');
        }
    }
}

$pageTitle = $edit ? 'Ubah Eksemplar' : 'Tambah Eksemplar';
$activeMenu = 'eksemplar';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1><?= $edit ? 'Ubah Data Eksemplar' : 'Tambah Eksemplar' ?></h1>
        <p><?= $edit ? 'Perbarui data salinan fisik buku. ID eksemplar tidak dapat diubah.' : 'Catat salinan fisik buku baru beserta kode inventarisnya.' ?></p>
    </div>
    <a class="btn btn-secondary" href="eksemplar.php">&larr; Kembali</a>
</div>

<?php tampilkanError($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="form-note">
            <?php if ($edit): ?>
                ID Eksemplar: <strong class="mono"><?= e($data['id_eksemplar']) ?></strong>
            <?php else: ?>
                ID eksemplar dibuat otomatis oleh sistem, misalnya <strong class="mono">EKS004</strong>.
            <?php endif; ?>
        </div>

        <form method="post" action="eksemplar_form.php<?= $edit ? '?id=' . rawurlencode($id) : '' ?>" novalidate>
            <?= csrfField() ?>
            <?php if ($edit): ?>
                <input type="hidden" name="id_eksemplar" value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_inventaris">Kode Inventaris <span class="required">*</span></label>
                    <input
                        type="text"
                        id="kode_inventaris"
                        name="kode_inventaris"
                        class="form-control mono"
                        maxlength="30"
                        value="<?= e($data['kode_inventaris']) ?>"
                        placeholder="Contoh: INV-BK001-002"
                        required
                    >
                    <p class="form-hint">Kode unik untuk setiap salinan fisik buku.</p>
                </div>

                <div class="form-group">
                    <label for="id_buku">Judul Buku <span class="required">*</span></label>
                    <select id="id_buku" name="id_buku" class="form-control" required>
                        <option value="">-- Pilih Buku --</option>
                        <?php foreach ($daftarBuku as $buku): ?>
                            <option value="<?= e($buku['id_buku']) ?>"<?= $data['id_buku'] === $buku['id_buku'] ? ' selected' : '' ?>>
                                <?= e($buku['id_buku'] . ' - ' . $buku['judul_buku']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_pengadaan">Tanggal Pengadaan <span class="required">*</span></label>
                    <input
                        type="date"
                        id="tanggal_pengadaan"
                        name="tanggal_pengadaan"
                        class="form-control"
                        value="<?= e($data['tanggal_pengadaan']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="kondisi_buku">Kondisi Buku <span class="required">*</span></label>
                    <select id="kondisi_buku" name="kondisi_buku" class="form-control" required>
                        <?php foreach (pilihanKondisi() as $kondisi): ?>
                            <option value="<?= e($kondisi) ?>"<?= $data['kondisi_buku'] === $kondisi ? ' selected' : '' ?>><?= e($kondisi) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">Eksemplar dengan kondisi <strong>Rusak Berat</strong> tidak dapat dipilih saat peminjaman.</p>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="eksemplar.php">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Eksemplar</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
