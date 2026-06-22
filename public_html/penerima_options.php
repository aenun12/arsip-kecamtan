<?php
// penerima_options.php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,   // true jika sudah HTTPS
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

header('Content-Type: application/json; charset=utf-8');

// pakai konfigurasi database yang sama dengan file lain
require __DIR__ . '/db.php';

if (!$conn instanceof mysqli) {
    http_response_code(500);
    echo json_encode(['error' => 'Koneksi database gagal'], JSON_UNESCAPED_UNICODE);
    exit;
}

// username dari session (sudah dipakai juga di dashboard.php)
$currentUser = $_SESSION['username'] ?? null;

// fallback kalau session kosong → tetap kirim penerima default
if (!$currentUser) {
    echo json_encode([
        'id'   => null,
        'nama' => 'Camat Kecamatan Tanjungsari',
        'role' => 'Camat',
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// cari user di tabel pengguna (case-insensitive)
$stmt = $conn->prepare("SELECT id, nama, role FROM pengguna WHERE LOWER(username) = LOWER(?) LIMIT 1");
if (!$stmt) {
    echo json_encode([
        'id'   => null,
        'nama' => 'Camat Kecamatan Tanjungsari',
        'role' => 'Camat',
        'debug' => 'Prepare statement gagal'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

$stmt->bind_param('s', $currentUser);
$stmt->execute();
$res = $stmt->get_result();
$userData = $res->fetch_assoc();
$stmt->close();
$conn->close();

// jika tidak ketemu di tabel pengguna → pakai default Camat
if (!$userData) {
    echo json_encode([
        'id'   => null,
        'nama' => 'Camat Kecamatan Tanjungsari',
        'role' => 'Camat',
        'debug' => "User '$currentUser' tidak ditemukan"
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// kalau ketemu, kirim nama & role dari tabel pengguna
echo json_encode([
    'id'   => (int)$userData['id'],
    'nama' => $userData['nama'],
    'role' => $userData['role'],
], JSON_UNESCAPED_UNICODE);
