
<?php
//E:\xampp\htdocs\arsipkec.my.id\arsip\hak akses\role.php


session_start();

require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';
requirePermission($conn, 'manage_roles');

$message = '';

/*
|--------------------------------------------------------------------------
| Tambah Role
|--------------------------------------------------------------------------
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'create'
) {

    $roleName = trim($_POST['role_name'] ?? '');

    if ($roleName !== '') {

        $stmt = $conn->prepare("
            INSERT INTO roles (role_name)
            VALUES (?)
        ");

        $stmt->bind_param('s', $roleName);

        if ($stmt->execute()) {
            $message = 'Role berhasil ditambahkan';
        }

        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| Edit Role
|--------------------------------------------------------------------------
*/
if (
    $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['action'] ?? '') === 'update'
) {

    $roleId   = (int)($_POST['role_id'] ?? 0);
    $roleName = trim($_POST['role_name'] ?? '');

    if ($roleId > 0 && $roleName !== '') {

        $stmt = $conn->prepare("
            UPDATE roles
            SET role_name = ?
            WHERE role_id = ?
        ");

        $stmt->bind_param(
            'si',
            $roleName,
            $roleId
        );

        if ($stmt->execute()) {
            $message = 'Role berhasil diperbarui';
        }

        $stmt->close();
    }
}

/*
|--------------------------------------------------------------------------
| Hapus Role
|--------------------------------------------------------------------------
*/
if (isset($_GET['delete'])) {

    $roleId = (int)$_GET['delete'];

    $stmt = $conn->prepare("
        SELECT role_name
        FROM roles
        WHERE role_id = ?
    ");

    $stmt->bind_param('i', $roleId);
    $stmt->execute();

    $role = $stmt
        ->get_result()
        ->fetch_assoc();

    $stmt->close();

    if (
        $role &&
        $role['role_name'] !== 'super_admin'
    ) {

        $stmt = $conn->prepare("
            DELETE FROM roles
            WHERE role_id = ?
        ");

        $stmt->bind_param('i', $roleId);
        $stmt->execute();
        $stmt->close();

        $message = 'Role berhasil dihapus';
    }
}

/*
|--------------------------------------------------------------------------
| Data Role
|--------------------------------------------------------------------------
*/
$roles = [];

$result = $conn->query("
    SELECT *
    FROM roles
    ORDER BY role_name ASC
");

while ($row = $result->fetch_assoc()) {
    $roles[] = $row;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>

<meta charset="UTF-8">
<meta name="viewport"
      content="width=device-width, initial-scale=1">

<title>Kelola Role</title>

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

}
</style>
</head>


<body>

<div class="wrapper">

<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<div class="main-content">

<div class="container-fluid">

<h3 class="mb-4">
👤 Kelola Role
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
name="role_name"
class="form-control"
placeholder="Nama Role"
required>

</div>

<div class="col-md-4">

<button
type="submit"
class="btn btn-primary w-100">

Tambah Role

</button>

</div>

</div>

</form>

</div>
</div>

<div class="card">

<div class="card-body">

<table class="table table-bordered">

<thead>

<tr>
<th>ID</th>
<th>Role</th>
<th width="220">Aksi</th>
</tr>

</thead>

<tbody>

<?php foreach ($roles as $role): ?>

<tr>

<td>
<?= $role['role_id'] ?>
</td>

<td>

<form method="post">

<input
type="hidden"
name="action"
value="update">

<input
type="hidden"
name="role_id"
value="<?= $role['role_id'] ?>">

<input
type="text"
name="role_name"
value="<?= htmlspecialchars($role['role_name']) ?>"
class="form-control">

</td>

<td>

<button
type="submit"
class="btn btn-warning btn-sm">

Update

</button>

<?php if ($role['role_name'] !== 'super_admin'): ?>

<a
href="?delete=<?= $role['role_id'] ?>"
class="btn btn-danger btn-sm"
onclick="return confirm('Hapus role ini?')">

Hapus

</a>

<?php endif; ?>

</form>

</td>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>
</div>

</div>
</div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>

</body>
</html>

