<?php
// app/views/leads/edit.php — Edit Lead & Sales Opportunity Form

$leadId = (int)$lead['id'];
$val = function(string $key, string $default = '') use ($old): string {
    return htmlspecialchars($old[$key] ?? $default);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Lead #<?= $leadId ?> — <?= htmlspecialchars($lead['name']) ?> — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/leads.css') ?>">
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
                        <a href="<?= Auth::base('leads/view?id=' . $leadId) ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            <i class="bi bi-arrow-left"></i> View Lead
                        </a>
                        <a href="<?= Auth::base('leads') ?>" class="btn-secondary" style="padding:0.3rem 0.65rem; font-size:0.8rem;">
                            All Leads
                        </a>
                    </div>
                    <h1>Edit Lead: <?= htmlspecialchars($lead['name']) ?></h1>
                    <p>Update opportunity parameters, stage status, and contact details.</p>
                </div>
            </div>

            <!-- Form Card -->
            <div class="form-card" style="max-width: 860px;">
                <div class="form-card-header">
                    <h2><i class="bi bi-pencil-square" style="color:var(--color-primary); margin-right:6px;"></i> Update Opportunity Information</h2>
                    <span style="font-size:0.8rem; color:var(--color-muted);">Fields marked with <span class="required-star">*</span> are required</span>
                </div>

                <form method="POST" action="<?= Auth::base('leads/edit') ?>" class="form-card-body">
                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                    <input type="hidden" name="id" value="<?= $leadId ?>">

                    <!-- 1. Contact & Company -->
                    <div class="form-section-title"><i class="bi bi-person-badge"></i> Contact & Organization</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="leadName">
                                Contact Person / Lead Name <span class="required-star">*</span>
                            </label>
                            <input type="text" id="leadName" name="name" 
                                   class="form-input <?= isset($errors['name']) ? 'is-invalid' : '' ?>" 
                                   value="<?= $val('name') ?>" required>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="company">Company / Organization</label>
                            <input type="text" id="company" name="company" 
                                   class="form-input" 
                                   value="<?= $val('company') ?>">
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="email">
                                Email Address <span class="required-star">*</span>
                            </label>
                            <input type="email" id="email" name="email" 
                                   class="form-input <?= isset($errors['email']) ? 'is-invalid' : '' ?>" 
                                   value="<?= $val('email') ?>" required>
                            <?php if (isset($errors['email'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['email']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" 
                                   class="form-input" 
                                   value="<?= $val('phone') ?>">
                        </div>
                    </div>

                    <!-- 2. Deal & Pipeline Information -->
                    <div class="form-section-title"><i class="bi bi-graph-up-arrow"></i> Deal & Pipeline Details</div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="estimatedValue">
                                Estimated Deal Value (<?= htmlspecialchars(Money::symbol()) ?>)
                            </label>
                            <div style="position:relative;">
                                <span style="position:absolute; left:0.85rem; top:50%; transform:translateY(-50%); font-weight:600; color:var(--color-muted);"><?= htmlspecialchars(Money::symbol()) ?></span>
                                <input type="number" id="estimatedValue" name="estimated_value" step="0.01" min="0"
                                       class="form-input <?= isset($errors['estimated_value']) ? 'is-invalid' : '' ?>" 
                                       style="padding-left: 2rem;"
                                       value="<?= $val('estimated_value', '0.00') ?>">
                            </div>
                            <?php if (isset($errors['estimated_value'])): ?>
                                <div class="invalid-feedback"><?= htmlspecialchars($errors['estimated_value']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="form-group">
                            <label class="form-label" for="status">Sales Pipeline Stage</label>
                            <select id="status" name="status" class="form-select">
                                <?php foreach (Lead::STAGES as $stKey => $stLabel): ?>
                                    <option value="<?= $stKey ?>" <?= ($old['status'] ?? 'new') === $stKey ? 'selected' : '' ?>>
                                        <?= $stLabel ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label class="form-label" for="source">Lead Source</label>
                            <select id="source" name="source" class="form-select" onchange="toggleCustomSource(this.value)">
                                <option value="">Select a source...</option>
                                <?php 
                                    $currentSource = $old['source'] ?? '';
                                    $isPreset = in_array($currentSource, $sources, true);
                                ?>
                                <?php foreach ($sources as $src): ?>
                                    <option value="<?= htmlspecialchars($src) ?>" <?= $currentSource === $src ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($src) ?>
                                    </option>
                                <?php endforeach; ?>
                                <?php if (!$isPreset && !empty($currentSource)): ?>
                                    <option value="<?= htmlspecialchars($currentSource) ?>" selected><?= htmlspecialchars($currentSource) ?></option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="form-group" id="customSourceGroup" style="display: <?= ($old['source'] ?? '') === 'Other' ? 'block' : 'none' ?>;">
                            <label class="form-label" for="customSource">Specify Source</label>
                            <input type="text" id="customSource" name="custom_source" 
                                   class="form-input" 
                                   placeholder="e.g. Podcast, Community" 
                                   value="<?= $val('custom_source') ?>">
                        </div>
                    </div>

                    <!-- 3. Notes & Context -->
                    <div class="form-section-title"><i class="bi bi-chat-left-text"></i> Scope, Context & Notes</div>

                    <div class="form-group">
                        <label class="form-label" for="notes">Discussion Notes & Requirements</label>
                        <textarea id="notes" name="notes" class="form-textarea" rows="4"><?= $val('notes') ?></textarea>
                    </div>

                    <!-- Form Footer Buttons -->
                    <div class="form-footer">
                        <a href="<?= Auth::base('leads/view?id=' . $leadId) ?>" class="btn-secondary">Cancel</a>
                        <button type="submit" class="btn-action-primary">
                            <i class="bi bi-check-lg"></i>
                            <span>Save Changes</span>
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>

<script>
function toggleCustomSource(val) {
    const customGroup = document.getElementById('customSourceGroup');
    if (val === 'Other') {
        customGroup.style.display = 'block';
    } else {
        customGroup.style.display = 'none';
    }
}
</script>

</body>
</html>
