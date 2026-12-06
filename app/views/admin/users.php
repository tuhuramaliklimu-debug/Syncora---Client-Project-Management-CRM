<?php
// app/views/admin/users.php — Admin user management.
// Provided by AdminController::users(): $stats, $users, $total, $page, $pages, $filters, $meId

$url = function (array $overrides = []) use ($filters): string {
    $q = array_filter(array_merge($filters, $overrides), fn($v) => $v !== '' && $v !== null && $v !== 1);
    return Auth::base('admin/users' . ($q ? '?' . http_build_query($q) : ''));
};
$plural = fn(int $n, string $word): string => $n . ' ' . $word . ($n === 1 ? '' : 's');
$csrf   = htmlspecialchars(Auth::csrfToken());
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Users — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/invoices.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/admin.css') ?>?v=<?= filemtime(ROOT . '/public/assets/css/admin.css') ?>">
    <script src="<?= Auth::base('assets/js/forms.js') ?>" defer></script>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <div class="module-header">
                <div class="module-title-group">
                    <h1>Users</h1>
                    <p>Everyone with a Syncora account. Suspend access or change what a user can do.</p>
                </div>
            </div>

            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Total Users</span>
                        <div class="stat-icon accent-blue"><i class="bi bi-people-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['total']) ?></div>
                    <div class="stat-meta"><i class="bi bi-shield-lock"></i> <?= $plural($stats['admin'], 'admin') ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Active</span>
                        <div class="stat-icon accent-green"><i class="bi bi-person-check-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['active']) ?></div>
                    <div class="stat-meta"><i class="bi bi-door-open"></i> Can sign in</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Suspended</span>
                        <div class="stat-icon accent-peach"><i class="bi bi-person-slash"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['suspended'] + $stats['inactive']) ?></div>
                    <div class="stat-meta"><i class="bi bi-lock"></i> Blocked from signing in</div>
                </div>
                <div class="stat-card">
                    <div class="stat-header">
                        <span class="stat-title">Freelancers</span>
                        <div class="stat-icon accent-yellow"><i class="bi bi-briefcase-fill"></i></div>
                    </div>
                    <div class="stat-value"><?= number_format($stats['freelancer']) ?></div>
                    <div class="stat-meta"><i class="bi bi-person"></i> <?= $stats['client'] + $stats['customer'] ?> clients &amp; customers</div>
                </div>
            </div>

            <div class="toolbar-card">
                <div class="filter-tabs">
                    <a href="<?= $url(['role' => '', 'page' => '']) ?>" class="filter-tab <?= $filters['role'] === '' ? 'active' : '' ?>">
                        <span>All</span><span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach (User::ROLES as $key => $label): ?>
                        <a href="<?= $url(['role' => $key, 'page' => '']) ?>" class="filter-tab <?= $filters['role'] === $key ? 'active' : '' ?>">
                            <span><?= $label ?>s</span><span class="tab-badge"><?= $stats[$key] ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <form method="GET" action="<?= Auth::base('admin/users') ?>" class="search-box-form">
                    <?php if ($filters['role'] !== ''): ?>
                        <input type="hidden" name="role" value="<?= htmlspecialchars($filters['role']) ?>">
                    <?php endif; ?>
                    <select name="status" class="form-select adm-status-filter" aria-label="Filter by status" onchange="this.form.submit()">
                        <option value="">Any status</option>
                        <?php foreach (User::STATUSES as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['status'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="text" name="search" placeholder="Search by name or email..." aria-label="Search users"
                               value="<?= htmlspecialchars($filters['search']) ?>">
                    </div>
                    <?php if ($filters['search'] !== '' || $filters['status'] !== ''): ?>
                        <a href="<?= $url(['search' => '', 'status' => '', 'page' => '']) ?>" class="btn-secondary" title="Clear filters" style="padding:0.55rem 0.75rem;">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                </form>
            </div>

            <div class="table-card">
                <div class="table-card-header">
                    <h2 class="table-card-title">
                        <i class="bi bi-people" style="color:var(--color-primary);"></i>
                        <span>Accounts (<?= $total ?>)</span>
                    </h2>
                </div>

                <?php if (!$users): ?>
                    <div class="empty-state">
                        <i class="bi bi-person-x"></i>
                        <div class="empty-state-title">No users found</div>
                        <p class="empty-state-desc">No accounts match your current search and filters.</p>
                    </div>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>User</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Owns</th>
                                    <th>Joined</th>
                                    <th style="text-align:right;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($users as $u):
                                $id     = (int)$u['id'];
                                $isMe   = $id === $meId;
                                $active = $u['status'] === 'active';
                                $name   = htmlspecialchars($u['name']);
                                $owns   = array_filter([
                                    $u['owned_projects'] ? $plural((int)$u['owned_projects'], 'project') : '',
                                    $u['owned_clients']  ? $plural((int)$u['owned_clients'], 'client') : '',
                                    $u['portal_links']   ? $plural((int)$u['portal_links'], 'portal link') : '',
                                ]);
                                $roleWarn = $owns ? ' They currently have ' . implode(', ', $owns) . ', which may become unreachable under a different role.' : '';
                            ?>
                                <tr class="<?= $active ? '' : 'adm-row-blocked' ?>">
                                    <td>
                                        <div class="client-name-cell">
                                            <div class="client-avatar avatar-pastel-<?= $id % 5 + 1 ?>"><?= htmlspecialchars(mb_strtoupper(mb_substr($u['name'], 0, 2))) ?></div>
                                            <div>
                                                <div class="adm-name"><?= $name ?><?php if ($isMe): ?> <span class="adm-you">You</span><?php endif; ?></div>
                                                <div class="client-company-sub">
                                                    <?= htmlspecialchars($u['email']) ?>
                                                    <?php if ($u['google_id']): ?><i class="bi bi-google" title="Signs in with Google"></i><?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td><span class="adm-role adm-role-<?= $u['role'] ?>"><?= User::ROLES[$u['role']] ?></span></td>
                                    <td>
                                        <span class="badge-client-status <?= $active ? 'badge-client-active' : 'adm-badge-suspended' ?>">
                                            <i class="bi bi-<?= $active ? 'check-circle' : 'slash-circle' ?>"></i> <?= User::STATUSES[$u['status']] ?>
                                        </span>
                                    </td>
                                    <td class="adm-owns"><?= $owns ? htmlspecialchars(implode(' · ', $owns)) : '<span class="inv-muted">—</span>' ?></td>
                                    <td class="adm-joined"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                                    <td>
                                        <?php if ($isMe): ?>
                                            <div class="adm-actions inv-muted">Your account</div>
                                        <?php else: ?>
                                            <div class="adm-actions">
                                                <form method="POST" action="<?= Auth::base('admin/users/role') ?>" class="adm-role-form" data-async
                                                      data-confirm="Change <?= $name ?>'s role? It takes effect on their next page load.<?= htmlspecialchars($roleWarn) ?>"
                                                      data-confirm-label="Change role">
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                    <input type="hidden" name="id" value="<?= $id ?>">
                                                    <select name="role" class="form-select" aria-label="Role for <?= $name ?>">
                                                        <?php foreach (User::ROLES as $key => $label): ?>
                                                            <option value="<?= $key ?>" <?= $u['role'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                    <button type="submit" class="btn-secondary adm-save" title="Save role" aria-label="Save role for <?= $name ?>"><i class="bi bi-check-lg"></i></button>
                                                </form>
                                                <form method="POST" action="<?= Auth::base('admin/users/status') ?>" data-async
                                                      <?php if ($active): ?>data-confirm="Suspend <?= $name ?>? They will be signed out and cannot sign in until reactivated." data-confirm-label="Suspend" data-confirm-tone="danger"<?php endif; ?>>
                                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                    <input type="hidden" name="id" value="<?= $id ?>">
                                                    <input type="hidden" name="status" value="<?= $active ? 'suspended' : 'active' ?>">
                                                    <button type="submit" class="adm-btn <?= $active ? 'adm-btn-suspend' : 'adm-btn-reactivate' ?>">
                                                        <i class="bi bi-<?= $active ? 'person-slash' : 'person-check' ?>"></i>
                                                        <span><?= $active ? 'Suspend' : 'Reactivate' ?></span>
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>

            <?php if ($users): ?>
                <nav class="inv-pagination" aria-label="Pagination">
                    <span class="inv-muted">
                        Showing <?= ($page - 1) * User::ADMIN_PER_PAGE + 1 ?>–<?= min($page * User::ADMIN_PER_PAGE, $total) ?> of <?= $total ?>
                    </span>
                    <?php if ($pages > 1): ?>
                        <div class="inv-pages">
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="<?= $url(['page' => $i]) ?>" class="inv-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                        </div>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
