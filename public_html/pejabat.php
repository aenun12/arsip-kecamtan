<?php
// pejabat.php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime'=>0,
    'path'=>'/',
    'secure'=>false,
    'httponly'=>true,
    'samesite'=>'Lax'
]);
session_start();

if (empty($_SESSION['login'])) {
    header('Location: index.php?msg=Silakan+login');
    exit;
}

require __DIR__ . "/db.php";
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

$role     = $_SESSION['role'] ?? '';
$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);
$isAdmin  = ($role === 'admin');

if ($role !== 'admin' && $role !== 'petugas') {
    http_response_code(403);
    die("❌ Anda tidak punya hak akses untuk halaman ini.");
}

// CSRF
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

$error = '';
$flash = [
    'added'   => isset($_GET['added'])   ? 1 : 0,
    'updated' => isset($_GET['updated']) ? 1 : 0,
    'deleted' => isset($_GET['deleted']) ? 1 : 0,
];

// Tambah data (admin dan petugas boleh)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah'])) {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('❌ CSRF token tidak valid.');
    }
    $nama    = trim((string)($_POST['nama'] ?? ''));
    $jabatan = trim((string)($_POST['jabatan'] ?? ''));
    if ($nama !== '' && $jabatan !== '') {
        $stmt = $conn->prepare("INSERT INTO pejabat (nama, jabatan) VALUES (?, ?)");
        if (!$stmt) {
            $error = "Gagal menyiapkan query: " . $conn->error;
        } else {
            $stmt->bind_param("ss", $nama, $jabatan);
            if ($stmt->execute()) {
                header("Location: pejabat.php?added=1"); exit;
            } else {
                $error = "Gagal menambahkan data: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "Nama dan Jabatan harus diisi.";
    }
}

// Edit data (HANYA admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update'])) {
    if ($role !== 'admin') {
        http_response_code(403);
        die("❌ Hanya admin yang boleh mengedit.");
    }
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('❌ CSRF token tidak valid.');
    }
    $id      = (int)($_POST['id'] ?? 0);
    $nama    = trim((string)($_POST['nama'] ?? ''));
    $jabatan = trim((string)($_POST['jabatan'] ?? ''));
    if ($id > 0 && $nama !== '' && $jabatan !== '') {
        $stmt = $conn->prepare("UPDATE pejabat SET nama = ?, jabatan = ? WHERE id = ?");
        if (!$stmt) {
            $error = "Gagal menyiapkan query: " . $conn->error;
        } else {
            $stmt->bind_param("ssi", $nama, $jabatan, $id);
            if ($stmt->execute()) {
                header("Location: pejabat.php?updated=1"); exit;
            } else {
                $error = "Gagal memperbarui data: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "Data tidak lengkap.";
    }
}

// Hapus data (HANYA admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete'])) {
    if ($role !== 'admin') {
        http_response_code(403);
        die("❌ Hanya admin yang boleh menghapus.");
    }
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(400);
        die('❌ CSRF token tidak valid.');
    }
    $id = (int)($_POST['id'] ?? 0);
    if ($id > 0) {
        $stmt = $conn->prepare("DELETE FROM pejabat WHERE id = ?");
        if (!$stmt) {
            $error = "Gagal menyiapkan query: " . $conn->error;
        } else {
            $stmt->bind_param("i", $id);
            if ($stmt->execute()) {
                header("Location: pejabat.php?deleted=1"); exit;
            } else {
                $error = "Gagal menghapus data: " . $stmt->error;
            }
            $stmt->close();
        }
    } else {
        $error = "ID tidak valid.";
    }
}

// Ambil data
$list = [];
$stmtList = $conn->prepare("SELECT id, nama, jabatan FROM pejabat ORDER BY id ASC");
if ($stmtList && $stmtList->execute()) {
    $res = $stmtList->get_result();
    while ($row = $res->fetch_assoc()) { $list[] = $row; }
    $stmtList->close();
} else {
    die("Query error: " . $conn->error);
}

