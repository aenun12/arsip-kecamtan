<?php
declare(strict_types=1);

session_start(); 
date_default_timezone_set('Asia/Jakarta');

require __DIR__ . '/../vendor/autoload.php'; 
require __DIR__ . '/../db.php';

use Dompdf\Dompdf;
use Dompdf\Options;

$sql = "SELECT 
          a.id,
          a.nomor_surat,
          a.judul,
          a.perihal,
          a.penerima AS disposisi,
          a.pembuat,
          a.tanggal,
          a.kategori AS kode_surat,
          a.perihal AS ringkasan,
          IFNULL(m.keterangan,'Belum') AS keterangan,
          a.link,
          m.tanggal_masuk_surat
        FROM data_arsip a
        LEFT JOIN laporan_surat_masuk m ON a.id = m.data_arsip_id
        WHERE a.kategori='surat_masuk'
        ORDER BY m.tanggal_masuk_surat DESC, a.tanggal DESC";

$result = $conn->query($sql);

$html = '<h2 style="text-align:center;">Laporan Data Surat Masuk</h2>
<table border="1" cellspacing="0" cellpadding="6" width="100%">
<tr>
<th>No</th><th>Tanggal</th><th>Kode</th><th>Nomor</th><th>Judul</th>
<th>Perihal</th><th>Pengirim</th><th>Disposisi</th><th>Ringkasan</th><th>Keterangan</th>
</tr>';

$no = 1;
while($r = $result->fetch_assoc()){
  $tgl = $r['tanggal_masuk_surat'] ?: $r['tanggal'];
  $html .= "<tr>
  <td>{$no}</td>
  <td>{$tgl}</td>
  <td>{$r['kode_surat']}</td>
  <td>{$r['nomor_surat']}</td>
  <td>{$r['judul']}</td>
  <td>{$r['perihal']}</td>
  <td>{$r['pembuat']}</td>
  <td>{$r['disposisi']}</td>
  <td>{$r['ringkasan']}</td>
  <td>{$r['keterangan']}</td>
  </tr>";
  $no++;
}

$html .= "</table>";

$options = new Options();
$options->set('isRemoteEnabled', true);

$pdf = new Dompdf($options);
$pdf->loadHtml($html);
$pdf->setPaper('A4', 'landscape');
$pdf->render();
$pdf->stream('Data_Surat_Masuk_'.date('Ymd_His').'.pdf', ['Attachment'=>false]);
