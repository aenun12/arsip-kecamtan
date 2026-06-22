<?php
// db.php — koneksi tunggal untuk semua file

declare(strict_types=1);

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$hostName = $_SERVER['HTTP_HOST'] ?? '';

if (in_array($hostName, ['localhost', '127.0.0.1'], true)) {
    // ===== LOKAL (XAMPP) =====
    $DB_HOST = 'localhost';
    $DB_USER = 'root';
    $DB_PASS = '';
    $DB_NAME = 'arsip_kecamatan';
} else {
    // ===== HOSTING (CLOUDHEBAT) =====
    $DB_HOST = 'localhost';
    $DB_USER = 'xhzhjhcq_arsip';      // username dari layar Cloudhebat
    $DB_PASS = 'arsip123456789';      // password DB (ganti kalau kamu ubah)
    $DB_NAME = 'xhzhjhcq_arsip';      // nama database
}

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
$conn->set_charset('utf8