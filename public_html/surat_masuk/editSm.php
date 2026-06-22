<?php
// editSm.php — edit Surat Masuk (kategori='surat_masuk')
declare(strict_types=1);
session_start();

// Wajib admin
if (($_SESSION['role'] ?? '') !== 'admin') {
  http_response_code(403); die('❌ Hanya admin.');
}

// CSRF
if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
$csrf = $_SESSION['csrf'];

// Koneksi
require __DIR__ . '/../db.php'; // pastikan hasilkan $conn (mysqli)
if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) { http_response_code(400); die('ID tidak valid.'); }

// GET: ambil data untuk form
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
  $sql = "SELECT a.id, a.nomor_surat, a.judul, a.perihal, a.penerima, a.pembuat, a.tanggal, a.link,
                 m.tanggal_masuk_surat, m.keterangan
          FROM data_arsip a
          LEFT JOIN laporan_surat_masuk m ON a.id = m.data_arsip_id
          WHERE a.id = ? AND a.kategori = 'surat_masuk'
          LIMIT 1";
  $stmt = $conn->prepare($sql);
  if (!$stmt) { die('Query error: ' . $conn->error); }
  $stmt->bind_param('i', $id);
  $stmt->execute();
  $res = $stmt->get_result();
  $row = $res->fetch_assoc();
  $stmt->close();
  if (!$row) { http_response_code(404); die('Data tidak ditemukan.'); }
  ?>
  <!DOCTYPE html>
  <html lang="id">
  <head><meta charset="UTF-8"><title>Edit Surat Masuk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
  </head>
  <body class="bg-light">
  <div class="container py-4">
    <h3 class="mb-3">✏️ Edit Surat Masuk</h3>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
      <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Nomor Surat</label>
          <input type="text" name="nomor_surat" class="form-control" value="<?= htmlspecialchars($row['nomor_surat'] ?? '', ENT_QUOTES) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Tanggal Surat</label>
          <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars(substr((string)$row['tanggal'],0,10), ENT_QUOTES) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Judul</label>
          <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($row['judul'] ?? '', ENT_QUOTES) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Perihal</label>
          <input type="text" name="perihal" class="form-control" value="<?= htmlspecialchars($row['perihal'] ?? '', ENT_QUOTES) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Pengirim (pembuat)</label>
          <input type="text" name="pembuat" class="form-control" value="<?= htmlspecialchars($row['pembuat'] ?? '', ENT_QUOTES) ?>">
        </div>
        <!-- ganti label dan name agar jelas -->
<label class="form-label">Disposisi</label>
<input type="text" name="disposisi" class="form-control"
       value="<?= htmlspecialchars($row['penerima'] ?? '', ENT_QUOTES) ?>" required>

        </div>
        <div class="col-md-6">
          <label class="form-label">Tanggal Masuk Surat (Laporan)</label>
          <input type="date" name="tanggal_masuk_surat" class="form-control" value="<?= htmlspecialchars(substr((string)$row['tanggal_masuk_surat'],0,10), ENT_QUOTES) ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Keterangan (Laporan)</label>
          <input type="text" name="keterangan" class="form-control" value="<?= htmlspecialchars($row['keterangan'] ?? '', ENT_QUOTES) ?>">
        </div>
        <div class="col-12">
          <label class="form-label">Link</label>
          <input type="url" name="link" class="form-control" value="<?= htmlspecialchars($row['link'] ?? '', ENT_QUOTES) ?>">
        </div>
      </div>
      <div class="mt-4 d-flex gap-2">
        <a href="DataSuratMasuk.php" class="btn btn-outline-secondary">Kembali</a>
        <button type="submit" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
  </body></html>
  <?php
  exit;
}

// POST: update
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
  $penerima    = trim((string)($_POST['penerima'] ?? ''));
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
