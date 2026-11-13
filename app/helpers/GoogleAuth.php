<?php
// app/helpers/GoogleAuth.php — Google OAuth 2.0 Client Helper

require_once __DIR__ . '/Auth.php';

class GoogleAuth {
    private static ?array $config = null;

    /**
     * Load Google credentials from config
     */
    public static function getConfig(): array {
        if (self::$config === null) {
            $configFile = __DIR__ . '/../config/google.php';
            self::$config = file_exists($configFile) ? require $configFile : [];
        }
        return self::$config;
    }

    public static function getClientId(): string {
        $cfg = self::getConfig();
        return trim($cfg['client_id'] ?? '');
    }

    public static function getClientSecret(): string {
        $cfg = self::getConfig();
        return trim($cfg['client_secret'] ?? '');
    }

    /**
     * Determine absolute redirect URI dynamically
     */
    public static function getRedirectUri(): string {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
            ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        return $protocol . $host . Auth::base('auth/google/callback');
    }

    /**
     * Check if client credentials have been configured
     */
    public static function isConfigured(): bool {
        $id  = self::getClientId();
        $sec = self::getClientSecret();

        return !empty($id)
            && !empty($sec)
            && $id !== 'YOUR_GOOGLE_CLIENT_ID'
            && $sec !== 'YOUR_GOOGLE_CLIENT_SECRET';
    }

    /**
     * Generate Google authorization URL with CSRF state token
     */
    public static function getAuthUrl(?string $role = null): string {
        Auth::start();
        $state = bin2hex(random_bytes(16));
        $_SESSION['google_oauth_state'] = $state;

        if ($role && in_array($role, ['freelancer', 'client', 'customer'], true)) {
            $_SESSION['google_oauth_role'] = $role;
        }

        $params = [
            'client_id'     => self::getClientId(),
            'redirect_uri'  => self::getRedirectUri(),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'access_type'   => 'online',
            'prompt'        => 'select_account',
        ];

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params);
    }

    /**
     * Verify the returned OAuth state against session
     */
    public static function verifyState(string $state): bool {
        Auth::start();
        $saved = $_SESSION['google_oauth_state'] ?? '';
        unset($_SESSION['google_oauth_state']);
        return !empty($saved) && hash_equals($saved, $state);
    }

    /**
     * Exchange authorization code for access token
     */
    public static function getAccessToken(string $code): array|false {
        $payload = [
            'code'          => $code,
            'client_id'     => self::getClientId(),
            'client_secret' => self::getClientSecret(),
            'redirect_uri'  => self::getRedirectUri(),
            'grant_type'    => 'authorization_code',
        ];

        $response = self::httpRequest('https://oauth2.googleapis.com/token', $payload, true);
        if (!$response) {
            return false;
        }

        $data = json_decode($response, true);
        return (!empty($data['access_token'])) ? $data : false;
    }

    /**
     * Fetch user profile using access token
     */
    public static function getUserInfo(string $accessToken): array|false {
        $headers = ['Authorization: Bearer ' . $accessToken];
        $response = self::httpRequest('https://www.googleapis.com/oauth2/v3/userinfo', [], false, $headers);

        if (!$response) {
            return false;
        }

        $data = json_decode($response, true);
        return (!empty($data['sub']) && !empty($data['email'])) ? $data : false;
    }

    /**
     * Helper to make HTTP requests via cURL with SSL resilience
     */
    private static function httpRequest(string $url, array $postData = [], bool $isPost = false, array $headers = []): string|false {
        $ch = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        if ($isPost) {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
        }

        if (!empty($headers)) {
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        }

        // On local Windows XAMPP environments, check for CA bundle
        $caBundle = ini_get('curl.cainfo');
        if (empty($caBundle) || !file_exists($caBundle)) {
            // Check common XAMPP certificate path
            $xamppCert = 'C:/xampp/apache/bin/curl-ca-bundle.crt';
            if (file_exists($xamppCert)) {
                curl_setopt($ch, CURLOPT_CAINFO, $xamppCert);
            }
        }

        $output = curl_exec($ch);

        // If SSL certificate verification fails on local developer setup, retry gracefully
        if ($output === false && curl_errno($ch) === 60) {
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            $output = curl_exec($ch);
        }

        curl_close($ch);
        return $output;
    }
}

