<?php
// app/views/clients/create.php — Add New Client Form

$val = function(string $key, string $default = '') use ($old): string {
    return htmlspecialchars($old[$key] ?? $default);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add New Client — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
</head>
<body>

<div class="app-layout">
    <!-- Left Sidebar -->
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <!-- Navigation Breadcrumb Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:0.35rem;">
                        <a href="<?= Auth::base('clients') ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-arrow-left"></i> Back to Clients
                        </a>
                    </div>
                    <h1>Add New Client</h1>
                    <p>Register a new client profile to associate with upcoming projects, tasks, and invoices.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card" style="max-width: 860px;">
                <div class="form-card-header">
                    <h2><i class="bi bi-person-plus" style="color:var(--color-primary); margin-right:6px;"></i> Client Information</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked with <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('clients/create') ?>" class="form-card-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">

                    <!-- 1. Basic Info Section -->
                    <div class="form-section-title"><i class="bi bi-person-badge"></i> Primary Contact & Company</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="clientName">
                                Client Name <span class="required-star">*</span>
                            </label>
                            <input type="text" id="clientName" name="name" 
                                   class="form-input <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                   placeholder="e.g. Sarah Jenkins" 
                                   value="<?= $val('name') ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="companyName">Company / Organization</label>
                            <input type="text" id="companyName" name="company_name" 
                                   class="form-input" 
                                   placeholder="e.g. Apex Digital Studios" 
                                   value="<?= $val('company_name') ?>">
                        </div>
                    </div>

                    <!-- 2. Contact Details Section -->
                    <div class="form-section-title"><i class="bi bi-envelope-at"></i> Communication & Web</div>

                    <div class="form-row-3">
                        <div class="form-group">
                            <label class="form-label" for="clientEmail">
                                Email Address <span class="required-star">*</span>
                            </label>
                            <input type="email" id="clientEmail" name="email" 
                                   class="form-input <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                   placeholder="sarah@example.com" 
                                   value="<?= $val('email') ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="clientPhone">Phone Number</label>
                            <input type="tel" id="clientPhone" name="phone" 
                                   class="form-input" 
                                   placeholder="+1 (555) 234-5678" 
                                   value="<?= $val('phone') ?>">
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="clientWebsite">Website</label>
                            <input type="url" id="clientWebsite" name="website" 
                                   class="form-input" 
                                   placeholder="https://example.com" 
                                   value="<?= $val('website') ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label class="form-label" for="clientAddress">Physical / Billing Address</label>
                        <textarea id="clientAddress" name="address" rows="2" class="form-textarea" 
                                  placeholder="123 Innovation Way, Suite 400, Austin, TX 78701"><?= $val('address') ?></textarea>
                    </div>

                    <!-- 3. Status & Portal Access Section -->
                    <div class="form-section-title"><i class="bi bi-shield-lock"></i> Account Status & Portal Access</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="clientStatus">Account Status</label>
                            <select id="clientStatus" name="status" class="form-select">
                                <option value="active" <?= $val('status', 'active') === 'active' ? 'selected' : '' ?>>Active (Currently working with)</option>
                                <option value="inactive" <?= $val('status') === 'inactive' ? 'selected' : '' ?>>Inactive (Dormant / On Hold)</option>
                                <option value="archived" <?= $val('status') === 'archived' ? 'selected' : '' ?>>Archived (Past client)</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="clientUserId">Link Portal Login (Optional)</label>
                            <select id="clientUserId" name="client_user_id" class="form-select">
                                <option value="">-- No linked login account --</option>
                                <?php foreach ($portalUsers as $u): ?>
                                    <option value="<?= $u['id'] ?>" <?= $val('client_user_id') == $u['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($u['name']) ?> (<?= htmlspecialchars($u['email']) ?> - <?= ucfirst($u['role']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="form-help">Links this client to a registered portal user so they can view their projects.</div>
                        </div>
                    </div>

                    <!-- 4. Notes Section -->
                    <div class="form-section-title"><i class="bi bi-sticky"></i> Internal Notes & Preferences</div>

                    <div class="form-group">
                        <label class="form-label" for="clientNotes">Private Notes (Freelancer Only)</label>
                        <textarea id="clientNotes" name="notes" rows="3" class="form-textarea" 
                                  placeholder="Add special instructions, preferred payment schedules, communication habits..."><?= $val('notes') ?></textarea>
                    </div>

                    <!-- Form Actions -->
                    <div class="form-footer">
                        <a href="<?= Auth::base('clients') ?>" class="btn-secondary">
                            <i class="bi bi-x"></i> Cancel
                        </a>
                        <button type="submit" class="btn-action-primary">
                            <i class="bi bi-check-lg"></i>
                            <span>Save Client</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script>
function toggleSidebar() {
    const sidebar = document.getElementById('appSidebar');
    if (sidebar) sidebar.classList.toggle('open');
}
</script>

</body>
</html>
