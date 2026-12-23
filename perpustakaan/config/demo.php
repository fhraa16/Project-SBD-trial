<?php
// ============================================================
// Mode demo: semua data aplikasi disimpan di cookie browser.
// Tidak perlu MySQL dan tidak menulis file, jadi cocok untuk
// prototipe di hosting seperti Vercel.
//
// Isi cookie: data 7 tabel + isi session, dipadatkan (gzip + base64).
// ============================================================

const DEMO_COOKIE = 'demo_db';
const DEMO_MASA_COOKIE = 604800; // 7 hari

/**
 * Baca data demo dari cookie.
 */
function demoStateBaca(): array
{
    $nilai = $_COOKIE[DEMO_COOKIE] ?? '';

    if (!is_string($nilai) || $nilai === '') {
        return [];
    }

    $mentah = base64_decode($nilai, true);

    if ($mentah === false) {
        return [];
    }

    $json = @gzdecode($mentah);

    if ($json === false) {
        return [];
    }

    $data = json_decode($json, true);

    return is_array($data) ? $data : [];
}

/**
 * Simpan data demo ke cookie. Dilewati kalau ukurannya terlalu besar
 * (batas cookie sekitar 4 KB) supaya browser tidak menolaknya.
 */
function demoStateSimpan(array $state): void
{
    $json = json_encode($state, JSON_UNESCAPED_UNICODE);

    if ($json === false) {
        return;
    }

    $paket = base64_encode(gzencode($json, 6));

    if (strlen($paket) > 3800) {
        return;
    }

    setcookie(DEMO_COOKIE, $paket, [
        'expires'  => time() + DEMO_MASA_COOKIE,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/**
 * Session disimpan di cookie yang sama, bukan di file server.
 * Hasilnya login dan pesan notifikasi tetap jalan walaupun server
 * berganti-ganti (misalnya di hosting serverless).
 */
final class DemoSesi implements SessionHandlerInterface
{
    public static string $isi = '';

    #[\ReturnTypeWillChange]
    public function open($path, $name)
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function close()
    {
        return true;
    }

    #[\ReturnTypeWillChange]
    public function read($id)
    {
        return self::$isi;
    }

    #[\ReturnTypeWillChange]
    public function write($id, $data)
    {
        self::$isi = (string) $data;
        return true;
    }

    #[\ReturnTypeWillChange]
    public function destroy($id)
    {
        self::$isi = '';
        return true;
    }

    #[\ReturnTypeWillChange]
    public function gc($max_lifetime)
    {
        return 0;
    }
}

// ---- Saat aplikasi selesai: simpan data ke cookie ----
function demoAkhir(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }

    $tabel = [];

    if (isset($GLOBALS['demoPdo']) && $GLOBALS['demoPdo'] instanceof DemoPdo) {
        $tabel = $GLOBALS['demoPdo']->ekspor();
    }

    demoStateSimpan([
        'sesi' => DemoSesi::$isi,
        'db'   => $tabel,
    ]);

    while (ob_get_level() > 0) {
        ob_end_flush();
    }
}

// ---- Mulai mode demo ----
$demoAwal = demoStateBaca();
DemoSesi::$isi = (string) ($demoAwal['sesi'] ?? '');
$GLOBALS['DEMO_DB_AWAL'] = is_array($demoAwal['db'] ?? null) ? $demoAwal['db'] : [];

require_once __DIR__ . '/demo_pdo.php';

session_set_save_handler(new DemoSesi(), true);
ob_start();
register_shutdown_function('demoAkhir');
