<?php
// surat_masuk/laporan_suratmasuk.php — Rekap Bulanan Surat Masuk + RBAC via data_arsip
declare(strict_types=1);
set_time_limit(300000);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
    header('Location: ../index.php?msg=Silakan%20login%20dahulu');
    exit;
}

$role    = $_SESSION['role'] ?? '';
$seksiId = (int)($_SESSION['seksi_id'] ?? 0);
$isAdminOrSekcam = in_array($role, ['admin', 'sekcam'], true); // kalau cuma 'admin', tetap true
$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);

require __DIR__ . '/../db.php';
if (isset($conn) && $conn instanceof mysqli) {
    $koneksi = $conn;
} else {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $koneksi = new mysqli("localhost", "root", "", "arsip_kecamatan");
    $koneksi->set_charset('utf8mb4');
}

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function nama_bulan(int $m): string {
    $nama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $nama[$m] ?? (string)$m;
}

// ===== FILTER BULANAN & SEARCH =====
$bulan  = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun  = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$mode   = $_GET['mode'] ?? '';
$search = trim((string)($_GET['search'] ?? ''));

if ($bulan < 1 || $bulan > 12) {
    $bulan = (int)date('n');
}
if ($tahun < 2000 || $tahun > 2100) {
    $tahun = (int)date('Y');
}

// ==== URL PRINT KE print_surat.php (template seperti cetak_arsip) ====
$fromDate = sprintf('%04d-%02d-01', $tahun, $bulan);
$lastDay  = (int)date('t', strtotime($fromDate));
$toDate   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $lastDay);

$printBase   = '../print_surat.php?kategori=surat_masuk';
$printParams = [
    'from' => $fromDate,
    'to'   => $toDate,
];
if ($search !== '') {
    $printParams['q'] = $search;
}
$printUrl = $printBase . '&' . http_build_query($printParams);

// ===== WHERE CLAUSE =====
$whereParts = [];
$whereParts[] = "MONTH(m.tanggal_masuk_surat)=" . (int)$bulan;
$whereParts[] = "YEAR(m.tanggal_masuk_surat)=" . (int)$tahun;

// RBAC: user biasa dibatasi ke seksi-nya via data_arsip.seksi_id
if (!$isAdminOrSekcam) {
    $whereParts[] = "a.seksi_id=" . (int)$seksiId;
}

// search umum
if ($search !== '') {
    $s = $koneksi->real_escape_string($search);
    $whereParts[] = "(
        m.pengirim    LIKE '%$s%' OR
        m.perihal     LIKE '%$s%' OR
        m.keterangan  LIKE '%$s%' OR
        a.nomor_surat LIKE '%$s%' OR
        a.judul       LIKE '%$s%'
    )";
}

$where = 'WHERE ' . implode(' AND ', $whereParts);

// ===== PAGINATION =====
$limit  = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

// hitung total
$sqlCount = "
    SELECT COUNT(*) AS jml
    FROM laporan_surat_masuk m
    LEFT JOIN data_arsip a ON a.id = m.data_arsip_id
    $where
";
$resTotal = $koneksi->query($sqlCount);
$rowTotal = $resTotal->fetch_assoc();
$total    = (int)($rowTotal['jml'] ?? 0);
$total_pages = max(1, (int)ceil($total / $limit));

// ===== SELECT DATA =====
$sql = "
    SELECT
        m.id,
        m.tanggal_masuk_surat,
        m.tanggal_surat,
        m.pengirim,
        m.perihal,
        m.keterangan,
        a.nomor_surat,
        a.judul,
        a.link,
        s.nama AS seksi_nama
    FROM laporan_surat_masuk m
    LEFT JOIN data_arsip a ON a.id = m.data_arsip_id
    LEFT JOIN seksi s       ON s.id = a.seksi_id
    $where
    ORDER BY m.tanggal_masuk_surat ASC, m.id ASC
    LIMIT $limit OFFSET $offset
";
$result = $koneksi->query($sql);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Bulanan Surat Masuk</title>

<!-- layout global + sidebar -->
<link rel="stylesheet" href="../css/dashboard.css?v=16">
<!-- Bootstrap -->
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

