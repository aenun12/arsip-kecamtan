<?php
// surat_masuk/hapusSm.php — hapus semua data_arsip + laporan_surat_masuk untuk 1 nomor_surat
declare(strict_types=1);
session_start();

require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';

if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

requirePermission(
    $conn,
    'hapus_surat_masuk'
);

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
$seksiUser =
    (int)$_SESSION['seksi_id'];

$isGlobal =
    hasPermission(
        $conn,
        'view_arsip_all'
    );

if (!$isGlobal) {

    $check = $conn->prepare("
        SELECT COUNT(*) total
        FROM data_arsip
        WHERE kategori='surat_masuk'
        AND (id=? OR nomor_surat=?)
        AND seksi_id <> ?
    ");

    $check->bind_param(
        'isi',
        $id,
        $noSurat,
        $seksiUser
    );

    $check->execute();

    $total =
        $check
        ->get_result()
        ->fetch_assoc()['total'];

    $check->close();

    if ($total > 0) {

        http_response_code(403);
        exit('Akses ditolak');
    }
}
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
