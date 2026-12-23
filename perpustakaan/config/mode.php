<?php
// ============================================================
// Penentu mode database (sekali per request).
//   - MySQL  : dipakai kalau server MySQL di localhost bisa dihubungi.
//   - Demo   : dipakai kalau MySQL tidak ada. Data disimpan di cookie,
//              jadi aplikasi tetap bisa dipakai untuk prototipe.
//
// Paksa mode tertentu dengan environment variable DB_MODE=mysql atau DB_MODE=demo.
// ============================================================

function modeDemo(): bool
{
    static $demo = null;

    if ($demo !== null) {
        return $demo;
    }

    $env = getenv('DB_MODE');

    if ($env === 'demo') {
        return $demo = true;
    }

    if ($env === 'mysql') {
        return $demo = false;
    }

    // Coba hubungi MySQL di localhost selama 1 detik.
    $soket = @fsockopen('127.0.0.1', 3306, $kode, $pesan, 1.0);

    if ($soket === false) {
        return $demo = true;
    }

    fclose($soket);

    return $demo = false;
}
