<?php
// surat_keluar/print_surat_keluar.php
declare(strict_types=1);
session_start();

if (empty($_SESSION['login'])) {
    header('Location: ../index.php?msg=Silakan+login');
    exit;
}

require __DIR__ . '/../db.php';
if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';
$q    = $_GET['q']    ?? '';

$where  = "a.kategori='surat_keluar'";
$params = [];
$types  = '';

if ($from !== '') { $where.=" AND a.tanggal>=?"; $params[]=$from; $types.='s'; }
if ($to   !== '') { $where.=" AND a.tanggal<=?"; $params[]=$to;   $types.='s'; }
if ($q    !== '') {
    $where.=" AND (a.nomor_surat LIKE ? OR a.judul LIKE ? OR a.perihal LIKE ? OR a.pembuat LIKE ? OR a.penerima LIKE ?)";
    $like='%'.$q.'%';
    $params=array_merge($params,[$like,$like,$like,$like,$like]);
    $types.='sssss';
}

$sql="
  SELECT
      MIN(a.id)              AS id,
      a.nomor_surat,
      MAX(a.judul)          AS judul,
      MAX(a.perihal)        AS perihal,
      MAX(a.pembuat)        AS pembuat,
      MAX(a.penerima)       AS tujuan,
      MAX(a.tanggal)        AS tanggal_surat,
      MAX(DATE(a.created_at)) AS tanggal_upload,
      MAX(a.kategori)       AS kode_surat,
      MAX(a.perihal)        AS ringkasan
  FROM data_arsip a
  WHERE $where
  GROUP BY a.nomor_surat
  ORDER BY MAX(a.tanggal) DESC, MAX(a.created_at) DESC
";

if ($params) {
    $st=$conn->prepare($sql);
    $st->bind_param($types, ...$params);
    $st->execute();
    $result=$st->get_result();
} else {
    $result=$conn->query($sql);
}

function h(?string $s): string { return htmlspecialchars((string)$s,ENT_QUOTES); }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Data Surat Keluar</title>
<style>
body { font-family: system-ui, sans-serif; font-size:11px; }
h2 { text-align:center; margin-bottom:8px; }
table { width:100%; border-collapse:collapse; font-size:11px; }
th,td { border:1px solid #000; padding:3px 4px; text-align:left; }
th { background:#e5e7eb; font-weight:bold; }
</style>
</head>
<body onload="window.print();">
<h2>DATA SURAT KELUAR</h2>
<table>
  <thead>
    <tr>
      <th>No</th>
      <th>Tanggal Surat</th>
      <th>Kode Surat</th>
      <th>Nomor Surat</th>
      <th>Judul</th>
      <th>Perihal</th>
      <th>Pengirim</th>
      <th>Tujuan</th>
      <th>Ringkasan</th>
    </tr>
  </thead>
  <tbody>
  <?php
  $no=1;
  if($result && $result->num_rows>0){
    while($row=$result->fetch_assoc()){
      $tgl = $row['tanggal_surat'] ?: $row['tanggal_upload'];
      echo "<tr>
        <td>".($no++)."</td>
        <td>".h($tgl)."</td>
        <td>".h($row['kode_surat'])."</td>
        <td>".h($row['nomor_surat'])."</td>
        <td>".h($row['judul'])."</td>
        <td>".h($row['perihal'])."</td>
        <td>".h($row['pembuat'])."</td>
        <td>".h($row['tujuan'])."</td>
        <td>".h($row['ringkasan'])."</td>
      </tr>";
    }
  } else {
    echo "<tr><td colspan='9'>Belum ada arsip.</td></tr>";
  }
  ?>
  </tbody>
</table>
</body>
</html>
