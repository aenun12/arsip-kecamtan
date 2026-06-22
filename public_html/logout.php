<?php
// logout.php
declare(strict_types=1);

session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'secure'   => false,   // ubah ke true kalau sudah full HTTPS
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

// bersihkan semua variabel session
$_SESSION = [];

// hapus cookie session
if (ini_get('session.use_cookies')) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params['path'],
        $params['domain'],
        $params['secure'],
        $params['httponly']
    );
}

// destroy session
session_destroy();

// PENTING: JANGAN hapus token.json di sini
// biarkan token Google Drive tetap tersimpan
// $tokenFile = __DIR__ . '/token.json';
// if (is_file($tokenFile)) {
//     @unlink($tokenFile);
// }

header('Location: index.php?logout=true&msg=' . urlencode('Anda berhasil logout.'));
exit;
