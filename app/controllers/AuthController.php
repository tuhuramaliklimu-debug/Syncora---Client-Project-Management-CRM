<?php
// app/controllers/AuthController.php — Handles signup, login, logout

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Auth.php';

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

        header('Location: /dashboard');
        exit;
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

        if (!$user || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        Auth::login($user);
        header('Location: /dashboard');
        exit;
    }

    // ── GET /logout ────────────────────────────────────────────────────────
    public function logout(): void {
        Auth::logout();
    }
}

