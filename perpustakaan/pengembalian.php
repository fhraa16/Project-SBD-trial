<?php
// ============================================================
// Pengembalian buku:
// - Menampilkan form pengembalian
// - Memproses simpan pengembalian + update kondisi eksemplar
//   dalam satu transaksi
// - Menampilkan daftar buku yang belum kembali dan riwayat
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$errors = [];

$form = [
    'id_detail'       => isPost() ? '' : nilaiGet('detail'),
    'tanggal_kembali' => date('Y-m-d'),
    'kondisi_kembali' => 'Baik',
    'id_petugas'      => '',
];

// ------------------------------------------------------------
// Proses simpan pengembalian (POST)
// ------------------------------------------------------------
if (isPost()) {
    cekCsrf();

    $form['id_detail']       = nilaiPost('id_detail');
    $form['tanggal_kembali'] = nilaiPost('tanggal_kembali');
    $form['kondisi_kembali'] = nilaiPost('kondisi_kembali');
    $form['id_petugas']      = nilaiPost('id_petugas');

    // ---- Validasi dasar ----
    if ($form['id_detail'] === '') {
        $errors[] = 'Pilih detail peminjaman yang akan dikembalikan.';
    }
    if (!tanggalValid($form['tanggal_kembali'])) {
        $errors[] = 'Tanggal kembali wajib diisi dengan tanggal yang valid.';
    }
    if (!in_array($form['kondisi_kembali'], pilihanKondisi(), true)) {
        $errors[] = 'Kondisi kembali tidak valid. Pilih Baik, Rusak Ringan, atau Rusak Berat.';
    }
    if ($form['id_petugas'] === '') {
        $errors[] = 'Petugas penerima wajib dipilih.';
    }

    // ---- Simpan ke database ----
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // 1) Kunci baris detail peminjaman beserta tanggal pinjamnya.
            $stmt = $pdo->prepare(
                'SELECT d.id_detail, d.id_eksemplar, d.tanggal_jatuh_tempo, p.tanggal_pinjam
                 FROM detail_peminjaman d
                 JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
                 WHERE d.id_detail = ?
                 FOR UPDATE'
            );
            $stmt->execute([$form['id_detail']]);
            $detail = $stmt->fetch();

            if (!$detail) {
                throw new RuntimeException('Detail peminjaman tidak ditemukan.');
            }

            // 2) Pastikan detail ini belum pernah dikembalikan.
            $stmt = $pdo->prepare('SELECT id_pengembalian FROM pengembalian WHERE id_detail = ? FOR UPDATE');
            $stmt->execute([$form['id_detail']]);
            $sudahKembali = $stmt->fetch();

            if ($sudahKembali) {
                throw new RuntimeException('Buku untuk detail peminjaman ' . $form['id_detail'] . ' sudah dikembalikan.');
            }

            // 3) Tanggal kembali tidak boleh sebelum tanggal pinjam.
            if ($form['tanggal_kembali'] < $detail['tanggal_pinjam']) {
                throw new RuntimeException('Tanggal kembali tidak boleh sebelum tanggal pinjam (' . formatTanggal($detail['tanggal_pinjam']) . ').');
            }

            // 4) Pastikan petugas ada.
            $stmt = $pdo->prepare('SELECT id_petugas FROM petugas WHERE id_petugas = ?');
            $stmt->execute([$form['id_petugas']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Petugas yang dipilih tidak ditemukan.');
            }

            // 5) Simpan data pengembalian dengan ID otomatis.
            $idPengembalian = generateId($pdo, 'pengembalian');

            $stmt = $pdo->prepare(
                'INSERT INTO pengembalian (id_pengembalian, tanggal_kembali, kondisi_kembali, id_detail, id_petugas)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                $idPengembalian,
                $form['tanggal_kembali'],
                $form['kondisi_kembali'],
                $form['id_detail'],
                $form['id_petugas'],
            ]);

            // 6) Perbarui kondisi eksemplar sesuai kondisi saat dikembalikan.
            //    Eksemplar pasti ada karena id_eksemplar berasal dari detail yang sudah dicek.
            //    rowCount() tidak dipakai di sini: MySQL mengembalikan 0 bila kondisi baru
            //    sama dengan kondisi lama (misalnya Baik -> Baik).
            $stmt = $pdo->prepare('UPDATE eksemplar SET kondisi_buku = ? WHERE id_eksemplar = ?');
            $stmt->execute([$form['kondisi_kembali'], $detail['id_eksemplar']]);

            $pdo->commit();

            setFlash('success', 'Pengembalian ' . $idPengembalian . ' berhasil disimpan. Kondisi eksemplar sudah diperbarui menjadi ' . $form['kondisi_kembali'] . '.');
            redirect('pengembalian.php');
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = pesanErrorDatabase($e, 'Pengembalian gagal disimpan karena data bentrok. Silakan coba lagi.');
        }
    }
}

