<?php
// =========================
// dashboard.php — ringkasan + diagram seksi + panel notif
// =========================
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

/*
|--------------------------------------------------------------------------
| Validasi Login
|--------------------------------------------------------------------------
*/
if (
    empty($_SESSION['login']) &&
    empty($_SESSION['user_id'])
) {
    header("Location: index.php?msg=Silakan login dahulu");
    exit;
}
/*echo '<pre>';
print_r($_SESSION);
echo '</pre>';
exit;*/
require __DIR__ . '/db.php';
require __DIR__ . '/vendor/autoload.php';
require __DIR__ . '/includes/notif_helper.php';
require_once __DIR__ . '/rbac.php';
/** 
echo '<pre>';
echo 'Role = '.getUserRole($conn, (int)$_SESSION['user_id']).PHP_EOL;
print_r(getUserPermissions($conn, (int)$_SESSION['user_id']));
echo '</pre>';
exit;
//*/
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

/*
|--------------------------------------------------------------------------
| RBAC
|--------------------------------------------------------------------------
*/
$isSuperAdmin = hasRole($conn, 'super_admin');   // Kasubag
$isAdmin      = hasRole($conn, 'camat');         // Camat
$isPetugas    = hasRole($conn, 'petugas_seksi'); // Seksi    // Petugas

$userId   = (int)($_SESSION['user_id'] ?? 0);
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

$usernameRaw = trim((string)($_SESSION['username'] ?? ''));
$username    = htmlspecialchars(
    $usernameRaw,
    ENT_QUOTES,
    'UTF-8'
);

/*
|--------------------------------------------------------------------------
| Sekcam boleh upload dari dashboard
|--------------------------------------------------------------------------
*/
$isSekcamAdmin = (
    $isAdmin &&
    $seksiId === 2
);

/*
|--------------------------------------------------------------------------
| Flash Message
|--------------------------------------------------------------------------
*/
$uploadMessage = $_SESSION['uploadMessage'] ?? '';
unset($_SESSION['uploadMessage']);

/*
|--------------------------------------------------------------------------
| Master Jenis Surat
|--------------------------------------------------------------------------
*/
$jenisList = [];

