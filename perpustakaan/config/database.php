<?php
// ============================================================
// Koneksi database.
// - MySQL dipakai kalau servernya tersedia (misalnya XAMPP).
// - Kalau MySQL tidak ada, aplikasi otomatis masuk mode demo:
//   data disimpan di cookie browser, tanpa database.
// ============================================================

date_default_timezone_set('Asia/Jakarta');

require_once __DIR__ . '/mode.php';

if (modeDemo()) {
    require_once __DIR__ . '/demo.php';

    $pdo = new DemoPdo();
} else {
    $host     = 'localhost';
    $dbname   = 'db_perpustakaan';
    $username = 'root';
    $password = '';

    try {
        $pdo = new PDO(
            "mysql:host={$host};dbname={$dbname};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]
        );
    } catch (PDOException $e) {
        http_response_code(500);
        $pesan = htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8');
        exit(
            '<h2>Koneksi database gagal</h2>' .
            '<p>Pastikan MySQL di XAMPP sudah berjalan dan database <b>db_perpustakaan</b> sudah diimpor dari file <b>database.sql</b>.</p>' .
            '<p>Detail: ' . $pesan . '</p>'
        );
    }
}
