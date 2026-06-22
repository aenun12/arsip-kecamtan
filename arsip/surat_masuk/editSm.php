<?php
// editSm.php — edit Surat Masuk (kategori='surat_masuk')
declare(strict_types=1);
session_start();

// Wajib admin
require __DIR__ . '/../db.php';
require __DIR__ . '/../rbac.php';

requirePermission(
    $conn,
    'edit_surat_masuk'
);

$seksiId =
    (int)($_SESSION['seksi_id'] ?? 0);

$isGlobal =
    hasPermission(
        $conn,
        'view_arsip_all'
    );


// CSRF
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf'];

// Koneksi
if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

$id = (int)(
    $_GET['id']
    ?? $_POST['id']
    ?? 0
);
if ($id <= 0) { http_response_code(400); die('ID tidak valid.'); }

// GET: ambil data untuk form
if ($_SERVER['REQUEST_METHOD'] === 'GET') {

    $sql = "
        SELECT
            a.id,
            a.nomor_surat,
            a.judul,
            a.perihal,
            a.penerima,
            a.pembuat,
            a.tanggal,
            a.link,
            m.tanggal_masuk_surat,
            m.keterangan
        FROM data_arsip a
        LEFT JOIN laporan_surat_masuk m
            ON a.id = m.data_arsip_id
        WHERE a.id = ?
        AND a.kategori = 'surat_masuk'
        LIMIT 1
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die('Query error: ' . $conn->error);
    }

    $stmt->bind_param('i', $id);
    $stmt->execute();

    $row = $stmt->get_result()->fetch_assoc();

    $stmt->close();

    if (!$row) {
        http_response_code(404);
        exit('Data tidak ditemukan');
    }

    if (!$isGlobal) {

        $cek = $conn->prepare("
            SELECT seksi_id
            FROM data_arsip
            WHERE id = ?
        ");

        $cek->bind_param('i', $id);
        $cek->execute();

        $rowSeksi =
            $cek->get_result()->fetch_assoc();

        $cek->close();

        if (
            !$rowSeksi ||
            (int)$rowSeksi['seksi_id'] !== $seksiId
        ) {
            http_response_code(403);
            exit('Akses ditolak');
        }
    }


    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
    http_response_code(400); die('❌ CSRF tidak valid.');
  }
  $id = (int)($_POST['id'] ?? 0);
  if ($id <= 0) { http_response_code(400); die('ID tidak valid.'); }

  $nomor_surat = trim((string)($_POST['nomor_surat'] ?? ''));
  $judul       = trim((string)($_POST['judul'] ?? ''));
  $perihal     = trim((string)($_POST['perihal'] ?? ''));
  $pembuat     = trim((string)($_POST['pembuat'] ?? ''));
  $penerima = trim((string)($_POST['penerima'] ?? ''));

    if (!$isGlobal) {

    $cek = $conn->prepare("
        SELECT seksi_id
        FROM data_arsip
        WHERE id = ?
    ");

    $cek->bind_param('i', $id);
    $cek->execute();

    $rowSeksi =
        $cek->get_result()->fetch_assoc();

    $cek->close();

    if (
        !$rowSeksi ||
        (int)$rowSeksi['seksi_id'] !== $seksiId
    ) {
        http_response_code(403);
        exit('Akses ditolak');
    }
}
  $tanggal     = trim((string)($_POST['tanggal'] ?? ''));
  $link        = trim((string)($_POST['link'] ?? ''));
  $tglMasuk    = trim((string)($_POST['tanggal_masuk_surat'] ?? ''));
  $keterangan  = trim((string)($_POST['keterangan'] ?? ''));

  // Update data_arsip
  $sqlA = "UPDATE data_arsip
           SET nomor_surat=?, judul=?, perihal=?, pembuat=?, penerima=?, tanggal=?, link=?
           WHERE id=? AND kategori='surat_masuk'";
  $stmtA = $conn->prepare($sqlA);
  if (!$stmtA) { die('Query error: ' . $conn->error); }
  $stmtA->bind_param('sssssssi', $nomor_surat, $judul, $perihal, $pembuat, $penerima, $tanggal, $link, $id);
  if (!$stmtA->execute()) { die('Gagal update arsip: ' . $stmtA->error); }
  $stmtA->close();

  // Upsert laporan_surat_masuk
  // Coba update dulu
  $sqlU = "UPDATE laporan_surat_masuk SET tanggal_masuk_surat=?, keterangan=? WHERE data_arsip_id=?";
  $stmtU = $conn->prepare($sqlU);
  if (!$stmtU) { die('Query error: ' . $conn->error); }
  $stmtU->bind_param('ssi', $tglMasuk, $keterangan, $id);
  $stmtU->execute();
  if ($stmtU->affected_rows === 0) {
    // Belum ada, insert
    $stmtU->close();
    $sqlI = "INSERT INTO laporan_surat_masuk (data_arsip_id, tanggal_masuk_surat, keterangan)
             VALUES (?, ?, ?)";
    $stmtI = $conn->prepare($sqlI);
    if (!$stmtI) { die('Query error: ' . $conn->error); }
    $stmtI->bind_param('iss', $id, $tglMasuk, $keterangan);
    if (!$stmtI->execute()) { die('Gagal simpan laporan: ' . $stmtI->error); }
    $stmtI->close();
  } else {
    $stmtU->close();
  }

  header('Location: DataSuratMasuk.php?updated=1');
  exit;
}
