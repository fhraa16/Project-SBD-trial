# Website Perpustakaan - Tugas Besar Sistem Basis Data

Aplikasi web perpustakaan sederhana memakai **PHP 8 native**, **PDO**, **MySQL/MariaDB**, **HTML**, dan **CSS** tanpa framework. Aplikasi dapat langsung dijalankan di **XAMPP** dengan user `root` tanpa password.

Aplikasi memakai **login sederhana** sebelum data bisa dibuka. Akun disimpan di file `config/auth.php` (bukan tabel database), supaya database tetap tepat 7 tabel sesuai ketentuan tugas.

Akun bawaan:

| Username | Password | Nama tampil |
|----------|----------|-------------|
| `admin` | `admin123` | Admin Perpustakaan |
| `petugas` | `petugas123` | Petugas Perpustakaan |

Semua data disimpan ke database MySQL `db_perpustakaan` dan langsung tampil di tabel setelah disimpan.

Kalau MySQL tidak tersedia (misalnya di hosting tanpa MySQL), aplikasi otomatis pindah ke **mode demo**: data contoh disimpan di cookie browser, tanpa database. Semua tombol tambah, ubah, dan hapus tetap bekerja dan hasilnya langsung terlihat.

---

## 1. Fitur

| Menu | Fitur |
|------|-------|
| **Beranda** | Jumlah judul buku, jumlah eksemplar, jumlah anggota aktif, jumlah buku yang sedang dipinjam, dan riwayat transaksi dengan status **Dipinjam**, **Terlambat**, atau **Sudah Kembali**. |
| **Login** | Masuk dengan username dan password. Semua halaman lain hanya bisa dibuka setelah login. Tombol **Keluar** ada di bawah sidebar. |
| **Buku** | Tambah, lihat, ubah, dan hapus data buku. |
| **Eksemplar** | Tambah, lihat, ubah, dan hapus salinan fisik buku. Menampilkan status *Tersedia*, *Sedang Dipinjam*, atau *Rusak Berat*. |
| **Anggota** | Tambah, lihat, ubah, dan hapus data anggota. Status anggota: `A` (Aktif) atau `N` (Nonaktif). |
| **Petugas** | Tambah, lihat, ubah, dan hapus data petugas. |
| **Peminjaman** | Memilih anggota aktif, petugas, tanggal pinjam, tanggal jatuh tempo, dan **beberapa eksemplar sekaligus**. Eksemplar yang sedang dipinjam atau berkondisi `Rusak Berat` tidak dapat dipilih. |
| **Pengembalian** | Memilih peminjaman yang belum kembali, mencatat tanggal kembali, kondisi kembali, dan petugas. Kondisi eksemplar otomatis diperbarui. |

Aturan penting:

- ID dibuat otomatis oleh sistem: `AGT004`, `PTG004`, `BK004`, `EKS004`, `PJM004`, `DTL004`, `KMB004`, dan seterusnya.
- Hanya anggota dengan `status_anggota = 'A'` yang dapat meminjam.
- Eksemplar dianggap **sedang dipinjam** jika memiliki data di `detail_peminjaman` yang belum memiliki pasangan di `pengembalian`.
- Satu detail peminjaman hanya dapat dikembalikan satu kali (dijaga oleh `UNIQUE` pada `pengembalian.id_detail` dan pengecekan di dalam transaksi).
- Data master yang masih dipakai transaksi tidak dapat dihapus (dijaga oleh foreign key `ON DELETE RESTRICT`).

---

## 2. Teknologi

- PHP 8 native (tanpa framework), ekstensi `pdo_mysql` (sudah aktif di XAMPP).
- MySQL / MariaDB (XAMPP).
- HTML5 dan CSS3 murni (tanpa library CSS/JS eksternal, tanpa CDN).
- Tema warna biru langit: navbar dan tombol utama `#075985`, aksen `#38BDF8`, header tabel `#E0F2FE`, latar `#F0F9FF`, teks `#0F172A`.
- Session PHP untuk pesan flash dan token CSRF.

---

## 3. Struktur Folder dan File

