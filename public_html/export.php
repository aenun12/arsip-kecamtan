<?php
$conn = new mysqli("localhost", "root", "", "e_arsip");
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$nosurat = json_decode($_GET['nosurat'] ?? "[]", true);

if (empty($nosurat)) {
    die("Tidak ada data dipilih.");
}

$list = "'" . implode("','", $nosurat) . "'";
$sql = "SELECT * FROM surat_masuk WHERE no_surat IN ($list)";
$result = $conn->query($sql);

// Header Excel
header("Content-Type: application/vnd.ms-excel");
header("Content-Disposition: attachment; filename=laporan_suratmasuk.xls");

// Cetak header kolom
echo "No Surat\tNo Agenda\tPerihal\tAsal Surat\tKlasifikasi\tTanggal Surat\tTanggal Diterima\tKeterangan\n";

// Cetak data
while($row = $result->fetch_assoc()) {
    echo "{$row['no_surat']}\t{$row['no_agenda']}\t{$row['perihal']}\t{$row['asal_surat']}\t{$row['klasifikasi']}\t{$row['tgl_surat']}\t{$row['tgl_terima']}\t{$row['keterangan']}\n";
}
exit;
?>
