<?php
// surat_keluar/laporan_suratkeluar.php — Rekap Bulanan Surat Keluar (basis tabel laporan_surat_keluar + RBAC + sinkron Sheets)

set_time_limit(300);

// ===== SESSION & RBAC =====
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

$role            = $_SESSION['role'] ?? '';
$seksiId         = (int)($_SESSION['seksi_id'] ?? 0);
$isAdminOrSekcam = in_array($role, ['admin', 'sekcam'], true);
$username        = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);

// ===== KONEKSI DB =====
require __DIR__ . '/../db.php';

if (isset($conn) && $conn instanceof mysqli) {
    $koneksi = $conn;
} elseif (!isset($koneksi) || !$koneksi instanceof mysqli) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $koneksi = new mysqli("localhost", "root", "", "arsip_kecamatan");
    $koneksi->set_charset('utf8mb4');
}

// ===== GOOGLE SHEETS (untuk toggle keterangan) =====
require __DIR__ . '/../vendor/autoload.php';

use Google\Client as Google_Client;
use Google\Service\Sheets as Google_Service_Sheets;

function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function nama_bulan(int $m): string {
    $nama = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    return $nama[$m] ?? (string)$m;
}

function colLetterFromIndex(int $idx): string {
    $idx += 1;
    $col = '';
    while ($idx > 0) {
        $rem = ($idx - 1) % 26;
        $col = chr(65 + $rem) . $col;
        $idx = intdiv($idx - 1, 26);
    }
    return $col;
}

/* =======================================================
   TOGGLE STATUS KETERANGAN (Sudah Dikirim / Belum Dikirim)
   ======================================================= */
if (isset($_POST['toggle_keterangan'])) {
    $id  = (int)($_POST['id'] ?? 0);
    $cur = strtolower(trim((string)($_POST['status'] ?? '')));

    $isSudah = in_array($cur, [
        'sudah',
        'sudah dikirim',
        'sudah_dikirim',
        'sudahdikirim',
        'sudah terkirim',
        '📦 data sudah dikirim',
        'sudah dikirim '
    ], true);

    $newStatus = $isSudah ? 'belum dikirim' : 'sudah dikirim';

    // update DB (kolom keterangan di laporan_surat_keluar)
    $stmt = mysqli_prepare($koneksi, "UPDATE laporan_surat_keluar SET keterangan=? WHERE id=?");
    mysqli_stmt_bind_param($stmt, "si", $newStatus, $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Sinkron ke Sheets pada kolom header "KETERANGAN"
    try {
        $client = new Google_Client();
        $client->setAuthConfig(__DIR__ . '/../keys/arsip-kecamatan-akses-sheet.json');
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);

        $client->setHttpClient(new \GuzzleHttp\Client([
            'timeout'         => 20,
            'connect_timeout' => 5,
        ]));

        $sheetsService = new Google_Service_Sheets($client);

        $spreadsheetId = "1grsqDEh1-sXT50bnZ6eJssuxnl459fPDnloiYSfPwRE";
        $sheetTitle    = 'Laporan Surat Keluar';

        $res = mysqli_query($koneksi, "SELECT no_urut FROM laporan_surat_keluar WHERE id={$id} LIMIT 1");
        if ($res && $row = mysqli_fetch_assoc($res)) {
            $no_urut = (int)$row['no_urut'];

            // baca header baris 2
            $hdrRes   = $sheetsService->spreadsheets_values->get($spreadsheetId, "'{$sheetTitle}'!A2:Z2");
            $hdrVals  = $hdrRes->getValues();
            $headers  = $hdrVals[0] ?? [];
            $hdrNorm  = array_map(fn($h) => strtoupper(trim((string)$h)), $headers);
            $ketIndex = array_search('KETERANGAN', $hdrNorm);
            if ($ketIndex === false) {
                $ketIndex = 8; // fallback: kolom I (index 8)
            }

            // cari baris berdasarkan NO (kolom A)
            $rangeCheck      = "'{$sheetTitle}'!A3:A";
            $resultExisting  = $sheetsService->spreadsheets_values->get($spreadsheetId, $rangeCheck);
            $valuesExisting  = $resultExisting->getValues();

            if ($valuesExisting) {
                foreach ($valuesExisting as $i => $r) {
                    if (isset($r[0]) && (int)$r[0] === $no_urut) {
                        $targetRow       = $i + 3;
                        $targetColLetter = colLetterFromIndex((int)$ketIndex);

                        $body = new Google_Service_Sheets\ValueRange([
                            'values' => [[ $newStatus ]]
                        ]);

                        $sheetsService->spreadsheets_values->update(
                            $spreadsheetId,
                            "'{$sheetTitle}'!{$targetColLetter}{$targetRow}",
                            $body,
                            ['valueInputOption' => 'RAW']
                        );
                        break;
                    }
                }
            }
        }
    } catch (Exception $e) {
        error_log("Gagal update status di Sheets: " . $e->getMessage());
    }

    header("Location: laporan_suratkeluar.php");
    exit;
}

