
<?php
//E:\xampp\htdocs\arsipkec.my.id\arsip\hak akses\permission.php


session_start();

require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';
requirePermission($conn, 'manage_permissions');

$message = '';

/*
|--------------------------------------------------------------------------
| Tambah Permission
|--------------------------------------------------------------------------
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'create'
) {

    $permDesc = trim($_POST['perm_desc'] ?? '');

    if ($permDesc !== '') {

        $stmt = $conn->prepare("
            INSERT INTO permissions (perm_desc)
            VALUES (?)
        ");

        $stmt->bind_param('s', $permDesc);

        if ($stmt->execute()) {
            $message = 'Permission berhasil ditambahkan';
        }

        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| Update Permission
|--------------------------------------------------------------------------
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'update'
) {

    $permId   = (int)($_POST['perm_id'] ?? 0);
    $permDesc = trim($_POST['perm_desc'] ?? '');

    if ($permId > 0 && $permDesc !== '') {

        $stmt = $conn->prepare("
            UPDATE permissions
            SET perm_desc = ?
            WHERE perm_id = ?
        ");

        $stmt->bind_param(
            'si',
            $permDesc,
            $permId
        );

        if ($stmt->execute()) {
            $message = 'Permission berhasil diperbarui';
        }

        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| Hapus Permission
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {

    $permId = (int)$_GET['delete'];

    $stmt = $conn->prepare("
        DELETE FROM permissions
        WHERE perm_id = ?
    ");

    $stmt->bind_param('i', $permId);
    $stmt->execute();
    $stmt->close();

    $message = 'Permission berhasil dihapus';
}

/*
|--------------------------------------------------------------------------
| Ambil Data Permission
|--------------------------------------------------------------------------
*/
$permissions = [];

$result = $conn->query("
    SELECT *
    FROM permissions
    ORDER BY perm_desc ASC
");

while ($row = $result->fetch_assoc()) {
    $permissions[] = $row;
}

$groupedPermissions = [];

foreach ($permissions as $perm) {

    $name = $perm['perm_desc'];

    if (str_contains($name, 'surat_masuk')) {
        $groupedPermissions['Surat Masuk'][] = $perm;
    }
    elseif (str_contains($name, 'surat_keluar')) {
        $groupedPermissions['Surat Keluar'][] = $perm;
    }
    elseif (str_contains($name, 'jenis_surat')) {
        $groupedPermissions['Jenis Surat'][] = $perm;
    }
    elseif (str_contains($name, 'pejabat')) {
        $groupedPermissions['Data Pejabat'][] = $perm;
    }
    elseif (str_contains($name, 'users')) {
        $groupedPermissions['Data Pengguna'][] = $perm;
    }
    elseif (str_contains($name, 'laporan')) {
        $groupedPermissions['Laporan'][] = $perm;
    }
    elseif (str_contains($name, 'manage_')) {
        $groupedPermissions['RBAC'][] = $perm;
    }
    else {
        $groupedPermissions['Lainnya'][] = $perm;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Kelola Permission</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
 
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


} </style>
</head>

<body>

<div class="wrapper">

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">

<div class="container-fluid">

<h3 class="mb-4">
🔐 Kelola Permission
</h3>

<?php if ($message): ?>
<div class="alert alert-success">
<?= htmlspecialchars($message) ?>
</div>
<?php endif; ?>

<div class="card mb-4">

<div class="card-body">

<form method="post">

<input
type="hidden"
name="action"
value="create">

<div class="row">

<div class="col-md-8">

<input
type="text"
name="perm_desc"
class="form-control"
placeholder="Nama Permission"
required>

</div>

<div class="col-md-4">

<button
type="submit"
class="btn btn-primary w-100">

Tambah Permission

</button>

</div>

</div>

</form>

</div>

</div>

<?php foreach ($groupedPermissions as $group => $items): ?>

<div class="card mb-4">

    <div class="card-header bg-primary text-white">
        <?= htmlspecialchars($group) ?>
    </div>

    <div class="card-body">

        <table class="table table-bordered table-hover">

            <thead>
                <tr>
                    
                    <th>Permission</th>
                    <th width="220">Aksi</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($items as $perm): ?>

                <tr>

    <td>

        <form method="post" class="d-flex gap-2">

            <input
                type="hidden"
                name="action"
                value="update">

            <input
                type="hidden"
                name="perm_id"
                value="<?= (int)$perm['perm_id'] ?>">

            <input
                type="text"
                name="perm_desc"
                value="<?= htmlspecialchars($perm['perm_desc']) ?>"
                class="form-control">

    </td>

    <td>

        <button
            type="submit"
            class="btn btn-warning btn-sm">
            Update
        </button>

        <a
            href="?delete=<?= (int)$perm['perm_id'] ?>"
            class="btn btn-danger btn-sm"
            onclick="return confirm('Hapus permission ini?')">
            Hapus
        </a>

        </form>

    </td>

</tr>
            <?php endforeach; ?>

            </tbody>

        </table>

    </div>

</div>

<?php endforeach; ?>
</body>
</html>
