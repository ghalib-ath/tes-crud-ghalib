<?php
require_once dirname(__DIR__) . '/config/koneksi.php';
require_once dirname(__DIR__) . '/config/helpers.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    redirect_with_flash('index.php', 'error', 'Parameter ID karyawan tidak valid.');
}

$checkRes = mysql_query("SELECT id_karyawan, nama_lengkap FROM karyawan WHERE id_karyawan = $id", $koneksi);
if (!$checkRes || mysql_num_rows($checkRes) === 0) {
    redirect_with_flash('index.php', 'error', 'Data karyawan tidak ditemukan atau sudah dihapus.');
}

$karyawan = mysql_fetch_array($checkRes, MYSQL_ASSOC);

if (mysql_query("DELETE FROM karyawan WHERE id_karyawan = $id", $koneksi)) {
    redirect_with_flash('index.php', 'success', 'Data karyawan "' . $karyawan['nama_lengkap'] . '" berhasil dihapus.');
} else {
    redirect_with_flash('index.php', 'error', 'Gagal menghapus data karyawan: ' . mysql_error($koneksi));
}
