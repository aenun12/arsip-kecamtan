<?php
// surat_keluar/DataSuratKeluar.php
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
    header('Location: ../index.php?msg=Silakan+login');
    exit;
}

require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';

if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

$username = htmlspecialchars(
    $_SESSION['username'] ?? '',
    ENT_QUOTES
);

$seksiId = (int)($_SESSION['seksi_id'] ?? 0);

$isAdmin = isCamat($conn);
$isSuperAdmin = isSuperAdmin($conn);

$canViewAll = hasPermission(
    $conn,
    'view_arsip_all'
);

$canEdit = hasPermission(
    $conn,
    'edit_surat_keluar'
);

$canDelete = hasPermission(
    $conn,
    'hapus_surat_keluar'
);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$deleted = isset($_GET['deleted']) ? 1 : 0;
$updated = isset($_GET['updated']) ? 1 : 0;

/*
|--------------------------------------------------------------------------
| Filter
|--------------------------------------------------------------------------
*/

$from = trim($_GET['from'] ?? '');
$to   = trim($_GET['to'] ?? '');
$q    = trim($_GET['q'] ?? '');

$where  = "a.kategori = 'surat_keluar'";
$params = [];
$types  = '';

if ($from !== '') {
    $where .= " AND a.tanggal >= ?";
    $params[] = $from;
    $types .= 's';
}

if ($to !== '') {
    $where .= " AND a.tanggal <= ?";
    $params[] = $to;
    $types .= 's';
}

if ($q !== '') {

    $where .= "
        AND (
            a.nomor_surat LIKE ?
            OR a.judul LIKE ?
            OR a.perihal LIKE ?
            OR a.pembuat LIKE ?
            OR a.penerima LIKE ?
        )
    ";

    $like = "%{$q}%";

    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;

    $types .= 'sssss';
}

/*
|--------------------------------------------------------------------------
| Pembatasan Seksi
|--------------------------------------------------------------------------
| Jika tidak memiliki view_arsip_all
| maka hanya melihat data seksi sendiri
*/

if (!$canViewAll) {

    $where .= " AND a.seksi_id = ?";

    $params[] = $seksiId;
    $types .= 'i';
}

/*
|--------------------------------------------------------------------------
| Query Data
|--------------------------------------------------------------------------
*/

$sql = "
    SELECT
        MIN(a.id)               AS id,
        a.nomor_surat,
        MAX(a.judul)            AS judul,
        MAX(a.perihal)          AS perihal,
        MAX(a.pembuat)          AS pembuat,
        MAX(a.penerima)         AS tujuan,
        MAX(a.tanggal)          AS tanggal_surat,
        MAX(DATE(a.created_at)) AS tanggal_upload,
        MAX(a.kategori)         AS kode_surat,
        MAX(a.perihal)          AS ringkasan,
        MAX(a.link)             AS link
    FROM data_arsip a
    WHERE {$where}
    GROUP BY a.nomor_surat
    ORDER BY
        MAX(a.tanggal) DESC,
        MAX(a.created_at) DESC
";

if (!empty($params)) {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die('Query error: ' . $conn->error);
    }

    $stmt->bind_param(
        $types,
        ...$params
    );

    $stmt->execute();

    $result = $stmt->get_result();

} else {

    $result = $conn->query($sql);

    if (!$result) {
        die('Query error: ' . $conn->error);
    }
}

