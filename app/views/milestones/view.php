<?php
// app/views/milestones/view.php — One milestone: countdown, where it sits in the project journey, criteria.
require_once __DIR__ . '/_state.php';

$milestoneId = (int)$milestone['id'];
$title       = htmlspecialchars($milestone['title']);
$st          = msState($milestone);
$isClient    = Auth::role() === 'client' || Auth::role() === 'customer';

$targetFormatted    = !empty($milestone['target_date']) ? date('l, M j, Y', strtotime($milestone['target_date'])) : 'No date set';
$completedFormatted = !empty($milestone['completed_at']) ? date('M j, Y · g:i A', strtotime($milestone['completed_at'])) : null;

// Big countdown tile
if ($st['done']) {
    $countBig = '✓'; $countSmall = $completedFormatted ? 'Reached ' . date('M j', strtotime($milestone['completed_at'])) : 'Reached';
} elseif ($st['days'] === null) {
    $countBig = '—'; $countSmall = 'No target date';
} elseif ($st['overdue']) {
    $countBig = (string)$st['days']; $countSmall = $st['days'] === 1 ? 'day late' : 'days late';
} else {
    $countBig = (string)$st['days']; $countSmall = $st['days'] === 0 ? 'due today' : ($st['days'] === 1 ? 'day left' : 'days left');
}

// Position in the project's journey
$position = 0;
foreach ($siblings as $i => $s) {
    if ((int)$s['id'] === $milestoneId) { $position = $i + 1; break; }
}

