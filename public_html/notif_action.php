<?php
// notif_action.php
declare(strict_types=1);
session_start();

if (empty($_SESSION['login'])) {
  header("Location: index.php?msg=Silakan+login");
  exit;
}

// Hanya admin (camat/sekcam) yang boleh memproses notifikasi
if (($_SESSION['role'] ?? '') !== 'admin') {
  header("Location: dashboard.php#panel-notif");
  exit;
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
  die('Koneksi database gagal.');
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
  header("Location: dashboard.php#panel-notif");
  exit;
}

if (isset($_POST['mark_read'])) {
  // tandai sebagai sudah dibaca
  if ($stmt = $conn->prepare("UPDATE notif_admin SET status='read' WHERE id=? LIMIT 1")) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
  }
} elseif (isset($_POST['mark_done'])) {
  // selesai → hapus notifikasi dari tabel
  if ($stmt = $conn->prepare("DELETE FROM notif_admin WHERE id=? LIMIT 1")) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $stmt->close();
  }
}

header("Location: dashboard.php#panel-notif");
exit;
