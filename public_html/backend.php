<?php
//declare(strict_types=1);

// ================== DEBUG & LOG ERROR ==================
error_reporting(E_ALL);
ini_set('display_errors', '1'); // sementara, bisa diganti '0' kalau sudah stabil
ini_set('log_errors', '1');
ini_set('error_log', __DIR__ . '/error_log_php.txt');

// BARIS TES – tambah ini:
error_log("=== TEST BACKEND HOSTING === " . date('c'));
// ================== SESSION ==================
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',     // penting: berlaku untuk seluruh path
    'secure'   => false,   // ubah true jika domain sudah full HTTPS & pakai SSL valid
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// ================== KONEKSI DB ==================
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$conn = null;

// 1) Coba pakai db.php dulu (supaya satu sumber kebenaran)
if (file_exists(__DIR__ . '/db.php')) {
    require __DIR__ . '/db.php';    // db.php harus set $conn = new mysqli(...)
}

// 2) Kalau dari db.php belum ada koneksi yang valid, baru fallback manual
if (!($conn instanceof mysqli)) {
    $hostName = $_SERVER['HTTP_HOST'] ?? '';

    if (in_array($hostName, ['localhost', '127.0.0.1'], true)) {
        // ====== LOKAL (XAMPP) ======
        $DB_HOST = 'localhost';
        $DB_USER = 'root';
        $DB_PASS = '';
        $DB_NAME = 'arsip_kecamatan';
    } else {
        // ====== HOSTING (CLOUDHEBAT) ======
        // Pastikan sama persis dengan yang di panel DirectAdmin
        $DB_HOST = 'localhost';
        $DB_USER = 'xhzhjhcq_arsip';
        $DB_PASS = 'arsip123456789'; // GANTI kalau Anda ubah password di panel
        $DB_NAME = 'xhzhjhcq_arsip';
    }

    try {
        $conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
        $conn->set_charset('utf8mb4');
    } catch (Throwable $e) {
        http_response_code(500);
        echo "Koneksi database gagal. Silakan hubungi admin.";
        // Untuk debug boleh dibuka:
        // echo "<br>Debug: " . htmlspecialchars($e->getMessage(), ENT_QUOTES);
        exit;
    }
}

// ================== FUNGSI BANTUAN ==================

// Polyfill PHP < 8
if (!function_exists('str_starts_with')) {
    function str_starts_with(string $haystack, string $needle): bool {
        if ($needle === '') {
            return false;
        }
        return strncmp($haystack, $needle, strlen($needle)) === 0;
    }
}

// Redirect aman (tanpa type `never` agar aman di PHP versi lebih lama)
function go(string $url) {
    header('Location: ' . $url);
    exit;
}

// Cek kolom di tabel pengguna
function hasColumn(mysqli $conn, string $col): bool {
    $colEsc = $conn->real_escape_string($col);
    $sql    = "SHOW COLUMNS FROM pengguna LIKE '{$colEsc}'";
    $res    = $conn->query($sql);
    return $res && $res->num_rows > 0;
}

// ================== DETEKSI SKEMA TABEL PENGGUNA ==================
$hasHashCol  = hasColumn($conn, 'password_hash'); // kolom password modern
$hasLegacy   = hasColumn($conn, 'password');      // kolom password lama
$hasEmailCol = hasColumn($conn, 'email');         // kolom email

// Verifikasi password user (prioritas password_hash)
function verifyUserPassword(string $input, array $user): bool {
    // 1) password_hash modern
    if (isset($user['password_hash']) && $user['password_hash'] !== '') {
        return password_verify($input, $user['password_hash']);
    }

    // 2) fallback kolom lama 'password'
    if (isset($user['password']) && $user['password'] !== '') {
        $stored = (string)$user['password'];

        // a. bcrypt
        if (str_starts_with($stored, '$2y$') || str_starts_with($stored, '$2a$')) {
            return password_verify($input, $stored);
        }

        // b. plain-text (tidak disarankan, tapi supaya kompatibel)
        if (hash_equals($stored, $input)) {
            return true;
        }

        // c. MD5 lama
        if (hash_equals($stored, md5($input))) {
            return true;
        }

        // d. crypt klasik
        if (hash_equals($stored, crypt($input, $stored))) {
            return true;
        }
    }

    return false;
}

// Naikkan hash ke password_hash kalau sebelumnya pakai kolom lama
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
    $uid = (int)$user['id'];
    $stmt->bind_param('si', $newHash, $uid);
    $stmt->execute();
    $stmt->close();
}

// ================== LOGIN MANUAL (username/email + password) ==================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'], $_POST['password'])) {

    $userkey = trim((string)$_POST['username']); // bisa username ATAU email
    $passin  = (string)$_POST['password'];

    // Susun kolom yang akan di-select, menyesuaikan skema tabel
    $cols = ['id', 'username', 'role', 'seksi_id'];
    if ($hasEmailCol) $cols[] = 'email';
    if ($hasHashCol)  $cols[] = 'password_hash';
    if ($hasLegacy)   $cols[] = 'password';

    $sql  = "SELECT " . implode(',', $cols) . " FROM pengguna WHERE username=? OR email=? LIMIT 1";
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        go("index.php?msg=Kesalahan%20server");
    }
    $stmt->bind_param("ss", $userkey, $userkey);
    $stmt->execute();
    $res  = $stmt->get_result();
    $user = $res?->fetch_assoc() ?: null;
    $stmt->close();

    if (!$user) {
        go("index.php?msg=User%20tidak%20ditemukan");
    }

    // Verifikasi password (utamakan password_hash)
    if (!verifyUserPassword($passin, $user)) {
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
                $user['email'] = $loginEmail; // sinkron di array lokal
            }
        }
    }

    // Login OK → amankan sesi
    session_regenerate_id(true);
    $_SESSION['login']    = true;
    $_SESSION['user_id']  = (int)$user['id'];
    $_SESSION['username'] = (string)$user['username'];
    $_SESSION['role']     = (string)$user['role'];
    $_SESSION['seksi_id'] = (int)$user['seksi_id'];

    go("dashboard.php");
}

// ================== LOGIN VIA GOOGLE DRIVE (OPSIONAL) ==================
if (isset($_GET['login']) && $_GET['login'] === "google_drive") {
    try {
        require __DIR__ . '/classes/class.DriveAuth.php';

        $client = new DriveAuth();
        $url    = $client->getRequestAuthorizationUrl();

        if ($url) {
            go($url);
        } else {
            go("index.php?msg=Google%20Drive%20belum%20siap");
        }
    } catch (Throwable $e) {
        // Jangan error 500 ke user; cukup arahkan kembali dengan pesan halus
        go("index.php?msg=Konfigurasi%20Google%20Drive%20belum%20siap");
    }
}

// ================== AKSES LANGSUNG TANPA LOGIN / TANPA AKSI ==================
go("index.php");