// ------------------------------------------------------------
// Data untuk tampilan (diambil setelah POST agar selalu terbaru)
// ------------------------------------------------------------
$daftarPetugas = $pdo->query(
    'SELECT id_petugas, nama_petugas FROM petugas ORDER BY nama_petugas ASC'
)->fetchAll();

// Detail peminjaman yang belum memiliki data pengembalian.
$belumKembali = $pdo->query(
    'SELECT d.id_detail, d.tanggal_jatuh_tempo, p.id_peminjaman, p.tanggal_pinjam,
            a.nama_anggota, e.id_eksemplar, e.kode_inventaris, b.judul_buku
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN eksemplar e ON e.id_eksemplar = d.id_eksemplar
     JOIN buku b ON b.id_buku = e.id_buku
     LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
     WHERE k.id_pengembalian IS NULL
     ORDER BY d.tanggal_jatuh_tempo ASC, d.id_detail ASC'
)->fetchAll();

// Jika membuka ?detail=... tetapi datanya sudah kembali / tidak ada.
if (!isPost() && $form['id_detail'] !== '') {
    $idDetailAda = array_column($belumKembali, 'id_detail');
    if (!in_array($form['id_detail'], $idDetailAda, true)) {
        $form['id_detail'] = '';
        setFlash('info', 'Data peminjaman yang dipilih tidak ditemukan atau sudah dikembalikan.');
    }
}

// Riwayat pengembalian.
$riwayatPengembalian = $pdo->query(
    'SELECT k.id_pengembalian, k.tanggal_kembali, k.kondisi_kembali,
            k.id_detail, p.id_peminjaman, a.nama_anggota, b.judul_buku,
            e.kode_inventaris, pt.nama_petugas
     FROM pengembalian k
     JOIN detail_peminjaman d ON d.id_detail = k.id_detail
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN eksemplar e ON e.id_eksemplar = d.id_eksemplar
     JOIN buku b ON b.id_buku = e.id_buku
     JOIN petugas pt ON pt.id_petugas = k.id_petugas
     ORDER BY k.tanggal_kembali DESC, k.id_pengembalian DESC'
)->fetchAll();

$bisaKembalikan = !empty($belumKembali) && !empty($daftarPetugas);

$pageTitle = 'Pengembalian';
$activeMenu = 'pengembalian';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Sirkulasi</p>
        <h1>Pengembalian Buku</h1>
        <p>Catat pengembalian buku, lalu kondisi eksemplar diperbarui otomatis sesuai kondisi saat dikembalikan.</p>
    </div>
    <a class="btn btn-secondary" href="#riwayat-pengembalian">Lihat Riwayat</a>
</div>

<?php tampilkanError($errors); ?>

<?php if (empty($belumKembali)): ?>
    <div class="alert alert-success">Tidak ada buku yang sedang dipinjam. Semua peminjaman sudah dikembalikan.</div>
<?php elseif (empty($daftarPetugas)): ?>
    <div class="alert alert-info">Formulir pengembalian belum dapat digunakan karena belum ada data petugas.</div>
