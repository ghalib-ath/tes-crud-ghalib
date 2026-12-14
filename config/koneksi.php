<?php
/**
 * Konfigurasi koneksi database MySQL menggunakan ekstensi legacy mysql_* (PHP 5.6).
 */

error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);
date_default_timezone_set('Asia/Jakarta');

if (session_id() === '') {
    session_start();
}

$db_host = '127.0.0.1:3308';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_karyawan';

$koneksi = @mysql_connect($db_host, $db_user, $db_pass);
if (!$koneksi) {
    header('Content-Type: text/html; charset=UTF-8', true, 500);
    die(
        '<div style="font-family:sans-serif;max-width:640px;margin:40px auto;padding:20px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:8px;">'
        . '<h2 style="margin-top:0;">Koneksi Database Gagal</h2>'
        . '<p>Tidak dapat terhubung ke server MySQL di <code>' . htmlspecialchars($db_host, ENT_QUOTES, 'UTF-8') . '</code>.</p>'
        . '<p><strong>Detail Error:</strong> ' . htmlspecialchars(mysql_error(), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>Pastikan service MySQL di XAMPP Control Panel sudah aktif dan port sesuai.</p>'
        . '</div>'
    );
}

$db_selected = @mysql_select_db($db_name, $koneksi);
if (!$db_selected) {
    header('Content-Type: text/html; charset=UTF-8', true, 500);
    die(
        '<div style="font-family:sans-serif;max-width:640px;margin:40px auto;padding:20px;border:1px solid #fecaca;background:#fef2f2;color:#991b1b;border-radius:8px;">'
        . '<h2 style="margin-top:0;">Pemilihan Database Gagal</h2>'
        . '<p>Database <code>' . htmlspecialchars($db_name, ENT_QUOTES, 'UTF-8') . '</code> tidak ditemukan atau tidak dapat diakses.</p>'
        . '<p><strong>Detail Error:</strong> ' . htmlspecialchars(mysql_error($koneksi), ENT_QUOTES, 'UTF-8') . '</p>'
        . '<p>Silakan impor file <code>database/db_karyawan.sql</code> terlebih dahulu.</p>'
        . '</div>'
    );
}

if (!@mysql_set_charset('utf8mb4', $koneksi)) {
    @mysql_query("SET NAMES 'utf8mb4'", $koneksi);
}
