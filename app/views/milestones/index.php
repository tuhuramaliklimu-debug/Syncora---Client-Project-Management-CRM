<?php
// app/views/milestones/index.php — Milestones "journey": every project's checkpoints from kickoff to go-live.
require_once __DIR__ . '/_state.php';

$currentStatus  = $_GET['status'] ?? '';
$currentProject = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : 0;
$searchQuery    = $_GET['search'] ?? '';
$viewMode       = in_array($_GET['view'] ?? '', ['roadmap', 'list'], true) ? $_GET['view'] : 'roadmap';
$isClient       = Auth::role() === 'client' || Auth::role() === 'customer';
$hasFilters     = $searchQuery !== '' || $currentStatus !== '' || $currentProject > 0;

$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');

// Filter URLs keep the other active parameters
$filterUrl = function (array $overrides = []) use ($currentStatus, $currentProject, $searchQuery, $viewMode): string {
    $params = array_merge([
        'status' => $currentStatus, 'project_id' => $currentProject ?: null,
        'search' => $searchQuery,   'view' => $viewMode,
    ], $overrides);
    $params = array_filter($params, fn($v) => $v !== null && $v !== '');
    return Auth::base('milestones' . ($params ? '?' . http_build_query($params) : ''));
};

// Overall completion and the next checkpoint coming up
$total   = (int)$stats['total'];
$reached = (int)$stats['completed'];
$rate    = $total > 0 ? round($reached / $total * 100) : 0;
$nextUp  = null;
foreach ($milestones as $m) {
    if (($m['status'] ?? '') !== 'completed' && !empty($m['target_date'])
        && ($nextUp === null || $m['target_date'] < $nextUp['target_date'])) {
        $nextUp = $m;
    }
}
$nextState = $nextUp ? msState($nextUp) : null;