/* =======================
   CRUD TAMBAH / EDIT / HAPUS
   ======================= */
if (isset($_POST['action_crud'])) {
    $action = $_POST['action_crud'];
    $id     = (int)($_POST['id'] ?? 0);

    $no_urut           = $_POST['no_urut']           ?? null;
    $kode              = $_POST['kode']              ?? null;
    $nomor_surat       = $_POST['nomor_surat']       ?? '';
    $judul_surat       = $_POST['judul_surat']       ?? '';
    $perihal           = $_POST['perihal']           ?? '';
    $penerima          = $_POST['penerima']          ?? '';
    $pembuat           = $_POST['pembuat']           ?? '';
    $tanggal_pembuatan = $_POST['tanggal_pembuatan'] ?? '';
    $keterangan        = $_POST['keterangan']        ?? '';

    if ($action === 'tambah') {
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO laporan_surat_keluar
             (data_arsip_id, no_urut, kode, nomor_surat, judul_surat,
              perihal, penerima, pembuat, tanggal_pembuatan, keterangan)
             VALUES (NULL,?,?,?,?,?,?,?,?,?)"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "issssssss",
            $no_urut,
            $kode,
            $nomor_surat,
            $judul_surat,
            $perihal,
            $penerima,
            $pembuat,
            $tanggal_pembuatan,
            $keterangan
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } elseif ($action === 'edit') {
        $stmt = mysqli_prepare(
            $koneksi,
            "UPDATE laporan_surat_keluar
             SET no_urut=?, kode=?, nomor_surat=?, judul_surat=?, perihal=?,
                 penerima=?, pembuat=?, tanggal_pembuatan=?, keterangan=?
             WHERE id=?"
        );
        mysqli_stmt_bind_param(
            $stmt,
            "issssssssi",
            $no_urut,
            $kode,
            $nomor_surat,
            $judul_surat,
            $perihal,
            $penerima,
            $pembuat,
            $tanggal_pembuatan,
            $keterangan,
            $id
        );
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);

    } elseif ($action === 'hapus') {
        $stmt = mysqli_prepare($koneksi, "DELETE FROM laporan_surat_keluar WHERE id=?");
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
    }

    header("Location: laporan_suratkeluar.php");
    exit;
}

/* ===============================
   FILTER BULANAN + SEARCH + PAGING
   =============================== */

$bulan = isset($_GET['bulan']) ? (int)$_GET['bulan'] : (int)date('n');
$tahun = isset($_GET['tahun']) ? (int)$_GET['tahun'] : (int)date('Y');
$mode  = $_GET['mode'] ?? '';

if ($bulan < 1 || $bulan > 12)       { $bulan = (int)date('n'); }
if ($tahun < 2000 || $tahun > 2100)  { $tahun = (int)date('Y'); }

$search = trim((string)($_GET['search'] ?? ''));