function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Data Pejabat</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- Bootstrap dulu, lalu CSS dashboard -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="css/dashboard.css?v=16">

    <style>
      /* Tombol print (ikon besar, tapi sekarang jadi <a>, bukan button) */
      .btn-icon-print {
        border: none;
        background: rgba(15, 23, 42, 0.06);
        width: 42px;
        height: 42px;
        border-radius: 999px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.55rem;
        line-height: 1;
        cursor: pointer;
        transition: background 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
        box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18);
        color: #0f172a;
        text-decoration: none;
      }
      .btn-icon-print:hover {
        background: rgba(15, 23, 42, 0.12);
        transform: translateY(-1px);
        box-shadow: 0 10px 26px rgba(15, 23, 42, 0.25);
      }
      .btn-icon-print:active {
        transform: translateY(0);
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
      }

      /* Kalau tetap ada yang print langsung dari halaman ini */
      @media print {
        form,
        .alert,
        th.col-aksi,
        td.col-aksi,
        .sidebar,
        .welcome,
        .menu-title,
        a,
        .btn,
        .btn-icon-print {
          display:none !important;
        }
        h2 { margin-bottom: 10px; }
        body { background:#fff !important; }
        .content { padding:0 !important; margin-left:0 !important; }
      }
    </style>

</head>
<body>
<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <!-- AREA KANAN -->
  <main class="content">
    <!-- Card utama -->
    <div class="upload-box">
      <div class="upload-box-header d-flex justify-content-between align-items-center">
        <h3 class="mb-0"> Data Pejabat</h3>
        <!-- buka halaman cetak_pejabat.php di tab baru -->
        <a href="cetak_pejabat.php"
           target="_blank"
           class="btn-icon-print"
           title="Cetak daftar pejabat">
          🖨️
        </a>
      </div>

      <!-- Flash message -->
      <?php if ($flash['added'] === 1): ?>
          <div class="alert alert-success alert-dismissible fade show mt-3">
              ✅ Data berhasil ditambahkan.
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
      <?php endif; ?>
      <?php if ($flash['updated'] === 1): ?>
          <div class="alert alert-success alert-dismissible fade show mt-3">
              ✅ Data berhasil diperbarui.
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
      <?php endif; ?>
      <?php if ($flash['deleted'] === 1): ?>
          <div class="alert alert-success alert-dismissible fade show mt-3">
              ✅ Data berhasil dihapus.
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
      <?php endif; ?>
      <?php if ($error !== ''): ?>
          <div class="alert alert-danger alert-dismissible fade show mt-3">
              ❌ <?= h($error) ?>
              <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
          </div>
      <?php endif; ?>

      <!-- Form Tambah -->
      <form method="POST" class="mt-3 mb-3">
          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
          <div class="row g-2 align-items-center">
              <div class="col-md-5">
                  <input type="text" name="nama" class="form-control" placeholder="Nama Pejabat" required>
              </div>
              <div class="col-md-5">
                  <input type="text" name="jabatan" class="form-control" placeholder="Jabatan" required>
              </div>
              <div class="col-md-2 d-flex justify-content-end">
                  <button type="submit" name="tambah" class="btn btn-primary w-100">
                    Tambah
                  </button>
              </div>
          </div>
      </form>

      <!-- Tabel Pejabat -->
      <div id="print-area">
        <table class="table table-striped table-hover table-bordered align-middle mb-0">
          <thead class="table-primary">
              <tr>
                  <th style="width:6%;">ID</th>
                  <th>Nama</th>
                  <th>Jabatan</th>
                  <?php if ($role === 'admin'): ?>
                      <th class="col-aksi" style="width:16%;">Aksi</th>
                  <?php endif; ?>
              </tr>
          </thead>
          <tbody>
              <?php if (count($list) > 0): ?>
                  <?php foreach ($list as $row): ?>
                      <tr>
                          <td><?= (int)$row['id'] ?></td>
                          <td><?= h($row['nama']) ?></td>
                          <td><?= h($row['jabatan']) ?></td>
                          <?php if ($role === 'admin'): ?>
                          <td class="col-aksi">
                              <div class="d-flex gap-1">
                                  <button
                                    type="button"
                                    class="btn btn-sm btn-warning flex-fill"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalEdit"
                                    data-id="<?= (int)$row['id'] ?>"
                                    data-nama="<?= h($row['nama']) ?>"
                                    data-jabatan="<?= h($row['jabatan']) ?>"
                                  >Edit</button>

                                  <form method="POST" class="flex-fill"
                                        onsubmit="return confirm('Hapus pejabat ini?');">
                                    <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-sm btn-danger w-100">
                                      Hapus
                                    </button>
                                  </form>
                              </div>
                          </td>
                          <?php endif; ?>
                      </tr>
                  <?php endforeach; ?>
              <?php else: ?>
                  <tr>
                    <td colspan="<?= $role === 'admin' ? 4 : 3 ?>" class="text-center text-muted">
                      Tidak ada data pejabat
                    </td>
                  </tr>
              <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div> <!-- /.upload-box -->
  </main>
</div>

<?php if ($role === 'admin'): ?>
<!-- Modal Edit (hanya admin) -->
<div class="modal fade" id="modalEdit" tabindex="-1" aria-labelledby="modalEditLabel" aria-hidden="true">
  <div class="modal-dialog">
    <form method="POST" class="modal-content">
      <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
      <input type="hidden" name="id" id="edit-id">
      <div class="modal-header">
        <h5 class="modal-title" id="modalEditLabel">Edit Pejabat</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
      </div>
      <div class="modal-body">
          <div class="mb-3">
              <label class="form-label">Nama</label>
              <input type="text" class="form-control" name="nama" id="edit-nama" required>
          </div>
          <div class="mb-3">
              <label class="form-label">Jabatan</label>
              <input type="text" class="form-control" name="jabatan" id="edit-jabatan" required>
          </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
        <button type="submit" name="update" class="btn btn-primary">Simpan</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<?php if ($role === 'admin'): ?>
<script>
document.getElementById('modalEdit')?.addEventListener('show.bs.modal', function (event) {
  const button  = event.relatedTarget;
  const id      = button.getAttribute('data-id');
  const nama    = button.getAttribute('data-nama');
  const jabatan = button.getAttribute('data-jabatan');

  document.getElementById('edit-id').value      = id;
  document.getElementById('edit-nama').value    = nama;
  document.getElementById('edit-jabatan').value = jabatan;
});
</script>
<?php endif; ?>
</body>
</html>
