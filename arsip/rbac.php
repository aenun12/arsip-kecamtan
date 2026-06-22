<?php
declare(strict_types=1);

/**
 * Ambil role user dari tabel RBAC.
 */

function requireSuperAdmin(mysqli $conn): void
{
    if (!isSuperAdmin($conn)) {
        http_response_code(403);
        exit('Akses ditolak');
    }
}


function getUserRole(mysqli $conn, int $userId): ?string
{
    static $cache = [];

    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $stmt = $conn->prepare("
        SELECT r.role_name
        FROM user_role ur
        INNER JOIN roles r
            ON r.role_id = ur.role_id
        WHERE ur.user_id = ?
        LIMIT 1
    ");

    if (!$stmt) {
        return null;
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();
    $row = $result->fetch_assoc();

    $stmt->close();

    $cache[$userId] = $row['role_name'] ?? null;

    return $cache[$userId];
}

/**
 * Ambil semua permission user.
 *
 * @return string[]
 */
function getUserPermissions(mysqli $conn, int $userId): array
{
    static $cache = [];

    if (isset($cache[$userId])) {
        return $cache[$userId];
    }

    $permissions = [];

    $stmt = $conn->prepare("
        SELECT DISTINCT p.perm_desc
        FROM user_role ur
        INNER JOIN role_perm rp
            ON rp.role_id = ur.role_id
        INNER JOIN permissions p
            ON p.perm_id = rp.perm_id
        WHERE ur.user_id = ?
        ORDER BY p.perm_desc
    ");

    if (!$stmt) {
        return [];
    }

    $stmt->bind_param('i', $userId);
    $stmt->execute();

    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $permissions[] = $row['perm_desc'];
    }

    $stmt->close();

    $cache[$userId] = $permissions;

    return $permissions;
}

    
function hasPermission(mysqli $conn, string $permission): bool
{
    if (empty($_SESSION['login'])) {
        return false;
    }

    $userId = (int)(
        $_SESSION['user_id']
        ?? $_SESSION['id']
        ?? 0
    );

    if ($userId <= 0) {
        return false;
    }

    $permissions = getUserPermissions($conn, $userId);

    return in_array($permission, $permissions, true);
}

function requirePermission(
    mysqli $conn,
    string $permission,
    string $redirectTo = 'index.php?msg=Akses%20ditolak',
    bool $use403 = false
): void {

    if (hasPermission($conn, $permission)) {
        return;
    }

    if ($use403) {
        http_response_code(403);
        exit('❌ Akses ditolak');
    }

    header('Location: ' . $redirectTo);
    exit;
}

function hasRole(mysqli $conn, string $roleName): bool
{
    $userId = (int)(
        $_SESSION['user_id']
        ?? $_SESSION['id']
        ?? 0
    );

    if ($userId <= 0) {
        return false;
    }

    return getUserRole($conn, $userId) === $roleName;
}
/**
 * Kompatibilitas kode lama.
 * super_admin = Kasubag
 */
function isSuperAdmin(mysqli $conn): bool
{
    return hasRole($conn, 'super_admin');
}



function isCamat(mysqli $conn): bool
{
    return hasRole($conn, 'camat');
}

/**
 * petugas = seksi.
 */
function isPetugas(mysqli $conn): bool
{
    return hasRole($conn, 'petugas_seksi');
}