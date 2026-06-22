<?php
// pengguna.php — Manajemen Pengguna (khusus admin)
declare(strict_types=1);

session_set_cookie_params([
    'lifetime'=>0,
    'path'=>'/',
    'secure'=>false,
    'httponly'=>true,
    'samesite'=>'Lax'
]);
session_start();

require __DIR__ . "/db.php";
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

// wajib login
if (empty($_SESSION['login'])) {
    header("Location: index.php?msg=Silakan+login");
    exit;
}

require __DIR__ . '/rbac.php';

$username = htmlspecialchars(
    $_SESSION['username'] ?? '',
    ENT_QUOTES
);

if (!isSuperAdmin($conn)) {
    http_response_code(403);
    exit('Akses ditolak');
}



// CSRF token
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

// ambil data pengguna (tanpa password)
$stmt = $conn->prepare("
    SELECT
        p.id,
        p.username,
        p.email,
        p.nama,
        p.division,
        r.role_name
    FROM pengguna p
    LEFT JOIN user_role ur
        ON ur.user_id = p.id
    LEFT JOIN roles r
        ON r.role_id = ur.role_id
    ORDER BY p.id ASC
");
$stmt->execute();
$result = $stmt->get_result();

// helper label role
$ROLE_LABEL = [
    'super_admin' => 'Kasubag',
    'admin'       => 'Camat',
    'petugas'     => 'Petugas'
];

$roles = [
    'super_admin' => 'Kasubag',
    'admin'       => 'Camat',
    'petugas'     => 'Petugas'
];

function h(?string $s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES);
}

// status dari role.php
$status = $_GET['status'] ?? '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <title>Manajemen Pengguna</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <link rel="stylesheet" href="css/dashboard.css?v=16">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">

  <style>
    body {
      background:#f5faff;
      font-size:0.95rem;
    }

    .card-header-master {
      background: linear-gradient(135deg,#2563eb,#22c55e);
      border-bottom:0;
      color:#ffffff;
    }
    .card-header-master h4,
    .card-header-master small {
      color:#ffffff;
    }
    .page-header-desc {
      font-size:0.82rem;
      color:#e5e7eb;
    }

    .table-users th,
    .table-users td {
      vertical-align:middle;
      font-size:0.9rem;
    }
  </style>
</head>
<body>
<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <main class="content">
    <div class="container-fluid mt-3 px-3">
      <div class="card shadow-lg rounded-4 border-0 w-100">
        <div class="card-header card-header-master rounded-top-4 py-3">
          <div class="d-flex justify-content-between align-items-center">
            <div>
              <h4 class="mb-0">Manajemen Pengguna</h4>
              <small class="page-header-desc">
                Hanya admin yang dapat mengubah <b>role</b>.
              </small>
            </div>
          </div>
        </div>

        <div class="card-body">

          <?php if ($status === 'ok'): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
              ✅ Role berhasil diperbarui.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php elseif ($status === 'err'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              ❌ Terjadi kesalahan saat memperbarui role.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php elseif ($status === 'csrf'): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
              ❌ Sesi kadaluarsa / CSRF tidak valid. Silakan reload halaman.
              <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
          <?php endif; ?>

          <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered align-middle table-users mb-0">
              <thead class="table-primary">
                <tr>
                  <th style="width:6%;">ID</th>
                  <th>Username</th>
                  <th>Email</th>
                  <th>Nama</th>
                  <th style="width:12%;">Role</th>
                  <th style="width:24%;">Aksi</th>
                </tr>
              </thead>
              <tbody>
            <?php if ($result && $result->num_rows > 0): ?>
                  <?php while ($row = $result->fetch_assoc()): ?>
                    <?php
                      $rid    = (int)$row['id'];
                      $ruser  = (string)$row['username'];
                      $remail = (string)$row['email'];
                      $rnama  = (string)$row['nama'];
                      $rrole = (string)($row['role_name'] ?? '');
                      $label  = $ROLE_LABEL[$rrole] ?? $rrole;
                      $badge = match($rrole) {
    'super_admin' => 'bg-danger',
    'admin'       => 'bg-warning',
    'petugas'     => 'bg-primary',
    default       => 'bg-secondary'
};
                    ?>
                    <tr>
                      <td><?= $rid ?></td>
                      <td><?= h($ruser) ?></td>
                      <td>
                        <?php if ($remail !== ''): ?>
                          <?= h($remail) ?>
                        <?php else: ?>
                          <span class="text-muted fst-italic">belum terisi</span>
                        <?php endif; ?>
                      </td>
                      <td><?= h($rnama) ?></td>
                      <td><span class="badge <?= $badge ?>"><?= h($label) ?></span></td>
                      <td>
                        <form method="post" action="role.php" class="d-flex flex-wrap align-items-center gap-2 mb-0">
                          <div class="mb-3">
    <a href="tambah_pengguna.php"
       class="btn btn-success">
       + Tambah Pengguna
    </a>
</div>
                          <input type="hidden" name="id"   value="<?= $rid ?>">
                          <input type="hidden" name="csrf" value="<?= h($csrf) ?>">
                          <select name="role" class="form-select form-select-sm w-auto" required>

<?php foreach ($roles as $value => $labelRole): ?>
    <option
        value="<?= $value ?>"
        <?= $rrole === $value ? 'selected' : '' ?>
    >
        <?= $labelRole ?>
    </option>
<?php endforeach; ?>

</select>
                          <button type="submit" class="btn btn-sm btn-primary">
                            Simpan
                          </button>
                        </form>
                      </td>
                    </tr>
                  <?php endwhile; ?>
                <?php else: ?>
                  <tr>
                    <td colspan="6" class="text-center text-muted">Belum ada pengguna.</td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>

        </div>
      </div>
    </div>
  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
