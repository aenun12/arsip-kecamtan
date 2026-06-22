<?php
// print_surat.php — Cetak daftar surat masuk / surat keluar (berdasarkan filter tanggal & search)
declare(strict_types=1);

// ================== SESSION & DB ==================
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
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
$role     = $_SESSION['role'] ?? 'user';
$isAdmin  = ($role === 'admin');
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

// ================== HELPER ==================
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
    return date('d-m-Y', $ts);
}

// ================== PARAMETER MODE ==================
$kategori = $_GET['kategori'] ?? '';   // 'surat_masuk' / 'surat_keluar'

if (!in_array($kategori, ['surat_masuk', 'surat_keluar'], true)) {
    die('Parameter kategori tidak valid.');
}

$isMasuk       = ($kategori === 'surat_masuk');
$judulUtama    = $isMasuk ? 'DAFTAR DATA SURAT MASUK' : 'DAFTAR DATA SURAT KELUAR';
$jenisLaporan  = $isMasuk ? 'Surat Masuk' : 'Surat Keluar';

// filter tanggal & search
$from = $_GET['from'] ?? '';
$to   = $_GET['to']   ?? '';
$q    = $_GET['q']    ?? '';

// susun teks keterangan filter
$partsKet = ["Jenis: {$jenisLaporan}"];
if ($from !== '' && $to !== '') {
    $partsKet[] = 'Periode: ' . h($from) . ' s.d ' . h($to);
} elseif ($from !== '') {
    $partsKet[] = 'Mulai tanggal: ' . h($from);
} elseif ($to !== '') {
    $partsKet[] = 'Sampai tanggal: ' . h($to);
}
if ($q !== '') {
    $partsKet[] = 'Pencarian: "' . h($q) . '"';
}
$keteranganFilter = implode(' | ', $partsKet);

// ================== QUERY SESUAI KATEGORI ==================
$params = [];
$types  = '';

if ($isMasuk) {
    // ----- SURAT MASUK -----
    $where = "a.kategori='surat_masuk'";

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

    if (!$isAdmin) {
        $where   .= " AND a.seksi_id = ?";
        $params[] = $seksiId;
        $types   .= 'i';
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
          MAX(a.perihal)                    AS ringkasan,
          MAX(IFNULL(m.keterangan,'Belum')) AS keterangan,
          MAX(m.tanggal_masuk_surat)        AS tanggal_masuk_surat
      FROM data_arsip a
      LEFT JOIN laporan_surat_masuk m ON a.id = m.data_arsip_id
      WHERE $where
      GROUP BY a.nomor_surat
      ORDER BY MAX(m.tanggal_masuk_surat) DESC, MAX(a.created_at) DESC
    ";

} else {
    // ----- SURAT KELUAR -----
    $where = "a.kategori='surat_keluar'";

    if ($from !== '') {
        $where   .= " AND a.tanggal>=?";
        $params[] = $from;
        $types   .= 's';
    }
    if ($to !== '') {
        $where   .= " AND a.tanggal<=?";
        $params[] = $to;
        $types   .= 's';
    }
    if ($q !== '') {
        $where   .= " AND (a.nomor_surat LIKE ? OR a.judul LIKE ? OR a.perihal LIKE ? OR a.pembuat LIKE ? OR a.penerima LIKE ?)";
        $like     = '%' . $q . '%';
        $params   = array_merge($params, [$like, $like, $like, $like, $like]);
        $types   .= 'sssss';
    }

    if (!$isAdmin) {
        $where   .= " AND a.seksi_id = ?";
        $params[] = $seksiId;
        $types   .= 'i';
    }

    $sql = "
      SELECT
          MIN(a.id)                AS id,
          a.nomor_surat,
          MAX(a.judul)             AS judul,
          MAX(a.perihal)           AS perihal,
          MAX(a.pembuat)           AS pembuat,
          MAX(a.penerima)          AS tujuan,
          MAX(a.tanggal)           AS tanggal_surat,
          MAX(DATE(a.created_at))  AS tanggal_upload,
          MAX(a.perihal)           AS ringkasan
      FROM data_arsip a
      WHERE $where
      GROUP BY a.nomor_surat
      ORDER BY MAX(a.tanggal) DESC, MAX(a.created_at) DESC
    ";
}

// eksekusi
if ($params) {
    $st = $conn->prepare($sql);
    if (!$st) {
        die('Query error: ' . $conn->error);
    }
    $st->bind_param($types, ...$params);
    $st->execute();
    $result = $st->get_result();
} else {
    $result = $conn->query($sql);
}

$rows = [];
if ($result) {
    while ($r = $result->fetch_assoc()) {
        $rows[] = $r;
    }
    if (isset($st) && $st instanceof mysqli_stmt) {
        $st->close();
    }
}

// ================== INFO CETAK ==================
$now            = new DateTime('now');
$tanggalCetak   = tanggal_indo($now);
$waktuCetak     = $now->format('H.i');
$tanggalLengkap = $tanggalCetak . ' ' . $waktuCetak . ' WIB';
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title></title> <!-- dikosongkan agar judul browser tidak tercetak -->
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
    word-wrap: break-word;      /* default: boleh pecah kata panjang */
  }
  table.daftar-arsip th {
    text-align: center;
    background: #f2f2f2;
  }

  /* Kolom: No, Tgl, Nomor, Judul, Perihal, Pengirim, Tujuan/Disposisi, Ringkasan/Keterangan */
  table.daftar-arsip th:nth-child(1),
  table.daftar-arsip td:nth-child(1) {
    width: 3%;
    text-align:center;
  }

  /* ==== KOLOM TANGGAL (ke-2) — DIPERLEBAR & DIPAKSA 1 BARIS ==== */
  table.daftar-arsip th:nth-child(2),
  table.daftar-arsip td:nth-child(2) {
    width: 11%;
    text-align:center;
    white-space: nowrap;
    word-wrap: normal;        /* override global */
    overflow-wrap: normal;    /* jangan dipecah di tengah tanda '-' */
  }

  table.daftar-arsip th:nth-child(3),
  table.daftar-arsip td:nth-child(3) { width: 12%; }
  table.daftar-arsip th:nth-child(4),
  table.daftar-arsip td:nth-child(4) { width: 18%; }
  table.daftar-arsip th:nth-child(5),
  table.daftar-arsip td:nth-child(5) { width: 15%; }
  table.daftar-arsip th:nth-child(6),
  table.daftar-arsip td:nth-child(6) { width: 15%; }
  table.daftar-arsip th:nth-child(7),
  table.daftar-arsip td:nth-child(7) { width: 13%; }
  table.daftar-arsip th:nth-child(8),
  table.daftar-arsip td:nth-child(8) { width: 14%; }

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
    <?= $keteranganFilter ?>
  </div>
  <div class="info-right">
    Dicetak oleh: <?= $username ?><br>
    Tanggal cetak: <?= h($tanggalLengkap) ?>
  </div>
  <div class="clear"></div>
