<?php
// lihat_arsip.php — Arsip per Jenis Surat (dengan DISTINCT agar tidak duplikat)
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
    header("Location: index.php?msg=Silakan login dahulu");
    exit;
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

require __DIR__ . '/rbac.php';

$username = htmlspecialchars(
    $_SESSION['username'] ?? '',
    ENT_QUOTES
);

$seksiId = (int)($_SESSION['seksi_id'] ?? 0);

$canViewAll = hasPermission(
    $conn,
    'view_arsip_all'
);
// ===== parameter jenis_id & mode auto-print =====
$jenisId   = isset($_GET['jenis_id']) ? (int)$_GET['jenis_id'] : 0;
$autoPrint = (isset($_GET['auto']) && $_GET['auto'] === '1');

if ($jenisId <= 0) {
    die("Jenis surat tidak valid.");
}

// kalau masih ada link lama yang pakai ?auto=1, arahkan ke  cetak_arsip.php
if ($autoPrint) {
    header('Location:  cetak_arsip.php?jenis_id=' . $jenisId);
    exit;
}

// ===== ambil info jenis_surat =====
$stmtJenis = $conn->prepare("SELECT kode, nama FROM jenis_surat WHERE id = ?");
$stmtJenis->bind_param('i', $jenisId);
$stmtJenis->execute();
$resJenis = $stmtJenis->get_result();
$jenisRow = $resJenis->fetch_assoc();
$stmtJenis->close();

if (!$jenisRow) {
    die("Jenis surat tidak ditemukan.");
}

$kodeJenis = (string)($jenisRow['kode'] ?? '');
$namaJenis = (string)($jenisRow['nama'] ?? '');

// ===== ambil data arsip untuk jenis ini (sesuai RBAC) =====
$sqlArsip = "
    SELECT DISTINCT
      jenis_id,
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
    FROM data_arsip
    WHERE jenis_id = ?
";
if (!$canViewAll) {
    $sqlArsip .= " AND seksi_id = ?";
}
$sqlArsip .= " ORDER BY tanggal_surat DESC, tanggal_masuk DESC, tanggal DESC";

if ($canViewAll) {
    $stmtArsip = $conn->prepare($sqlArsip);
    $stmtArsip->bind_param('i', $jenisId);
} else {
    $stmtArsip = $conn->prepare($sqlArsip);
    $stmtArsip->bind_param('ii', $jenisId, $seksiId);
}
$stmtArsip->execute();
$resArsip = $stmtArsip->get_result();

$arsipList = [];
while ($row = $resArsip->fetch_assoc()) {
    $arsipList[] = $row;
}
$stmtArsip->close();

