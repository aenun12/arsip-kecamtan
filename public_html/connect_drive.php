<?php
// connect_drive.php — hanya untuk ADMIN menghubungkan aplikasi ke Google Drive
declare(strict_types=1);

session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();

// opsional: batasi hanya admin yang boleh akses
if (empty($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo 'Hanya admin yang boleh menghubungkan Google Drive.';
    exit;
}

require __DIR__ . '/classes/class.DriveAuth.php';

try {
    $auth = new DriveAuth();
    $url  = $auth->getRequestAuthorizationUrl(); // method yang sudah ada di class.DriveAuth
    header('Location: ' . $url);
    exit;
} catch (Exception $e) {
    echo 'ERROR: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES);
}
