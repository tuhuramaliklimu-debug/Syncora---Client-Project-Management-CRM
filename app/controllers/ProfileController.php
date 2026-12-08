<?php
// app/controllers/ProfileController.php — The signed-in user's own profile and password.
// Always works on Auth::id(); there is no user id in the URL to tamper with.

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Auth.php';

class ProfileController {
    private User $user;

    public function __construct() {
        $this->user = new User();
    }

    // ── GET /profile ───────────────────────────────────────────────────────
    public function show(): void {
        $this->render();
    }

    // ── POST /profile ──────────────────────────────────────────────────────
    public function update(): void {
        $me = $this->requireUser();
        Auth::csrfCheck();

        $old = [
            'name'  => trim($_POST['name'] ?? ''),
            'email' => trim($_POST['email'] ?? ''),
            'phone' => trim($_POST['phone'] ?? ''),
        ];
        $errors = [];

        if ($old['name'] === '') {
            $errors['name'] = 'Name is required.';
        } elseif (mb_strlen($old['name']) > 100) {
            $errors['name'] = 'Name must be 100 characters or fewer.';
        }

        if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($old['email']) > 150) {
            $errors['email'] = 'Enter a valid email address.';
        } else {
            $owner = $this->user->findByEmail($old['email']);
            if ($owner && (int)$owner['id'] !== (int)$me['id']) {
                $errors['email'] = 'Another account already uses this email.';
            }
        }

        if ($old['phone'] !== '' && !preg_match('/^[0-9+()\-.\s]{5,30}$/', $old['phone'])) {
            $errors['phone'] = 'Enter a valid phone number (digits, spaces, + - ( ) only).';
        }

        if ($errors) {
            $this->render(['detailErrors' => $errors, 'old' => $old]);
            return;
        }

        $this->user->updateProfile((int)$me['id'], $old['name'], $old['email'], $old['phone'] !== '' ? $old['phone'] : null);
        $_SESSION['user_name'] = $old['name']; // sidebar/topbar read the name from the session

        Auth::setFlash('success', 'Profile updated.');
        Auth::redirect('profile');
    }

    // ── POST /profile/password ─────────────────────────────────────────────
    public function changePassword(): void {
        $me = $this->requireUser();
        Auth::csrfCheck();

        $current = $_POST['current_password'] ?? '';
        $new     = $_POST['new_password'] ?? '';
        $confirm = $_POST['confirm_password'] ?? '';
        $hasPassword = !empty($me['password']); // Google-only accounts have none yet
        $errors = [];

        if ($hasPassword && !password_verify($current, $me['password'])) {
            $errors['current_password'] = 'Current password is incorrect.';
        }
        if (strlen($new) < 8) {
            $errors['new_password'] = 'New password must be at least 8 characters.';
        } elseif ($hasPassword && password_verify($new, $me['password'])) {
            $errors['new_password'] = 'New password must be different from the current one.';
        }
        if ($new !== $confirm) {
            $errors['confirm_password'] = 'Passwords do not match.';
        }

        if ($errors) {
            $this->render(['passwordErrors' => $errors]);
            return;
        }

        $this->user->updatePassword((int)$me['id'], $new);
        session_regenerate_id(true);

        Auth::setFlash('success', $hasPassword ? 'Password changed.' : 'Password set. You can now also log in with email and password.');
        Auth::redirect('profile');
    }

    // ── POST /profile/mcp-token — create (replacing any old one) or revoke ──
    public function mcpToken(): void {
        $me = $this->requireUser();
        Auth::csrfCheck();

        if (($_POST['action'] ?? '') === 'revoke') {
            $this->user->setMcpToken((int)$me['id'], null);
            Auth::setFlash('success', 'MCP token revoked. AI assistants using it can no longer reach your account.');
        } else {
            $token = 'syn_' . bin2hex(random_bytes(24));
            $this->user->setMcpToken((int)$me['id'], $token);
            Auth::setFlash('mcp_token', $token); // shown once on the next page
            Auth::setFlash('success', 'New MCP token created. Copy it now: it will not be shown again.');
        }
        Auth::redirect('profile#mcp');
    }

    // ── Helpers ────────────────────────────────────────────────────────────
    private function requireUser(): array {
        if (!Auth::check()) {
            Auth::redirect('login');
        }
        $me = $this->user->findById((int)Auth::id());
        if (!$me) { // account deleted while logged in
            Auth::logout(); // redirects to login
        }
        return $me;
    }

    private function render(array $vars = []): void {
        $me = $this->requireUser();
        $detailErrors   = $vars['detailErrors'] ?? [];
        $passwordErrors = $vars['passwordErrors'] ?? [];
        $old            = $vars['old'] ?? ['name' => $me['name'], 'email' => $me['email'], 'phone' => $me['phone'] ?? ''];
        http_response_code($detailErrors || $passwordErrors ? 422 : 200);
        require __DIR__ . '/../views/profile/index.php';
    }
}