<style>
  body { background:#f5faff; font-size:0.95rem; }

  .card-header-arsip {
    background: linear-gradient(135deg,#2563eb,#22c55e);
    border-bottom:0;
    color:#ffffff;
  }
  .card-header-arsip h4,
  .card-header-arsip small {
    color:#ffffff;
  }

  .btn-icon-print {
    border:1px solid #d4d4d4;
    background:#ffffff;
    border-radius:999px;
    width:38px;
    height:38px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    padding:0;
    box-shadow:0 2px 4px rgba(15,23,42,0.12);
    color:#111827;
  }
  .btn-icon-print:hover {
    background:#f3f4f6;
  }
  .btn-icon-print svg {
    width:18px;
    height:18px;
  }

  .table th,.table td { vertical-align:middle; }

  /* Lebarkan kolom tanggal & paksa 1 baris */
  .table-laporan th.col-tgl-masuk,
  .table-laporan td.col-tgl-masuk,
  .table-laporan th.col-tgl-surat,
  .table-laporan td.col-tgl-surat {
    white-space: nowrap;
  }
  .table-laporan td.col-tgl-masuk,
  .table-laporan td.col-tgl-surat {
    text-align:center;
  }

  /* di layar lebar, kasih width persen supaya tidak terlalu sempit */
  @media (min-width: 992px) {
    .table-laporan th.col-tgl-masuk,
    .table-laporan td.col-tgl-masuk,
    .table-laporan th.col-tgl-surat,
    .table-laporan td.col-tgl-surat {
      width: 9%;
    }
  }

  @media print {
    .no-print,
    .sidebar {
      display:none !important;
    }
    body  { background:#fff; font-size:0.85rem; }
    .card { border:0; box-shadow:none; }
  }
</style>
<?php if ($mode === 'print'): ?>
<script>
window.addEventListener('load', function(){ window.print(); });
</script>
<?php endif; ?>
</head>
<body>
<div style="display:flex;min-height:100vh;align-items:stretch;">
  <?php require __DIR__ . '/../includes/sidebar.php'; ?>

  <main class="content">
    <div class="container-fluid mt-4 px-3">
      <div class="card shadow-lg rounded-4 border-0 w-100">
        <div class="card-header card-header-arsip text-white rounded-top-4 py-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h4 class="mb-0"> Rekap Bulanan Surat Masuk</h4>
              <small>
                Periode: <?= h(nama_bulan($bulan) . ' ' . $tahun) ?> |
                User: <?= $username ?> (<?= h($isAdminOrSekcam ? 'Admin/Sekcam' : 'User Seksi') ?>)
              </small>
            </div>
          </div>
        </div>

        <div class="card-body">

          <!-- FILTER + TAMPILKAN / RESET / ICON PRINT -->
          <form method="GET" class="row g-2 mb-3 no-print align-items-center">
            <div class="col-md-2">
              <select name="bulan" class="form-select form-select-sm">
                <?php for ($i=1; $i<=12; $i++): ?>
                  <option value="<?= $i ?>" <?= $i===$bulan?'selected':'' ?>>
                    <?= sprintf('%02d - %s', $i, nama_bulan($i)); ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="col-md-2">
              <?php $tahunSekarang = (int)date('Y'); ?>
              <select name="tahun" class="form-select form-select-sm">
                <?php for ($t=$tahunSekarang-3; $t<=$tahunSekarang+1; $t++): ?>
                  <option value="<?= $t ?>" <?= $t===$tahun?'selected':'' ?>><?= $t ?></option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="col-md-4">
              <input type="text"
                     name="search"
                     class="form-control form-control-sm"
                     placeholder="Cari nomor / judul / pengirim / perihal / keterangan"
                     value="<?= h($search) ?>">
            </div>

            <div class="col-md-2">
              <button class="btn btn-primary btn-sm w-100" type="submit">
                Tampilkan
              </button>
            </div>

            <div class="col-md-2 d-flex align-items-center gap-2">
              <a href="laporan_suratmasuk.php"
                 class="btn btn-outline-secondary btn-sm w-100">
                Reset
              </a>
              <a class="btn-icon-print"
                 href="<?= h($printUrl) ?>"
                 target="_blank"
                 title="Cetak / Simpan PDF">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 9V3h12v6" />
                  <path d="M6 18h12v3H6z" />
                  <path d="M6 14h12a3 3 0 0 0 3-3 2 2 0 0 0-2-2H5a2 2 0 0 0-2 2 3 3 0 0 0 3 3z" />
                </svg>
              </a>
            </div>
          </form>

          <!-- TABEL -->
          <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm table-laporan">
              <thead class="table-primary text-center">
                <tr>
                  <th>No.</th>
                  <?php if ($isAdminOrSekcam): ?><th>Seksi</th><?php endif; ?>
                  <th class="col-tgl-masuk">Tanggal Masuk</th>
                  <th class="col-tgl-surat">Tanggal Surat</th>
                  <th>Nomor Surat</th>
                  <th>Judul</th>
                  <th>Pengirim</th>
                  <th>Perihal</th>
                  <th>Keterangan</th>
                  <th>Link</th>
                </tr>
              </thead>
              <tbody>
              <?php if ($result && $result->num_rows > 0): $no=$offset+1; while($row=$result->fetch_assoc()): ?>
                <tr>
                  <td><?= $no++ ?></td>
                  <?php if ($isAdminOrSekcam): ?>
                    <td><?= h($row['seksi_nama'] ?? '-') ?></td>
                  <?php endif; ?>
                  <td class="col-tgl-masuk"><?= h($row['tanggal_masuk_surat']) ?></td>
                  <td class="col-tgl-surat"><?= h($row['tanggal_surat']) ?></td>
                  <td><?= h($row['nomor_surat'] ?? '-') ?></td>
                  <td><?= h($row['judul'] ?? '-') ?></td>
                  <td><?= h($row['pengirim'] ?? '-') ?></td>
                  <td><?= h($row['perihal'] ?? '-') ?></td>
                  <td><?= h($row['keterangan'] ?? '-') ?></td>
                  <td class="text-center">
                    <?php if (!empty($row['link'])): ?>
                      <a href="<?= h($row['link']) ?>" target="_blank" rel="noopener">Buka</a>
                    <?php else: ?>
                      -
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endwhile; else: ?>
                <tr>
                  <td colspan="<?= $isAdminOrSekcam?10:9 ?>" class="text-center">
                    Belum ada data untuk periode ini.
                  </td>
                </tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>

          <!-- PAGINATION -->
          <nav class="no-print">
            <ul class="pagination">
            <?php for ($i=1; $i<=$total_pages; $i++): ?>
              <li class="page-item <?= ($i==$page?'active':'') ?>">
                <a class="page-link"
                   href="?page=<?= $i ?>&bulan=<?= $bulan ?>&tahun=<?= $tahun ?>&search=<?= urlencode($search) ?>">
                   <?= $i ?>
                </a>
              </li>
            <?php endfor; ?>
            </ul>
          </nav>

        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
