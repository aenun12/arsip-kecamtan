<?php
//E:\XAMPP\htdocs\arsipkec.my.id\arsip\role.php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'secure' => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);

session_start();

require __DIR__ . '/db.php';
require __DIR__ . '/rbac.php';

if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

/*
|--------------------------------------------------------------------------
| Hanya super admin boleh mengubah role
|--------------------------------------------------------------------------
*/
if (!isSuperAdmin($conn)) {
    http_response_code(403);
    exit('Akses ditolak');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengguna.php');
    exit;
}

/*
|--------------------------------------------------------------------------
| Validasi CSRF
|--------------------------------------------------------------------------
*/
if (!hash_equals(
    $_SESSION['csrf'] ?? '',
    $_POST['csrf'] ?? ''
)) {
    header('Location: pengguna.php?status=csrf');
    exit;
}

$userId = (int)($_POST['id'] ?? 0);

$roleName = trim(
    (string)($_POST['role'] ?? '')
);

$roleMap = [
    'super_admin' => 1,
    'admin'       => 2,
    'petugas'     => 3
];

if (
    $userId <= 0 ||
    !isset($roleMap[$roleName])
) {
    header('Location: pengguna.php?status=err');
    exit;
}

$newRoleId = $roleMap[$roleName];

$conn->begin_transaction();

try {

    /*
    |--------------------------------------------------------------------------
    | Pastikan user ada
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT id
        FROM pengguna
        WHERE id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    if (!$stmt->get_result()->fetch_assoc()) {
        throw new Exception('User tidak ditemukan');
    }

    $stmt->close();

    /*
    |--------------------------------------------------------------------------
    | Cek relasi user_role
    |--------------------------------------------------------------------------
    */
    $stmt = $conn->prepare("
        SELECT role_id
        FROM user_role
        WHERE user_id = ?
        LIMIT 1
    ");

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $exists = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if ($exists) {

        $stmt = $conn->prepare("
            UPDATE user_role
            SET role_id = ?
            WHERE user_id = ?
        ");

        $stmt->bind_param(
            'ii',
            $newRoleId,
            $userId
        );

    } else {

        $stmt = $conn->prepare("
            INSERT INTO user_role
            (
                user_id,
                role_id
            )
            VALUES
            (
                ?,
                ?
            )
        ");

        $stmt->bind_param(
            'ii',
            $userId,
            $newRoleId
        );
    }

    if (!$stmt->execute()) {
        throw new Exception($stmt->error);
    }

    $stmt->close();

    $conn->commit();

    header('Location: pengguna.php?status=ok');
    exit;

} catch (Throwable $e) {

    $conn->rollback();

    header('Location: pengguna.php?status=err');
    exit;
}