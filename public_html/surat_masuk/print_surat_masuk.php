<?php
// surat_masuk/print_surat_masuk.php — tampilan siap cetak Data Surat Masuk
declare(strict_types=1);
session_start();

if (empty($_SESSION['login'])) {
    header('Location: ../index.php?msg=Silakan+login');
    exit;
}

require __DIR__ . '/../db.php';
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';
$q    = $_GET['q']    ?? '';

$where  = "a.kategori='surat_masuk'";
$params = [];
$types  = '';

if ($from !== '') {
    $where   .= " AND (m.tanggal_masuk_surat>=? OR (m.tanggal_masuk_surat IS NULL AND a.tanggal>=?))";
    $params[] = $from;
    $params[] = $from;
    $types   .= 'ss';
}
if ($to !== '') {
    $where   .= " AND (m.tanggal_masuk_surat<=? OR (m.tanggal_masuk_surat IS NULL AND a.tanggal<=?))";
    $params[] = $to;
    $params[] = $to;
    $types   .= 'ss';
}
if ($q !== '') {
    $where   .= " AND (a.nomor_surat LIKE ? OR a.judul LIKE ? OR a.perihal LIKE ? OR a.pembuat LIKE ? OR a.penerima LIKE ?)";
    $like     = '%' . $q . '%';
    $params   = array_merge($params, [$like, $like, $like, $like, $like]);
    $types   .= 'sssss';
}

$sql = "
  SELECT
      MIN(a.id)                          AS id,
      a.nomor_surat,
      MAX(a.judul)                      AS judul,
      MAX(a.perihal)                    AS perihal,
      MAX(a.pembuat)                    AS pembuat,
      MAX(a.penerima)                   AS disposisi,
      MAX(a.tanggal)                    AS tanggal_surat,
      MAX(DATE(a.created_at))           AS tanggal_upload,
      MAX(a.kategori)                   AS kode_surat,
      MAX(a.perihal)                    AS ringkasan,
      MAX(IFNULL(m.keterangan,'Belum')) AS keterangan,
      MAX(a.link)                       AS link,
      MAX(m.tanggal_masuk_surat)        AS tanggal_masuk_surat
  FROM data_arsip a
  LEFT JOIN laporan_surat_masuk m ON a.id = m.data_arsip_id
  WHERE $where
  GROUP BY a.nomor_surat
  ORDER BY MAX(m.tanggal_masuk_surat) DESC, MAX(a.created_at) DESC
";

if ($params) {
    $st = $conn->prepare($sql);
    $st->bind_param($types, ...$params);
    $st->execute();
    $result = $st->get_result();
} else {
    $result = $conn->query($sql);
}

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Cetak Data Surat Masuk</title>
<style>
body { font-family: system-ui, sans-serif; font-size: 11px; color:#000; }
h2 { text-align:center; margin-bottom:8px; }
table { width:100%; border-collapse:collapse; font-size:11px; }
th,td { border:1px solid #000; padding:3px 4px; text-align:left; }
th { font-weight:bold; background:#e5e7eb; }
</style>
</head>
<body onload="window.print();">
<h2>DATA SURAT MASUK</h2>
<table>
  <thead>
    <tr>
      <th>No</th>
      <th>Tanggal Masuk</th>
      <th>Kode Surat</th>
      <th>Nomor Surat</th>
      <th>Judul</th>
      <th>Perihal</th>
      <th>Pengirim</th>
      <th>Disposisi</th>
      <th>Ringkasan</th>
      <th>Keterangan</th>
    </tr>
  </thead>
  <tbody>
  <?php
  $no = 1;
  if ($result && $result->num_rows > 0) {
      while ($row = $result->fetch_assoc()) {
          $tgl = $row['tanggal_upload']
               ?: ($row['tanggal_masuk_surat'] ?: $row['tanggal_surat']);
          echo "<tr>
            <td>" . ($no++) . "</td>
            <td>" . h($tgl) . "</td>
            <td>" . h($row['kode_surat']) . "</td>
            <td>" . h($row['nomor_surat']) . "</td>
            <td>" . h($row['judul']) . "</td>
            <td>" . h($row['perihal']) . "</td>
            <td>" . h($row['pembuat']) . "</td>
            <td>" . h($row['disposisi']) . "</td>
            <td>" . h($row['ringkasan']) . "</td>
            <td>" . h($row['keterangan']) . "</td>
          </tr>";
      }
  } else {
      echo "<tr><td colspan='10'>Belum ada arsip.</td></tr>";
  }
  ?>
  </tbody>
</table>
</body>
</html>
