<?php
// ruang_lingkup.php — Master Ruang Lingkup: card per ruang + print list tabel + print arsip per ruang lingkup
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false, // set true jika sudah HTTPS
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

// ===== master ruang_lingkup =====
// tabel: ruang_lingkup(id, kode, nama)
$ruangList = [];
if ($rsRl = $conn->query("SELECT id, kode, nama FROM ruang_lingkup ORDER BY kode ASC")) {
    while ($r = $rsRl->fetch_assoc()) {
        $ruangList[] = $r;
    }
}

// ===== hitung total surat per ruang_lingkup (berdasarkan KODE, TANPA duplikat) =====
// data_arsip: kolom ruang_lingkup VARCHAR(3) berisi "000","100",dst.
$countPerKode = [];

if ($isAdmin) {
    // admin melihat semua seksi
    $sqlCountRl = "
        SELECT ruang_lingkup, COUNT(*) AS c
        FROM (
            SELECT DISTINCT
                ruang_lingkup,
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
            WHERE ruang_lingkup <> ''
        ) AS t
        GROUP BY ruang_lingkup
    ";
    $resRl = $conn->query($sqlCountRl);
} else {
    // user biasa: dibatasi seksi_id
    $sqlCountRl = "
        SELECT ruang_lingkup, COUNT(*) AS c
        FROM (
            SELECT DISTINCT
                ruang_lingkup,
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
            WHERE ruang_lingkup <> ''
              AND seksi_id = ?
        ) AS t
        GROUP BY ruang_lingkup
    ";
    $stmtRl = $conn->prepare($sqlCountRl);
    $stmtRl->bind_param('i', $seksiId);
    $stmtRl->execute();
    $resRl = $stmtRl->get_result();
}

if (!empty($resRl)) {
    while ($row = $resRl->fetch_assoc()) {
        $kode = trim((string)($row['ruang_lingkup'] ?? ''));
        if ($kode !== '') {
            $countPerKode[$kode] = (int)$row['c'];
        }
    }
}

/**
 * Label kategori berdasarkan kode 000–900
 */
function kategoriRuangLingkup(string $kode): string {
    $kodeTrim = trim($kode);
    if ($kodeTrim === '') return 'Ruang Lingkup Arsip';

    $num = (int)substr($kodeTrim, 0, 3);

    if ($num >= 0   && $num < 100) return '000 — Umum';
    if ($num >= 100 && $num < 200) return '100 — Pemerintahan';
    if ($num >= 200 && $num < 300) return '200 — Politik';
    if ($num >= 300 && $num < 400) return '300 — Keamanan dan Ketertiban';
    if ($num >= 400 && $num < 500) return '400 — Kesejahteraan Rakyat';
    if ($num >= 500 && $num < 600) return '500 — Perekonomian';
    if ($num >= 600 && $num < 700) return '600 — Pembangunan Daerah';
    if ($num >= 700 && $num < 800) return '700 — Pengawasan';
    if ($num >= 800 && $num < 900) return '800 — Kepegawaian';
    if ($num >= 900)               return '900 — Lain-lain';

    return 'Ruang Lingkup Arsip';
}

// helper biar singkat
function h($s): string {
    return htmlspecialchars((string)$s, ENT_QUOTES);
}

// ========= tanggal cetak (untuk header print master ruang) =========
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
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Master Ruang Lingkup - Card View</title>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="css/dashboard.css?v=16">

