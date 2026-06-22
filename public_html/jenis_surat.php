<?php
// jenis_surat.php — Master Jenis Surat
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,
    'httponly' => true,
    'samesite' => 'Lax'
]);
session_start();

if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
    header("Location: index.php?msg=Silakan login dahulu");
    exit;
}

require __DIR__ . '/db.php';
if (!$conn instanceof mysqli) {
    die("Koneksi database gagal.");
}

$username = htmlspecialchars($_SESSION['username'] ?? '', ENT_QUOTES);
$isAdmin  = (($_SESSION['role'] ?? '') === 'admin');
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

// ===============================
// MASTER JENIS SURAT
// Hanya ambil jenis surat INTERNAL (misal id 1–24)
// ===============================
$jenisList = [];
// Jika di DB kamu internal memang dibatasi id 1–24,
// maka filter ini otomatis "menghilangkan" jenis eksternal dari tampilan.
if ($rsJenis = $conn->query("SELECT id, kode, nama FROM jenis_surat WHERE id BETWEEN 1 AND 24 ORDER BY id ASC")) {
    while ($r = $rsJenis->fetch_assoc()) {
        $jenisList[] = $r;
    }
}

// hitung total surat per jenis (tanpa duplikat, sesuai RBAC)
$countPerJenis = [];

if ($isAdmin) {
    $sqlCount = "
        SELECT jenis_id, COUNT(*) AS c
        FROM (
            SELECT DISTINCT
                jenis_id,
                nomor_surat,
                kategori,
                tipe,
                tanggal_surat,
                tanggal_masuk,
                tanggal,
                judul,
                perihal,
                keterangan,
                pengirim,
                penerima
            FROM data_arsip
            WHERE jenis_id IS NOT NULL
        ) AS t
        GROUP BY jenis_id
    ";
    $resC = $conn->query($sqlCount);
} else {
    $sqlCount = "
        SELECT jenis_id, COUNT(*) AS c
        FROM (
            SELECT DISTINCT
                jenis_id,
                nomor_surat,
                kategori,
                tipe,
                tanggal_surat,
                tanggal_masuk,
                tanggal,
                judul,
                perihal,
                keterangan,
                pengirim,
                penerima
            FROM data_arsip
            WHERE jenis_id IS NOT NULL
              AND seksi_id = ?
        ) AS t
        GROUP BY jenis_id
    ";
    $stmtC = $conn->prepare($sqlCount);
    $stmtC->bind_param('i', $seksiId);
    $stmtC->execute();
    $resC = $stmtC->get_result();
}

if (!empty($resC)) {
    while ($row = $resC->fetch_assoc()) {
        $jid = (int)($row['jenis_id'] ?? 0);
        if ($jid > 0) {
            $countPerJenis[$jid] = (int)$row['c'];
        }
    }
}

// ========= tanggal cetak (untuk header print) =========
date_default_timezone_set('Asia/Jakarta');

function tanggal_indo(DateTime $dt): string {
    $bulanIndo = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
             'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    $d = (int)$dt->format('j');
    $m = (int)$dt->format('n');
    $y = $dt->format('Y');
    return $d . ' ' . $bulanIndo[$m] . ' ' . $y;
}

$now          = new DateTime('now');
$tanggalCetak = tanggal_indo($now);