```
perpustakaan/
├── assets/
│   └── style.css              # Seluruh tampilan (responsif)
├── config/
│   ├── auth.php               # Akun login + wajibLogin()
│   ├── database.php           # Koneksi PDO ke db_perpustakaan
│   └── functions.php          # e(), CSRF, validasi, format tanggal, generateId(), dll.
├── partials/
│   ├── header.php             # Pembuka HTML, sidebar, menu, pesan flash
│   └── footer.php             # Penutup HTML
├── anggota.php                # Daftar anggota + hapus
├── anggota_form.php           # Form tambah/ubah anggota
├── buku.php                   # Daftar buku + hapus
├── buku_form.php              # Form tambah/ubah buku
├── eksemplar.php              # Daftar eksemplar + hapus
├── eksemplar_form.php         # Form tambah/ubah eksemplar
├── petugas.php                # Daftar petugas + hapus
├── petugas_form.php           # Form tambah/ubah petugas
├── index.php                  # Beranda
├── login.php                  # Halaman login
├── logout.php                 # Keluar dari aplikasi
├── peminjaman.php             # Form + daftar peminjaman (transaksi)
├── pengembalian.php           # Form + daftar belum kembali + riwayat (transaksi)
├── database.sql               # Struktur database + data awal
└── README.md                  # Petunjuk ini
```

Semua file berisi kode lengkap dan siap dipakai.

---

## 4. Cara Menjalankan di XAMPP

### Langkah 1 - Salin folder

Ekstrak file ZIP, lalu salin folder `perpustakaan` ke dalam folder `htdocs` XAMPP.

Contoh di Windows:

```
C:\xampp\htdocs\perpustakaan
```

Pastikan file `index.php` berada tepat di dalam folder tersebut:

```
C:\xampp\htdocs\perpustakaan\index.php
```

### Langkah 2 - Jalankan Apache dan MySQL

1. Buka **XAMPP Control Panel**.
2. Klik **Start** pada **Apache**.
3. Klik **Start** pada **MySQL**.

### Langkah 3 - Impor database

Pilih salah satu cara berikut.

**Cara A - lewat phpMyAdmin (paling mudah):**

1. Buka `http://localhost/phpmyadmin`.
2. Klik tab **Import**.
3. Klik **Choose File**, pilih file `database.sql` dari folder `perpustakaan`.
4. Klik **Import** (atau **Go**).
5. Database `db_perpustakaan` beserta 7 tabel dan data awal akan dibuat.

**Cara B - lewat terminal:**

```bash
cd C:\xampp\htdocs\perpustakaan
C:\xampp\mysql\bin\mysql -u root < database.sql
```

> Jika file `database.sql` diimpor ulang, semua tabel akan dihapus dan dibuat kembali dengan data awal. Jangan impor ulang jika sudah ada data penting.

### Langkah 4 - Buka website

Buka browser dan akses:

```
http://localhost/perpustakaan/
```

Jika folder di dalam `htdocs` diberi nama lain, sesuaikan alamatnya.

### Langkah 5 - Coba fitur

1. Lihat **Beranda**: jumlah judul buku = 3, eksemplar = 3, anggota aktif = 2, sedang dipinjam = 0, dan riwayat 3 transaksi berstatus *Sudah Kembali*.
2. Buka **Buku**, **Eksemplar**, **Anggota**, atau **Petugas** untuk mencoba tambah, ubah, dan hapus.
3. Buka **Peminjaman**, pilih anggota aktif, petugas, tanggal, lalu centang satu atau beberapa eksemplar. Klik **Simpan Peminjaman**. ID baru (misalnya `PJM004` dan `DTL004`) langsung tampil di daftar.
4. Buka **Pengembalian**, klik **Kembalikan** pada salah satu baris, isi tanggal dan kondisi, lalu klik **Simpan Pengembalian**. Kondisi eksemplar di menu **Eksemplar** ikut berubah.
5. Perhatikan bahwa setelah dipinjam, eksemplar tersebut hilang dari pilihan peminjaman baru sampai dikembalikan.

---

## 5. Konfigurasi Database

Pengaturan ada di `config/database.php`:

```php
$host     = 'localhost';
$dbname   = 'db_perpustakaan';
$username = 'root';
$password = '';
```

Nilai tersebut sesuai dengan XAMPP bawaan. Jika MySQL Anda memakai password, isi variabel `$password`.

---

## 6. Struktur Database

Database: `db_perpustakaan` (7 tabel, tanpa tabel atau kolom tambahan).

