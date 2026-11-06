<?php
// app/helpers/Auth.php — Session helpers

class Auth {
    // Start session once
    public static function start(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    // Log user in
    public static function login(array $user): void {
        self::start();
        session_regenerate_id(true);
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_name'] = $user['name'];
        $_SESSION['user_role'] = $user['role'];
    }

    // Check if logged in
    public static function check(): bool {
        self::start();
        return isset($_SESSION['user_id']);
    }

    // Get current role
    public static function role(): string {
        return $_SESSION['user_role'] ?? '';
    }

    // Redirect authenticated users away from auth pages
    public static function redirectIfLogged(): void {
        if (self::check()) {
            header('Location: /dashboard');
            exit;
        }
    }

    // Logout
    public static function logout(): void {
        self::start();
        session_destroy();
        header('Location: /login');
        exit;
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
        if (!hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'] ?? '')) {
            http_response_code(403);
            die('Invalid CSRF token.');
        }
    }
}

