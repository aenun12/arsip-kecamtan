<?php
// lihat_arsip_rl.php — Arsip per Ruang Lingkup (berdasarkan KODE ruang_lingkup)
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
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

// ========== PARAMETER ==========
$rlKode = isset($_GET['kode']) ? trim((string)$_GET['kode']) : '';

if ($rlKode === '') {
    die("Kode ruang lingkup tidak valid.");
}

// ========== MASTER RL ==========
$stmtInfo = $conn->prepare("SELECT kode, nama FROM ruang_lingkup WHERE kode = ?");
$stmtInfo->bind_param('s', $rlKode);
$stmtInfo->execute();
$resInfo = $stmtInfo->get_result();
$infoRow = $resInfo->fetch_assoc();
$stmtInfo->close();

$kodeRuang = $infoRow['kode'] ?? $rlKode;
$namaRuang = $infoRow['nama'] ?? '';

// ========== DATA ARSIP ==========
$sqlArsip = "
    SELECT DISTINCT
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
    WHERE ruang_lingkup = ?
";

if (!$isAdmin) {
    $sqlArsip .= " AND seksi_id = ?";
}
$sqlArsip .= " ORDER BY tanggal_surat DESC, tanggal_masuk DESC, tanggal DESC";

if ($canViewAll) {
    $stmtArsip = $conn->prepare($sqlArsip);
    $stmtArsip->bind_param('s', $rlKode);
} else {
    $stmtArsip = $conn->prepare($sqlArsip);
    $stmtArsip->bind_param('si', $rlKode, $seksiId);
}

$stmtArsip->execute();
$resArsip = $stmtArsip->get_result();

$arsipList = [];
while ($row = $resArsip->fetch_assoc()) {
    $arsipList[] = $row;
}
$stmtArsip->close();

// ========== HELPERS ==========
function rl_format_tanggal(?string $raw): string {
    $raw = trim((string)$raw);
    if ($raw === '' || $raw === '0000-00-00' || $raw === '0000-00-00 00:00:00') {
        return '';
    }
    $ts = strtotime($raw);
    return $ts ? date('d-m-Y', $ts) : $raw;
}

function rl_renderTabel(array $arsipList): void { ?>
<table class="table-print">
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
  <?php if (!empty($arsipList)): $no=1; foreach ($arsipList as $a):

      $tglSuratSrc = $a['tanggal_surat'] ?: ($a['tanggal'] ?? '');
      $tglMasukSrc = $a['tanggal_masuk'] ?: ($a['tanggal'] ?? '');

      $tglSurat = rl_format_tanggal($tglSuratSrc);
      $tglMasuk = rl_format_tanggal($tglMasukSrc);

      $pengirim = trim((string)($a['pengirim'] ?? ''));
      if ($pengirim === '') {
          $pengirim = trim((string)($a['penerima'] ?? ''));
      }
      if ($pengirim === '') {
          $pengirim = trim((string)($a['judul'] ?? ''));
      }

      $ket = trim((string)($a['keterangan'] ?? ''));
      if ($ket === '') {
          $ket = trim((string)($a['perihal'] ?? ''));
      }
  ?>
    <tr>
      <td><?= $no++ ?></td>
      <td><?= htmlspecialchars((string)$a['nomor_surat'],ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars((string)$a['kategori'],ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars((string)$a['tipe'],ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars($tglSurat,ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars($tglMasuk,ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars($pengirim,ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars((string)$a['perihal'],ENT_QUOTES) ?></td>
      <td><?= htmlspecialchars($ket,ENT_QUOTES) ?></td>
    </tr>
  <?php endforeach; else: ?>
    <tr><td colspan="9">Belum ada arsip.</td></tr>
  <?php endif; ?>
  </tbody>
</table>
<?php } ?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Arsip Ruang Lingkup</title>

<!-- Bootstrap + layout utama -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css?v=16">

<style>
.box-rl-info{
  border-radius:18px;
  background:linear-gradient(135deg,#EEF2FF,#E0F2FE);
  padding:14px 18px;
  margin-bottom:14px;
  border:1px solid #C7D2FE;
  box-shadow:0 10px 24px rgba(15,23,42,0.08);
  display:flex;
  justify-content:space-between;
  align-items:center;
  gap:1rem;
}
.box-rl-text p{margin:0;font-size:0.84rem;color:#4B5563;}
.box-rl-text h3{margin:2px 0 0;font-size:1.05rem;font-weight:600;color:#111827;}

.btn-print-rl{
  border-radius:999px;
  padding:0.45rem 1.35rem;
  font-size:0.86rem;
  font-weight:500;
  background:#4F46E5;
  color:#fff;
  border:none;
  cursor:pointer;
  display:flex;
  align-items:center;
  gap:0.4rem;
  box-shadow:0 10px 24px rgba(79,70,229,0.45);
}
.btn-print-rl span{font-size:1.05rem;}
.btn-print-rl:hover{filter:brightness(0.96);}

.table-print{
  width:100%;
  border-collapse:collapse;
  font-size:0.86rem;
  margin-top:10px;
}
.table-print th,.table-print td{
  border:1px solid #E5E7EB;
  padding:6px 10px;
}
.table-print thead th{
  background:#EEF2FF;
  font-weight:600;
}
.table-print tbody tr:nth-child(even){background:#F9FAFB;}
.table-print tbody tr:hover{background:#EFF6FF;}
</style>
</head>

<body>
<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <main class="content">
    <div class="upload-box">

      <div class="box-rl-info">
        <div class="box-rl-text">
          <p><b>Kode Ruang Lingkup:</b> <?= htmlspecialchars((string)$kodeRuang, ENT_QUOTES) ?></p>
          <h3><?= htmlspecialchars($namaRuang !== '' ? $namaRuang : 'Ruang Lingkup Arsip', ENT_QUOTES) ?></h3>
        </div>

        <!-- langsung pakai cetak_arsip.php (1 file untuk print) -->
        <button class="btn-print-rl"
          onclick="window.open('cetak_arsip.php?rl_kode=<?= urlencode($rlKode) ?>','_blank');">
          <span>🖨️</span>
          <span>Cetak</span>
        </button>
      </div>

      <div class="table-responsive">
        <?php rl_renderTabel($arsipList); ?>
      </div>

    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
