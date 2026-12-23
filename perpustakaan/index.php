<?php
// ============================================================
// Beranda: ringkasan data + riwayat transaksi peminjaman
// ============================================================
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/auth.php';
wajibLogin();

// ---- Angka ringkasan ----
$totalJudul = (int) $pdo->query('SELECT COUNT(*) FROM buku')->fetchColumn();
$totalEksemplar = (int) $pdo->query('SELECT COUNT(*) FROM eksemplar')->fetchColumn();
$anggotaAktif = (int) $pdo->query("SELECT COUNT(*) FROM anggota WHERE status_anggota = 'A'")->fetchColumn();
$sedangDipinjam = (int) $pdo->query(
    'SELECT COUNT(*)
     FROM detail_peminjaman d
     LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
     WHERE k.id_pengembalian IS NULL'
)->fetchColumn();

// ---- Riwayat transaksi (satu baris = satu eksemplar yang dipinjam) ----
$riwayat = $pdo->query(
    'SELECT d.id_detail, d.tanggal_jatuh_tempo, p.id_peminjaman, p.tanggal_pinjam,
            a.nama_anggota, b.judul_buku, e.kode_inventaris,
            k.tanggal_kembali, k.kondisi_kembali
     FROM detail_peminjaman d
     JOIN peminjaman p ON p.id_peminjaman = d.id_peminjaman
     JOIN anggota a ON a.id_anggota = p.id_anggota
     JOIN eksemplar e ON e.id_eksemplar = d.id_eksemplar
     JOIN buku b ON b.id_buku = e.id_buku
     LEFT JOIN pengembalian k ON k.id_detail = d.id_detail
     ORDER BY p.tanggal_pinjam DESC, p.id_peminjaman DESC, d.id_detail ASC'
)->fetchAll();

$pageTitle = 'Beranda';
$activeMenu = 'beranda';
require __DIR__ . '/partials/header.php';
?>

<section class="hero">
    <div>
        <p class="eyebrow">Sistem Informasi Perpustakaan</p>
        <h1>Selamat datang di Perpustakaan</h1>
        <p>Kelola koleksi buku, anggota, peminjaman, dan pengembalian dalam satu tempat yang rapi dan mudah dipakai.</p>
        <p class="hero-date"><?= e(formatTanggal(date('Y-m-d'), true)) ?></p>
    </div>
    <div class="hero-actions">
        <a class="btn btn-light" href="peminjaman.php">Catat Peminjaman</a>
        <a class="btn btn-ghost" href="pengembalian.php">Catat Pengembalian</a>
    </div>
</section>

<section class="stats" aria-label="Ringkasan perpustakaan">
    <div class="stat">
        <div class="stat-icon blue" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/>
                <path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5z"/>
                <path d="M8 7h8M8 11h5"/>
            </svg>
        </div>
        <div class="stat-label">Judul Buku</div>
        <div class="stat-value"><?= e($totalJudul) ?></div>
        <div class="stat-desc">Judul buku yang terdaftar</div>
    </div>

    <div class="stat">
        <div class="stat-icon sky" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <rect x="8" y="8" width="12" height="13" rx="2"/>
                <path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/>
                <path d="M11 12h6M11 16h4"/>
            </svg>
        </div>
        <div class="stat-label">Eksemplar</div>
        <div class="stat-value"><?= e($totalEksemplar) ?></div>
        <div class="stat-desc">Total salinan fisik buku</div>
    </div>

    <div class="stat">
        <div class="stat-icon ice" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="9" cy="8" r="3.2"/>
                <path d="M2.8 20a6.2 6.2 0 0 1 12.4 0"/>
                <path d="M16 5.2a3.2 3.2 0 0 1 0 5.6"/>
                <path d="M17.5 14.3A6.2 6.2 0 0 1 21.2 20"/>
            </svg>
        </div>
        <div class="stat-label">Anggota Aktif</div>
        <div class="stat-value"><?= e($anggotaAktif) ?></div>
        <div class="stat-desc">Anggota berstatus aktif (A)</div>
    </div>

    <div class="stat">
        <div class="stat-icon deep" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M4 8h14"/><path d="m15 5 3 3-3 3"/>
                <path d="M20 16H6"/><path d="m9 13-3 3 3 3"/>
            </svg>
        </div>
        <div class="stat-label">Buku Sedang Dipinjam</div>
        <div class="stat-value"><?= e($sedangDipinjam) ?></div>
        <div class="stat-desc">Eksemplar yang belum dikembalikan</div>
    </div>
</section>

<div class="card">
    <div class="card-header">
        <div>
            <h2>Riwayat Transaksi</h2>
            <p>Status muncul otomatis: <strong>Dipinjam</strong>, <strong>Terlambat</strong>, atau <strong>Sudah Kembali</strong>.</p>
        </div>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Transaksi</th>
                    <th>Anggota</th>
                    <th>Buku</th>
                    <th>Tanggal Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Tanggal Kembali</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($riwayat)): ?>
                    <tr class="empty-row">
                        <td colspan="7">Belum ada transaksi peminjaman. Mulai dari menu <strong>Peminjaman</strong>.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($riwayat as $baris): ?>
                        <?php $status = statusPeminjaman($baris); ?>
                        <tr>
                            <td>
                                <span class="cell-title mono"><?= e($baris['id_peminjaman']) ?></span>
                                <span class="cell-sub mono"><?= e($baris['id_detail']) ?></span>
                            </td>
                            <td><?= e($baris['nama_anggota']) ?></td>
                            <td>
                                <span class="cell-title"><?= e($baris['judul_buku']) ?></span>
                                <span class="cell-sub mono"><?= e($baris['kode_inventaris']) ?></span>
                            </td>
                            <td class="nowrap"><?= e(formatTanggal($baris['tanggal_pinjam'])) ?></td>
                            <td class="nowrap"><?= e(formatTanggal($baris['tanggal_jatuh_tempo'])) ?></td>
                            <td class="nowrap"><?= e(formatTanggal($baris['tanggal_kembali'])) ?></td>
                            <td><span class="badge badge-<?= e($status['kelas']) ?>"><?= e($status['label']) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>