// ==== URL PRINT KE print_surat.php (template seperti cetak_arsip) ====
$fromDate = sprintf('%04d-%02d-01', $tahun, $bulan);
$lastDay  = (int)date('t', strtotime($fromDate));
$toDate   = sprintf('%04d-%02d-%02d', $tahun, $bulan, $lastDay);

$printBaseKeluar   = '../print_surat.php?kategori=surat_keluar';
$printParamsKeluar = [
    'from' => $fromDate,
    'to'   => $toDate,
];
if ($search !== '') {
    $printParamsKeluar['q'] = $search;
}
$printUrlKeluar = $printBaseKeluar . '&' . http_build_query($printParamsKeluar);

$whereParts = [];
$whereParts[] = "k.tanggal_pembuatan IS NOT NULL
                 AND k.tanggal_pembuatan <> ''
                 AND k.tanggal_pembuatan <> '0000-00-00'";
$whereParts[] = "MONTH(k.tanggal_pembuatan) = " . (int)$bulan;
$whereParts[] = "YEAR(k.tanggal_pembuatan)  = " . (int)$tahun;

if (!$isAdminOrSekcam) {
    $whereParts[] = "a.seksi_id = " . (int)$seksiId;
}

if ($search !== '') {
    $s = mysqli_real_escape_string($koneksi, $search);
    $whereParts[] = "(
        COALESCE(a.kategori, k.kode) LIKE '%$s%' OR
        k.nomor_surat LIKE '%$s%' OR
        k.judul_surat LIKE '%$s%' OR
        k.perihal     LIKE '%$s%' OR
        k.penerima    LIKE '%$s%' OR
        k.pembuat     LIKE '%$s%' OR
        k.keterangan  LIKE '%$s%'
    )";
}

$where = $whereParts ? ('WHERE ' . implode(' AND ', $whereParts)) : '';

$limit  = 10;
$page   = max(1, (int)($_GET['page'] ?? 1));
$offset = ($page - 1) * $limit;

/* =========================
   SELECT DATA REKAP KELUAR
   ========================= */
$sql = "
    SELECT
        k.id,
        k.no_urut,
        COALESCE(a.kategori, k.kode) AS kode,
        k.nomor_surat,
        k.judul_surat,
        k.perihal,
        k.penerima,
        k.pembuat,
        k.tanggal_pembuatan,
        CASE
            WHEN LOWER(TRIM(k.keterangan)) IN (
                'sudah', 'sudah dikirim', 'sudahdikirim', 'sudah_dikirim', 'sudah terkirim'
            )
            THEN 'Sudah Dikirim'
            ELSE 'Belum Dikirim'
        END AS keterangan
    FROM laporan_surat_keluar k
    LEFT JOIN data_arsip a ON a.id = k.data_arsip_id
    $where
    ORDER BY
        (k.no_urut IS NULL),
        CAST(COALESCE(k.no_urut, k.id) AS UNSIGNED) ASC,
        k.id ASC
    LIMIT $limit OFFSET $offset
";
$result = mysqli_query($koneksi, $sql);

$countRes = mysqli_query(
    $koneksi,
    "SELECT COUNT(*) AS jml
     FROM laporan_surat_keluar k
     LEFT JOIN data_arsip a ON a.id = k.data_arsip_id
     $where"
);
$totalRow    = $countRes ? mysqli_fetch_assoc($countRes) : ['jml' => 0];
$total       = (int)($totalRow['jml'] ?? 0);
$total_pages = (int)ceil(max($total, 0) / $limit);

?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Rekap Bulanan Surat Keluar</title>

