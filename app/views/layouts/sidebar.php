<?php
// app/views/layouts/sidebar.php — Application navigation sidebar
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$userName   = htmlspecialchars(Auth::name());
$userRole   = htmlspecialchars(Auth::role());
$userInit   = strtoupper(substr($userName, 0, 1));

// Base path, e.g. "/Syncora/public"
$sidebarBase = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');

/**
 * Returns 'active' when the current URI matches the given route segment.
 *
 * Dashboard uses exact matching so that sub-paths
 * do not incorrectly highlight it as "active".
 * All other routes use a prefix match so that /projects/create still
 * highlights the Projects link.
 */
$isActive = function (string $segment) use ($currentUri, $sidebarBase): string {
    $expected = $sidebarBase . '/' . ltrim($segment, '/');

    if ($segment === 'dashboard') {
        // Exact match for dashboard and the bare base path ( / )
        return ($currentUri === $expected
            || $currentUri === $sidebarBase . '/'
            || $currentUri === $sidebarBase)
            ? 'active' : '';
    }

    // Prefix match for all other sections (handles /clients/create, /projects/42, etc.)
    return str_starts_with($currentUri, $expected) ? 'active' : '';
};
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Logo -->
    <a href="<?= Auth::base('dashboard') ?>" class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-layers-half"></i>
        </div>
        <span class="brand-name">Syncora</span>
        <span class="brand-badge"><?= Auth::role() === 'admin' ? 'ADMIN' : 'CRM' ?></span>
    </a>

    <!-- Navigation Links -->
    <nav class="sidebar-nav">
        <div class="nav-label">Main Menu</div>

        <a href="<?= Auth::base('dashboard') ?>" class="nav-item-link <?= $isActive('dashboard') ?>">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <?php if (!in_array($userRole, ['client', 'customer'], true)): ?>
        <a href="<?= Auth::base('clients') ?>" class="nav-item-link <?= $isActive('clients') ?>">
            <i class="bi bi-people"></i>
            <span>Clients</span>
        </a>

        <a href="<?= Auth::base('leads') ?>" class="nav-item-link <?= $isActive('leads') ?>">
            <i class="bi bi-funnel"></i>
            <span>Leads</span>
        </a>
        <?php endif; ?>

        <a href="<?= Auth::base('projects') ?>" class="nav-item-link <?= $isActive('projects') ?>">
            <i class="bi bi-folder2-open"></i>
            <span>Projects</span>
        </a>

        <a href="<?= Auth::base('tasks') ?>" class="nav-item-link <?= $isActive('tasks') ?>">
            <i class="bi bi-check2-square"></i>
            <span>Tasks</span>
        </a>

        <a href="<?= Auth::base('milestones') ?>" class="nav-item-link <?= $isActive('milestones') ?>">
            <i class="bi bi-flag"></i>
            <span>Milestones</span>
        </a>

        <div class="nav-label">Management</div>

        <a href="<?= Auth::base('scope-guard') ?>" class="nav-item-link <?= $isActive('scope-guard') ?>">
            <i class="bi bi-shield-check"></i>
            <span>ScopeGuard</span>
        </a>

        <a href="<?= Auth::base('invoices') ?>" class="nav-item-link <?= $isActive('invoices') ?>">
            <i class="bi bi-receipt"></i>
            <span>Invoices</span>
        </a>

        <a href="<?= Auth::base('files') ?>" class="nav-item-link <?= $isActive('files') ?>">
            <i class="bi bi-file-earmark-text"></i>
            <span>Files</span>
        </a>

        <a href="<?= Auth::base('forms') ?>" class="nav-item-link <?= $isActive('forms') ?>">
            <i class="bi bi-ui-checks"></i>
            <span>Forms</span>
        </a>

        <a href="<?= Auth::base('reports') ?>" class="nav-item-link <?= $isActive('reports') ?>">
            <i class="bi bi-bar-chart-line"></i>
            <span>Reports</span>
        </a>

        <?php if (Auth::role() === 'admin'): ?>
            <div class="nav-label">Administration</div>
            <a href="<?= Auth::base('admin/users') ?>" class="nav-item-link <?= $isActive('admin') ?>">
                <i class="bi bi-people"></i>
                <span>Users</span>
            </a>
        <?php endif; ?>
    </nav>

    <!-- User Profile Footer -->
    <div class="sidebar-footer">
        <a href="<?= Auth::base('profile') ?>" class="user-snippet user-snippet-link" title="My profile">
            <div class="user-avatar"><?= $userInit ?></div>
            <div class="user-info">
                <div class="user-info-name" title="<?= $userName ?>"><?= $userName ?></div>
                <div class="user-info-role"><?= $userRole ?></div>
            </div>
        </a>
        <a href="<?= Auth::base('logout') ?>" class="btn-logout" title="Log Out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleSidebar()" aria-hidden="true"></div>

