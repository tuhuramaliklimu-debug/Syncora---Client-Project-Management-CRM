<?php
// app/views/auth/invite.php — Client portal invite: set a password (or log in) to link the account.
// Expects: $invite (array|null), $mode (invalid|signup|login|confirm|wrong_user|wrong_role|suspended),
//          $token, $error (string|null)

$e = fn($v) => htmlspecialchars((string)$v, ENT_QUOTES);
$button = ['signup' => 'Create My Portal Login', 'login' => 'Log In and Connect', 'confirm' => 'Connect My Account'][$mode] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="referrer" content="no-referrer">
    <title>Client Portal Invite — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/auth.css') ?>">
</head>
<body>

<div class="auth-card">
    <div class="auth-logo">Syncora</div>

    <?php if ($mode === 'invalid'): ?>
        <p class="auth-subtitle">Client portal invite</p>
        <div class="alert alert-danger">This invite link is invalid, has expired or was already used. Ask your freelancer to send a new one.</div>
        <p class="auth-link"><a href="<?= Auth::base('login?role=client') ?>">Go to client login</a></p>
    <?php else: ?>
        <p class="auth-subtitle">
            <strong><?= $e($invite['owner_name']) ?></strong> invited you to the client portal
            <?= $invite['company_name'] ? 'for <strong>' . $e($invite['company_name']) . '</strong>' : '' ?>
            to follow your projects, invoices, files and change requests.
        </p>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= $e($error) ?></div>
        <?php endif; ?>

        <?php if ($mode === 'wrong_user'): ?>
            <div class="alert alert-danger">You are logged in with a different account. Log out, then open this invite link again.</div>
            <p class="auth-link"><a href="<?= Auth::base('logout') ?>">Log out</a></p>
        <?php elseif ($mode === 'wrong_role'): ?>
            <div class="alert alert-danger">The email <?= $e($invite['email']) ?> belongs to a non-client account. Ask your freelancer to invite a different email.</div>
        <?php elseif ($mode === 'suspended'): ?>
            <div class="alert alert-danger">The account for <?= $e($invite['email']) ?> is suspended. Please contact the administrator.</div>
        <?php else: ?>
            <form method="POST" action="<?= Auth::base('invite') ?>" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                <input type="hidden" name="token" value="<?= $e($token) ?>">

                <div class="mb-3">
                    <label class="form-label">Email Address</label>
                    <input type="email" class="form-control" value="<?= $e($invite['email']) ?>" readonly>
                </div>

                <?php if ($mode === 'signup'): ?>
                    <div class="mb-3">
                        <label class="form-label" for="invName">Full Name</label>
                        <input type="text" id="invName" name="name" class="form-control" maxlength="100" required
                               value="<?= $e($_POST['name'] ?? $invite['name']) ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="invPass">Choose a Password</label>
                        <input type="password" id="invPass" name="password" class="form-control" minlength="8"
                               placeholder="Min. 8 characters" autocomplete="new-password" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="invConfirm">Confirm Password</label>
                        <input type="password" id="invConfirm" name="confirm_password" class="form-control" minlength="8"
                               placeholder="Repeat password" autocomplete="new-password" required>
                    </div>
                <?php elseif ($mode === 'login'): ?>
                    <p class="auth-subtitle">You already have a Syncora account. Enter its password to connect it.</p>
                    <div class="mb-3">
                        <label class="form-label" for="invPass">Password</label>
                        <input type="password" id="invPass" name="password" class="form-control"
                               autocomplete="current-password" required>
                    </div>
                    <p class="auth-subtitle" style="font-size:0.8rem;">
                        Signed up with Google? <a href="<?= Auth::base('login/google?role=client') ?>">Log in with Google</a>, then open this invite link again.
                    </p>
                <?php else: /* confirm */ ?>
                    <p class="auth-subtitle">You are logged in as this account. Connect it to accept the invite.</p>
                <?php endif; ?>

                <button type="submit" class="btn-primary"><?= $e($button) ?></button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</div>

</body>
</html>
