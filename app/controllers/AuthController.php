<?php
// app/controllers/AuthController.php — Handles signup, login, logout, and Google OAuth

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/GoogleAuth.php';

class AuthController {
    private User $user;

    public function __construct() {
        $this->user = new User();
    }

    // ── GET /signup ────────────────────────────────────────────────────────
    public function signupForm(): void {
        Auth::redirectIfLogged();
        require __DIR__ . '/../views/auth/signup.php';
    }

    // ── POST /signup ───────────────────────────────────────────────────────
    public function signup(): void {
        Auth::csrfCheck();

        $name     = trim($_POST['name'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $confirm  = $_POST['confirm_password'] ?? '';

        // Validate
        if (!$name || !$email || !$password || !$confirm) {
            $error = 'All fields are required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Enter a valid email address.';
        } elseif (strlen($password) < 8) {
            $error = 'Password must be at least 8 characters.';
        } elseif ($password !== $confirm) {
            $error = 'Passwords do not match.';
        } elseif ($this->user->findByEmail($email)) {
            $error = 'An account with this email already exists.';
        }

        if (isset($error)) {
            require __DIR__ . '/../views/auth/signup.php';
            return;
        }

        $this->user->create($name, $email, $password);
        $user = $this->user->findByEmail($email);
        Auth::login($user);

        Auth::redirect('dashboard');
    }

    // ── GET /login ─────────────────────────────────────────────────────────
    public function loginForm(): void {
        Auth::redirectIfLogged();
        require __DIR__ . '/../views/auth/login.php';
    }

    // ── POST /login ────────────────────────────────────────────────────────
    public function login(): void {
        Auth::csrfCheck();

        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';
        $user     = $this->user->findByEmail($email);

        if (!$user || !$user['password'] || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        Auth::login($user);
        Auth::redirect('dashboard');
    }

    // ── GET /auth/google ───────────────────────────────────────────────────
    public function googleRedirect(): void {
        Auth::redirectIfLogged();

        if (!GoogleAuth::isConfigured()) {
            $error = 'Google login is not configured yet. Please configure your Client ID and Secret in app/config/google.php.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $authUrl = GoogleAuth::getAuthUrl();
        header('Location: ' . $authUrl);
        exit;
    }

    // ── GET /auth/google/callback ──────────────────────────────────────────
    public function googleCallback(): void {
        Auth::redirectIfLogged();

        if (isset($_GET['error'])) {
            $error = 'Google sign-in was cancelled or declined.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $code  = $_GET['code'] ?? '';
        $state = $_GET['state'] ?? '';

        if (!$code || !GoogleAuth::verifyState($state)) {
            $error = 'Invalid or expired Google authentication request. Please try again.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        // 1. Exchange code for access token
        $tokenData = GoogleAuth::getAccessToken($code);
        if (!$tokenData || empty($tokenData['access_token'])) {
            $error = 'Failed to connect with Google. Please check your internet connection or Google credentials.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        // 2. Retrieve user profile
        $googleUser = GoogleAuth::getUserInfo($tokenData['access_token']);
        if (!$googleUser || empty($googleUser['email'])) {
            $error = 'Unable to retrieve your Google profile information.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $googleId = $googleUser['sub'];
        $email    = $googleUser['email'];
        $name     = $googleUser['name'] ?? explode('@', $email)[0];
        $avatar   = $googleUser['picture'] ?? null;

        // 3. Find or create account
        $user = $this->user->findByGoogleId($googleId);

        if (!$user) {
            $user = $this->user->findByEmail($email);
            if ($user) {
                // Link Google ID to existing account
                $this->user->linkGoogleAccount($user['id'], $googleId, $avatar);
                $user = $this->user->findByEmail($email);
            } else {
                // Register new user via Google
                $user = $this->user->createWithGoogle($name, $email, $googleId, $avatar);
            }
        }

        if (!$user) {
            $error = 'Account creation failed. Please try again.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        // 4. Log user in and redirect to dashboard
        Auth::login($user);
        Auth::redirect('dashboard');
    }

    // ── GET /logout ────────────────────────────────────────────────────────
    public function logout(): void {
        Auth::logout();
    }
}
