<?php
// cetak_arsip.php — cetak daftar arsip (per jenis surat ATAU per ruang lingkup)
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false, // true kalau sudah HTTPS
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
    die('Sesi berakhir. Silakan login kembali.');
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

date_default_timezone_set('Asia/Jakarta');

$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);
$isAdmin  = (($_SESSION['role'] ?? '') === 'admin');
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

// ========= fungsi bantu =========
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

function format_tanggal_cetak(?string $raw): string {
    $raw = trim((string)$raw);
    if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($raw);
    if ($ts === false) {
        return $raw;
    }
    // 1 string utuh, biarkan browser yang atur; kita jaga kolomnya cukup lebar
    return date('d-m-Y', $ts);
}

// ========= deteksi mode (jenis / ruang lingkup) =========
$mode       = '';
$judulUtama = '';
$infoBaris  = '';
$paramValue = null; // int untuk jenis, string untuk ruang

// 1) cetak per jenis surat: ?jenis_id=xx
if (isset($_GET['jenis_id']) && (int)$_GET['jenis_id'] > 0) {
    $mode    = 'jenis';
    $jenisId = (int)$_GET['jenis_id'];
    $paramValue = $jenisId;

    $stmtJenis = $conn->prepare("SELECT kode, nama FROM jenis_surat WHERE id = ?");
    $stmtJenis->bind_param('i', $jenisId);
    $stmtJenis->execute();
    $resJenis = $stmtJenis->get_result();
    $rowJenis = $resJenis->fetch_assoc();
    $stmtJenis->close();

    if (!$rowJenis) {
        die('Jenis surat tidak ditemukan.');
    }

    $kodeJenis = (string)($rowJenis['kode'] ?? '');
    $namaJenis = (string)($rowJenis['nama'] ?? '');

    $judulUtama = 'DAFTAR ARSIP JENIS SURAT';
    $infoBaris  = 'Jenis Surat: ' . trim($kodeJenis . ' — ' . $namaJenis);

// 2) cetak per ruang lingkup: ?rl_kode=000
} elseif (isset($_GET['rl_kode']) && trim((string)$_GET['rl_kode']) !== '') {
    $mode   = 'ruang';
    $rlKode = trim((string)$_GET['rl_kode']);
    $paramValue = $rlKode;

    $stmtRl = $conn->prepare("SELECT kode, nama FROM ruang_lingkup WHERE kode = ?");
    $stmtRl->bind_param('s', $rlKode);
    $stmtRl->execute();
    $resRl = $stmtRl->get_result();
    $rowRl = $resRl->fetch_assoc();
    $stmtRl->close();

    $kodeRuang = (string)($rowRl['kode'] ?? $rlKode);
    $namaRuang = (string)($rowRl['nama'] ?? '');

    $judulUtama = 'DAFTAR ARSIP RUANG LINGKUP';
    $infoBaris  = 'Ruang Lingkup: ' . trim($kodeRuang . ' — ' . $namaRuang);
} else {
    die('Parameter cetak tidak valid.');
}

// ========= ambil data arsip sesuai mode =========
$selectFields = "
      nomor_surat,
      kategori,
      tipe,
      tanggal_surat,
      tanggal_masuk,
      tanggal,
      judul,
      perihal,
      keterangan,
      pengirim,
      penerima
";

if ($mode === 'jenis') {
    $sql = "SELECT DISTINCT {$selectFields} FROM data_arsip WHERE jenis_id = ?";
} else { // ruang lingkup
    $sql = "SELECT DISTINCT {$selectFields} FROM data_arsip WHERE ruang_lingkup = ?";
}

if (!$isAdmin) {
    $sql .= " AND seksi_id = ?";
}
$sql .= " ORDER BY tanggal_surat DESC, tanggal_masuk DESC, tanggal DESC";

if ($mode === 'jenis') {
    if ($isAdmin) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('i', $paramValue);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('ii', $paramValue, $seksiId);
    }
} else {
    if ($isAdmin) {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('s', $paramValue);
    } else {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param('si', $paramValue, $seksiId);
    }
}

$stmt->execute();
$resArsip = $stmt->get_result();

$arsipList = [];
while ($row = $resArsip->fetch_assoc()) {
    $arsipList[] = $row;
}
$stmt->close();

