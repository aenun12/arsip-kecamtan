<?php
// Data dummy surat masuk (biasanya ini hasil query dari database)
$data = [
    "nomor_surat"   => "001/SM/IX/2025",
    "no_agenda"     => "AGD-2025-01",
    "asal_surat"    => "Universitas Negeri",
    "isi_ringkas"   => "Undangan rapat koordinasi akademik.",
    "keterangan"    => "Segera ditindaklanjuti",
    "klasifikasi"   => "Penting",
    "tgl_surat"     => "2025-09-01",
    "tgl_diterima"  => "2025-09-02",
    "file_surat"    => "undangan_rapat.pdf"
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Surat Masuk</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
</head>
<body class="bg-light">

<div class="container mt-5">
    <div class="card shadow-lg">
        <div class="card-header bg-success text-white">
            <h4>📩 Detail Surat Masuk</h4>
        </div>
        <div class="card-body">
            <table class="table table-bordered">
                <tr>
                    <th>Nomor Surat Masuk</th>
                    <td><?= $data['nomor_surat'] ?></td>
                </tr>
                <tr>
                    <th>Nomor Agenda Surat Masuk</th>
                    <td><?= $data['no_agenda'] ?></td>
                </tr>
                <tr>
                    <th>Asal Surat</th>
                    <td><?= $data['asal_surat'] ?></td>
                </tr>
                <tr>
                    <th>Isi Ringkas</th>
                    <td><?= $data['isi_ringkas'] ?></td>
                </tr>
                <tr>
                    <th>Keterangan</th>
                    <td><?= $data['keterangan'] ?></td>
                </tr>
                <tr>
                    <th>Klasifikasi Surat</th>
                    <td><?= $data['klasifikasi'] ?></td>
                </tr>
                <tr>
                    <th>Tanggal Surat</th>
                    <td><?= $data['tgl_surat'] ?></td>
                </tr>
                <tr>
                    <th>Tanggal Diterima</th>
                    <td><?= $data['tgl_diterima'] ?></td>
                </tr>
                <tr>
                    <th>File Surat</th>
                    <td>
                        <?php if ($data['file_surat'] != '') { ?>
                            <a href="upload/<?= $data['file_surat'] ?>" target="_blank" class="btn btn-primary btn-sm">📂 Lihat File</a>
                        <?php } else { ?>
                            <span class="text-danger">Tidak ada file</span>
                        <?php } ?>
                    </td>
                </tr>
            </table>
        </div>
        <div class="card-footer text-end">
            <a href="data_surat_masuk.php" class="btn btn-secondary">⬅ Kembali</a>
        </div>
    </div>
</div>

</body>
</html>
