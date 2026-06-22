<?php
session_start();
require "db.php";

if (($_SESSION['role'] ?? '') !== 'admin') {
    die('Akses ditolak');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $username = trim($_POST['username']);
    $nama     = trim($_POST['nama']);
    $email    = trim($_POST['email']);
    $role     = trim($_POST['role']);
    $seksi_id = (int)$_POST['seksi_id'];
    $password = $_POST['password'];

    if (
        $username === '' ||
        $nama === '' ||
        $email === '' ||
        $password === ''
    ) {
        die('Data belum lengkap');
    }

    $hash = password_hash($password, PASSWORD_ARGON2ID);

    $stmt = $conn->prepare("
        INSERT INTO pengguna
        (
            username,
            password_hash,
            email,
            password,
            seksi_id,
            nama,
            role
        )
        VALUES
        (
            ?, ?, ?, ?, ?, ?, ?
        )
    ");

    $stmt->bind_param(
        "ssssiss",
        $username,
        $hash,
        $email,
        $password,
        $seksi_id,
        $nama,
        $role
    );

    $stmt->execute();

    header("Location: pengguna.php");
    exit;
}
?>

<form method="post">

    <input type="text" name="username" placeholder="Username" required>

    <input type="text" name="nama" placeholder="Nama" required>

    <input type="email" name="email" placeholder="Email" required>

    <input type="password" name="password" placeholder="Password" required>

    <select name="role">
        <option value="user">User</option>
        <option value="petugas">Petugas</option>
        <option value="admin">Admin</option>
    </select>

    <select name="seksi_id">

        <?php

        $q = mysqli_query($conn,"
            SELECT id,nama
            FROM seksi
            ORDER BY nama
        ");

        while($s = mysqli_fetch_assoc($q))
        {
            echo '<option value="'.$s['id'].'">'.$s['nama'].'</option>';
        }

        ?>

    </select>

    <button type="submit">
        Simpan
    </button>

</form>