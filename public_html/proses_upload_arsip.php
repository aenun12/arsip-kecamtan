<?php
// proses_upload_arsip.php — OPTIMAL (Drive + DB + Sheets + RL + notif + Jenis Surat per tab)
declare(strict_types=1);

/* ===== Sesi ===== */
session_set_cookie_params([
  'lifetime'=>0,
  'path'=>'/',
  'secure'=>false,
  'httponly'=>true,
  'samesite'=>'Lax'
]);
session_start();
if (empty($_SESSION['login']) || empty($_SESSION['seksi_id'])) {
  header("Location: index.php?msg=Akses%20ditolak");
  exit;
}

/* ===== Cari root project (supaya bisa dipindah folder) ===== */
$rootDir = __DIR__;
if (!file_exists($rootDir . '/db.php') && file_exists($rootDir . '/../db.php')) {
    $rootDir = dirname(__DIR__);
}

/* ===== Dependensi ===== */
require $rootDir . '/db.php';
require $rootDir . '/vendor/autoload.php';
require $rootDir . '/classes/class.DriveFileManager.php';
require $rootDir . '/classes/SheetsLogger.php';

if (!$conn instanceof mysqli) { die('Koneksi database gagal.'); }

/* ===== Konfigurasi ===== */
const ROOT_FOLDER_ID     = '1fjDWrv3epUP7NBncx2tEdcpgRvnr0n0e';
const SHEET_SURAT_KELUAR = '1ww6AjirKyf1HjFpWHSBi82_lWHuckOQiITQ-uO3wn1M';
const SHEET_SURAT_MASUK  = '1MQxdyD9kLxStcFuZuIIZRoGDrfTbVpKLdMbvDbk8KEs';
const TAB_SURAT_KELUAR   = 'Laporan Surat Keluar';
const TAB_SURAT_MASUK    = 'Laporan Surat Masuk';

/* ===== Helper ===== */
function nrm($v){ $v = trim((string)$v); return ($v === '') ? '-' : $v; }

function abort_to_dashboard(string $msg){
  $_SESSION['uploadMessage'] = "❌ $msg";
  header("Location: dashboard.php");
  exit;
}

function safe_filename(string $name): string {
  $name = preg_replace('/[^\w\-. ]+/u','_', $name);
  $name = preg_replace('/\s+/u',' ', $name);
  return trim($name);
}

// masih disimpan kalau nanti perlu range dinamis
function colLetterFromIndex(int $idx): string { // 0-based -> A..Z, AA..
  $idx += 1; $col = '';
  while ($idx > 0) {
    $rem  = ($idx - 1) % 26;
    $col  = chr(65 + $rem) . $col;
    $idx  = intdiv($idx - 1, 26);
  }
  return $col;
}

function isSent($v): bool {
  $v = strtolower(trim((string)$v));
  return in_array($v, [
    'sudah','sudah dikirim','sudah_dikirim','sudahdikirim','sudah terkirim',
    'terkirim','ya','yes','true','1','on','sent','kirim'
  ], true);
}

function coerceDriveLink($s): string {
  $s = trim((string)$s);
  if ($s === '' || $s === '-') return '-';
  if (str_starts_with($s, 'http://') || str_starts_with($s, 'https://')) return $s;
  if (preg_match('~^[A-Za-z0-9_-]{20,}$~', $s)) {
    return 'https://drive.google.com/file/d/'.$s.'/view';
  }
  return $s;
}

/* ===== Input utama ===== */
$kategori      = $_POST['kategori']        ?? '';     // 'surat_masuk' | 'surat_keluar'
$tipe          = $_POST['tipe']            ?? '';
$jenis_id      = isset($_POST['jenis_id']) ? (int)$_POST['jenis_id'] : 0;
$nomor         = trim($_POST['nomor_surat'] ?? '');

// TANGGAL SURAT (dipilih di form)
$tanggal_surat = $_POST['tanggal_surat'] ?? date('Y-m-d');
// TANGGAL MASUK (tanggal upload, pakai tanggal sistem)
$tanggal_masuk = date('Y-m-d');

