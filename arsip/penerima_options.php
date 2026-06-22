<?php
session_start();
header('Content-Type: application/json');

require_once __DIR__ . '/db.php';
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Koneksi gagal"]);
    exit;
}

$currentUser = $_SESSION['username'] ?? null;
if (!$currentUser) {
    echo json_encode(["error" => "Session kosong"], JSON_PRETTY_PRINT);
    exit;
}

// Debug: tampilkan username session
// Hapus ini setelah sudah jalan
// --------------------------------
file_put_contents("debug_penerima.log", date("Y-m-d H:i:s")." | Session username: $currentUser\n", FILE_APPEND);
// --------------------------------

// Query case-insensitive
$stmt = $conn->prepare("SELECT id, nama, role FROM pengguna WHERE LOWER(username) = LOWER(?)");
$stmt->bind_param("s", $currentUser);
$stmt->execute();
$result = $stmt->get_result();
$userData = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$userData) {
    echo json_encode(["debug" => "User '$currentUser' tidak ditemukan di tabel pengguna"], JSON_PRETTY_PRINT);
    exit;
}

// Jika ditemukan
echo json_encode([
    "id"   => $userData['id'],
    "nama" => $userData['nama'],
    "role" => $userData['role']
], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
