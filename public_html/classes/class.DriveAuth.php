<?php
// classes/class.DriveAuth.php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

class DriveAuth {
    private string $credentials;
    private string $tokenFile;
    private ?Google\Client $client = null;

    public function __construct() {
        $this->credentials = __DIR__ . '/../keys/oauth-client.json';
        $this->tokenFile   = __DIR__ . '/../token.json';

        // Pastikan file credential OAuth ada
        if (!file_exists($this->credentials)) {
            // DI HOSTING: kalau belum siap, biar dilempar ke try/catch di backend
            throw new Exception("CREDENTIAL_NOT_FOUND: " . $this->credentials);
        }

        $client = new Google\Client();
        $client->setAuthConfig($this->credentials);

        // Scope DRIVE + DRIVE_FILE + SHEETS
        $client->setScopes([
            Google\Service\Drive::DRIVE,
            Google\Service\Drive::DRIVE_FILE,
            Google\Service\Sheets::SPREADSHEETS,
        ]);

        // Minta refresh_token
        $client->setAccessType('offline');
        $client->setPrompt('consent');

        // ===== Redirect URI: lokal vs hosting =====
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            // dipakai saat develop di XAMPP
            $redirect = 'http://localhost/arsip/oauth_callback.php';
        } else {
            // dipakai di hosting (arsipkec.my.id)
            // pastikan JUGA diset sama persis di Google Cloud Console OAuth
            $redirect = 'https://' . $host . '/oauth_callback.php';
        }
        $client->setRedirectUri($redirect);

        // ============================================
        // OPSIONAL: load token kalau sudah pernah authorize
        // ============================================
        if (file_exists($this->tokenFile)) {
            $raw   = file_get_contents($this->tokenFile);
            $token = json_decode((string)$raw, true);

            if (is_array($token) && !empty($token)) {
                $client->setAccessToken($token);
            }
        }

        $this->client = $client;
    }

    /**
     * Pastikan access token valid, refresh kalau perlu.
     * Dipanggil hanya ketika butuh akses Drive (upload, baca, dll).
     */
    private function ensureValidToken(): void {
        if (!$this->client instanceof Google\Client) {
            throw new Exception('CLIENT_NOT_INITIALIZED');
        }

        $token = $this->client->getAccessToken();

        // Belum pernah authorize sama sekali
        if (empty($token)) {
            throw new Exception('NO_TOKEN');
        }

        // Kalau expired → refresh
        if ($this->client->isAccessTokenExpired()) {
            // Ambil token tersimpan supaya refresh_token ikut
            $stored = [];
            if (file_exists($this->tokenFile)) {
                $stored = json_decode((string)file_get_contents($this->tokenFile), true) ?: [];
                if (!is_array($stored)) {
                    $stored = [];
                }
            }

            // Gabungkan token dari memori & file
            $merged = array_merge($stored, is_array($token) ? $token : []);

            if (empty($merged['refresh_token'])) {
                // Tidak ada refresh_token → user harus authorize ulang
                throw new Exception('NO_VALID_TOKEN');
            }

            $new = $this->client->fetchAccessTokenWithRefreshToken($merged['refresh_token']);
            if (isset($new['error'])) {
                // Refresh gagal → token tidak valid lagi
                throw new Exception('NO_VALID_TOKEN');
            }

            // Simpan token baru
            $merged = array_merge($merged, $new);
            file_put_contents($this->tokenFile, json_encode($merged));
            $this->client->setAccessToken($merged);
        }
    }

    public function getClient(): Google\Client {
        if (!$this->client instanceof Google\Client) {
            throw new Exception('CLIENT_NOT_INITIALIZED');
        }
        return $this->client;
    }

    public function getServiceDrive(): Google\Service\Drive {
        // Di sini baru diwajibkan token valid
        $this->ensureValidToken();
        return new Google\Service\Drive($this->client);
    }

    public function getRequestAuthorizationUrl(): string {
        if (!$this->client instanceof Google\Client) {
            throw new Exception('CLIENT_NOT_INITIALIZED');
        }
        return $this->client->createAuthUrl();
    }

    public function handleCallback(string $authCode): void {
        if (!$this->client instanceof Google\Client) {
            throw new Exception('CLIENT_NOT_INITIALIZED');
        }

        $token = $this->client->fetchAccessTokenWithAuthCode($authCode);

        if (isset($token['error'])) {
            throw new Exception('AUTH_CODE_EXCHANGE_FAILED');
        }

        // Simpan token + refresh_token (kalau ada)
        file_put_contents($this->tokenFile, json_encode($token));
        $this->client->setAccessToken($token);
    }
}
