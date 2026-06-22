<?php
//E:\XAMPP\htdocs\arsipkec.my.id\arsip\oauth_start.php
require __DIR__ . '/classes/class.DriveAuth.php';
try {
  $auth = new DriveAuth(); // akan lempar NO_TOKEN jika belum ada
  // sudah punya token → langsung kembali
  header('Location: index.php'); exit;
}
catch (Exception $e) {

    if ($e->getMessage() === 'NO_TOKEN') {

        require __DIR__ . '/vendor/autoload.php';

        $client = new Google\Client();

        $client->setAuthConfig(
            __DIR__ . '/keys/oauth-client.json'
        );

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
        exit;
    }

    throw $e;
}
 