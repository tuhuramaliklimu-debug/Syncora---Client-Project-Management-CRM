<?php
// app/views/leads/view.php — Lead Profile, Pipeline Stages & Deal Details

$leadId      = (int)$lead['id'];
$leadName    = htmlspecialchars($lead['name']);
$initials    = strtoupper(substr($lead['name'], 0, 2));
$createdDate = date('M j, Y', strtotime($lead['created_at']));
$updatedDate = date('M j, Y, g:i a', strtotime($lead['updated_at']));
$value       = (float)($lead['estimated_value'] ?? 0);
$status      = $lead['status'] ?? 'new';
$isConverted = $status === 'converted';
$isRejected  = $status === 'rejected';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Pipeline sequential stages for the stepper
$pipelineSteps = [
    'new'           => ['label' => 'New Lead',      'icon' => 'bi-envelope-plus'],
    'contacted'     => ['label' => 'Contacted',     'icon' => 'bi-telephone-outbound'],
    'discussion'    => ['label' => 'In Discussion', 'icon' => 'bi-chat-dots'],
    'proposal_sent' => ['label' => 'Proposal Sent', 'icon' => 'bi-file-earmark-text'],
    'converted'     => ['label' => 'Converted',     'icon' => 'bi-trophy'],
];

$stepKeys = array_keys($pipelineSteps);
$currentStepIdx = array_search($status, $stepKeys, true);
if ($currentStepIdx === false) {
    $currentStepIdx = -1; // e.g. if rejected
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $leadName ?> — Lead Profile — Syncora</title>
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
            <!-- Flash Alerts -->
            <?php if ($flashSuccess): ?>
                <div class="flash-alert flash-alert-success" id="flashAlert">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <i class="bi bi-check-circle-fill"></i>
                        <span><?= htmlspecialchars($flashSuccess) ?></span>
                    </div>
                    <button type="button" class="flash-alert-close" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <?php if ($flashError): ?>
                <div class="flash-alert flash-alert-error" id="flashAlert">
                    <div style="display:flex; align-items:center; gap:0.5rem;">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <span><?= htmlspecialchars($flashError) ?></span>
                    </div>
                    <button type="button" class="flash-alert-close" onclick="document.getElementById('flashAlert').remove()">&times;</button>
                </div>
            <?php endif; ?>

            <!-- Navigation Breadcrumb -->
            <div style="display:flex; align-items:center; gap:0.5rem; margin-bottom:1.25rem;">
                <a href="<?= Auth::base('leads') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-arrow-left"></i> All Leads
                </a>
                <a href="<?= Auth::base('leads?view=board') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-kanban"></i> Pipeline Board
                </a>
            </div>

            <!-- Lead Hero Card -->
            <div class="client-hero-card">
                <div class="client-hero-info">
                    <div class="client-hero-avatar" style="background:#EBF3FF; color:#2563EB;">
                        <?= $initials ?>
                    </div>
                    <div class="client-hero-meta">
                        <h1><?= $leadName ?></h1>
                        <div class="client-hero-tags">
                            <?php if (!empty($lead['company'])): ?>
                                <span class="hero-company-tag"><i class="bi bi-building"></i> <?= htmlspecialchars($lead['company']) ?></span>
                            <?php endif; ?>
                            <span class="badge-stage badge-stage-<?= $status ?>">
                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                <?= Lead::STAGES[$status] ?? ucfirst($status) ?>
                            </span>
                            <span class="source-pill">
                                <i class="bi bi-funnel"></i> <?= htmlspecialchars($lead['source'] ?? 'Direct') ?>
                            </span>
                            <span style="font-size:0.8rem; color:var(--color-muted);">
                                Lead #<?= $leadId ?> &bull; Created <?= $createdDate ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="module-actions">
                    <?php if (!$isConverted): ?>
                        <button type="button" class="btn-action-primary" onclick="openConvertModal()" style="background:#059669; border-color:#059669;">
                            <i class="bi bi-person-check-fill"></i> Convert to Client
                        </button>
                    <?php else: ?>
                        <a href="<?= Auth::base('clients/view?id=' . $lead['client_id']) ?>" class="btn-action-primary">
                            <i class="bi bi-arrow-up-right-circle"></i> Open Client Profile
                        </a>
                    <?php endif; ?>

                    <a href="<?= Auth::base('leads/edit?id=' . $leadId) ?>" class="btn-secondary">
                        <i class="bi bi-pencil"></i> Edit Lead
                    </a>

                    <form method="POST" action="<?= Auth::base('leads/delete') ?>" style="display:inline; margin:0;"
                          onsubmit="return confirm('Permanently delete lead \'<?= htmlspecialchars(addslashes($lead['name'])) ?>\'?');">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= $leadId ?>">
                        <button type="submit" class="btn-icon-sm btn-delete" title="Delete Lead" style="width:38px; height:38px;">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Converted Banner (if already converted) -->
            <?php if ($isConverted && !empty($lead['client_id'])): ?>
                <div class="converted-banner">
                    <div class="converted-banner-text">
                        <i class="bi bi-check-circle-fill"></i>
                        <div>
                            <h4>Opportunity Converted into Client</h4>
                            <p>This lead was converted into client account: <strong><?= htmlspecialchars($lead['client_name'] ?? 'Client #' . $lead['client_id']) ?></strong></p>
                        </div>
                    </div>
                    <a href="<?= Auth::base('clients/view?id=' . $lead['client_id']) ?>" class="btn-action-primary" style="background:#059669; font-size:0.85rem; padding:0.45rem 0.9rem;">
                        View Client Details &rarr;
                    </a>
                </div>
            <?php endif; ?>

            <!-- Pipeline Stage Progress Stepper -->
            <div class="stage-stepper">
                <div class="stage-stepper-title">
                    <h3><i class="bi bi-bar-chart-steps" style="color:var(--color-primary); margin-right:6px;"></i> Sales Pipeline Progression</h3>
                    
                    <!-- Fast Stage Changer Dropdown -->
                    <form method="POST" action="<?= Auth::base('leads/status') ?>" style="margin:0; display:flex; align-items:center; gap:0.5rem;">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= $leadId ?>">
                        <input type="hidden" name="redirect" value="leads/view?id=<?= $leadId ?>">
                        <span style="font-size:0.8rem; color:var(--color-muted);">Change Stage:</span>
                        <select name="status" class="form-select" style="padding:0.35rem 0.65rem; font-size:0.82rem; width:auto;" onchange="this.form.submit()">
                            <?php foreach (Lead::STAGES as $stKey => $stLabel): ?>
                                <option value="<?= $stKey ?>" <?= $status === $stKey ? 'selected' : '' ?>>
                                    <?= $stLabel ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                </div>

                <div class="stepper-track">
                    <div class="stepper-line"></div>
                    <?php 
                        $stepNumber = 1;
                        foreach ($pipelineSteps as $sKey => $sInfo): 
                            $isCompleted = ($currentStepIdx !== -1 && $stepNumber - 1 < $currentStepIdx) || $isConverted;
                            $isCurrent   = ($status === $sKey);
                            $class = $isCurrent ? 'current' : ($isCompleted ? 'completed' : '');
                    ?>
                        <form method="POST" action="<?= Auth::base('leads/status') ?>" class="step-item <?= $class ?>" style="margin:0;">
                            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                            <input type="hidden" name="id" value="<?= $leadId ?>">
                            <input type="hidden" name="status" value="<?= $sKey ?>">
                            <input type="hidden" name="redirect" value="leads/view?id=<?= $leadId ?>">
                            <button type="submit" style="background:none; border:none; padding:0; cursor:pointer; display:flex; flex-direction:column; align-items:center; width:100%;">
                                <div class="step-circle">
                                    <?php if ($isCompleted && !$isCurrent): ?>
                                        <i class="bi bi-check-lg"></i>
                                    <?php else: ?>
                                        <i class="bi <?= $sInfo['icon'] ?>"></i>
                                    <?php endif; ?>
                                </div>
                                <span class="step-label"><?= $sInfo['label'] ?></span>
                            </button>
                        </form>
                    <?php 
                        $stepNumber++;
                        endforeach; 
                    ?>
                </div>

                <?php if ($isRejected): ?>
                    <div style="margin-top:1rem; padding:0.65rem 1rem; background:#FEF2F2; border:1px solid #FEE2E2; border-radius:8px; display:flex; align-items:center; gap:0.5rem; color:#991B1B; font-size:0.85rem;">
                        <i class="bi bi-x-circle-fill"></i>
                        <span>This lead is marked as <strong>Rejected / Lost</strong>.</span>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Lead Details Grid -->
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap:1.5rem; margin-bottom:1.5rem;">
                
                <!-- 1. Deal & Pipeline Overview Card -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h3><i class="bi bi-graph-up-arrow"></i> Opportunity Overview</h3>
                    </div>
                    <div class="profile-card-body">
                        <div class="info-row">
                            <span class="info-label">Estimated Deal Value</span>
                            <span class="info-value" style="font-size:1.1rem; font-weight:700; color:#1E293B;">
                                <?= Money::format((float)$value) ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Current Pipeline Stage</span>
                            <span class="info-value">
                                <span class="badge-stage badge-stage-<?= $status ?>">
                                    <?= Lead::STAGES[$status] ?? ucfirst($status) ?>
                                </span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Acquisition Source</span>
                            <span class="info-value">
                                <span class="source-pill"><?= htmlspecialchars($lead['source'] ?? 'Direct') ?></span>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Lead Owner</span>
                            <span class="info-value"><?= htmlspecialchars($lead['owner_name'] ?? Auth::name()) ?></span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Last Activity</span>
                            <span class="info-value"><?= $updatedDate ?></span>
                        </div>
                    </div>
                </div>

                <!-- 2. Contact Information Card -->
                <div class="profile-card">
                    <div class="profile-card-header">
                        <h3><i class="bi bi-person-lines-fill"></i> Contact Information</h3>
                    </div>
                    <div class="profile-card-body">
                        <div class="info-row">
                            <span class="info-label">Contact Person</span>
                            <span class="info-value" style="font-weight:600;"><?= $leadName ?></span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Company / Org</span>
                            <span class="info-value">
                                <?= !empty($lead['company']) ? htmlspecialchars($lead['company']) : '<span style="color:#94A3B8;">None specified</span>' ?>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Email Address</span>
                            <span class="info-value">
                                <a href="mailto:<?= htmlspecialchars($lead['email']) ?>" style="color:var(--color-primary); text-decoration:none;">
                                    <i class="bi bi-envelope"></i> <?= htmlspecialchars($lead['email']) ?>
                                </a>
                            </span>
                        </div>

                        <div class="info-row">
                            <span class="info-label">Phone Number</span>
                            <span class="info-value">
                                <?php if (!empty($lead['phone'])): ?>
                                    <a href="tel:<?= htmlspecialchars($lead['phone']) ?>" style="color:var(--color-text); text-decoration:none;">
                                        <i class="bi bi-telephone"></i> <?= htmlspecialchars($lead['phone']) ?>
                                    </a>
                                <?php else: ?>
                                    <span style="color:#94A3B8;">None specified</span>
                                <?php endif; ?>
                            </span>
                        </div>

                        <?php if (!empty($lead['client_id'])): ?>
                        <div class="info-row">
                            <span class="info-label">Linked Client</span>
                            <span class="info-value">
                                <a href="<?= Auth::base('clients/view?id=' . $lead['client_id']) ?>" style="color:#059669; font-weight:600; text-decoration:none;">
                                    <i class="bi bi-building-check"></i> <?= htmlspecialchars($lead['client_name'] ?? 'Client #' . $lead['client_id']) ?>
                                </a>
                            </span>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- Discussion Notes Card -->
            <div class="profile-card">
                <div class="profile-card-header" style="display:flex; align-items:center; gap:0.75rem; justify-content:space-between; flex-wrap:wrap; margin-bottom:1rem;">
                    <h3 style="margin:0;"><i class="bi bi-card-text"></i> Scope, Context & Discussion Notes</h3>
                    <a href="<?= Auth::base('leads/edit?id=' . $leadId) ?>" class="btn-secondary" style="font-size:0.78rem; padding:0.25rem 0.6rem;">
                        <i class="bi bi-pencil"></i> Edit Notes
                    </a>
                </div>
                <div class="profile-card-body">
                    <?php if (!empty($lead['notes'])): ?>
                        <div style="font-size:0.9rem; line-height:1.65; color:#334155; white-space:pre-wrap;"><?= htmlspecialchars($lead['notes']) ?></div>
                    <?php else: ?>
                        <p style="color:#94A3B8; font-style:italic; margin:0;">No discussion notes or scope details recorded yet. Click "Edit Notes" to add requirements.</p>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Convert to Client Modal -->
<div class="syncora-modal-backdrop" id="convertModal">
    <div class="syncora-modal">
        <div class="syncora-modal-header">
            <h3><i class="bi bi-person-check-fill" style="color:#059669; margin-right:6px;"></i> Convert Lead to Client</h3>
            <button type="button" class="flash-alert-close" onclick="closeConvertModal()">&times;</button>
        </div>

        <form method="POST" action="<?= Auth::base('leads/convert') ?>">
            <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
            <input type="hidden" name="id" value="<?= $leadId ?>">

            <div class="syncora-modal-body">
                <p style="font-size:0.9rem; color:#475569; margin-bottom:1.25rem; line-height:1.5;">
                    Converting <strong><?= $leadName ?></strong> will advance this deal to <em>Won / Converted</em> and register or link an active Client profile for project delivery and invoicing.
                </p>

                <div style="margin-bottom:1.25rem;">
                    <label class="form-label">Conversion Option</label>
                    <div style="display:flex; flex-direction:column; gap:0.5rem;">
                        <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.88rem; cursor:pointer;">
                            <input type="radio" name="conversion_mode" value="new" checked onchange="toggleClientSelect(false)">
                            <span><strong>Create New Client</strong> (from this lead's name, company, email & phone)</span>
                        </label>

                        <?php if (!empty($userClients)): ?>
                        <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.88rem; cursor:pointer;">
                            <input type="radio" name="conversion_mode" value="existing" onchange="toggleClientSelect(true)">
                            <span><strong>Link to Existing Client</strong></span>
                        </label>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($userClients)): ?>
                <div class="form-group" id="existingClientGroup" style="display:none;">
                    <label class="form-label" for="existingClientId">Select Existing Client Organization</label>
                    <select name="existing_client_id" id="existingClientId" class="form-select">
                        <option value="">Choose an existing client...</option>
                        <?php foreach ($userClients as $uc): ?>
                            <option value="<?= $uc['id'] ?>">
                                <?= htmlspecialchars($uc['name']) ?> <?= !empty($uc['company_name']) ? '(' . htmlspecialchars($uc['company_name']) . ')' : '' ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <div style="background:#F8FAFC; border:1px solid #E2E8F0; border-radius:8px; padding:0.85rem; font-size:0.82rem; color:#64748B;">
                    <i class="bi bi-info-circle" style="color:var(--color-primary); margin-right:4px;"></i>
                    Lead notes and contact details will be automatically synchronized into the client account.
                </div>
            </div>

            <div class="syncora-modal-footer">
                <button type="button" class="btn-secondary" onclick="closeConvertModal()">Cancel</button>
                <button type="submit" class="btn-action-primary" style="background:#059669; border-color:#059669;">
                    <i class="bi bi-check-circle"></i> Confirm Conversion
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function openConvertModal() {
    document.getElementById('convertModal').classList.add('open');
}

function closeConvertModal() {
    document.getElementById('convertModal').classList.remove('open');
}

function toggleClientSelect(show) {
    const group = document.getElementById('existingClientGroup');
    if (group) {
        group.style.display = show ? 'block' : 'none';
    }
}

// Auto open modal if URL hash is #convert
if (window.location.hash === '#convert') {
    openConvertModal();
}
</script>

</body>
</html>
