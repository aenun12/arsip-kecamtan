<?php
// reset_data.php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

// hanya admin
$isAdmin = (($_SESSION['role'] ?? '') === 'admin');
if (empty($_SESSION['login']) || !$isAdmin) {
    header("Location: dashboard.php?msg=Akses%20ditolak");
    exit;
}

// ---- helper: cek apakah tabel ada ----
function tableExists(mysqli $db, string $name): bool
{
    $nameEsc = $db->real_escape_string($name);
    $res = $db->query("SHOW TABLES LIKE '{$nameEsc}'");
    if (!$res) {
        return false;
    }
    $exists = $res->num_rows > 0;
    $res->free();
    return $exists;
}

// catat audit setelah reset
function log_audit(mysqli $db, int $userId, string $aksi, string $objek, ?int $objekId, ?string $ket): void
{
    $db->query("CREATE TABLE IF NOT EXISTS audit_log (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        aksi VARCHAR(50) NOT NULL,
        objek VARCHAR(50) NOT NULL,
        objek_id INT DEFAULT NULL,
        keterangan TEXT DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB");

    $stmt = $db->prepare(
        "INSERT INTO audit_log(user_id,aksi,objek,objek_id,keterangan) VALUES (?,?,?,?,?)"
    );
    $stmt->bind_param('issis', $userId, $aksi, $objek, $objekId, $ket);
    $stmt->execute();
    $stmt->close();
}

$userId = (int)($_SESSION['user_id'] ?? 0);

// urutan tabel yang dikosongkan
$tables = [
    'agenda_keluar',
    'agenda_masuk',
    'laporan_surat_keluar',
    'laporan_surat_masuk',
    'uploads',
    'data_arsip',
    'nomor_counter',
    'audit_log' // kosongkan juga log lama
];

$skipped = []; // tabel yang tidak ada tapi di-list

$conn->begin_transaction();
try {
    $conn->query("SET FOREIGN_KEY_CHECKS=0");

    foreach ($tables as $t) {
        // skip kalau tabel tidak ada
        if (!tableExists($conn, $t)) {
            $skipped[] = $t;
            continue;
        }

        // TRUNCATE lebih cepat; fallback DELETE jika privilege tak cukup
        try {
            $conn->query("TRUNCATE TABLE `{$t}`");
        } catch (Throwable $e) {
            // jika TRUNCATE gagal (misal tidak punya privilege), pakai DELETE + reset AUTO_INCREMENT
            $conn->query("DELETE FROM `{$t}`");
            $conn->query("ALTER TABLE `{$t}` AUTO_INCREMENT=1");
        }
    }

    $conn->query("SET FOREIGN_KEY_CHECKS=1");
    $conn->commit();

    // tulis catatan setelah reset (tabel audit_log akan dibuat lagi di sini jika tadi belum ada)
    log_audit(
        $conn,
        $userId,
        'reset',
        'arsip',
        null,
        'Reset seluruh data arsip, laporan, agenda, nomor_counter, audit'
    );

    $extra = '';
    if (!empty($skipped)) {
        // info saja, tidak dianggap error
        $extra = ' (tabel berikut tidak ditemukan dan dilewati: ' . implode(', ', $skipped) . ')';
    }

    $_SESSION['uploadMessage'] = "✅ Semua data berhasil direset.$extra";

} catch (Throwable $e) {
    $conn->rollback();
    $conn->query("SET FOREIGN_KEY_CHECKS=1");
    $_SESSION['uploadMessage'] = "❌ Gagal reset: " . $e->getMessage();
}

header("Location: dashboard.php");
exit;
