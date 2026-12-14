# Sistem Manajemen Data Karyawan & Pengajuan Cuti (PHP 5.6 + MySQL)

Aplikasi web berbasis **PHP 5.6** dan **MySQL/MariaDB** untuk pengelolaan data master karyawan (*Master CRUD*) dan pencatatan transaksi pengajuan cuti karyawan dengan proteksi terhadap *SQL Injection* serta *Cross-Site Scripting* (XSS).

---

## Daftar Fitur

1. **Dashboard Utama (`index.php`)**
   - Ringkasan statistik total departemen, total karyawan, total transaksi cuti, dan total akumulasi hari cuti.
   - Rekap sebaran karyawan per departemen dan 5 transaksi pengajuan cuti terbaru.
2. **Verifikasi Environment & Koneksi (`info.php`, `config/koneksi.php`)**
   - Halaman `info.php` menampilkan `phpinfo()` untuk memverifikasi PHP 5.6 dan ekstensi legacy `mysql`.
   - Koneksi menggunakan `mysql_connect()` dan `mysql_select_db()` dengan pesan error yang informatif.
3. **Master Data Karyawan (`karyawan/`)**
   - **Daftar Karyawan (`karyawan/index.php`):** Menampilkan data karyawan dengan `INNER JOIN` ke tabel `departemen`, pencarian berdasarkan Nama/NIK, filter dropdown Departemen, serta sorting tabel per kolom.
   - **Tambah Karyawan (`karyawan/tambah.php`):** Dropdown departemen dinamis (*searchable select* min. 2 huruf), validasi karakter `oninput` dan sisi server.
   - **Edit Karyawan (`karyawan/edit.php`):** Form *pre-filled* beserta opsi departemen terpilih otomatis (`<option selected>`), validasi keunikan NIK & email mengecualikan ID karyawan yang sedang diedit.
   - **Hapus Karyawan (`karyawan/hapus.php`):** Dialog konfirmasi JavaScript sebelum menghapus data di database.
4. **Transaksi Pengajuan Cuti (`cuti/`)**
   - **Form Pengajuan Cuti (`cuti/tambah.php`):** Dropdown karyawan *searchable select* (`NIK - Nama Lengkap (Departemen)`), auto-generate `kode_transaksi` (`CT-YYYYMMDD-NNN`), perhitungan otomatis `jumlah_hari` inklusif, status awal otomatis `Pending`, validasi rentang tanggal, serta pencegahan jadwal cuti tumpang tindih (*overlapping*).
   - **Daftar & Rekap Cuti (`cuti/index.php`):** Join 3 tabel (`pengajuan_cuti`, `karyawan`, `departemen`), tombol aksi **Approve** / **Tolak** untuk transaksi berstatus `Pending`, filter rentang tanggal (`tanggal_mulai` atau `tanggal_pengajuan`), sorting per kolom, dan baris total (`<tfoot>`) untuk jumlah transaksi serta akumulasi hari cuti sesuai filter aktif.
5. **Keamanan & Validasi Sisi Server**
   - Casting eksplisit `(int)` untuk seluruh parameter ID pada `GET`.
   - Sanitasi input query menggunakan `mysql_real_escape_string(trim(...))`.
   - Escape seluruh output HTML menggunakan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
   - Validasi format email (`filter_var`), telepon numerik 10-15 digit (`ctype_digit`), gaji positif (`is_numeric`), aturan karakter untuk NIK/Nama/Jabatan, dan tanggal kalender valid (`checkdate`) dengan pemilihan kalender penuh pada seluruh input tanggal.

---

## Spesifikasi Environment

- **Web Server & Runtime:** XAMPP 5.6.x (Apache + PHP 5.6.x + MySQL/MariaDB)
- **Ekstensi Database:** Legacy `mysql` (`mysql_connect`, `mysql_select_db`, `mysql_query`, `mysql_fetch_array`, `mysql_real_escape_string`)
- **URL Lokal Default:** `http://localhost/test-crud-ghalib/`

---

## Struktur Proyek

```text
test-crud-ghalib/
├── assets/
│   └── style.css
├── config/
│   ├── helpers.php
│   └── koneksi.php
├── cuti/
│   ├── index.php
│   └── tambah.php
├── database/
│   └── db_karyawan.sql
├── karyawan/
│   ├── _form.php
│   ├── edit.php
│   ├── hapus.php
│   ├── index.php
│   └── tambah.php
├── index.php
├── info.php
└── README.md
```

---

## Struktur Tabel Database (`db_karyawan` - InnoDB)

1. **`departemen`** (Master Pendukung): `id_departemen` (PK), `kode_departemen` (UNIQUE), `nama_departemen`, `created_at`.
2. **`karyawan`** (Master Utama): `id_karyawan` (PK), `nik` (UNIQUE), `nama_lengkap`, `email` (UNIQUE), `no_telepon`, `id_departemen` (FK -> `departemen` `ON UPDATE CASCADE ON DELETE RESTRICT`), `jabatan`, `tanggal_masuk`, `gaji_pokok`, `created_at`.
3. **`pengajuan_cuti`** (Transaksi): `id_cuti` (PK), `kode_transaksi` (UNIQUE), `id_karyawan` (FK -> `karyawan` `ON UPDATE CASCADE ON DELETE CASCADE`), `tanggal_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `jenis_cuti`, `keterangan`, `status` (default `Pending`).

---

## Langkah Instalasi & Menjalankan Aplikasi

1. Letakkan folder proyek ke dalam direktori `htdocs/` XAMPP dengan nama `test-crud-ghalib`, lalu pastikan Apache dan MySQL pada XAMPP 5.6 sudah dijalankan.
2. Impor file `database/db_karyawan.sql` ke MySQL/MariaDB (melalui phpMyAdmin atau CLI):
   ```powershell
   Get-Content database\db_karyawan.sql | mysql -u root
   ```
3. Periksa pengaturan host/port/user/password pada `config/koneksi.php` agar sesuai dengan konfigurasi MySQL lokal Anda (misal `localhost` port standar `3306`, atau sesuaikan bila memakai port kustom).
4. Verifikasi PHP 5.6 dan ekstensi `mysql` dengan membuka `http://localhost/test-crud-ghalib/info.php`.
5. Buka aplikasi melalui browser di `http://localhost/test-crud-ghalib/`.
