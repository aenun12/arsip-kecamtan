<?php
include "koneksi.php";

$id = $_GET['id'];
$data = mysqli_query($koneksi, "SELECT * FROM pengguna WHERE id='$id'");
$row = mysqli_fetch_assoc($data);

if (isset($_POST['update'])) {
    $username = $_POST['username'];
    $password = $_POST['password']; // sebaiknya gunakan password_hash()
    $nama = $_POST['nama'];
    $level = $_POST['level'];

    mysqli_query($koneksi, "UPDATE pengguna SET 
        username='$username',
        password='$password',
        nama='$nama',
        level='$level'
        WHERE id='$id'
    ");

    header("Location: pengguna.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Edit Pengguna</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
    <h2>Edit Data Pengguna</h2>
    <form method="post">
        <div class="mb-3">
            <label>Username</label>
            <input type="text" name="username" class="form-control" value="<?php echo $row['username']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="text" name="password" class="form-control" value="<?php echo $row['password']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" value="<?php echo $row['nama']; ?>" required>
        </div>
        <div class="mb-3">
            <label>Level</label>
            <select name="level" class="form-control" required>
                <option value="Admin" <?php if($row['level']=='Admin') echo 'selected'; ?>>Admin</option>
                <option value="User" <?php if($row['level']=='User') echo 'selected'; ?>>User</option>
            </select>
        </div>
        <button type="submit" name="update" class="btn btn-primary">Update</button>
        <a href="pengguna.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
</body>
</html>