<!-- CSS GLOBAL DASHBOARD -->
<link rel="stylesheet" href="../css/dashboard.css?v=16">
<!-- BOOTSTRAP -->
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

  @media print {
    .no-print { display:none !important; }
    .sidebar { display:none !important; }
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
              <h4 class="mb-0"> Rekap Bulanan Surat Keluar</h4>
              <small>
                Periode: <?= h(nama_bulan($bulan) . ' ' . $tahun) ?> |
                User: <?= $username ?> (<?= h($isAdminOrSekcam ? 'Admin/Sekcam' : 'User Seksi') ?>)
              </small>
            </div>
          </div>
        </div>

        <div class="card-body">

          <!-- FILTER + ICON PRINT DALAM 1 BARIS -->
          <form method="GET" class="row g-2 mb-3 no-print align-items-center">
            <div class="col-md-2">
              <select name="bulan" class="form-select form-select-sm">
                <?php for ($i=1; $i<=12; $i++): ?>
                  <option value="<?= $i ?>" <?= $i === $bulan ? 'selected' : '' ?>>
                    <?= sprintf('%02d - %s', $i, nama_bulan($i)); ?>
                  </option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="col-md-2">
              <?php $tahunSekarang = (int)date('Y'); ?>
              <select name="tahun" class="form-select form-select-sm">
                <?php for ($t = $tahunSekarang - 3; $t <= $tahunSekarang + 1; $t++): ?>
                  <option value="<?= $t ?>" <?= $t === $tahun ? 'selected' : '' ?>><?= $t ?></option>
                <?php endfor; ?>
              </select>
            </div>

            <div class="col-md-4">
              <input type="text"
                     name="search"
                     class="form-control form-control-sm"
                     placeholder="Cari kode / nomor / judul / perihal / penerima / pembuat"
                     value="<?= h($search) ?>">
            </div>

            <div class="col-md-2">
              <button class="btn btn-primary btn-sm w-100" type="submit">
                Tampilkan
              </button>
            </div>

            <div class="col-md-2 d-flex align-items-center gap-2">
              <a href="laporan_suratkeluar.php"
                 class="btn btn-outline-secondary btn-sm w-100">
                Reset
              </a>
              <a class="btn-icon-print"
                 href="<?= h($printUrlKeluar) ?>"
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

          <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
              <thead class="table-primary text-center">
              <tr>
                <th>No.</th>
                <th>Kode</th>
                <th>Nomor Surat</th>
                <th>Judul Surat</th>
                <th>Perihal</th>
                <th>Penerima</th>
                <th>Pembuat</th>
                <th>Tanggal</th>
                <th>Keterangan</th>
                <th class="no-print">Aksi</th>
              </tr>
              </thead>
              <tbody>
              <?php if ($result && mysqli_num_rows($result) > 0): $no = $offset + 1; ?>
                <?php while ($row = mysqli_fetch_assoc($result)): ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <td><?= h($row['kode']) ?></td>
                    <td><?= h($row['nomor_surat']) ?></td>
                    <td><?= h($row['judul_surat']) ?></td>
                    <td><?= h($row['perihal']) ?></td>
                    <td><?= h($row['penerima']) ?></td>
                    <td><?= h($row['pembuat']) ?></td>
                    <td><?= h($row['tanggal_pembuatan']) ?></td>
                    <td>
                      <?= $row['keterangan'] === 'Sudah Dikirim'
                            ? '📦 Data sudah dikirim'
                            : '⏳ Data belum dikirim' ?>
                    </td>
                    <td class="text-center no-print">
                      <form method="POST" style="display:inline">
                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                        <input type="hidden" name="status" value="<?= h($row['keterangan']) ?>">
                        <button type="submit"
                                name="toggle_keterangan"
                                class="btn btn-sm <?= $row['keterangan'] === 'Sudah Dikirim' ? 'btn-warning' : 'btn-success' ?>">
                          <?= $row['keterangan'] === 'Sudah Dikirim' ? 'Batalkan' : 'Kirim' ?>
                        </button>
                      </form>
                      <form method="POST" style="display:inline" onsubmit="return confirm('Hapus data ini?');">
                        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                        <input type="hidden" name="action_crud" value="hapus">
                        <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                      </form>
                    </td>
                  </tr>
                <?php endwhile; ?>
              <?php else: ?>
                <tr><td colspan="10" class="text-center">Belum ada data untuk periode ini.</td></tr>
              <?php endif; ?>
              </tbody>
            </table>
          </div>

          <nav class="no-print">
            <ul class="pagination">
              <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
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