$judul_manual  = trim($_POST['judul_manual'] ?? '');
$perihal       = trim($_POST['perihal'] ?? '');
$penerima      = trim($_POST['penerima'] ?? '');
$pengirim      = trim($_POST['pengirim'] ?? '');
$ruang_lingkup = trim($_POST['ruang_lingkup'] ?? '');
$keteranganI   = trim((string)($_POST['keterangan'] ?? ''));

// Field tambahan RL (opsional)
$media         = $_POST['media']         ?? '';
$lokasi_fisik  = $_POST['lokasi_fisik']  ?? '-';
$status_arsip  = $_POST['status_arsip']  ?? 'Diarsipkan';
$pic_input     = $_POST['pic']           ?? '';
$tanggal_arsip = $_POST['tanggal_arsip'] ?? date('Y-m-d');
$catatan_rl    = $_POST['catatan']       ?? ($_POST['keterangan'] ?? '');

// Field KEHADIRAN (opsional)
$perluKehadiran = !empty($_POST['perlu_kehadiran']);   // checkbox
$jadwal_mulai   = trim($_POST['jadwal_mulai'] ?? '');  // datetime-local
$lokasi_keg     = trim($_POST['lokasi'] ?? '');        // lokasi kegiatan
$catatan_keg    = trim($_POST['catatan_kegiatan'] ?? ''); // catatan kegiatan

$rename_req    = trim($_POST['rename_file'] ?? '');

$pembuat  = $_SESSION['username'] ?? 'SYSTEM';
$seksiId  = (int)($_SESSION['seksi_id'] ?? 0);

/* ===== Validasi dasar ===== */
if (!in_array($kategori, ['surat_masuk','surat_keluar'], true)) abort_to_dashboard('Pilih golongan surat.');
if ($tipe === '')          abort_to_dashboard('Pilih sifat surat.');
if ($jenis_id <= 0)        abort_to_dashboard('Pilih jenis surat.');
if ($judul_manual === '')  abort_to_dashboard('Judul wajib diisi.');
if ($perihal === '')       abort_to_dashboard('Perihal wajib diisi.');
if ($ruang_lingkup === '') abort_to_dashboard('Pilih ruang lingkup.');

/* ===== Validasi FILE ===== */
/* PENTING: nama input di form = file_arsip */
if (empty($_FILES['file_arsip']) || !is_array($_FILES['file_arsip'])) {
  abort_to_dashboard('Tidak ada file.');
}
$uf = $_FILES['file_arsip'];

