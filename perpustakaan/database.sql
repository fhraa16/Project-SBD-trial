-- ============================================================
-- Database  : db_perpustakaan
-- Proyek    : Website Perpustakaan - Tugas Besar Sistem Basis Data
-- DBMS      : MySQL / MariaDB (XAMPP)
-- ============================================================
-- Cara memakai:
--   1. Buka phpMyAdmin, pilih tab Import, pilih file ini, lalu klik Import.
--   2. Atau lewat terminal: mysql -u root < database.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS db_perpustakaan
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_general_ci;

USE db_perpustakaan;

-- Matikan pemeriksaan foreign key sementara agar tabel dapat dihapus
-- dalam urutan yang aman ketika file ini diimpor ulang.
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS pengembalian;
DROP TABLE IF EXISTS detail_peminjaman;
DROP TABLE IF EXISTS peminjaman;
DROP TABLE IF EXISTS eksemplar;
DROP TABLE IF EXISTS buku;
DROP TABLE IF EXISTS petugas;
DROP TABLE IF EXISTS anggota;

SET FOREIGN_KEY_CHECKS = 1;

-- ------------------------------------------------------------
-- 1. Tabel anggota
-- ------------------------------------------------------------
CREATE TABLE anggota (
    id_anggota      VARCHAR(10)  NOT NULL,
    nama_anggota    VARCHAR(100) NOT NULL,
    alamat          VARCHAR(200) NULL,
    no_telepon      VARCHAR(20)  NULL,
    tanggal_daftar  DATE         NOT NULL,
    status_anggota  CHAR(1)      NOT NULL,
    PRIMARY KEY (id_anggota),
    CONSTRAINT chk_anggota_status CHECK (status_anggota IN ('A', 'N'))
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 2. Tabel petugas
-- ------------------------------------------------------------
CREATE TABLE petugas (
    id_petugas    VARCHAR(10)  NOT NULL,
    nama_petugas  VARCHAR(100) NOT NULL,
    no_telepon    VARCHAR(20)  NULL,
    PRIMARY KEY (id_petugas)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 3. Tabel buku
-- ------------------------------------------------------------
CREATE TABLE buku (
    id_buku       VARCHAR(10)  NOT NULL,
    isbn          VARCHAR(13)  NULL,
    judul_buku    VARCHAR(200) NOT NULL,
    tahun_terbit  SMALLINT     NOT NULL,
    PRIMARY KEY (id_buku),
    UNIQUE KEY uq_buku_isbn (isbn)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 4. Tabel eksemplar
-- ------------------------------------------------------------
CREATE TABLE eksemplar (
    id_eksemplar       VARCHAR(10) NOT NULL,
    kode_inventaris    VARCHAR(30) NOT NULL,
    tanggal_pengadaan  DATE        NOT NULL,
    kondisi_buku       VARCHAR(20) NOT NULL,
    id_buku            VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_eksemplar),
    UNIQUE KEY uq_eksemplar_kode (kode_inventaris),
    KEY idx_eksemplar_buku (id_buku),
    CONSTRAINT fk_eksemplar_buku
        FOREIGN KEY (id_buku) REFERENCES buku (id_buku)
        ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 5. Tabel peminjaman
-- ------------------------------------------------------------
CREATE TABLE peminjaman (
    id_peminjaman  VARCHAR(10) NOT NULL,
    tanggal_pinjam DATE        NOT NULL,
    id_anggota     VARCHAR(10) NOT NULL,
    id_petugas     VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_peminjaman),
    KEY idx_peminjaman_anggota (id_anggota),
    KEY idx_peminjaman_petugas (id_petugas),
    CONSTRAINT fk_peminjaman_anggota
        FOREIGN KEY (id_anggota) REFERENCES anggota (id_anggota)
        ON DELETE RESTRICT,
    CONSTRAINT fk_peminjaman_petugas
        FOREIGN KEY (id_petugas) REFERENCES petugas (id_petugas)
        ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 6. Tabel detail_peminjaman
-- ------------------------------------------------------------
CREATE TABLE detail_peminjaman (
    id_detail            VARCHAR(10) NOT NULL,
    tanggal_jatuh_tempo  DATE        NOT NULL,
    id_peminjaman        VARCHAR(10) NOT NULL,
    id_eksemplar         VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_detail),
    KEY idx_detail_peminjaman (id_peminjaman),
    KEY idx_detail_eksemplar (id_eksemplar),
    CONSTRAINT fk_detail_peminjaman
        FOREIGN KEY (id_peminjaman) REFERENCES peminjaman (id_peminjaman)
        ON DELETE RESTRICT,
    CONSTRAINT fk_detail_eksemplar
        FOREIGN KEY (id_eksemplar) REFERENCES eksemplar (id_eksemplar)
        ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ------------------------------------------------------------
-- 7. Tabel pengembalian
--    id_detail dibuat UNIQUE: satu detail hanya punya satu pengembalian.
-- ------------------------------------------------------------
CREATE TABLE pengembalian (
    id_pengembalian  VARCHAR(10) NOT NULL,
    tanggal_kembali  DATE        NOT NULL,
    kondisi_kembali  VARCHAR(20) NOT NULL,
    id_detail        VARCHAR(10) NOT NULL,
    id_petugas       VARCHAR(10) NOT NULL,
    PRIMARY KEY (id_pengembalian),
    UNIQUE KEY uq_pengembalian_detail (id_detail),
    KEY idx_pengembalian_petugas (id_petugas),
    CONSTRAINT fk_pengembalian_detail
        FOREIGN KEY (id_detail) REFERENCES detail_peminjaman (id_detail)
        ON DELETE RESTRICT,
    CONSTRAINT fk_pengembalian_petugas
        FOREIGN KEY (id_petugas) REFERENCES petugas (id_petugas)
        ON DELETE RESTRICT
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4;

-- ============================================================
-- DATA AWAL
-- ============================================================

INSERT INTO anggota (id_anggota, nama_anggota, alamat, no_telepon, tanggal_daftar, status_anggota) VALUES
('AGT001', 'Dewi Lestari', 'Jl. Kartini No. 12 Bandar Lampung', '082111222301', '2026-01-10', 'A'),
('AGT002', 'Rizky Pratama', 'Jl. Teuku Umar No. 45 Bandar Lampung', '082111222302', '2026-02-15', 'A'),
('AGT003', 'Maya Anggraini', 'Jl. Ratu Dibalau No. 8 Bandar Lampung', '082111222303', '2025-11-20', 'N');

INSERT INTO petugas (id_petugas, nama_petugas, no_telepon) VALUES
('PTG001', 'Budi Santoso', '081234567801'),
('PTG002', 'Siti Rahayu', '081234567802'),
('PTG003', 'Andi Wijaya', '081234567803');

INSERT INTO buku (id_buku, isbn, judul_buku, tahun_terbit) VALUES
('BK001', '9786020332956', 'Laskar Pelangi', 2005),
('BK002', '9786020318264', 'Bumi Manusia', 1980),
('BK003', '9789790626201', 'Dasar-Dasar Sistem Basis Data', 2018);

INSERT INTO eksemplar (id_eksemplar, kode_inventaris, tanggal_pengadaan, kondisi_buku, id_buku) VALUES
('EKS001', 'INV-BK001-001', '2025-06-01', 'Baik', 'BK001'),
('EKS002', 'INV-BK002-001', '2025-06-15', 'Baik', 'BK002'),
('EKS003', 'INV-BK003-001', '2025-08-10', 'Rusak Ringan', 'BK003');

INSERT INTO peminjaman (id_peminjaman, tanggal_pinjam, id_anggota, id_petugas) VALUES
('PJM001', '2026-11-02', 'AGT001', 'PTG001'),
('PJM002', '2026-11-10', 'AGT002', 'PTG002'),
('PJM003', '2026-11-20', 'AGT001', 'PTG003');

INSERT INTO detail_peminjaman (id_detail, tanggal_jatuh_tempo, id_peminjaman, id_eksemplar) VALUES
('DTL001', '2026-11-09', 'PJM001', 'EKS001'),
('DTL002', '2026-11-17', 'PJM002', 'EKS002'),
('DTL003', '2026-11-27', 'PJM003', 'EKS003');

INSERT INTO pengembalian (id_pengembalian, tanggal_kembali, kondisi_kembali, id_detail, id_petugas) VALUES
('KMB001', '2026-11-08', 'Baik', 'DTL001', 'PTG001'),
('KMB002', '2026-11-18', 'Baik', 'DTL002', 'PTG002'),
('KMB003', '2026-11-26', 'Rusak Ringan', 'DTL003', 'PTG003');
