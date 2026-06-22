<?php
// backend.php — login manual + Google Drive, dukung password_hash & auto isi email

session_set_cookie_params([
  'lifetime' => 0,
  'path'     => '/',     // penting. jangan biarkan default
  'secure'   => false,   // true jika HTTPS
  'httponly' => true,
  'samesite' => 'Lax'
]);
session_start();

require __DIR__ . '/classes/class.DriveAuth.php';
require_once __DIR__ . '/rbac.php';

$conn = null;
if (file_exists(__DIR__ . '/db.php')) {
    require __DIR__ . '/db.php'; // harus set $conn = new mysqli(...)
}
if (!($conn instanceof mysqli)) {
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    $conn = new mysqli("localhost", "root", "", "arsip_kecamatan");
    $conn->set_charset('utf8mb4');
}

// fallback untuk PHP < 8 (jaga-jaga)
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        if ($needle === '') {
            return false;
        }
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

// ---- Helper aman redirect ----
function go(string $url): never {
    header("Location: " . $url);
    exit;
}

// ---- Helper cek kolom di tabel pengguna ----
function hasColumn(mysqli $conn, string $col): bool {
    $colEsc = $conn->real_escape_string($col);
    $sql    = "SHOW COLUMNS FROM pengguna LIKE '{$colEsc}'";
    $res    = $conn->query($sql);
    return $res && $res->num_rows > 0;
}

// Deteksi skema tabel pengguna
$hasHashCol  = hasColumn($conn, 'password_hash'); // kolom password modern
$hasLegacy   = hasColumn($conn, 'password');      // kolom password lama
$hasEmailCol = hasColumn($conn, 'email');         // kolom email

// ---- Helper verifikasi password user ----
function verifyUserPassword(string $input, array $user): bool {
    // 1) Prioritas: password_hash (jika ada dan tidak kosong)
    if (isset($user['password_hash']) && $user['password_hash'] !== '') {
        return password_verify($input, $user['password_hash']);
    }

    // 2) Fallback: kolom lama 'password'
    if (isset($user['password']) && $user['password'] !== '') {
        $stored = (string)$user['password'];

        // a. kalau ternyata isinya hash bcrypt
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
            return password_verify($input, $stored);
        }

        // b. plain-text (tidak disarankan, tapi dukung demi kompatibilitas)
        if (hash_equals($stored, $input)) {
            return true;
        }

        // c. MD5 lama
        if (hash_equals($stored, md5($input))) {
            return true;
        }

        // d. crypt() klasik
        if (hash_equals($stored, crypt($input, $stored))) {
            return true;
        }
    }

    return false;
}

// ---- Helper: naikkan hash ke password_hash kalau sebelumnya pakai kolom lama ----
function maybePromoteLoginHash(mysqli $conn, array $user, string $input, bool $hasHashCol): void {
    if (!$hasHashCol) return;                    // tidak ada kolom hash
    if (!empty($user['password_hash'])) return;  // sudah ada hash modern
    if (empty($user['id'])) return;

    $newHash = defined('PASSWORD_ARGON2ID')
        ? password_hash($input, PASSWORD_ARGON2ID)
        : password_hash($input, PASSWORD_DEFAULT);

    if ($newHash === false) return;

    $stmt = $conn->prepare("UPDATE pengguna SET password_hash=? WHERE id=? LIMIT 1");
    if (!$stmt) return;
    $uid  = (int)$user['id'];
    $stmt->bind_param('si', $newHash, $uid);
    $stmt->execute();
    $stmt->close();
}

// ---- LOGIN MANUAL (username/email + password) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {

    $userkey = trim((string)$_POST['username']); // bisa username ATAU email
    $passin  = (string)$_POST['password'];

    // Susun kolom yang akan di-select, menyesuaikan skema tabel
    $cols = ['id', 'username', 'seksi_id'];
    if ($hasEmailCol) $cols[] = 'email';
    if ($hasHashCol)  $cols[] = 'password_hash';
    if ($hasLegacy)   $cols[] = 'password';

    $sql = "
SELECT
p.id,
p.username,
p.seksi_id,
p.email,
p.password,
p.password_hash,
r.role_name
FROM pengguna p
LEFT JOIN user_role ur
ON ur.user_id = p.id
LEFT JOIN roles r
ON r.role_id = ur.role_id
WHERE p.username = ?
OR p.email = ?
LIMIT 1
";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        go("index.php?msg=Kesalahan%20server");
    }
    $stmt->bind_param("ss", $userkey, $userkey);
    $stmt->execute();
    $res  = $stmt->get_result();
    $user = $res?->fetch_assoc() ?: null;
    if (!$user) {
go("index.php?msg=User%20tidak%20ditemukan");
}

if (empty($user['role_name'])) {
go("index.php?msg=Akun%20belum%20memiliki%20role");
}
    $stmt->close();

    if (!$user) {
        go("index.php?msg=User%20tidak%20ditemukan");
    }

    // Verifikasi password (baca password_hash dulu, kalau kosong pakai password lama)
    if (!verifyUserPassword($passin, $user)) {
        // Optional: throttle sederhana
        // usleep(300000); // 300ms
        go("index.php?msg=Password%20salah");
    }

    // Kalau sebelumnya pakai kolom lama, naikkan ke password_hash
    maybePromoteLoginHash($conn, $user, $passin, $hasHashCol);

    // Jika login menggunakan email & kolom email masih kosong → isi otomatis
    if ($hasEmailCol && strpos($userkey, '@') !== false) {
        $loginEmail   = $userkey;
        $currentEmail = (string)($user['email'] ?? '');
        if ($currentEmail === '') {
            $stmtE = $conn->prepare("UPDATE pengguna SET email=? WHERE id=? LIMIT 1");
            if ($stmtE) {
                $uid = (int)$user['id'];
                $stmtE->bind_param('si', $loginEmail, $uid);
                $stmtE->execute();
                $stmtE->close();
                $user['email'] = $loginEmail; // sinkron di array lokal (kalau nanti dipakai)
            }
        }
    }

    // Login OK → amankan sesi
    session_regenerate_id(true);

$_SESSION['login']    = true;
$_SESSION['user_id']  = (int)$user['id'];
$_SESSION['username'] = (string)$user['username'];
$_SESSION['role']     = strtolower((string)$user['role_name']);
$_SESSION['seksi_id'] = (int)($user['seksi_id'] ?? 0);

go('dashboard.php');
}

// ---- Login via Google Drive (tetap) ----
if (isset($_GET['login']) && $_GET['login'] === "google_drive") {
    $client = new DriveAuth();
    $url = $client->getRequestAuthorizationUrl();
    if ($url) {
        go($url);
    } else {
        echo "Unable to redirect to Google. <a href='index.php'>Login</a>";
    }
}
 
$client = new Google\Client();
$client->setAuthConfig(__DIR__.'/keys/oauth-client.json');

$client->setScopes([
    Google\Service\Drive::DRIVE,
    Google\Service\Drive::DRIVE_FILE,
    Google\Service\Sheets::SPREADSHEETS,
]);
/**
$client->setAccessType('offline');
$client->setPrompt('consent');
$client->setIncludeGrantedScopes(true);

$client->setRedirectUri(
    'http://localhost/arsipkec.my.id/arsip/oauth_callback.php'
);

$url = $client->createAuthUrl();

echo "<pre>";
echo $url;
exit;*/