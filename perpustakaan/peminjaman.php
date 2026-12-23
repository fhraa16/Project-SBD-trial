<?php
// ============================================================
// Peminjaman buku:
// - Menampilkan form peminjaman (bisa banyak eksemplar sekaligus)
// - Memproses penyimpanan peminjaman + detail dalam satu transaksi
// - Menampilkan daftar seluruh transaksi peminjaman
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

$errors = [];

// Nilai awal formulir
$form = [
    'id_anggota'          => '',
    'id_petugas'          => '',
    'tanggal_pinjam'      => date('Y-m-d'),
    'tanggal_jatuh_tempo' => date('Y-m-d', strtotime('+7 days')),
    'eksemplar'           => [],
];

// Data untuk pilihan formulir
$anggotaAktif = $pdo->query(
    "SELECT id_anggota, nama_anggota
     FROM anggota
     WHERE status_anggota = 'A'
     ORDER BY nama_anggota ASC"
)->fetchAll();

$daftarPetugas = $pdo->query(
    'SELECT id_petugas, nama_petugas FROM petugas ORDER BY nama_petugas ASC'
)->fetchAll();

// ------------------------------------------------------------
// Proses simpan peminjaman (POST)
// ------------------------------------------------------------
if (isPost()) {
    cekCsrf();

    $form['id_anggota']          = nilaiPost('id_anggota');
    $form['id_petugas']          = nilaiPost('id_petugas');
    $form['tanggal_pinjam']      = nilaiPost('tanggal_pinjam');
    $form['tanggal_jatuh_tempo'] = nilaiPost('tanggal_jatuh_tempo');

    // Ambil eksemplar yang dicentang, bersihkan, lalu hilangkan duplikat.
    $pilihan = $_POST['eksemplar'] ?? [];
    if (!is_array($pilihan)) {
        $pilihan = [];
    }
    $pilihanBersih = [];
    foreach ($pilihan as $nilai) {
        if (is_string($nilai) && trim($nilai) !== '') {
            $pilihanBersih[] = trim($nilai);
        }
    }
    $form['eksemplar'] = array_values(array_unique($pilihanBersih));

    // ---- Validasi dasar ----
    if ($form['id_anggota'] === '') {
        $errors[] = 'Anggota wajib dipilih.';
    }
    if ($form['id_petugas'] === '') {
        $errors[] = 'Petugas wajib dipilih.';
    }

    $tanggalPinjamValid = tanggalValid($form['tanggal_pinjam']);
    $tanggalTempoValid  = tanggalValid($form['tanggal_jatuh_tempo']);

    if (!$tanggalPinjamValid) {
        $errors[] = 'Tanggal pinjam wajib diisi dengan tanggal yang valid.';
    }
    if (!$tanggalTempoValid) {
        $errors[] = 'Tanggal jatuh tempo wajib diisi dengan tanggal yang valid.';
    }
    if ($tanggalPinjamValid && $tanggalTempoValid && $form['tanggal_jatuh_tempo'] <= $form['tanggal_pinjam']) {
        $errors[] = 'Tanggal jatuh tempo harus setelah tanggal pinjam.';
    }

    if (empty($form['eksemplar'])) {
        $errors[] = 'Pilih minimal satu eksemplar yang akan dipinjam.';
    }

    // ---- Simpan ke database ----
    if (empty($errors)) {
        // Urutkan ID eksemplar agar urutan penguncian baris selalu sama.
        sort($form['eksemplar'], SORT_STRING);

        try {
            $pdo->beginTransaction();

            // 1) Pastikan anggota ada dan masih aktif (status A).
            $stmt = $pdo->prepare("SELECT id_anggota FROM anggota WHERE id_anggota = ? AND status_anggota = 'A' FOR UPDATE");
            $stmt->execute([$form['id_anggota']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Anggota yang dipilih tidak ditemukan atau sudah nonaktif.');
            }

            // 2) Pastikan petugas ada.
            $stmt = $pdo->prepare('SELECT id_petugas FROM petugas WHERE id_petugas = ?');
            $stmt->execute([$form['id_petugas']]);
            if (!$stmt->fetch()) {
                throw new RuntimeException('Petugas yang dipilih tidak ditemukan.');
            }

            // 3) Periksa setiap eksemplar: ada, tidak Rusak Berat, dan tidak sedang dipinjam.
            $stmtEksemplar = $pdo->prepare(
                'SELECT id_eksemplar, kode_inventaris, kondisi_buku
                 FROM eksemplar
                 WHERE id_eksemplar = ?
                 FOR UPDATE'
            );
            $stmtSedangDipinjam = $pdo->prepare(
                'SELECT 1
                 FROM detail_peminjaman d
                 LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
                 WHERE d.id_eksemplar = ?
                   AND k.id_pengembalian IS NULL
                 LIMIT 1'
            );

            foreach ($form['eksemplar'] as $idEksemplar) {
                $stmtEksemplar->execute([$idEksemplar]);
                $eksemplar = $stmtEksemplar->fetch();

                if (!$eksemplar) {
                    throw new RuntimeException('Eksemplar ' . $idEksemplar . ' tidak ditemukan.');
                }

                if ($eksemplar['kondisi_buku'] === 'Rusak Berat') {
                    throw new RuntimeException('Eksemplar ' . $eksemplar['kode_inventaris'] . ' kondisinya Rusak Berat dan tidak dapat dipinjam.');
                }

                $stmtSedangDipinjam->execute([$idEksemplar]);
                $masihDipinjam = $stmtSedangDipinjam->fetchColumn();
                $stmtSedangDipinjam->closeCursor();

                if ($masihDipinjam !== false) {
                    throw new RuntimeException('Eksemplar ' . $eksemplar['kode_inventaris'] . ' sedang dipinjam dan tidak dapat dipilih lagi.');
                }
            }

            // 4) Buat ID peminjaman otomatis, lalu simpan transaksi induk.
            $idPeminjaman = generateId($pdo, 'peminjaman');

            $stmt = $pdo->prepare(
                'INSERT INTO peminjaman (id_peminjaman, tanggal_pinjam, id_anggota, id_petugas)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $idPeminjaman,
                $form['tanggal_pinjam'],
                $form['id_anggota'],
                $form['id_petugas'],
            ]);

            // 5) Simpan satu baris detail untuk setiap eksemplar yang dipinjam.
            $stmtDetail = $pdo->prepare(
                'INSERT INTO detail_peminjaman (id_detail, tanggal_jatuh_tempo, id_peminjaman, id_eksemplar)
                 VALUES (?, ?, ?, ?)'
            );

            foreach ($form['eksemplar'] as $idEksemplar) {
                $idDetail = generateId($pdo, 'detail_peminjaman');
                $stmtDetail->execute([
                    $idDetail,
                    $form['tanggal_jatuh_tempo'],
                    $idPeminjaman,
                    $idEksemplar,
                ]);
            }

            $pdo->commit();

            setFlash('success', 'Peminjaman ' . $idPeminjaman . ' berhasil disimpan untuk ' . count($form['eksemplar']) . ' eksemplar.');
            redirect('peminjaman.php');
        } catch (RuntimeException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = pesanErrorDatabase($e, 'Peminjaman gagal disimpan karena data bentrok. Silakan coba lagi.');
        }
    }
}

