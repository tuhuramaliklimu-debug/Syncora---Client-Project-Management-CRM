<?php
// app/views/clients/view.php — Client Profile & Associated Records

$initials = strtoupper(substr($client['name'], 0, 2));
$createdDate = date('M j, Y', strtotime($client['created_at']));

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($client['name']) ?> — Client Profile — Syncora</title>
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
                <a href="<?= Auth::base('clients') ?>" class="btn-secondary" style="padding:0.35rem 0.75rem; font-size:0.82rem;">
                    <i class="bi bi-arrow-left"></i> All Clients
                </a>
            </div>

            <!-- Client Hero Card -->
            <div class="client-hero-card">
                <div class="client-hero-info">
                    <div class="client-hero-avatar"><?= $initials ?></div>
                    <div class="client-hero-meta">
                        <h1><?= htmlspecialchars($client['name']) ?></h1>
                        <div class="client-hero-tags">
                            <?php if (!empty($client['company_name'])): ?>
                                <span class="hero-company-tag"><i class="bi bi-building"></i> <?= htmlspecialchars($client['company_name']) ?></span>
                            <?php endif; ?>
                            <span class="badge-client-status badge-client-<?= htmlspecialchars($client['status']) ?>">
                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                <?= ucfirst(htmlspecialchars($client['status'])) ?>
                            </span>
                            <span style="font-size:0.8rem; color:var(--color-muted);">
                                Client since <?= $createdDate ?>
                            </span>
                        </div>
                    </div>
                </div>

                <div class="module-actions">
                    <a href="<?= Auth::base('clients/edit?id=' . $client['id']) ?>" class="btn-secondary">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </a>
                    <a href="<?= Auth::base('projects/create?client_id=' . $client['id']) ?>" class="btn-action-primary">
                        <i class="bi bi-folder-plus"></i> New Project
                    </a>
                    <form method="POST" action="<?= Auth::base('clients/delete') ?>" style="display:inline; margin:0;"
                          onsubmit="return confirm('Permanently delete client \'<?= htmlspecialchars(addslashes($client['name'])) ?>\'?');">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= $client['id'] ?>">
                        <button type="submit" class="btn-icon-sm btn-delete" title="Delete Client" style="width:38px; height:38px;">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>
            </div>

            <!-- Client Specific Stat Metrics -->
            <div class="stats-grid">
                <!-- Total Projects -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Projects</span>
                        <div class="stat-icon accent-blue"><i class="bi bi-folder2-open"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($clientStats['total_projects']) ?></div>
                    <div class="stat-meta">
                        <span style="color:var(--color-success); font-weight:600;"><?= $clientStats['completed_projects'] ?> completed</span>, 
                        <?= $clientStats['active_projects'] ?> active
                    </div>
                </div>

                <!-- Total Invoiced -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Billed</span>
                        <div class="stat-icon accent-cream"><i class="bi bi-receipt"></i></div>
                    </div>
                    <div class="stat-value"><?= Money::format((float)$clientStats['total_billed']) ?></div>
                    <div class="stat-meta"><i class="bi bi-cash-stack"></i> All issued invoices</div>
                </div>

                <!-- Total Paid -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Paid</span>
                        <div class="stat-icon accent-green"><i class="bi bi-check2-circle"></i></div>
                    </div>
                    <div class="stat-value"><?= Money::format((float)$clientStats['total_paid']) ?></div>
                    <div class="stat-meta"><i class="bi bi-arrow-down-left" style="color:var(--color-success)"></i> Settled payments</div>
                </div>

                <!-- Outstanding Balance -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Outstanding Due</span>
                        <div class="stat-icon accent-peach"><i class="bi bi-clock-history"></i></div>
                    </div>
                    <div class="stat-value" style="<?= $clientStats['balance_due'] > 0 ? 'color:var(--color-danger);' : '' ?>">
                        <?= Money::format((float)$clientStats['balance_due']) ?>
                    </div>
                    <div class="stat-meta">
                        <?php if ($clientStats['balance_due'] > 0): ?>
                            <span style="color:var(--color-danger); font-weight:600;"><i class="bi bi-exclamation-circle"></i> Payment pending</span>
                        <?php else: ?>
                            <span style="color:var(--color-success);"><i class="bi bi-check2"></i> All settled</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Profile & History Grid -->
            <div class="client-profile-grid">
                <!-- Left Column: Contact & Details -->
                <div>
                    <!-- Contact Information Card -->
                    <div class="profile-card">
                        <h3><i class="bi bi-person-lines-fill" style="color:var(--color-primary)"></i> Contact Details</h3>
                        <div class="detail-list">
                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-envelope"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Email Address</div>
                                    <div class="detail-value">
                                        <a href="mailto:<?= htmlspecialchars($client['email']) ?>">
                                            <?= htmlspecialchars($client['email']) ?>
                                        </a>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-telephone"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Phone Number</div>
                                    <div class="detail-value">
                                        <?= !empty($client['phone']) ? htmlspecialchars($client['phone']) : '<span class="text-muted">Not provided</span>' ?>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-globe"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Website</div>
                                    <div class="detail-value">
                                        <?php if (!empty($client['website'])): ?>
                                            <a href="<?= htmlspecialchars($client['website']) ?>" target="_blank" rel="noopener">
                                                <?= htmlspecialchars($client['website']) ?> <i class="bi bi-box-arrow-up-right" style="font-size:0.75rem;"></i>
                                            </a>
                                        <?php else: ?>
                                            <span class="text-muted">Not provided</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="detail-item">
                                <div class="detail-icon"><i class="bi bi-geo-alt"></i></div>
                                <div class="detail-content">
                                    <div class="detail-label">Billing Address</div>
                                    <div class="detail-value">
                                        <?= !empty($client['address']) ? nl2br(htmlspecialchars($client['address'])) : '<span class="text-muted">Not provided</span>' ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Portal Access Card -->
                    <div class="profile-card">
                        <h3><i class="bi bi-shield-check" style="color:var(--color-primary)"></i> Client Portal Access</h3>
                        <?php if (!empty($client['client_user_id']) && !empty($client['portal_user_name'])): ?>
                            <div style="background:#F0FDF4; border:1px solid #BBF7D0; border-radius:var(--radius-md); padding:0.85rem; font-size:0.84rem; color:#166534;">
                                <div style="display:flex; align-items:center; gap:0.4rem; font-weight:600; margin-bottom:0.25rem;">
                                    <i class="bi bi-check-circle-fill"></i> Portal Account Linked
                                </div>
                                <div><strong><?= htmlspecialchars($client['portal_user_name']) ?></strong></div>
                                <div style="color:#15803D;"><?= htmlspecialchars($client['portal_user_email']) ?></div>
                            </div>
                        <?php else: ?>
                            <div style="background:#F8FAFC; border:1px solid var(--color-border); border-radius:var(--radius-md); padding:0.85rem; font-size:0.82rem; color:var(--color-muted);">
                                <?php
                                $invitePending = !empty($client['invite_expires_at']) && strtotime($client['invite_expires_at']) > time();
                                $inviteLink    = Auth::getFlash('invite_link');
                                ?>
                                <?php if ($invitePending): ?>
                                    <i class="bi bi-envelope-paper"></i> Invite sent to <strong><?= htmlspecialchars($client['email']) ?></strong>,
                                    waiting for the client to accept (link valid until <?= date('M j, Y', strtotime($client['invite_expires_at'])) ?>).
                                <?php else: ?>
                                    <i class="bi bi-info-circle"></i> No portal account yet. Invite the client so they can follow their projects,
                                    pay invoices and send change requests.
                                <?php endif; ?>

                                <?php if ($inviteLink): ?>
                                    <label for="inviteLink" style="display:block; margin-top:0.6rem; font-weight:600; color:var(--color-text);">Invite link (shown once):</label>
                                    <input id="inviteLink" type="text" class="form-control" readonly value="<?= htmlspecialchars($inviteLink) ?>"
                                           onclick="this.select()" style="font-size:0.78rem; margin-top:0.25rem;">
                                <?php endif; ?>

                                <form method="POST" action="<?= Auth::base('clients/invite') ?>" style="margin-top:0.6rem;">
                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                    <input type="hidden" name="id" value="<?= (int)$client['id'] ?>">
                                    <button type="submit" class="btn-action-primary" style="font-size:0.82rem;">
                                        <i class="bi bi-send"></i> <?= $invitePending ? 'Resend Invite' : 'Invite to Portal' ?>
                                    </button>
                                </form>
                                <div style="margin-top:0.5rem;">
                                    <a href="<?= Auth::base('clients/edit?id=' . $client['id']) ?>" style="color:var(--color-primary); font-weight:600; text-decoration:none;">
                                        Or link an existing account in Edit &rarr;
                                    </a>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Private Notes Card -->
                    <div class="profile-card">
                        <h3><i class="bi bi-sticky" style="color:var(--color-primary)"></i> Internal Notes</h3>
                        <?php if (!empty($client['notes'])): ?>
                            <div style="font-size:0.88rem; color:var(--color-text); line-height:1.6; white-space:pre-wrap; background:#FFFDEB; border:1px solid #FEF08A; padding:0.85rem; border-radius:var(--radius-md);">
                                <?= htmlspecialchars($client['notes']) ?>
                            </div>
                        <?php else: ?>
                            <p style="font-size:0.84rem; color:var(--color-muted); margin:0;">
                                No private notes entered for this client.
                            </p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Right Column: Associated Projects & Invoices -->
                <div>
                    <!-- Projects Card -->
                    <div class="table-card" style="margin-bottom:1.5rem;">
                        <div class="table-card-header">
                            <h2 class="table-card-title">
                                <i class="bi bi-folder2-open" style="color:var(--color-primary);"></i>
                                <span>Projects (<?= count($projects) ?>)</span>
                            </h2>
                            <a href="<?= Auth::base('projects/create?client_id=' . $client['id']) ?>" 
                               class="btn-secondary" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                                <i class="bi bi-plus-lg"></i> New Project
                            </a>
                        </div>

                        <?php if (empty($projects)): ?>
                            <div class="empty-state" style="padding:2rem 1rem;">
                                <i class="bi bi-folder-x" style="font-size:2rem;"></i>
                                <div class="empty-state-title">No projects yet</div>
                                <p class="empty-state-desc">Create a project for <?= htmlspecialchars($client['name']) ?> to begin tracking work.</p>
                                <a href="<?= Auth::base('projects/create?client_id=' . $client['id']) ?>" class="btn-action-primary">
                                    <i class="bi bi-plus-lg"></i>
                                    <span>Create Project</span>
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Project</th>
                                            <th>Status</th>
                                            <th>Progress</th>
                                            <th>Budget</th>
                                            <th>Deadline</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($projects as $project): ?>
                                            <tr>
                                                <td>
                                                    <a href="<?= Auth::base('projects/' . $project['id']) ?>" style="font-weight:600; color:var(--color-text); text-decoration:none;">
                                                        <?= htmlspecialchars($project['title']) ?>
                                                    </a>
                                                    <div style="font-size:0.75rem; color:var(--color-muted); margin-top:2px;">
                                                        <?= (int)$project['completed_tasks'] ?>/<?= (int)$project['total_tasks'] ?> tasks complete
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge-status badge-<?= htmlspecialchars($project['status']) ?>">
                                                        <?= str_replace('_', ' ', htmlspecialchars($project['status'])) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <div style="display:flex; align-items:center; gap:0.5rem;">
                                                        <div class="progress-track">
                                                            <div class="progress-fill <?= (float)$project['progress'] >= 100 ? 'done' : '' ?>" 
                                                                 style="width: <?= min(100, (float)$project['progress']) ?>%;"></div>
                                                        </div>
                                                        <span style="font-size:0.75rem; font-weight:600; color:var(--color-muted);">
                                                            <?= round((float)$project['progress']) ?>%
                                                        </span>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span style="font-weight:600; color:var(--color-text);">
                                                        <?= Money::format((float)$project['budget']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span style="font-size:0.84rem; color:var(--color-muted);">
                                                        <?= !empty($project['deadline']) ? date('M j, Y', strtotime($project['deadline'])) : '—' ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Invoices Card -->
                    <div class="table-card">
                        <div class="table-card-header">
                            <h2 class="table-card-title">
                                <i class="bi bi-receipt" style="color:var(--color-primary);"></i>
                                <span>Invoices (<?= count($invoices) ?>)</span>
                            </h2>
                            <a href="<?= Auth::base('invoices/create?client_id=' . $client['id']) ?>" 
                               class="btn-secondary" style="font-size:0.8rem; padding:0.35rem 0.75rem;">
                                <i class="bi bi-plus-lg"></i> New Invoice
                            </a>
                        </div>

                        <?php if (empty($invoices)): ?>
                            <div class="empty-state" style="padding:2rem 1rem;">
                                <i class="bi bi-receipt-cutoff" style="font-size:2rem;"></i>
                                <div class="empty-state-title">No invoices issued</div>
                                <p class="empty-state-desc">No billing invoices have been issued to this client yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>Invoice #</th>
                                            <th>Project</th>
                                            <th>Issued / Due</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($invoices as $inv): ?>
                                            <tr>
                                                <td style="font-weight:600;">
                                                    <a href="<?= Auth::base('invoices/' . $inv['id']) ?>" style="color:var(--color-primary-dk); text-decoration:none;">
                                                        <?= htmlspecialchars($inv['invoice_number']) ?>
                                                    </a>
                                                </td>
                                                <td><?= htmlspecialchars($inv['project_title']) ?></td>
                                                <td>
                                                    <div style="font-size:0.84rem; color:var(--color-text);">
                                                        <?= date('M j, Y', strtotime($inv['issue_date'])) ?>
                                                    </div>
                                                    <div style="font-size:0.75rem; color:var(--color-muted);">
                                                        Due: <?= date('M j, Y', strtotime($inv['due_date'])) ?>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span style="font-weight:600; color:var(--color-text);">
                                                        <?= Money::format((float)$inv['total_amount']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge-status badge-<?= htmlspecialchars($inv['status']) ?>">
                                                        <?= str_replace('_', ' ', htmlspecialchars($inv['status'])) ?>
                                                    </span>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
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
