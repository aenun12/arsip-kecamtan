<?php
require_once 'db.php';

if (isset($_POST['simpan'])) {
    $nama = $_POST['nama'];
    $jabatan = $_POST['jabatan']; // untuk real project sebaiknya gunakan password_hash()
    $rolle = $_POST['rolle'];
    $email = $_POST['email'];
    $alamat = $_POST['alamat'];
    $kecamatan = $_POST['kecamatan'];
    $kelurahan = $_POST['kelurahan'];
    $rt = $_POST['rt'];
    $rw = $_POST['rw'];
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $kontak = $_POST['kontak'];


    mysqli_query($koneksi, "INSERT INTO pengguna (nama, rolle, jabatan, email, alamat, kecamatan, kelurahan, rt, rw, password, confirm_password, kontak) VALUES ('$nama','$jabatan','$rolle','$email','$alamat','$kecamatan','$kelurahan','$rt','$rw','$password','$confirm_password','$kontak')");
    header("Location: pengguna.php");
}
?>

<!DOCTYPE html>
<html>
<head>
    <title>Tambah Pengguna</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body>
<div class="container mt-4">
    <h2>Tambah Data Pengguna</h2>
    <form method="post">
        <div class="mb-3">
            <label>Nama</label>
            <input type="text" name="nama" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Jabatan</label>
            <select name="level" class="form-control" required>
                <option value="Admin">Admin</option>
                <option value="User">User</option>
            </select>
        </div>
        <div class="mb-3">
            <label>Role</label>
            <input type="text" name="rolle" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Email</label>
            <input type="text" name="rolle" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Alamat</label>
            <input type="text" name="rolle" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Kecamatan</label>
            <input type="text" name="kecamatan" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Kelurahan</label>
            <input type="text" name="kelurahan" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>RT</label>
            <input type="text" name="rt" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>RW</label>
            <input type="text" name="rw" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Password</label>
            <input type="text" name="password" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Confirm Password</label>
            <input type="text" name="confirm_password" class="form-control" required>
        </div>
        <button type="submit" name="simpan" class="btn btn-success">Simpan</button>
        <a href="pengguna.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
</body>
</html>