// ------------------------------------------------------------
// Data untuk tampilan (diambil setelah POST agar selalu terbaru)
// ------------------------------------------------------------

// Eksemplar yang boleh dipilih: bukan Rusak Berat dan tidak sedang dipinjam.
$eksemplarTersedia = $pdo->query(
    "SELECT e.id_eksemplar, e.kode_inventaris, e.kondisi_buku, b.judul_buku, b.tahun_terbit
     FROM eksemplar e
     JOIN buku b ON b.id_buku = e.id_buku
     WHERE e.kondisi_buku <> 'Rusak Berat'
       AND NOT EXISTS (
           SELECT 1
           FROM detail_peminjaman d
           LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
           WHERE d.id_eksemplar = e.id_eksemplar
             AND k.id_pengembalian IS NULL
       )
     ORDER BY b.judul_buku ASC, e.kode_inventaris ASC"
)->fetchAll();

$daftarPeminjaman = $pdo->query(
    'SELECT d.id_detail, d.tanggal_jatuh_tempo, p.id_peminjaman, p.tanggal_pinjam,
            a.nama_anggota, pt.nama_petugas, b.judul_buku, e.kode_inventaris,
            k.tanggal_kembali
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN petugas pt ON pt.id_petugas = p.id_petugas
     JOIN eksemplar e ON e.id_eksemplar = d.id_eksemplar
     JOIN buku b ON b.id_buku = e.id_buku
     LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
     ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC, d.id_detail ASC'
)->fetchAll();

