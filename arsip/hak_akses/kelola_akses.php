<?php
//E:\xampp\htdocs\arsipkec.my.id\arsip\hak_akses\kelola_akses.php


declare(strict_types=1);

session_start();
require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';


requirePermission(
    $conn,
    'manage_permissions'
);
$msg = '';

/*
|--------------------------------------------------------------------------
| Simpan Hak Akses
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $roleId = (int)($_POST['role_id'] ?? 0);
    $perms  = $_POST['permissions'] ?? [];

    if ($roleId > 0) {

        $conn->begin_transaction();

        try {

            $stmt = $conn->prepare("
                DELETE FROM role_perm
                WHERE role_id = ?
            ");

            $stmt->bind_param('i', $roleId);
            $stmt->execute();
            $stmt->close();

            if (!empty($perms)) {

                $stmt = $conn->prepare("
                    INSERT INTO role_perm
                    (
                        role_id,
                        perm_id
                    )
                    VALUES
                    (
                        ?,
                        ?
                    )
                ");

                foreach ($perms as $permId) {

                    $permId = (int)$permId;

                    $stmt->bind_param(
                        'ii',
                        $roleId,
                        $permId
                    );

                    $stmt->execute();
                }

                $stmt->close();
            }

            $conn->commit();

            header(
    'Location: kelola_akses.php?role_id=' .
    $roleId .
    '&saved=1'
);
            exit;

        } catch (Throwable $e) {

            $conn->rollback();

            $msg = 'Gagal menyimpan hak akses';
        }
    }
}

if (isset($_GET['saved'])) {
    $msg = 'Hak akses berhasil disimpan';
}

/*
|--------------------------------------------------------------------------
| Ambil Role
|--------------------------------------------------------------------------
*/
$roles = [];