// ===== helper format tanggal =====
function format_tanggal(?string $raw): string {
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

// ===== fungsi render tabel =====
function renderTabelArsip(array $arsipList): void {
    ?>
    <table class="table-print">
      <thead>
        <tr>
          <th>No</th>
          <th>Nomor Surat</th>
          <th>Kategori</th>
          <th>Tipe</th>
          <th>Tanggal Surat</th>
          <th>Tanggal Masuk</th>
          <th>Pengirim</th>
          <th>Perihal</th>
          <th>Keterangan</th>
        </tr>
      </thead>
      <tbody>
        <?php if (!empty($arsipList)): $no = 1; ?>
          <?php foreach ($arsipList as $a):
              $tglSuratSrc = $a['tanggal_surat'] ?? '';
              if ($tglSuratSrc === '' || $tglSuratSrc === '0000-00-00') {
                  $tglSuratSrc = $a['tanggal'] ?? '';
              }
              $tglMasukSrc = $a['tanggal_masuk'] ?? '';
              if ($tglMasukSrc === '' || $tglMasukSrc === '0000-00-00') {
                  $tglMasukSrc = $a['tanggal'] ?? '';
              }

              $tglSurat = format_tanggal($tglSuratSrc);
              $tglMasuk = format_tanggal($tglMasukSrc);

              $pengirim = trim((string)($a['pengirim'] ?? ''));
              if ($pengirim === '') {
                  $pengirim = trim((string)($a['penerima'] ?? ''));
              }
              if ($pengirim === '') {
                  $pengirim = trim((string)($a['judul'] ?? ''));
              }

              $keterangan = trim((string)($a['keterangan'] ?? ''));
              if ($keterangan === '') {
                  $keterangan = trim((string)($a['perihal'] ?? ''));
              }
          ?>
            <tr>
              <td><?= $no++ ?></td>
              <td><?= htmlspecialchars((string)($a['nomor_surat'] ?? ''), ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars((string)($a['kategori'] ?? ''), ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars((string)($a['tipe'] ?? ''), ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars($tglSurat, ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars($tglMasuk, ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars($pengirim, ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars((string)($a['perihal'] ?? ''), ENT_QUOTES) ?></td>
              <td><?= htmlspecialchars($keterangan, ENT_QUOTES) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php else: ?>
          <tr>
            <td colspan="9">
              Belum ada arsip untuk jenis surat ini (atau tidak ada yang bisa Anda akses).
            </td>
          </tr>
        <?php endif; ?>
      </tbody>
    </table>
    <?php
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Arsip Jenis Surat</title>

<!-- Bootstrap + layout utama -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css?v=16">

<style>
  .box-jenis-info {
    border-radius: 18px;
    background: linear-gradient(135deg,#EEF2FF,#E0F2FE);
    padding: 14px 18px;
    margin-bottom: 14px;
    border: 1px solid #C7D2FE;
    box-shadow: 0 10px 24px rgba(15,23,42,0.08);
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:1rem;
  }
  .box-jenis-text {
    flex:1 1 auto;
    min-width:0;
  }
  .box-jenis-text h3 {
    margin: 2px 0 0;
    font-size: 1.05rem;
    font-weight: 600;
    color: #111827;
  }
  .box-jenis-text p {
    margin: 0;
    font-size: 0.84rem;
    color: #4B5563;
  }

  .box-jenis-actions {
    flex:0 0 auto;
  }
  .btn-print-jenis {
    border-radius:999px;
    padding:0.45rem 1.35rem;
    font-size:0.86rem;
    font-weight:500;
    white-space:nowrap;
    background:#4F46E5;
    color:#fff;
    border:none;
    cursor:pointer;
    box-shadow:0 10px 24px rgba(79,70,229,0.45);
    display:inline-flex;
    align-items:center;
    gap:0.4rem;
  }
  .btn-print-jenis span.icon-print {
    font-size:1.05rem;
    line-height:1;
  }
  .btn-print-jenis:hover {
    filter:brightness(0.96);
  }

  .table-print {
    width:100%;
    border-collapse:collapse;
    font-size:0.86rem;
    margin-top:10px;
  }
  .table-print thead th {
    background:#EEF2FF;
    font-weight:600;
    border-bottom:1px solid #C7D2FE;
  }
  .table-print th,
  .table-print td {
    border:1px solid #E5E7EB;
    padding:6px 10px;
    text-align:left;
    vertical-align:middle;
  }
  .table-print tbody tr:nth-child(even) { background:#F9FAFB; }
  .table-print tbody tr:hover { background:#EFF6FF; }
</style>
</head>
<body>
<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <main class="content">
    <div class="upload-box">
      <div class="box-jenis-info">
        <div class="box-jenis-text">
          <p>
            <b>Kode Jenis Surat:</b>
            <?= htmlspecialchars($kodeJenis, ENT_QUOTES) ?>
          </p>
          <h3><?= htmlspecialchars($namaJenis, ENT_QUOTES) ?></h3>
        </div>
        <div class="box-jenis-actions">
          <button type="button" class="btn-print-jenis"
                  onclick="window.open(' cetak_arsip.php?jenis_id=<?= $jenisId ?>', '_blank');">
            <span class="icon-print">🖨️</span>
            <span>Cetak</span>
          </button>
        </div>
      </div>

      <div id="print-jenis-data" class="table-responsive mt-2">
        <?php renderTabelArsip($arsipList); ?>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
