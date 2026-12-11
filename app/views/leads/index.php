<?php
// app/views/leads/index.php — Leads & Sales Pipeline Directory (List & Kanban Board Views)

$currentStatus = $_GET['status'] ?? '';
$currentSource = $_GET['source'] ?? '';
$searchQuery   = $_GET['search'] ?? '';
$viewMode      = $viewMode ?? 'list';

// Flash messages
$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Helper to construct filter URLs while preserving current parameters
$filterUrl = function(array $overrides = []) use ($currentStatus, $currentSource, $searchQuery, $viewMode): string {
    $params = [
        'status' => $currentStatus,
        'source' => $currentSource,
        'search' => $searchQuery,
        'view'   => $viewMode,
    ];
    foreach ($overrides as $k => $v) {
        $params[$k] = $v;
    }
    $filtered = array_filter($params, fn($val) => $val !== null && $val !== '');
    return Auth::base('leads' . (!empty($filtered) ? '?' . http_build_query($filtered) : ''));
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Leads & Pipeline — Syncora</title>
    <!-- Fonts & Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- Syncora Styles -->
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/tasks.css') ?>">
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

            <!-- Module Header -->
            <div class="module-header">
                <div class="module-title-group">
                    <h1>Leads & Pipeline</h1>
                    <p>Track potential clients, manage your deal flow, and convert inquiries into active accounts.</p>
                </div>
                <div class="module-actions">
                    <!-- View Mode Switcher -->
                    <div class="view-mode-toggle">
                        <a href="<?= $filterUrl(['view' => 'list']) ?>" class="view-btn <?= $viewMode === 'list' ? 'active' : '' ?>" title="Table List View">
                            <i class="bi bi-list-task"></i> List
                        </a>
                        <a href="<?= $filterUrl(['view' => 'board']) ?>" class="view-btn <?= $viewMode === 'board' ? 'active' : '' ?>" title="Sales Pipeline Board">
                            <i class="bi bi-kanban"></i> Pipeline
                        </a>
                    </div>

                    <?php if (!in_array(Auth::role(), ['client', 'customer'], true)): ?>
                    <a href="<?= Auth::base('leads/create') ?>" class="btn-action-primary">
                        <i class="bi bi-plus-lg"></i>
                        <span>New Lead</span>
                    </a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Stats Overview Cards -->
            <div class="stats-grid" style="margin-bottom: 1.5rem;">
                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(127, 171, 214, 0.15); color: #7FABD6;">
                        <i class="bi bi-funnel-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Total Leads</span>
                        <h3 class="stat-value"><?= number_format($stats['total_leads']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['active_leads']) ?> active in pipeline</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(255, 242, 178, 0.5); color: #A88710;">
                        <i class="bi bi-cash-coin"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Pipeline Value</span>
                        <h3 class="stat-value"><?= Money::format((float)$stats['pipeline_value']) ?></h3>
                        <span class="stat-sub">Across active opportunities</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(71, 184, 129, 0.15); color: #47B881;">
                        <i class="bi bi-trophy-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Won / Converted</span>
                        <h3 class="stat-value"><?= number_format($stats['converted_leads']) ?></h3>
                        <span class="stat-sub"><?= Money::format((float)$stats['won_value']) ?> closed revenue</span>
                    </div>
                </div>

                <div class="stat-card">
                    <div class="stat-card-icon" style="background: rgba(255, 224, 186, 0.4); color: #D97706;">
                        <i class="bi bi-pie-chart-fill"></i>
                    </div>
                    <div class="stat-card-info">
                        <span class="stat-label">Win Rate</span>
                        <h3 class="stat-value"><?= $stats['conversion_rate'] ?>%</h3>
                        <span class="stat-sub"><?= number_format($stats['rejected_leads']) ?> lost or rejected</span>
                    </div>
                </div>
            </div>

            <!-- Toolbar & Filter Bar -->
            <div class="toolbar-card">
                <!-- Status Filter Tabs -->
                <div class="filter-tabs" style="overflow-x: auto; max-width: 100%;">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= empty($currentStatus) ? 'active' : '' ?>">
                        All Leads <span class="tab-badge"><?= $stats['total_leads'] ?></span>
                    </a>
                    <?php foreach (Lead::STAGES as $stKey => $stName): ?>
                        <a href="<?= $filterUrl(['status' => $stKey]) ?>" class="filter-tab <?= $currentStatus === $stKey ? 'active' : '' ?>">
                            <?= $stName ?>
                        </a>
                    <?php endforeach; ?>
                </div>

                <div style="display:flex; align-items:center; gap:0.75rem; flex-wrap:wrap; margin-left:auto;">
                    <!-- Source Dropdown -->
                    <?php if (!empty($sources)): ?>
                    <form method="GET" action="<?= Auth::base('leads') ?>" style="margin:0;">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($searchQuery)): ?><input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <select name="source" class="form-select" style="padding:0.45rem 0.75rem; font-size:0.82rem; height:auto; width:auto;" onchange="this.form.submit()">
                            <option value="">All Sources</option>
                            <?php foreach ($sources as $src): ?>
                                <option value="<?= htmlspecialchars($src) ?>" <?= $currentSource === $src ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($src) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </form>
                    <?php endif; ?>

                    <!-- Search Form -->
                    <form method="GET" action="<?= Auth::base('leads') ?>" class="search-box-form">
                        <?php if (!empty($currentStatus)): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if (!empty($currentSource)): ?><input type="hidden" name="source" value="<?= htmlspecialchars($currentSource) ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <div class="search-input-wrapper">
                            <i class="bi bi-search"></i>
                            <input type="text" name="search" placeholder="Search name, company, email..." value="<?= htmlspecialchars($searchQuery) ?>">
                        </div>
                        <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentSource)): ?>
                            <a href="<?= Auth::base('leads?view=' . $viewMode) ?>" class="btn-secondary" style="padding:0.5rem 0.75rem;" title="Reset filters">
                                <i class="bi bi-x-lg"></i>
                            </a>
                        <?php endif; ?>
                    </form>
                </div>
            </div>

            <!-- Content Area: List or Board View -->
            <?php if ($viewMode === 'board'): ?>
                <!-- Pipeline Kanban Board View -->
                <div class="pipeline-board-container">
                    <div class="pipeline-board">
                        <?php foreach (Lead::STAGES as $stageKey => $stageLabel): ?>
                            <?php 
                                $colCards = $boardLeads[$stageKey] ?? [];
                                $colCount = count($colCards);
                                $colTotal = $boardTotals[$stageKey] ?? 0.0;
                            ?>
                            <div class="pipeline-column col-stage-<?= $stageKey ?>" data-stage="<?= $stageKey ?>">
                                <div class="pipeline-column-header">
                                    <div class="pipeline-col-title">
                                        <span><?= $stageLabel ?></span>
                                        <span class="pipeline-col-count"><?= $colCount ?></span>
                                    </div>
                                    <span class="pipeline-col-total"><?= Money::format((float)$colTotal) ?></span>
                                </div>

                                <div class="pipeline-cards-list" id="col-<?= $stageKey ?>" data-stage="<?= $stageKey ?>">
                                    <?php if (!empty($colCards)): ?>
                                        <?php foreach ($colCards as $lead): ?>
                                            <?php require __DIR__ . '/_card.php'; ?>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <div style="text-align:center; padding:2rem 1rem; color:#94A3B8; font-size:0.8rem;">
                                            No leads in this stage
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            <?php else: ?>
                <!-- Table List View -->
                <?php if (empty($leads)): ?>
                    <div class="empty-state-card">
                        <div class="empty-icon-circle">
                            <i class="bi bi-funnel"></i>
                        </div>
                        <h3>No leads found</h3>
                        <p>
                            <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentSource)): ?>
                                No opportunities match your current filter settings. Try clearing the filters.
                            <?php else: ?>
                                Start your sales pipeline by adding your first prospective client or inquiry.
                            <?php endif; ?>
                        </p>
                        <div style="display:flex; gap:0.75rem; justify-content:center; margin-top:1rem;">
                            <?php if (!empty($searchQuery) || !empty($currentStatus) || !empty($currentSource)): ?>
                                <a href="<?= Auth::base('leads') ?>" class="btn-secondary">Clear Filters</a>
                            <?php else: ?>
                                <a href="<?= Auth::base('leads/create') ?>" class="btn-action-primary">
                                    <i class="bi bi-plus-lg"></i> Add First Lead
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="client-table-container">
                        <table class="client-table">
                            <thead>
                                <tr>
                                    <th>Lead / Contact</th>
                                    <th>Company</th>
                                    <th>Contact Info</th>
                                    <th>Source</th>
                                    <th>Est. Value</th>
                                    <th>Stage</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($leads as $l): ?>
                                    <?php 
                                        $initials = strtoupper(substr($l['name'], 0, 2));
                                        $stageKey = $l['status'] ?? 'new';
                                        $stageLabel = Lead::STAGES[$stageKey] ?? ucfirst($stageKey);
                                        $val = (float)($l['estimated_value'] ?? 0);
                                        $createdFormatted = date('M j, Y', strtotime($l['created_at']));
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="client-profile-cell">
                                                <div class="client-avatar-cell" style="background:#EBF3FF; color:#2563EB;">
                                                    <?= $initials ?>
                                                </div>
                                                <div class="client-name-meta">
                                                    <a href="<?= Auth::base('leads/view?id=' . $l['id']) ?>" class="client-link-name">
                                                        <?= htmlspecialchars($l['name']) ?>
                                                    </a>
                                                    <span class="client-sub-meta">Added <?= $createdFormatted ?></span>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            <?php if (!empty($l['company'])): ?>
                                                <div style="display:flex; align-items:center; gap:0.4rem; font-weight:500;">
                                                    <i class="bi bi-building" style="color:var(--color-muted); font-size:0.85rem;"></i>
                                                    <?= htmlspecialchars($l['company']) ?>
                                                </div>
                                            <?php else: ?>
                                                <span style="color:#94A3B8;">&mdash;</span>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <div style="font-size:0.82rem; line-height:1.4;">
                                                <a href="mailto:<?= htmlspecialchars($l['email']) ?>" style="color:var(--color-text); text-decoration:none;">
                                                    <?= htmlspecialchars($l['email']) ?>
                                                </a>
                                                <?php if (!empty($l['phone'])): ?>
                                                    <div style="color:var(--color-muted); font-size:0.78rem;">
                                                        <?= htmlspecialchars($l['phone']) ?>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="source-pill">
                                                <?= htmlspecialchars($l['source'] ?? 'Direct') ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="value-chip <?= $stageKey === 'converted' ? 'value-chip-won' : '' ?>">
                                                <?= Money::format((float)$val) ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge-stage badge-stage-<?= $stageKey ?>">
                                                <i class="bi bi-dot" style="font-size:1.2rem; margin-right:-4px;"></i>
                                                <?= $stageLabel ?>
                                            </span>
                                            <?php if (!empty($l['client_id'])): ?>
                                                <div style="margin-top:0.25rem;">
                                                    <a href="<?= Auth::base('clients/view?id=' . $l['client_id']) ?>" style="font-size:0.72rem; color:#059669; font-weight:600; text-decoration:none;">
                                                        <i class="bi bi-arrow-up-right-circle"></i> View Client
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td style="text-align:right;">
                                            <div class="row-actions-group" style="justify-content: flex-end;">
                                                <a href="<?= Auth::base('leads/view?id=' . $l['id']) ?>" class="btn-icon-sm" title="View Lead Details">
                                                    <i class="bi bi-eye"></i>
                                                </a>
                                                <a href="<?= Auth::base('leads/edit?id=' . $l['id']) ?>" class="btn-icon-sm" title="Edit Lead">
                                                    <i class="bi bi-pencil"></i>
                                                </a>
                                                <?php if ($stageKey !== 'converted'): ?>
                                                    <a href="<?= Auth::base('leads/view?id=' . $l['id'] . '#convert') ?>" class="btn-icon-sm" title="Convert to Client" style="color:#059669;">
                                                        <i class="bi bi-person-check-fill"></i>
                                                    </a>
                                                <?php endif; ?>
                                                <form method="POST" action="<?= Auth::base('leads/delete') ?>" style="display:inline; margin:0;"
                                                      onsubmit="return confirm('Delete lead \'<?= htmlspecialchars(addslashes($l['name'])) ?>\'?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $l['id'] ?>">
                                                    <button type="submit" class="btn-icon-sm btn-delete" title="Delete Lead">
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
            <?php endif; ?>

            <?php require __DIR__ . '/../layouts/pagination.php'; ?>
        </main>
    </div>
