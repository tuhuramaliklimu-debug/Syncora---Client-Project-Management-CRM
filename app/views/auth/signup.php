<?php
// app/views/auth/signup.php — Signup form

require_once __DIR__ . '/../../helpers/Auth.php';
Auth::start();
$token   = Auth::csrfToken();
$action  = Auth::base('signup');
$loginUrl = Auth::base('login');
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
    <p class="auth-subtitle">Create your free account</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">

        <div class="mb-3">
            <label class="form-label">Full Name</label>
            <input type="text" name="name" class="form-control"
                   placeholder="Jane Doe"
                   value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   placeholder="jane@example.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" name="password" id="signupPass" class="form-control"
                       placeholder="Min. 8 characters" required>
                <button type="button" class="toggle-pass" onclick="togglePass('signupPass', this)">👁</button>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirm Password</label>
            <div class="input-group">
                <input type="password" name="confirm_password" id="confirmPass" class="form-control"
                       placeholder="Repeat password" required>
                <button type="button" class="toggle-pass" onclick="togglePass('confirmPass', this)">👁</button>
            </div>
        </div>

        <button type="submit" class="btn-primary">Create Account</button>
    </form>

    <p class="auth-link">Already have an account? <a href="<?= $loginUrl ?>">Log in</a></p>

</div>

<script>
function togglePass(id, btn) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
    btn.textContent = input.type === 'password' ? '👁' : '🙈';
}
</script>

</body>
</html>