</div>

<table class="daftar-arsip">
  <thead>
    <?php if ($isMasuk): ?>
      <tr>
        <th>No</th>
        <th>Tgl Masuk</th>
        <th>Nomor</th>
        <th>Judul</th>
        <th>Perihal</th>
        <th>Pengirim</th>
        <th>Disposisi</th>
        <th>Keterangan</th>
      </tr>
    <?php else: ?>
      <tr>
        <th>No</th>
        <th>Tgl Surat</th>
        <th>Nomor</th>
        <th>Judul</th>
        <th>Perihal</th>
        <th>Pengirim</th>
        <th>Tujuan</th>
        <th>Ringkasan</th>
      </tr>
    <?php endif; ?>
  </thead>
  <tbody>
    <?php if (!empty($rows)): $no = 1; ?>
      <?php foreach ($rows as $r): ?>
        <?php if ($isMasuk): ?>
          <?php
            $tgl = $r['tanggal_masuk_surat']
                 ?: ($r['tanggal_surat'] ?: $r['tanggal_upload']);
            $tgl = format_tanggal_cetak($tgl);
          ?>
          <tr>
            <td style="text-align:center;"><?= $no++ ?></td>
            <td style="text-align:center;"><?= h($tgl) ?></td>
            <td><?= h((string)$r['nomor_surat']) ?></td>
            <td><?= h((string)$r['judul']) ?></td>
            <td><?= h((string)$r['perihal']) ?></td>
            <td><?= h((string)$r['pembuat']) ?></td>
            <td><?= h((string)$r['disposisi']) ?></td>
            <td><?= h((string)$r['keterangan']) ?></td>
          </tr>
        <?php else: ?>
          <?php
            $tgl = $r['tanggal_surat'] ?: $r['tanggal_upload'];
            $tgl = format_tanggal_cetak($tgl);
          ?>
          <tr>
            <td style="text-align:center;"><?= $no++ ?></td>
            <td style="text-align:center;"><?= h($tgl) ?></td>
            <td><?= h((string)$r['nomor_surat']) ?></td>
            <td><?= h((string)$r['judul']) ?></td>
            <td><?= h((string)$r['perihal']) ?></td>
            <td><?= h((string)$r['pembuat']) ?></td>
            <td><?= h((string)$r['tujuan']) ?></td>
            <td><?= h((string)$r['ringkasan']) ?></td>
          </tr>
        <?php endif; ?>
      <?php endforeach; ?>
    <?php else: ?>
      <tr>
        <td colspan="8" style="text-align:center;">Belum ada data untuk filter ini.</td>
      </tr>
    <?php endif; ?>
  </tbody>
</table>

</body>
</html>
