<?php
// includes/notif_helper.php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

function env(string $key, ?string $default=null): ?string {
  $v = getenv($key);
  return $v !== false ? $v : $default;
}

/** kirim email ke camat/sekcam (PHPMailer) */
function kirimEmailAdmin(string $subject, string $body, string $link=''): void {
  try {
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = env('SMTP_HOST','smtp.gmail.com');
    $mail->SMTPAuth   = true;
    $mail->Username   = env('SMTP_USER','');
    $mail->Password   = env('SMTP_PASS','');
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
    $mail->Port       = (int)env('SMTP_PORT','587');

    $from = env('SMTP_FROM','no-reply@kec.go.id');
    $fromName = env('SMTP_FROM_NAME','Arsip Kecamatan');
    $mail->setFrom($from, $fromName);

    // daftar admin
    $toList = array_filter([
      env('ADMIN_CAMAT_EMAIL','camat@kec.go.id'),
      env('ADMIN_SEKCAM_EMAIL','sekcam@kec.go.id'),
    ]);
    foreach ($toList as $addr) $mail->addAddress($addr);

    $mail->isHTML(true);
    $mail->Subject = $subject;
    $bodyHtml = nl2br($body);
    if ($link) $bodyHtml .= '<br><br><a href="'.htmlspecialchars($link,ENT_QUOTES).'" target="_blank">Buka Dokumen</a>';
    $mail->Body    = $bodyHtml;
    $mail->AltBody = $body . ($link ? "\n\n".$link : '');
    if (!empty($toList)) $mail->send();
  } catch (\Throwable $e) {
    // diamkan atau log ke audit_log bila perlu
  }
}

/** kirim webhook WA (gateway bebas) */
function kirimWebhookWA(string $text): void {
  $url    = env('WA_WEBHOOK_URL','');
  $token  = env('WA_TOKEN','');
  $target = env('WA_ADMIN_NUMBER',''); // nomor camat/sekcam
  if (!$url || !$target) return;

  $payload = ['target'=>$target,'message'=>$text];
  $ch = curl_init($url);
  curl_setopt_array($ch, [
    CURLOPT_POST=>true,
    CURLOPT_RETURNTRANSFER=>true,
    CURLOPT_HTTPHEADER=>array_values(array_filter([
      'Content-Type: application/json',
      $token ? 'Authorization: Bearer '.$token : null
    ])),
    CURLOPT_POSTFIELDS=>json_encode($payload, JSON_UNESCAPED_UNICODE)
  ]);
  curl_exec($ch);
  curl_close($ch);
}