function h(?string $value): string
{
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Data Surat Keluar</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="../css/dashboard.css?v=16">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    .card-header-arsip {
      background: linear-gradient(135deg,#2563eb,#22c55e);
      border-bottom: 0;
      color:#ffffff;
    }
    .card-header-arsip h4,
    .card-header-arsip small {
      color:#ffffff;
    }

    .btn-icon-print{
      width:40px;
      height:40px;
      border-radius:999px;
      border:1px solid #d1d5db;
      background:#ffffff;
      display:flex;
      align-items:center;
      justify-content:center;
      padding:0;
      color:#111827;
      box-shadow:0 1px 2px rgba(15,23,42,0.08);
      cursor:pointer;
    }
    .btn-icon-print svg{
      width:20px;
      height:20px;
    }
    .btn-icon-print:hover{
      background:#f9fafb;
    }

    @media print{
      .no-print,
      .sidebar,
      .welcome,
      .menu-title,
      .btn,
      a{
        display:none !important;
      }
      body  { background:#fff !important; }
      .content { padding:0 !important; }
    }
  </style>
</head>
<body>
<div class="wrapper">
  <?php include dirname(__DIR__) . '/includes/sidebar.php'; ?>

  <main class="content">
    <div class="container-fluid mt-4 px-3">
      <div class="card shadow-lg rounded-4 border-0 w-100">
        <div class="card-header card-header-arsip text-white rounded-top-4 py-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h4 class="mb-0"> Data Surat Keluar</h4>
              <small>
                User: <?= $username ?> (<?= h($role) ?>)
              </small>
            </div>
          </div>
        </div>

        <div class="card-body">
          <?php if ($deleted): ?>
            <div class="alert alert-success no-print">Data surat keluar berhasil dihapus.</div>
          <?php endif; ?>
          <?php if ($updated): ?>
            <div class="alert alert-success no-print">Data surat keluar berhasil diperbarui.</div>
          <?php endif; ?>

          <!-- BARIS FILTER + ICON PRINT (SEJAJAR) -->
          <div class="d-flex flex-wrap align-items-center gap-2 mb-3 no-print">
            <!-- form filter -->
            <form class="row g-2 flex-grow-1" method="get" action="DataSuratKeluar.php">
              <div class="col-md-2">
                <input type="date"
                       name="from"
                       value="<?= h($from) ?>"
                       class="form-control form-control-sm"
                       title="Dari tanggal">
              </div>
              <div class="col-md-2">
                <input type="date"
                       name="to"
                       value="<?= h($to) ?>"
                       class="form-control form-control-sm"
                       title="Sampai tanggal">
              </div>
              <div class="col-md-4">
                <input type="text"
                       name="q"
                       value="<?= h($q) ?>"
                       class="form-control form-control-sm"
                       placeholder="Cari nomor, judul, tujuan, perihal">
              </div>
              <div class="col-md-2">
                <button type="submit" class="btn btn-primary btn-sm w-100">
                  Tampilkan
                </button>
              </div>
              <div class="col-md-2">
                <a href="DataSuratKeluar.php" class="btn btn-outline-secondary btn-sm w-100">
                  Reset
                </a>
              </div>
            </form>

            <!-- form print (icon) -->
            <form method="get"
                  action="../print_surat.php"
                  target="_blank"
                  class="d-flex align-items-center">
              <input type="hidden" name="kategori" value="surat_keluar">
              <input type="hidden" name="from" value="<?= h($from) ?>">
              <input type="hidden" name="to"   value="<?= h($to) ?>">
              <input type="hidden" name="q"    value="<?= h($q) ?>">
              <button type="submit" class="btn-icon-print" title="Cetak / Simpan PDF">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                     stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M6 9V3h12v6" />
                  <path d="M6 18h12v3H6z" />
                  <path d="M6 14h12a3 3 0 0 0 3-3 2 2 0 0 0-2-2H5a2 2 0 0 0-2 2 3 3 0 0 0 3 3z" />
                </svg>
              </button>
            </form>
          </div>

          <div class="table-responsive">
            <table class="table table-bordered table-striped table-sm">
              <thead class="table-primary text-center">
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
                  <th>Link</th>
                  <th class="no-print">Aksi</th>
                </tr>
              </thead>
              <tbody>
              <?php
              $no = 1;
              if ($result && $result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                  $tgl   = $row['tanggal_surat'] ?: $row['tanggal_upload'];
                  $link  = !empty($row['link'])
                    ? "<a href='" . h($row['link']) . "' target='_blank' rel='noopener'>Lihat</a>"
                    : "-";
                  $idRow   = (int)$row['id'];
                  $noSurat = h($row['nomor_surat']);
                  ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <td><?= h($tgl) ?></td>
                    <td><?= h($row['kode_surat']) ?></td>
                    <td><?= $noSurat ?></td>
                    <td><?= h($row['judul']) ?></td>
                    <td><?= h($row['perihal']) ?></td>
                    <td><?= h($row['pembuat']) ?></td>
                    <td><?= h($row['tujuan']) ?></td>
                    <td><?= h($row['ringkasan']) ?></td>
                    <td><?= $link ?></td>
                    <td class="no-print">
                      <?php if ($canEdit): ?>
    <a href="editSk.php?id=<?= (int)$row['id'] ?>"
       class="btn btn-warning btn-sm">
        Edit
    </a>
<?php endif; ?>

<div class="btn-group">

    <?php if ($canEdit): ?>
        <a href="editSk.php?id=<?= (int)$row['id'] ?>"
           class="btn btn-sm btn-outline-warning">
            Edit
        </a>
    <?php endif; ?>

    <?php if ($canDelete): ?>
        <form method="post"
              action="hapusSk.php"
              class="d-inline"
              onsubmit="return confirm('Hapus semua data untuk nomor surat ini?');">

            <input type="hidden"
                   name="csrf"
                   value="<?= h($_SESSION['csrf']) ?>">

            <input type="hidden"
                   name="id"
                   value="<?= $idRow ?>">

            <input type="hidden"
                   name="nomor_surat"
                   value="<?= $noSurat ?>">

            <button type="submit"
                    class="btn btn-sm btn-outline-danger">
                Hapus
            </button>

        </form>

                        -
                      <?php endif; ?>
                    </td>
                  </tr>
                  <?php
                }
              } else {
                echo "<tr><td colspan='11' class='text-center'>Belum ada arsip</td></tr>";
              }
              if (isset($st) && $st instanceof mysqli_stmt) {
                  $st->close();
              }
              ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </main>
</div>
</body>
</html>