// ========= tanggal cetak =========
$now            = new DateTime('now');
$tanggalCetak   = tanggal_indo($now);
$waktuCetak     = $now->format('H.i');
$tanggalLengkap = $tanggalCetak . ' ' . $waktuCetak . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title> </title> <!-- dikosongkan supaya header judul di print browser tidak muncul -->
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

  table.daftar-arsip {
    width: 100%;
    border-collapse: collapse;
    font-size: 10pt;
    margin-top: 6px;
  }
  table.daftar-arsip th,
  table.daftar-arsip td {
    border: 1px solid #000;
    padding: 3px 4px;
    vertical-align: top;
    word-break: normal;
    overflow-wrap: break-word;
  }
  table.daftar-arsip th {
    text-align: center;
    background: #f2f2f2;
  }

  /* ===== Lebar kolom (total 100%) =====
     1 No           4%
     2 Nomor       18%
     3 Kategori    13%
     4 Tipe        13%
     5 Tgl Surat   10%
     6 Tgl Masuk   10%
     7 Pengirim    12%
     8 Perihal     10%
     9 Keterangan  10%
  */

  table.daftar-arsip th:nth-child(1),
  table.daftar-arsip td:nth-child(1) { width: 4%;  text-align:center; }

  table.daftar-arsip th:nth-child(2),
  table.daftar-arsip td:nth-child(2) { width: 18%; }

  table.daftar-arsip th:nth-child(3),
  table.daftar-arsip td:nth-child(3) {
    width: 13%;
    text-align: center;
    font-size: 9pt;      /* sedikit diperkecil supaya muat */
    white-space: nowrap; /* cegah turun baris "surat_masuk" */
  }

  table.daftar-arsip th:nth-child(4),
  table.daftar-arsip td:nth-child(4) {
    width: 13%;
    text-align: center;
  }

  table.daftar-arsip th:nth-child(5),
  table.daftar-arsip td:nth-child(5),
  table.daftar-arsip th:nth-child(6),
  table.daftar-arsip td:nth-child(6) {
    width: 10%;
    text-align: center;
    white-space: nowrap;   /* tanggal wajib 1 baris */
  }

  table.daftar-arsip th:nth-child(7),
  table.daftar-arsip td:nth-child(7) { width: 12%; }

  table.daftar-arsip th:nth-child(8),
  table.daftar-arsip td:nth-child(8) { width: 10%; }

  table.daftar-arsip th:nth-child(9),
  table.daftar-arsip td:nth-child(9) { width: 10%; }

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
  <?= h($judulUtama) ?>
</div>
<div class="subjudul-doc">
  Sistem Manajemen Arsip Digital Kecamatan Tanjungsari
</div>

<div class="info-bar">
  <div class="info-left">
    <?= h($infoBaris) ?>
  </div>
  <div class="info-right">
    Dicetak oleh: <?= $username ?><br>
    Tanggal cetak: <?= h($tanggalLengkap) ?>
  </div>
  <div class="clear"></div>
</div>

<table class="daftar-arsip">
  <thead>
    <tr>
      <th>No</th>
      <th>Nomor Surat</th>
      <th>Kategori</th>
      <th>Tipe</th>
      <th>Tgl Surat</th>
      <th>Tgl Masuk</th>
      <th>Pengirim</th>
      <th>Perihal</th>
      <th>Keterangan</th>
    </tr>
  </thead>
  <tbody>
    <?php if (!empty($arsipList)): $no = 1; ?>
      <?php foreach ($arsipList as $a): ?>
        <?php
          // tgl surat
          $tglSuratSrc = $a['tanggal_surat'] ?? '';
          if ($tglSuratSrc === '' || $tglSuratSrc === '0000-00-00') {
              $tglSuratSrc = $a['tanggal'] ?? '';
          }
          $tglSurat = format_tanggal_cetak($tglSuratSrc);

          // tgl masuk
          $tglMasukSrc = $a['tanggal_masuk'] ?? '';
          if ($tglMasukSrc === '' || $tglMasukSrc === '0000-00-00') {
              $tglMasukSrc = $a['tanggal'] ?? '';
          }
          $tglMasuk = format_tanggal_cetak($tglMasukSrc);

          // pengirim (fallback ke penerima / judul)
          $pengirim = trim((string)($a['pengirim'] ?? ''));
          if ($pengirim === '') {
              $pengirim = trim((string)($a['penerima'] ?? ''));
          }
          if ($pengirim === '') {
              $pengirim = trim((string)($a['judul'] ?? ''));
          }

          // keterangan (fallback ke perihal)
          $ket = trim((string)($a['keterangan'] ?? ''));
          if ($ket === '') {
              $ket = trim((string)($a['perihal'] ?? ''));
          }
        ?>
        <tr>
          <td style="text-align:center;"><?= $no++ ?></td>
          <td><?= h((string)($a['nomor_surat'] ?? '')) ?></td>
          <td><?= h((string)($a['kategori'] ?? '')) ?></td>
          <td><?= h((string)($a['tipe'] ?? '')) ?></td>
          <td><?= h($tglSurat) ?></td>
          <td><?= h($tglMasuk) ?></td>
          <td><?= h($pengirim) ?></td>
          <td><?= h((string)($a['perihal'] ?? '')) ?></td>
          <td><?= h($ket) ?></td>
        </tr>
      <?php endforeach; ?>
    <?php else: ?>
      <tr>
        <td colspan="9" style="text-align:center;">
          Belum ada arsip yang dapat dicetak untuk parameter ini.
        </td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>

</body>
</html>
