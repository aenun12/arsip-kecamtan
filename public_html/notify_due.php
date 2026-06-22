<?php
// notify_due.php — reminder H-3/H-1
declare(strict_types=1);
require __DIR__.'/db.php';
require __DIR__.'/vendor/autoload.php';
require __DIR__.'/includes/notif_helper.php';
if (!$conn instanceof mysqli) { die("DB error"); }

$sql = "
SELECT a.id AS arsip_id, a.judul, a.perihal, a.jadwal_mulai, a.lokasi, a.catatan_kegiatan, a.link
FROM data_arsip a
WHERE a.perlu_kehadiran=1
  AND a.jadwal_mulai IS NOT NULL
  AND DATE(a.jadwal_mulai) IN (DATE(DATE_ADD(NOW(), INTERVAL 1 DAY)), DATE(DATE_ADD(NOW(), INTERVAL 3 DAY)))
";
$rs = $conn->query($sql);
if ($rs) while($r=$rs->fetch_assoc()){
  $judul = $r['judul'] ?: ($r['perihal'] ?: 'Kegiatan');
  // hitung H-n
  $days = (int)((strtotime($r['jadwal_mulai']) - time())/86400);
  $txt = "Reminder Kegiatan H-".$days."\n".
         "Judul: ".$judul."\n".
         "Waktu: ".$r['jadwal_mulai']."\n".
         "Lokasi: ".($r['lokasi'] ?: '-')."\n".
         "Catatan: ".($r['catatan_kegiatan'] ?: '-').
         "\nLink: ".($r['link'] ?: '-');

  kirimEmailAdmin("[Reminder] ".$judul, $txt, $r['link'] ?? '');
  kirimWebhookWA($txt);

  // audit
  $stmt=$conn->prepare("INSERT INTO audit_log (user_id, aksi, objek, objek_id, keterangan, created_at) VALUES (NULL,'reminder_kegiatan','data_arsip',?, 'Reminder dikirim', NOW())");
  $stmt->bind_param('i',$r['arsip_id']); $stmt->execute(); $stmt->close();
}
