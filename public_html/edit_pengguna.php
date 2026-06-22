<?php
session_start();
require "db.php";

if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Akses ditolak');
}

$id = (int)($_GET['id'] ?? 0);

$stmt = $conn->prepare("
    SELECT *
    FROM pengguna
    WHERE id=?
");

$stmt->bind_param("i",$id);
$stmt->execute();

$user = $stmt->get_result()->fetch_assoc();

if (!$user) {
    die('Data tidak ditemukan');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $nama     = trim($_POST['nama']);
    $email    = trim($_POST['email']);
    $role     = trim($_POST['role']);
    $seksi_id = (int)$_POST['seksi_id'];

    $stmt = $conn->prepare("
        UPDATE pengguna
        SET
            username=?,
            email=?,
            nama=?,
            role=?,
            seksi_id=?
        WHERE id=?
    ");

    $stmt->bind_param(
        "ssssii",
        $username,
        $email,
        $nama,
        $role,
        $seksi_id,
        $id
    );

    $stmt->execute();

    header("Location: pengguna.php");
    exit;
}
?>