$rsRole = $conn->query("
    SELECT role_id, role_name
    FROM roles
    WHERE role_name <> 'super_admin'
    ORDER BY role_name ASC
");

if ($rsRole) {
    while ($row = $rsRole->fetch_assoc()) {
        $roles[] = $row;
    }
}

$selectedRoleId = (int)(
    $_GET['role_id']
    ?? $_POST['role_id']
    ?? 1
);

/*
|--------------------------------------------------------------------------
| Ambil Semua Permission
|--------------------------------------------------------------------------
*/
$permissions = [];

$rsPerm = $conn->query("
    SELECT perm_id, perm_desc
    FROM permissions
    ORDER BY perm_desc ASC
");

if ($rsPerm) {
    while ($row = $rsPerm->fetch_assoc()) {
        $permissions[] = $row;
    }
}

/*
|--------------------------------------------------------------------------
| Permission Role Saat Ini
|--------------------------------------------------------------------------
*/
$currentPermissions = [];

$stmt = $conn->prepare("
    SELECT perm_id
    FROM role_perm
    WHERE role_id = ?
");

$stmt->bind_param(
    'i',
    $selectedRoleId
);

$stmt->execute();

$res = $stmt->get_result();

while ($row = $res->fetch_assoc()) {
    $currentPermissions[] = (int)$row['perm_id'];
}

$stmt->close();

$crudModules = [

    'Surat Masuk' => [
        'view_surat_masuk',
        'create_surat_masuk',
        'edit_surat_masuk',
        'delete_surat_masuk'
    ],

    'Surat Keluar' => [
        'view_surat_keluar',
        'create_surat_keluar',
        'edit_surat_keluar',
        'delete_surat_keluar'
    ]

];

$arsipModules = [

    'Arsip' => [
        'view_arsip',
        'upload_arsip',
        'delete_arsip'
    ]

];
$laporanModules = [
    'Laporan' => [
        'view_laporan',
        'export_laporan'
    ]
];

$rbacModules = [

    'Kelola Pengguna'       => 'manage_users',
    'Kelola Role'           => 'manage_roles',
    'Kelola Permission'     => 'manage_permissions',
    'Kelola Pejabat'        => 'manage_pejabat',
    'Kelola Jenis Surat'    => 'manage_jenis_surat',
    'Kelola Ruang Lingkup'  => 'manage_ruang_lingkup',
    'Kelola Klasifikasi'    => 'manage_klasifikasi'

];
?>

<!DOCTYPE html>

<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">

<title>Kelola Hak Akses</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
 <link rel="stylesheet" href="../css/dashboard.css?v=16">
<!-- CSS yang sama dengan Dashboard -->
<link rel="stylesheet" href="../css/style.css">
<link rel="stylesheet" href="../css/dashboard.css">

<style>

body{
    background:#f4f6fb;
    font-size:.95rem;
    margin:0;
}

/* mengikuti dashboard */
.wrapper{
    display:flex;
    min-height:100vh;
}

/* sesuaikan lebar sidebar */
.main-content{
    flex:1;
    margin-left:250px;
    padding:24px;
    overflow-x:auto;
}

/* card utama */
.page-card{
    background:#fff;
    border-radius:18px;
    padding:25px;
    box-shadow:0 8px 25px rgba(0,0,0,.08);
}

/* header halaman */
.page-title{
    font-size:30px;
    font-weight:700;
    margin-bottom:20px;
    color:#1f2937;
}

/* permission */
.card-perm{
    border:1px solid #e5e7eb;
    border-radius:10px;
    padding:12px;
    margin-bottom:12px;
    background:#fff;
    transition:.2s ease;
}

.card-perm:hover{
    border-color:#2563eb;
    box-shadow:0 3px 12px rgba(37,99,235,.15);
}

.card-perm label{
    margin:0;
    width:100%;
    cursor:pointer;
}

.card-perm input[type="checkbox"]{
    margin-right:8px;
}

/* mobile */
@media(max-width:768px){

    .main-content{
        margin-left:0;
        padding:15px;
    }

}

</style>
</head>
<body>

<div class="d-flex">

   
      
    <?php include __DIR__ . '/../includes/sidebar.php'; ?>

    <main class="main-content">

        <div class="page-card">

        <h3 class="page-title">
    🔑 Kelola Hak Akses Role
</h3>

        <?php if (!empty($msg)): ?>
            <div class="alert alert-success">
                <?= htmlspecialchars($msg) ?>
            </div>
        <?php endif; ?>

        <form method="get" class="mb-4">

            <label class="form-label">
                Pilih Role
            </label>

            <select
                name="role_id"
                class="form-select"
                onchange="this.form.submit()"
            >
                <?php foreach ($roles as $role): ?>

                    <option
                        value="<?= (int)$role['role_id'] ?>"
                        <?= $selectedRoleId === (int)$role['role_id']
                            ? 'selected'
                            : '' ?>
                    >
                        <?= htmlspecialchars($role['role_name']) ?>
                    </option>

                <?php endforeach; ?>
            </select>

        </form>

        <form method="post">

            <input
                type="hidden"
                name="role_id"
                value="<?= $selectedRoleId ?>"
            >

            <h5 class="mb-3">📁 Data Arsip & Master</h5>

<table class="table table-bordered align-middle">

<thead class="table-light">
<tr>
    <th width="180">Modul</th>
<th width="80" class="text-center">Semua</th>
<th width="80" class="text-center">View</th>
<th width="80" class="text-center">Create</th>
<th width="80" class="text-center">Edit</th>
<th width="80" class="text-center">Delete</th>
</tr>
</thead>

<tbody>

<?php foreach ($crudModules as $module => $perms): ?>

<tr>

    <td><?= $module ?></td>
<td class="text-center">

    <?php

$allChecked = true;

foreach ($perms as $permName) {

    $found = false;

    foreach ($permissions as $p) {

        if ($p['perm_desc'] === $permName) {

            $found = in_array(
                (int)$p['perm_id'],
                $currentPermissions,
                true
            );

            break;
        }
    }

    if (!$found) {
        $allChecked = false;
    }
}

?>

<input
    type="checkbox"
    class="check-module"
    <?= $allChecked ? 'checked' : '' ?>
>

</td>
    <?php foreach ($perms as $permName): ?>

        <?php
        $permData = null;

        foreach ($permissions as $p) {
            if ($p['perm_desc'] === $permName) {
                $permData = $p;
                break;
            }
        }
        ?>

        <td class="text-center">

            <?php if ($permData): ?>

                <input
    type="checkbox"
    class="perm-checkbox"
    name="permissions[]"
    value="<?= (int)$permData['perm_id'] ?>"
    <?= in_array(
        (int)$permData['perm_id'],
        $currentPermissions,
        true
    ) ? 'checked' : '' ?>
>

            <?php endif; ?>

        </td>

    <?php endforeach; ?>

</tr>

<?php endforeach; ?>

</tbody>
</table>
<h5 class="mt-4 mb-3">📄 Laporan</h5>

<table class="table table-bordered">

<thead class="table-light">
<tr>
    <th>Modul</th>
    <th>View</th>
    <th>Export</th>
</tr>
</thead>

<tbody>

<?php foreach ($laporanModules as $module => $perms): ?>

<tr>

<td><?= $module ?></td>

<?php foreach ($perms as $permName): ?>

<?php
$permData = null;

foreach ($permissions as $p) {
    if ($p['perm_desc'] === $permName) {
        $permData = $p;
        break;
    }
}
?>

<td class="text-center">

<?php if ($permData): ?>

<input
    type="checkbox"
    name="permissions[]"
    class="perm-checkbox"
    value="<?= (int)$permData['perm_id'] ?>"
    <?= in_array(
        (int)$permData['perm_id'],
        $currentPermissions,
        true
    ) ? 'checked' : '' ?>
>

<?php endif; ?>

</td>

<?php endforeach; ?>

</tr>

<?php endforeach; ?>

</tbody>

</table>
<h5 class="mt-4 mb-3">🔑 RBAC</h5>

<table class="table table-bordered">

<thead class="table-light">
<tr>
    <th>Fitur</th>
    <th>Akses</th>
</tr>
</thead>

<tbody>

<?php foreach ($rbacModules as $label => $permName): ?>

<?php

$permData = null;

foreach ($permissions as $p) {

    if ($p['perm_desc'] === $permName) {
        $permData = $p;
        break;
    }

}

?>

<tr>

<td><?= $label ?></td>

<td class="text-center">

<?php if ($permData): ?>

<input
    type="checkbox"
    name="permissions[]"
    class="perm-checkbox"
    value="<?= (int)$permData['perm_id'] ?>"
    <?= in_array(
        (int)$permData['perm_id'],
        $currentPermissions,
        true
    ) ? 'checked' : '' ?>
>

<?php endif; ?>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

            <button
                type="submit"
                class="btn btn-primary mt-3"
            >
                Simpan Hak Akses
            </button>

        </form>

    </div>

</main>

</div>
<script>

document.querySelectorAll('.check-module')
.forEach(function(master){

    const row = master.closest('tr');

    const children =
        row.querySelectorAll('.perm-checkbox');

    function syncMaster(){

        let allChecked = true;

        children.forEach(function(box){

            if(!box.checked){
                allChecked = false;
            }

        });

        master.checked = allChecked;
    }

    syncMaster();

    master.addEventListener('change', function(){

        children.forEach(function(box){

            box.checked = master.checked;

        });

    });

    children.forEach(function(box){

        box.addEventListener('change', syncMaster);

    });

});

</script>
</body>
</html>