$flashSuccess = Auth::getFlash('success');
$flashError   = Auth::getFlash('error');
$msCss = 'assets/css/milestones.css';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $title ?> — Milestone — Syncora</title>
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

            <nav class="ms-crumbs" aria-label="Breadcrumb">
                <a href="<?= Auth::base('milestones') ?>"><i class="bi bi-arrow-left"></i> Milestones</a>
                <span aria-hidden="true">/</span>
                <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>"><?= htmlspecialchars($milestone['project_title']) ?></a>
            </nav>

            <!-- Hero -->
            <section class="ms-hero ms-hero-detail is-<?= $st['key'] ?>" aria-labelledby="msTitle">
                <div class="ms-hero-main">
                    <span class="ms-eyebrow">
                        <i class="bi bi-flag-fill"></i>
                        <?= $position ? 'Milestone ' . $position . ' of ' . count($siblings) : 'Milestone' ?>
                    </span>
                    <h1 id="msTitle"><?= $title ?></h1>
                    <p class="ms-lead">
                        <a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>"><?= htmlspecialchars($milestone['project_title']) ?></a>
                        · <?= htmlspecialchars($milestone['client_name']) ?>
                    </p>
                    <div class="ms-hero-tags">
                        <span class="ms-badge ms-badge-<?= $st['key'] ?>"><?= $st['label'] ?></span>
                        <span class="ms-chip <?= $st['chipClass'] ?>"><i class="bi <?= $st['icon'] ?>"></i> <?= $st['chip'] ?></span>
                    </div>

                    <?php if (!$isClient): ?>
                        <div class="ms-hero-actions">
                            <form method="POST" action="<?= Auth::base('milestones/toggle') ?>">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $milestoneId ?>">
                                <input type="hidden" name="redirect" value="milestones/view?id=<?= $milestoneId ?>">
                                <?php if (!$st['done']): ?><input type="hidden" name="status" value="completed"><?php endif; ?>
                                <button type="submit" class="<?= $st['done'] ? 'btn-secondary' : 'btn-action-primary ms-btn-reach' ?>">
                                    <i class="bi <?= $st['done'] ? 'bi-arrow-counterclockwise' : 'bi-flag-fill' ?>"></i>
                                    <?= $st['done'] ? 'Reopen' : 'Mark as reached' ?>
                                </button>
                            </form>
                            <a href="<?= Auth::base('milestones/edit?id=' . $milestoneId) ?>" class="btn-secondary"><i class="bi bi-pencil"></i> Edit</a>
                            <form method="POST" action="<?= Auth::base('milestones/delete') ?>"
                                  onsubmit="return confirm('Permanently delete milestone \'<?= htmlspecialchars(addslashes($milestone['title'])) ?>\'?');">
                                <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                                <input type="hidden" name="id" value="<?= $milestoneId ?>">
                                <button type="submit" class="btn-icon-sm btn-delete ms-btn-delete" title="Delete milestone" aria-label="Delete milestone"><i class="bi bi-trash3"></i></button>
                            </form>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="ms-countdown is-<?= $st['key'] ?>" role="img" aria-label="<?= htmlspecialchars($countBig === '✓' ? $countSmall : $countBig . ' ' . $countSmall) ?>">
                    <strong><?= $countBig ?></strong>
                    <span><?= $countSmall ?></span>
                    <small><?= $st['done'] ? '' : htmlspecialchars($targetFormatted) ?></small>
                </div>
            </section>

            <!-- Where this sits in the project -->
            <?php if (count($siblings) > 1): ?>
                <section class="ms-panel" aria-labelledby="msJourneyTitle">
                    <h2 class="ms-panel-title" id="msJourneyTitle"><i class="bi bi-signpost-2"></i> Project journey</h2>
                    <ol class="ms-path" style="--n: <?= count($siblings) ?>;">
                        <?php foreach ($siblings as $s): $ss = msState($s); $isHere = (int)$s['id'] === $milestoneId; ?>
                            <li class="ms-stop is-<?= $ss['key'] ?> <?= $isHere ? 'is-here' : '' ?>">
                                <a href="<?= Auth::base('milestones/view?id=' . $s['id']) ?>" class="ms-stop-link" <?= $isHere ? 'aria-current="page"' : '' ?>>
                                    <span class="ms-node" aria-hidden="true"><i class="bi <?= msNodeIcon($ss['key']) ?>"></i></span>
                                    <span class="ms-stop-title"><?= htmlspecialchars($s['title']) ?></span>
                                    <span class="ms-stop-date"><?= $isHere ? 'You are here' : $ss['chip'] ?></span>
                                    <span class="sr-only">— <?= $ss['label'] ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                </section>
            <?php endif; ?>

            <div class="ms-detail-grid">
                <section class="ms-panel" aria-labelledby="msCritTitle">
                    <div class="ms-panel-head">
                        <h2 class="ms-panel-title" id="msCritTitle"><i class="bi bi-card-checklist"></i> What “done” means</h2>
                        <?php if (!$isClient): ?>
                            <a href="<?= Auth::base('milestones/edit?id=' . $milestoneId) ?>" class="ms-link-sm"><i class="bi bi-pencil"></i> Edit</a>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($milestone['description'])): ?>
                        <div class="ms-criteria"><?= nl2br(htmlspecialchars($milestone['description'])) ?></div>
                    <?php else: ?>
                        <p class="ms-muted ms-none">No deliverables or acceptance criteria written yet.</p>
                    <?php endif; ?>
                </section>

                <aside class="ms-panel" aria-labelledby="msFactsTitle">
                    <h2 class="ms-panel-title" id="msFactsTitle"><i class="bi bi-info-circle"></i> Details</h2>
                    <dl class="ms-facts">
                        <div><dt>Target date</dt><dd><?= htmlspecialchars($targetFormatted) ?></dd></div>
                        <?php if ($completedFormatted): ?>
                            <div><dt>Reached</dt><dd class="ms-good"><i class="bi bi-check-circle-fill"></i> <?= $completedFormatted ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Project</dt><dd><a href="<?= Auth::base('projects/view?id=' . $milestone['project_id']) ?>"><?= htmlspecialchars($milestone['project_title']) ?></a></dd></div>
                        <div><dt>Client</dt><dd><?= htmlspecialchars($milestone['client_name']) ?></dd></div>
                        <div>
                            <dt>Project progress</dt>
                            <dd class="ms-facts-progress">
                                <span class="ms-mini-bar" aria-hidden="true"><span style="width: <?= min(100, max(0, (float)$milestone['project_progress'])) ?>%;"></span></span>
                                <?= number_format((float)$milestone['project_progress'], 0) ?>%
                            </dd>
                        </div>
                        <div><dt>Owner</dt><dd><?= htmlspecialchars($milestone['owner_name']) ?></dd></div>
                        <div><dt>Created</dt><dd><?= date('M j, Y', strtotime($milestone['created_at'])) ?></dd></div>
                    </dl>
                </aside>
            </div>
        </main>
    </div>
</div>

</body>
</html>
