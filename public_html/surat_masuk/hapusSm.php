<?php
// surat_masuk/hapusSm.php — hapus semua data_arsip + laporan_surat_masuk untuk 1 nomor_surat
declare(strict_types=1);
session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403);
    die('❌ Hanya admin.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    die('Method tidak diizinkan.');
}

if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400);
    die('❌ CSRF tidak valid.');
}

$id        = (int)($_POST['id'] ?? 0);
$noSurat   = trim((string)($_POST['nomor_surat'] ?? ''));

if ($id <= 0 && $noSurat === '') {
    http_response_code(400);
    die('ID / Nomor surat tidak valid.');
}

require __DIR__ . '/../db.php';
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

// Ambil semua id data_arsip yang harus dihapus
$sql = "SELECT id FROM data_arsip
        WHERE kategori='surat_masuk'
          AND (id=? OR nomor_surat=?)";
$stmt = $conn->prepare($sql);
$stmt->bind_param('is', $id, $noSurat);
$stmt->execute();
$res = $stmt->get_result();

$ids = [];
while ($r = $res->fetch_assoc()) {
    $ids[] = (int)$r['id'];
}
$stmt->close();

if (!$ids) {
    header('Location: DataSuratMasuk.php?deleted=0');
    exit;
}

// Hapus laporan_surat_masuk untuk tiap id
$stmtChild = $conn->prepare("DELETE FROM laporan_surat_masuk WHERE data_arsip_id=?");
foreach ($ids as $did) {
    $stmtChild->bind_param('i', $did);
    $stmtChild->execute();
}
$stmtChild->close();

// Hapus dari data_arsip
$stmtDel = $conn->prepare("DELETE FROM data_arsip WHERE id=? AND kategori='surat_masuk'");
foreach ($ids as $did) {
    $stmtDel->bind_param('i', $did);
    $stmtDel->execute();
}
$stmtDel->close();

header('Location: DataSuratMasuk.php?deleted=1');
exit;
