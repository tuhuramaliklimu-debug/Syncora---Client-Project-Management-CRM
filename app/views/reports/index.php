<?php
// app/views/reports/index.php — Project & financial reports
//
// Provided by ReportController::index(): $tab, $tabs, $filters, $error, $options, $role
//   projects tab:  $report (rows, totals)
//   financial tab: $summary, $monthly, $methods, $clients, $invoices, $payments

$pageTitle = 'Reports';
$query = function (array $overrides = []) use ($filters, $tab): string {
    $q = array_merge(['tab' => $tab] + $filters, $overrides);
    if ($q['preset'] !== 'custom') {
        unset($q['from'], $q['to']);
    }
    return http_build_query(array_filter($q, fn($v) => $v !== null && $v !== '' && $v !== 0));
};
$date     = fn(?string $d): string => $d ? date('M j, Y', strtotime($d)) : '—';
$m        = fn($v): string => Money::format((float)$v);
$rangeTxt = $date($filters['from']) . ' – ' . $date($filters['to']);
$client   = $filters['client_id'] ? (array_column($options['clients'], 'name', 'id')[$filters['client_id']] ?? null) : null;
$project  = $filters['project_id'] ? (array_column($options['projects'], 'title', 'id')[$filters['project_id']] ?? null) : null;
$export   = fn(string $type): string => Auth::base('reports/export?' . $query(['type' => $type, 'tab' => null]));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports — Syncora</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/dashboard.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/clients.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/projects.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/invoices.css') ?>">
    <link rel="stylesheet" href="<?= Auth::base('assets/css/reports.css') ?>">
    <script src="<?= Auth::base('assets/js/forms.js') ?>" defer></script>
    <?php if ($tab === 'financial'): ?>
        <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js" defer></script>
    <?php endif; ?>
    <script src="<?= Auth::base('assets/js/reports.js') ?>" defer></script>
</head>
<body>

