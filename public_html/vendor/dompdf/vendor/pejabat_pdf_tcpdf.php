<?php
include "koneksi.php";
require_once __DIR__ . '/tc-lib-pdf-main/src/Tcpdf.php';

// Ambil data pejabat
$result = mysqli_query($koneksi, "SELECT id, nama, nip, jabatan FROM pejabat ORDER BY id ASC");

// Buat instance TCPDF
$pdf = new TCPDF('P', 'mm', 'A4', true, 'UTF-8', false);

// Set informasi dokumen
$pdf->SetCreator('Aplikasi Arsipan');
$pdf->SetAuthor('Kecamatan Tanjungsari');
$pdf->SetTitle('Daftar Pejabat');

// Set header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Atur margin
$pdf->SetMargins(15, 15, 15);
$pdf->SetAutoPageBreak(TRUE, 15);

// Tambah halaman
$pdf->AddPage();

// Judul
$pdf->SetFont('helvetica', 'B', 16);
$pdf->Cell(0, 10, 'Daftar Pejabat Kecamatan Tanjungsari', 0, 1, 'C');
$pdf->Ln(5);

// Tabel
$pdf->SetFont('helvetica', '', 12);

// Header tabel
$html = '<table border="1" cellpadding="4">
<tr style="background-color:#d4edda;">
<th width="10%">No</th>
<th width="40%">Nama</th>
<th width="25%">NIP</th>
<th width="25%">Jabatan</th>
</tr>';

$no = 1;
if ($result && mysqli_num_rows($result) > 0) {
    while ($row = mysqli_fetch_assoc($result)) {
        $html .= '<tr>
        <td>'.$no++.'</td>
        <td>'.htmlspecialchars($row['nama']).'</td>
        <td>'.htmlspecialchars($row['nip']).'</td>
        <td>'.htmlspecialchars($row['jabatan']).'</td>
        </tr>';
    }
} else {
    $html .= '<tr><td colspan="4" align="center">Tidak ada data</td></tr>';
}

$html .= '</table>';

// Tulis HTML ke PDF
$pdf->writeHTML($html, true, false, true, false, '');

// Output PDF ke browser
$pdf->Output('Daftar_Pejabat_Tanjungsari.pdf', 'I');
