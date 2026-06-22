<?php
// oauth_callback.php
declare(strict_types=1);

require __DIR__ . '/classes/class.DriveAuth.php';
require __DIR__ . '/vendor/autoload.php';

$code = $_GET['code'] ?? '';
if (!$code) {
    http_response_code(400);
    echo 'Missing code';
    exit;
}

// Optional: cek token lama, boleh diabaikan error NO_TOKEN / NO_VALID_TOKEN
try {
    $auth = new DriveAuth();
} catch (Exception $e) {
    // abaikan; kita hanya butuh konfigurasi client dari oauth-client.json
}

$client = new Google\Client();
$client->setAuthConfig(__DIR__ . '/keys/oauth-client.json');
$client->setScopes([
    Google\Service\Drive::DRIVE,
    Google\Service\Drive::DRIVE_FILE,
    Google\Service\Sheets::SPREADSHEETS,
]);
$client->setAccessType('offline');
$client->setPrompt('consent');
$client->setIncludeGrantedScopes(true);

// redirect_uri HARUS sama dengan yang di DriveAuth + di Google Cloud Console
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

if (in_array($host, ['localhost', '127.0.0.1'], true)) {
    $redirect = 'http://localhost/arsip/oauth_callback.php';
} else {
    $redirect = 'https://' . $host . '/oauth_callback.php';
}
$client->setRedirectUri($redirect);

$token = $client->fetchAccessTokenWithAuthCode($code);
if (isset($token['error'])) {
    echo 'AUTH_CODE_EXCHANGE_FAILED: ' . htmlspecialchars($token['error'], ENT_QUOTES);
    exit;
}

// jaga refresh_token
$tokenFile = __DIR__ . '/token.json';
$existing  = is_file($tokenFile)
    ? json_decode((string)file_get_contents($tokenFile), true) ?: []
    : [];

if (empty($token['refresh_token']) && !empty($existing['refresh_token'])) {
    $token['refresh_token'] = $existing['refresh_token'];
}

file_put_contents($tokenFile, json_encode($token, JSON_PRETTY_PRINT));

header('Location: index.php?msg=oauth_ok');
exit;