<?php else: ?>
    <div class="card" id="form-pengembalian">
        <div class="card-header">
            <div>
                <h2>Formulir Pengembalian</h2>
                <p>ID pengembalian dibuat otomatis oleh sistem, misalnya KMB004.</p>
            </div>
        </div>

        <div class="card-body">
            <div class="form-note">
                Kondisi eksemplar akan diperbarui mengikuti pilihan <strong>Kondisi Buku Saat Dikembalikan</strong>.
            </div>

            <form method="post" action="pengembalian.php" novalidate>
                <?= csrfField() ?>

                <div class="form-grid">
                    <div class="form-group full">
                        <label for="id_detail">Detail Peminjaman yang Dikembalikan <span class="required">*</span></label>
                        <select id="id_detail" name="id_detail" class="form-control"<?= $bisaKembalikan ? '' : ' disabled' ?> required>
                            <option value="">-- Pilih Buku yang Dikembalikan --</option>
                            <?php foreach ($belumKembali as $item): ?>
                                <option value="<?= e($item['id_detail']) ?>"<?= $form['id_detail'] === $item['id_detail'] ? ' selected' : '' ?>>
                                    <?= e($item['id_detail'] . ' - ' . $item['nama_anggota'] . ' - ' . $item['judul_buku'] . ' (' . $item['kode_inventaris'] . ') - jatuh tempo ' . formatTanggal($item['tanggal_jatuh_tempo'])) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">Pilih transaksi dari daftar, atau klik tombol <strong>Kembalikan</strong> pada tabel di bawah.</p>
                    </div>

                    <div class="form-group">
                        <label for="tanggal_kembali">Tanggal Kembali <span class="required">*</span></label>
                        <input
                            type="date"
                            id="tanggal_kembali"
                            name="tanggal_kembali"
                            class="form-control"
                            value="<?= e($form['tanggal_kembali']) ?>"
                            <?= $bisaKembalikan ? '' : ' disabled' ?>
                            required
                        >
                        <p class="form-hint">Tidak boleh sebelum tanggal pinjam.</p>
                    </div>

                    <div class="form-group">
                        <label for="kondisi_kembali">Kondisi Buku Saat Dikembalikan <span class="required">*</span></label>
                        <select id="kondisi_kembali" name="kondisi_kembali" class="form-control"<?= $bisaKembalikan ? '' : ' disabled' ?> required>
                            <?php foreach (pilihanKondisi() as $kondisi): ?>
                                <option value="<?= e($kondisi) ?>"<?= $form['kondisi_kembali'] === $kondisi ? ' selected' : '' ?>><?= e($kondisi) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <p class="form-hint">Pilih <strong>Rusak Berat</strong> jika buku tidak layak dipinjam lagi.</p>
                    </div>

                    <div class="form-group full">
                        <label for="id_petugas">Petugas Penerima <span class="required">*</span></label>
                        <select id="id_petugas" name="id_petugas" class="form-control"<?= $bisaKembalikan ? '' : ' disabled' ?> required>
                            <option value="">-- Pilih Petugas --</option>
                            <?php foreach ($daftarPetugas as $petugas): ?>
                                <option value="<?= e($petugas['id_petugas']) ?>"<?= $form['id_petugas'] === $petugas['id_petugas'] ? ' selected' : '' ?>>
                                    <?= e($petugas['id_petugas'] . ' - ' . $petugas['nama_petugas']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <a class="btn btn-secondary" href="pengembalian.php">Muat Ulang</a>
                    <button type="submit" class="btn btn-primary"<?= $bisaKembalikan ? '' : ' disabled' ?>>Simpan Pengembalian</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<div class="card" id="belum-kembali">
    <div class="card-header">
        <div>
            <h2>Buku Belum Dikembalikan</h2>
            <p><?= count($belumKembali) ?> eksemplar masih dalam peminjaman.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Detail</th>
                    <th>Transaksi</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($belumKembali)): ?>
                    <tr class="empty-row">
                        <td colspan="8">Tidak ada buku yang sedang dipinjam.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($belumKembali as $item): ?>
                        <?php $status = statusPeminjaman($item); ?>
                        <tr>
                            <td class="mono nowrap"><?= e($item['id_detail']) ?></td>
                            <td class="mono nowrap"><?= e($item['id_peminjaman']) ?></td>
                            <td><?= e($item['nama_anggota']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($item['judul_buku']) ?></span>
                                <span class="cell-sub mono"><?= e($item['kode_inventaris']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(formatTanggal($item['tanggal_pinjam'])) ?></td>
                            <td class="nowrap"><?= e(formatTanggal($item['tanggal_jatuh_tempo'])) ?></td>
                            <td><span class="badge badge-<?= e($status['kelas']) ?>"><?= e($status['label']) ?></span></td>
                            <td>
                                <a class="btn btn-primary btn-sm" href="pengembalian.php?detail=<?= rawurlencode($item['id_detail']) ?>#form-pengembalian">Kembalikan</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="card" id="riwayat-pengembalian">
    <div class="card-header">
        <div>
            <h2>Riwayat Pengembalian</h2>
            <p>Total <?= count($riwayatPengembalian) ?> transaksi pengembalian tercatat.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>ID Kembali</th>
                    <th>Tanggal Kembali</th>
                    <th>Transaksi</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Kondisi Kembali</th>
                    <th>Petugas</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayatPengembalian)): ?>
                    <tr class="empty-row">
                        <td colspan="7">Belum ada transaksi pengembalian.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayatPengembalian as $kembali): ?>
                        <tr>
                            <td class="mono nowrap"><?= e($kembali['id_pengembalian']) ?></td>
                            <td class="nowrap"><?= e(formatTanggal($kembali['tanggal_kembali'])) ?></td>
                            <td>
                                <span class="cell-title mono"><?= e($kembali['id_peminjaman']) ?></span>
                                <span class="cell-sub mono"><?= e($kembali['id_detail']) ?></span>
                            </td>
                            <td><?= e($kembali['nama_anggota']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($kembali['judul_buku']) ?></span>
                                <span class="cell-sub mono"><?= e($kembali['kode_inventaris']) ?></span>
                            </td>
                            <td><span class="badge badge-<?= e(kelasKondisi($kembali['kondisi_kembali'])) ?>"><?= e($kembali['kondisi_kembali']) ?></span></td>
                            <td><?= e($kembali['nama_petugas']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