</div>

<!-- Drag and drop JavaScript for Kanban board -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const cards = document.querySelectorAll('.lead-card');
    const lists = document.querySelectorAll('.pipeline-cards-list');

    let draggedCard = null;

    cards.forEach(card => {
        card.addEventListener('dragstart', (e) => {
            draggedCard = card;
            setTimeout(() => card.style.opacity = '0.5', 0);
        });

        card.addEventListener('dragend', () => {
            if (draggedCard) {
                draggedCard.style.opacity = '1';
                draggedCard = null;
            }
        });
    });

    lists.forEach(list => {
        list.addEventListener('dragover', (e) => {
            e.preventDefault();
            list.style.background = 'rgba(127, 171, 214, 0.12)';
        });

        list.addEventListener('dragleave', () => {
            list.style.background = '';
        });

        list.addEventListener('drop', (e) => {
            e.preventDefault();
            list.style.background = '';
            if (draggedCard) {
                const targetStage = list.getAttribute('data-stage');
                const leadId = draggedCard.getAttribute('data-id');
                const currentStage = draggedCard.getAttribute('data-status');

                if (targetStage !== currentStage) {
                    list.appendChild(draggedCard);
                    draggedCard.setAttribute('data-status', targetStage);

                    // Update via quick AJAX
                    const formData = new FormData();
                    formData.append('id', leadId);
                    formData.append('status', targetStage);
                    formData.append('csrf_token', '<?= Auth::csrfToken() ?>');

                    fetch('<?= Auth::base('leads/status') ?>', {
                        method: 'POST',
                        body: formData,
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.success) {
                            window.location.reload();
                        } else {
                            alert('Failed to update stage.');
                            window.location.reload();
                        }
                    })
                    .catch(() => {
                        window.location.reload();
                    });
                }
            }
        });
    });
});
</script>

</body>
</html>
