<?php
// cetak_pejabat.php — Cetak daftar pejabat dengan kop surat
declare(strict_types=1);

session_set_cookie_params([
    'lifetime'=>0,
    'path'=>'/',
    'secure'=>false,
    'httponly'=>true,
    'samesite'=>'Lax'
]);
session_start();

if (empty($_SESSION['login'])) {
    die('Sesi berakhir. Silakan login kembali.');
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);

date_default_timezone_set('Asia/Jakarta');

function h(string $s): string {
    return htmlspecialchars($s, ENT_QUOTES);
}

function tanggal_indo(DateTime $dt): string {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
             'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = (int)$dt->format('j');
    $m = (int)$dt->format('n');
    $y = $dt->format('Y');
    return $d . ' ' . $bulan[$m] . ' ' . $y;
}

// ambil data pejabat
$data = [];
$sql  = "SELECT id, nama, jabatan FROM pejabat ORDER BY id ASC";
$res  = $conn->query($sql);
if ($res) {
    while ($r = $res->fetch_assoc()) { $data[] = $r; }
}

// info cetak
$now            = new DateTime('now');
$tanggalCetak   = tanggal_indo($now);
$waktuCetak     = $now->format('H.i');
$tanggalLengkap = $tanggalCetak . ' ' . $waktuCetak . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title></title>
<style>
  @page {
    size: A4;
    margin: 2cm;
  }
  body {
    margin: 0;
    font-family: "Times New Roman", serif;
    font-size: 11pt;
    color: #000;
  }
  .kop-wrapper {
    width: 100%;
    border-bottom: 3px solid #000;
    padding-bottom: 5px;
    margin-bottom: 4px;
  }
  .kop-table {
    width: 100%;
    border-collapse: collapse;
  }
  .kop-table td {
    vertical-align: middle;
  }

  .judul-doc {
    text-align: center;
    font-size: 14pt;
    font-weight: bold;
    text-decoration: underline;
    margin-top: 4px;
    margin-bottom: 3px;
  }
  .subjudul-doc {
    text-align: center;
    font-size: 11pt;
    margin-bottom: 10px;
  }

  .info-bar {
    width: 100%;
    font-size: 11pt;
    margin-bottom: 6px;
  }
  .info-left {
    float: left;
  }
  .info-right {
    float: right;
    text-align: right;
  }
  .clear {
    clear: both;
  }

  table.daftar-pejabat {
    width: 100%;
    border-collapse: collapse;
    font-size: 10pt;
    margin-top: 6px;
  }
  table.daftar-pejabat th,
  table.daftar-pejabat td {
    border: 1px solid #000;
    padding: 3px 4px;
    vertical-align: top;
    word-wrap: break-word;
  }
  table.daftar-pejabat th {
    text-align: center;
    background: #f2f2f2;
  }
  table.daftar-pejabat th:nth-child(1),
  table.daftar-pejabat td:nth-child(1) { width: 8%;  text-align:center; }
  table.daftar-pejabat th:nth-child(2),
  table.daftar-pejabat td:nth-child(2) { width: 40%; }
  table.daftar-pejabat th:nth-child(3),
  table.daftar-pejabat td:nth-child(3) { width: 52%; }
</style>
</head>
<body onload="window.print()">

<div class="kop-wrapper">
  <table class="kop-table">
    <tr>
      <td style="width:80px;text-align:center;">
        <img src="https://upload.wikimedia.org/wikipedia/commons/b/b2/Lambang_Kabupaten_Sumedang.png"
             alt="Lambang Kabupaten Sumedang"
             style="width:70px;height:auto;">
      </td>
      <td style="text-align:center;">
        <div style="font-size:14pt;">PEMERINTAH DAERAH KABUPATEN SUMEDANG</div>
        <div style="font-size:16pt;font-weight:bold;">KECAMATAN TANJUNGSARI</div>
        <div style="font-size:10pt;margin-top:3px;">
          Alamat : Jalan Alun-Alun Timur No.2, Tanjungsari, No. Telp (022) 7911002 Kabupaten<br>
          Sumedang, Jawa Barat , 45362, No.Tlp: ,<br>
          Website : tanjungsarikec.sumedangkab.go.id &nbsp;
          E-mail : kecamatantanjungsari2@gmail.com
        </div>
      </td>
    </tr>
  </table>
</div>

<div style="border-bottom:1px solid #000;margin-bottom:10px;"></div>

<div class="judul-doc">
  DAFTAR PEJABAT KECAMATAN TANJUNGSARI
</div>
<div class="subjudul-doc">
  Sistem Manajemen Arsip Digital Kecamatan Tanjungsari
</div>

<div class="info-bar">
  <div class="info-left">
    Jumlah pejabat: <?= count($data) ?>
  </div>
  <div class="info-right">
    Dicetak oleh: <?= $username ?><br>
    Tanggal cetak: <?= h($tanggalLengkap) ?>
  </div>
  <div class="clear"></div>
</div>

<table class="daftar-pejabat">
  <thead>
    <tr>
      <th>No</th>
      <th>Nama</th>
      <th>Jabatan</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($data)): $no = 1; ?>
      <?php foreach ($data as $row): ?>
        <tr>
          <td style="text-align:center;"><?= $no++ ?></td>
          <td><?= h($row['nama'] ?? '') ?></td>
          <td><?= h($row['jabatan'] ?? '') ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr>
        <td colspan="3" style="text-align:center;">
          Tidak ada data pejabat yang dapat dicetak.
        </td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>

</body>
</html>