| Tabel | Primary Key | Kolom | Foreign Key / Unique |
|-------|-------------|-------|----------------------|
| `anggota` | `id_anggota` | `nama_anggota`, `alamat`, `no_telepon`, `tanggal_daftar`, `status_anggota` | `CHECK status_anggota IN ('A','N')` |
| `petugas` | `id_petugas` | `nama_petugas`, `no_telepon` | - |
| `buku` | `id_buku` | `isbn`, `judul_buku`, `tahun_terbit` | `UNIQUE (isbn)` |
| `eksemplar` | `id_eksemplar` | `kode_inventaris`, `tanggal_pengadaan`, `kondisi_buku`, `id_buku` | `UNIQUE (kode_inventaris)`, FK `id_buku` ke `buku` |
| `peminjaman` | `id_peminjaman` | `tanggal_pinjam`, `id_anggota`, `id_petugas` | FK `id_anggota` ke `anggota`, FK `id_petugas` ke `petugas` |
| `detail_peminjaman` | `id_detail` | `tanggal_jatuh_tempo`, `id_peminjaman`, `id_eksemplar` | FK `id_peminjaman` ke `peminjaman`, FK `id_eksemplar` ke `eksemplar` |
| `pengembalian` | `id_pengembalian` | `tanggal_kembali`, `kondisi_kembali`, `id_detail`, `id_petugas` | `UNIQUE (id_detail)`, FK `id_detail` ke `detail_peminjaman`, FK `id_petugas` ke `petugas` |

Relasi:

- Satu anggota dapat memiliki banyak peminjaman.
- Satu petugas dapat melayani banyak peminjaman dan banyak pengembalian.
- Satu judul buku dapat memiliki banyak eksemplar.
- Satu peminjaman dapat memiliki banyak detail peminjaman.
- Satu eksemplar dapat muncul di banyak detail peminjaman pada waktu berbeda.
- Satu detail peminjaman hanya memiliki satu pengembalian.

---

## 7. Hal Teknis untuk Presentasi

### ID otomatis

Fungsi `generateId($pdo, $entitas)` di `config/functions.php` mengambil ID dengan nomor terbesar dari tabel, lalu menambahkannya satu. Fungsi ini dipanggil di dalam transaksi dan memakai `SELECT ... FOR UPDATE` agar tidak terjadi ID ganda saat dua orang menyimpan bersamaan.

Contoh: ID terakhir `AGT003` menghasilkan `AGT004`.

Nomor diambil dari ID terbesar yang masih ada di tabel. Jadi, jika data dengan ID terbesar dihapus, nomor tersebut dapat dipakai lagi oleh data berikutnya. Data transaksi (peminjaman, detail, pengembalian) tidak dapat dihapus dari aplikasi, sehingga ID transaksi selalu berlanjut.

### Transaksi peminjaman (`peminjaman.php`)

Dalam satu transaksi database (`beginTransaction` ... `commit`):

1. Memeriksa anggota ada dan berstatus aktif.
2. Memeriksa petugas ada.
3. Mengunci dan memeriksa setiap eksemplar: tidak `Rusak Berat` dan tidak sedang dipinjam.
4. Membuat ID peminjaman lalu menyimpan ke `peminjaman`.
5. Membuat ID detail lalu menyimpan setiap eksemplar ke `detail_peminjaman`.

Jika salah satu langkah gagal, semua perubahan dibatalkan (`rollBack`), sehingga tidak ada peminjaman setengah tersimpan.

### Transaksi pengembalian (`pengembalian.php`)

Dalam satu transaksi database:

1. Mengunci detail peminjaman dan memastikan belum pernah dikembalikan.
2. Memastikan tanggal kembali tidak sebelum tanggal pinjam.
3. Menyimpan data ke `pengembalian` dengan ID otomatis.
4. Memperbarui `eksemplar.kondisi_buku` sesuai kondisi saat dikembalikan.

Jika gagal di tengah jalan, semua perubahan dibatalkan.

### Keamanan

- **Prepared statement**: semua query yang memakai input pengguna memakai `prepare()` dan `execute()`, bukan menggabungkan input ke dalam SQL. Nama tabel pada `generateId()` diambil dari daftar putih.
- **Escape output**: semua data yang dicetak ke HTML melewati fungsi `e()` (`htmlspecialchars`).
- **Token CSRF**: setiap form POST menyertakan token yang diperiksa oleh `cekCsrf()`.
- **Validasi server**: panjang teks, format tanggal, ISBN 13 digit, pilihan kondisi, status anggota, dan keberadaan relasi diperiksa di PHP sebelum disimpan.
- **Foreign key**: integritas relasi antar tabel dijaga oleh database.

