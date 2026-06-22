<?php
// ================== DATA DINAMIS DARI SISTEM ==================
// Misal data arsip yang mau di-print sudah di-query sebelumnya:
/// $row = ... hasil SELECT dari data_arsip

$judulFile   = $row['judul']        ?? 'Judul Arsip';      // ganti dengan nama kolom yang kamu pakai
$nomorSurat  = $row['nomor_surat']  ?? 'Nomor: -';         // opsional: nomor surat dari DB (kalau ada)

// ================== TANGGAL CETAK (SAAT PRINT) ==================
date_default_timezone_set('Asia/Jakarta'); // penting supaya sesuai WIB

$now = new DateTime('now');

// fungsi kecil untuk format tanggal Indonesia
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

$tanggalCetak = tanggal_indo($now);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($judulFile, ENT_QUOTES, 'UTF-8'); ?></title>
    <style>
        body {
            font-family: "Times New Roman", serif;
            font-size: 12pt;
            margin: 2cm;
        }

        .kop-surat {
            width: 100%;
            border-bottom: 3px solid #000;
            padding-bottom: 5px;
            margin-bottom: 10px;
        }

        .kop-surat-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-surat-logo {
            width: 80px;
        }

        .kop-surat-logo img {
            width: 70px;
            height: auto;
        }

        .kop-surat-text {
            text-align: center;
        }

        .kop-surat-text h1,
        .kop-surat-text h2,
        .kop-surat-text p {
            margin: 0;
            padding: 0;
        }

        .kop-surat-text h1 {
            font-size: 14pt;
        }

        .kop-surat-text h2 {
            font-size: 16pt;
            font-weight: bold;
        }

        .kop-surat-text p {
            font-size: 10pt;
        }

        .alamat {
            font-size: 10pt;
        }

        .garis-bawah-tipis {
            border-bottom: 1px solid #000;
            margin-top: 1px;
        }

        .isi-surat {
            margin-top: 20px;
            font-size: 12pt;
        }

        .text-right {
            text-align: right;
        }

        .judul-surat {
            text-align: center;
            text-decoration: underline;
            font-weight: bold;
            margin-top: 20px;
            margin-bottom: 3px;
        }

        .nomor-surat {
            text-align: center;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <!-- KOP SURAT -->
    <div class="kop-surat">
        <table class="kop-surat-table">
            <tr>
                <td class="kop-surat-logo">
                    <img src="https://upload.wikimedia.org/wikipedia/commons/b/b2/Lambang_Kabupaten_Sumedang.png"
                         alt="Lambang Kabupaten Sumedang">
                </td>
                <td class="kop-surat-text">
                    <h1>PEMERINTAH DAERAH KABUPATEN SUMEDANG</h1>
                    <h2>KECAMATAN TANJUNGSARI</h2>
                    <p class="alamat">
                        Alamat : Jalan Alun-Alun Timur No.2, Tanjungsari, No. Telp (022) 7911002 Kabupaten<br>
                        Sumedang, Jawa Barat , 45362, No.Tlp: ,<br>
                        Website : tanjungsarikec.sumedangkab.go.id&nbsp;
                        E-mail : kecamatantanjungsari2@gmail.com ,
                    </p>
                </td>
            </tr>
        </table>
    </div>
    <div class="garis-bawah-tipis"></div>

    <!-- BAGIAN ATAS (TANGGAL & TUJUAN SURAT) -->
    <div class="isi-surat">
        <p class="text-right">
            Sumedang, <?= htmlspecialchars($tanggalCetak, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <p>
            Kepada<br>
            Yth. ..............................................<br>
            di<br>
            ..................................................
        </p>

        <!-- JUDUL SURAT = JUDUL FILE/ARSIP -->
        <p class="judul-surat">
            <?= htmlspecialchars(mb_strtoupper($judulFile, 'UTF-8'), ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <!-- OPSIONAL: NOMOR SURAT DARI DB -->
        <p class="nomor-surat">
            <?= htmlspecialchars($nomorSurat, ENT_QUOTES, 'UTF-8'); ?>
        </p>

        <!-- ISI SURAT -->
        <p>
            <!-- di sini isi surat / data dari database -->
            Dengan ini kami menyatakan bahwa ...
        </p>
    </div>

</body>
</html>