<div class="app-layout">
    <?php require __DIR__ . '/../layouts/sidebar.php'; ?>

    <div class="app-main">
        <?php require __DIR__ . '/../layouts/topbar.php'; ?>

        <main class="content-area">
            <?php require __DIR__ . '/../layouts/flash.php'; ?>

            <div class="module-header no-print">
                <div class="module-title-group">
                    <h1>Reports</h1>
                    <p>Project progress and financial summaries<?= $role === 'admin' ? ' across all freelancers' : '' ?>, ready to export.</p>
                </div>
                <div class="module-actions">
                    <button type="button" class="btn-secondary" data-print><i class="bi bi-printer"></i> <span>Print / PDF</span></button>
                    <?php if ($tab === 'projects'): ?>
                        <a href="<?= $export('projects') ?>" class="btn-action-primary"><i class="bi bi-filetype-csv"></i> <span>Export CSV</span></a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Print-only header -->
            <div class="rp-print-head">
                <strong>Syncora — <?= $tabs[$tab] ?> Report</strong>
                <span><?= $rangeTxt ?><?= $client ? ' · ' . htmlspecialchars($client) : '' ?><?= $project ? ' · ' . htmlspecialchars($project) : '' ?></span>
                <span>Generated <?= date('M j, Y g:i A') ?> by <?= htmlspecialchars(Auth::name()) ?></span>
            </div>

            <?php if ($error): ?>
                <div class="form-error-box no-print" role="alert"><?= htmlspecialchars($error) ?> Showing this year instead.</div>
            <?php endif; ?>

            <form method="GET" action="<?= Auth::base('reports') ?>" class="rp-filters no-print" data-report-filters>
                <input type="hidden" name="tab" value="<?= $tab ?>">
                <label>
                    <span>Period</span>
                    <select name="preset" class="form-select" data-preset>
                        <?php foreach (Report::PRESETS as $key => $label): ?>
                            <option value="<?= $key ?>" <?= $filters['preset'] === $key ? 'selected' : '' ?>><?= $label ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>From</span>
                    <input type="date" name="from" class="form-input" value="<?= htmlspecialchars($filters['from']) ?>">
                </label>
                <label>
                    <span>To</span>
                    <input type="date" name="to" class="form-input" value="<?= htmlspecialchars($filters['to']) ?>">
                </label>
                <label>
                    <span>Client</span>
                    <select name="client_id" class="form-select">
                        <option value="">All clients</option>
                        <?php foreach ($options['clients'] as $c): ?>
                            <option value="<?= (int)$c['id'] ?>" <?= $filters['client_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= htmlspecialchars($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>
                    <span>Project</span>
                    <select name="project_id" class="form-select">
                        <option value="">All projects</option>
                        <?php foreach ($options['projects'] as $p): ?>
                            <option value="<?= (int)$p['id'] ?>" <?= $filters['project_id'] === (int)$p['id'] ? 'selected' : '' ?>><?= htmlspecialchars($p['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="btn-action-primary"><i class="bi bi-funnel"></i> <span>Apply</span></button>
            </form>

            <nav class="rp-tabs no-print" aria-label="Report type">
                <?php foreach ($tabs as $key => $label): ?>
                    <a href="<?= Auth::base('reports?' . $query(['tab' => $key])) ?>" class="rp-tab <?= $tab === $key ? 'active' : '' ?>"
                       <?= $tab === $key ? 'aria-current="page"' : '' ?>>
                        <i class="bi <?= $key === 'projects' ? 'bi-kanban' : 'bi-cash-coin' ?>"></i> <?= $label ?>
                    </a>
                <?php endforeach; ?>
                <span class="rp-range"><i class="bi bi-calendar3"></i> <?= $rangeTxt ?></span>
            </nav>

            <?php if ($tab === 'projects'): ?>
                <?php $rows = $report['rows']; $t = $report['totals']; ?>
                <p class="rp-note">Projects active in this period. Money and progress columns are each project's lifetime totals.</p>
                <?php if (!$rows): ?>
                    <div class="inv-empty">
                        <div class="inv-empty-icon"><i class="bi bi-kanban"></i></div>
                        <h3>No projects in this period</h3>
                        <p>Try a longer period or clear the client and project filters.</p>
                    </div>
                <?php else: ?>
                    <div class="inv-table-container rp-table-wrap">
                        <table class="inv-table rp-table">
                            <thead>
                                <tr>
                                    <th scope="col">Project</th>
                                    <th scope="col">Status</th>
                                    <th scope="col">Deadline</th>
                                    <th scope="col">Tasks</th>
                                    <th scope="col">Milestones</th>
                                    <th scope="col" class="num">Budget</th>
                                    <th scope="col" class="num">Scope changes</th>
                                    <th scope="col" class="num">Invoiced</th>
                                    <th scope="col" class="num">Paid</th>
                                    <th scope="col" class="num">Outstanding</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rows as $r): ?>
                                    <?php $pct = $r['tasks_total'] ? round($r['tasks_done'] / $r['tasks_total'] * 100) : 0; ?>
                                    <tr>
                                        <td data-label="Project">
                                            <strong><?= htmlspecialchars($r['title']) ?></strong>
                                            <span class="inv-muted"><?= htmlspecialchars($r['client_name']) ?></span>
                                        </td>
                                        <td data-label="Status"><span class="rp-status rp-status-<?= htmlspecialchars($r['status']) ?>"><?= Report::PROJECT_STATUSES[$r['status']] ?? htmlspecialchars($r['status']) ?></span></td>
                                        <td data-label="Deadline"><?= $date($r['deadline']) ?></td>
                                        <td data-label="Tasks">
                                            <?= (int)$r['tasks_done'] ?>/<?= (int)$r['tasks_total'] ?>
                                            <span class="rp-bar" aria-hidden="true"><span style="width:<?= $pct ?>%"></span></span>
                                        </td>
                                        <td data-label="Milestones"><?= (int)$r['milestones_done'] ?>/<?= (int)$r['milestones_total'] ?></td>
                                        <td data-label="Budget" class="num"><?= $m($r['budget']) ?></td>
                                        <td data-label="Scope changes" class="num">
                                            <?= $m($r['changes_cost']) ?>
                                            <span class="inv-muted"><?= (int)$r['changes_approved'] ?> approved</span>
                                        </td>
                                        <td data-label="Invoiced" class="num"><?= $m($r['invoiced']) ?></td>
                                        <td data-label="Paid" class="num"><?= $m($r['paid']) ?></td>
                                        <td data-label="Outstanding" class="num"><strong class="<?= $r['outstanding'] > 0 ? 'inv-text-danger' : '' ?>"><?= $m($r['outstanding']) ?></strong></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th scope="row" colspan="5"><?= count($rows) ?> project<?= count($rows) === 1 ? '' : 's' ?></th>
                                    <td data-label="Budget" class="num"><?= $m($t['budget']) ?></td>
                                    <td data-label="Scope changes" class="num"><?= $m($t['changes_cost']) ?></td>
                                    <td data-label="Invoiced" class="num"><?= $m($t['invoiced']) ?></td>
                                    <td data-label="Paid" class="num"><?= $m($t['paid']) ?></td>
                                    <td data-label="Outstanding" class="num"><strong><?= $m($t['outstanding']) ?></strong></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                <?php endif; ?>

            <?php else: ?>
                <p class="rp-note">Invoiced amounts count by issue date; collected amounts by payment date.</p>

                <div class="rp-tiles">
                    <div class="rp-tile rp-tile-blue">
                        <span>Invoiced</span><strong><?= $m($summary['invoiced']) ?></strong>
                        <small><?= (int)$summary['invoices'] ?> invoice<?= (int)$summary['invoices'] === 1 ? '' : 's' ?> issued</small>
                    </div>
                    <div class="rp-tile rp-tile-green">
                        <span>Collected</span><strong><?= $m($summary['collected']) ?></strong>
                        <small><?= (int)$summary['payments'] ?> payment<?= (int)$summary['payments'] === 1 ? '' : 's' ?> received</small>
                    </div>
                    <div class="rp-tile rp-tile-yellow">
                        <span>Outstanding</span><strong><?= $m($summary['outstanding']) ?></strong>
                        <small>on invoices issued in this period</small>
                    </div>
                    <div class="rp-tile rp-tile-red">
                        <span>Overdue</span><strong><?= $m($summary['overdue']) ?></strong>
                        <small>past due date, unpaid</small>
                    </div>
                </div>

                <section class="rp-card">
                    <h2>Monthly revenue</h2>
                    <div class="rp-chart">
                        <canvas id="rpMonthly" aria-label="Invoiced and collected per month" role="img"
                                data-chart="<?= htmlspecialchars(json_encode($monthly)) ?>"
                                data-currency="<?= htmlspecialchars(Money::symbol()) ?>"></canvas>
                    </div>
                    <table class="rp-sr-table">
                        <caption>Monthly revenue</caption>
                        <thead><tr><th scope="col">Month</th><th scope="col">Invoiced</th><th scope="col">Collected</th></tr></thead>
                        <tbody>
                            <?php foreach ($monthly as $row): ?>
                                <tr><th scope="row"><?= $row['label'] ?></th><td><?= $m($row['invoiced']) ?></td><td><?= $m($row['collected']) ?></td></tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </section>

                <div class="rp-split">
                    <section class="rp-card">
                        <h2>By client</h2>
                        <?php if (!$clients): ?>
                            <p class="inv-muted">No invoices or payments in this period.</p>
                        <?php else: ?>
                            <div class="rp-scroll">
                                <table class="rp-mini">
                                    <thead><tr><th scope="col">Client</th><th scope="col" class="num">Invoiced</th><th scope="col" class="num">Collected</th><th scope="col" class="num">Outstanding</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($clients as $c): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($c['name']) ?></td>
                                                <td class="num"><?= $m($c['invoiced']) ?></td>
                                                <td class="num"><?= $m($c['collected']) ?></td>
                                                <td class="num"><?= $m($c['outstanding']) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </section>
                    <section class="rp-card">
                        <h2>By payment method</h2>
                        <?php if (!$methods): ?>
                            <p class="inv-muted">No payments in this period.</p>
                        <?php else: ?>
                            <?php $maxMethod = max(array_map(fn($x) => (float)$x['amount'], $methods)) ?: 1; ?>
                            <ul class="rp-methods">
                                <?php foreach ($methods as $x): ?>
                                    <li>
                                        <span class="rp-method-name"><?= htmlspecialchars($x['method']) ?> <small class="inv-muted">· <?= (int)$x['payments'] ?></small></span>
                                        <strong><?= $m($x['amount']) ?></strong>
                                        <span class="rp-bar" aria-hidden="true"><span style="width:<?= round((float)$x['amount'] / $maxMethod * 100) ?>%"></span></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </section>
                </div>

                <section class="rp-card">
                    <div class="rp-card-head">
                        <h2>Invoices issued <span class="inv-muted"><?= count($invoices) ?></span></h2>
                        <a href="<?= $export('invoices') ?>" class="btn-secondary no-print"><i class="bi bi-filetype-csv"></i> Export CSV</a>
                    </div>
                    <?php if (!$invoices): ?>
                        <p class="inv-muted">No invoices were issued in this period.</p>
                    <?php else: ?>
                        <div class="rp-scroll">
                            <table class="rp-mini">
                                <thead><tr><th scope="col">Invoice</th><th scope="col">Client / Project</th><th scope="col">Issued</th><th scope="col">Due</th><th scope="col" class="num">Total</th><th scope="col" class="num">Paid</th><th scope="col" class="num">Balance</th><th scope="col">Status</th></tr></thead>
                                <tbody>
                                    <?php foreach ($invoices as $i): ?>
                                        <tr>
                                            <td><a href="<?= Auth::base('invoices/view?id=' . (int)$i['id']) ?>"><?= htmlspecialchars($i['invoice_number']) ?></a></td>
                                            <td><?= htmlspecialchars($i['client_name']) ?> <span class="inv-muted">· <?= htmlspecialchars($i['project_title']) ?></span></td>
                                            <td><?= $date($i['issue_date']) ?></td>
                                            <td><?= $date($i['due_date']) ?></td>
                                            <td class="num"><?= $m($i['total_amount']) ?></td>
                                            <td class="num"><?= $m($i['paid_amount']) ?></td>
                                            <td class="num"><?= $m($i['balance']) ?></td>
                                            <td><span class="inv-badge inv-badge-<?= htmlspecialchars($i['status']) ?>"><?= htmlspecialchars(ucwords(str_replace('_', ' ', $i['status']))) ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>

                <section class="rp-card">
                    <div class="rp-card-head">
                        <h2>Payments received <span class="inv-muted"><?= count($payments) ?></span></h2>
                        <a href="<?= $export('payments') ?>" class="btn-secondary no-print"><i class="bi bi-filetype-csv"></i> Export CSV</a>
                    </div>
                    <?php if (!$payments): ?>
                        <p class="inv-muted">No payments were received in this period.</p>
                    <?php else: ?>
                        <div class="rp-scroll">
                            <table class="rp-mini">
                                <thead><tr><th scope="col">Date</th><th scope="col">Invoice</th><th scope="col">Client / Project</th><th scope="col">Method</th><th scope="col">Reference</th><th scope="col" class="num">Amount</th></tr></thead>
                                <tbody>
                                    <?php foreach ($payments as $p): ?>
                                        <tr>
                                            <td><?= $date($p['payment_date']) ?></td>
                                            <td><a href="<?= Auth::base('invoices/view?id=' . (int)$p['invoice_id']) ?>"><?= htmlspecialchars($p['invoice_number']) ?></a></td>
                                            <td><?= htmlspecialchars($p['client_name']) ?> <span class="inv-muted">· <?= htmlspecialchars($p['project_title']) ?></span></td>
                                            <td><?= htmlspecialchars($p['payment_method']) ?></td>
                                            <td><?= htmlspecialchars((string)$p['transaction_reference']) ?: '—' ?></td>
                                            <td class="num"><?= $m($p['amount']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        </main>
    </div>
</div>

</body>
</html>
