<?php
declare(strict_types=1);
session_start();

require __DIR__.'/vendor/autoload.php';
require __DIR__.'/classes/class.DriveAuth.php';

// tukar "code" → token.json
try {
    $auth = new DriveAuth();
    $client = $auth->getRawClient(); // kita butuh akses langsung Google_Client

    if (!isset($_GET['code'])) {
        header("Location: index.php?msg=Kode%20OAuth%20tidak%20ada"); exit;
    }

    $token = $client->fetchAccessTokenWithAuthCode($_GET['code']);
    if (isset($token['error'])) {
        throw new Exception($token['error_description'] ?? $token['error']);
    }

    // simpan token.json
    file_put_contents(__DIR__.'/token.json', json_encode($client->getAccessToken(), JSON_PRETTY_PRINT));
    header("Location: dashboard.php?msg=Google%20Drive%20terhubung");
    exit;
} catch (Throwable $e) {
    header("Location: index.php?msg=OAuth%20gagal:%20".rawurlencode($e->getMessage())); exit;
}
