<?php
// ============================================================
// Database palsu untuk mode demo.
// Memakai SQLite di memori dengan struktur 7 tabel yang sama.
// Query dari halaman-halaman aplikasi tetap dipakai apa adanya;
// hanya beberapa perintah khas MySQL yang diterjemahkan.
// ============================================================

final class DemoPdo extends PDO
{
    /** Urutan tabel mengikuti relasi agar aman saat data dimuat. */
    private const TABEL = [
        'anggota',
        'petugas',
        'buku',
        'eksemplar',
        'peminjaman',
        'detail_peminjaman',
        'pengembalian',
    ];

    public function __construct()
    {
        parent::__construct('sqlite::memory:');

        $this->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $this->exec('PRAGMA foreign_keys = ON');

        foreach (self::skema() as $sql) {
            $this->exec($sql);
        }

        $awal = $GLOBALS['DEMO_DB_AWAL'] ?? [];

        if (empty($awal)) {
            $awal = self::dataAwal();
        }

        $this->muat($awal);

        $GLOBALS['demoPdo'] = $this;
    }

    /**
     * Terjemahkan perintah khas MySQL ke SQLite.
     */
    private static function terjemah(string $sql): string
    {
        $sql = preg_replace('/\bFOR\s+UPDATE\b/i', '', $sql);
        $sql = preg_replace('/\bSUBSTRING\s*\(/i', 'substr(', $sql);
        $sql = preg_replace('/\bAS\s+UNSIGNED\b/i', 'AS INTEGER', $sql);

        return trim($sql);
    }

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        return parent::prepare(self::terjemah((string) $query), $options);
    }

    #[\ReturnTypeWillChange]
    public function query($query, $fetchMode = null, ...$fetchModeArgs)
    {
        if ($fetchMode === null) {
            return parent::query(self::terjemah((string) $query));
        }

        return parent::query(self::terjemah((string) $query), $fetchMode, ...$fetchModeArgs);
    }

    /**
     * Ambil seluruh isi tabel untuk disimpan ke cookie.
     */
    public function ekspor(): array
    {
        $hasil = [];

        foreach (self::TABEL as $tabel) {
            $hasil[$tabel] = $this->query('SELECT * FROM ' . $tabel)->fetchAll();
        }

        return $hasil;
    }

    /**
     * Isi tabel dari data yang tersimpan di cookie.
     */
    private function muat(array $data): void
    {
        $this->beginTransaction();

        foreach (self::TABEL as $tabel) {
            $baris = $data[$tabel] ?? [];

            if (!is_array($baris)) {
                continue;
            }

            foreach ($baris as $isi) {
                if (!is_array($isi) || empty($isi)) {
                    continue;
                }

                $kolom = array_keys($isi);
                $sql = 'INSERT INTO ' . $tabel . ' (' . implode(', ', $kolom) . ') VALUES ('
                    . implode(', ', array_map(static fn ($k) => ':' . $k, $kolom)) . ')';

                $stmt = $this->prepare($sql);

                foreach ($isi as $k => $v) {
                    $stmt->bindValue(':' . $k, $v, $v === null ? PDO::PARAM_NULL : PDO::PARAM_STR);
                }

                $stmt->execute();
            }
        }

        $this->commit();
    }

    /**
     * Struktur tabel sama dengan database.sql (MySQL).
     */
    private static function skema(): array
    {
        return [
            'CREATE TABLE anggota (
                id_anggota     TEXT PRIMARY KEY,
                nama_anggota   TEXT NOT NULL,
                alamat         TEXT,
                no_telepon     TEXT,
                tanggal_daftar TEXT NOT NULL,
                status_anggota TEXT NOT NULL CHECK (status_anggota IN (\'A\', \'N\'))
            )',
            'CREATE TABLE petugas (
                id_petugas   TEXT PRIMARY KEY,
                nama_petugas TEXT NOT NULL,
                no_telepon   TEXT
            )',
            'CREATE TABLE buku (
                id_buku      TEXT PRIMARY KEY,
                isbn         TEXT UNIQUE,
                judul_buku   TEXT NOT NULL,
                tahun_terbit INTEGER NOT NULL
            )',
            'CREATE TABLE eksemplar (
                id_eksemplar      TEXT PRIMARY KEY,
                kode_inventaris   TEXT NOT NULL UNIQUE,
                tanggal_pengadaan TEXT NOT NULL,
                kondisi_buku      TEXT NOT NULL,
                id_buku           TEXT NOT NULL REFERENCES buku (id_buku)
            )',
            'CREATE TABLE peminjaman (
                id_peminjaman  TEXT PRIMARY KEY,
                tanggal_pinjam TEXT NOT NULL,
                id_anggota     TEXT NOT NULL REFERENCES anggota (id_anggota),
                id_petugas     TEXT NOT NULL REFERENCES petugas (id_petugas)
            )',
            'CREATE TABLE detail_peminjaman (
                id_detail           TEXT PRIMARY KEY,
                tanggal_jatuh_tempo TEXT NOT NULL,
                id_peminjaman       TEXT NOT NULL REFERENCES peminjaman (id_peminjaman),
                id_eksemplar        TEXT NOT NULL REFERENCES eksemplar (id_eksemplar)
            )',
            'CREATE TABLE pengembalian (
                id_pengembalian TEXT PRIMARY KEY,
                tanggal_kembali TEXT NOT NULL,
                kondisi_kembali TEXT NOT NULL,
                id_detail       TEXT NOT NULL UNIQUE REFERENCES detail_peminjaman (id_detail),
                id_petugas      TEXT NOT NULL REFERENCES petugas (id_petugas)
            )',
        ];
    }

    /**
     * Data contoh, sama dengan isi DATA AWAL di database.sql.
     */
    private static function dataAwal(): array
    {
        $anggota = [
            ['AGT001', 'Dewi Lestari', 'Jl. Kartini No. 12 Bandar Lampung', '082111222301', '2026-01-10', 'A'],
            ['AGT002', 'Rizky Pratama', 'Jl. Teuku Umar No. 45 Bandar Lampung', '082111222302', '2026-02-15', 'A'],
            ['AGT003', 'Maya Anggraini', 'Jl. Ratu Dibalau No. 8 Bandar Lampung', '082111222303', '2025-11-20', 'N'],
        ];

        $petugas = [
            ['PTG001', 'Budi Santoso', '081234567801'],
            ['PTG002', 'Siti Rahayu', '081234567802'],
            ['PTG003', 'Andi Wijaya', '081234567803'],
        ];

        $buku = [
            ['BK001', '9786020332956', 'Laskar Pelangi', 2005],
            ['BK002', '9786020318264', 'Bumi Manusia', 1980],
            ['BK003', '9789790626201', 'Dasar-Dasar Sistem Basis Data', 2018],
        ];

        $eksemplar = [
            ['EKS001', 'INV-BK001-001', '2025-06-01', 'Baik', 'BK001'],
            ['EKS002', 'INV-BK002-001', '2025-06-15', 'Baik', 'BK002'],
            ['EKS003', 'INV-BK003-001', '2025-08-10', 'Rusak Ringan', 'BK003'],
        ];

        $peminjaman = [
            ['PJM001', '2026-11-02', 'AGT001', 'PTG001'],
            ['PJM002', '2026-11-10', 'AGT002', 'PTG002'],
            ['PJM003', '2026-11-20', 'AGT001', 'PTG003'],
        ];

        $detail = [
            ['DTL001', '2026-11-09', 'PJM001', 'EKS001'],
            ['DTL002', '2026-11-17', 'PJM002', 'EKS002'],
            ['DTL003', '2026-11-27', 'PJM003', 'EKS003'],
        ];

        $pengembalian = [
            ['KMB001', '2026-11-08', 'Baik', 'DTL001', 'PTG001'],
            ['KMB002', '2026-11-18', 'Baik', 'DTL002', 'PTG002'],
            ['KMB003', '2026-11-26', 'Rusak Ringan', 'DTL003', 'PTG003'],
        ];

        $ubah = static function (array $baris, array $kolom): array {
            $hasil = [];
            foreach ($baris as $isi) {
                $hasil[] = array_combine($kolom, $isi);
            }
            return $hasil;
        };

        return [
            'anggota' => $ubah($anggota, ['id_anggota', 'nama_anggota', 'alamat', 'no_telepon', 'tanggal_daftar', 'status_anggota']),
            'petugas' => $ubah($petugas, ['id_petugas', 'nama_petugas', 'no_telepon']),
            'buku' => $ubah($buku, ['id_buku', 'isbn', 'judul_buku', 'tahun_terbit']),
            'eksemplar' => $ubah($eksemplar, ['id_eksemplar', 'kode_inventaris', 'tanggal_pengadaan', 'kondisi_buku', 'id_buku']),
            'peminjaman' => $ubah($peminjaman, ['id_peminjaman', 'tanggal_pinjam', 'id_anggota', 'id_petugas']),
            'detail_peminjaman' => $ubah($detail, ['id_detail', 'tanggal_jatuh_tempo', 'id_peminjaman', 'id_eksemplar']),
            'pengembalian' => $ubah($pengembalian, ['id_pengembalian', 'tanggal_kembali', 'kondisi_kembali', 'id_detail', 'id_petugas']),
        ];
    }
}
