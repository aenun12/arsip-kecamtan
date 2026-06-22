<?php
// generate_password.php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['password'])) {
    $password = trim($_POST['password']);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    echo "<h3>Password Asli:</h3><code>$password</code>";
    echo "<h3>Hash Bcrypt:</h3><code>$hash</code>";
    echo "<p>Salin hash ini dan update ke tabel <strong>pengguna.password</strong> di phpMyAdmin.</p>";
    echo "<hr><a href='generate_password.php'>Coba Lagi</a>";
    exit;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Generate Password Hash</title>
</head>
<body style="font-family: Arial; max-width: 400px; margin: 50px auto;">
    <h2>Generate Password Hash</h2>
    <form method="post">
        <label>Masukkan password baru:</label><br><br>
        <input type="text" name="password" required style="width:100%;padding:8px;">
        <br><br>
        <button type="submit" style="padding:10px 20px;">Generate</button>
    </form>
</body>
</html>
