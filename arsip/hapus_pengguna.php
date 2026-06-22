<?php
//E:\XAMPP\htdocs\arsipkec.my.id\arsip\hapus_pengguna.php
session_start();
require "db.php";
require "rbac.php";
if (!isSuperAdmin($conn)) {
    http_response_code(403);
    exit('Akses ditolak');
}

$id = (int)($_GET['id'] ?? 0);

if ($id <= 0) {
    die('ID tidak valid');
}

$stmt = $conn->prepare("
    DELETE FROM pengguna
    WHERE id=?
");

$stmt->bind_param("i",$id);

$stmt->execute();

header("Location: pengguna.php");
exit;