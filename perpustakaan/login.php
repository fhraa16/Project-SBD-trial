<?php
// ============================================================
// Halaman login
// ============================================================
require_once __DIR__ . '/config/auth.php';

// Sudah login? Langsung ke beranda.
if (penggunaAktif() !== null) {
    redirect('index.php');
}

$error    = '';
$username = '';

if (isPost()) {
    cekCsrf();

    $username = nilaiPost('username');
    $password = $_POST['password'] ?? '';

    if ($username === '' || !is_string($password) || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $pengguna = cekLogin($username, $password);

        if ($pengguna === null) {
            $error = 'Username atau password salah. Silakan coba lagi.';
        } else {
            // Ganti ID session agar aman dari pembajakan session.
            session_regenerate_id(true);
            $_SESSION['pengguna'] = $pengguna;
            setFlash('success', 'Selamat datang, ' . $pengguna['nama'] . '.');
            redirect('index.php');
        }
    }
}

$flash = ambilFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk &middot; Perpustakaan</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-page">
<main class="login-wrap">
    <section class="login-card">
        <div class="login-brand">
            <span class="brand-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 6.5C10.4 5 8.2 4.5 5.5 4.5H3v13h3c2.5 0 4.5.6 6 1.8 1.5-1.2 3.5-1.8 6-1.8h3v-13h-2.5c-2.7 0-4.9.5-6.5 2z"/>
                    <path d="M12 6.5v12.8"/>
                </svg>
            </span>
            <h1>Perpustakaan</h1>
            <p>Masuk untuk mengelola koleksi dan sirkulasi.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= e($flash['tipe']) ?>" role="status"><?= e($flash['pesan']) ?></div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="login.php" class="login-form">
            <?= csrfField() ?>

            <label class="field">
                <span>Username</span>
                <input type="text" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
            </label>

            <label class="field">
                <span>Password</span>
                <input type="password" name="password" autocomplete="current-password" required>
            </label>

            <button type="submit" class="btn btn-primary login-submit">Masuk</button>
        </form>
    </section>
</main>
</body>
</html>
