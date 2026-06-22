<?php
// classes/SheetsLogger.php — Ruang Lingkup + Jenis Surat (per tab kode)
declare(strict_types=1);
require __DIR__ . '/../vendor/autoload.php';

final class SheetsLogger {
    private Google_Service_Sheets $sheets;

    private const SA_JSON = __DIR__ . '/../keys/arsip-kecamatan-akses-sheet.json';

    // Spreadsheet RUANG LINGKUP & surat (lama, tetap)
    private const ID_RUANG_LINGKUP = '1rsAFp9ChyJOLK1JVohoHbkbPd_Z5Qd1Puc9n08qJtOI';
    private const ID_SURAT_KELUAR  = '1ww6AjirKyf1HjFpWHSBi82_lWHuckOQiITQ-uO3wn1M';
    private const ID_SURAT_MASUK   = '1MQxdyD9kLxStcFuZuIIZRoGDrfTbVpKLdMbvDbk8KEs';

    // Spreadsheet "Laporan Menurut Jenis Surat"
    private const ID_JENIS_SURAT   = '1FydvMzZ15zZV5-NUCUVc3jrqlTbvK2EsGmqcGxoRfvc';

    // Nama sheet master (fallback, sebaiknya tidak terpakai untuk log harian)
    private const TAB_JENIS_SURAT  = 'MASTER_JENIS_SURAT';

    // Alias kode jenis_surat (dari DB) -> nama sheet di spreadsheet Jenis Surat
    // Di sini cukup definisikan yang TIDAK sama persis dengan nama tab.
    private const JENIS_TAB_ALIAS = [
        // contoh kasus kamu: kode di DB = SRK, tab di sheet = SRAK
        'SRK' => 'SRAK',
        // kalau suatu saat ada kasus lain, tambahkan di sini:
        // 'ABC' => 'NAMA_TAB_LAIN',
    ];

    public function __construct() {
        $client = new Google_Client();
        $client->setAuthConfig(self::SA_JSON);
        $client->setScopes([Google_Service_Sheets::SPREADSHEETS]);
        $this->sheets = new Google_Service_Sheets($client);
    }

    /* ==========================
       UTIL UMUM
       ========================== */

    private array $sheetTitleCache = [];

    private function getSheetTitles(string $spreadsheetId): array {
        if (!isset($this->sheetTitleCache[$spreadsheetId])) {
            $meta   = $this->sheets->spreadsheets->get($spreadsheetId);
            $titles = [];
            foreach ($meta->getSheets() as $sh) {
                $props = $sh->getProperties();
                if ($props && $props->getTitle() !== null) {
                    $titles[] = $props->getTitle();
                }
            }
            $this->sheetTitleCache[$spreadsheetId] = $titles;
        }
        return $this->sheetTitleCache[$spreadsheetId];
    }

    /** Tulis log debug jenis surat (opsional, supaya tahu tab mana yang dipakai) */
    private function debugJenis(string $msg): void {
        $root = dirname(__DIR__); // folder project utama
        @file_put_contents(
            $root . '/debug_jenis.log',
            date('Y-m-d H:i:s') . ' | ' . $msg . "\n",
            FILE_APPEND
        );
    }

    /* ==========================
       RUANG LINGKUP (TIDAK DIUBAH)
       ========================== */

    private function resolveRuangLingkupTab(string $kode): string {
        $kode   = trim($kode);
        $titles = $this->getSheetTitles(self::ID_RUANG_LINGKUP);
        if (in_array($kode, $titles, true)) return $kode;
        if (in_array('REKAP', $titles, true)) return 'REKAP';
        return $titles[0];
    }

    /** Ambil nomor urut berikutnya pada tab RL */
    private function getNextRLNo(string $tab): int {
        $range = "'{$tab}'!A2:A";
        $res   = $this->sheets->spreadsheets_values->get(self::ID_RUANG_LINGKUP, $range);
        $vals  = $res->getValues();
        $max   = 0;
        if ($vals) {
            foreach ($vals as $row) {
                if (!empty($row[0]) && is_numeric($row[0])) {
                    $max = max($max, (int)$row[0]);
                }
            }
        }
        return $max + 1;
    }

    /** Log ke tab berdasarkan kode RL, 13 kolom format */
    public function logRuangLingkup(
        string $ruangLingkupKode,
        string $tanggal,
        string $nomorSurat,
        string $perihal,
        string $jenisArsip,
        string $seksi,
        string $media,
        string $lokasiFisik,
        string $link,
        string $status,
        string $pic,
        string $tanggalArsip,
        string $catatan
    ): void {

        $tab = $this->resolveRuangLingkupTab($ruangLingkupKode);
        $no  = $this->getNextRLNo($tab);

        $range = "'{$tab}'!A:A";
        $body  = new Google_Service_Sheets_ValueRange([
            'values' => [[
                $no,
                $tanggal,
                $nomorSurat,
                $perihal,
                $jenisArsip,
                $seksi,
                $media,
                $lokasiFisik,
                $link,
                $status,
                $pic,
                $tanggalArsip,
                $catatan
            ]]
        ]);

        $this->sheets->spreadsheets_values->append(
            self::ID_RUANG_LINGKUP,
            $range,
            $body,
            ['valueInputOption' => 'RAW']
        );
    }

    /* ==========================
       JENIS SURAT (BARU) — per tab kode
       ========================== */

