<?php
// Bagian atas semua halaman.
// Sebelum file ini di-include, halaman mengisi:
//   $pageTitle  = judul tab browser
//   $activeMenu = kunci menu yang sedang aktif
if (!isset($pageTitle)) {
    $pageTitle = 'Perpustakaan';
}
if (!isset($activeMenu)) {
    $activeMenu = '';
}

$flash = ambilFlash();

$menu = [
    'beranda'      => ['label' => 'Beranda',      'href' => 'index.php',       'ikon' => 'home'],
    'buku'         => ['label' => 'Buku',         'href' => 'buku.php',        'ikon' => 'book'],
    'eksemplar'    => ['label' => 'Eksemplar',    'href' => 'eksemplar.php',   'ikon' => 'copy'],
    'anggota'      => ['label' => 'Anggota',      'href' => 'anggota.php',     'ikon' => 'users'],
    'petugas'      => ['label' => 'Petugas',      'href' => 'petugas.php',     'ikon' => 'badge'],
    'peminjaman'   => ['label' => 'Peminjaman',   'href' => 'peminjaman.php',  'ikon' => 'swap'],
    'pengembalian' => ['label' => 'Pengembalian', 'href' => 'pengembalian.php', 'ikon' => 'return'],
];

// Path ikon SVG (gaya garis, 24x24).
$ikon = [
    'home'   => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V21h14V9.5"/><path d="M9.5 21v-6h5v6"/>',
    'book'   => '<path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 20.5A2.5 2.5 0 0 1 6.5 18H20v3H6.5A2.5 2.5 0 0 1 4 20.5z"/><path d="M8 7h8M8 11h5"/>',
    'copy'   => '<rect x="8" y="8" width="12" height="13" rx="2"/><path d="M16 8V5a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h3"/><path d="M11 12h6M11 16h4"/>',
    'users'  => '<circle cx="9" cy="8" r="3.2"/><path d="M2.8 20a6.2 6.2 0 0 1 12.4 0"/><path d="M16 5.2a3.2 3.2 0 0 1 0 5.6"/><path d="M17.5 14.3A6.2 6.2 0 0 1 21.2 20"/>',
    'badge'  => '<rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="11.5" r="2"/><path d="M6 16.2a3.2 3.2 0 0 1 6 0"/><path d="M14.5 10h3.5M14.5 13.5h3.5"/>',
    'swap'   => '<path d="M4 8h14"/><path d="m15 5 3 3-3 3"/><path d="M20 16H6"/><path d="m9 13-3 3 3 3"/>',
    'return' => '<path d="M9 14 4 9l5-5"/><path d="M4 9h10a6 6 0 0 1 0 12h-3"/>',
    'plus'   => '<path d="M12 5v14M5 12h14"/>',
    'edit'   => '<path d="M4 20h4l10.5-10.5a2.1 2.1 0 0 0-3-3L5 17v3z"/><path d="m14 7 3 3"/>',
    'trash'  => '<path d="M4 7h16"/><path d="M9 7V4h6v3"/><path d="M6.5 7 7.5 21h9L17.5 7"/><path d="M10 11v6M14 11v6"/>',
    'check'  => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
    'clock'  => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
    'alert'  => '<path d="M12 3 2.8 20h18.4z"/><path d="M12 9v5"/><path d="M12 17.2v.2"/>',
    'arrow'  => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> &middot; Perpustakaan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="app">
    <aside class="sidebar">
        <a class="brand" href="index.php" aria-label="Perpustakaan - Beranda">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 6.5C10.4 5 8.2 4.5 5.5 4.5H3v13h3c2.5 0 4.5.6 6 1.8 1.5-1.2 3.5-1.8 6-1.8h3v-13h-2.5c-2.7 0-4.9.5-6.5 2z"/>
                    <path d="M12 6.5v12.8"/>
                </svg>
            </span>
            <span class="brand-text">
                <strong>Perpustakaan</strong>
                <small>Kelola koleksi &amp; sirkulasi</small>
            </span>
        </a>

        <nav class="nav" aria-label="Menu utama">
            <span class="nav-label">Menu</span>
            <?php foreach ($menu as $kunci => $item): ?>
                <a class="nav-link<?= $activeMenu === $kunci ? ' active' : '' ?>" href="<?= e($item['href']) ?>"<?= $activeMenu === $kunci ? ' aria-current="page"' : '' ?>>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><?= $ikon[$item['ikon']] ?></svg>
                    <span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-user">
            <?php $pengguna = penggunaAktif(); ?>
            <?php if ($pengguna): ?>
                <span class="user-avatar" aria-hidden="true"><?= e(strtoupper(substr($pengguna['nama'], 0, 1))) ?></span>
                <span class="user-info">
                    <strong><?= e($pengguna['nama']) ?></strong>
                    <small>@<?= e($pengguna['username']) ?></small>
                </span>
                <a class="logout-link" href="logout.php">Keluar</a>
            <?php endif; ?>
        </div>

        <div class="sidebar-foot">
            <strong>Tugas Besar</strong>
            <span>Sistem Basis Data</span>
        </div>
    </aside>

    <main class="main">
        <div class="content">
            <?php if ($flash): ?>
                <div class="alert alert-<?= e($flash['tipe']) ?>" role="status"><?= e($flash['pesan']) ?></div>
            <?php endif; ?>
