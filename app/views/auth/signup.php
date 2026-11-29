<?php
// app/views/auth/signup.php — Signup form with Clean Role selection

require_once __DIR__ . '/../../helpers/Auth.php';
Auth::start();
$token        = Auth::csrfToken();
$action       = Auth::base('signup');
$loginUrl     = Auth::base('login');
$selectedRole = $selectedRole ?? 'freelancer';

$roleDescriptions = [
    'freelancer' => 'Create your User workspace',
    'client'     => 'Create your Client project portal account',
    'customer'   => 'Create your Customer service account',
];
$currentSubtitle = $roleDescriptions[$selectedRole] ?? $roleDescriptions['freelancer'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign Up — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/auth.css') ?>">
</head>
<body>

<div class="auth-card">

    <div class="auth-logo">Syncora</div>
    <p class="auth-subtitle" id="authSubtitle"><?= htmlspecialchars($currentSubtitle) ?></p>

    <!-- Clean Segmented Role Buttons -->
    <div class="role-toggle-group" id="roleToggleGroup">
        <button type="button" class="role-btn <?= $selectedRole === 'freelancer' ? 'active' : '' ?>"
                data-role="freelancer"
                onclick="selectRole('freelancer')">
            <svg viewBox="0 0 24 24"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
            <span>User</span>
        </button>
        <button type="button" class="role-btn <?= $selectedRole === 'client' ? 'active' : '' ?>"
                data-role="client"
                onclick="selectRole('client')">
            <svg viewBox="0 0 24 24"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect><path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path></svg>
            <span>Client</span>
        </button>
        <button type="button" class="role-btn <?= $selectedRole === 'customer' ? 'active' : '' ?>"
                data-role="customer"
                onclick="selectRole('customer')">
            <svg viewBox="0 0 24 24"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            <span>Customer</span>
        </button>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>" autocomplete="off">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">
        <input type="hidden" name="role" id="roleInput" value="<?= htmlspecialchars($selectedRole) ?>">

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control"
                   placeholder="Enter your full name"
                   autocomplete="off"
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   placeholder="Enter your email"
                   autocomplete="off" readonly onfocus="this.removeAttribute('readonly');"
                   value="" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" name="password" id="signupPass" class="form-control"
                       placeholder="Min. 8 characters"
                       autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');"
                       value="" required>
                <button type="button" class="toggle-pass" onclick="togglePass('signupPass', this)">👁</button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
                <input type="password" name="confirm_password" id="confirmPass" class="form-control"
                       placeholder="Repeat password"
                       autocomplete="new-password" readonly onfocus="this.removeAttribute('readonly');"
                       value="" required>
                <button type="button" class="toggle-pass" onclick="togglePass('confirmPass', this)">👁</button>
            </div>
        </div>

        <button type="submit" class="btn-primary" id="signupBtn">Create User Account</button>
    </form>

    <div class="auth-divider">
        <span>or</span>
    </div>

    <a href="<?= Auth::base('auth/google?role=' . urlencode($selectedRole)) ?>" id="googleAuthBtn" class="btn-google">
        <svg viewBox="0 0 24 24" width="20" height="20">
            <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
            <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
            <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
            <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
        </svg>
        <span>Sign up with Google</span>
    </a>

    <p class="auth-link">Already have an account? <a href="<?= $loginUrl ?>" id="loginLink">Log in</a></p>

</div>

<script>
const roleMeta = {
    freelancer: {
        title: 'Create User Account',
        subtitle: 'Create your User workspace',
    },
    client: {
        title: 'Create Client Account',
        subtitle: 'Create your Client project portal account',
    },
    customer: {
        title: 'Create Customer Account',
        subtitle: 'Create your Customer service account',
    }
};

const baseGoogleUrl = <?= json_encode(Auth::base('auth/google')) ?>;
const baseLoginUrl  = <?= json_encode(Auth::base('login')) ?>;

function selectRole(role) {
    document.querySelectorAll('.role-btn').forEach(btn => {
        btn.classList.toggle('active', btn.getAttribute('data-role') === role);
    });

    document.getElementById('roleInput').value = role;

    const meta = roleMeta[role] || roleMeta.freelancer;
    document.getElementById('signupBtn').textContent = meta.title;
    document.getElementById('authSubtitle').textContent = meta.subtitle;

    // Update Google & Login links with selected role
    document.getElementById('googleAuthBtn').href = baseGoogleUrl + '?role=' + encodeURIComponent(role);
    document.getElementById('loginLink').href = baseLoginUrl + '?role=' + encodeURIComponent(role);
}

// Initialise on load
selectRole(<?= json_encode($selectedRole) ?>);

function togglePass(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}
</script>

</body>
</html>
