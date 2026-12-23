<?php
// ============================================================
// Form tambah dan ubah buku
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$id = isPost() ? nilaiPost('id_buku') : nilaiGet('id');
$edit = $id !== '';
$errors = [];

if ($edit) {
    $stmt = $pdo->prepare('SELECT * FROM buku WHERE id_buku = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if (!$data) {
        setFlash('error', 'Data buku tidak ditemukan.');
        redirect('buku.php');
    }
} else {
    $data = [
        'id_buku'      => '',
        'isbn'         => '',
        'judul_buku'   => '',
        'tahun_terbit' => '',
    ];
}

if (isPost()) {
    cekCsrf();

    $data = [
        'id_buku'      => $id,
        'isbn'         => nilaiPost('isbn'),
        'judul_buku'   => nilaiPost('judul_buku'),
        'tahun_terbit' => nilaiPost('tahun_terbit'),
    ];

    // ---- Validasi ----
    if ($data['isbn'] !== '' && !preg_match('/^\d{13}$/', $data['isbn'])) {
        $errors[] = 'ISBN harus terdiri dari 13 digit angka, atau dikosongkan.';
    }

    if ($data['judul_buku'] === '') {
        $errors[] = 'Judul buku wajib diisi.';
    } elseif (panjangTeks($data['judul_buku']) > 200) {
        $errors[] = 'Judul buku maksimal 200 karakter.';
    }

    if (!preg_match('/^\d{4}$/', (string) $data['tahun_terbit']) || (int) $data['tahun_terbit'] < 1000 || (int) $data['tahun_terbit'] > 2100) {
        $errors[] = 'Tahun terbit wajib diisi dengan angka 4 digit antara 1000 sampai 2100.';
    }

    // ---- Simpan ----
    if (empty($errors)) {
        $isbnSimpan = $data['isbn'] === '' ? null : $data['isbn'];
        $tahunSimpan = (int) $data['tahun_terbit'];

        try {
            if ($edit) {
                $stmt = $pdo->prepare('UPDATE buku SET isbn = ?, judul_buku = ?, tahun_terbit = ? WHERE id_buku = ?');
                $stmt->execute([$isbnSimpan, $data['judul_buku'], $tahunSimpan, $id]);
                setFlash('success', 'Data buku berhasil diperbarui.');
            } else {
                // Transaksi diperlukan karena generateId() memakai FOR UPDATE.
                $pdo->beginTransaction();
                $idBaru = generateId($pdo, 'buku');

                $stmt = $pdo->prepare('INSERT INTO buku (id_buku, isbn, judul_buku, tahun_terbit) VALUES (?, ?, ?, ?)');
                $stmt->execute([$idBaru, $isbnSimpan, $data['judul_buku'], $tahunSimpan]);

                $pdo->commit();
                setFlash('success', 'Buku berhasil ditambahkan dengan ID ' . $idBaru . '.');
            }

            redirect('buku.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = pesanErrorDatabase($e, 'ISBN sudah digunakan oleh buku lain.');
        }
    }
}

$pageTitle = $edit ? 'Ubah Buku' : 'Tambah Buku';
$activeMenu = 'buku';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1><?= $edit ? 'Ubah Data Buku' : 'Tambah Buku' ?></h1>
        <p><?= $edit ? 'Perbarui informasi judul buku. ID buku tidak dapat diubah.' : 'Tambahkan judul buku baru ke dalam koleksi perpustakaan.' ?></p>
    </div>
    <a class="btn btn-secondary" href="buku.php">&larr; Kembali</a>
</div>

<?php tampilkanError($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="form-note">
            <?php if ($edit): ?>
                ID Buku: <strong class="mono"><?= e($data['id_buku']) ?></strong>
            <?php else: ?>
                ID buku dibuat otomatis oleh sistem, misalnya <strong class="mono">BK004</strong>.
            <?php endif; ?>
        </div>

        <form method="post" action="buku_form.php<?= $edit ? '?id=' . rawurlencode($id) : '' ?>" novalidate>
            <?= csrfField() ?>
            <?php if ($edit): ?>
                <input type="hidden" name="id_buku" value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="isbn">ISBN <span class="form-hint">(opsional)</span></label>
                    <input
                        type="text"
                        id="isbn"
                        name="isbn"
                        class="form-control mono"
                        maxlength="13"
                        inputmode="numeric"
                        value="<?= e($data['isbn']) ?>"
                        placeholder="9786020332956"
                    >
                    <p class="form-hint">Isi 13 digit angka. Kosongkan jika buku belum memiliki ISBN.</p>
                </div>

                <div class="form-group">
                    <label for="tahun_terbit">Tahun Terbit <span class="required">*</span></label>
                    <input
                        type="number"
                        id="tahun_terbit"
                        name="tahun_terbit"
                        class="form-control"
                        min="1000"
                        max="2100"
                        value="<?= e($data['tahun_terbit']) ?>"
                        placeholder="2024"
                        required
                    >
                </div>

                <div class="form-group full">
                    <label for="judul_buku">Judul Buku <span class="required">*</span></label>
                    <input
                        type="text"
                        id="judul_buku"
                        name="judul_buku"
                        class="form-control"
                        maxlength="200"
                        value="<?= e($data['judul_buku']) ?>"
                        placeholder="Contoh: Laskar Pelangi"
                        required
                    >
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="buku.php">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Buku</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
