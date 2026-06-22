<?php
// profile.php
session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>false,'httponly'=>true,'samesite'=>'Lax']);
session_start();
if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
  header("Location: index.php?msg=Silakan login dahulu");
  exit;
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) { die("Koneksi database gagal."); }

$userId   = (int)($_SESSION['user_id'] ?? 0);
$seksiId  = (int)$_SESSION['seksi_id'];
$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);
$role     = htmlspecialchars($_SESSION['role'] ?? '-', ENT_QUOTES);

// ambil data seksi
$seksiNama = '-';
if ($stmt = $conn->prepare("SELECT nama FROM seksi WHERE id=?")) {
  $stmt->bind_param('i', $seksiId);
  $stmt->execute();
  $res = $stmt->get_result();
  if ($row = $res->fetch_assoc()) {
    $seksiNama = $row['nama'];
  }
  $stmt->close();
}

// flash
$flash = $_SESSION['flash'] ?? '';
unset($_SESSION['flash']);

// CSRF
if (empty($_SESSION['csrf_token'])) {
  $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf_token'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Profil Pengguna</title>

<!-- Bootstrap 5 -->
<link rel="stylesheet"
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">

<!-- CSS existing (layout/sidebar) -->
<link rel="stylesheet" href="css/dashboard.css?v=16">
<link rel="stylesheet" href="css/profil.css?v=2">

<style>
  body.profile-page {
    background: #eef3ff;
  }
  .profile-header-card {
    background: linear-gradient(120deg, #3150ff 0%, #4b7cff 45%, #a7d3ff 100%);
    color: #ffffff;
    border: none;
    border-radius: 20px;
    box-shadow: 0 16px 35px rgba(15, 23, 42, 0.35);
  }
  .profile-avatar-circle {
    width: 52px;
    height: 52px;
    border-radius: 999px;
    background: rgba(255,255,255,0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 26px;
  }
  .profile-tabs-card {
    border-radius: 20px;
    border: 1px solid #e2e8f0;
    box-shadow: 0 14px 28px rgba(15, 23, 42, 0.12);
    background: #fdfdff;
  }
  .nav-pills.profile-tabs .nav-link {
    border-radius: 999px;
    font-size: 0.9rem;
    font-weight: 500;
    color: #1d4ed8;
  }
  .nav-pills.profile-tabs .nav-link.active {
    background-color: #3150ff;
    color: #ffffff;
    box-shadow: 0 8px 18px rgba(37, 99, 235, 0.35);
  }
  .nav-pills.profile-tabs {
    background: #e5edff;
    padding: 4px;
    border-radius: 999px;
  }
  .profile-pill-wrapper {
    display: flex;
    gap: 4px;
  }
  .form-label {
    font-weight: 500;
    font-size: 0.9rem;
  }
  .btn-primary {
    background-color: #3150ff;
    border-color: #3150ff;
  }
  .btn-primary:hover {
    background-color: #2745d8;
    border-color: #2745d8;
  }
</style>
</head>
<body class="profile-page">

<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <main class="content p-3 p-md-4">
    <div class="container-fluid">

      <!-- HEADER PROFIL -->
      <div class="profile-header-card card mb-4">
        <div class="card-body d-flex align-items-center">
          <div class="profile-avatar-circle flex-shrink-0">
            <?= strtoupper(substr($username ?: 'U', 0, 1)); ?>
          </div>
          <div class="ms-3">
            <h1 class="h4 mb-1">Profil</h1>
            <p class="mb-0 small">
              <strong><?= $username ?></strong>
              · Peran <strong><?= $role ?></strong>
              · Seksi <strong><?= htmlspecialchars($seksiNama, ENT_QUOTES) ?></strong>
            </p>
          </div>
        </div>
      </div>

      <?php if ($flash): ?>
        <div class="alert alert-success shadow-sm border-0 mb-4">
          <?= htmlspecialchars($flash, ENT_QUOTES) ?>
        </div>
      <?php endif; ?>

      <!-- CARD TAB PROFIL -->
      <div class="profile-tabs-card card">
        <div class="card-body">

          <!-- TAB NAV -->
          <ul class="nav nav-pills profile-tabs mb-3" id="profileTab" role="tablist">
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link active w-100 text-center"
                      id="username-tab"
                      data-bs-toggle="tab"
                      data-bs-target="#tab-username"
                      type="button"
                      role="tab"
                      aria-controls="tab-username"
                      aria-selected="true">
                Ubah Username
              </button>
            </li>
            <li class="nav-item flex-fill" role="presentation">
              <button class="nav-link w-100 text-center"
                      id="password-tab"
                      data-bs-toggle="tab"
                      data-bs-target="#tab-password"
                      type="button"
                      role="tab"
                      aria-controls="tab-password"
                      aria-selected="false">
                Ganti Password
              </button>
            </li>
          </ul>

          <!-- TAB CONTENT -->
          <div class="tab-content mt-3" id="profileTabContent">

            <!-- TAB: Ubah Username -->
            <div class="tab-pane fade show active" id="tab-username" role="tabpanel" aria-labelledby="username-tab">
              <form action="profile_update.php" method="POST" autocomplete="off" novalidate>
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="change_username">

                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Username Saat Ini</label>
                    <input type="text" class="form-control" value="<?= $username ?>" readonly>
                    <div class="form-text">Dipakai untuk login.</div>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Username Baru</label>
                    <input type="text" name="new_username" class="form-control"
                           placeholder="Masukkan username baru" required>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Password Saat Ini</label>
                    <div class="input-group">
                      <input type="password" name="current_password" class="form-control"
                             placeholder="Masukkan password untuk konfirmasi" required>
                      <button type="button"
                              class="btn btn-outline-secondary toggle-eye"
                              aria-label="Lihat password">
                        👁
                      </button>
                    </div>
                  </div>

                  <div class="col-12 text-end mt-2">
                    <button type="submit" class="btn btn-primary px-4">
                      💾 Simpan Username
                    </button>
                  </div>
                </div>
              </form>
            </div>

            <!-- TAB: Ganti Password -->
            <div class="tab-pane fade" id="tab-password" role="tabpanel" aria-labelledby="password-tab">
              <form action="profile_update.php" method="POST" autocomplete="off" novalidate>
                <input type="hidden" name="csrf" value="<?= $csrf ?>">
                <input type="hidden" name="action" value="change_password">

                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label">Password Saat Ini</label>
                    <div class="input-group">
                      <input type="password" name="current_password" class="form-control"
                             placeholder="Masukkan password saat ini" required>
                      <button type="button"
                              class="btn btn-outline-secondary toggle-eye"
                              aria-label="Lihat password">
                        👁
                      </button>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Password Baru</label>
                    <div class="input-group">
                      <input type="password" name="new_password" class="form-control"
                             placeholder="Minimal 8 karakter" required>
                      <button type="button"
                              class="btn btn-outline-secondary toggle-eye"
                              aria-label="Lihat password">
                        👁
                      </button>
                    </div>
                  </div>

                  <div class="col-md-6">
                    <label class="form-label">Ulangi Password Baru</label>
                    <div class="input-group">
                      <input type="password" name="confirm_password" class="form-control"
                             placeholder="Ketik ulang password baru" required>
                      <button type="button"
                              class="btn btn-outline-secondary toggle-eye"
                              aria-label="Lihat password">
                        👁
                      </button>
                    </div>
                  </div>

                  <div class="col-12">
                    <small class="text-muted">
                      Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol.
                    </small>
                  </div>

                  <div class="col-12 text-end mt-2">
                    <button type="submit" class="btn btn-outline-primary px-4">
                      🔁 Ganti Password
                    </button>
                  </div>
                </div>
              </form>
            </div>

          </div><!-- end tab-content -->
        </div><!-- end card-body -->
      </div><!-- end profile-tabs-card -->

    </div><!-- end container-fluid -->
  </main>
</div>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Show/Hide password untuk semua tombol .toggle-eye
document.addEventListener('click', function(e){
  const t = e.target.closest('.toggle-eye');
  if (!t) return;
  const input = t.parentElement.querySelector('input');
  if (!input) return;
  const isPw = input.type === 'password';
  input.type = isPw ? 'text' : 'password';
  t.setAttribute('aria-label', isPw ? 'Sembunyikan password' : 'Lihat password');
});
</script>
</body>
</html>
