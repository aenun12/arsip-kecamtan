<?php 
include "koneksi.php"; ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Tambah Surat Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body>
<div class="container mt-4">
    <h3>Tambah Surat Masuk</h3>
    <form action="" method="POST">
        <div class="mb-3">
            <label>No. Surat</label>
            <input type="text" name="no_surat" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Perihal</label>
            <input type="text" name="perihal" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Asal Surat</label>
            <input type="text" name="asal_surat" class="form-control" required>
        </div>
        <div class="mb-3">
            <label>Tanggal Surat</label>
            <input type="date" name="tanggal_surat" class="form-control" required>
        </div>
        <button type="submit" name="simpan" class="btn btn-success">Simpan</button>
        <a href="surat_masuk.php" class="btn btn-secondary">Kembali</a>
    </form>
</div>
<?php
if (isset($_POST['simpan'])) {
    $no_surat = $_POST['no_surat'];
    $perihal  = $_POST['perihal'];
    $asal     = $_POST['asal_surat'];
    $tgl      = $_POST['tanggal_surat'];

    mysqli_query($conn, "INSERT INTO surat_masuk (no_surat, perihal, asal_surat, tanggal_surat) 
                         VALUES ('$no_surat','$perihal','$asal','$tgl')");
    echo "<script>alert('Data berhasil disimpan');window.location='surat_masuk.php';</script>";
}
?>
</body>
</html>
