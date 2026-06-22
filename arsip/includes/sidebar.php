<?php
// includes/sidebar.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$projectRootFs = str_replace('\\', '/', realpath(__DIR__ . '/..'));

if (file_exists($projectRootFs . '/rbac.php')) {
    require_once $projectRootFs . '/rbac.php';
}

$username = $_SESSION['username'] ?? '-';
$userId   = (int)($_SESSION['user_id'] ?? 0);

$role = '';

if (
    isset($conn) &&
    $conn instanceof mysqli &&
    $userId > 0 &&
    function_exists('getUserRole')
) {
    $role = strtolower((string)getUserRole($conn, $userId));
}
/** 
echo '<pre>';
echo 'User ID : ' . $userId . PHP_EOL;
echo 'Role    : ' . getUserRole($conn, $userId) . PHP_EOL;
print_r(getUserPermissions($conn, $userId));
echo '</pre>';
exit;
//
echo '<pre>';
var_dump(isset($conn));
var_dump($conn instanceof mysqli);
echo '</pre>';
exit;*/
$usernameEsc = htmlspecialchars($username, ENT_QUOTES, 'UTF-8');

$roleLabelMap = [
    'super_admin'   => 'Kasubag',
    'camat'         => 'Camat',
    'petugas_seksi' => 'Petugas Seksi'
];

$roleEsc = htmlspecialchars(
    $roleLabelMap[$role] ?? ucfirst($role ?: 'User'),
    ENT_QUOTES,
    'UTF-8'
);

$initial = strtoupper(substr($username ?: 'U', 0, 1));

$docRootFs = isset($_SERVER['DOCUMENT_ROOT'])
    ? str_replace('\\', '/', rtrim($_SERVER['DOCUMENT_ROOT'], '/\\'))
    : '';

$baseUrl = '';

if (
    $docRootFs !== '' &&
    strpos($projectRootFs, $docRootFs) === 0
) {
    $tmp = trim(
        substr($projectRootFs, strlen($docRootFs)),
        '/'
    );

    $baseUrl = $tmp ? '/' . $tmp : '';
}

if (!function_exists('sidebar_active')) {
    function sidebar_active(string $needle): string
    {
        $current = $_SERVER['SCRIPT_NAME'] ?? '';

        return strpos($current, $needle) !== false
            ? ' active'
            : '';
    }
}
?>
<aside class="sidebar">

    <div class="sidebar-header">
        <div class="sidebar-logo-circle"><?= $initial ?></div>

        <div class="sidebar-title-group">
            <div class="app-name">Arsip Surat</div>
            <div class="app-sub">Kecamatan Tanjungsari</div>
        </div>
    </div>

    <hr class="border-light opacity-50">

    <nav class="sidebar-nav">
        <ul class="nav nav-pills flex-column mb-auto">

            <!-- Dashboard -->
            <li class="nav-item">
                <a href="<?= $baseUrl ?>/dashboard.php"
                   class="nav-link<?= sidebar_active('/dashboard.php') ?>">
                    🏠 Dashboard
                </a>
            </li>
           
            <!-- DATA MASTER -->
            <?php if (hasPermission($conn, 'manage_pejabat') || isSuperAdmin($conn)) : ?>

                <li class="nav-item mt-3">
                    <div class="menu-title">DATA MASTER</div>
                </li>

                <?php if (hasPermission($conn, 'manage_pejabat')) : ?>
                    <li class="nav-item">
                        <a href="<?= $baseUrl ?>/pejabat.php"
                           class="nav-link<?= sidebar_active('/pejabat.php') ?>">
                            👔 Data Pejabat
                        </a>
                    </li>
                <?php endif; ?>

                <?php if (
    hasPermission($conn, 'manage_roles') ||
    hasPermission($conn, 'manage_permissions') ||
    hasPermission($conn, 'manage_hak_akses')
) : ?>
                    <li class="nav-item">
                        <a href="<?= $baseUrl ?>/pengguna.php"
                           class="nav-link<?= sidebar_active('/pengguna.php') ?>">
                            👥 Data Pengguna
                        </a>
                    </li>
                <?php endif; ?>

            <?php endif; ?>


            <!-- KELOLA HAK AKSES -->
            <?php if (
    hasPermission($conn, 'manage_roles') ||
    hasPermission($conn, 'manage_permissions') ||
    hasPermission($conn, 'manage_hak_akses')
) : ?>

