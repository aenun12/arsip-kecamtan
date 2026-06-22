<?php
//E:\XAMPP\htdocs\arsipkec.my.id\arsip\role_check.php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db.php';
require_once __DIR__ . '/rbac.php';

if (empty($_SESSION['login'])) {
    header('Location: index.php');
    exit;
}

/**
 * Batasi berdasarkan role
 */
function onlyRoles(mysqli $conn, array $allowedRoles): void
{
    $userId = (int)($_SESSION['user_id'] ?? 0);

    if ($userId <= 0) {
        header('Location: index.php');
        exit;
    }

    $role = getUserRole($conn, $userId);

    if (!$role || !in_array($role, $allowedRoles, true)) {
        header('Location: no_access.php');
        exit;
    }
}

/**
 * Batasi berdasarkan permission
 */
function onlyPermission(mysqli $conn, string $permission): void
{
    if (!hasPermission($conn, $permission)) {
        header('Location: no_access.php');
        exit;
    }
}