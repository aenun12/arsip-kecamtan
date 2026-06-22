<?php
// profile_update.php
declare(strict_types=1);

session_set_cookie_params([
  'lifetime'=>0,
  'path'=>'/',
  'secure'=>false,
  'httponly'=>true,
  'samesite'=>'Lax'
]);
session_start();

function back(string $msg): void {
  $_SESSION['flash'] = $msg;
  header('Location: profile.php');
  exit;
}

if (empty($_SESSION['login']) || empty($_SESSION['seksi_id']) || empty($_SESSION['user_id'])) {
  header("Location: index.php?msg=Silakan login dahulu");
  exit;
}
if (empty($_POST['csrf']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf'])) {
  back('Sesi tidak valid. Muat ulang halaman.');
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
  back('Koneksi database gagal.');
}

$userId = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

/** Deteksi ada/tidaknya kolom pada tabel pengguna */
function hasColumn(mysqli $conn, string $col): bool {
  $res = $conn->query(
    "SHOW COLUMNS FROM pengguna LIKE '".$conn->real_escape_string($col)."'"
  );
  return $res && $res->num_rows > 0;
}
$hasHashCol = hasColumn($conn, 'password_hash');
$hasLegacy  = hasColumn($conn, 'password'); // kolom plaintext

/** Ambil user + kolom yang ada */
function getUser(mysqli $conn, int $id, bool $hasHashCol, bool $hasLegacy): ?array {
  $cols = ['id','username'];
  if ($hasHashCol) $cols[] = 'password_hash';
  if ($hasLegacy)  $cols[] = 'password';
  $sql  = "SELECT ".implode(',', $cols)." FROM pengguna WHERE id=? LIMIT 1";
  $stmt = $conn->prepare($sql);
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  $stmt->close();
  return $row ?: null;
}

/** Verifikasi password terhadap hash modern atau skema lama */
function verifyPassword(string $input, array $user): bool {
  // 1) kolom modern
  if (isset($user['password_hash']) && $user['password_hash']) {
    return password_verify($input, $user['password_hash']);
  }
  // 2) fallback kolom lama 'password'
  if (isset($user['password']) && $user['password'] !== '') {
    $legacy = (string)$user['password'];
    // Coba cocok plain
    if (hash_equals($legacy, $input)) return true;
    // Coba MD5
    if (hash_equals($legacy, md5($input))) return true;
    // Coba crypt() klasik
    if (hash_equals($legacy, crypt($input, $legacy))) return true;
  }
  return false;
}

/** Promosi hash lama ke kolom modern jika lulus verifikasi dan hash modern kosong */
function maybePromoteHash(mysqli $conn, int $userId, array $user, string $input): void {
  if (!isset($user['password_hash']) || $user['password_hash']) return;
  $newHash = defined('PASSWORD_ARGON2ID')
           ? password_hash($input, PASSWORD_ARGON2ID)
           : password_hash($input, PASSWORD_DEFAULT);
  if ($newHash !== false) {
    $stmt = $conn->prepare("UPDATE pengguna SET password_hash=? WHERE id=? LIMIT 1");
    $stmt->bind_param('si', $newHash, $userId);
    $stmt->execute();
    $stmt->close();
  }
}

/** Sinkronkan kolom password plaintext untuk dipakai di lihatpsw.php */
function syncPlainPassword(mysqli $conn, int $userId, string $plain): void {
  $stmt = $conn->prepare("UPDATE pengguna SET password=? WHERE id=? LIMIT 1");
  if (!$stmt) return;
  $stmt->bind_param('si', $plain, $userId);
  $stmt->execute();
  $stmt->close();
}

$user = getUser($conn, $userId, $hasHashCol, $hasLegacy);
if (!$user) back('User tidak ditemukan.');

$currentPassword = (string)($_POST['current_password'] ?? '');
if ($currentPassword === '') back('Password saat ini wajib diisi.');
if (!verifyPassword($currentPassword, $user)) {
  back('Password saat ini salah.');
}

// ✔ Setiap kali password saat ini lolos verifikasi,
//   sinkronkan kolom password plaintext dengan nilai tersebut
if ($hasLegacy) {
  syncPlainPassword($conn, $userId, $currentPassword);
}

// Jika verifikasi sukses dan belum punya password_hash, naikkan ke hash modern
maybePromoteHash($conn, $userId, $user, $currentPassword);

/* ====== UBAH USERNAME ====== */
if ($action === 'change_username') {
  $new = trim((string)($_POST['new_username'] ?? ''));
  if ($new === '') back('Username baru wajib diisi.');
  if (mb_strlen($new) < 4 || mb_strlen($new) > 32) back('Panjang username 4–32 karakter.');
  if (!preg_match('/^[a-zA-Z0-9_.-]+$/', $new)) back('Hanya huruf, angka, titik, garis bawah, dan strip.');

  $stmt = $conn->prepare("SELECT id FROM pengguna WHERE username=? AND id<>? LIMIT 1");
  $stmt->bind_param('si', $new, $userId);
  $stmt->execute();
  $exists = $stmt->get_result()->num_rows > 0;
  $stmt->close();
  if ($exists) back('Username sudah dipakai.');

  $stmt = $conn->prepare("UPDATE pengguna SET username=? WHERE id=? LIMIT 1");
  $stmt->bind_param('si', $new, $userId);
  if (!$stmt->execute()) {
    $stmt->close();
    back('Gagal memperbarui username.');
  }
  $stmt->close();

  $_SESSION['username'] = $new;
  back('Username berhasil diperbarui.');
}

/* ====== GANTI PASSWORD ====== */
if ($action === 'change_password') {
  $new     = (string)($_POST['new_password'] ?? '');
  $confirm = (string)($_POST['confirm_password'] ?? '');

  if (mb_strlen($new) < 8) back('Password baru minimal 8 karakter.');
  if ($new !== $confirm) back('Konfirmasi password tidak sama.');
  // Jangan sama dengan yang lama
  if (verifyPassword($new, $user)) back('Password baru tidak boleh sama dengan yang lama.');

  // Hash modern (Argon2id kalau tersedia)
  $hash = defined('PASSWORD_ARGON2ID')
        ? password_hash($new, PASSWORD_ARGON2ID)
        : password_hash($new, PASSWORD_DEFAULT);
  if ($hash === false) back('Gagal membuat hash password.');

  if ($hasHashCol && $hasLegacy) {
    // Simpan hash utk login + password plaintext utk lihatpsw.php
    $stmt = $conn->prepare(
      "UPDATE pengguna SET password_hash = ?, password = ? WHERE id = ? LIMIT 1"
    );
    $stmt->bind_param('ssi', $hash, $new, $userId);
  } elseif ($hasHashCol) {
    $stmt = $conn->prepare("UPDATE pengguna SET password_hash = ? WHERE id = ? LIMIT 1");
    $stmt->bind_param('si', $hash, $userId);
  } elseif ($hasLegacy) {
    $stmt = $conn->prepare("UPDATE pengguna SET password = ? WHERE id = ? LIMIT 1");
    $stmt->bind_param('si', $new, $userId);
  } else {
    back('Skema password di tabel pengguna tidak dikenali.');
  }

  if (!$stmt->execute()) {
    $stmt->close();
    back('Gagal mengganti password.');
  }
  $stmt->close();

  back('Password berhasil diganti.');
}

back('Aksi tidak dikenal.');
