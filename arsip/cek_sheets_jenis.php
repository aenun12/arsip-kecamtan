<?php
// cek_sheets_jenis.php — tes koneksi & append ke spreadsheet Jenis Surat (per tab kode)
declare(strict_types=1);

error_reporting(E_ALL);
ini_set('display_errors', '1');

$rootDir = __DIR__;

// Autoload & SheetsLogger
require $rootDir . '/vendor/autoload.php';
require $rootDir . '/classes/SheetsLogger.php';

echo "<pre>";

try {
    $logger = new SheetsLogger();

    $nowDate  = date('Y-m-d');
    $nowTime  = date('His');
    $dummyNo  = 'TEST-' . $nowTime;

    // GANTI 'SPTG' dengan kode jenis_surat yang memang ada di master & sebagai nama tab
    $kodeJenisUji = 'SPTG';

    $logger->logJenisSurat(
        $kodeJenisUji,                        // jenisKode → akan diarahkan ke tab 'SPTG'
        $dummyNo,                             // Nomor Surat
        'Surat Masuk',                        // Kategori (Surat Masuk / Surat Keluar)
        'Biasa',                              // Tipe
        $nowDate,                             // Tanggal Surat
        $nowDate,                             // Tanggal Masuk
        'Tester Sistem',                      // Pengirim
        'Tes tulis ke sheet Jenis Surat',     // Perihal
        'Baris ini hanya data uji dari cek_sheets_jenis.php' // Keterangan
    );

    echo "OK: Berhasil memanggil logJenisSurat().\n";
    echo "Nomor uji      : {$dummyNo}\n";
    echo "Tanggal (sheet): {$nowDate}\n";
    echo "Kode Jenis     : {$kodeJenisUji}\n\n";
    echo "Silakan cek spreadsheet Jenis Surat:\n";
    echo "- Buka TAB '{$kodeJenisUji}'\n";
    echo "- Cari baris dengan Nomor Surat = {$dummyNo}\n";

} catch (Throwable $e) {
    echo "ERROR saat tes logJenisSurat:\n\n";
    echo $e->getMessage() . "\n\n";
    echo $e->getTraceAsString();
}

echo "</pre>";