<li class="nav-item mt-3">
    <div class="menu-title">KELOLA HAK AKSES</div>
</li>

<li class="nav-item">
    <a href="<?= $baseUrl ?>/hak_akses/role.php"
       class="nav-link<?= sidebar_active('/hak_akses/role.php') ?>">
        👤 Kelola Role
    </a>
</li>

<li class="nav-item">
    <a href="<?= $baseUrl ?>/hak_akses/permission.php"
       class="nav-link<?= sidebar_active('/hak_akses/permission.php') ?>">
        🔐 Kelola Permission
    </a>
</li>

<li class="nav-item">
    <a href="<?= $baseUrl ?>/hak_akses/kelola_akses.php"
       class="nav-link<?= sidebar_active('/hak_akses/kelola_akses.php') ?>">
        🔑 Role-Permission
    </a>
</li>

<?php endif; ?>

            <!-- SURAT -->
            <li class="nav-item mt-3">
                <div class="menu-title">SURAT</div>
            </li>

            <li class="nav-item">
                <a href="<?= $baseUrl ?>/jenis_surat.php"
                   class="nav-link<?= sidebar_active('/jenis_surat.php') ?>">
                    🗂️ Jenis Surat
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= $baseUrl ?>/ruang_lingkup.php"
                   class="nav-link<?= sidebar_active('/ruang_lingkup.php') ?>">
                    📂 Ruang Lingkup
                </a>
            </li>


            <!-- ARSIP HARIAN -->
            <li class="nav-item mt-3">
                <div class="menu-title">ARSIP HARIAN</div>
            </li>

            <li class="nav-item">
                <a href="<?= $baseUrl ?>/surat_masuk/DataSuratMasuk.php"
                   class="nav-link<?= sidebar_active('/surat_masuk/DataSuratMasuk.php') ?>">
                    📩 Surat Masuk Harian
                </a>
            </li>

            <li class="nav-item">
                <a href="<?= $baseUrl ?>/surat_keluar/DataSuratKeluar.php"
                   class="nav-link<?= sidebar_active('/surat_keluar/DataSuratKeluar.php') ?>">
                    📤 Surat Keluar Harian
                </a>
            </li>


            <!-- LAPORAN -->
           <?php if (
    hasPermission($conn, 'view_laporan') ||
    hasPermission($conn, 'export_laporan')
) : ?>

                <li class="nav-item mt-3">
                    <div class="menu-title">LAPORAN</div>
                </li>

                <li class="nav-item">
                    <a href="<?= $baseUrl ?>/surat_masuk/laporan_suratmasuk.php"
                       class="nav-link<?= sidebar_active('/surat_masuk/laporan_suratmasuk.php') ?>">
                        📄 Rekap Surat Masuk
                    </a>
                </li>

                <li class="nav-item">
                    <a href="<?= $baseUrl ?>/surat_keluar/laporan_suratkeluar.php"
                       class="nav-link<?= sidebar_active('/surat_keluar/laporan_suratkeluar.php') ?>">
                        📄 Rekap Surat Keluar
                    </a>
                </li>

            <?php endif; ?>

        </ul>
    </nav>


    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="avatar-circle">
                <?= $initial ?>
            </div>

            <div class="user-text">
                <div class="user-name"><?= $usernameEsc ?></div>
                <div class="user-role"><?= $roleEsc ?></div>
            </div>
        </div>

        <a href="<?= $baseUrl ?>/logout.php" class="logout-link">
            Logout
        </a>
    </div>

</aside>