    /**
     * Pilih tab untuk laporan jenis surat:
     *  - Normalisasi kode: trim, uppercase, ambil huruf awal saja (SPTG dari "SPTG - Surat ...").
     *  - Terapkan alias (contoh: SRK -> SRAK) jika ada.
     *  - Cocokkan dengan nama sheet.
     *  - Kalau tidak ketemu: fallback ke MASTER_JENIS_SURAT, lalu sheet pertama.
     */
    private function resolveJenisTab(?string $jenisKode = null): string {
        $titles = $this->getSheetTitles(self::ID_JENIS_SURAT);

        // Map judul sheet -> key uppercase sederhana
        $map = [];
        foreach ($titles as $t) {
            $key = strtoupper(trim($t)); // MASTER_JENIS_SURAT, SPTG, SPD, ..., SRAK
            $map[$key] = $t;
        }

        $rawKode  = (string)$jenisKode;
        $kodeTrim = trim($rawKode);
        $kodeKey  = strtoupper($kodeTrim);

        // Ambil hanya huruf awal (mis: "SPTG - Surat ..." → "SPTG")
        if ($kodeKey !== '' && preg_match('/^([A-Z]+)/', $kodeKey, $m)) {
            $kodeKey = $m[1];
        }

        // Terapkan alias jika perlu (SRK -> SRAK, dst.)
        $origKey = $kodeKey;
        if ($kodeKey !== '' && isset(self::JENIS_TAB_ALIAS[$kodeKey])) {
            $aliasTitle = self::JENIS_TAB_ALIAS[$kodeKey];    // mis: 'SRAK'
            $aliasKey   = strtoupper(trim($aliasTitle));      // 'SRAK'
            $this->debugJenis(
                "resolveJenisTab: ALIAS hit for kodeKey='{$kodeKey}', aliasTitle='{$aliasTitle}', aliasKey='{$aliasKey}'"
            );
            $kodeKey = $aliasKey;
        }

        $this->debugJenis(
            "resolveJenisTab: rawKode='{$rawKode}', origKey='{$origKey}', finalKey='{$kodeKey}', titles='" .
            implode(',', $titles) . "'"
        );

        // 1) Jika cocok langsung dengan salah satu nama sheet (SPTG, SPD, ..., SRAK)
        if ($kodeKey !== '' && isset($map[$kodeKey])) {
            $this->debugJenis("resolveJenisTab: MATCH finalKey='{$kodeKey}' -> tab='{$map[$kodeKey]}'");
            return $map[$kodeKey];
        }

        // 2) Fallback: MASTER_JENIS_SURAT (sebaiknya jarang terpakai)
        $masterKey = strtoupper(self::TAB_JENIS_SURAT);
        if (isset($map[$masterKey])) {
            $this->debugJenis("resolveJenisTab: FALLBACK MASTER_JENIS_SURAT -> tab='{$map[$masterKey]}'");
            return $map[$masterKey];
        }

        // 3) Fallback terakhir: sheet pertama
        if (!empty($titles)) {
            $this->debugJenis("resolveJenisTab: FALLBACK FIRST_TAB -> tab='{$titles[0]}'");
            return $titles[0];
        }

        throw new RuntimeException('Tidak ada sheet di spreadsheet Jenis Surat.');
    }

    /** Ambil nomor urut berikutnya di tab Jenis Surat (kolom A) */
    private function getNextJenisNo(string $tab): int {
        $range = "'{$tab}'!A2:A";

        $res  = $this->sheets
            ->spreadsheets_values
            ->get(self::ID_JENIS_SURAT, $range);

        $vals = $res->getValues();
        $max  = 0;

        if ($vals) {
            foreach ($vals as $row) {
                if (!empty($row[0]) && is_numeric($row[0])) {
                    $max = max($max, (int)$row[0]);
                }
            }
        }

        return $max + 1;
    }

    /**
     * Log ke spreadsheet "Laporan Menurut Jenis Surat" (per tab kode).
     *
     * STRUKTUR KOLOM (diasumsikan sama di setiap tab):
     *  A: No
     *  B: Nomor Surat
     *  C: Kategori           (Surat Masuk / Surat Keluar)
     *  D: Tipe               (Sangat Rahasia / Biasa / dst.)
     *  E: Tanggal Surat
     *  F: Tanggal Masuk
     *  G: Pengirim
     *  H: Perihal
     *  I: Keterangan
     */
    public function logJenisSurat(
        string $jenisKode,    // kode master: SPTG, SPD, SRK, dst.
        string $nomorSurat,
        string $kategori,
        string $tipe,
        string $tanggalSurat,
        string $tanggalMasuk,
        string $pengirim,
        string $perihal,
        string $keterangan
    ): void {

        $tab = $this->resolveJenisTab($jenisKode);
        $no  = $this->getNextJenisNo($tab);

        $this->debugJenis(
            "logJenisSurat: jenisKode='{$jenisKode}', tab='{$tab}', " .
            "nomorSurat='{$nomorSurat}', kategori='{$kategori}', tipe='{$tipe}'"
        );

        $range = "'{$tab}'!A:A";

        $body  = new Google_Service_Sheets_ValueRange([
            'values' => [[
                $no,             // No
                $nomorSurat,     // Nomor Surat
                $kategori,       // Kategori
                $tipe,           // Tipe
                $tanggalSurat,   // Tanggal Surat
                $tanggalMasuk,   // Tanggal Masuk
                $pengirim,       // Pengirim
                $perihal,        // Perihal
                $keterangan      // Keterangan
            ]]
        ]);

        $this->sheets->spreadsheets_values->append(
            self::ID_JENIS_SURAT,
            $range,
            $body,
            ['valueInputOption' => 'RAW']
        );
    }

}
