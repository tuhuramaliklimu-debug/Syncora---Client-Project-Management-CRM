<?php
// app/controllers/AuthController.php — Handles signup, login, logout, role selection, and Google OAuth

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/GoogleAuth.php';

class AuthController {
    private const INACTIVE_MESSAGE = 'This account has been suspended. Please contact the administrator.';

    private User $user;

    public function __construct() {
        $this->user = new User();
    }

    // ── GET /portal or /select-role ────────────────────────────────────────
    public function selectRole(): void {
        Auth::redirectIfLogged();
        require __DIR__ . '/../views/auth/select-role.php';
    }

    // ── GET /signup ────────────────────────────────────────────────────────
    public function signupForm(): void {
        Auth::redirectIfLogged();
        $selectedRole = $this->sanitizeRole($_GET['role'] ?? 'freelancer');
        require __DIR__ . '/../views/auth/signup.php';
    }

    // ── POST /signup ───────────────────────────────────────────────────────
    public function signup(): void {
        Auth::csrfCheck();

        $name         = trim($_POST['name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $password     = $_POST['password'] ?? '';
        $confirm      = $_POST['confirm_password'] ?? '';
        $selectedRole = $this->sanitizeRole($_POST['role'] ?? 'freelancer');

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

        $created = $this->user->create($name, $email, $password, $selectedRole);
        $user    = $created ? $this->user->findByEmail($email) : false;

        if (!$user) {
            $error = 'Account creation failed. Please try again.';
            require __DIR__ . '/../views/auth/signup.php';
            return;
        }

        Auth::login($user);

        Auth::redirect('dashboard');
    }

    // ── GET /login ─────────────────────────────────────────────────────────
    public function loginForm(): void {
        Auth::redirectIfLogged();
        $selectedRole = $this->sanitizeRole($_GET['role'] ?? 'freelancer');
        $error        = Auth::getFlash('error'); // e.g. "account suspended" after a forced sign-out
        require __DIR__ . '/../views/auth/login.php';
    }

    // ── POST /login ────────────────────────────────────────────────────────
    public function login(): void {
        Auth::csrfCheck();

        $email        = trim($_POST['email'] ?? '');
        $password     = $_POST['password'] ?? '';
        $selectedRole = $this->sanitizeRole($_POST['role'] ?? 'freelancer');
        $user         = $this->user->findByEmail($email);

        if (!$user || !$user['password'] || !password_verify($password, $user['password'])) {
            $error = 'Invalid email or password.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        if ($user['status'] !== 'active') {
            $error = self::INACTIVE_MESSAGE;
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        // Verify role identity matching (unless admin)
        if ($user['role'] !== 'admin' && $user['role'] !== $selectedRole) {
            $roleLabel = match ($user['role']) {
                'freelancer' => 'User (Freelancer)',
                'client'     => 'Client',
                'customer'   => 'Customer',
                default      => ucfirst($user['role']),
            };
            $error = "This account is registered as a $roleLabel. Please switch the role above to log in.";
            $selectedRole = $user['role'];
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        Auth::login($user);
        Auth::redirect('dashboard');
    }

    // ── GET /auth/google ───────────────────────────────────────────────────
    public function googleRedirect(): void {
        Auth::redirectIfLogged();
        $role = $this->sanitizeRole($_GET['role'] ?? 'freelancer');

        if (!GoogleAuth::isConfigured()) {
            $error = 'Google login is not configured yet. Please configure your Client ID and Secret in app/config/google.php.';
            $selectedRole = $role;
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        $authUrl = GoogleAuth::getAuthUrl($role);
        header('Location: ' . $authUrl);
        exit;
    }

    // ── GET /auth/google/callback ──────────────────────────────────────────
    public function googleCallback(): void {
        Auth::redirectIfLogged();
        $selectedRole = $_SESSION['google_oauth_role'] ?? 'freelancer';
        unset($_SESSION['google_oauth_role']);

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
                // Register new user via Google with selected role
                $user = $this->user->createWithGoogle($name, $email, $googleId, $avatar, $selectedRole);
            }
        }

        if (!$user) {
            $error = 'Account creation failed. Please try again.';
            require __DIR__ . '/../views/auth/login.php';
            return;
        }

        if ($user['status'] !== 'active') {
            $error = self::INACTIVE_MESSAGE;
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

    // ── GET /invite?token=… — client portal invite ────────────────────────
    public function inviteForm(): void {
        Auth::start();
        $token = (string)($_GET['token'] ?? '');
        $this->renderInvite($token);
    }

    // ── POST /invite — create / connect the account and link it ───────────
    public function acceptInvite(): void {
        Auth::csrfCheck();
        $token   = (string)($_POST['token'] ?? '');
        $clients = new Client();
        $invite  = $clients->findByInvite($token);
        if (!$invite) {
            $this->renderInvite($token);
            return;
        }

        $existing = $this->user->findByEmail($invite['email']);
        $mode     = $this->inviteMode($invite, $existing);
        $error    = null;

        if ($mode === 'signup') {
            $name     = trim($_POST['name'] ?? '');
            $password = $_POST['password'] ?? '';
            if ($name === '' || mb_strlen($name) > 100) {
                $error = 'Enter your name (up to 100 characters).';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== ($_POST['confirm_password'] ?? '')) {
                $error = 'Passwords do not match.';
            } elseif (!$this->user->create($name, $invite['email'], $password, 'client')) {
                $error = 'Account creation failed. Please try again.';
            } else {
                $existing = $this->user->findByEmail($invite['email']);
            }
        } elseif ($mode === 'login') {
            if (!$existing['password'] || !password_verify($_POST['password'] ?? '', $existing['password'])) {
                $error = 'Incorrect password.';
            }
        } elseif ($mode !== 'confirm') {
            $this->renderInvite($token);  // wrong_user / wrong_role / suspended: nothing to submit
            return;
        }

        if ($error !== null || !$existing) {
            $this->renderInvite($token, $error ?? 'Something went wrong. Please try again.');
            return;
        }

        if (!$clients->acceptInvite((int)$invite['id'], (int)$existing['id'])) {
            $this->renderInvite($token, 'This invite was already used. Ask your freelancer for a new one.');
            return;
        }
        Auth::login($existing);
        Auth::setFlash('success', 'Your portal account is linked. You can now follow your projects with ' . $invite['owner_name'] . '.');
        Auth::redirect('dashboard');
    }

    /** What the invite page should ask for: signup, login, confirm, wrong_user, wrong_role or suspended. */
    private function inviteMode(array $invite, array|false $existing): string {
        if (Auth::check() && (!$existing || Auth::id() !== (int)$existing['id'])) {
            return 'wrong_user';
        }
        if (!$existing) {
            return 'signup';
        }
        if (!in_array($existing['role'], ['client', 'customer'], true)) {
            return 'wrong_role';
        }
        if ($existing['status'] !== 'active') {
            return 'suspended';
        }
        return Auth::check() ? 'confirm' : 'login';
    }

    private function renderInvite(string $token, ?string $error = null): void {
        $invite = (new Client())->findByInvite($token);
        $mode   = $invite ? $this->inviteMode($invite, $this->user->findByEmail($invite['email'])) : 'invalid';
        require __DIR__ . '/../views/auth/invite.php';
    }

    // ── Helper: validate & sanitize role ───────────────────────────────────
    private function sanitizeRole(string $role): string {
        return in_array($role, ['freelancer', 'client', 'customer'], true) ? $role : 'freelancer';
    }
}
