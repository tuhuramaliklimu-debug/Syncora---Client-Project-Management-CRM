<?php
// app/views/profile/index.php — My profile: account summary, edit details, change/set password.
// Vars: $me (users row), $old, $detailErrors, $passwordErrors

$hasPassword  = !empty($me['password']);
$flashSuccess = Auth::getFlash('success');
$initial      = strtoupper(mb_substr($me['name'], 0, 1));
$roleLabel    = ucfirst($me['role']);
$e = fn(?string $v): string => htmlspecialchars((string)$v);
$fieldError = function (array $errors, string $key) use ($e): string {
    return isset($errors[$key]) ? '<div class="invalid-feedback" id="err-' . $key . '">' . $e($errors[$key]) . '</div>' : '';
};
$invalid = fn(array $errors, string $key): string => isset($errors[$key]) ? 'is-invalid" aria-invalid="true" aria-describedby="err-' . $key : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/profile.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/profile.css') ?>">
    <script src="<?= Auth::base('assets/js/forms.js') ?>" defer></script>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area pf-page">
            <?php if ($flashSuccess): ?>
                <div class="flash-alert flash-alert-success" id="flashAlert" role="status">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?= $e($flashSuccess) ?></span>
                    </div>
                    <button type="button" class="flash-alert-close" aria-label="Dismiss" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <div class="module-header">
                <div class="module-title-group">
                    <h1>My Profile</h1>
                    <p>Manage your personal details and password.</p>
                </div>
            </div>

            <!-- Account summary -->
            <section class="pf-summary" aria-label="Account summary">
                <div class="pf-avatar" aria-hidden="true"><?= $e($initial) ?></div>
                <div class="pf-summary-main">
                    <h2><?= $e($me['name']) ?></h2>
                    <p><?= $e($me['email']) ?></p>
                </div>
                <dl class="pf-facts">
                    <div><dt>Role</dt><dd><span class="pf-role pf-role-<?= $e($me['role']) ?>"><?= $e($roleLabel) ?></span></dd></div>
                    <div><dt>Member since</dt><dd><?= date('M j, Y', strtotime($me['created_at'])) ?></dd></div>
                    <div><dt>Sign-in</dt><dd>
                        <?= $hasPassword ? 'Email &amp; password' : '' ?>
                        <?= $hasPassword && !empty($me['google_id']) ? ' + ' : '' ?>
                        <?= !empty($me['google_id']) ? '<i class="bi bi-google"></i> Google' : '' ?>
                    </dd></div>
                </dl>
            </section>

            <div class="pf-grid">
                <!-- Personal details -->
                <div class="form-card" id="details">
                    <div class="form-card-header">
                        <h2><i class="bi bi-person-vcard" style="color:var(--color-primary); margin-right:6px;"></i> Personal Details</h2>
                    </div>
                    <form method="POST" action="<?= Auth::base('profile') ?>" class="form-card-body" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

                        <div class="form-group">
                            <label class="form-label" for="pfName">Full name <span class="required-star">*</span></label>
                            <input type="text" id="pfName" name="name" maxlength="100" autocomplete="name" required
                                   class="form-input <?= $invalid($detailErrors, 'name') ?>" value="<?= $e($old['name']) ?>">
                            <?= $fieldError($detailErrors, 'name') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="pfEmail">Email <span class="required-star">*</span></label>
                            <input type="email" id="pfEmail" name="email" maxlength="150" autocomplete="email" required
                                   class="form-input <?= $invalid($detailErrors, 'email') ?>" value="<?= $e($old['email']) ?>">
                            <?= $fieldError($detailErrors, 'email') ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="pfPhone">Phone</label>
                            <input type="tel" id="pfPhone" name="phone" maxlength="30" autocomplete="tel"
                                   class="form-input <?= $invalid($detailErrors, 'phone') ?>" value="<?= $e($old['phone']) ?>" placeholder="+880 1XXX-XXXXXX">
                            <?= $fieldError($detailErrors, 'phone') ?>
                        </div>

                        <div class="form-footer">
                            <button type="submit" class="btn-action-primary"><i class="bi bi-check-lg"></i> <span>Save Details</span></button>
                        </div>
                    </form>
                </div>

                <!-- Password -->
                <div class="form-card" id="password">
                    <div class="form-card-header">
                        <h2><i class="bi bi-shield-lock" style="color:var(--color-primary); margin-right:6px;"></i> <?= $hasPassword ? 'Change Password' : 'Set a Password' ?></h2>
                    </div>
                    <form method="POST" action="<?= Auth::base('profile/password') ?>" class="form-card-body" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

                        <?php if ($hasPassword): ?>
                            <div class="form-group">
                                <label class="form-label" for="pfCurrent">Current password <span class="required-star">*</span></label>
                                <input type="password" id="pfCurrent" name="current_password" autocomplete="current-password" required
                                       class="form-input <?= $invalid($passwordErrors, 'current_password') ?>">
                                <?= $fieldError($passwordErrors, 'current_password') ?>
                            </div>
                        <?php else: ?>
                            <p class="pf-note"><i class="bi bi-info-circle"></i> You sign in with Google. Set a password to also sign in with your email.</p>
                        <?php endif; ?>

                        <div class="form-group">
                            <label class="form-label" for="pfNew">New password <span class="required-star">*</span></label>
                            <input type="password" id="pfNew" name="new_password" minlength="8" autocomplete="new-password" required
                                   class="form-input <?= $invalid($passwordErrors, 'new_password') ?>">
                            <?= $fieldError($passwordErrors, 'new_password') ?: '<span class="pf-hint">At least 8 characters.</span>' ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="pfConfirm">Confirm new password <span class="required-star">*</span></label>
                            <input type="password" id="pfConfirm" name="confirm_password" autocomplete="new-password" required
                                   class="form-input <?= $invalid($passwordErrors, 'confirm_password') ?>">
                            <?= $fieldError($passwordErrors, 'confirm_password') ?>
                        </div>

                        <div class="form-footer">
                            <button type="submit" class="btn-action-primary"><i class="bi bi-key"></i> <span><?= $hasPassword ? 'Change Password' : 'Set Password' ?></span></button>
                        </div>
                    </form>
                </div>

                <!-- AI assistant (MCP) -->
                <?php
                $mcpToken  = Auth::getFlash('mcp_token');
                $hasMcp    = !empty($me['mcp_token_hash']);
                $ini       = php_ini_loaded_file();
                $phpExe    = $ini && is_file(dirname($ini) . '/php.exe') ? dirname($ini) . DIRECTORY_SEPARATOR . 'php.exe' : 'php';
                $serverPhp = str_replace('/', DIRECTORY_SEPARATOR, ROOT . '/mcp/server.php');
                $tokenText = $mcpToken ?? 'PASTE-YOUR-TOKEN-HERE';
                $desktopCfg = json_encode(['mcpServers' => ['syncora' => [
                    'command' => $phpExe, 'args' => [$serverPhp], 'env' => ['SYNCORA_MCP_TOKEN' => $tokenText],
                ]]], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
                $cliCmd = 'claude mcp add syncora --env SYNCORA_MCP_TOKEN=' . $tokenText . ' -- "' . $phpExe . '" "' . $serverPhp . '"';
                ?>
                <div class="form-card" id="mcp">
                    <div class="form-card-header">
                        <h2><i class="bi bi-robot" style="color:var(--color-primary); margin-right:6px;"></i> AI Assistant (MCP)</h2>
                        <span class="pf-hint"><?= $hasMcp ? '<i class="bi bi-check-circle"></i> Token active' : 'Not connected' ?></span>
                    </div>
                    <div class="form-card-body">
                        <p class="pf-note">
                            <i class="bi bi-info-circle"></i>
                            Connect an AI assistant such as Claude Desktop or Claude Code to Syncora.
                            <?= in_array($me['role'], ['freelancer', 'admin'], true)
                                ? 'Ask it to create client onboarding forms or project surveys; they are saved as drafts under <strong>Forms</strong> for you to review and publish.'
                                : 'It can list the forms your freelancer published for you and send your answers.' ?>
                            The assistant acts as you, with exactly your permissions.
                        </p>

                        <?php if ($mcpToken): ?>
                            <div id="mcpNew">
                                <label class="form-label" for="mcpToken">Your new token (shown once)</label>
                                <input id="mcpToken" type="text" class="form-input" readonly value="<?= htmlspecialchars($mcpToken) ?>" onclick="this.select()">
                                <span class="pf-hint">Treat it like a password. It is hidden as soon as you copy it here or below.</span>
                                <button type="button" class="btn-secondary" id="mcpHide" style="margin-top:0.5rem;"><i class="bi bi-eye-slash"></i> <span>Hide token</span></button>
                            </div>
                        <?php endif; ?>

                        <label class="form-label" style="margin-top:1rem;" for="mcpDesktop">Claude Desktop: add to <code>claude_desktop_config.json</code></label>
                        <textarea id="mcpDesktop" class="form-textarea" rows="9" readonly onclick="this.select()" style="font-family:monospace; font-size:0.78rem;"><?= htmlspecialchars($desktopCfg) ?></textarea>

                        <label class="form-label" style="margin-top:1rem;" for="mcpCli">Claude Code: run in a terminal</label>
                        <input id="mcpCli" type="text" class="form-input" readonly onclick="this.select()" style="font-family:monospace; font-size:0.78rem;" value="<?= htmlspecialchars($cliCmd) ?>">

                        <div class="form-footer" style="gap:0.5rem;">
                            <?php if ($hasMcp): ?>
                                <form method="POST" action="<?= Auth::base('profile/mcp-token') ?>"
                                      data-confirm="Revoke your MCP token? Assistants using it will stop working." data-confirm-label="Revoke" data-confirm-tone="danger">
                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="action" value="revoke">
                                    <button type="submit" class="btn-secondary"><i class="bi bi-x-circle"></i> <span>Revoke</span></button>
                                </form>
                            <?php endif; ?>
                            <form method="POST" action="<?= Auth::base('profile/mcp-token') ?>"
                                  <?= $hasMcp ? 'data-confirm="Create a new token? The old one stops working." data-confirm-label="Create new token"' : '' ?>>
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="action" value="generate">
                                <button type="submit" class="btn-action-primary"><i class="bi bi-key"></i> <span><?= $hasMcp ? 'Create New Token' : 'Create Token' ?></span></button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>

<script>
function toggleSidebar() { document.getElementById('appSidebar').classList.toggle('open'); }

// New MCP token: hide it everywhere once copied (each field holds the whole token) or on "Hide token".
(function () {
    const box = document.getElementById('mcpNew');
    if (!box) return;
    const token  = document.getElementById('mcpToken').value;
    const fields = ['mcpToken', 'mcpDesktop', 'mcpCli'].map(id => document.getElementById(id));
    function hide() {
        // defaultValue too, so the token also leaves the markup (value attribute / textarea text).
        fields.forEach(f => { f.defaultValue = f.value = f.value.split(token).join('PASTE-YOUR-TOKEN-HERE'); });
        box.innerHTML = '<p class="pf-hint"><i class="bi bi-eye-slash"></i> Token hidden. It still works; if you lost it, create a new one.</p>';
    }
    // setTimeout: let the browser finish copying the selected text before it changes.
    fields.forEach(f => f.addEventListener('copy', () => setTimeout(hide, 0), { once: true }));
    document.getElementById('mcpHide').addEventListener('click', hide);
})();
</script>
</body>
</html>
