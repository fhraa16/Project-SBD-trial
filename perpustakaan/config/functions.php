<?php
// ============================================================
// Fungsi bantu yang dipakai di seluruh halaman
// ============================================================

require_once __DIR__ . '/mode.php';

// Mode demo: session dan data disimpan di cookie.
if (modeDemo()) {
    require_once __DIR__ . '/demo.php';
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Escape output agar aman ditampilkan di HTML (mencegah XSS).
 */
function e($nilai): string
{
    return htmlspecialchars((string) ($nilai ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Pindah ke halaman lain lalu hentikan skrip.
 */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/**
 * Simpan pesan flash ke session (tampil sekali di halaman berikutnya).
 */
function setFlash(string $tipe, string $pesan): void
{
    $_SESSION['flash'] = ['tipe' => $tipe, 'pesan' => $pesan];
}

/**
 * Ambil pesan flash lalu hapus dari session.
 */
function ambilFlash(): ?array
{
    if (empty($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Ambil token CSRF untuk session ini (dibuat sekali per session).
 */
function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Cetak input tersembunyi berisi token CSRF.
 */
function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrfToken()) . '">';
}

/**
 * Tolak request POST yang token CSRF-nya tidak cocok.
 */
function cekCsrf(): void
{
    $tokenSession = $_SESSION['csrf_token'] ?? '';
    $tokenKirim   = $_POST['csrf_token'] ?? '';

    if ($tokenSession === '' || !is_string($tokenKirim) || !hash_equals($tokenSession, $tokenKirim)) {
        http_response_code(400);
        exit('Permintaan tidak valid. Silakan kembali ke halaman sebelumnya dan coba lagi.');
    }
}

/**
 * Apakah request saat ini adalah POST?
 */
function isPost(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/**
 * Ambil nilai POST berupa teks yang sudah di-trim.
 */
function nilaiPost(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/**
 * Ambil nilai GET berupa teks yang sudah di-trim.
 */
function nilaiGet(string $nama): string
{
    $nilai = $_GET[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

/**
 * Cek format dan kewajaran tanggal YYYY-MM-DD.
 */
function tanggalValid($tanggal): bool
{
    if (!is_string($tanggal) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
        return false;
    }
    [$tahun, $bulan, $hari] = array_map('intval', explode('-', $tanggal));
    return checkdate($bulan, $hari, $tahun);
}

/**
 * Format tanggal database (YYYY-MM-DD) menjadi "16 Des 2026".
 * Jika $pakaiHari = true, hasilnya "Rabu, 16 Des 2026".
 */
function formatTanggal($tanggal, bool $pakaiHari = false): string
{
    if (empty($tanggal)) {
        return '-';
    }

    $waktu = strtotime((string) $tanggal);
    if ($waktu === false) {
        return '-';
    }

    $namaBulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $namaHari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    $hasil = date('j', $waktu) . ' ' . $namaBulan[(int) date('n', $waktu)] . ' ' . date('Y', $waktu);

    if ($pakaiHari) {
        $hasil = $namaHari[(int) date('w', $waktu)] . ', ' . $hasil;
    }

    return $hasil;
}

/**
 * Panjang teks dalam karakter (aman untuk huruf non-ASCII).
 */
function panjangTeks(string $teks): int
{
    if (function_exists('mb_strlen')) {
        return mb_strlen($teks, 'UTF-8');
    }
    return strlen($teks);
}

/**
 * Membuat ID otomatis berikutnya, contoh: AGT004, PJM004, DTL004.
 *
 * HARUS dipanggil di dalam transaksi database, karena query memakai FOR UPDATE
 * agar dua pengguna tidak memperoleh ID yang sama.
 *
 * Nama tabel, kolom, dan prefix diambil dari daftar putih (bukan dari input
 * pengguna), sehingga aman dari SQL injection.
 */
function generateId(PDO $pdo, string $entitas): string
{
    $daftar = [
        'anggota'           => ['tabel' => 'anggota',           'kolom' => 'id_anggota',      'prefix' => 'AGT'],
        'petugas'           => ['tabel' => 'petugas',           'kolom' => 'id_petugas',      'prefix' => 'PTG'],
        'buku'              => ['tabel' => 'buku',              'kolom' => 'id_buku',         'prefix' => 'BK'],
        'eksemplar'         => ['tabel' => 'eksemplar',         'kolom' => 'id_eksemplar',    'prefix' => 'EKS'],
        'peminjaman'        => ['tabel' => 'peminjaman',        'kolom' => 'id_peminjaman',   'prefix' => 'PJM'],
        'detail_peminjaman' => ['tabel' => 'detail_peminjaman', 'kolom' => 'id_detail',       'prefix' => 'DTL'],
        'pengembalian'      => ['tabel' => 'pengembalian',      'kolom' => 'id_pengembalian', 'prefix' => 'KMB'],
    ];

    if (!isset($daftar[$entitas])) {
        throw new InvalidArgumentException('Entitas ID tidak dikenal.');
    }

    $tabel  = $daftar[$entitas]['tabel'];
    $kolom  = $daftar[$entitas]['kolom'];
    $prefix = $daftar[$entitas]['prefix'];
    $mulai  = strlen($prefix) + 1; // posisi angka setelah prefix

    // Ambil ID dengan nomor terbesar, contoh AGT003 -> nomor 3.
    $sql = "SELECT {$kolom} AS id
            FROM {$tabel}
            WHERE {$kolom} LIKE :pola
            ORDER BY CAST(SUBSTRING({$kolom}, {$mulai}) AS UNSIGNED) DESC
            LIMIT 1
            FOR UPDATE";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([':pola' => $prefix . '%']);
    $baris = $stmt->fetch();

    $nomor = $baris ? ((int) substr($baris['id'], strlen($prefix))) + 1 : 1;

    return $prefix . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT);
}

/**
 * Status peminjaman untuk satu baris detail:
 * - Sudah Kembali : sudah ada data di tabel pengembalian
 * - Terlambat     : belum kembali dan hari ini melewati jatuh tempo
 * - Dipinjam      : belum kembali dan belum jatuh tempo
 */
function statusPeminjaman(array $data): array
{
    if (!empty($data['tanggal_kembali'])) {
        return ['label' => 'Sudah Kembali', 'kelas' => 'success'];
    }
    if (date('Y-m-d') > $data['tanggal_jatuh_tempo']) {
        return ['label' => 'Terlambat', 'kelas' => 'danger'];
    }
    return ['label' => 'Dipinjam', 'kelas' => 'info'];
}

/**
 * Pilihan kondisi buku yang dipakai di form eksemplar dan pengembalian.
 */
function pilihanKondisi(): array
{
    return ['Baik', 'Rusak Ringan', 'Rusak Berat'];
}

/**
 * Kelas warna badge untuk kondisi buku.
 */
function kelasKondisi(string $kondisi): string
{
    if ($kondisi === 'Baik') {
        return 'success';
    }
    if ($kondisi === 'Rusak Ringan') {
        return 'warning';
    }
    if ($kondisi === 'Rusak Berat') {
        return 'danger';
    }
    return 'muted';
}

/**
 * Tampilkan daftar kesalahan validasi (semua isi sudah di-escape).
 */
function tampilkanError(array $errors): void
{
    if (empty($errors)) {
        return;
    }

    echo '<div class="alert alert-error" role="alert"><div>';
    echo '<strong>Periksa kembali data berikut:</strong><ul>';
    foreach ($errors as $pesan) {
        echo '<li>' . e($pesan) . '</li>';
    }
    echo '</ul></div></div>';
}

/**
 * Ubah PDOException menjadi pesan yang mudah dipahami pengguna.
 */
function pesanErrorDatabase(PDOException $e, string $pesanDuplikat): string
{
    if ($e->getCode() === '23000') {
        $kode = $e->errorInfo[1] ?? 0;
        if ($kode === 1062) {
            return $pesanDuplikat;
        }
        if ($kode === 1451 || $kode === 1452) {
            return 'Data tidak dapat diproses karena masih berhubungan dengan data lain.';
        }

        // Mode demo (SQLite) memakai pesan teks, bukan kode error MySQL.
        $teks = $e->getMessage();
        if (stripos($teks, 'UNIQUE constraint failed') !== false) {
            return $pesanDuplikat;
        }
        if (stripos($teks, 'FOREIGN KEY constraint failed') !== false) {
            return 'Data tidak dapat diproses karena masih berhubungan dengan data lain.';
        }
    }
    return 'Terjadi kesalahan pada database. Silakan coba lagi.';
}
