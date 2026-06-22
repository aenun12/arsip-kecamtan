<?php
// role.php — proses ubah role pengguna
declare(strict_types=1);

session_set_cookie_params([
    'lifetime'=>0,
    'path'=>'/',
    'secure'=>false,
    'httponly'=>true,
    'samesite'=>'Lax'
]);
session_start();

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

// wajib login & admin
if (empty($_SESSION['login']) || ($_SESSION['role'] ?? '') !== 'admin') {
    header('Location: index.php?msg=Akses%20ditolak'); exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: pengguna.php'); exit;
}

// cek CSRF
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    header('Location: pengguna.php?status=csrf'); exit;
}

$id   = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$role = trim((string)($_POST['role'] ?? ''));

$allowed = ['user','petugas','admin'];
if ($id <= 0 || !in_array($role, $allowed, true)) {
    header('Location: pengguna.php?status=err'); exit;
}

// OPTIONAL: cegah admin terakhir dihapus
// hitung jumlah admin lain
$meId = (int)($_SESSION['user_id'] ?? 0);
if ($role !== 'admin' && $id === $meId) {
    // cek apakah masih ada admin lain
    $res = $conn->query("SELECT COUNT(*) AS c FROM pengguna WHERE role='admin' AND id <> ".$meId);
    $row = $res?->fetch_assoc();
    if ((int)($row['c'] ?? 0) === 0) {
        // tidak boleh hilangkan admin terakhir
        header('Location: pengguna.php?status=err'); exit;
    }
}

// update role di DB
$stmt = $conn->prepare("UPDATE pengguna SET role=? WHERE id=?");
if (!$stmt) {
    header('Location: pengguna.php?status=err'); exit;
}
$stmt->bind_param('si', $role, $id);
$ok = $stmt->execute();
$stmt->close();

// sinkronkan session kalau yang diubah adalah user yang sedang login
if ($ok && $id === $meId) {
    $_SESSION['role'] = $role;
}

header('Location: pengguna.php?status=' . ($ok ? 'ok' : 'err'));
exit;