// Apakah formulir bisa dipakai?
$alasanTidakBisa = [];
if (empty($anggotaAktif)) {
    $alasanTidakBisa[] = 'Belum ada anggota aktif. Tambahkan anggota atau ubah status anggota menjadi Aktif.';
}
if (empty($daftarPetugas)) {
    $alasanTidakBisa[] = 'Belum ada data petugas. Tambahkan petugas terlebih dahulu.';
}
if (empty($eksemplarTersedia)) {
    $alasanTidakBisa[] = 'Tidak ada eksemplar yang tersedia. Eksemplar yang sedang dipinjam atau Rusak Berat tidak dapat dipilih.';
}
$bisaMeminjam = empty($alasanTidakBisa);

$pageTitle = 'Peminjaman';
$activeMenu = 'peminjaman';
require __DIR__ . '/partials/header.php';
?>

<div class="page-head">
    <div>
        <p class="eyebrow">Sirkulasi</p>
        <h1>Peminjaman Buku</h1>
        <p>Catat peminjaman untuk anggota aktif. Satu transaksi dapat memuat beberapa eksemplar sekaligus.</p>
    </div>
    <a class="btn btn-secondary" href="#daftar-peminjaman">Lihat Daftar Peminjaman</a>
</div>

<?php tampilkanError($errors); ?>

<?php if (!$bisaMeminjam): ?>
    <div class="alert alert-info">
        <div>
            <strong>Formulir peminjaman belum dapat digunakan:</strong>
            <ul>
                <?php foreach ($alasanTidakBisa as $alasan): ?>
                    <li><?= e($alasan) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
<?php endif; ?>

