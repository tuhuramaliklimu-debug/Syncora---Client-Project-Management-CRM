<?php
// app/views/layouts/topbar.php — Application header navigation
$role = htmlspecialchars(Auth::role());
$name = htmlspecialchars(Auth::name());

// In-app notifications (hidden if the notifications table has not been migrated yet)
$notifItems  = null;
$notifUnread = 0;
if (Auth::check() && class_exists('Notification')) {
    try {
        $notifModel  = new Notification();
        $notifItems  = $notifModel->getRecent(Auth::id(), 8);
        $notifUnread = $notifModel->countUnread(Auth::id());
    } catch (PDOException $e) {
        $notifItems = null;
    }
}
$notifBase   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$notifReturn = trim(substr(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '', strlen($notifBase)), '/');

// Top bar search: searches the list of the section you are in (every list page reads ?search=); elsewhere, Projects.
$searchTargets = ['clients' => 'clients', 'leads' => 'leads', 'projects' => 'projects', 'tasks' => 'tasks',
    'milestones' => 'milestones', 'invoices' => 'invoices', 'scope-guard' => 'change requests',
    'files' => 'files', 'admin' => 'users'];
$searchSection = explode('/', $notifReturn)[0];
$searchInSection = isset($searchTargets[$searchSection]);
$searchPath  = $searchSection === 'admin' ? 'admin/users' : ($searchInSection ? $searchSection : 'projects');
$searchLabel = $searchTargets[$searchSection] ?? 'projects';
$searchValue = $searchInSection ? trim((string)($_GET['search'] ?? '')) : '';
?>
<header class="app-topbar" data-csrf="<?= htmlspecialchars(Auth::csrfToken()) ?>"><?php /* read by Fetch calls to /api/* (X-CSRF-Token header) */ ?>
    <div class="topbar-left">
        <button type="button" class="btn-sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
            <i class="bi bi-list"></i>
        </button>

        <form class="search-bar" method="GET" action="<?= Auth::base($searchPath) ?>" role="search">
            <i class="bi bi-search" aria-hidden="true"></i>
            <input type="search" name="search" value="<?= htmlspecialchars($searchValue) ?>"
                   placeholder="Search <?= $searchLabel ?>..." aria-label="Search <?= $searchLabel ?>" maxlength="100">
        </form>
    </div>

    <div class="topbar-right">
        <?php if ($notifItems !== null): ?>
        <details class="notif-menu">
            <summary class="notif-bell" aria-label="Notifications<?= $notifUnread ? " ($notifUnread unread)" : '' ?>">
                <i class="bi bi-bell"></i>
                <?php if ($notifUnread > 0): ?>
                    <span class="notif-count"><?= $notifUnread > 9 ? '9+' : $notifUnread ?></span>
                <?php endif; ?>
            </summary>
            <div class="notif-panel">
                <div class="notif-panel-header">
                    <strong>Notifications</strong>
                    <?php if ($notifUnread > 0): ?>
                    <form method="POST" action="<?= Auth::base('notifications/read-all') ?>">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="redirect" value="<?= htmlspecialchars($notifReturn) ?>">
                        <button type="submit" class="notif-link-btn">Mark all read</button>
                    </form>
                    <?php endif; ?>
                </div>
                <?php if (!$notifItems): ?>
                    <p class="notif-empty">You're all caught up.</p>
                <?php endif; ?>
                <?php foreach ($notifItems as $n): ?>
                    <form method="POST" action="<?= Auth::base('notifications/read') ?>">
                        <input type="hidden" name="csrf_token" value="<?= Auth::csrfToken() ?>">
                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                        <button type="submit" class="notif-item <?= $n['read_at'] ? '' : 'unread' ?>">
                            <span class="notif-item-title"><?= htmlspecialchars($n['title']) ?></span>
                            <?php if (!empty($n['message'])): ?>
                                <span class="notif-item-msg"><?= htmlspecialchars($n['message']) ?></span>
                            <?php endif; ?>
                            <span class="notif-item-time"><?= date('M j, g:i a', strtotime($n['created_at'])) ?></span>
                        </button>
                    </form>
                <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>

        <?php if ($role === 'admin'): ?>
            <span class="role-pill"><i class="bi bi-shield-lock-fill"></i> Admin</span>
        <?php else: ?>
            <span class="role-pill"><?= $role ?></span>
        <?php endif; ?>

        <span class="topbar-date" style="font-size:0.82rem; color:var(--color-muted);">
            <?= date('D, M j, Y') ?>
        </span>

        <?php if (!in_array($role, ['client', 'customer'], true)): ?>
        <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary" title="New Project">
            <i class="bi bi-plus-lg"></i>
            <span class="topbar-cta-label">New Project</span>
        </a>
        <?php endif; ?>
    </div>
</header>
<script>
if (typeof window.toggleSidebar !== 'function') {
    window.toggleSidebar = function () {
        var sb = document.getElementById('appSidebar');
        if (sb) sb.classList.toggle('open');
    };
}
document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        var sb = document.getElementById('appSidebar');
        if (sb) sb.classList.remove('open');
    }
});
</script>

