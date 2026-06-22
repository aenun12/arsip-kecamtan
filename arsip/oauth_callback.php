<?php

require __DIR__ . '/classes/class.DriveAuth.php';

$code = $_GET['code'] ?? '';
if (!$code) { http_response_code(400); echo 'Missing code'; exit; }

try {
  $auth = new DriveAuth(); // ini akan coba baca token lama; bisa NO_TOKEN
} catch (Exception $e) {
  // abaikan NO_TOKEN, kita hanya butuh Client config
}

require __DIR__ . '/vendor/autoload.php';
$client = new Google\Client();
$client->setAuthConfig(__DIR__.'/keys/oauth-client.json');
$client->setScopes([
  Google\Service\Drive::DRIVE,
  Google\Service\Drive::DRIVE_FILE,
  Google\Service\Sheets::SPREADSHEETS,
]);
$client->setAccessType('offline');
$client->setPrompt('consent');
$client->setIncludeGrantedScopes(true);
$redirectUri =
    ($_SERVER['HTTP_HOST'] === 'localhost')
    ? 'http://localhost/arsipkec.my.id/arsip/oauth_callback.php'
    : 'https://www.arsipkec.my.id/oauth_callback.php';

$client->setRedirectUri($redirectUri);

$token = $client->fetchAccessTokenWithAuthCode($code);
if (isset($token['error'])) { echo 'AUTH_CODE_EXCHANGE_FAILED'; exit; }

// jaga refresh_token
$tokenFile = __DIR__.'/token.json';
$existing  = is_file($tokenFile) ? json_decode(file_get_contents($tokenFile), true) ?: [] : [];
if (empty($token['refresh_token']) && !empty($existing['refresh_token'])) {
  $token['refresh_token'] = $existing['refresh_token'];
}
file_put_contents($tokenFile, json_encode($token, JSON_PRETTY_PRINT));

header('Location: index.php?msg=oauth_ok'); exit;