<div class="card" id="form-peminjaman">
    <div class="card-header">
        <div>
            <h2>Formulir Peminjaman</h2>
            <p>ID peminjaman dan ID detail dibuat otomatis oleh sistem.</p>
        </div>
    </div>

    <div class="card-body">
        <form method="post" action="peminjaman.php" novalidate>
            <?= csrfField() ?>

            <div class="form-grid">
                <div class="form-group">
                    <label for="id_anggota">Anggota <span class="required">*</span></label>
                    <select id="id_anggota" name="id_anggota" class="form-control"<?= $bisaMeminjam ? '' : ' disabled' ?> required>
                        <option value="">-- Pilih Anggota Aktif --</option>
                        <?php foreach ($anggotaAktif as $anggota): ?>
                            <option value="<?= e($anggota['id_anggota']) ?>"<?= $form['id_anggota'] === $anggota['id_anggota'] ? ' selected' : '' ?>>
                                <?= e($anggota['id_anggota'] . ' - ' . $anggota['nama_anggota']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <p class="form-hint">Hanya anggota berstatus aktif (A) yang muncul di daftar ini.</p>
                </div>

                <div class="form-group">
                    <label for="id_petugas">Petugas yang Melayani <span class="required">*</span></label>
                    <select id="id_petugas" name="id_petugas" class="form-control"<?= $bisaMeminjam ? '' : ' disabled' ?> required>
                        <option value="">-- Pilih Petugas --</option>
                        <?php foreach ($daftarPetugas as $petugas): ?>
                            <option value="<?= e($petugas['id_petugas']) ?>"<?= $form['id_petugas'] === $petugas['id_petugas'] ? ' selected' : '' ?>>
                                <?= e($petugas['id_petugas'] . ' - ' . $petugas['nama_petugas']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Pinjam <span class="required">*</span></label>
                    <input
                        type="date"
                        id="tanggal_pinjam"
                        name="tanggal_pinjam"
                        class="form-control"
                        value="<?= e($form['tanggal_pinjam']) ?>"
                        <?= $bisaMeminjam ? '' : ' disabled' ?>
                        required
                    >
                </div>

                <div class="form-group">
                    <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo <span class="required">*</span></label>
                    <input
                        type="date"
                        id="tanggal_jatuh_tempo"
                        name="tanggal_jatuh_tempo"
                        class="form-control"
                        value="<?= e($form['tanggal_jatuh_tempo']) ?>"
                        <?= $bisaMeminjam ? '' : ' disabled' ?>
                        required
                    >
                    <p class="form-hint">Harus setelah tanggal pinjam. Semua eksemplar memakai jatuh tempo yang sama.</p>
                </div>

                <div class="form-group full">
                    <span class="field-label">Pilih Eksemplar <span class="required">*</span></span>

                    <?php if (empty($eksemplarTersedia)): ?>
                        <p class="form-hint">Tidak ada eksemplar yang dapat dipinjam saat ini.</p>
                    <?php else: ?>
                        <div class="pick-list">
                            <?php foreach ($eksemplarTersedia as $eksemplar): ?>
                                <?php $dicentang = in_array($eksemplar['id_eksemplar'], $form['eksemplar'], true); ?>
                                <label class="pick-item" for="eks-<?= e($eksemplar['id_eksemplar']) ?>">
                                    <input
                                        type="checkbox"
                                        id="eks-<?= e($eksemplar['id_eksemplar']) ?>"
                                        name="eksemplar[]"
                                        value="<?= e($eksemplar['id_eksemplar']) ?>"
                                        <?= $dicentang ? 'checked' : '' ?>
                                    >
                                    <span class="pick-info">
                                        <strong><?= e($eksemplar['judul_buku']) ?> <span class="form-hint">(<?= e($eksemplar['tahun_terbit']) ?>)</span></strong>
                                        <small>
                                            <span class="mono"><?= e($eksemplar['id_eksemplar']) ?></span>
                                            &middot; <?= e($eksemplar['kode_inventaris']) ?>
                                            &middot; Kondisi: <?= e($eksemplar['kondisi_buku']) ?>
                                        </small>
                                    </span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                        <p class="form-hint">Centang satu atau beberapa eksemplar. Eksemplar yang sedang dipinjam atau berkondisi Rusak Berat tidak ditampilkan.</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="form-actions">
                <a class="btn btn-secondary" href="peminjaman.php">Muat Ulang</a>
                <button type="submit" class="btn btn-primary"<?= $bisaMeminjam ? '' : ' disabled' ?>>Simpan Peminjaman</button>
            </div>
        </form>
    </div>
</div>

<div class="card" id="daftar-peminjaman">
    <div class="card-header">
        <div>
            <h2>Daftar Peminjaman</h2>
            <p>Setiap baris mewakili satu eksemplar yang dipinjam dalam transaksi.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Transaksi</th>
                    <th>Tanggal Pinjam</th>
                    <th>Anggota</th>
                    <th>Petugas</th>
                    <th>Buku</th>
                    <th>Jatuh Tempo</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarPeminjaman)): ?>
                    <tr class="empty-row">
                        <td colspan="7">Belum ada transaksi peminjaman.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarPeminjaman as $pinjam): ?>
                        <?php $status = statusPeminjaman($pinjam); ?>
                        <tr>
                            <td>
                                <span class="cell-title mono"><?= e($pinjam['id_peminjaman']) ?></span>
                                <span class="cell-sub mono"><?= e($pinjam['id_detail']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(formatTanggal($pinjam['tanggal_pinjam'])) ?></td>
                            <td><?= e($pinjam['nama_anggota']) ?></td>
                            <td><?= e($pinjam['nama_petugas']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($pinjam['judul_buku']) ?></span>
                                <span class="cell-sub mono"><?= e($pinjam['kode_inventaris']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(formatTanggal($pinjam['tanggal_jatuh_tempo'])) ?></td>
                            <td><span class="badge badge-<?= e($status['kelas']) ?>"><?= e($status['label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
