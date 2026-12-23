<?php
// ============================================================
// Form tambah dan ubah petugas
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$id = isPost() ? nilaiPost('id_petugas') : nilaiGet('id');
$edit = $id !== '';
$errors = [];

if ($edit) {
    $stmt = $pdo->prepare('SELECT * FROM petugas WHERE id_petugas = ?');
    $stmt->execute([$id]);
    $data = $stmt->fetch();

    if (!$data) {
        setFlash('error', 'Data petugas tidak ditemukan.');
        redirect('petugas.php');
    }
} else {
    $data = [
        'id_petugas'   => '',
        'nama_petugas' => '',
        'no_telepon'   => '',
    ];
}

if (isPost()) {
    cekCsrf();

    $data = [
        'id_petugas'   => $id,
        'nama_petugas' => nilaiPost('nama_petugas'),
        'no_telepon'   => nilaiPost('no_telepon'),
    ];

    // ---- Validasi ----
    if ($data['nama_petugas'] === '') {
        $errors[] = 'Nama petugas wajib diisi.';
    } elseif (panjangTeks($data['nama_petugas']) > 100) {
        $errors[] = 'Nama petugas maksimal 100 karakter.';
    }

    if (panjangTeks($data['no_telepon']) > 20) {
        $errors[] = 'No. telepon maksimal 20 karakter.';
    }

    // ---- Simpan ----
    if (empty($errors)) {
        $teleponSimpan = $data['no_telepon'] === '' ? null : $data['no_telepon'];

        try {
            if ($edit) {
                $stmt = $pdo->prepare('UPDATE petugas SET nama_petugas = ?, no_telepon = ? WHERE id_petugas = ?');
                $stmt->execute([$data['nama_petugas'], $teleponSimpan, $id]);
                setFlash('success', 'Data petugas berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $idBaru = generateId($pdo, 'petugas');

                $stmt = $pdo->prepare('INSERT INTO petugas (id_petugas, nama_petugas, no_telepon) VALUES (?, ?, ?)');
                $stmt->execute([$idBaru, $data['nama_petugas'], $teleponSimpan]);

                $pdo->commit();
                setFlash('success', 'Petugas berhasil ditambahkan dengan ID ' . $idBaru . '.');
            }

            redirect('petugas.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = 'Data petugas gagal disimpan. Silakan coba lagi.';
        }
    }
}

$pageTitle = $edit ? 'Ubah Petugas' : 'Tambah Petugas';
$activeMenu = 'petugas';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Data Master</p>
        <h1><?= $edit ? 'Ubah Data Petugas' : 'Tambah Petugas' ?></h1>
        <p><?= $edit ? 'Perbarui data petugas. ID petugas tidak dapat diubah.' : 'Tambahkan petugas baru yang akan melayani sirkulasi buku.' ?></p>
    </div>
    <a class="btn btn-secondary" href="petugas.php">&larr; Kembali</a>
</div>

<?php tampilkanError($errors); ?>

<div class="card">
    <div class="card-body">
        <div class="form-note">
            <?php if ($edit): ?>
                ID Petugas: <strong class="mono"><?= e($data['id_petugas']) ?></strong>
            <?php else: ?>
                ID petugas dibuat otomatis oleh sistem, misalnya <strong class="mono">PTG004</strong>.
            <?php endif; ?>
        </div>

        <form method="post" action="petugas_form.php<?= $edit ? '?id=' . rawurlencode($id) : '' ?>" novalidate>
            <?= csrfField() ?>
            <?php if ($edit): ?>
                <input type="hidden" name="id_petugas" value="<?= e($id) ?>">
            <?php endif; ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="nama_petugas">Nama Petugas <span class="required">*</span></label>
                    <input
                        type="text"
                        id="nama_petugas"
                        name="nama_petugas"
                        class="form-control"
                        maxlength="100"
                        value="<?= e($data['nama_petugas']) ?>"
                        placeholder="Contoh: Budi Santoso"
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
                        placeholder="Contoh: 081234567801"
                    >
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="petugas.php">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Petugas</button>
            </div>
        </form>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
