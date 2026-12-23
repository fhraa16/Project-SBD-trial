<?php
// ============================================================
// Form tambah dan ubah anggota
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$id = isPost() ? nilaiPost('id_anggota') : nilaiGet('id');
$edit = $id !== '';
$errors = [];

if ($edit) {
    $stmt = $pdo->prepare('SELECT * FROM anggota WHERE id_anggota = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if (!$data) {
        setFlash('error', 'Data anggota tidak ditemukan.');
        redirect('anggota.php');
    }
} else {
    $data = [
        'id_anggota'     => '',
        'nama_anggota'   => '',
        'alamat'         => '',
        'no_telepon'     => '',
        'tanggal_daftar' => date('Y-m-d'),
        'status_anggota' => 'A',
    ];
}

if (isPost()) {
    cekCsrf();

    $data = [
        'id_anggota'     => $id,
        'nama_anggota'   => nilaiPost('nama_anggota'),
        'alamat'         => nilaiPost('alamat'),
        'no_telepon'     => nilaiPost('no_telepon'),
        'tanggal_daftar' => nilaiPost('tanggal_daftar'),
        'status_anggota' => nilaiPost('status_anggota'),
    ];

    // ---- Validasi ----
    if ($data['nama_anggota'] === '') {
        $errors[] = 'Nama anggota wajib diisi.';
    } elseif (panjangTeks($data['nama_anggota']) > 100) {
        $errors[] = 'Nama anggota maksimal 100 karakter.';
    }

    if (panjangTeks($data['alamat']) > 200) {
        $errors[] = 'Alamat maksimal 200 karakter.';
    }

    if (panjangTeks($data['no_telepon']) > 20) {
        $errors[] = 'No. telepon maksimal 20 karakter.';
    }

    if (!tanggalValid($data['tanggal_daftar'])) {
        $errors[] = 'Tanggal daftar wajib diisi dengan tanggal yang valid.';
    }

    if (!in_array($data['status_anggota'], ['A', 'N'], true)) {
        $errors[] = 'Status anggota tidak valid. Pilih Aktif (A) atau Nonaktif (N).';
    }

    // ---- Simpan ----
    if (empty($errors)) {
        $alamatSimpan = $data['alamat'] === '' ? null : $data['alamat'];
        $teleponSimpan = $data['no_telepon'] === '' ? null : $data['no_telepon'];

        try {
            if ($edit) {
                $stmt = $pdo->prepare(
                    'UPDATE anggota
                     SET nama_anggota = ?, alamat = ?, no_telepon = ?, tanggal_daftar = ?, status_anggota = ?
                     WHERE id_anggota = ?'
                );
                $stmt->execute([
                    $data['nama_anggota'],
                    $alamatSimpan,
                    $teleponSimpan,
                    $data['tanggal_daftar'],
                    $data['status_anggota'],
                    $id,
                ]);
                setFlash('success', 'Data anggota berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $idBaru = generateId($pdo, 'anggota');

                $stmt = $pdo->prepare(
                    'INSERT INTO anggota (id_anggota, nama_anggota, alamat, no_telepon, tanggal_daftar, status_anggota)
                     VALUES (?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $idBaru,
                    $data['nama_anggota'],
                    $alamatSimpan,
                    $teleponSimpan,
                    $data['tanggal_daftar'],
                    $data['status_anggota'],
                ]);

                $pdo->commit();
                setFlash('success', 'Anggota berhasil ditambahkan dengan ID ' . $idBaru . '.');
            }

            redirect('anggota.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Data anggota gagal disimpan. Silakan coba lagi.';
        }
    }
}

$pageTitle = $edit ? 'Ubah Anggota' : 'Tambah Anggota';
$activeMenu = 'anggota';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1><?= $edit ? 'Ubah Data Anggota' : 'Tambah Anggota' ?></h1>
        <p><?= $edit ? 'Perbarui data anggota. ID anggota tidak dapat diubah.' : 'Daftarkan anggota baru perpustakaan.' ?></p>
    </div>
    <a class="btn btn-secondary" href="anggota.php">&larr; Kembali</a>
</div>

<?php tampilkanError($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="form-note">
            <?php if ($edit): ?>
                ID Anggota: <strong class="mono"><?= e($data['id_anggota']) ?></strong>
            <?php else: ?>
                ID anggota dibuat otomatis oleh sistem, misalnya <strong class="mono">AGT004</strong>.
            <?php endif; ?>
        </div>

        <form method="post" action="anggota_form.php<?= $edit ? '?id=' . rawurlencode($id) : '' ?>" novalidate>
            <?= csrfField() ?>
            <?php if ($edit): ?>
                <input type="hidden" name="id_anggota" value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group full">
                    <label for="nama_anggota">Nama Anggota <span class="required">*</span></label>
                    <input
                        type="text"
                        id="nama_anggota"
                        name="nama_anggota"
                        class="form-control"
                        maxlength="100"
                        value="<?= e($data['nama_anggota']) ?>"
                        placeholder="Contoh: Dewi Lestari"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="no_telepon">No. Telepon</label>
                    <input
                        type="tel"
                        id="no_telepon"
                        name="no_telepon"
                        class="form-control"
                        maxlength="20"
                        value="<?= e($data['no_telepon']) ?>"
                        placeholder="Contoh: 082111222301"
                    >
                </div>

                <div class="form-group">
                    <label for="tanggal_daftar">Tanggal Daftar <span class="required">*</span></label>
                    <input
                        type="date"
                        id="tanggal_daftar"
                        name="tanggal_daftar"
                        class="form-control"
                        value="<?= e($data['tanggal_daftar']) ?>"
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="status_anggota">Status Anggota <span class="required">*</span></label>
                    <select id="status_anggota" name="status_anggota" class="form-control" required>
                        <option value="A"<?= $data['status_anggota'] === 'A' ? ' selected' : '' ?>>Aktif (A)</option>
                        <option value="N"<?= $data['status_anggota'] === 'N' ? ' selected' : '' ?>>Nonaktif (N)</option>
                    </select>
                    <p class="form-hint">Hanya anggota aktif (A) yang dapat meminjam buku.</p>
                </div>

                <div class="form-group full">
                    <label for="alamat">Alamat</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        class="form-control"
                        maxlength="200"
                        placeholder="Contoh: Jl. Kartini No. 12 Bandar Lampung"
                    ><?= e($data['alamat']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="anggota.php">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Anggota</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
