<?php
// surat_keluar/editSk.php
declare(strict_types=1);
session_start();

if (($_SESSION['role'] ?? '') !== 'admin') {
    http_response_code(403); die('❌ Hanya admin.');
}
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

require __DIR__ . '/../db.php';
if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
if ($id <= 0) { http_response_code(400); die('ID tidak valid.'); }

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $sql = "SELECT id, nomor_surat, judul, perihal, pembuat, penerima, tanggal, link
            FROM data_arsip
            WHERE id=? AND kategori='surat_keluar' LIMIT 1";
    $st = $conn->prepare($sql);
    $st->bind_param('i', $id);
    $st->execute();
    $row = $st->get_result()->fetch_assoc();
    $st->close();
    if (!$row) { http_response_code(404); die('Data tidak ditemukan.'); }
    ?>
    <!DOCTYPE html>
    <html lang="id">
    <head>
      <meta charset="UTF-8">
      <title>Edit Surat Keluar</title>
      <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    </head>
    <body class="bg-light">
    <div class="container py-4">
      <h3 class="mb-3">✏️ Edit Surat Keluar</h3>
      <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES) ?>">
        <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
        <div class="row g-3">
          <div class="col-md-6">
            <label class="form-label">Nomor Surat</label>
            <input type="text" name="nomor_surat" class="form-control" value="<?= htmlspecialchars($row['nomor_surat'], ENT_QUOTES) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Tanggal Surat</label>
            <input type="date" name="tanggal" class="form-control" value="<?= htmlspecialchars(substr((string)$row['tanggal'],0,10), ENT_QUOTES) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Judul</label>
            <input type="text" name="judul" class="form-control" value="<?= htmlspecialchars($row['judul'], ENT_QUOTES) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Perihal</label>
            <input type="text" name="perihal" class="form-control" value="<?= htmlspecialchars($row['perihal'], ENT_QUOTES) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Pengirim</label>
            <input type="text" name="pembuat" class="form-control" value="<?= htmlspecialchars($row['pembuat'], ENT_QUOTES) ?>">
          </div>
          <div class="col-md-6">
            <label class="form-label">Tujuan</label>
            <input type="text" name="penerima" class="form-control" value="<?= htmlspecialchars($row['penerima'], ENT_QUOTES) ?>">
          </div>
          <div class="col-12">
            <label class="form-label">Link</label>
            <input type="url" name="link" class="form-control" value="<?= htmlspecialchars($row['link'], ENT_QUOTES) ?>">
          </div>
        </div>
        <div class="mt-4 d-flex gap-2">
          <a href="DataSuratKeluar.php" class="btn btn-outline-secondary">Kembali</a>
          <button type="submit" class="btn btn-primary">Simpan</button>
        </div>
      </form>
    </div>
    </body></html>
    <?php
    exit;
}

// POST simpan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400); die('❌ CSRF tidak valid.');
    }

    $id          = (int)($_POST['id'] ?? 0);
    $nomor_surat = trim((string)($_POST['nomor_surat'] ?? ''));
    $judul       = trim((string)($_POST['judul'] ?? ''));
    $perihal     = trim((string)($_POST['perihal'] ?? ''));
    $pembuat     = trim((string)($_POST['pembuat'] ?? ''));
    $penerima    = trim((string)($_POST['penerima'] ?? ''));
    $tanggal     = trim((string)($_POST['tanggal'] ?? ''));
    $link        = trim((string)($_POST['link'] ?? ''));

    $sql = "UPDATE data_arsip
            SET nomor_surat=?, judul=?, perihal=?, pembuat=?, penerima=?, tanggal=?, link=?
            WHERE id=? AND kategori='surat_keluar'";
    $st = $conn->prepare($sql);
    $st->bind_param('sssssssi', $nomor_surat, $judul, $perihal, $pembuat, $penerima, $tanggal, $link, $id);
    if (!$st->execute()) {
        die('Gagal update arsip: ' . $st->error);
    }
    $st->close();

    header('Location: DataSuratKeluar.php?updated=1');
    exit;
}
