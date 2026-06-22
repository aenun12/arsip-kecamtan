<?php
// simpan_arsip.php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT); // Aktifkan error reporting
$conn = new mysqli("localhost", "root", "", "arsip_kecamatan");
if ($conn->connect_error) die("Koneksi gagal: " . $conn->connect_error);

// Ambil data dari form
$kategori      = $_POST['kategori'] ?? '';
$tipe          = $_POST['tipe'] ?? '';
$nomor_surat   = $_POST['nomor_surat'] ?? '';
$judul_lv1     = $_POST['judul_lv1'] ?? '';
$judul_surat   = $_POST['judul_surat'] ?? $_POST['judul_manual'] ?? '';
$perihal       = $_POST['perihal'] ?? '';
$penerima      = ($_POST['penerima'] == 'lainnya') ? ($_POST['penerima_manual'] ?? '') : ($_POST['penerima'] ?? '');
$pembuat_lv1   = $_POST['pembuat_lv1'] ?? '';
$pembuat       = $_POST['pembuat'] ?? $_POST['pembuat_lainnya'] ?? '';
$tanggal_surat = $_POST['tanggal_surat'] ?? date('Y-m-d');

// Validasi sederhana
if (empty($kategori) || empty($tipe) || empty($nomor_surat) || empty($judul_surat)) {
    die("<script>alert('⚠️ Lengkapi semua data wajib diisi');history.back();</script>");
}

// Simpan ke tabel data_arsip
$stmt = $conn->prepare("INSERT INTO data_arsip 
    (kategori, tipe, nomor_surat, judul, perihal, penerima, pembuat, tanggal, link) 
    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");

$link = ''; // kalau tidak ada link file, isi kosong dulu
$stmt->bind_param("sssssssss", 
    $kategori, $tipe, $nomor_surat, $judul_surat, $perihal, $penerima, $pembuat, $tanggal_surat, $link);

if ($stmt->execute()) {
    $data_arsip_id = $stmt->insert_id;
    $stmt->close();

    // Simpan ke tabel laporan sesuai kategori
    if ($kategori === 'surat_masuk') {
        $stmt = $conn->prepare("INSERT INTO laporan_surat_masuk 
            (data_arsip_id, tanggal_masuk_surat, kode_surat, tanggal_surat, pengirim, perihal, disposisi, ringkasan, keterangan)
            VALUES (?, ?, '', ?, ?, ?, '', '', '')");
        $stmt->bind_param("issss", $data_arsip_id, $tanggal_surat, $tanggal_surat, $pembuat, $perihal);
        $stmt->execute();
        $stmt->close();
    } elseif ($kategori === 'surat_keluar') {
        $stmt = $conn->prepare("INSERT INTO laporan_surat_keluar
            (data_arsip_id, no_urut, kode, nomor_surat, judul_surat, perihal, penerima, pembuat, tanggal_pembuatan, keterangan)
            VALUES (?, 0, '', ?, ?, ?, ?, ?, ?, '')");
        $stmt->bind_param("isssssss", $data_arsip_id, $nomor_surat, $judul_surat, $perihal, $penerima, $pembuat, $tanggal_surat);
        $stmt->execute();
        $stmt->close();
    }

    echo "<script>alert('✅ Data berhasil disimpan');window.location.href='dashboard.php';</script>";
} else {
    echo "<script>alert('❌ Gagal menyimpan data');history.back();</script>";
}
?>
