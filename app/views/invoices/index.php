<?php
// app/views/invoices/index.php — invoice dashboard and list
//
// Provided by InvoiceController::index():
//   $stats, $invoices, $total, $page, $pages, $filters, $options, $canManage, $isClient

$pageTitle = 'Invoices';

$filterUrl = function (array $overrides = []) use ($filters): string {
    $params = array_merge($filters, ['page' => null], $overrides);
    if ($params['sort'] === 'newest') {
        unset($params['sort']);
    }
    if (($params['page'] ?? 1) <= 1) {
        unset($params['page']);
    }
    $params = array_filter($params, fn($v) => $v !== null && $v !== '' && $v !== 0);
    return Auth::base('invoices' . ($params ? '?' . http_build_query($params) : ''));
};

$hasFilters = $filters['search'] !== '' || $filters['status'] !== '' || $filters['client_id'] || $filters['project_id'];
$date       = fn(string $d): string => date('M j, Y', strtotime($d));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php require __DIR__ . '/_head.php'; ?>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <?php
                $invoiced   = (float)$stats['invoiced'];
                $pctOf      = fn(float $v): float => $invoiced > 0 ? max(0, min(100, round($v / $invoiced * 100, 1))) : 0;
                $paidPct    = $pctOf((float)$stats['collected']);
                $overduePct = min($pctOf((float)$stats['overdue_amount']), 100 - $paidPct);
                $duePct     = max(0, min($pctOf((float)$stats['outstanding']), 100 - $paidPct) - $overduePct);
            ?>
            <section class="inv-hero">
                <div class="inv-hero-main">
                    <span class="inv-eyebrow"><i class="bi bi-receipt"></i> Billing</span>
                    <h1>Invoices</h1>
                    <p>
                        <?= $isClient
                            ? 'Your invoices, payments and outstanding balances.'
                            : 'Bill clients, record payments and keep track of what is outstanding.' ?>
                    </p>
                    <?php if ($canManage): ?>
                        <a href="<?= Auth::base('invoices/create' . ($filters['project_id'] ? '?project_id=' . $filters['project_id'] : '')) ?>" class="btn-action-primary">
                            <i class="bi bi-plus-lg"></i> <span>New Invoice</span>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="inv-hero-meter">
                    <div class="inv-meter-head">
                        <span>Collection rate</span>
                        <strong><?= rtrim(rtrim(number_format($paidPct, 1), '0'), '.') ?>%</strong>
                    </div>
                    <div class="inv-meter" role="img" aria-label="<?= $paidPct ?>% of invoiced amount collected">
                        <span class="inv-meter-paid" style="width: <?= $paidPct ?>%"></span>
                        <span class="inv-meter-due" style="width: <?= $duePct ?>%"></span>
                        <span class="inv-meter-overdue" style="width: <?= $overduePct ?>%"></span>
                    </div>
                    <ul class="inv-meter-legend">
                        <li><i class="inv-dot inv-dot-paid"></i> Collected</li>
                        <li><i class="inv-dot inv-dot-due"></i> Awaiting</li>
                        <li><i class="inv-dot inv-dot-overdue"></i> Overdue</li>
                    </ul>
                </div>
            </section>

            <div class="stats-grid inv-stats">
                <div class="stat-card">
                    <div class="stat-card-icon inv-icon-invoiced"><i class="bi bi-receipt"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label"><?= $isClient ? 'Total Billed' : 'Total Invoiced' ?></span>
                        <h3 class="stat-value"><?= Money::format($stats['invoiced']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['total']) ?> invoice<?= $stats['total'] === 1 ? '' : 's' ?></span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon inv-icon-paid"><i class="bi bi-cash-stack"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label"><?= $isClient ? 'Paid' : 'Collected' ?></span>
                        <h3 class="stat-value"><?= Money::format($stats['collected']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['paid']) ?> fully paid</span>
                    </div>
                </div>
                <div class="stat-card">
                    <div class="stat-card-icon inv-icon-outstanding"><i class="bi bi-hourglass-split"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Outstanding</span>
                        <h3 class="stat-value"><?= Money::format($stats['outstanding']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['unpaid'] + $stats['partially_paid']) ?> awaiting payment</span>
                    </div>
                </div>
                <a class="stat-card inv-stat-link" href="<?= $filterUrl(['status' => 'overdue']) ?>">
                    <div class="stat-card-icon inv-icon-overdue"><i class="bi bi-exclamation-octagon"></i></div>
                    <div class="stat-card-info">
                        <span class="stat-label">Overdue</span>
                        <h3 class="stat-value <?= $stats['overdue'] ? 'inv-text-danger' : '' ?>"><?= Money::format($stats['overdue_amount']) ?></h3>
                        <span class="stat-sub"><?= number_format($stats['overdue']) ?> invoice<?= $stats['overdue'] === 1 ? '' : 's' ?> past due</span>
                    </div>
                </a>
            </div>

            <div class="toolbar-card inv-toolbar">
                <nav class="filter-tabs" aria-label="Filter by status">
                    <a href="<?= $filterUrl(['status' => '']) ?>" class="filter-tab <?= $filters['status'] === '' ? 'active' : '' ?>">
                        All <span class="tab-badge"><?= $stats['total'] ?></span>
                    </a>
                    <?php foreach (Invoice::STATUSES as $key => $label): ?>
                        <a href="<?= $filterUrl(['status' => $key]) ?>" class="filter-tab <?= $filters['status'] === $key ? 'active' : '' ?>">
                            <?= $label ?> <span class="tab-badge"><?= $stats[$key] ?></span>
                        </a>
                    <?php endforeach; ?>
                </nav>

                <form method="GET" action="<?= Auth::base('invoices') ?>" class="inv-filter-form">
                    <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= htmlspecialchars($filters['status']) ?>"><?php endif; ?>
                    <div class="search-input-wrapper">
                        <i class="bi bi-search"></i>
                        <input type="search" name="search" aria-label="Search invoices"
                               placeholder="Invoice #, project or client..." value="<?= htmlspecialchars($filters['search']) ?>">
                    </div>
                    <?php if (!$isClient && count($options['clients']) > 1): ?>
                        <select name="client_id" class="form-select" aria-label="Filter by client" data-autosubmit>
                            <option value="">All clients</option>
                            <?php foreach ($options['clients'] as $c): ?>
                                <option value="<?= (int)$c['id'] ?>" <?= $filters['client_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <?php if (count($options['projects']) > 1): ?>
                        <select name="project_id" class="form-select" aria-label="Filter by project" data-autosubmit>
                            <option value="">All projects</option>
                            <?php foreach ($options['projects'] as $p): ?>
                                <option value="<?= (int)$p['id'] ?>" <?= $filters['project_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['title']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    <?php endif; ?>
                    <select name="sort" class="form-select" aria-label="Sort" data-autosubmit>
                        <?php foreach (Invoice::SORTS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['sort'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="btn-secondary" title="Search"><i class="bi bi-search"></i></button>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('invoices') ?>" class="btn-secondary" title="Reset filters"><i class="bi bi-x-lg"></i></a>
                    <?php endif; ?>
                </form>
            </div>

            <?php if (!$invoices): ?>
                <div class="inv-empty">
                    <div class="inv-empty-icon"><i class="bi bi-receipt-cutoff"></i></div>
                    <h3><?= $hasFilters ? 'No matching invoices' : 'No invoices yet' ?></h3>
                    <p>
                        <?php if ($hasFilters): ?>
                            No invoices match your search or filters.
                        <?php elseif ($canManage): ?>
                            Create your first invoice to bill a client for project work and track their payments.
                        <?php else: ?>
                            Invoices will appear here once they are issued.
                        <?php endif; ?>
                    </p>
                    <?php if ($hasFilters): ?>
                        <a href="<?= Auth::base('invoices') ?>" class="btn-secondary">Clear Filters</a>
                    <?php elseif ($canManage): ?>
                        <a href="<?= Auth::base('invoices/create') ?>" class="btn-action-primary"><i class="bi bi-plus-lg"></i> <span>Create Invoice</span></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="inv-table-container">
                    <table class="inv-table">
                        <thead>
                            <tr>
                                <th scope="col">Invoice</th>
                                <th scope="col">Client &amp; Project</th>
                                <th scope="col">Issued / Due</th>
                                <th scope="col" class="num">Total</th>
                                <th scope="col" class="num">Balance</th>
                                <th scope="col">Status</th>
                                <th scope="col" class="inv-col-action">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($invoices as $inv): ?>
                                <?php
                                    $url     = Auth::base('invoices/view?id=' . (int)$inv['id']);
                                    $balance = (float)$inv['balance'];
                                    $rowTotal = (float)$inv['total_amount'];
                                    $rowPaid  = $rowTotal > 0 ? max(0, min(100, round(($rowTotal - $balance) / $rowTotal * 100))) : 0;
                                ?>
                                <tr class="inv-row inv-row-<?= htmlspecialchars($inv['status']) ?>">
                                    <td data-label="Invoice">
                                        <a href="<?= $url ?>" class="inv-number-link"><?= htmlspecialchars($inv['invoice_number']) ?></a>
                                    </td>
                                    <td data-label="Client">
                                        <div class="inv-client">
                                            <span class="inv-avatar" aria-hidden="true"><?= htmlspecialchars(mb_strtoupper(mb_substr($inv['client_name'], 0, 1))) ?></span>
                                            <div>
                                                <strong><?= htmlspecialchars($inv['client_name']) ?></strong>
                                                <span class="inv-muted"><?= htmlspecialchars($inv['project_title']) ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td data-label="Due">
                                        <span class="<?= $inv['status'] === 'overdue' ? 'inv-text-danger' : '' ?>"><?= $date($inv['due_date']) ?></span>
                                        <span class="inv-muted">Issued <?= $date($inv['issue_date']) ?></span>
                                    </td>
                                    <td data-label="Total" class="num"><?= Money::format((float)$inv['total_amount']) ?></td>
                                    <td data-label="Balance" class="num">
                                        <strong class="<?= $balance > 0 ? '' : 'inv-text-success' ?>"><?= Money::format($balance) ?></strong>
                                        <span class="inv-mini-bar" title="<?= $rowPaid ?>% paid"><span style="width: <?= $rowPaid ?>%"></span></span>
                                    </td>
                                    <td data-label="Status">
                                        <span class="inv-badge inv-badge-<?= htmlspecialchars($inv['status']) ?>"><?= Invoice::STATUSES[$inv['status']] ?? htmlspecialchars($inv['status']) ?></span>
                                    </td>
                                    <td class="inv-col-action">
                                        <?php if ($canManage && $balance > 0): ?>
                                            <a href="<?= $url ?>#record-payment" class="btn-action-primary inv-row-btn">Record Payment</a>
                                        <?php else: ?>
                                            <a href="<?= $url ?>" class="btn-secondary inv-row-btn">View</a>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <nav class="inv-pagination" aria-label="Pagination">
                    <span class="inv-muted">
                        Showing <?= ($page - 1) * Invoice::PER_PAGE + 1 ?>–<?= min($page * Invoice::PER_PAGE, $total) ?> of <?= $total ?>
                    </span>
                    <?php if ($pages > 1): ?>
                        <div class="inv-pages">
                            <?php if ($page > 1): ?>
                                <a href="<?= $filterUrl(['page' => $page - 1]) ?>" class="btn-secondary" aria-label="Previous page"><i class="bi bi-chevron-left"></i></a>
                            <?php endif; ?>
                            <?php for ($i = 1; $i <= $pages; $i++): ?>
                                <a href="<?= $filterUrl(['page' => $i]) ?>" class="inv-page <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                            <?php endfor; ?>
                            <?php if ($page < $pages): ?>
                                <a href="<?= $filterUrl(['page' => $page + 1]) ?>" class="btn-secondary" aria-label="Next page"><i class="bi bi-chevron-right"></i></a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </nav>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
