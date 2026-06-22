<?php
// lihatpsw.php — Daftar akun per seksi + password asli
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

// ===== CEK LOGIN =====
if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
    header('Location: index.php?msg=Silakan+login');
    exit;
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die('Koneksi database gagal.');
}

// ===== RBAC: HANYA ADMIN =====
$role     = (string)($_SESSION['role'] ?? 'user');
$username = htmlspecialchars((string)($_SESSION['username'] ?? ''), ENT_QUOTES);
$isAdmin  = ($role === 'admin');

if (!$isAdmin) {
    http_response_code(403);
    die('❌ Hanya admin yang boleh melihat halaman ini.');
}

// ===== AMBIL DATA AKUN PER SEKSI =====
// Ambil kolom password (plaintext) untuk ditampilkan,
// dan join ke tabel seksi untuk nama seksi.
$sql = "
    SELECT 
        p.id,
        p.username,
        p.password,
        p.role,
        p.seksi_id,
        s.nama AS nama_seksi
    FROM pengguna AS p
    LEFT JOIN seksi AS s ON p.seksi_id = s.id
    WHERE p.seksi_id IS NOT NULL 
      AND p.seksi_id <> 0
    ORDER BY s.id ASC, p.username ASC
";

$result = $conn->query($sql);
if (!$result) {
    die('Query gagal: ' . $conn->error);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Lihat Password Akun Seksi</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="stylesheet"
          href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container my-4">
    <h1 class="mb-3">Lihat Password Akun per Seksi</h1>

    <p class="text-muted mb-3">
        Login sebagai: <strong><?php echo $username !== '' ? $username : '-'; ?></strong>
        (<?php echo htmlspecialchars($role, ENT_QUOTES); ?>)
    </p>

    <div class="alert alert-danger">
        Halaman ini menampilkan <strong>password asli</strong> dari akun pengguna.
        Pastikan URL ini hanya diketahui admin dan tidak dibagikan ke pihak lain.
    </div>

    <div class="card">
        <div class="card-header">
            Daftar Akun Seksi
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover mb-0">
                    <thead class="table-dark">
                    <tr>
                        <th style="width:60px;">No</th>
                        <th>Nama Seksi</th>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Password</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php
                    $no = 1;
                    if ($result->num_rows > 0):
                        while ($row = $result->fetch_assoc()):
                            $namaSeksi = isset($row['nama_seksi']) && $row['nama_seksi'] !== null
                                ? htmlspecialchars($row['nama_seksi'], ENT_QUOTES)
                                : '-';

                            $userName = htmlspecialchars((string)($row['username'] ?? '-'), ENT_QUOTES);
                            $roleRow  = htmlspecialchars((string)($row['role'] ?? '-'), ENT_QUOTES);

                            // password plaintext (akan terisi kalau profile_update.php sudah meng-update kolom ini)
                            $plainPswRaw = (string)($row['password'] ?? '');
                            $plainPsw    = $plainPswRaw !== ''
                                ? htmlspecialchars($plainPswRaw, ENT_QUOTES)
                                : '-';
                            ?>
                            <tr>
                                <td><?php echo $no++; ?></td>
                                <td><?php echo $namaSeksi; ?></td>
                                <td><?php echo $userName; ?></td>
                                <td><?php echo $roleRow; ?></td>
                                <td><?php echo $plainPsw; ?></td>
                            </tr>
                        <?php
                        endwhile;
                    else:
                        ?>
                        <tr>
                            <td colspan="5" class="text-center text-muted">
                                Belum ada data akun seksi.
                            </td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <a href="dashboard.php" class="btn btn-secondary mt-3">← Kembali ke Dashboard</a>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
