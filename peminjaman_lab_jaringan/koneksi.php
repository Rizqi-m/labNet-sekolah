<?php
// Koneksi database - Sistem Peminjaman Laboratorium Jaringan Sekolah
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
date_default_timezone_set('Asia/Jakarta');

$host     = "localhost";
$user     = "root";
$password = "";
$database = "db_lab_jaringan";

try {
    $koneksi = mysqli_connect($host, $user, $password, $database);
    mysqli_set_charset($koneksi, 'utf8mb4');
    mysqli_query($koneksi, "SET time_zone = '+07:00'");   // samakan dengan WIB
} catch (mysqli_sql_exception $e) {
    die("Koneksi gagal: " . $e->getMessage() . " - pastikan database db_lab_jaringan sudah di-import.");
}