---

## 8. Pemecahan Masalah

| Masalah | Penyebab dan solusi |
|---------|---------------------|
| "Koneksi database gagal" | MySQL belum berjalan, atau database belum diimpor. Jalankan MySQL di XAMPP lalu impor `database.sql`. |
| Halaman putih / error 500 | Pastikan folder berada di `htdocs`, PHP 8 aktif, dan ekstensi `pdo_mysql` aktif. Cek pesan error di `C:\xampp\apache\logs\error.log` atau `C:\xampp\php\logs\php_error_log`. |
| Data tidak dapat dihapus | Data masih dipakai oleh tabel lain (misalnya buku masih punya eksemplar, anggota masih punya peminjaman). Hapus data turunannya lebih dulu. |
| Eksemplar tidak muncul di form peminjaman | Eksemplar sedang dipinjam atau kondisinya `Rusak Berat`. Kembalikan bukunya atau ubah kondisinya lewat menu **Eksemplar**. |
| Tampilan berantakan | Lakukan muat ulang paksa (Ctrl + F5) agar file `assets/style.css` terbaru terbaca. |
| Ingin mengulang dari data awal | Impor ulang `database.sql` melalui phpMyAdmin. Semua data akan kembali ke data awal. |

---

## 9. Mode Demo Tanpa Database (untuk Vercel atau hosting tanpa MySQL)

Aplikasi memilih mode sendiri saat halaman dibuka:

| Kondisi | Mode | Data disimpan di |
|---------|------|------------------|
| MySQL di `localhost` bisa dihubungi | Database (normal) | MySQL `db_perpustakaan` |
| MySQL tidak ada | Demo | Cookie browser |

Mode bisa dipaksa dengan environment variable `DB_MODE=demo` atau `DB_MODE=mysql`.

Pada mode demo, `config/demo_pdo.php` membuat database **SQLite di memori** dengan 7 tabel yang sama, lalu isinya disimpan ke cookie `demo_db` (gzip + base64) setiap kali halaman selesai. Session login juga disimpan di cookie yang sama, sehingga aplikasi tetap jalan di hosting serverless yang servernya berganti-ganti. Tidak ada file yang ditulis, jadi tidak butuh MySQL dan tidak butuh folder yang bisa ditulis.

File yang dipakai mode demo:

- `config/mode.php` — memilih mode database atau demo.
- `config/demo.php` — cookie, session, dan penyimpanan data demo.
- `config/demo_pdo.php` — database SQLite di memori, struktur 7 tabel, dan data contoh.
- `Dockerfile` dan `Caddyfile` — untuk deploy ke Vercel (preset Container).

Batasan mode demo:

- Data tersimpan per browser. Dua pengunjung tidak saling melihat datanya.
- Ukuran cookie sekitar 4 KB, cukup untuk puluhan baris tambahan. Kalau penuh, perubahan terakhir tidak disimpan.
- Untuk kembali ke data awal: hapus cookie `demo_db` di browser, atau buka dengan jendela penyamaran.

### Langkah unggah ke Vercel

1. Buat akun di `https://vercel.com`.
2. Pasang Node.js, lalu di terminal: `npm i -g vercel`.
3. Masuk dengan `vercel login`.
4. Buka folder proyek ini di terminal (folder yang berisi `Dockerfile` dan `Caddyfile`).
5. Jalankan `vercel deploy --prod`, lalu jawab pertanyaan yang muncul.
6. Vercel mendeteksi `Dockerfile` dan memakai preset **Container**. Alamat situs menjadi `https://nama-proyek.vercel.app`.

Bisa juga lewat GitHub: unggah folder ini ke sebuah repository, lalu pilih **Add New Project** di Vercel dan impor repository tersebut.

Catatan keamanan: karena seluruh folder dipakai sebagai akar situs, file seperti `database.sql` bisa diunduh orang lain. Hapus file itu dari folder sebelum deploy demo, atau letakkan aplikasi di subfolder `public/` bila ingin lebih rapat.
