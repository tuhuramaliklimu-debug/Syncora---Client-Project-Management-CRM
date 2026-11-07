<?php
// app/views/auth/login.php — Login form

require_once __DIR__ . '/../../helpers/Auth.php';
Auth::start();
$token     = Auth::csrfToken();
$action    = Auth::base('login');
$signupUrl = Auth::base('signup');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log In — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/auth.css') ?>">
</head>
<body>

<div class="auth-card">

    <div class="auth-logo">Syncora</div>
    <p class="auth-subtitle">Welcome back — log in to continue</p>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= $action ?>">
        <input type="hidden" name="csrf_token" value="<?= $token ?>">

        <div class="mb-3">
            <label class="form-label">Email Address</label>
            <input type="email" name="email" class="form-control"
                   placeholder="jane@example.com"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Password</label>
            <div class="input-group">
                <input type="password" name="password" id="loginPass" class="form-control"
                       placeholder="Your password" required>
                <button type="button" class="toggle-pass" onclick="togglePass('loginPass', this)">👁</button>
            </div>
        </div>

        <button type="submit" class="btn-primary">Log In</button>
    </form>

    <p class="auth-link">Don't have an account? <a href="<?= $signupUrl ?>">Sign up</a></p>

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

