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
   - **Daftar Karyawan (`karyawan/index.php`):** Menampilkan data karyawan dengan `INNER JOIN` ke tabel `departemen`, pencarian berdasarkan Nama/NIK, dan filter dropdown Departemen.
   - **Tambah Karyawan (`karyawan/tambah.php`):** Dropdown departemen dinamis dari database, validasi input ketat sisi server.
   - **Edit Karyawan (`karyawan/edit.php`):** Form *pre-filled* beserta opsi departemen terpilih otomatis (`<option selected>`), validasi keunikan NIK & email mengecualikan ID karyawan yang sedang diedit.
   - **Hapus Karyawan (`karyawan/hapus.php`):** Dialog konfirmasi JavaScript sebelum menghapus data di database.
4. **Transaksi Pengajuan Cuti (`cuti/`)**
   - **Form Pengajuan Cuti (`cuti/tambah.php`):** Dropdown karyawan (`NIK - Nama Lengkap (Departemen)`), auto-generate `kode_transaksi` (`CT-YYYYMMDD-NNN`), perhitungan otomatis `jumlah_hari` inklusif, validasi rentang tanggal, serta pencegahan jadwal cuti tumpang tindih (*overlapping*).
   - **Daftar & Rekap Cuti (`cuti/index.php`):** Join 3 tabel (`pengajuan_cuti`, `karyawan`, `departemen`), filter rentang tanggal (`tanggal_mulai` atau `tanggal_pengajuan`), dan baris total (`<tfoot>`) untuk jumlah transaksi serta akumulasi hari cuti sesuai filter aktif.
5. **Keamanan & Validasi Sisi Server**
   - Casting eksplisit `(int)` untuk seluruh parameter ID pada `GET`.
   - Sanitasi input query menggunakan `mysql_real_escape_string(trim(...))`.
   - Escape seluruh output HTML menggunakan `htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`.
   - Validasi format email (`filter_var`), telepon numerik 10-15 digit (`ctype_digit`), gaji positif (`is_numeric`), dan tanggal kalender valid (`checkdate`).

---

## Spesifikasi Environment

- **Web Server & Runtime:** XAMPP 5.6.x (Apache + PHP 5.6.40 + MariaDB 10.1.38)
- **Ekstensi Database:** Legacy `mysql` (`mysql_connect`, `mysql_select_db`, `mysql_query`, `mysql_fetch_array`, `mysql_real_escape_string`)
- **Konfigurasi Port Lokal (XAMPP):**
  - Apache: `8056` (`http://localhost:8056/iwsteel_employee_management/`)
  - MySQL/MariaDB: `127.0.0.1:3308` (sesuaikan di `config/koneksi.php` bila menggunakan port standar `3306`)

---

## Struktur Proyek

```text
iwsteel_employee_management/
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
3. **`pengajuan_cuti`** (Transaksi): `id_cuti` (PK), `kode_transaksi` (UNIQUE), `id_karyawan` (FK -> `karyawan` `ON UPDATE CASCADE ON DELETE CASCADE`), `tanggal_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `jenis_cuti`, `keterangan`, `status`.

---

## Langkah Instalasi & Menjalankan Aplikasi

1. Pastikan Apache dan MySQL pada XAMPP 5.6 sudah dijalankan.
2. Impor file `database/db_karyawan.sql` ke MySQL/MariaDB (melalui phpMyAdmin atau CLI):
   ```powershell
   Get-Content database\db_karyawan.sql | C:\xampp56\mysql\bin\mysql.exe -h 127.0.0.1 -P 3308 -u root
   ```
3. Periksa pengaturan host/port/user/password pada `config/koneksi.php` (default saat ini: host `127.0.0.1:3308`, user `root`, password kosong, database `db_karyawan`).
4. Verifikasi PHP 5.6 dan ekstensi `mysql` dengan membuka `http://localhost:8056/iwsteel_employee_management/info.php`.
5. Buka aplikasi melalui browser di `http://localhost:8056/iwsteel_employee_management/`.
