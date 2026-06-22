<?php
// test_sheets.php
declare(strict_types=1);

require __DIR__ . '/vendor/autoload.php';

//////////////////////
// KONFIGURASI
//////////////////////

const SA_JSON = __DIR__ . '/keys/arsip-kecamatan-akses-sheet.json';
const SA_HINT_EMAIL = 'aksesspredsheet@arsip-kecamatan.iam.gserviceaccount.com';

// ID spreadsheet
const SHEET_RUANG_LINGKUP = '1rsAFp9ChyJOLK1JVohoHbkbPd_Z5Qd1Puc9n08qJtOI';
const SHEET_SURAT_KELUAR  = '1ww6AjirKyf1HjFpWHSBi82_lWHuckOQiITQ-uO3wn1M';
const SHEET_SURAT_MASUK   = '1MQxdyD9kLxStcFuZuIIZRoGDrfTbVpKLdMbvDbk8KEs';

// Default nama tab (akan fallback ke tab pertama jika tidak cocok)
const TAB_RUANG_LINGKUP_DEFAULT = 'Ruang Lingkup';
const TAB_SURAT_KELUAR_DEFAULT  = 'Laporan Surat Keluar';
const TAB_SURAT_MASUK_DEFAULT   = 'Laporan Surat Masuk';

//////////////////////
// HELPER
//////////////////////

function makeSaClient(): Google_Client {
    $c = new Google_Client();
    if (!is_file(SA_JSON)) {
        throw new RuntimeException('Cred JSON tidak ditemukan: ' . SA_JSON);
    }
    $c->setAuthConfig(SA_JSON);
    $c->setScopes([
        Google_Service_Drive::DRIVE_READONLY,
        Google_Service_Sheets::SPREADSHEETS
    ]);
    return $c;
}

/** Validasi bahwa file adalah Google Spreadsheet. WAJIB oper $drive sebagai parameter. */
function assertIsSpreadsheet(Google_Service_Drive $drive, string $id): array {
    $f = $drive->files->get($id, [
        'fields' => 'id,name,mimeType,owners(displayName,emailAddress)',
        'supportsAllDrives' => true,
    ]);
    $name = $f->getName();
    $mime = $f->getMimeType();
    echo "🗂️ File: " . htmlspecialchars($name) . "<br>📄 MIME: " . htmlspecialchars($mime) . "<br>";
    if ($mime !== 'application/vnd.google-apps.spreadsheet') {
        throw new RuntimeException("File bukan Google Spreadsheet. Buka file → File > Simpan sebagai Google Spreadsheet.");
    }
    return [$name, $mime];
}

/** Ambil judul tab yang valid: pakai $preferred jika ada, selain itu pakai tab pertama. */
function resolveSheetTitle(Google_Service_Sheets $sheets, string $spreadsheetId, string $preferred): string {
    $meta = $sheets->spreadsheets->get($spreadsheetId);
    $sheetsArr = $meta->getSheets();
    if (!$sheetsArr || !count($sheetsArr)) {
        throw new RuntimeException('Spreadsheet tidak punya sheet/tab.');
    }
    $first = $sheetsArr[0]->getProperties()->getTitle();
    foreach ($sheetsArr as $sh) {
        if ($sh->getProperties()->getTitle() === $preferred) {
            return $preferred;
        }
    }
    return $first;
}

/** Append satu baris ke tab tertentu. */
function appendRow(Google_Service_Sheets $sheets, string $spreadsheetId, string $sheetTitle, array $row): string {
    $range = sprintf("'%s'!A:A", $sheetTitle);
    $body  = new Google_Service_Sheets_ValueRange(['values' => [$row]]);
    $res = $sheets->spreadsheets_values->append(
        $spreadsheetId, $range, $body, ['valueInputOption' => 'RAW']
    );
    return $res->getUpdates()->getUpdatedRange();
}

//////////////////////
// MAIN
//////////////////////

try {
    $client = makeSaClient();
    $drive  = new Google_Service_Drive($client);   // <- instansiasi
    $sheets = new Google_Service_Sheets($client);  // <- instansiasi

    echo "<h3>Reminder:</h3>";
    echo "Pastikan dibagikan ke SA: <code>" . htmlspecialchars(SA_HINT_EMAIL) . "</code> sebagai <b>Editor</b>.<br><br>";

    // 1) RUANG LINGKUP
    echo "<h4>Laporan Menurut Ruang Lingkup</h4>";
    assertIsSpreadsheet($drive, SHEET_RUANG_LINGKUP); // <- oper $drive
    $tabRL  = resolveSheetTitle($sheets, SHEET_RUANG_LINGKUP, TAB_RUANG_LINGKUP_DEFAULT);
    $rangeRL = appendRow($sheets, SHEET_RUANG_LINGKUP, $tabRL, [
        'Tes Koneksi PHP', date('Y-m-d H:i:s'), 'Ruang Lingkup'
    ]);
    echo "✅ Tulis ke: " . htmlspecialchars($rangeRL) . "<br><br>";

    // 2) SURAT KELUAR
    echo "<h4>Laporan_Surat_Keluar</h4>";
    assertIsSpreadsheet($drive, SHEET_SURAT_KELUAR);
    $tabSK  = resolveSheetTitle($sheets, SHEET_SURAT_KELUAR, TAB_SURAT_KELUAR_DEFAULT);
    $rangeSK = appendRow($sheets, SHEET_SURAT_KELUAR, $tabSK, [
        'Tes Koneksi PHP', date('Y-m-d H:i:s'), 'Surat Keluar'
    ]);
    echo "✅ Tulis ke: " . htmlspecialchars($rangeSK) . "<br><br>";

    // 3) SURAT MASUK
    echo "<h4>Laporan_Surat_Masuk</h4>";
    assertIsSpreadsheet($drive, SHEET_SURAT_MASUK);
    $tabSM  = resolveSheetTitle($sheets, SHEET_SURAT_MASUK, TAB_SURAT_MASUK_DEFAULT);
    $rangeSM = appendRow($sheets, SHEET_SURAT_MASUK, $tabSM, [
        'Tes Koneksi PHP', date('Y-m-d H:i:s'), 'Surat Masuk'
    ]);
    echo "✅ Tulis ke: " . htmlspecialchars($rangeSM) . "<br>";

} catch (Google_Service_Exception $e) {
    $err = $e->getErrors()[0] ?? [];
    $reason = $err['reason'] ?? '';
    $msg    = $err['message'] ?? $e->getMessage();
    echo "❌ API ERROR {$e->getCode()} (" . htmlspecialchars($reason) . "): " . htmlspecialchars($msg);
} catch (Throwable $e) {
    echo "❌ ERROR: " . htmlspecialchars($e->getMessage());
}
