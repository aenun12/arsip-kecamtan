<?php
// includes/sidebar.php
declare(strict_types=1);

// Pastikan session sudah aktif
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role     = $_SESSION['role']     ?? 'user';
$username = $_SESSION['username'] ?? '';
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

$isAdmin   = ($role === 'admin');
$isPetugas = ($role === 'petugas');

// username mentah (kalau dibutuhkan)
$usernameEsc = htmlspecialchars($username !== '' ? $username : '-', ENT_QUOTES);

// label role yang lebih rapi
$roleKey = strtolower((string)$role);
$roleLabelMap = [
    'admin'   => 'Admin',
    'petugas' => 'Petugas',
    'user'    => 'User',
];
$roleLabel = $roleLabelMap[$roleKey] ?? ucfirst($roleKey);
$roleEsc   = htmlspecialchars($roleLabel, ENT_QUOTES);

// ==== Nama yang ditampilkan di kartu user (footer sidebar) ====
// default pakai username
$displayName = $username !== '' ? $username : '-';

// kalau admin, ganti berdasarkan seksi_id
if ($isAdmin) {
    if ($seksiId === 1) {
        $displayName = 'Camat';
    } elseif ($seksiId === 2) {
        $displayName = 'Kasubag';
    }
}

$displayNameEsc = htmlspecialchars($displayName, ENT_QUOTES);

// Inisial untuk lingkaran avatar (header & footer)
$initial = strtoupper(substr($displayName !== '' ? $displayName : 'U', 0, 1));

// ===========================
// Hitung BASE URL project
// ===========================
$projectRootFs = str_replace('\\', '/', realpath(__DIR__ . '/..'));
$docRootFs     = isset($_SERVER['DOCUMENT_ROOT'])
    ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\'))
    : '';

$baseUrl = '';
if ($docRootFs !== '' && strpos($projectRootFs, $docRootFs) === 0) {
    $tmp = substr($projectRootFs, strlen($docRootFs));
    $tmp = trim($tmp, '/');
    $baseUrl = $tmp === '' ? '' : '/' . $tmp;
}

// Penanda menu aktif → dipakai append ke class nav-link
function sidebar_active(string $needle): string {
    $current = $_SERVER['SCRIPT_NAME'] ?? '';
    return (strpos($current, $needle) !== false) ? ' active' : '';
}
?>
<aside class="sidebar">
  <!-- Header logo / judul -->
  <div class="sidebar-header">
    <div class="sidebar-logo-circle">
      <?= $initial ?>
    </div>
    <div class="sidebar-title-group">
      <div class="app-name">Arsip Surat</div>
      <div class="app-sub">Kecamatan Tanjungsari</div>
    </div>
  </div>

  <hr class="border-light opacity-50">

  <!-- NAVIGATION -->
  <nav class="sidebar-nav">
    <ul class="nav nav-pills flex-column mb-auto">

      <!-- DASHBOARD -->
      <li class="nav-item">
        <a href="<?= $baseUrl ?>/dashboard.php"
           class="nav-link<?= sidebar_active('/dashboard.php') ?>">
          <span class="icon me-2">🏠</span>
          <span class="label">Dashboard</span>
        </a>
      </li>

      <!-- DATA -->
      <?php if ($isAdmin || $isPetugas): ?>
        <li class="nav-item mt-3">
          <div class="menu-title">DATA</div>
        </li>

        <li class="nav-item">
          <a href="<?= $baseUrl ?>/pejabat.php"
             class="nav-link<?= sidebar_active('/pejabat.php') ?>">
            <span class="icon me-2">👔</span>
            <span class="label">Data Pejabat</span>
          </a>
        </li>

        <?php if ($isAdmin): ?>
          <li class="nav-item">
            <a href="<?= $baseUrl ?>/pengguna.php"
               class="nav-link<?= sidebar_active('/pengguna.php') ?>">
              <span class="icon me-2">👥</span>
              <span class="label">Data Pengguna</span>
            </a>
          </li>
        <?php endif; ?>
      <?php endif; ?>

      <!-- SURAT -->
      <li class="nav-item mt-3">
        <div class="menu-title">SURAT</div>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/jenis_surat.php"
           class="nav-link<?= sidebar_active('/jenis_surat.php') ?>">
          <span class="icon me-2">🗂️</span>
          <span class="label">Jenis Surat</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/ruang_lingkup.php"
           class="nav-link<?= sidebar_active('/ruang_lingkup.php') ?>">
          <span class="icon me-2">📂</span>
          <span class="label">Ruang Lingkup</span>
        </a>
      </li>

      <!-- ARSIP HARIAN -->
      <li class="nav-item mt-3">
        <div class="menu-title">ARSIP HARIAN</div>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/surat_masuk/DataSuratMasuk.php"
           class="nav-link<?= sidebar_active('/surat_masuk/DataSuratMasuk.php') ?>">
          <span class="icon me-2">📩</span>
          <span class="label">Surat Masuk Harian</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/surat_keluar/DataSuratKeluar.php"
           class="nav-link<?= sidebar_active('/surat_keluar/DataSuratKeluar.php') ?>">
          <span class="icon me-2">📤</span>
          <span class="label">Surat Keluar Harian</span>
        </a>
      </li>

      <!-- LAPORAN BULANAN -->
      <li class="nav-item mt-3">
        <div class="menu-title">LAPORAN BULANAN</div>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/surat_masuk/laporan_suratmasuk.php"
           class="nav-link<?= sidebar_active('/surat_masuk/laporan_suratmasuk.php') ?>">
          <span class="icon me-2">📄</span>
          <span class="label">Rekap Surat Masuk</span>
        </a>
      </li>

      <li class="nav-item">
        <a href="<?= $baseUrl ?>/surat_keluar/laporan_suratkeluar.php"
           class="nav-link<?= sidebar_active('/surat_keluar/laporan_suratkeluar.php') ?>">
          <span class="icon me-2">📄</span>
          <span class="label">Rekap Surat Keluar</span>
        </a>
      </li>

    </ul>
  </nav>

  <!-- FOOTER USER -->
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="avatar-circle">
        <?= $initial ?>
      </div>
      <div class="user-text">
        <div class="user-name"><?= $displayNameEsc ?></div>
        <div class="user-role"><?= $roleEsc ?></div>
      </div>
    </div>
    <a href="<?= $baseUrl ?>/logout.php" class="logout-link">
      Logout
    </a>
  </div>
</aside>