$stations = [
    ''            => ['All',         $total,                    'bi-signpost-split'],
    'pending'     => ['Upcoming',    (int)$stats['pending'],     'bi-flag'],
    'in_progress' => ['In progress', (int)$stats['in_progress'], 'bi-play-circle'],
    'completed'   => ['Reached',     $reached,                   'bi-check-circle'],
    'overdue'     => ['Overdue',     (int)$stats['overdue'],     'bi-exclamation-circle'],
];
$msCss = 'assets/css/milestones.css';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Milestones — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/projects.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base($msCss) ?>?v=<?= filemtime(ROOT . '/public/' . $msCss) ?>">
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area ms-page">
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

            <!-- Hero: overall progress, next checkpoint, status stations -->
            <section class="ms-hero" aria-labelledby="msTitle">
                <div class="ms-hero-main">
                    <span class="ms-eyebrow"><i class="bi bi-flag-fill"></i> Milestones</span>
                    <h1 id="msTitle">Project roadmap</h1>
                    <p class="ms-lead">The key checkpoints of every project, from kickoff to go-live.</p>

                    <?php if ($nextUp): ?>
                        <a class="ms-next <?= $nextState['overdue'] ? 'is-late' : '' ?>" href="<?= Auth::base('milestones/view?id=' . $nextUp['id']) ?>">
                            <span class="ms-next-label"><?= $nextState['overdue'] ? 'Overdue' : 'Next up' ?></span>
                            <strong><?= htmlspecialchars($nextUp['title']) ?></strong>
                            <span class="ms-next-meta"><?= htmlspecialchars($nextUp['project_title']) ?></span>
                            <span class="ms-chip <?= $nextState['chipClass'] ?>"><i class="bi <?= $nextState['icon'] ?>"></i> <?= $nextState['chip'] ?></span>
                        </a>
                    <?php endif; ?>
                </div>

                <div class="ms-hero-side">
                    <div class="ms-ring" style="--p: <?= $rate ?>;" role="img" aria-label="<?= $reached ?> of <?= $total ?> milestones reached">
                        <div class="ms-ring-inner">
                            <strong><?= $rate ?>%</strong>
                            <span><?= $reached ?> of <?= $total ?> reached</span>
                        </div>
                    </div>
                    <?php if (!$isClient): ?>
                        <a href="<?= Auth::base('milestones/create' . ($currentProject ? '?project_id=' . $currentProject : '')) ?>" class="btn-action-primary ms-new-btn">
                            <i class="bi bi-plus-lg"></i> <span>New milestone</span>
                        </a>
                    <?php endif; ?>
                </div>

                <nav class="ms-stations" aria-label="Filter by status">
                    <?php foreach ($stations as $sKey => [$sLabel, $sCount, $sIcon]): ?>
                        <a href="<?= $filterUrl(['status' => $sKey]) ?>"
                           class="ms-station ms-station-<?= $sKey ?: 'all' ?> <?= $currentStatus === $sKey ? 'is-active' : '' ?>"
                           <?= $currentStatus === $sKey ? 'aria-current="true"' : '' ?>>
                            <i class="bi <?= $sIcon ?>"></i>
                            <span class="ms-station-label"><?= $sLabel ?></span>
                            <span class="ms-station-count"><?= number_format($sCount) ?></span>
                        </a>
                    <?php endforeach; ?>
                    <?php if ((int)$stats['due_soon'] > 0): ?>
                        <span class="ms-due-soon"><i class="bi bi-alarm"></i> <?= (int)$stats['due_soon'] ?> due in the next 7 days</span>
                    <?php endif; ?>
                </nav>
            </section>

            <!-- Toolbar: view switch, project filter, search -->
            <div class="ms-toolbar">
                <div class="ms-view-toggle" role="group" aria-label="View">
                    <a href="<?= $filterUrl(['view' => 'roadmap']) ?>" class="<?= $viewMode === 'roadmap' ? 'is-active' : '' ?>" <?= $viewMode === 'roadmap' ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-signpost-2"></i> Journey
                    </a>
                    <a href="<?= $filterUrl(['view' => 'list']) ?>" class="<?= $viewMode === 'list' ? 'is-active' : '' ?>" <?= $viewMode === 'list' ? 'aria-current="page"' : '' ?>>
                        <i class="bi bi-list-ul"></i> List
                    </a>
                </div>

                <div class="ms-toolbar-filters">
                    <?php if (!empty($projects)): ?>
                        <form method="GET" action="<?= Auth::base('milestones') ?>">
                            <?php if ($currentStatus !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                            <?php if ($searchQuery !== ''): ?><input type="hidden" name="search" value="<?= htmlspecialchars($searchQuery) ?>"><?php endif; ?>
                            <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                            <label class="sr-only" for="msProject">Project</label>
                            <select id="msProject" name="project_id" class="ms-select" onchange="this.form.submit()">
                                <option value="">All projects</option>
                                <?php foreach ($projects as $pr): ?>
                                    <option value="<?= $pr['id'] ?>" <?= $currentProject === (int)$pr['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pr['title']) ?> (<?= htmlspecialchars($pr['client_name']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </form>
                    <?php endif; ?>

                    <form method="GET" action="<?= Auth::base('milestones') ?>" class="ms-search">
                        <?php if ($currentStatus !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($currentStatus) ?>"><?php endif; ?>
                        <?php if ($currentProject): ?><input type="hidden" name="project_id" value="<?= $currentProject ?>"><?php endif; ?>
                        <input type="hidden" name="view" value="<?= htmlspecialchars($viewMode) ?>">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <label class="sr-only" for="msSearch">Search milestones</label>
                        <input type="search" id="msSearch" name="search" placeholder="Search milestones or projects…" value="<?= htmlspecialchars($searchQuery) ?>">
                    </form>

                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('milestones?view=' . $viewMode) ?>" class="ms-clear"><i class="bi bi-x-lg"></i> Clear</a>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (empty($milestones)): ?>
                <div class="ms-empty">
                    <span class="ms-empty-icon"><i class="bi bi-flag"></i></span>
                    <h3><?= $hasFilters ? 'No milestones match these filters' : 'No milestones yet' ?></h3>
                    <p><?= $hasFilters ? 'Try another status or project, or clear the filters.' : 'Split each project into a few checkpoints so you and your client always know what comes next.' ?></p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('milestones') ?>" class="btn-secondary">Clear filters</a>
                    <?php elseif (!$isClient): ?>
                        <a href="<?= Auth::base('milestones/create') ?>" class="btn-action-primary"><i class="bi bi-plus-lg"></i> Add the first milestone</a>
                    <?php endif; ?>
                </div>

            <?php elseif ($viewMode === 'roadmap'): ?>
                <!-- Journey view: one card per project -->
                <div class="ms-journeys">
                    <?php foreach ($groupedMilestones as $pId => $group): ?>
                        <?php
                            $gDone  = count(array_filter($group['milestones'], fn($x) => ($x['status'] ?? '') === 'completed'));
                            $gCount = count($group['milestones']);
                            $pStatus = $group['project_status'];
                        ?>
                        <section class="ms-journey" aria-labelledby="msProj<?= $pId ?>">
                            <header class="ms-journey-head">
                                <div class="ms-journey-title">
                                    <span class="ms-journey-icon"><i class="bi bi-folder2-open"></i></span>
                                    <div>
                                        <h2 id="msProj<?= $pId ?>">
                                            <a href="<?= Auth::base('projects/view?id=' . $pId) ?>"><?= htmlspecialchars($group['project_title']) ?></a>
                                        </h2>
                                        <span class="ms-journey-client">
                                            <?= htmlspecialchars($group['client_name']) ?><?= !empty($group['client_company']) ? ' · ' . htmlspecialchars($group['client_company']) : '' ?>
                                        </span>
                                    </div>
                                    <span class="ms-proj-status ms-proj-<?= htmlspecialchars($pStatus) ?>"><?= Project::STATUSES[$pStatus] ?? ucfirst(str_replace('_', ' ', $pStatus)) ?></span>
                                </div>
                                <div class="ms-journey-stats">
                                    <span><strong><?= $gDone ?>/<?= $gCount ?></strong> reached</span>
                                    <span class="ms-mini-bar" role="img" aria-label="Project <?= number_format($group['project_progress'], 0) ?>% complete">
                                        <span style="width: <?= min(100, max(0, $group['project_progress'])) ?>%;"></span>
                                    </span>
                                    <span><?= number_format($group['project_progress'], 0) ?>%</span>
                                    <?php if (!$isClient): ?>
                                        <a href="<?= Auth::base('milestones/create?project_id=' . $pId) ?>" class="ms-add"><i class="bi bi-plus-lg"></i> Add</a>
                                    <?php endif; ?>
                                </div>
                            </header>

                            <!-- The path: checkpoints left to right -->
                            <ol class="ms-path" style="--n: <?= max(1, $gCount) ?>;">
                                <?php foreach ($group['milestones'] as $m): $st = msState($m); ?>
                                    <li class="ms-stop is-<?= $st['key'] ?>">
                                        <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="ms-stop-link">
                                            <span class="ms-node" aria-hidden="true"><i class="bi <?= msNodeIcon($st['key']) ?>"></i></span>
                                            <span class="ms-stop-title"><?= htmlspecialchars($m['title']) ?></span>
                                            <span class="ms-stop-date"><?= $st['chip'] ?></span>
                                            <span class="sr-only">— <?= $st['label'] ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ol>

                            <!-- Details -->
                            <ul class="ms-rows">
                                <?php foreach ($group['milestones'] as $m): $st = msState($m); ?>
                                    <li class="ms-row is-<?= $st['key'] ?>">
                                        <?php if (!$isClient): ?>
                                            <form method="POST" action="<?= Auth::base('milestones/toggle') ?>" class="ms-row-toggle">
                                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="redirect" value="milestones?view=roadmap">
                                                <button type="submit" class="ms-check <?= $st['done'] ? 'is-checked' : '' ?>"
                                                        title="<?= $st['done'] ? 'Mark as not reached' : 'Move to next status' ?>"
                                                        aria-label="<?= $st['done'] ? 'Mark ' . htmlspecialchars($m['title']) . ' as not reached' : 'Move ' . htmlspecialchars($m['title']) . ' to next status' ?>">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="ms-check ms-check-static <?= $st['done'] ? 'is-checked' : '' ?>" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        <?php endif; ?>

                                        <div class="ms-row-main">
                                            <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="ms-row-title"><?= htmlspecialchars($m['title']) ?></a>
                                            <?php if (!empty($m['description'])): ?>
                                                <p class="ms-row-desc"><?= htmlspecialchars($m['description']) ?></p>
                                            <?php endif; ?>
                                        </div>

                                        <span class="ms-chip <?= $st['chipClass'] ?>"><i class="bi <?= $st['icon'] ?>"></i> <?= $st['chip'] ?></span>
                                        <span class="ms-badge ms-badge-<?= $st['key'] ?>"><?= $st['label'] ?></span>

                                        <div class="ms-row-actions">
                                            <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="btn-icon-sm" title="Open"><i class="bi bi-arrow-right"></i></a>
                                            <?php if (!$isClient): ?>
                                                <a href="<?= Auth::base('milestones/edit?id=' . $m['id']) ?>" class="btn-icon-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                                <form method="POST" action="<?= Auth::base('milestones/delete') ?>"
                                                      onsubmit="return confirm('Delete milestone \'<?= htmlspecialchars(addslashes($m['title'])) ?>\'?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                    <button type="submit" class="btn-icon-sm btn-delete" title="Delete"><i class="bi bi-trash3"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endforeach; ?>
                </div>

            <?php else: ?>
                <!-- List view -->
                <div class="ms-table-wrap">
                    <table class="ms-table">
                        <thead>
                            <tr>
                                <th scope="col"><span class="sr-only">Done</span></th>
                                <th scope="col">Milestone</th>
                                <th scope="col">Project</th>
                                <th scope="col">Target</th>
                                <th scope="col">Status</th>
                                <th scope="col">Reached on</th>
                                <th scope="col"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($milestones as $m): $st = msState($m); ?>
                                <tr class="is-<?= $st['key'] ?>">
                                    <td data-label="Done">
                                        <?php if (!$isClient): ?>
                                            <form method="POST" action="<?= Auth::base('milestones/toggle') ?>" style="margin:0;">
                                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                <input type="hidden" name="redirect" value="milestones?view=list">
                                                <button type="submit" class="ms-check <?= $st['done'] ? 'is-checked' : '' ?>"
                                                        title="<?= $st['done'] ? 'Mark as not reached' : 'Move to next status' ?>"
                                                        aria-label="<?= $st['done'] ? 'Mark ' . htmlspecialchars($m['title']) . ' as not reached' : 'Move ' . htmlspecialchars($m['title']) . ' to next status' ?>">
                                                    <i class="bi bi-check-lg"></i>
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span class="ms-check ms-check-static <?= $st['done'] ? 'is-checked' : '' ?>" aria-hidden="true"><i class="bi bi-check-lg"></i></span>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Milestone">
                                        <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="ms-row-title"><?= htmlspecialchars($m['title']) ?></a>
                                        <?php if (!empty($m['description'])): ?>
                                            <p class="ms-row-desc"><?= htmlspecialchars($m['description']) ?></p>
                                        <?php endif; ?>
                                    </td>
                                    <td data-label="Project">
                                        <a href="<?= Auth::base('projects/view?id=' . $m['project_id']) ?>" class="ms-proj-link"><?= htmlspecialchars($m['project_title']) ?></a>
                                        <span class="ms-muted"><?= htmlspecialchars($m['client_name']) ?></span>
                                    </td>
                                    <td data-label="Target"><span class="ms-chip <?= $st['chipClass'] ?>"><i class="bi <?= $st['icon'] ?>"></i> <?= $st['chip'] ?></span></td>
                                    <td data-label="Status"><span class="ms-badge ms-badge-<?= $st['key'] ?>"><?= $st['label'] ?></span></td>
                                    <td data-label="Reached on"><span class="ms-muted"><?= !empty($m['completed_at']) ? date('M j, Y', strtotime($m['completed_at'])) : '—' ?></span></td>
                                    <td data-label="Actions">
                                        <div class="ms-row-actions">
                                            <a href="<?= Auth::base('milestones/view?id=' . $m['id']) ?>" class="btn-icon-sm" title="Open"><i class="bi bi-arrow-right"></i></a>
                                            <?php if (!$isClient): ?>
                                                <a href="<?= Auth::base('milestones/edit?id=' . $m['id']) ?>" class="btn-icon-sm" title="Edit"><i class="bi bi-pencil"></i></a>
                                                <form method="POST" action="<?= Auth::base('milestones/delete') ?>"
                                                      onsubmit="return confirm('Permanently delete milestone \'<?= htmlspecialchars(addslashes($m['title'])) ?>\'?');">
                                                    <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                                    <input type="hidden" name="id" value="<?= $m['id'] ?>">
                                                    <button type="submit" class="btn-icon-sm btn-delete" title="Delete"><i class="bi bi-trash3"></i></button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
