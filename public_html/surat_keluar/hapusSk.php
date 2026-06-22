<?php
// surat_keluar/hapusSk.php — hapus semua surat_keluar untuk 1 nomor_surat
declare(strict_types=1);
session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403); die('❌ Hanya admin.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405); die('Method tidak diizinkan.');
}
if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400); die('❌ CSRF tidak valid.');
}

$id      = (int)($_POST['id'] ?? 0);
$noSurat = trim((string)($_POST['nomor_surat'] ?? ''));

if ($id <= 0 && $noSurat === '') {
    http_response_code(400); die('ID / nomor surat tidak valid.');
}

require __DIR__ . '/../db.php';
if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

$sql = "SELECT id FROM data_arsip
        WHERE kategori='surat_keluar'
          AND (id=? OR nomor_surat=?)";
$st = $conn->prepare($sql);
$st->bind_param('is', $id, $noSurat);
$st->execute();
$res = $st->get_result();

$ids = [];
while ($r = $res->fetch_assoc()) {
    $ids[] = (int)$r['id'];
}
$st->close();

if (!$ids) {
    header('Location: DataSuratKeluar.php?deleted=0');
    exit;
}

$del = $conn->prepare("DELETE FROM data_arsip WHERE id=? AND kategori='surat_keluar'");
foreach ($ids as $did) {
    $del->bind_param('i', $did);
    $del->execute();
}
$del->close();

header('Location: DataSuratKeluar.php?deleted=1');
exit;
