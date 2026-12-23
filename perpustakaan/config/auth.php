<?php
// ============================================================
// Login sederhana: satu akun admin dan satu akun petugas.
// Akun disimpan di file ini (bukan di database) supaya struktur
// database tetap tepat 7 tabel sesuai ketentuan tugas.
// ============================================================
require_once __DIR__ . '/functions.php';

$AKUN = [
    'admin' => [
        'nama'     => 'Admin Perpustakaan',
        'password' => '$2y$12$TpdunC7uRwNU5KEZA/ti1.KZEkE3YhblLDLHJNlKFRKROZbz975Fi',
    ],
    'petugas' => [
        'nama'     => 'Petugas Perpustakaan',
        'password' => '$2y$12$gZBeuMBresN8aFazmJxG/.bBybL9VKHV9mGc9wuLpq6SGJI5F0UNS',
    ],
];

/**
 * Cek username dan password. Hasilnya array data pengguna atau null.
 */
function cekLogin(string $username, string $password): ?array
{
    global $AKUN;

    if (!isset($AKUN[$username])) {
        return null;
    }

    if (!password_verify($password, $AKUN[$username]['password'])) {
        return null;
    }

    return [
        'username' => $username,
        'nama'     => $AKUN[$username]['nama'],
    ];
}

/**
 * Data pengguna yang sedang login, atau null jika belum login.
 */
function penggunaAktif(): ?array
{
    $pengguna = $_SESSION['pengguna'] ?? null;
    return is_array($pengguna) ? $pengguna : null;
}

/**
 * Hentikan halaman dan arahkan ke halaman login jika belum login.
 */
function wajibLogin(): void
{
    if (penggunaAktif() === null) {
        redirect('login.php');
    }
}