if (
    $rsJenis = $conn->query("
        SELECT id, kode, nama
        FROM jenis_surat
        ORDER BY id ASC
    ")
) {
    while ($row = $rsJenis->fetch_assoc()) {
        $jenisList[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Master Seksi
|--------------------------------------------------------------------------
*/
$optSeksi = [];

if (
    $rsSeksi = $conn->query("
        SELECT id, nama
        FROM seksi
        ORDER BY id ASC
    ")
) {
    while ($row = $rsSeksi->fetch_assoc()) {
        $optSeksi[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Nama Seksi Aktif
|--------------------------------------------------------------------------
*/
$namaSeksiAktif = '';

foreach ($optSeksi as $sx) {

    if ((int)$sx['id'] === $seksiId) {

        $namaSeksiAktif = htmlspecialchars(
            (string)$sx['nama'],
            ENT_QUOTES,
            'UTF-8'
        );

        break;
    }
}

/*
|--------------------------------------------------------------------------
| Fallback Jika Seksi Tidak Ditemukan
|--------------------------------------------------------------------------
*/
if ($namaSeksiAktif === '') {

    $currentRole = strtolower(
        (string)getUserRole($conn, $userId)
    );

    $roleLabel = [
    'super_admin'   => 'Kasubag',
    'camat'         => 'Camat',
    'petugas_seksi' => 'Petugas Seksi'
];

    if ($usernameRaw !== '') {

        $namaSeksiAktif = htmlspecialchars(
            $usernameRaw,
            ENT_QUOTES,
            'UTF-8'
        );

    } else {

        $namaSeksiAktif = htmlspecialchars(
            $roleLabel[$currentRole] ?? 'User',
            ENT_QUOTES,
            'UTF-8'
        );
    }
}

// ===== label ruang lingkup =====
$RL_LABELS = [
  '000'=>'Umum','100'=>'Pemerintahan','200'=>'Politik','300'=>'Keamanan dan Ketertiban',
  '400'=>'Kesejahteraan Rakyat','500'=>'Perekonomian','600'=>'Pembangunan Daerah',
  '700'=>'Pengawasan','800'=>'Kepegawaian','900'=>'Keuangan'
];

// ===== filter list arsip =====
$filterKategori = $_GET['kategori'] ?? '';
$filterSeksiId  = isset($_GET['seksi_id']) && ctype_digit((string)$_GET['seksi_id']) ? (int)$_GET['seksi_id'] : null;
$filterJenisId  = isset($_GET['jenis_id']) && ctype_digit((string)$_GET['jenis_id']) ? (int)$_GET['jenis_id'] : null;
$filterQ        = trim($_GET['q'] ?? '');

// ===== utils querystring & pagination =====
function qs(array $pairs): string {
  $q = $_GET;
  foreach ($pairs as $k=>$v) { $q[$k] = $v; }
  return htmlspecialchars('?' . http_build_query($q), ENT_QUOTES);
}
function intget(string $k, int $default=1): int {
  $v = $_GET[$k] ?? $default;
  return (is_numeric($v) && (int)$v > 0) ? (int)$v : $default;
}

$PER_PAGE = 10;
$p_arsip  = intget('p_arsip', 1);
$offA     = ($p_arsip - 1) * $PER_PAGE;
$p_log    = intget('p_log', 1);
$offL     = ($p_log - 1) * $PER_PAGE;

// ===== basis query arsip (COUNT + DATA) =====
$baseFrom = " FROM data_arsip a
              JOIN seksi s ON s.id = a.seksi_id
              LEFT JOIN jenis_surat js ON js.id = a.jenis_id ";

$conds = [];
$bind  = '';
$args  = [];

if ($filterKategori === 'surat_masuk' || $filterKategori === 'surat_keluar') {
  $conds[] = "a.kategori = ?";
  $bind .= 's';
  $args[] = $filterKategori;
}
if ($isAdmin && $filterSeksiId) {
  $conds[] = "a.seksi_id = ?";
  $bind .= 'i';
  $args[] = $filterSeksiId;
}
if ($filterJenisId) {
  $conds[] = "a.jenis_id = ?";
  $bind .= 'i';
  $args[] = $filterJenisId;
}
if (!$isAdmin) {
  $conds[] = "a.seksi_id = ?";
  $bind .= 'i';
  $args[] = $seksiId;
}
if ($filterQ !== '') {
  $conds[] = "(a.nomor_surat   LIKE CONCAT('%',?,'%')
           OR a.judul         LIKE CONCAT('%',?,'%')
           OR a.perihal       LIKE CONCAT('%',?,'%')
           OR a.pengirim      LIKE CONCAT('%',?,'%')
           OR a.pembuat       LIKE CONCAT('%',?,'%')
           OR a.penerima      LIKE CONCAT('%',?,'%')
           OR a.ruang_lingkup LIKE CONCAT('%',?,'%'))";
  $bind .= 'sssssss';
  array_push($args, $filterQ,$filterQ,$filterQ,$filterQ,$filterQ,$filterQ,$filterQ);
}
$where = $conds ? (" WHERE ".implode(" AND ", $conds)) : "";

// kunci pengelompokan surat: kategori + nomor_surat (fallback id jika nomor_surat kosong)
$groupExpr = "CONCAT(a.kategori,'|',IFNULL(a.nomor_surat, a.id))";

// total rows arsip (jumlah surat unik)
$sqlCount = "SELECT COUNT(DISTINCT $groupExpr) AS c ".$baseFrom.$where;
$stmtC = $conn->prepare($sqlCount);
if ($bind) {
  $stmtC->bind_param($bind, ...$args);
}
$stmtC->execute();
$totalA = (int)($stmtC->get_result()->fetch_assoc()['c'] ?? 0);
$stmtC->close();

$totalPagesA = max(1, (int)ceil($totalA / $PER_PAGE));
if ($p_arsip > $totalPagesA) {
  $p_arsip = $totalPagesA;
  $offA = ($p_arsip - 1) * $PER_PAGE;
}

// data arsip per halaman
$sqlData = "
  SELECT
    MIN(a.id)              AS id,
    MAX(s.nama)            AS seksi_nama,
    a.kategori,
    MAX(a.tipe)            AS tipe,
    MAX(js.nama)           AS jenis_nama,
    MAX(a.nomor_surat)     AS nomor_surat,
    MAX(a.judul)           AS judul,
    MAX(a.perihal)         AS perihal,
    MAX(a.pengirim)        AS pengirim,
    MAX(a.penerima)        AS penerima,
    MAX(a.ruang_lingkup)   AS ruang_lingkup,
    MAX(a.pembuat)         AS pembuat,
    MAX(a.tanggal)         AS tanggal,
    MAX(a.link)            AS link,
    MAX(a.created_at)      AS created_at
  ".$baseFrom.$where."
  GROUP BY a.kategori, IFNULL(a.nomor_surat, a.id)
  ORDER BY MAX(a.created_at) DESC
  LIMIT ".$PER_PAGE." OFFSET ".$offA;

$stmt = $conn->prepare($sqlData);
if ($bind) {
  $stmt->bind_param($bind, ...$args);
}
$stmt->execute();
$result = $stmt->get_result();
$stmt->close();

// ===== ringkasan =====
$sum = ['total_all'=>0,'masuk'=>0,'keluar'=>0];
$perSeksi    = [];
$log         = null;
$totalL      = 0;
$totalPagesL = 1;
$notifUnread = 0;

if ($isAdmin) {
  $sqlSummary = "
    SELECT
      COUNT(DISTINCT CONCAT(kategori,'|',IFNULL(nomor_surat, id))) AS total_all,
      COUNT(DISTINCT CASE WHEN kategori='surat_masuk'
                          THEN CONCAT(kategori,'|',IFNULL(nomor_surat, id))
                     END) AS masuk,
      COUNT(DISTINCT CASE WHEN kategori='surat_keluar'
                          THEN CONCAT(kategori,'|',IFNULL(nomor_surat, id))
                     END) AS keluar
    FROM data_arsip
  ";
  if ($res = $conn->query($sqlSummary)) {
    $row = $res->fetch_assoc();
    $sum['total_all'] = (int)($row['total_all'] ?? 0);
    $sum['masuk']     = (int)($row['masuk'] ?? 0);
    $sum['keluar']    = (int)($row['keluar'] ?? 0);
  }

  $sqlPerSeksi = "
    SELECT
      s.id,
      s.nama,
      COUNT(DISTINCT CONCAT(a.kategori,'|',IFNULL(a.nomor_surat, a.id))) AS c
    FROM seksi s
    LEFT JOIN data_arsip a
           ON a.seksi_id = s.id
    GROUP BY s.id, s.nama
    ORDER BY FIELD(s.id,1,2), s.nama
  ";
  if ($r3 = $conn->query($sqlPerSeksi)) {
    while ($row = $r3->fetch_assoc()) {
      $perSeksi[] = $row;
    }
  }

  if ($rsN = $conn->query("SELECT COUNT(*) c FROM notif_admin WHERE status = 'unread'")) {
    $notifUnread = (int)($rsN->fetch_assoc()['c'] ?? 0);
  }

  $hasAudit = $conn->query("SHOW TABLES LIKE 'audit_log'");
  if ($hasAudit && $hasAudit->num_rows) {
    $resC = $conn->query("SELECT COUNT(*) AS c FROM audit_log");
    $totalL = (int)($resC->fetch_assoc()['c'] ?? 0);
    $totalPagesL = max(1, (int)ceil($totalL / $PER_PAGE));
    if ($p_log > $totalPagesL) {
      $p_log  = $totalPagesL;
      $offL   = ($p_log - 1) * $PER_PAGE;
    }

    $sqlL = "SELECT l.created_at,
                    u.username,
                    l.aksi,
                    l.objek,
                    l.objek_id,
                    l.keterangan
             FROM audit_log l
             LEFT JOIN pengguna u ON u.id = l.user_id
             ORDER BY l.created_at DESC
             LIMIT ".$PER_PAGE." OFFSET ".$offL;
    $log = $conn->query($sqlL);
  }

} else {
  $sqlSummarySeksi = "
    SELECT
      COUNT(DISTINCT CONCAT(kategori,'|',IFNULL(nomor_surat, id))) AS total_all,
      COUNT(DISTINCT CASE WHEN kategori='surat_masuk'
                          THEN CONCAT(kategori,'|',IFNULL(nomor_surat, id))
                     END) AS masuk,
      COUNT(DISTINCT CASE WHEN kategori='surat_keluar'
                          THEN CONCAT(kategori,'|',IFNULL(nomor_surat, id))
                     END) AS keluar
    FROM data_arsip
    WHERE seksi_id = ?
  ";
  if ($stmtT = $conn->prepare($sqlSummarySeksi)) {
    $stmtT->bind_param('i', $seksiId);
    if ($stmtT->execute()) {
      $res = $stmtT->get_result();
      $row = $res->fetch_assoc();
      $sum['total_all'] = (int)($row['total_all'] ?? 0);
      $sum['masuk']     = (int)($row['masuk'] ?? 0);
      $sum['keluar']    = (int)($row['keluar'] ?? 0);
    }
    $stmtT->close();
  }
}

// ===== kalender jadwal =====
date_default_timezone_set('Asia/Jakarta');

$todayTs = time();
$calTodayYmd = date('Y-m-d', $todayTs);

// batas minimal & maksimal bulan
$minTs   = strtotime('2020-01-01');                              // Jan 2020
$maxPlus = strtotime('+1 year', $todayTs);                        // +1 tahun dari hari ini
$maxTs   = strtotime(date('Y-m-01', $maxPlus));                   // awal bulan tsb

// ambil bulan/tahun dari query ?m= & ?y=, default bulan ini
$reqMonth = isset($_GET['m']) && ctype_digit((string)$_GET['m']) ? (int)$_GET['m'] : (int)date('n', $todayTs);
$reqYear  = isset($_GET['y']) && ctype_digit((string)$_GET['y']) ? (int)$_GET['y'] : (int)date('Y', $todayTs);
if ($reqMonth < 1 || $reqMonth > 12) {
  $reqMonth = (int)date('n', $todayTs);
}

$calFirst = strtotime(sprintf('%04d-%02d-01', $reqYear, $reqMonth));
if ($calFirst === false) {
  $calFirst = strtotime(date('Y-m-01', $todayTs));
}

// clamp ke range 2020 .. (today + 1 year)
if ($calFirst < $minTs) $calFirst = $minTs;
if ($calFirst > $maxTs) $calFirst = $maxTs;

$calMonth        = (int)date('n', $calFirst);
$calYear         = (int)date('Y', $calFirst);
$calFirstWeekday = (int)date('w', $calFirst);

// awal & akhir bulan terpilih
$calStartDate = date('Y-m-01', $calFirst);
$calEndDate   = date('Y-m-t', $calFirst);

// hitung prev/next month dalam batas
$hasPrev = $calFirst > $minTs;
$hasNext = $calFirst < $maxTs;

$prevMonth = $prevYear = $nextMonth = $nextYear = null;

if ($hasPrev) {
  $prevTs = strtotime('-1 month', $calFirst);
  if ($prevTs < $minTs) $prevTs = $minTs;
  $prevMonth = (int)date('n', $prevTs);
  $prevYear  = (int)date('Y', $prevTs);
}
if ($hasNext) {
  $nextTs = strtotime('+1 month', $calFirst);
  if ($nextTs > $maxTs) $nextTs = $maxTs;
  $nextMonth = (int)date('n', $nextTs);
  $nextYear  = (int)date('Y', $nextTs);
}

// eventCounts[YYYY-mm-dd] = jumlah agenda kehadiran hari itu
$eventCounts  = [];
$agendaByDate = [];

$sqlEvents = "
  SELECT
    DATE(a.jadwal_mulai) AS tgl,
    a.jadwal_mulai,
    a.lokasi,
    a.catatan_kegiatan,
    a.judul,
    a.perihal,
    a.pengirim,
    a.penerima,
    s.nama AS seksi_nama
  FROM notif_admin n
  JOIN data_arsip a ON a.id = n.arsip_id
  JOIN seksi s       ON s.id = a.seksi_id
  WHERE a.perlu_kehadiran = 1
    AND a.jadwal_mulai IS NOT NULL
    AND DATE(a.jadwal_mulai) BETWEEN ? AND ?
";

if (!$isAdmin) {
  $sqlEvents .= " AND a.seksi_id = ?";
}

$sqlEvents .= " ORDER BY a.jadwal_mulai ASC";

if ($stmtEv = $conn->prepare($sqlEvents)) {
  if ($isAdmin) {
    $stmtEv->bind_param('ss', $calStartDate, $calEndDate);
  } else {
    $stmtEv->bind_param('ssi', $calStartDate, $calEndDate, $seksiId);
  }

  if ($stmtEv->execute()) {
    $resEv = $stmtEv->get_result();
    while ($row = $resEv->fetch_assoc()) {
      $tgl = $row['tgl'] ?? null;
      if (!$tgl) {
        continue;
      }

      if (!isset($eventCounts[$tgl])) {
        $eventCounts[$tgl] = 0;
      }
      $eventCounts[$tgl]++;

      $agendaByDate[$tgl][] = [
        'seksi'    => $row['seksi_nama']        ?? '',
        'judul'    => $row['judul']             ?? '',
        'perihal'  => $row['perihal']           ?? '',
        'pengirim' => $row['pengirim']          ?? '',
        'penerima' => $row['penerima']          ?? '',
        'waktu'    => $row['jadwal_mulai']      ?? '',
        'lokasi'   => $row['lokasi']            ?? '',
        'catatan'  => $row['catatan_kegiatan']  ?? '',
      ];
    }
  }
  $stmtEv->close();
}

// susun grid kalender 6x7
$calWeeks    = [];
$week        = [];
$gridStartTs = strtotime('-'.$calFirstWeekday.' day', $calFirst);

for ($i = 0; $i < 42; $i++) {
  $ts       = strtotime("+$i day", $gridStartTs);
  $day      = (int)date('j', $ts);
  $dateStr  = date('Y-m-d', $ts);
  $monthNum = (int)date('n', $ts);
  $muted    = ($monthNum !== $calMonth);

  $week[] = [
    'day'   => $day,
    'date'  => $dateStr,
    'muted' => $muted,
  ];

  if (count($week) === 7) {
    $calWeeks[] = $week;
    $week = [];
  }
}

// ===== daftar notifikasi (panel bawah) =====
$rsList = null;
if ($isAdmin) {
  $sqlNotif = "SELECT n.*, a.judul AS judul_arsip, a.link
               FROM notif_admin n
               LEFT JOIN data_arsip a ON a.id = n.arsip_id
               ORDER BY n.created_at DESC
               LIMIT 5";
  $rsList = $conn->query($sqlNotif);
} else {
  $sqlNotif = "SELECT n.*, a.judul AS judul_arsip, a.link
               FROM notif_admin n
               LEFT JOIN data_arsip a ON a.id = n.arsip_id
               WHERE a.seksi_id = ?
               ORDER BY n.created_at DESC
               LIMIT 5";
  if ($stmtN = $conn->prepare($sqlNotif)) {
    $stmtN->bind_param('i', $seksiId);
    if ($stmtN->execute()) {
      $rsList = $stmtN->get_result();
    }
    $stmtN->close();
  }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard Arsip</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css?v=17">
<style>
  .calendar-month-nav{
    display:flex;
    align-items:center;
    gap:.35rem;
    font-weight:600;
    font-size:.9rem;
  }
  .calendar-month-label{
    min-width:120px;
    text-align:center;
  }
  .cal-nav-btn{
    display:inline-flex;
    align-items:center;
    justify-content:center;
    width:26px;
    height:26px;
    border-radius:999px;
    border:1px solid rgba(0,0,0,.05);
    background:#fff;
    color:#4b5563;
    text-decoration:none;
    font-size:14px;
    line-height:1;
    cursor:pointer;
  }
  .cal-nav-btn.disabled{
    opacity:.35;
    cursor:default;
    pointer-events:none;
  }

  /* Batasi lebar box Dashboard Camat agar tidak terlalu melebar
     dan isi 3 statistik lebih padat */
  .stat-box-vertical {
    max-width: 480px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(140px, 1fr));
    gap: .5rem;
  }
  .stat-box-vertical .stat-tile {
    text-align: center;
  }

  /* Perlebar kolom pencarian filter arsip */
  .arsip-table .filters {
    gap: .5rem;
  }
  .arsip-table .filters input[type="text"] {
    flex: 1 1 320px;
    min-width: 260px;
  }
</style>
</head>
<body>
  <div class="wrapper">
    <?php include __DIR__ . '/includes/sidebar.php'; ?>

    <main class="content">

      <!-- ===== HEADER DASHBOARD ===== -->
      <div class="dashboard-header">
        <div class="welcome-card">
          <div class="welcome-card-body">
            <p class="welcome-label">Dashboard</p>
            <h1>Selamat datang, <span><?= $namaSeksiAktif; ?></span></h1>
            <p class="welcome-sub">
              Sekarang:
              <span class="welcome-time">
                <?= date("H:i:s, d-m-Y"); ?>
              </span>
            </p>
            <p class="welcome-desc">
              Gunakan dashboard ini untuk memantau surat masuk, surat keluar,
              dan kegiatan yang dijadwalkan.
            </p>
          </div>

          <div class="welcome-illustration">
            <div class="welcome-shape main"></div>
            <div class="welcome-shape small-1"></div>
            <div class="welcome-shape small-2"></div>
          </div>
        </div>

        <aside class="header-right">
          <div class="header-right-top">
            <a href="#panel-notif" class="icon-btn" aria-label="Notifikasi">
              🔔<?php if ($isAdmin && $notifUnread>0): ?>
                <span class="badge-dot"></span>
              <?php endif; ?>
            </a>

            <a href="profile.php" class="profile-mini" aria-label="Buka Profil">
              <div class="profile-avatar">
                <?= strtoupper(substr($username ?: 'U', 0, 1)); ?>
              </div>
              <div class="profile-text">
                <span class="profile-name"><?= $username; ?></span>
                <span class="profile-role"><?= $namaSeksiAktif; ?></span>
              </div>
            </a>
          </div>

          <div class="calendar-card">
            <div class="calendar-header">
              <div>
                <h3>Jadwal Bulan Ini</h3>
                <p class="calendar-sub">Tanggal kegiatan berdasarkan arsip.</p>
              </div>
              <div class="calendar-month-nav">
                <?php if ($hasPrev): ?>
                  <a class="cal-nav-btn" href="<?= qs(['m'=>$prevMonth,'y'=>$prevYear]); ?>" aria-label="Bulan sebelumnya">&lsaquo;</a>
                <?php else: ?>
                  <span class="cal-nav-btn disabled" aria-hidden="true">&lsaquo;</span>
                <?php endif; ?>
                <span class="calendar-month-label"><?= date('F Y', $calFirst); ?></span>
                <?php if ($hasNext): ?>
                  <a class="cal-nav-btn" href="<?= qs(['m'=>$nextMonth,'y'=>$nextYear]); ?>" aria-label="Bulan berikutnya">&rsaquo;</a>
                <?php else: ?>
                  <span class="cal-nav-btn disabled" aria-hidden="true">&rsaquo;</span>
                <?php endif; ?>
              </div>
            </div>

            <div class="calendar-grid">
              <div class="calendar-row calendar-weekday">
                <span>Min</span><span>Sen</span><span>Sel</span>
                <span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span>
              </div>

              <?php foreach ($calWeeks as $week): ?>
                <div class="calendar-row">
                  <?php foreach ($week as $cell): ?>
                    <?php
                      $classes = ['day'];
                      if ($cell['muted']) {
                        $classes[] = 'muted';
                      }
                      if ($cell['date'] === $calTodayYmd) {
                        $classes[] = 'today';
                      }
                      $count    = $eventCounts[$cell['date']] ?? 0;
                      $hasEvent = $count > 0;
                      if ($hasEvent) {
                        $classes[] = 'has-event';
                      }
                    ?>
                    <span
                      class="<?= implode(' ', $classes); ?>"
                      data-date="<?= htmlspecialchars($cell['date'], ENT_QUOTES); ?>"
                      <?= $hasEvent ? 'title="'.htmlspecialchars($count.' agenda kehadiran', ENT_QUOTES).'"' : ''; ?>
                    >
                      <span class="day-number"><?= (int)$cell['day']; ?></span>

                      <?php if ($hasEvent): ?>
                        <span class="day-dots">
                          <?php
                            $maxDots  = 3;
                            $dotCount = min($count, $maxDots);
                            for ($i = 0; $i < $dotCount; $i++): ?>
                              <span class="dot"></span>
                          <?php endfor; ?>
                          <?php if ($count > $maxDots): ?>
                            <span class="dot more">+<?= (int)($count - $maxDots); ?></span>
                          <?php endif; ?>
                        </span>
                      <?php endif; ?>
                    </span>
                  <?php endforeach; ?>
                </div>
              <?php endforeach; ?>
            </div>
          </div>
        </aside>
      </div>
      <!-- ===== END HEADER DASHBOARD ===== -->

      <!-- ===== MODAL AGENDA KEHADIRAN ===== -->
      <div class="modal fade" id="agendaModal" tabindex="-1" aria-labelledby="agendaModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-scrollable modal-lg">
          <div class="modal-content">
            <div class="modal-header">
              <div>
                <h5 class="modal-title" id="agendaModalLabel">Agenda kehadiran</h5>
                <div id="agendaModalDate" class="text-muted small"></div>
              </div>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body" id="agendaModalBody">
              <!-- Diisi via JavaScript -->
            </div>
          </div>
        </div>
      </div>

      <?php if ($uploadMessage !== ''): ?>
        <div class="welcome success">
          <?= htmlspecialchars($uploadMessage, ENT_QUOTES) ?>
        </div>
      <?php endif; ?>

      <?php if ($isAdmin): ?>
        <!-- ==== RINGKASAN ADMIN: Dashboard Camat + Diagram Total Arsip per Seksi ==== -->
        <section class="mt-1 mb-3">
          <div class="row g-3 align-items-stretch">
            <!-- kiri: ringkasan total -->
            <div class="col-lg-7 col-xl-6 d-flex">
              <div class="upload-box flex-fill d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h6 class="mb-0">Dashboard Camat</h6>
                  <small class="text-muted">Ringkasan semua seksi</small>
                </div>

                <div class="stat-box-vertical">
                  <div class="stat-tile stat-tile-total">
                    <span class="stat-tile-label">Total Arsip</span>
                    <span class="stat-tile-value"><?= (int)$sum['total_all'] ?></span>
                  </div>
                  <div class="stat-tile stat-tile-masuk">
                    <span class="stat-tile-label">Surat Masuk</span>
                    <span class="stat-tile-value"><?= (int)$sum['masuk'] ?></span>
                  </div>
                  <div class="stat-tile stat-tile-keluar">
                    <span class="stat-tile-label">Surat Keluar</span>
                    <span class="stat-tile-value"><?= (int)$sum['keluar'] ?></span>
                  </div>
                </div>
              </div>
            </div>

            <!-- kanan: Diagram Total Arsip per Seksi -->
            <div class="col-lg-5 col-xl-6 d-flex">
              <div class="upload-box flex-fill d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-2">
                  <h6 class="mb-0">Total Arsip per Seksi</h6>
                  <small class="text-muted">Diagram batang</small>
                </div>
                <div class="flex-grow-1" style="min-height:240px;">
                  <?php if (!empty($perSeksi)): ?>
                    <canvas id="chartSeksiArsip"></canvas>
                  <?php else: ?>
                    <p class="text-muted small mb-0">Belum ada data arsip per seksi.</p>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        </section>

      <?php else: ?>
        <!-- ==== RINGKASAN UNTUK USER SEKSI ==== -->
        <section class="mt-1 mb-3">
          <div class="upload-box">
            <div class="d-flex justify-content-between align-items-center mb-2">
              <h3 class="mb-0">Arsip</h3>
              <small class="text-muted">Berdasarkan arsip di seksi Anda</small>
            </div>
            <div class="row row-cols-1 row-cols-sm-3 g-3 stat-tiles-row">
              <div class="col">
                <div class="stat-tile h-100">
                  <span class="stat-tile-label">Total Arsip</span>
                  <span class="stat-tile-value"><?= (int)$sum['total_all'] ?></span>
                </div>
              </div>
              <div class="col">
                <div class="stat-tile stat-tile-masuk h-100">
                  <span class="stat-tile-label">Surat Masuk</span>
                  <span class="stat-tile-value"><?= (int)$sum['masuk'] ?></span>
                </div>
              </div>
              <div class="col">
                <div class="stat-tile stat-tile-keluar h-100">
                  <span class="stat-tile-label">Surat Keluar</span>
                  <span class="stat-tile-value"><?= (int)$sum['keluar'] ?></span>
                </div>
              </div>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <!-- ================= Upload File + Isi Arsip ================= -->
      <?php if (!$isAdmin || $isSekcamAdmin): ?>
      <form action="proses_upload_arsip.php" method="POST" enctype="multipart/form-data"
            class="upload-box upload-form" id="arsipForm" autocomplete="off">
        <h3> Upload File Surat + Isi Arsip</h3>

        <div class="drop-zone" id="drop-zone" aria-label="Dropzone unggah berkas">
          <div class="dropzone-text">
            Klik untuk memilih file
            <br>atau seret & lepaskan di sini
            <br><small>PDF, JPG, PNG, DOC, DOCX, XLS, XLSX</small>
          </div>
          <input type="file" name="file_arsip" id="file_arsip"
                 accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx">
        </div>
        <div class="file-name" id="fileNamePreview" style="display:none;"></div>

        <input type="hidden" id="kategoriInput" name="kategori">

        <div class="form-grid form-grid--compact">
          <div class="field col-span-2">
            <label for="rename_file">Nama File</label>
            <input type="text" name="rename_file" id="rename_file" placeholder="Nama file baru (tanpa ekstensi)">
          </div>

          <div class="field">
            <label for="golonganSelect">Golongan Surat</label>
            <select name="golongan" id="golonganSelect" required>
              <option value="" selected disabled>— Pilih Golongan Surat —</option>
              <option value="surat_masuk">Surat Masuk</option>
              <option value="surat_keluar">Surat Keluar</option>
            </select>
          </div>

          <div class="field">
            <label for="tipe">Sifat Surat</label>
            <select name="tipe" id="tipe" required>
              <option value="" selected disabled>— Pilih Sifat Surat —</option>
              <option value="Sangat Rahasia">Sangat Rahasia</option>
              <option value="Rahasia">Rahasia</option>
              <option value="Terbatas">Terbatas</option>
              <option value="Biasa">Biasa</option>
            </select>
          </div>

          <div class="field">
            <label for="jenis_id">Jenis Surat</label>
            <select name="jenis_id" id="jenis_id" required>
              <option value="" selected disabled>— Pilih Jenis Surat —</option>
              <optgroup label="JENIS SURAT INTERNAL">
                <?php foreach ($jenisList as $j) {
                  if ((int)$j['id'] >= 1 && (int)$j['id'] <= 24) {
                    echo '<option value="'.(int)$j['id'].'">'.htmlspecialchars($j['nama'], ENT_QUOTES).'</option>';
                  }
                } ?>
              </optgroup>
              <optgroup label="JENIS SURAT EKSTERNAL">
                <?php foreach ($jenisList as $j) {
                  if ((int)$j['id'] >= 25) {
                    echo '<option value="'.(int)$j['id'].'">'.htmlspecialchars($j['nama'], ENT_QUOTES).'</option>';
                  }
                } ?>
              </optgroup>
            </select>
          </div>

          <div class="field">
            <label for="nomor_surat">Nomor Surat</label>
            <input type="text" name="nomor_surat" id="nomor_surat" placeholder="Masukkan nomor surat">
          </div>

          <div class="field">
            <label for="tanggal_surat">Tanggal Surat</label>
            <input type="date" name="tanggal_surat" id="tanggal_surat" value="<?= date('Y-m-d'); ?>">
          </div>

          <div class="field col-span-2">
            <label for="judul_manual_view">Judul Surat</label>
            <input type="text" id="judul_manual_view" placeholder="Tulis judul surat" required
                   autocomplete="off" autocapitalize="off" spellcheck="false">
            <input type="hidden" name="judul_manual" id="judul_manual">
          </div>

          <div class="field col-span-2">
            <label for="perihal_view">Perihal</label>
            <input type="text" id="perihal_view" placeholder="Ringkasan isi/perihal" required
                   autocomplete="off" autocapitalize="off" spellcheck="false">
            <input type="hidden" name="perihal" id="perihal">
          </div>

          <div class="field" id="pengirim_field" style="display:none;">
            <label for="pengirim">Pengirim (Surat Masuk)</label>
            <input type="text" name="pengirim" id="pengirim" placeholder="Ketik instansi/individu pengirim">
          </div>

          <div class="field">
            <label for="penerima_select">Penerima</label>
            <select id="penerima_select" disabled>
              <option value="">Memuat data…</option>
            </select>
            <input type="hidden" id="penerima_hidden" name="penerima">
          </div>

          <div class="field">
            <label for="ruang_lingkup">Ruang Lingkup (Kode)</label>
            <select name="ruang_lingkup" id="ruang_lingkup" required>
              <option value="" selected disabled>— Pilih Ruang Lingkup —</option>
              <option value="000">000 — Umum</option>
              <option value="100">100 — Pemerintahan</option>
              <option value="200">200 — Politik</option>
              <option value="300">300 — Keamanan dan Ketertiban</option>
              <option value="400">400 — Kesejahteraan Rakyat</option>
              <option value="500">500 — Perekonomian</option>
              <option value="600">600 — Pembangunan Daerah</option>
              <option value="700">700 — Pengawasan</option>
              <option value="800">800 — Kepegawaian</option>
              <option value="900">900 — Keuangan</option>
            </select>
          </div>

          <fieldset id="kehadiran_section" class="panel col-span-2" style="display:none;">
            <legend class="legend-row">
              <label class="inline-check">
                <input type="checkbox" name="perlu_kehadiran" id="perlu_kehadiran" value="1">
                <span><b>Perlu kehadiran</b></span>
              </label>
            </legend>

            <div class="kehadiran-grid">
              <div class="field">
                <label for="jadwal_mulai">Waktu Kegiatan (mulai)</label>
                <input type="datetime-local" name="jadwal_mulai" id="jadwal_mulai">
              </div>

              <div class="field">
                <label for="lokasi">Lokasi</label>
                <input type="text" name="lokasi" id="lokasi" placeholder="Lokasi kegiatan">
              </div>

              <div class="field kh-notes">
                <label for="catatan_kegiatan">Catatan untuk Notifikasi</label>
                <textarea name="catatan_kegiatan" id="catatan_kegiatan" rows="3"
                  placeholder="Contoh: Wajib hadir, seragam PDH, bawa berkas X."></textarea>
              </div>
            </div>
          </fieldset>

          <div class="field col-span-2">
            <button type="submit" name="upload-submit">Simpan & Upload</button>
          </div>
        </div>
      </form>
      <?php endif; ?>

      <!-- ================= Data Arsip ================= -->
      <div class="upload-box arsip-table">
        <form method="get" class="row-inline filters" id="filterForm" aria-label="Filter Data Arsip">
          <select name="kategori" id="filterKategori" aria-label="Pilih kategori">
            <option value="">Semua Kategori</option>
            <option value="surat_masuk"  <?= $filterKategori==='surat_masuk'?'selected':''; ?>>Surat Masuk</option>
            <option value="surat_keluar" <?= $filterKategori==='surat_keluar'?'selected':''; ?>>Surat Keluar</option>
          </select>

          <?php if ($isSuperAdmin || $isPetugas): ?>
            <select name="seksi_id" aria-label="Pilih seksi">
              <option value="">Semua Seksi</option>
              <?php foreach($optSeksi as $os): ?>
                <?php if ((int)$os['id'] === 1) continue; // sembunyikan Camat di filter ?>
                <option value="<?= (int)$os['id'] ?>" <?= ($filterSeksiId===(int)$os['id'])?'selected':''; ?>>
                  <?= htmlspecialchars($os['nama'], ENT_QUOTES) ?>
                </option>
              <?php endforeach; ?>
            </select>
          <?php endif; ?>

          <input type="text"
                 name="q"
                 id="filterQ"
                 placeholder="Cari judul/nomor/perihal/pengirim/penerima"
                 value="<?= htmlspecialchars($filterQ, ENT_QUOTES) ?>"
                 aria-label="Kata kunci">
          <button type="submit" class="btn btn-primary">Filter</button>
          <a href="dashboard.php" class="btn btn-light">Reset</a>
          <input type="hidden" name="p_log" value="<?= (int)$p_log ?>">
        </form>

        <div class="table-scroll">
          <div class="list-upload card-table-wrapper">
            <table class="card-table-simple">
              <thead>
                <tr>
                  <th>No</th>
                  <?php if ($isAdmin): ?><th>Seksi</th><?php endif; ?>
                  <th>Kategori</th><th>Sifat</th><th>Jenis</th><th>Nomor Surat</th>
                  <th>Judul</th><th>Perihal</th><th>Pengirim</th><th>Penerima</th>
                  <th>Ruang Lingkup</th>
                  <th>Pembuat</th><th>Tanggal</th><th>Link</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($result && $result->num_rows > 0): $no = $offA + 1; while($row=$result->fetch_assoc()): ?>
                  <tr>
                    <td><?= $no++ ?></td>
                    <?php if ($isAdmin): ?><td><?= htmlspecialchars($row['seksi_nama'], ENT_QUOTES) ?></td><?php endif; ?>
                    <td><?= htmlspecialchars($row['kategori'], ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['tipe'], ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['jenis_nama'] ?? '-', ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['nomor_surat'], ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['judul'], ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['perihal'], ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['pengirim'] ?? '-', ENT_QUOTES) ?></td>
                    <td><?= htmlspecialchars($row['penerima'], ENT_QUOTES) ?></td>
                    <td>
                      <?php
                        $kode = (string)($row['ruang_lingkup'] ?? '');
                        echo htmlspecialchars(
                          $kode . ($kode !== '' && isset($RL_LABELS[$kode]) ? ' — '.$RL_LABELS[$kode] : ''),
                          ENT_QUOTES
                        );
                      ?>
                    </td>
                    <td><?= htmlspecialchars($row['pembuat'], ENT_QUOTES) ?></td>
                    <td>
                      <?php
                        $tglTampil = $row['created_at'] ?: $row['tanggal'];
                        echo htmlspecialchars($tglTampil, ENT_QUOTES);
                      ?>
                    </td>
                    <td>
                      <?php if (!empty($row['link'])): ?>
                        <a href="<?= htmlspecialchars($row['link'], ENT_QUOTES) ?>" target="_blank" rel="noopener">Buka</a>
                      <?php else: ?>
                        -
                      <?php endif; ?>
                    </td>
                  </tr>
                <?php endwhile; else: ?>
                  <tr><td colspan="<?= $isAdmin?14:13 ?>" class="text-center">Belum ada arsip</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>

        <div class="pager row-inline">
          <div>Slide <?= (int)$p_arsip ?> / <?= (int)$totalPagesA ?> • Total <?= (int)$totalA ?> data</div>
          <div class="pager-ctrl">
            <?php if ($p_arsip > 1): ?><a class="btn btn-light" href="<?= qs(['p_arsip'=>$p_arsip-1]) ?>">⟨ Prev</a><?php endif; ?>
            <?php if ($p_arsip < $totalPagesA): ?><a class="btn btn-light" href="<?= qs(['p_arsip'=>$p_arsip+1]) ?>">Next ⟩</a><?php endif; ?>
            <form method="get" class="goto-form">
              <?php foreach (['kategori','seksi_id','q','p_log'] as $k) {
                if (isset($_GET[$k])) {
                  echo '<input type="hidden" name="'.htmlspecialchars($k,ENT_QUOTES).'" value="'.
                       htmlspecialchars((string)$_GET[$k],ENT_QUOTES).'">';
                }} ?>
              <label for="gotoA">Go to</label>
              <input id="gotoA" type="number" min="1" max="<?= (int)$totalPagesA ?>" name="p_arsip" value="<?= (int)$p_arsip ?>">
              <button type="submit" class="btn btn-light">Go</button>
            </form>
          </div>
        </div>
      </div>

      <!-- ================= Panel Notifikasi ================= -->
      <div id="panel-notif" class="upload-box">
        <h6>Notifikasi</h6>
        <div class="list-upload card-table-wrapper">
          <table class="card-table-simple">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>Pesan</th>
                <th>Detail</th>
                <th>Link Arsip</th>
                <?php if ($isAdmin): ?><th>Aksi</th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php if ($rsList && $rsList->num_rows): while($n=$rsList->fetch_assoc()): ?>
                <tr class="<?= $n['status']==='unread' ? 'notif-unread' : 'notif-read' ?>">
                  <td><?= htmlspecialchars($n['created_at'], ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars($n['judul'], ENT_QUOTES) ?></td>
                  <td><pre class="pre-wrap"><?= htmlspecialchars($n['pesan'], ENT_QUOTES) ?></pre></td>
                  <td>
                    <?php if (!empty($n['link'])): ?>
                      <a href="<?= htmlspecialchars($n['link'], ENT_QUOTES) ?>" target="_blank" rel="noopener">
                        <?= htmlspecialchars($n['judul_arsip'] ?: 'Buka Arsip', ENT_QUOTES) ?>
                      </a>
                    <?php else: ?>
                      <?= htmlspecialchars($n['judul_arsip'] ?: '-', ENT_QUOTES) ?>
                    <?php endif; ?>
                  </td>
                  <?php if ($isAdmin): ?>
                    <td class="notif-actions">
                      <form method="post" action="notif_action.php">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button name="mark_read" value="1" class="btn btn-primary btn-sm">Tandai dibaca</button>
                      </form>
                      <form method="post" action="notif_action.php"
                            onsubmit="return confirm('Notifikasi ini akan dihapus dari daftar. Lanjutkan?');">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button name="mark_done" value="1" class="btn btn-sm btn-light">Selesai</button>
                      </form>
                    </td>
                  <?php endif; ?>
                </tr>
              <?php endwhile; else: ?>
                <tr><td colspan="<?= $isAdmin?5:4 ?>" class="text-center">Tidak ada notifikasi</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>
        <?php if (!$isAdmin): ?>
          <p class="hint">Notifikasi ini bersifat informasi. Hanya Camat/Sekcam yang dapat menandai sebagai sudah dibaca.</p>
        <?php endif; ?>
      </div>

      <?php if ($isAdmin): ?>
      <!-- ===== Reset Arsip (atas) + Riwayat Aktivitas (paling bawah) ===== -->


     
      <div class="upload-box">
        <h6>Riwayat Aktivitas Terbaru</h6>
        <div class="list-upload card-table-wrapper">
          <table class="card-table-simple">
            <thead>
              <tr>
                <th>Waktu</th>
                <th>User</th>
                <th>Aksi</th>
                <th>Objek</th>
                <th>ID</th>
                <th>Keterangan</th>
              </tr>
            </thead>
            <tbody>
              <?php if ($log && $log->num_rows): while($row=$log->fetch_assoc()): ?>
                <tr>
                  <td><?= htmlspecialchars($row['created_at'], ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars($row['username'] ?? '-', ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars($row['aksi'], ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars($row['objek'], ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars((string)$row['objek_id'], ENT_QUOTES) ?></td>
                  <td><?= htmlspecialchars((string)$row['keterangan'], ENT_QUOTES) ?></td>
                </tr>
              <?php endwhile; else: ?>
                <tr><td colspan="6" class="text-center">Tidak ada aktivitas</td></tr>
              <?php endif; ?>
            </tbody>
          </table>
        </div>

        <?php if (isset($totalL)): ?>
        <div class="pager row-inline">
          <div>Slide <?= (int)$p_log ?> / <?= (int)$totalPagesL ?> • Total <?= (int)$totalL ?> aktivitas</div>
          <div class="pager-ctrl">
            <?php if ($p_log > 1): ?>
              <a class="btn btn-light" href="<?= qs(['p_log'=>$p_log-1]) ?>">⟨ Prev</a>
            <?php endif; ?>
            <?php if ($p_log < $totalPagesL): ?>
              <a class="btn btn-light" href="<?= qs(['p_log'=>$p_log+1]) ?>">Next ⟩</a>
            <?php endif; ?>
            <form method="get" class="goto-form">
              <?php foreach (['kategori','seksi_id','jenis_id','q','p_arsip'] as $k) {
                if (isset($_GET[$k])) {
                  echo '<input type="hidden" name="'.htmlspecialchars($k,ENT_QUOTES).'" value="'.
                       htmlspecialchars((string)$_GET[$k],ENT_QUOTES).'">';
                }} ?>
              <label for="gotoL">Go to</label>
              <input id="gotoL" type="number" min="1" max="<?= (int)$totalPagesL ?>" name="p_log" value="<?= (int)$p_log ?>">
              <button type="submit" class="btn btn-light">Go</button>
            </form>
          </div>
        </div>
        <?php endif; ?>
      </div>
      <?php endif; ?>

    </main>
  </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
(() => {
  const $ = id => document.getElementById(id);

  // Data agenda per tanggal untuk modal
  const calendarEvents = <?= json_encode(
    $agendaByDate,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
  ); ?>;

  // ===== Data chart seksi (admin saja) =====
  <?php if ($isAdmin && !empty($perSeksi)): ?>
  const seksiIds       = <?= json_encode(array_map('intval', array_column($perSeksi,'id'))); ?>;
  const rawSeksiLabels = <?= json_encode(array_column($perSeksi, 'nama'), JSON_UNESCAPED_UNICODE); ?>;
  const seksiCounts    = <?= json_encode(array_map('intval', array_column($perSeksi, 'c'))); ?>;

  const processedSeksi = seksiIds.map((id, idx) => {
    const full = (rawSeksiLabels[idx] || '').trim();
    let label;

    if (id === 2) {
      // KHUSUS: Seksi id=2 (Umum & Perencanaan Keuangan) ditampilkan sebagai "Sekcam"
      label = 'Sekcam';
    } else {
      // default: kalau ada teks dalam kurung → pakai isi kurung, kalau tidak → pakai nama penuh
      const m = full.match(/\(([^)]+)\)/);
      label = m ? m[1].trim() : full;
    }

    return { id, label, value: seksiCounts[idx] };
  }).filter(item => item.id !== 1); // buang Camat dari diagram

  const chartSeksiData = processedSeksi.length
    ? {
        labels: processedSeksi.map(i => i.label),
        values: processedSeksi.map(i => i.value)
      }
    : null;
  <?php else: ?>
  const chartSeksiData = null;
  <?php endif; ?>

  const dropZone       = $('drop-zone'),
        fileInput      = $('file_arsip'),
        renameInput    = $('rename_file'),
        filePreview    = $('fileNamePreview'),
        golonganSelect = $('golonganSelect'),
        kategoriInput  = $('kategoriInput'),
        arsipForm      = $('arsipForm');

  // ===== Dropzone =====
  if (dropZone && fileInput) {
    dropZone.addEventListener('click', () => fileInput.click());
    dropZone.addEventListener('dragover', e => {
      e.preventDefault();
      dropZone.classList.add('dragover');
    });
    dropZone.addEventListener('dragleave', () => dropZone.classList.remove('dragover'));
    dropZone.addEventListener('drop', e => {
      e.preventDefault();
      dropZone.classList.remove('dragover');
      if (e.dataTransfer.files.length) {
        fileInput.files = e.dataTransfer.files;
        syncFilename();
      }
    });
    fileInput.addEventListener('change', syncFilename);
  }

  function syncFilename() {
    if (!fileInput || !fileInput.files || !fileInput.files.length) return;
    const original = fileInput.files[0].name;
    const base = original.split('.').slice(0, -1).join('.') || original;
    if (renameInput) renameInput.value = base;
    if (filePreview) {
      filePreview.style.display = 'block';
      filePreview.textContent = '📄 ' + original;
    }
  }

  // ===== Set kategori awal + toggle pengirim/kehadiran =====
  document.addEventListener('DOMContentLoaded', () => {
    if (kategoriInput && golonganSelect && !kategoriInput.value) {
      kategoriInput.value = golonganSelect.value || '';
    }
    togglePengirim();
    toggleKehadiranUI();
  });

  if (golonganSelect) {
    golonganSelect.addEventListener('change', () => {
      if (kategoriInput) kategoriInput.value = golonganSelect.value;
      togglePengirim();
      toggleKehadiranUI();
    });
  }

  // ===== Muat penerima (Camat/Sekcam aktif) =====
  document.addEventListener('DOMContentLoaded', function () {
    const sel = $('penerima_select'),
          hid = $('penerima_hidden');
    if (!sel || !hid) return;

    fetch('penerima_options.php')
      .then(r => r.json())
      .then(data => {
        sel.innerHTML = '';
        if (data.nama && data.role) {
          const display = data.nama + ' (' + data.role + ')';
          const opt = document.createElement('option');
          opt.value = display;
          opt.textContent = display;
          opt.selected = true;
          sel.appendChild(opt);
          hid.value = display;
        } else {
          const opt = document.createElement('option');
          opt.textContent = 'User tidak ditemukan';
          sel.appendChild(opt);
          hid.value = '';
        }
      })
      .catch(() => {
        sel.innerHTML = "<option value=''>Gagal memuat data</option>";
      });
  });

  // ===== Anti-autofill judul / perihal =====
  const Jv = $('judul_manual_view'),
        Jh = $('judul_manual');
  const Pv = $('perihal_view'),
        Ph = $('perihal');

  [Jv, Pv].forEach(el => {
    if (!el) return;
    el.setAttribute('readonly', 'readonly');
    el.addEventListener('focus', () => el.removeAttribute('readonly'), { once: true });
    el.setAttribute('autocomplete', 'off');
    el.setAttribute('autocapitalize', 'off');
    el.setAttribute('spellcheck', 'false');
  });

  const syncJP = () => {
    if (Jh) Jh.value = (Jv?.value || '').trim();
    if (Ph) Ph.value = (Pv?.value || '').trim();
  };

  ['input', 'change', 'blur'].forEach(ev => {
    Jv?.addEventListener(ev, syncJP);
    Pv?.addEventListener(ev, syncJP);
  });

  // ===== Pengirim hanya untuk surat masuk =====
  const pengirimField = $('pengirim_field');
  const pengirimInput = $('pengirim');

  function togglePengirim() {
    const isMasuk = golonganSelect && golonganSelect.value === 'surat_masuk';
    if (pengirimField) pengirimField.style.display = isMasuk ? 'block' : 'none';
    if (!isMasuk && pengirimInput) pengirimInput.value = '';
  }

  // ===== UI kehadiran =====
  const khSection   = $('kehadiran_section');
  const cekKehad    = $('perlu_kehadiran');
  const jadwalMulai = $('jadwal_mulai');

  function toggleKehadiranUI() {
    const isMasuk = golonganSelect && golonganSelect.value === 'surat_masuk';
    if (!khSection) return;

    khSection.style.display = isMasuk ? 'block' : 'none';

    if (!(cekKehad && cekKehad.checked)) {
      if (jadwalMulai) jadwalMulai.value = '';
      const lokasi = $('lokasi'); if (lokasi) lokasi.value = '';
      const cat = $('catatan_kegiatan'); if (cat) cat.value = '';
    }
  }

  cekKehad?.addEventListener('change', toggleKehadiranUI);

  // ===== Validasi submit form upload =====
  if (arsipForm) {
    arsipForm.addEventListener('submit', e => {
      const jenisSel = $('jenis_id');
      const ruang    = $('ruang_lingkup');
      syncJP();

      if (golonganSelect && !golonganSelect.value) {
        e.preventDefault();
        alert('Pilih golongan surat.');
        return;
      }
      if (jenisSel && !jenisSel.value) {
        e.preventDefault();
        alert('Pilih jenis surat.');
        return;
      }
      if (!Jh?.value.trim()) {
        e.preventDefault();
        alert('Judul surat wajib diisi.');
        return;
      }
      if (!Ph?.value.trim()) {
        e.preventDefault();
        alert('Perihal wajib diisi.');
        return;
      }
      if (ruang && !ruang.value) {
        e.preventDefault();
        alert('Pilih ruang lingkup.');
        return;
      }

      if (golonganSelect && golonganSelect.value === 'surat_masuk') {
        if (!pengirimInput || !pengirimInput.value.trim()) {
          e.preventDefault();
          alert('Pengirim wajib diisi untuk Surat Masuk.');
          pengirimInput?.focus();
          return;
        }
        if (cekKehad?.checked && !jadwalMulai?.value) {
          e.preventDefault();
          alert('Isi Waktu Kegiatan jika perlu kehadiran.');
          return;
        }
      }
    });
  }

  // ===== Helper untuk agenda modal =====
  function escapeHtml(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>"']/g, function (s) {
      const map = {
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#039;'
      };
      return map[s] || s;
    });
  }

  function formatDateTimeId(dt) {
    if (!dt) return '-';
    const normalized = String(dt).replace(' ', 'T');
    const d = new Date(normalized);
    if (Number.isNaN(d.getTime())) return dt;
    return d.toLocaleString('id-ID', {
      weekday: 'short',
      day: '2-digit',
      month: 'short',
      year: 'numeric',
      hour: '2-digit',
      minute: '2-digit'
    });
  }

  // ===== Klik tanggal kalender → buka modal agenda =====
  document.addEventListener('DOMContentLoaded', () => {
    const modalEl   = document.getElementById('agendaModal');
    const modalDate = document.getElementById('agendaModalDate');
    const modalBody = document.getElementById('agendaModalBody');
    if (!modalEl || !modalDate || !modalBody) return;

    const bsModal = new bootstrap.Modal(modalEl);

    document.querySelectorAll('.calendar-grid .day').forEach(el => {
      el.addEventListener('click', () => {
        const date   = el.getAttribute('data-date');
        const events = (date && calendarEvents[date]) ? calendarEvents[date] : [];
        if (!events.length) return;

        const d = new Date(date + 'T00:00:00');
        const prettyDate = Number.isNaN(d.getTime())
          ? date
          : d.toLocaleDateString('id-ID', {
              weekday: 'long',
              day: '2-digit',
              month: 'long',
              year: 'numeric'
            });

        modalDate.textContent = prettyDate;

        let html = '';
        events.forEach((ev, idx) => {
          html += `
            <article class="mb-3 pb-2 border-bottom">
              <div class="small fw-semibold text-success mb-1">#${idx + 1}</div>
              <h6 class="mb-1">${escapeHtml(ev.judul || 'Surat tanpa judul')}</h6>
              <p class="mb-2 small text-muted">Surat masuk ini memerlukan kehadiran.</p>
              <dl class="row mb-0 small">
                <dt class="col-4 col-sm-3">Seksi</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.seksi || '-')}</dd>
                <dt class="col-4 col-sm-3">Judul</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.judul || '-')}</dd>
                <dt class="col-4 col-sm-3">Perihal</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.perihal || '-')}</dd>
                <dt class="col-4 col-sm-3">Pengirim</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.pengirim || '-')}</dd>
                <dt class="col-4 col-sm-3">Penerima</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.penerima || '-')}</dd>
                <dt class="col-4 col-sm-3">Waktu</dt><dd class="col-8 col-sm-9">${formatDateTimeId(ev.waktu)}</dd>
                <dt class="col-4 col-sm-3">Lokasi</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.lokasi || '-')}</dd>
                <dt class="col-4 col-sm-3">Catatan</dt><dd class="col-8 col-sm-9">${escapeHtml(ev.catatan || '-')}</dd>
              </dl>
            </article>
          `;
        });

        modalBody.innerHTML = html;
        bsModal.show();
      });
    });
  });

  // ===== Chart Total Arsip per Seksi =====
  document.addEventListener('DOMContentLoaded', function () {
    if (!chartSeksiData || !chartSeksiData.labels || chartSeksiData.labels.length === 0) return;
    const canvas = $('chartSeksiArsip');
    if (!canvas) return;

    const ctx = canvas.getContext('2d');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: chartSeksiData.labels,
        datasets: [{
          label: 'Total Arsip',
          data: chartSeksiData.values,
          backgroundColor: 'rgba(37, 99, 235, 0.9)',
          borderRadius: 6,
          maxBarThickness: 32
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        scales: {
          x: {
            grid: { display: false },
            ticks: { font: { size: 11 } }
          },
          y: {
            beginAtZero: true,
            ticks: {
              precision: 0,
              stepSize: 1,
              font: { size: 11 }
            }
          }
        },
        plugins: {
          legend: { display: false },
          tooltip: {
            callbacks: {
              label: function (context) {
                return 'Total: ' + context.parsed.y;
              }
            }
          }
        }
      }
    });
  });

  // ===== Auto filter daftar arsip (live search) =====
  document.addEventListener('DOMContentLoaded', () => {
    const filterForm = document.getElementById('filterForm');
    if (!filterForm) return;

    const inputQ   = document.getElementById('filterQ');
    const selKat   = document.getElementById('filterKategori');
    const selSeksi = document.querySelector('select[name="seksi_id"]'); // hanya ada di admin

    let typingTimer = null;
    const delay = 500; // jeda 0,5 detik setelah berhenti ngetik

    // ngetik di kolom cari → auto submit
    if (inputQ) {
      inputQ.addEventListener('input', () => {
        clearTimeout(typingTimer);
        typingTimer = setTimeout(() => {
          filterForm.requestSubmit();
        }, delay);
      });

      // tekan Enter di kolom cari → langsung submit
      inputQ.addEventListener('keydown', (e) => {
        if (e.key === 'Enter') {
          e.preventDefault();
          clearTimeout(typingTimer);
          filterForm.requestSubmit();
        }
      });
    }

    // ganti kategori / seksi → langsung submit
    [selKat, selSeksi].forEach(el => {
      if (!el) return;
      el.addEventListener('change', () => {
        filterForm.requestSubmit();
      });
    });
  });

})();
</script>

</body>
</html>
