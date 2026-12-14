-- =============================================================================
-- Database: db_karyawan
-- Sistem Manajemen Data Karyawan & Pengajuan Cuti (PHP 5.6 / MySQL InnoDB)
-- =============================================================================

CREATE DATABASE IF NOT EXISTS `db_karyawan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_karyawan`;

-- -----------------------------------------------------------------------------
-- Hapus tabel jika sudah ada (urutan memperhatikan foreign key)
-- -----------------------------------------------------------------------------
DROP TABLE IF EXISTS `pengajuan_cuti`;
DROP TABLE IF EXISTS `karyawan`;
DROP TABLE IF EXISTS `departemen`;

-- -----------------------------------------------------------------------------
-- 1. Tabel Master Pendukung: departemen
-- -----------------------------------------------------------------------------
CREATE TABLE `departemen` (
  `id_departemen` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_departemen` VARCHAR(10) NOT NULL,
  `nama_departemen` VARCHAR(100) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_departemen`),
  UNIQUE KEY `uq_departemen_kode` (`kode_departemen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. Tabel Utama: karyawan
-- -----------------------------------------------------------------------------
CREATE TABLE `karyawan` (
  `id_karyawan` INT(11) NOT NULL AUTO_INCREMENT,
  `nik` VARCHAR(20) NOT NULL,
  `nama_lengkap` VARCHAR(150) NOT NULL,
  `email` VARCHAR(100) NOT NULL,
  `no_telepon` VARCHAR(15) NOT NULL,
  `id_departemen` INT(11) NOT NULL,
  `jabatan` VARCHAR(100) NOT NULL,
  `tanggal_masuk` DATE NOT NULL,
  `gaji_pokok` DECIMAL(12,2) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_karyawan`),
  UNIQUE KEY `uq_karyawan_nik` (`nik`),
  UNIQUE KEY `uq_karyawan_email` (`email`),
  KEY `idx_karyawan_departemen` (`id_departemen`),
  CONSTRAINT `fk_karyawan_departemen`
    FOREIGN KEY (`id_departemen`) REFERENCES `departemen` (`id_departemen`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. Tabel Transaksi: pengajuan_cuti
-- -----------------------------------------------------------------------------
CREATE TABLE `pengajuan_cuti` (
  `id_cuti` INT(11) NOT NULL AUTO_INCREMENT,
  `kode_transaksi` VARCHAR(25) NOT NULL,
  `id_karyawan` INT(11) NOT NULL,
  `tanggal_pengajuan` DATE NOT NULL,
  `tanggal_mulai` DATE NOT NULL,
  `tanggal_selesai` DATE NOT NULL,
  `jumlah_hari` INT(3) NOT NULL,
  `jenis_cuti` ENUM('Tahunan','Sakit','Izin Khusus') NOT NULL,
  `keterangan` TEXT NOT NULL,
  `status` ENUM('Disetujui','Pending','Ditolak') NOT NULL DEFAULT 'Disetujui',
  PRIMARY KEY (`id_cuti`),
  UNIQUE KEY `uq_pengajuan_cuti_kode` (`kode_transaksi`),
  KEY `idx_pengajuan_cuti_karyawan` (`id_karyawan`),
  KEY `idx_pengajuan_cuti_tanggal` (`tanggal_mulai`, `tanggal_selesai`),
  CONSTRAINT `fk_pengajuan_cuti_karyawan`
    FOREIGN KEY (`id_karyawan`) REFERENCES `karyawan` (`id_karyawan`)
    ON UPDATE CASCADE
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- Seed Data
-- =============================================================================

-- Data Awal: departemen (4 divisi)
INSERT INTO `departemen` (`id_departemen`, `kode_departemen`, `nama_departemen`) VALUES
(1, 'IT', 'Information Technology'),
(2, 'HRD', 'Human Resources'),
(3, 'FIN', 'Finance & Accounting'),
(4, 'OPS', 'Operations');

-- Data Awal: karyawan (6 karyawan aktif tersebar di berbagai departemen)
INSERT INTO `karyawan` (`id_karyawan`, `nik`, `nama_lengkap`, `email`, `no_telepon`, `id_departemen`, `jabatan`, `tanggal_masuk`, `gaji_pokok`) VALUES
(1, 'IWS-2023-001', 'Budi Santoso', 'budi.santoso@iwsteel.co.id', '081234567890', 1, 'Senior Software Engineer', '2023-01-15', 12500000.00),
(2, 'IWS-2023-002', 'Siti Rahmawati', 'siti.rahmawati@iwsteel.co.id', '081345678901', 2, 'HR Business Partner', '2023-03-10', 9500000.00),
(3, 'IWS-2024-003', 'Andi Wijaya', 'andi.wijaya@iwsteel.co.id', '082198765432', 3, 'Senior Accountant', '2024-02-01', 8750000.00),
(4, 'IWS-2024-004', 'Dewi Lestari', 'dewi.lestari@iwsteel.co.id', '085612345678', 4, 'Production Supervisor', '2024-06-20', 9000000.00),
(5, 'IWS-2025-005', 'Rizky Pratama', 'rizky.pratama@iwsteel.co.id', '087811223344', 1, 'System Administrator', '2025-01-08', 8200000.00),
(6, 'IWS-2025-006', 'Nadia Putri', 'nadia.putri@iwsteel.co.id', '089955667788', 4, 'Quality Control Specialist', '2025-04-12', 7800000.00);

-- Data Awal: pengajuan_cuti (6 transaksi contoh pada rentang tanggal bervariasi)
INSERT INTO `pengajuan_cuti` (`id_cuti`, `kode_transaksi`, `id_karyawan`, `tanggal_pengajuan`, `tanggal_mulai`, `tanggal_selesai`, `jumlah_hari`, `jenis_cuti`, `keterangan`, `status`) VALUES
(1, 'CT-20261005-001', 1, '2026-10-05', '2026-10-12', '2026-10-14', 3, 'Tahunan', 'Cuti tahunan keperluan keluarga di luar kota.', 'Disetujui'),
(2, 'CT-20261018-001', 2, '2026-10-18', '2026-10-19', '2026-10-20', 2, 'Sakit', 'Demam tinggi dan istirahat sesuai surat dokter.', 'Disetujui'),
(3, 'CT-20261102-001', 3, '2026-11-02', '2026-11-09', '2026-11-09', 1, 'Izin Khusus', 'Mengurus perpanjangan dokumen kependudukan.', 'Disetujui'),
(4, 'CT-20261115-001', 4, '2026-11-15', '2026-11-23', '2026-11-27', 5, 'Tahunan', 'Liburan tahunan bersama keluarga.', 'Disetujui'),
(5, 'CT-20261201-001', 5, '2026-12-01', '2026-12-03', '2026-12-04', 2, 'Sakit', 'Pemulihan pasca pemeriksaan kesehatan.', 'Pending'),
(6, 'CT-20261210-001', 6, '2026-12-10', '2026-12-21', '2026-12-23', 3, 'Tahunan', 'Cuti akhir tahun.', 'Disetujui');
