<?php
// app/views/layouts/topbar.php — Application header navigation
$role = htmlspecialchars(Auth::role());
$name = htmlspecialchars(Auth::name());
?>
<header class="app-topbar">
    <div class="topbar-left">
        <button type="button" class="btn-sidebar-toggle" onclick="toggleSidebar()" aria-label="Toggle menu">
            <i class="bi bi-list"></i>
        </button>

        <div class="search-bar">
            <i class="bi bi-search"></i>
            <input type="text" placeholder="Search projects, clients..." aria-label="Search">
        </div>
    </div>

    <div class="topbar-right">
        <span class="role-pill"><?= $role ?></span>

        <span class="text-muted d-none d-md-inline" style="font-size:0.82rem; color:var(--color-muted);">
            <?= date('D, M j, Y') ?>
        </span>

        <?php if ($role !== 'client'): ?>
        <a href="<?= Auth::base('projects/create') ?>" class="btn-action-primary">
            <i class="bi bi-plus-lg"></i>
            <span>New Project</span>
        </a>
        <?php endif; ?>
    </div>
</header>