function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Master Jenis Surat</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css?v=16">
<style>
  /* GRID CARD JENIS SURAT */
  .cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 1.3rem;
  }

  .card-surat {
    position: relative;
    border-radius: 20px;
    padding: 16px 18px 14px;
    background: #4f46e5;
    color: #ffffff;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 160px;
    box-shadow: 0 14px 30px rgba(15, 23, 42, 0.18);
    overflow: hidden;
  }
  .card-surat::before {
    content: "";
    position: absolute;
    inset: 0;
    background: linear-gradient(
      145deg,
      rgba(15, 23, 42, 0.15),
      rgba(15, 23, 42, 0.55)
    );
    mix-blend-mode: multiply;
    pointer-events: none;
    z-index: 0;
  }
  .card-surat > * {
    position: relative;
    z-index: 1;
  }

  /* warna gradien seperti di ruang_lingkup */
  .card-color-0 { background: linear-gradient(135deg,#22c55e,#16a34a); }
  .card-color-1 { background: linear-gradient(135deg,#a855f7,#7c3aed); }
  .card-color-2 { background: linear-gradient(135deg,#f59e0b,#eab308); }
  .card-color-3 { background: linear-gradient(135deg,#0ea5e9,#3b82f6); }
  .card-color-4 { background: linear-gradient(135deg,#6366f1,#4f46e5); }
  .card-color-5 { background: linear-gradient(135deg,#fb923c,#f97316); }
  .card-color-6 { background: linear-gradient(135deg,#ec4899,#f97316); }
  .card-color-7 { background: linear-gradient(135deg,#8b5cf6,#ec4899); }
  .card-color-8 { background: linear-gradient(135deg,#22c55e,#14b8a6); }
  .card-color-9 { background: linear-gradient(135deg,#f97316,#e11d48); }

  .card-header-jenis {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    margin-bottom: 0.45rem;
  }

  .card-icon {
    width: 46px;
    height: 46px;
    border-radius: 999px;
    background: rgba(255,255,255,0.15);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 0.95rem;
    backdrop-filter: blur(4px);
    flex-shrink: 0;
  }

  .card-title {
    margin: 0 0 2px;
    font-size: 1rem;
    font-weight: 600;
    line-height: 1.3;
    word-break: break-word;
  }

  .card-subtitle {
    margin: 0;
    font-size: 0.8rem;
    line-height: 1.3;
    opacity: 0.95;
    word-break: break-word;
  }

  .card-body-jenis {
    margin-top: 0.35rem;
    font-size: 0.8rem;
    line-height: 1.35;
  }

  .card-footer-jenis {
    margin-top: 0.7rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    font-size: 0.78rem;
    gap: 0.6rem;
    flex-wrap: nowrap;
  }

  /* tombol Lihat Arsip */
  .card-surat .btn-sm {
    padding: 0.55rem 1.15rem;
    font-size: 0.82rem;
    border-radius: 999px;
    background: #ffffff;
    color: #0f172a;
    border: none;
    font-weight: 600;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.22);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 120px;
  }
  .card-surat .btn-sm:hover {
    background: #f9fafb;
    color: #020617;
  }

  /* ICON PRINT DI CARD – dibesarkan */
  .card-surat .btn-print-icon {
    border: none;
    background: rgba(15, 23, 42, 0.08);
    padding: 0;
    width: 40px;
    height: 40px;
    border-radius: 999px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.18);
    cursor: pointer;
    transition: background 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
    color: #0f172a;
    font-size: 1.55rem;
    line-height: 1;
  }
  .card-surat .btn-print-icon:hover {
    background: rgba(15, 23, 42, 0.13);
    transform: translateY(-1px);
    box-shadow: 0 10px 26px rgba(15, 23, 42, 0.25);
  }
  .card-surat .btn-print-icon:active {
    transform: translateY(0);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.18);
  }
</style>

</head>
<body>
<div class="wrapper">
  <?php include __DIR__ . '/includes/sidebar.php'; ?>

  <main class="content">

    <!-- ========== CARD GRID JENIS SURAT ========== -->
    <div class="upload-box mb-3">
      <div class="upload-box-header d-flex justify-content-between align-items-center mb-1">
        <h3 class="mb-0"> Jenis Surat</h3>
      </div>
      <p class="hint mb-3">
        Setiap card mewakili satu jenis surat. Klik <b>Lihat Arsip</b> untuk melihat data surat
        sesuai jenis. Ikon <b>🖨️</b> pada card akan membuka daftar arsip jenis tersebut untuk dicetak.
      </p>

      <div class="cards-grid">
        <?php foreach ($jenisList as $idx => $j):
          $id       = (int)$j['id'];
          $kode     = (string)($j['kode'] ?? '');
          $nama     = (string)($j['nama'] ?? '');
          $total    = $countPerJenis[$id] ?? 0;
          $color    = $idx % 10;
          // Semua jenis yang ditampilkan di sini adalah INTERNAL
          $katJenis = 'Internal';
        ?>
          <article class="card-surat card-color-<?= (int)$color ?>">
            <div>
              <div class="card-header-jenis">
                <div class="card-icon">
                  <?= h($kode !== '' ? $kode : (string)$id) ?>
                </div>
                <div>
                  <h4 class="card-title"><?= h($nama) ?></h4>
                  <p class="card-subtitle">
                    Jenis Surat <?= h($katJenis) ?>
                  </p>
                </div>
              </div>

              <div class="card-body-jenis">
                Total surat: <b><?= (int)$total ?></b>.
              </div>
            </div>

            <div class="card-footer-jenis">
              <button type="button"
                      class="btn-print-icon"
                      onclick="printArsipJenis(<?= (int)$id ?>)"
                      title="Print arsip untuk jenis ini">
                <span>🖨️</span>
              </button>
              <a href="lihat_arsip.php?jenis_id=<?= (int)$id ?>" class="btn btn-primary btn-sm">
                Lihat Arsip
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ========== TABEL MASTER JENIS SURAT ========== -->
    <div class="upload-box">
      <div class="upload-box-header d-flex justify-content-between align-items-center">
        <div>
          <h3 class="mb-0"> Master Jenis Surat</h3>
          <small class="text-muted">
            Tabel ini berisi master jenis surat. Tombol <b>🖨️ Cetak</b> di kanan akan mencetak tabel ini saja.
          </small>
        </div>
        <button type="button"
                class="btn btn-sm btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-1"
                onclick="printJenisList()"
                title="Cetak master jenis surat">
          <span>🖨️</span><span>Cetak</span>
        </button>
      </div>

      <div id="print-jenis" class="table-responsive mt-3">
        <table class="table table-sm table-striped table-hover align-middle mb-0 print-table">
          <colgroup>
            <col style="width:6%;">
            <col style="width:12%;">
            <col>
            <col style="width:14%;">
            <col style="width:16%;">
          </colgroup>
          <thead class="table-primary">
            <tr>
              <th>No</th>
              <th>Kode</th>
              <th>Nama Jenis Surat</th>
              <th>Kategori</th>
              <th>Jumlah Surat</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($jenisList)): $no = 1; ?>
              <?php foreach ($jenisList as $j):
                $id    = (int)$j['id'];
                $kode  = (string)($j['kode'] ?? '');
                $nama  = (string)($j['nama'] ?? '');
                $total = $countPerJenis[$id] ?? 0;
                // Semua yang tampil adalah INTERNAL
                $kat   = 'Internal';
              ?>
                <tr>
                  <td><?= $no++ ?></td>
                  <td><?= h($kode) ?></td>
                  <td><?= h($nama) ?></td>
                  <td><?= h($kat) ?></td>
                  <td><?= (int)$total ?></td>
                </tr>
              <?php endforeach; ?>
            <?php else: ?>
              <tr>
                <td colspan="5" class="text-center text-muted">Belum ada master jenis surat.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<script>
// CETAK TABEL MASTER JENIS SURAT (kop seperti template lain, tanpa grid; tanggal 1 baris)
function printJenisList() {
  const content = document.getElementById('print-jenis');
  if (!content) return;

  const win = window.open('', '_blank');
  win.document.write('<html><head><title>Daftar Master Jenis Surat</title>');
  win.document.write('<meta charset="UTF-8">');
  win.document.write('<style>');
  win.document.write('body{font-family:"Times New Roman",serif;font-size:11pt;margin:2cm;}');

  // kop tanpa border grid (hanya garis bawah)
  win.document.write('.kop-table{width:100%;border-collapse:collapse;}');
  win.document.write('.kop-table td{border:none;padding:0;}');

  // styling khusus untuk tabel data (master jenis)
  win.document.write('table.print-table{width:100%;border-collapse:collapse;font-size:11pt;margin-top:14px;}');
  win.document.write('table.print-table th,table.print-table td{border:1px solid #000;padding:4px 6px;}');
  win.document.write('table.print-table th{text-align:center;font-weight:bold;background:#eef2ff;}');
  win.document.write('table.print-table td:nth-child(1),table.print-table td:nth-child(2),table.print-table td:nth-child(4),table.print-table td:nth-child(5){text-align:center;}');
  win.document.write('table.print-table td:nth-child(3){text-align:left;}');
  win.document.write('</style>');
  win.document.write('</head><body>');

  // KOP SURAT + TANGGAL + JUDUL
  win.document.write(`
    <table class="kop-table">
      <tr>
        <td style="width:80px;text-align:center;vertical-align:middle;">
          <img src="https://upload.wikimedia.org/wikipedia/commons/b/b2/Lambang_Kabupaten_Sumedang.png"
               alt="Lambang Kabupaten Sumedang"
               style="width:70px;height:auto;">
        </td>
        <td style="text-align:center;font-family:'Times New Roman',serif;">
          <div style="font-size:14pt;">PEMERINTAH DAERAH KABUPATEN SUMEDANG</div>
          <div style="font-size:16pt;font-weight:bold;">KECAMATAN TANJUNGSARI</div>
          <div style="font-size:10pt;margin-top:3px;">
            Alamat : Jalan Alun-Alun Timur No.2, Tanjungsari, No. Telp (022) 7911002 Kabupaten<br>
            Sumedang, Jawa Barat , 45362, No.Tlp: ,<br>
            Website : tanjungsarikec.sumedangkab.go.id &nbsp;
            E-mail : kecamatantanjungsari2@gmail.com
          </div>
        </td>
      </tr>
    </table>

    <div style="border-bottom:3px solid #000;margin-top:4px;margin-bottom:1px;"></div>
    <div style="border-bottom:1px solid #000;margin-bottom:14px;"></div>

    <div style="text-align:right;font-size:12pt;margin-bottom:12px;white-space:nowrap;">
      Sumedang, <?= h($tanggalCetak) ?>
    </div>

    <div style="text-align:center;margin-bottom:4px;font-weight:bold;text-decoration:underline;font-size:14pt;">
      DAFTAR MASTER JENIS SURAT
    </div>
    <div style="text-align:center;margin-bottom:16px;font-size:11pt;">
      Sistem Manajemen Arsip Digital Kecamatan Tanjungsari
    </div>
  `);

  // sisipkan tabel master (sudah punya class print-table)
  win.document.write(content.innerHTML);
  win.document.write('</body></html>');
  win.document.close();
  win.focus();
  win.print();
}

// CETAK DAFTAR ARSIP PER JENIS (pakai file cetak_arsip.php yang sudah ber-template)
function printArsipJenis(jenisId) {
  const url = 'cetak_arsip.php?jenis_id=' + encodeURIComponent(jenisId);
  window.open(url, '_blank');
}
</script>
</body>
</html>