<style>
  /* GRID CARD – sama dengan jenis_surat */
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

    <!-- ========== CARD GRID RUANG LINGKUP ========== -->
    <div class="upload-box mb-3">
      <div class="upload-box-header d-flex justify-content-between align-items-center mb-1">
        <h3 class="mb-0"> Ruang Lingkup Arsip</h3>
      </div>
      <p class="hint mb-3">
        Setiap card mewakili satu kode ruang lingkup (misal: <b>300 Keamanan dan Ketertiban</b>).
        Tombol <b>Lihat Arsip</b> untuk melihat data. Ikon <b>🖨️</b> pada card akan membuka
        halaman cetak daftar arsip ruang lingkup tersebut.
      </p>

      <div class="cards-grid">
        <?php foreach ($ruangList as $idx => $r):
          $id    = (int)$r['id'];
          $kode  = (string)($r['kode'] ?? '');
          $nama  = (string)($r['nama'] ?? '');
          $total = $countPerKode[$kode] ?? 0;
          $color = $idx % 10;
          $kat   = kategoriRuangLingkup($kode);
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
                    <?= h($kat) ?>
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
                      onclick="printArsipRuang('<?= h($kode) ?>')"
                      title="Print arsip untuk ruang lingkup ini">
                <span>🖨️</span>
              </button>
              <a href="lihat_arsip_rl.php?kode=<?= urlencode($kode) ?>" class="btn btn-primary btn-sm">
                Lihat Arsip
              </a>
            </div>
          </article>
        <?php endforeach; ?>
      </div>
    </div>

    <!-- ========== TABEL MASTER RUANG LINGKUP ========== -->
    <div class="upload-box">
      <div class="upload-box-header d-flex justify-content_between align-items-center">
        <div>
          <h3 class="mb-0"> Master Ruang Lingkup</h3>
          <small class="text-muted">
            Tabel ini berisi master ruang lingkup (000–900). Tombol <b>🖨️ Cetak</b> di kanan akan mencetak tabel ini saja.
          </small>
        </div>
        <button type="button"
                class="btn btn-sm btn-outline-secondary rounded-pill d-inline-flex align-items-center gap-1"
                onclick="printRuangList()"
                title="Cetak daftar ruang lingkup">
          <span>🖨️</span><span>Cetak</span>
        </button>
      </div>

      <div id="print-ruang" class="table-responsive mt-3">
        <table class="table table-sm table-striped table-hover align-middle mb-0 print-table">
          <colgroup>
            <col style="width:6%;">
            <col style="width:12%;">
            <col>
            <col style="width:20%;">
            <col style="width:18%;">
          </colgroup>
          <thead class="table-primary">
            <tr>
              <th>No</th>
              <th>Kode</th>
              <th>Nama Ruang Lingkup</th>
              <th>Kategori</th>
              <th>Jumlah Surat</th>
            </tr>
          </thead>
          <tbody>
            <?php if (!empty($ruangList)): $no = 1; ?>
              <?php foreach ($ruangList as $r):
                $kode  = (string)($r['kode'] ?? '');
                $nama  = (string)($r['nama'] ?? '');
                $total = $countPerKode[$kode] ?? 0;
                $kat   = kategoriRuangLingkup($kode);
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
                <td colspan="5" class="text-center text-muted">Belum ada master ruang lingkup.</td>
              </tr>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.1/dist/js/bootstrap.bundle.min.js"></script>
<script>
// CETAK MASTER RUANG LINGKUP (pakai template kop kecamatan)
function printRuangList() {
  const content = document.getElementById('print-ruang');
  if (!content) return;

  const win = window.open('', '_blank');
  win.document.write('<html><head><title>Daftar Master Ruang Lingkup</title>');
  win.document.write('<meta charset="UTF-8">');
  win.document.write('<style>');
  win.document.write('body{font-family:"Times New Roman",serif;font-size:11pt;margin:2cm;}');

  // kop tanpa grid (hanya garis bawah)
  win.document.write('.kop-table{width:100%;border-collapse:collapse;}');
  win.document.write('.kop-table td{border:none;padding:0;}');

  // styling tabel master ruang
  win.document.write('table.print-table{width:100%;border-collapse:collapse;font-size:11pt;margin-top:14px;}');
  win.document.write('table.print-table th,table.print-table td{border:1px solid #000;padding:4px 6px;}');
  win.document.write('table.print-table th{text-align:center;font-weight:bold;background:#eef2ff;}');
  win.document.write('table.print-table td:nth-child(1),table.print-table td:nth-child(2),table.print-table td:nth-child(4),table.print-table td:nth-child(5){text-align:center;}');
  win.document.write('table.print-table td:nth-child(3){text-align:left;}');
  win.document.write('</style>');
  win.document.write('</head><body>');

  // KOP + TANGGAL + JUDUL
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
      DAFTAR MASTER RUANG LINGKUP ARSIP
    </div>
    <div style="text-align:center;margin-bottom:16px;font-size:11pt;">
      Sistem Manajemen Arsip Digital Kecamatan Tanjungsari
    </div>
  `);

  // sisipkan tabel master (class print-table)
  win.document.write(content.innerHTML);
  win.document.write('</body></html>');
  win.document.close();
  win.focus();
  win.print();
}

// CETAK DAFTAR ARSIP PER RUANG LINGKUP -> cetak_arsip.php
function printArsipRuang(kode) {
  const url = 'cetak_arsip.php?rl_kode=' + encodeURIComponent(kode);
  window.open(url, '_blank');
}
</script>
</body>
</html>
