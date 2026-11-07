<?php
// app/views/layouts/sidebar.php — Application navigation sidebar
$currentUri = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH);
$userName   = htmlspecialchars(Auth::name());
$userRole   = htmlspecialchars(Auth::role());
$userInit   = strtoupper(substr($userName, 0, 1));
?>
<aside class="app-sidebar" id="appSidebar">
    <!-- Brand Logo -->
    <a href="<?= Auth::base('dashboard') ?>" class="sidebar-brand">
        <div class="brand-icon">
            <i class="bi bi-layers-half"></i>
        </div>
        <span class="brand-name">Syncora</span>
        <span class="brand-badge">CRM</span>
    </a>

    <!-- Navigation Links -->
    <nav class="sidebar-nav">
        <div class="nav-label">Main Menu</div>

        <a href="<?= Auth::base('dashboard') ?>" class="nav-item-link active">
            <i class="bi bi-grid-1x2-fill"></i>
            <span>Dashboard</span>
        </a>

        <?php if ($userRole !== 'client'): ?>
        <a href="<?= Auth::base('clients') ?>" class="nav-item-link">
            <i class="bi bi-people"></i>
            <span>Clients</span>
        </a>

        <a href="<?= Auth::base('leads') ?>" class="nav-item-link">
            <i class="bi bi-funnel"></i>
            <span>Leads</span>
        </a>
        <?php endif; ?>

        <a href="<?= Auth::base('projects') ?>" class="nav-item-link">
            <i class="bi bi-folder2-open"></i>
            <span>Projects</span>
        </a>

        <a href="<?= Auth::base('tasks') ?>" class="nav-item-link">
            <i class="bi bi-check2-square"></i>
            <span>Tasks</span>
        </a>

        <a href="<?= Auth::base('milestones') ?>" class="nav-item-link">
            <i class="bi bi-flag"></i>
            <span>Milestones</span>
        </a>

        <div class="nav-label">Management</div>

        <a href="<?= Auth::base('scope-guard') ?>" class="nav-item-link">
            <i class="bi bi-shield-check"></i>
            <span>ScopeGuard</span>
        </a>

        <a href="<?= Auth::base('invoices') ?>" class="nav-item-link">
            <i class="bi bi-receipt"></i>
            <span>Invoices</span>
        </a>

        <a href="<?= Auth::base('files') ?>" class="nav-item-link">
            <i class="bi bi-file-earmark-text"></i>
            <span>Files</span>
        </a>

        <a href="<?= Auth::base('reports') ?>" class="nav-item-link">
            <i class="bi bi-bar-chart-line"></i>
            <span>Reports</span>
        </a>
    </nav>

    <!-- User Profile Footer -->
    <div class="sidebar-footer">
        <div class="user-snippet">
            <div class="user-avatar"><?= $userInit ?></div>
            <div class="user-info">
                <div class="user-info-name" title="<?= $userName ?>"><?= $userName ?></div>
                <div class="user-info-role"><?= $userRole ?></div>
            </div>
        </div>
        <a href="<?= Auth::base('logout') ?>" class="btn-logout" title="Log Out">
            <i class="bi bi-box-arrow-right"></i>
        </a>
    </div>
</aside>