if ($uf['error'] === UPLOAD_ERR_NO_FILE) {
  abort_to_dashboard('Tidak ada file.');
}
if (in_array($uf['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
  abort_to_dashboard('Ukuran file melebihi batas maksimal server.');
}
if ($uf['error'] !== UPLOAD_ERR_OK) {
  abort_to_dashboard('Upload file tidak valid (kode error: '.$uf['error'].').');
}
if (!is_uploaded_file($uf['tmp_name'])) {
  abort_to_dashboard('Sumber file tidak terverifikasi.');
}
if (($uf['size'] ?? 0) <= 0) {
  abort_to_dashboard('File kosong atau gagal diupload.');
}
if (($uf['size'] ?? 0) > 25*1024*1024) {
  abort_to_dashboard('Ukuran file melebihi 25MB.');
}

$origName = $uf['name'] ?? 'file';
$ext      = strtolower(pathinfo($origName, PATHINFO_EXTENSION));

$allowedExt = ['pdf','jpg','jpeg','png','doc','docx','xls','xlsx'];
if ($ext === '' || !in_array($ext, $allowedExt, true)) {
  abort_to_dashboard('Ekstensi tidak diizinkan. Hanya PDF/JPG/PNG/DOC/DOCX/XLS/XLSX.');
}

// Media fallback
if ($media === '') {
  if ($ext === 'pdf') {
    $media = 'PDF';
  } elseif (in_array($ext, ['jpg','jpeg','png'], true)) {
    $media = 'Gambar';
  } else {
    $media = 'Dokumen';
  }
}
$pic_rl = ($pic_input !== '') ? $pic_input : ($pembuat ?: '-');

/* ===== Inisialisasi Drive ===== */
try {
  $dfm = new DriveFileManager();
} catch (Throwable $e) {
  if ($e->getMessage() === 'NO_TOKEN') {
    header("Location: backend.php?login=google_drive");
    exit;
  }
  abort_to_dashboard('Gagal inisialisasi Drive.');
}

/* ===== Data seksi ===== */
$seksiRow  = $conn->query("SELECT nama FROM seksi WHERE id={$seksiId}")->fetch_assoc();
$seksiName = $seksiRow['nama'] ?? 'UNKNOWN';

/* ===== Siapkan folder di Drive (berdasarkan TANGGAL SURAT) ===== */
try {
  if (!method_exists($dfm, 'ensureSeksiScaffold') || !method_exists($dfm, 'createDateTree')) {
    throw new Exception('DriveFileManager lama (missing ensureSeksiScaffold/createDateTree).');
  }
  $scf = $dfm->ensureSeksiScaffold(ROOT_FOLDER_ID, $seksiName);
  $baseParent = ($kategori === 'surat_masuk') ? ($scf['masuk'] ?? null) : ($scf['keluar'] ?? null);
  if (!$baseParent) throw new Exception('Base parent tidak ditemukan.');
  $folderId = $dfm->createDateTree($baseParent, $tanggal_surat);
} catch (Throwable $e) {
  @file_put_contents(
    $rootDir."/debug_upload.log",
    date("Y-m-d H:i:s")." | FOLDER_ERR | ".$e->getMessage()."\n",
    FILE_APPEND
  );
  abort_to_dashboard('Gagal menyiapkan folder di Drive.');
}

/* ===== Upload ke Drive ===== */
$finalName = ($rename_req !== '') ? safe_filename($rename_req).'.'.$ext : safe_filename($origName);

$mimeMap = [
  'pdf'  => 'application/pdf',
  'jpg'  => 'image/jpeg',
  'jpeg' => 'image/jpeg',
  'png'  => 'image/png',
  'doc'  => 'application/msword',
  'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
  'xls'  => 'application/vnd.ms-excel',
  'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
];

$detectedMime = @mime_content_type($uf['tmp_name']) ?: '';
$mimeType     = $detectedMime !== '' ? $detectedMime : ($mimeMap[$ext] ?? 'application/octet-stream');

try {
  $link = $dfm->uploadFile($uf['tmp_name'], $finalName, $mimeType, $folderId);
  if (!$link) throw new Exception('Link kosong.');
  $link = coerceDriveLink($link);
} catch (Throwable $e) {
  @file_put_contents(
    $rootDir."/debug_upload.log",
    date("Y-m-d H:i:s")." | UPLOAD_ERR | ".$e->getMessage()."\n",
    FILE_APPEND
  );
  abort_to_dashboard('Gagal upload ke Drive.');
}

/* ===== Simpan DB utama (data_arsip) ===== */
/* data_arsip.tanggal = TANGGAL SURAT */
try {
  $stmt = $conn->prepare(
    "INSERT INTO data_arsip
     (seksi_id,kategori,tipe,jenis_id,nomor_surat,judul,perihal,penerima,ruang_lingkup,pembuat,tanggal,link,created_at)
     VALUES (?,?,?,?,?,?,?,?,?,?,?, ?, NOW())"
  );
  if (!$stmt) { throw new Exception($conn->error); }

  $stmt->bind_param(
    'ississssssss',
    $seksiId,
    $kategori,
    $tipe,
    $jenis_id,
    $nomor,
    $judul_manual,
    $perihal,
    $penerima,
    $ruang_lingkup,
    $pembuat,
    $tanggal_surat,
    $link
  );
  $stmt->execute();
  $dataArsipId = (int)$stmt->insert_id;
  $stmt->close();
} catch (Throwable $e) {
  @file_put_contents(
    $rootDir."/debug_upload.log",
    date("Y-m-d H:i:s")." | DB_ERR | ".$e->getMessage()."\n",
    FILE_APPEND
  );
  abort_to_dashboard('Gagal simpan ke database.');
}

/* ===== Simpan field kehadiran ke data_arsip (jika kolom ada) ===== */
if (!empty($dataArsipId)) {
  try {
    $stmtEx = $conn->prepare(
      "UPDATE data_arsip
       SET pengirim = ?, perlu_kehadiran = ?, jadwal_mulai = ?, lokasi = ?, catatan_kegiatan = ?
       WHERE id = ?"
    );
    if ($stmtEx) {
      $flagKehadiran = $perluKehadiran ? 1 : 0;
      $jadwalDb      = ($jadwal_mulai !== '') ? $jadwal_mulai : null;

      $stmtEx->bind_param(
        'sisssi',
        $pengirim,
        $flagKehadiran,
        $jadwalDb,
        $lokasi_keg,
        $catatan_keg,
        $dataArsipId
      );
      $stmtEx->execute();
      $stmtEx->close();
    }
  } catch (Throwable $e) {
    @file_put_contents(
      $rootDir."/debug_upload.log",
      date("Y-m-d H:i:s")." | DB_WARN_KEHADIRAN | ".$e->getMessage()."\n",
      FILE_APPEND
    );
    // tidak abort
  }
}

/* ===== Override status default untuk SURAT KELUAR (jika kosong) ===== */
if ($kategori === 'surat_keluar' && trim($keteranganI) === '') {
  $keteranganI = 'sudah dikirim';
}

/* ====================================================================
   Sheets (Service Account) + RL + mirror laporan_* + Jenis Surat
   ==================================================================== */
try {
  $sa = new Google_Client();
  $sa->setAuthConfig($rootDir . '/keys/arsip-kecamatan-akses-sheet.json');
  $sa->setScopes([Google_Service_Sheets::SPREADSHEETS]);
  $sheets = new Google_Service_Sheets($sa);

  $paramsAppend = [
    'valueInputOption' => 'RAW',
    'insertDataOption' => 'INSERT_ROWS',
  ];

  $logger = new SheetsLogger();

  // ---------- Ambil & normalisasi kode jenis surat ----------
  $jenisKodeDb    = '';
  $jenisKodeSheet = '';

  if ($jenis_id > 0 && $conn instanceof mysqli) {
      $stmtJenis = $conn->prepare("SELECT kode FROM jenis_surat WHERE id = ? LIMIT 1");
      if ($stmtJenis) {
          $stmtJenis->bind_param('i', $jenis_id);
          $stmtJenis->execute();
          $stmtJenis->bind_result($jenisKodeDb);
          $stmtJenis->fetch();
          $stmtJenis->close();
      }
  }

  // Normalisasi: huruf besar, ambil bagian sebelum "-", hilangkan karakter non huruf/angka
  if ($jenisKodeDb !== '') {
      $tmp   = strtoupper(trim($jenisKodeDb));
      $parts = preg_split('/\s*[-–]\s*/', $tmp, 2);
      $head  = $parts[0] ?? $tmp;
      $jenisKodeSheet = preg_replace('/[^A-Z0-9]/', '', $head);
  }

  @file_put_contents(
      $rootDir . '/debug_jenis.log',
      date('Y-m-d H:i:s') .
      " | UPLOAD | jenis_id={$jenis_id}, jenisKodeDb='{$jenisKodeDb}', jenisKodeSheet='{$jenisKodeSheet}'\n",
      FILE_APPEND
  );

  // Akan dipakai untuk logJenisSurat()
  $keteranganJenis = '';

  if ($kategori === 'surat_keluar') {
    /* ===== SURAT KELUAR ===== */

    // NO urut dari DB: jika belum ada -> 1, jika ada -> MAX(no_urut) + 1
    $no_urut = 1;
    $resNo = $conn->query("SELECT MAX(no_urut) AS max_no FROM laporan_surat_keluar");
    if ($resNo && $rowNo = $resNo->fetch_assoc()) {
        $last = (int)($rowNo['max_no'] ?? 0);
        if ($last > 0) {
            $no_urut = $last + 1;
        }
    }

    // Ambil header sheet surat keluar (A2:Z2)
    $headers = [];
    $hdrNorm = [];
    try {
        $hdrRes = $sheets->spreadsheets_values->get(
          SHEET_SURAT_KELUAR,
          "'".TAB_SURAT_KELUAR."'!A2:Z2"
        );
        $headers = $hdrRes->getValues()[0] ?? [];
        $hdrNorm = array_map(fn($h)=>strtoupper(trim((string)$h)), $headers);
    } catch (Throwable $eSheet) {
        @file_put_contents(
          $rootDir."/debug_upload.log",
          date("Y-m-d H:i:s")." | SHEET_KELUAR_HDR_ERR | ".$eSheet->getMessage()."\n",
          FILE_APPEND
        );
        $headers = [];
        $hdrNorm = [];
    }

    $keteranganFinal = isSent($keteranganI) ? 'Sudah Dikirim' : 'Belum Dikirim';
    $keteranganJenis = $keteranganFinal;

    $byHdr = [];
    foreach ($hdrNorm as $h) {
      $val = '';
      switch ($h) {
        case 'NO':
        case 'NO.':
          $val = $no_urut;
          break;
        case 'KATEGORI':
        case 'KODE':
          $val = nrm($kategori);
          break;
        case 'KODE SURAT':
        case 'KODE_SURAT':
          $val = nrm($nomor);
          break;
        case 'NOMOR SURAT':
        case 'NOMOR_SURAT':
          $val = nrm($nomor);
          break;
        case 'JUDUL SURAT':
        case 'JUDUL_SURAT':
          $val = nrm($judul_manual);
          break;
        case 'PERIHAL':
          $val = nrm($perihal);
          break;
        case 'PENERIMA':
          $val = nrm($penerima);
          break;
        case 'PEMBUAT':
          $val = nrm($pembuat);
          break;
        case 'TANGGAL':
        case 'TANGGAL PEMBUATAN':
        case 'TANGGAL_PEMBUATAN':
          $val = nrm($tanggal_surat);
          break;
        case 'KETERANGAN':
          $val = $keteranganFinal;
          break;
        case 'LINK':
        case 'URL':
        case 'LOKASI':
        case 'LOKASI FILE':
        case 'LOKASI BERKAS':
        case 'LINK DRIVE':
        case 'DRIVE LINK':
          $val = nrm($link);
          break;
        default:
          $val = '';
      }
      $byHdr[] = $val;
    }

    if (count($byHdr) === 0) {
      // fallback urutan standar
      $byHdr = [
        $no_urut,
        nrm($kategori),
        nrm($nomor),
        nrm($judul_manual),
        nrm($perihal),
        nrm($penerima),
        nrm($pembuat),
        nrm($tanggal_surat),
        $keteranganFinal,
        nrm($link)
      ];
    }

    // Append ke sheet "Laporan Surat Keluar"
    try {
        $bodyKeluar = new Google_Service_Sheets_ValueRange(['values' => [$byHdr]]);
        $sheets->spreadsheets_values->append(
          SHEET_SURAT_KELUAR,
          TAB_SURAT_KELUAR.'!A2',
          $bodyKeluar,
          $paramsAppend
        );
    } catch (Throwable $eSheet) {
        @file_put_contents(
          $rootDir."/debug_upload.log",
          date("Y-m-d H:i:s")." | SHEET_KELUAR_APPEND_ERR | ".$eSheet->getMessage()."\n",
          FILE_APPEND
        );
    }

    // Log Ruang Lingkup (Sheets RL)
    try {
      $logger->logRuangLingkup(
        $ruang_lingkup, $tanggal_surat, nrm($nomor), nrm($perihal), 'Keluar',
        $seksiName, nrm($media), nrm($lokasi_fisik), nrm($link),
        nrm($status_arsip), nrm($pic_rl), nrm($tanggal_arsip), nrm($catatan_rl)
      );
    } catch (Throwable $eRl) {
      @file_put_contents(
        $rootDir."/debug_upload.log",
        date("Y-m-d H:i:s")." | RL_KELUAR_ERR | ".$eRl->getMessage()."\n",
        FILE_APPEND
      );
    }

    // Mirror ke tabel laporan_surat_keluar (DB)
    if ($conn instanceof mysqli) {
      $stmt3 = $conn->prepare(
        "INSERT INTO laporan_surat_keluar
         (data_arsip_id, no_urut, kode, nomor_surat, judul_surat,
          perihal, penerima, pembuat, tanggal_pembuatan, keterangan)
         VALUES (?,?,?,?,?,?,?,?,?,?)"
      );
      if ($stmt3) {
        $stmt3->bind_param(
          "iissssssss",
          $dataArsipId,
          $no_urut,
          $kategori,
          $nomor,
          $judul_manual,
          $perihal,
          $penerima,
          $pembuat,
          $tanggal_surat,
          $keteranganFinal
        );
        $stmt3->execute();
        $stmt3->close();
      }
    }

  } else {
    /* ===== SURAT MASUK ===== */

    // NO urut dari DB: jika belum ada -> 1, jika ada -> MAX(no_urut) + 1
    $no_urut = 1;
    $resNo = $conn->query("SELECT MAX(no_urut) AS max_no FROM laporan_surat_masuk");
    if ($resNo && $rowNo = $resNo->fetch_assoc()) {
        $last = (int)($rowNo['max_no'] ?? 0);
        if ($last > 0) {
            $no_urut = $last + 1;
        }
    }

    $tgl_surat  = $tanggal_surat;
    $kode_surat = $nomor;
    $ketLaporan = $_POST['keterangan'] ?? '';

    $rowMasuk = [
      $no_urut,
      nrm($tanggal_masuk), // TANGGAL MASUK (upload)
      nrm($kode_surat),
      nrm($tgl_surat),     // TANGGAL SURAT
      nrm($pengirim),
      nrm($perihal),
      nrm($penerima),
      nrm($judul_manual),
      nrm($ketLaporan),
      nrm($link)
    ];

    $keteranganJenis = $ketLaporan;

    // Sesuaikan panjang dengan header Sheets
    try {
      $hdrRes2 = $sheets->spreadsheets_values->get(
        SHEET_SURAT_MASUK,
        "'".TAB_SURAT_MASUK."'!A2:Z2"
      );
      $hdr2 = $hdrRes2->getValues()[0] ?? [];
      if (count($hdr2) > 0) {
        if (count($rowMasuk) > count($hdr2)) {
          $rowMasuk = array_slice($rowMasuk, 0, count($hdr2));
        }
        if (count($rowMasuk) < count($hdr2)) {
          $rowMasuk = array_pad($rowMasuk, count($hdr2), '');
        }
      }
    } catch (Throwable $eSheet) {
      @file_put_contents(
        $rootDir."/debug_upload.log",
        date("Y-m-d H:i:s")." | SHEET_MASUK_HDR_ERR | ".$eSheet->getMessage()."\n",
        FILE_APPEND
      );
    }

    // Append ke sheet "Laporan Surat Masuk"
    try {
      $bodyMasuk = new Google_Service_Sheets_ValueRange(['values' => [$rowMasuk]]);
      $sheets->spreadsheets_values->append(
        SHEET_SURAT_MASUK,
        TAB_SURAT_MASUK.'!A2',
        $bodyMasuk,
        $paramsAppend
      );
    } catch (Throwable $eSheet) {
      @file_put_contents(
        $rootDir."/debug_upload.log",
        date("Y-m-d H:i:s")." | SHEET_MASUK_APPEND_ERR | ".$eSheet->getMessage()."\n",
        FILE_APPEND
      );
    }

    // Log RL
    try {
      $logger->logRuangLingkup(
        $ruang_lingkup, $tanggal_surat, nrm($nomor), nrm($perihal), 'Masuk',
        $seksiName, nrm($media), nrm($lokasi_fisik), nrm($link),
        nrm($status_arsip), nrm($pic_rl), nrm($tanggal_arsip), nrm($catatan_rl)
      );
    } catch (Throwable $eRl) {
      @file_put_contents(
        $rootDir."/debug_upload.log",
        date("Y-m-d H:i:s")." | RL_MASUK_ERR | ".$eRl->getMessage()."\n",
        FILE_APPEND
      );
    }

    // Mirror ke laporan_surat_masuk (DB)
    if ($conn instanceof mysqli) {
      $stmt2 = $conn->prepare(
        "INSERT INTO laporan_surat_masuk
         (data_arsip_id, tanggal_masuk_surat, tanggal_surat,
          pengirim, perihal, keterangan, no_urut)
         VALUES (?,?,?,?,?,?,?)"
      );
      if ($stmt2) {
        $stmt2->bind_param(
          "isssssi",
          $dataArsipId,
          $tanggal_masuk,
          $tgl_surat,
          $pengirim,
          $perihal,
          $ketLaporan,
          $no_urut
        );
        $stmt2->execute();
        $stmt2->close();
      }
    }
  }

  // === LOG KE SPREADSHEET "LAPORAN MENURUT JENIS SURAT" ===
  try {
    $kategoriLabel = ucwords(str_replace('_', ' ', $kategori));

    $logger->logJenisSurat(
        $jenisKodeSheet !== '' ? $jenisKodeSheet : (string)$jenisKodeDb, // kode tab
        nrm($nomor),               // Nomor Surat
        $kategoriLabel,            // 'Surat Masuk' / 'Surat Keluar'
        nrm($tipe),                // Tipe
        nrm($tanggal_surat),       // Tanggal Surat
        nrm($tanggal_masuk),       // Tanggal Masuk
        nrm($pengirim),            // Pengirim
        nrm($perihal),             // Perihal
        nrm($keteranganJenis)      // Keterangan
    );
  } catch (Throwable $eJenis) {
    @file_put_contents(
      $rootDir."/debug_upload.log",
      date("Y-m-d H:i:s")." | JENIS_SURAT_ERR | ".$eJenis->getMessage()."\n",
      FILE_APPEND
    );
  }

} catch (Throwable $e) {
  @file_put_contents(
    $rootDir."/debug_upload.log",
    date("Y-m-d H:i:s")." | SHEETS_WARN_INIT | ".$e->getMessage()."\n",
    FILE_APPEND
  );
}

/* ===== Notifikasi kehadiran (khusus surat masuk) ===== */
if (
  $kategori === 'surat_masuk' &&
  $perluKehadiran &&
  !empty($jadwal_mulai) &&
  !empty($dataArsipId)
) {
  try {
    $waktuText = $jadwal_mulai;
    $ts = strtotime($jadwal_mulai);
    if ($ts !== false) {
      $waktuText = date('d-m-Y H:i', $ts);
    }

    $judulNotif = 'Permintaan Kehadiran - Surat Masuk';
    $pesanNotif =
      "Surat masuk ini memerlukan kehadiran.\n".
      "Seksi   : {$seksiName}\n".
      "Judul   : {$judul_manual}\n".
      "Perihal : {$perihal}\n".
      "Pengirim: ".($pengirim !== '' ? $pengirim : '-')."\n".
      "Penerima: ".($penerima !== '' ? $penerima : '-')."\n".
      "Waktu   : {$waktuText}\n".
      "Lokasi  : ".($lokasi_keg !== '' ? $lokasi_keg : '-')."\n".
      "Catatan : ".($catatan_keg !== '' ? $catatan_keg : '-');

    $stmtN = $conn->prepare(
      "INSERT INTO notif_admin (arsip_id, judul, pesan, status)
       VALUES (?,?,?,'unread')"
    );
    if ($stmtN) {
      $stmtN->bind_param('iss', $dataArsipId, $judulNotif, $pesanNotif);
      $stmtN->execute();
      $stmtN->close();
    }
  } catch (Throwable $e) {
    @file_put_contents(
      $rootDir."/debug_upload.log",
      date("Y-m-d H:i:s")." | NOTIF_WARN | ".$e->getMessage()."\n",
      FILE_APPEND
    );
  }
}

/* ===== Sukses ===== */
$_SESSION['uploadMessage'] = "✅ Arsip tersimpan & file terupload.";
header("Location: dashboard.php");
exit;
