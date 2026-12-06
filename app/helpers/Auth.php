<?php
// app/helpers/Auth.php — Session helpers

require_once __DIR__ . '/../config/Database.php';

class Auth {
    // Start session once
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            session_start();
        }
    }

    // Base URL — strips /Syncora/public from SCRIPT_NAME automatically
    public static function base(string $path = ''): string {
        $base = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/'); // e.g. /Syncora/public
        return $base . '/' . ltrim($path, '/');
    }

    // Redirect using a relative path
    public static function redirect(string $path): void {
        header('Location: ' . self::base($path));
        exit;
    }

    // Log user in
    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
        self::$verified        = true;
    }

    private static ?bool $verified = null; // per-request cache of the account check

    // Check if logged in — and that the account is still active
    public static function check(): bool {
        self::start();
        if (!isset($_SESSION['user_id'])) {
            return false;
        }
        return self::$verified ??= self::refreshFromDatabase();
    }

    // Re-read status/role/name once per request, so an admin's suspension or role
    // change applies on the user's next click instead of their next login.
    private static function refreshFromDatabase(): bool {
        $stmt = Database::connect()->prepare('SELECT name, role, status FROM users WHERE id = ?');
        $stmt->execute([(int)$_SESSION['user_id']]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row || $row['status'] !== 'active') {
            if (!headers_sent()) {
                session_regenerate_id(true);
            }
            $_SESSION = ['flash' => ['error' => 'Your account has been suspended. Please contact the administrator.']];
            return false;
        }

        $_SESSION['user_role'] = $row['role'];
        $_SESSION['user_name'] = $row['name'];
        return true;
    }

    // Get current user ID
    public static function id(): ?int {
        self::start();
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    // Get current user name
    public static function name(): string {
        self::start();
        return $_SESSION['user_name'] ?? 'User';
    }

    // Get current role
    public static function role(): string {
        self::start();
        return $_SESSION['user_role'] ?? '';
    }

    // Redirect authenticated users away from auth pages
    public static function redirectIfLogged(): void {
        if (self::check()) {
            self::redirect('dashboard');
        }
    }

    // Logout
    public static function logout(): void {
        self::start();
        $_SESSION = [];
        session_destroy();
        self::redirect('login');
    }

    // Generate and store CSRF token
    public static function csrfToken(): string {
        self::start();
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    // Validate CSRF token from POST
    public static function csrfCheck(): void {
        self::start();
        $sessionToken = $_SESSION['csrf_token'] ?? '';
        $postToken    = $_POST['csrf_token'] ?? '';

        if (empty($sessionToken) || empty($postToken) || !hash_equals($sessionToken, $postToken)) {
            http_response_code(403);
            die('Invalid CSRF token.');
        }
    }

    // Set a flash message
    public static function setFlash(string $key, string $message): void {
        self::start();
        $_SESSION['flash'][$key] = $message;
    }

    // Get and clear a flash message
    public static function getFlash(string $key): ?string {
        self::start();
        if (isset($_SESSION['flash'][$key])) {
            $msg = $_SESSION['flash'][$key];
            unset($_SESSION['flash'][$key]);
            return $msg;
        }
        return null;
    }

    // Check if a flash message exists
    public static function hasFlash(string $key): bool {
        self::start();
        return isset($_SESSION['flash'][$key]);
    }
}
