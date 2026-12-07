<?php
// app/views/clients/index.php — Client Directory Listing

$currentStatus = $_GET['status'] ?? '';
$searchQuery   = $_GET['search'] ?? '';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Avatar color helper
function getClientAvatarColor(int $id): string {
    $colors = ['avatar-pastel-1', 'avatar-pastel-2', 'avatar-pastel-3', 'avatar-pastel-4', 'avatar-pastel-5'];
    return $colors[$id % count($colors)];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Clients — Syncora</title>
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

            <!-- Module Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <h1>Clients Directory</h1>
                    <p>Manage your client accounts, contact information, project history, and billing records.</p>
                </div>
                <div class="module-actions">
                    <a href="<?= Auth::base('clients/create') ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>Add New Client</span>
                    </a>
                </div>
            </div>

            <!-- Stats Metric Cards -->
            <div class="stats-grid">
                <!-- Total Clients -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Clients</span>
                        <div class="stat-icon accent-blue"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total_clients']) ?></div>
                    <div class="stat-meta"><i class="bi bi-collection"></i> Total registered profiles</div>
                </div>

                <!-- Active Clients -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Active Clients</span>
                        <div class="stat-icon accent-green"><i class="bi bi-person-check-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['active_clients']) ?></div>
                    <div class="stat-meta"><i class="bi bi-activity" style="color:var(--color-success)"></i> Currently engaged</div>
                </div>

                <!-- Inactive Clients -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Inactive</span>
                        <div class="stat-icon accent-peach"><i class="bi bi-person-dash"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['inactive_clients']) ?></div>
                    <div class="stat-meta"><i class="bi bi-pause-circle"></i> On hold / dormant</div>
                </div>

                <!-- Archived Clients -->
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Archived</span>
                        <div class="stat-icon accent-yellow"><i class="bi bi-archive-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['archived_clients']) ?></div>
                    <div class="stat-meta"><i class="bi bi-clock-history"></i> Past client accounts</div>
                </div>
            </div>

            <!-- Toolbar: Status Filter Tabs & Search Box -->
            <div class="toolbar-card">
                <div class="filter-tabs">
                    <a href="<?= Auth::base('clients' . ($searchQuery ? '?search=' . urlencode($searchQuery) : '')) ?>" 
                       class="filter-tab <?= empty($currentStatus) ? 'active' : '' ?>">
                        <span>All</span>
                        <span class="tab-badge"><?= $stats['total_clients'] ?></span>
                    </a>
                    <a href="<?= Auth::base('clients?status=active' . ($searchQuery ? '&search=' . urlencode($searchQuery) : '')) ?>" 
                       class="filter-tab <?= $currentStatus === 'active' ? 'active' : '' ?>">
                        <span>Active</span>
                        <span class="tab-badge"><?= $stats['active_clients'] ?></span>
                    </a>
                    <a href="<?= Auth::base('clients?status=inactive' . ($searchQuery ? '&search=' . urlencode($searchQuery) : '')) ?>" 
                       class="filter-tab <?= $currentStatus === 'inactive' ? 'active' : '' ?>">
                        <span>Inactive</span>
                        <span class="tab-badge"><?= $stats['inactive_clients'] ?></span>
                    </a>
                    <a href="<?= Auth::base('clients?status=archived' . ($searchQuery ? '&search=' . urlencode($searchQuery) : '')) ?>" 
                       class="filter-tab <?= $currentStatus === 'archived' ? 'active' : '' ?>">
                        <span>Archived</span>
                        <span class="tab-badge"><?= $stats['archived_clients'] ?></span>
                    </a>
                </div>

                <form method="GET" action="<?= Auth::base('clients') ?>" class="search-box-form">
                    <?php if (!empty($currentStatus)): ?>
                        <input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>">
                    <?php endif; ?>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" placeholder="Search by name, company, email..." 
                               value="<?= htmlspecialchars($searchQuery) ?>">
                    </div>
                    <?php if (!empty($searchQuery)): ?>
                        <a href="<?= Auth::base('clients' . ($currentStatus ? '?status=' . urlencode($currentStatus) : '')) ?>" 
                           class="btn-secondary" title="Clear search" style="padding:0.55rem 0.75rem;">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- Clients Table Card -->
            <div class="table-card">
                <div class="table-card-header">
                    <h2 class="table-card-title">
                        <i class="bi bi-people" style="color:var(--color-primary);"></i>
                        <span>Client Records (<?= $pager['total'] ?>)</span>
                    </h2>
                </div>

                <?php if (empty($clients)): ?>
                    <div class="empty-state">
                        <i class="bi bi-person-x"></i>
                        <div class="empty-state-title">No clients found</div>
                        <p class="empty-state-desc">
                            <?= !empty($searchQuery) || !empty($currentStatus) 
                                ? 'No client records match your current search and filter criteria.' 
                                : 'You have not added any clients yet. Start by creating your first client!' ?>
                        </p>
                        <a href="<?= Auth::base('clients/create') ?>" class="btn-action-primary">
                            <i class="bi bi-plus-lg"></i>
                            <span>Add First Client</span>
                        </a>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Client / Company</th>
                                    <th>Contact Info</th>
                                    <th>Status</th>
                                    <th>Projects</th>
                                    <th>Total Invoiced</th>
                                    <th>Total Paid</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($clients as $client): ?>
                                    <?php 
                                        $initials = strtoupper(substr($client['name'], 0, 2));
                                        $avatarColor = getClientAvatarColor((int)$client['id']);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="client-name-cell">
                                                <div class="client-avatar <?= $avatarColor ?>"><?= $initials ?></div>
                                                <div>
                                                    <a href="<?= Auth::base('clients/view?id=' . $client['id']) ?>" class="client-name-link">
                                                        <?= htmlspecialchars($client['name']) ?>
                                                    </a>
                                                    <?php if (!empty($client['company_name'])): ?>
                                                        <div class="client-company-sub">
                                                            <i class="bi bi-building"></i> <?= htmlspecialchars($client['company_name']) ?>
                                                        </div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <div style="font-size:0.86rem; color:var(--color-text);">
                                                <i class="bi bi-envelope text-muted" style="margin-right:4px;"></i>
                                                <a href="mailto:<?= htmlspecialchars($client['email']) ?>" style="color:inherit; text-decoration:none;">
                                                    <?= htmlspecialchars($client['email']) ?>
                                                </a>
                                            </div>
                                            <?php if (!empty($client['phone'])): ?>
                                                <div style="font-size:0.78rem; color:var(--color-muted); margin-top:3px;">
                                                    <i class="bi bi-telephone text-muted" style="margin-right:4px;"></i>
                                                    <?= htmlspecialchars($client['phone']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <span class="badge-client-status badge-client-<?= htmlspecialchars($client['status']) ?>">
                                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                                <?= ucfirst(htmlspecialchars($client['status'])) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight:600; font-size:0.88rem; color:var(--color-text);">
                                                <?= (int)$client['projects_count'] ?>
                                            </span>
                                            <span style="font-size:0.75rem; color:var(--color-muted);"> projects</span>
                                        </td>
                                        <td>
                                            <span style="font-weight:600; color:var(--color-text);">
                                                <?= Money::format((float)$client['total_billed']) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span style="font-weight:600; color:var(--color-success);">
                                                <?= Money::format((float)$client['total_paid']) ?>
                                            </span>
                                        </td>
                                        <td style="text-align:right;">
                                            <div class="action-btn-group" style="justify-content:flex-end;">
                                                <a href="<?= Auth::base('clients/view?id=' . $client['id']) ?>" 
                                                   class="btn-icon-sm" title="View Client Profile">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="<?= Auth::base('clients/edit?id=' . $client['id']) ?>" 
                                                   class="btn-icon-sm" title="Edit Client Details">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <form method="POST" action="<?= Auth::base('clients/delete') ?>" 
                                                      style="display:inline; margin:0;"
                                                      onsubmit="return confirm('Are you sure you want to permanently delete client \'<?= htmlspecialchars(addslashes($client['name'])) ?>\'? Associated projects and records may be affected.');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $client['id'] ?>">
                                                    <button type="submit" class="btn-icon-sm btn-delete" title="Delete Client">
                                                        <i class="bi bi-trash3"></i>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
            <?php require __DIR__ . '/../layouts/pagination.php'; ?>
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
