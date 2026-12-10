<?php
// app/views/invoices/view.php — printable invoice, payment summary, payment form and history
//
// Provided by InvoiceController::view(): $invoice, $items, $payments, $canManage,
//   $isClient, $paymentUpdates, $pendingCents (client-reported payments awaiting review)

$invoiceId = (int)$invoice['id'];
$pageTitle = $invoice['invoice_number'];
$status    = $invoice['status'];
$total     = (float)$invoice['total_amount'];
$paid      = (float)$invoice['paid_amount'];
$balance   = (float)$invoice['balance'];
$paidPct   = $total > 0 ? min(100, round($paid / $total * 100)) : 0;
$csrf      = Auth::csrfToken();
$date      = fn(?string $d): string => $d ? date('M j, Y', strtotime($d)) : '—';
$qty       = fn(string $q): string => rtrim(rtrim($q, '0'), '.');

$daysOverdue = $status === 'overdue' ? (int)(new DateTime($invoice['due_date']))->diff(new DateTime('today'))->days : 0;

// Client payment updates
$pendingCount   = count(array_filter($paymentUpdates, fn($u) => $u['status'] === 'pending'));
$availableCents = max(0, Money::toCents($balance) - $pendingCents);   // what the client can still report
$available      = Money::fromCents($availableCents);
$dateTime       = fn(?string $d): string => $d ? date('M j, Y g:i a', strtotime($d)) : '—';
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

            <div class="inv-page-actions no-print">
                <a href="<?= Auth::base('invoices') ?>" class="btn-secondary inv-back"><i class="bi bi-arrow-left"></i> All Invoices</a>
                <div class="inv-action-group">
                    <button type="button" class="btn-secondary" data-print><i class="bi bi-printer"></i> Print / PDF</button>
                    <?php if ($canManage): ?>
                        <a href="<?= Auth::base('invoices/edit?id=' . $invoiceId) ?>" class="btn-secondary"><i class="bi bi-pencil"></i> Edit</a>
                        <?php if (!$payments): ?>
                            <form method="POST" action="<?= Auth::base('invoices/delete') ?>" data-async
                                  data-confirm="Delete invoice <?= htmlspecialchars($invoice['invoice_number']) ?>? This cannot be undone."
                                  data-confirm-label="Delete Invoice" data-confirm-tone="danger">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="id" value="<?= $invoiceId ?>">
                                <button type="submit" class="btn-secondary btn-danger-soft"><i class="bi bi-trash3"></i> Delete</button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($status === 'overdue'): ?>
                <div class="inv-alert inv-alert-overdue no-print">
                    <i class="bi bi-exclamation-octagon-fill"></i>
                    <span><strong><?= Money::format($balance) ?></strong> is <?= $daysOverdue ?> day<?= $daysOverdue === 1 ? '' : 's' ?> overdue (due <?= $date($invoice['due_date']) ?>).</span>
                    <?php if ($canManage && $invoice['client_user_id']): ?>
                        <span class="inv-reminder">
                            <?php if ($lastReminder): ?>
                                <small>Last reminder: <?= date('M j, g:i A', strtotime($lastReminder)) ?></small>
                            <?php endif; ?>
                            <form method="POST" action="<?= Auth::base('invoices/remind') ?>" data-async
                                  data-confirm="Send <?= htmlspecialchars($invoice['client_name']) ?> a payment reminder for <?= htmlspecialchars(Money::format($balance)) ?>?"
                                  data-confirm-label="Send Reminder">
                                <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                                <button type="submit" class="btn-secondary inv-remind-btn"><i class="bi bi-bell"></i> Send reminder</button>
                            </form>
                        </span>
                    <?php elseif ($canManage): ?>
                        <small class="inv-reminder">No client portal account — remind them directly.</small>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="inv-detail-grid">
                <!-- Invoice document (printable) -->
                <article class="inv-document inv-doc-<?= htmlspecialchars($status) ?>" aria-label="Invoice <?= htmlspecialchars($invoice['invoice_number']) ?>">
                    <header class="inv-doc-header">
                        <div>
                            <div class="inv-doc-brand"><i class="bi bi-layers-half"></i> <?= htmlspecialchars($invoice['freelancer_name']) ?></div>
                            <div class="inv-muted"><?= htmlspecialchars($invoice['freelancer_email']) ?></div>
                            <?php if (!empty($invoice['freelancer_phone'])): ?>
                                <div class="inv-muted"><?= htmlspecialchars($invoice['freelancer_phone']) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="inv-doc-title">
                            <h1>INVOICE</h1>
                            <div class="inv-doc-number"><?= htmlspecialchars($invoice['invoice_number']) ?></div>
                            <span class="inv-badge inv-badge-<?= htmlspecialchars($status) ?>"><?= Invoice::STATUSES[$status] ?? htmlspecialchars($status) ?></span>
                        </div>
                    </header>

                    <section class="inv-doc-meta">
                        <div>
                            <h4>Bill to</h4>
                            <strong><?= htmlspecialchars($invoice['client_name']) ?></strong>
                            <?php if (!empty($invoice['client_company'])): ?><div><?= htmlspecialchars($invoice['client_company']) ?></div><?php endif; ?>
                            <div class="inv-muted"><?= htmlspecialchars($invoice['client_email']) ?></div>
                            <?php if (!empty($invoice['client_phone'])): ?><div class="inv-muted"><?= htmlspecialchars($invoice['client_phone']) ?></div><?php endif; ?>
                            <?php if (!empty($invoice['client_address'])): ?><div class="inv-muted inv-pre"><?= htmlspecialchars($invoice['client_address']) ?></div><?php endif; ?>
                        </div>
                        <dl class="inv-doc-dates">
                            <div><dt>Issue date</dt><dd><?= $date($invoice['issue_date']) ?></dd></div>
                            <div><dt>Due date</dt><dd class="<?= $status === 'overdue' ? 'inv-text-danger' : '' ?>"><?= $date($invoice['due_date']) ?></dd></div>
                            <div><dt>Project</dt><dd><?= htmlspecialchars($invoice['project_title']) ?></dd></div>
                        </dl>
                    </section>

                    <div class="inv-doc-table-wrap">
                        <table class="inv-doc-table">
                            <thead>
                                <tr><th>Description</th><th class="num">Qty</th><th class="num">Unit price</th><th class="num">Amount</th></tr>
                            </thead>
                            <tbody>
                                <?php foreach ($items as $item): ?>
                                    <tr>
                                        <td><?= htmlspecialchars($item['description']) ?></td>
                                        <td class="num"><?= htmlspecialchars($qty($item['quantity'])) ?></td>
                                        <td class="num"><?= Money::format((float)$item['unit_price']) ?></td>
                                        <td class="num"><?= Money::format((float)$item['total']) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="inv-doc-summary">
                        <div class="inv-doc-notes">
                            <?php if (!empty($invoice['notes'])): ?>
                                <h4>Notes</h4>
                                <div class="inv-pre"><?= htmlspecialchars($invoice['notes']) ?></div>
                            <?php endif; ?>
                        </div>
                        <dl class="inv-doc-totals">
                            <div><dt>Subtotal</dt><dd><?= Money::format((float)$invoice['subtotal']) ?></dd></div>
                            <div><dt>Tax (<?= htmlspecialchars(rtrim(rtrim(number_format((float)$invoice['tax_rate'], 2), '0'), '.')) ?>%)</dt><dd><?= Money::format((float)$invoice['tax']) ?></dd></div>
                            <div class="inv-grand"><dt>Total</dt><dd><?= Money::format($total) ?></dd></div>
                            <div><dt>Paid</dt><dd><?= Money::format($paid) ?></dd></div>
                            <div class="inv-balance"><dt>Balance due</dt><dd><?= Money::format($balance) ?></dd></div>
                        </dl>
                    </div>
                </article>

                <!-- Side panel: payments -->
                <aside class="inv-side no-print">
                    <section class="profile-card">
                        <div class="profile-card-header"><h3><i class="bi bi-cash-coin"></i> Payment Summary</h3></div>
                        <div class="profile-card-body">
                            <div class="inv-balance-hero inv-balance-<?= htmlspecialchars($status) ?>">
                                <span><?= $balance > 0 ? 'Balance due' : 'Settled' ?></span>
                                <strong><?= Money::format($balance) ?></strong>
                                <small>
                                    <?php if ($status === 'overdue'): ?>
                                        <?= $daysOverdue ?> day<?= $daysOverdue === 1 ? '' : 's' ?> past due
                                    <?php elseif ($balance > 0): ?>
                                        Due <?= $date($invoice['due_date']) ?>
                                    <?php else: ?>
                                        Paid in full
                                    <?php endif; ?>
                                </small>
                            </div>
                            <div class="inv-progress" role="progressbar" aria-valuenow="<?= $paidPct ?>" aria-valuemin="0" aria-valuemax="100" aria-label="Paid">
                                <div class="inv-progress-fill" style="width: <?= $paidPct ?>%"></div>
                            </div>
                            <div class="inv-progress-meta"><span><?= $paidPct ?>% paid</span><span><?= count($payments) ?> payment<?= count($payments) === 1 ? '' : 's' ?></span></div>
                            <div class="inv-summary-row"><span>Total</span><strong><?= Money::format($total) ?></strong></div>
                            <div class="inv-summary-row"><span>Paid</span><strong class="inv-text-success"><?= Money::format($paid) ?></strong></div>
                            <div class="inv-summary-row"><span>Outstanding</span><strong class="<?= $balance > 0 ? 'inv-text-danger' : '' ?>"><?= Money::format($balance) ?></strong></div>
                        </div>
                    </section>

                    <?php if ($canManage && $pendingCount > 0): ?>
                        <a href="#payment-updates" class="inv-alert inv-alert-review">
                            <i class="bi bi-bell-fill"></i>
                            <span><strong><?= $pendingCount ?> payment update<?= $pendingCount === 1 ? '' : 's' ?></strong> from the client
                                waiting for your review (<?= Money::format(Money::fromCents($pendingCents)) ?>).</span>
                        </a>
                    <?php endif; ?>

                    <?php if ($isClient && $balance > 0): ?>
                        <section class="profile-card" id="report-payment">
                            <div class="profile-card-header"><h3><i class="bi bi-phone"></i> Report a Payment</h3></div>
                            <div class="profile-card-body">
                                <?php if ($availableCents <= 0): ?>
                                    <p class="inv-muted inv-report-wait">
                                        <i class="bi bi-hourglass-split"></i>
                                        Your payment updates cover the full balance. Your freelancer will confirm them soon.
                                    </p>
                                <?php else: ?>
                                    <p class="inv-muted inv-report-intro">
                                        Paid with bKash, Nagad or Rocket? Send the details here. The balance updates once your freelancer confirms it.
                                    </p>
                                    <form method="POST" action="<?= Auth::base('invoices/payment-update') ?>" data-async
                                          enctype="multipart/form-data" class="inv-payment-form"
                                          data-confirm="Send this payment update to your freelancer?" data-confirm-label="Send Update">
                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                        <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                                        <div class="form-error-box" role="alert" hidden></div>

                                        <fieldset class="form-group inv-method-group">
                                            <legend class="form-label">Paid with <span class="required-star">*</span></legend>
                                            <div class="inv-method-options">
                                                <?php foreach (Invoice::CLIENT_PAYMENT_METHODS as $i => $m): ?>
                                                    <label class="inv-method inv-method-<?= strtolower($m) ?>">
                                                        <input type="radio" name="payment_method" value="<?= htmlspecialchars($m) ?>" <?= $i === 0 ? 'checked' : '' ?> required>
                                                        <span><?= htmlspecialchars($m) ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </fieldset>
                                        <div class="form-group">
                                            <label class="form-label" for="puAmount">Amount paid (<?= htmlspecialchars(Money::symbol()) ?>) <span class="required-star">*</span></label>
                                            <div class="inv-amount-field">
                                                <input type="number" id="puAmount" name="amount" class="form-input" required
                                                       min="0.01" max="<?= number_format($available, 2, '.', '') ?>" step="0.01" placeholder="0.00">
                                                <button type="button" class="btn-secondary" data-fill-amount="<?= number_format($available, 2, '.', '') ?>">Full amount</button>
                                            </div>
                                            <span class="inv-muted">Up to <?= Money::format($available) ?><?= $pendingCents > 0 ? ' (after your pending updates)' : '' ?>.</span>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="puTrx">Transaction ID (TrxID) <span class="required-star">*</span></label>
                                            <input type="text" id="puTrx" name="transaction_id" class="form-input inv-mono" required
                                                   minlength="6" maxlength="30" pattern="[A-Za-z0-9 ]{6,30}" autocomplete="off"
                                                   placeholder="e.g. 9BK4X7QW2M">
                                            <span class="inv-muted">From the confirmation SMS or app receipt.</span>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="puDate">Payment date <span class="required-star">*</span></label>
                                            <input type="date" id="puDate" name="payment_date" class="form-input" required
                                                   max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="puSender">Sent from number <span class="inv-optional">(optional)</span></label>
                                            <input type="tel" id="puSender" name="sender_number" class="form-input" inputmode="tel"
                                                   maxlength="16" placeholder="01XXXXXXXXX">
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="puReceipt">Receipt screenshot <span class="inv-optional">(optional)</span></label>
                                            <input type="file" id="puReceipt" name="receipt" class="form-input"
                                                   accept=".png,.jpg,.jpeg,.webp,.pdf" data-max-bytes="<?= FileUpload::MAX_BYTES ?>">
                                            <span class="inv-muted">PNG, JPG, WEBP or PDF, up to <?= FileUpload::MAX_BYTES / 1048576 ?> MB.</span>
                                        </div>
                                        <div class="form-group">
                                            <label class="form-label" for="puNote">Note <span class="inv-optional">(optional)</span></label>
                                            <textarea id="puNote" name="note" class="form-textarea" rows="2" maxlength="1000"></textarea>
                                        </div>
                                        <button type="submit" class="btn-action-primary inv-full-btn">
                                            <i class="bi bi-send"></i> <span>Send Payment Update</span>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </section>
                    <?php endif; ?>

                    <?php if ($canManage && $balance > 0): ?>
                        <section class="profile-card" id="record-payment">
                            <div class="profile-card-header"><h3><i class="bi bi-plus-circle"></i> Record Payment</h3></div>
                            <div class="profile-card-body">
                                <form method="POST" action="<?= Auth::base('invoices/payment') ?>" data-async class="inv-payment-form"
                                      data-confirm="Record this payment? The balance and status will update and the client will be notified."
                                      data-confirm-label="Record Payment">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                    <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                                    <div class="form-error-box" role="alert" hidden></div>

                                    <div class="form-group">
                                        <label class="form-label" for="payAmount">Amount (<?= htmlspecialchars(Money::symbol()) ?>) <span class="required-star">*</span></label>
                                        <div class="inv-amount-field">
                                            <input type="number" id="payAmount" name="amount" class="form-input" required
                                                   min="0.01" max="<?= number_format($balance, 2, '.', '') ?>" step="0.01" placeholder="0.00">
                                            <button type="button" class="btn-secondary" data-fill-amount="<?= number_format($balance, 2, '.', '') ?>">Full balance</button>
                                        </div>
                                        <span class="inv-muted">Up to <?= Money::format($balance) ?>.</span>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="payDate">Payment date <span class="required-star">*</span></label>
                                        <input type="date" id="payDate" name="payment_date" class="form-input" required
                                               max="<?= date('Y-m-d') ?>" value="<?= date('Y-m-d') ?>">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="payMethod">Method <span class="required-star">*</span></label>
                                        <select id="payMethod" name="payment_method" class="form-select" required>
                                            <?php foreach (Invoice::PAYMENT_METHODS as $m): ?>
                                                <option value="<?= htmlspecialchars($m) ?>"><?= htmlspecialchars($m) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="payRef">Transaction reference <span class="inv-optional">(optional)</span></label>
                                        <input type="text" id="payRef" name="reference" class="form-input" maxlength="100" placeholder="e.g. TrxID 8N7A6B5C">
                                    </div>
                                    <div class="form-group">
                                        <label class="form-label" for="payNotes">Notes <span class="inv-optional">(optional)</span></label>
                                        <textarea id="payNotes" name="notes" class="form-textarea" rows="2" maxlength="1000"></textarea>
                                    </div>
                                    <button type="submit" class="btn-action-primary inv-full-btn">
                                        <i class="bi bi-check-lg"></i> <span>Record Payment</span>
                                    </button>
                                </form>
                            </div>
                        </section>
                    <?php elseif ($balance <= 0): ?>
                        <div class="inv-alert inv-alert-paid">
                            <i class="bi bi-check-circle-fill"></i>
                            <span>This invoice is fully paid.</span>
                        </div>
                    <?php endif; ?>
                </aside>
            </div>

            <!-- Client payment updates: reported by the client, reviewed by the freelancer -->
            <?php if ($paymentUpdates || $isClient): ?>
                <section class="profile-card inv-history inv-updates no-print" id="payment-updates">
                    <div class="profile-card-header">
                        <h3><i class="bi bi-phone"></i> Payment Updates
                            <?php if ($pendingCount > 0): ?><span class="inv-count-pill"><?= $pendingCount ?> pending</span><?php endif; ?>
                        </h3>
                    </div>
                    <div class="profile-card-body">
                        <?php if (!$paymentUpdates): ?>
                            <p class="inv-placeholder">No payment updates yet. After paying with bKash, Nagad or Rocket, report it with the form above.</p>
                        <?php else: ?>
                            <ul class="inv-update-list">
                                <?php foreach ($paymentUpdates as $u): $uid = (int)$u['id']; ?>
                                    <li class="inv-update inv-update-<?= htmlspecialchars($u['status']) ?>">
                                        <div class="inv-update-main">
                                            <div class="inv-update-top">
                                                <strong class="inv-update-amount"><?= Money::format((float)$u['amount']) ?></strong>
                                                <span class="inv-method-tag inv-method-<?= strtolower(htmlspecialchars($u['payment_method'])) ?>"><?= htmlspecialchars($u['payment_method']) ?></span>
                                                <span class="inv-update-status inv-update-status-<?= htmlspecialchars($u['status']) ?>">
                                                    <?= htmlspecialchars(Invoice::UPDATE_STATUSES[$u['status']] ?? $u['status']) ?>
                                                </span>
                                            </div>
                                            <dl class="inv-update-facts">
                                                <div><dt>TrxID</dt><dd class="inv-mono"><?= htmlspecialchars($u['transaction_id']) ?></dd></div>
                                                <div><dt>Paid on</dt><dd><?= $date($u['payment_date']) ?></dd></div>
                                                <?php if ($u['sender_number']): ?>
                                                    <div><dt>From</dt><dd class="inv-mono"><?= htmlspecialchars($u['sender_number']) ?></dd></div>
                                                <?php endif; ?>
                                                <div><dt>Reported</dt><dd><?= $dateTime($u['created_at']) ?> by <?= htmlspecialchars($u['submitted_by_name'] ?? '—') ?></dd></div>
                                            </dl>
                                            <?php if ($u['note']): ?>
                                                <p class="inv-update-note"><?= nl2br(htmlspecialchars($u['note'])) ?></p>
                                            <?php endif; ?>
                                            <?php if ($u['receipt_path']): ?>
                                                <a class="inv-update-receipt" target="_blank" rel="noopener"
                                                   href="<?= Auth::base('invoices/payment-update/receipt?id=' . $uid) ?>">
                                                    <i class="bi bi-paperclip"></i> <?= htmlspecialchars($u['receipt_name'] ?: 'Receipt') ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($u['status'] === 'rejected'): ?>
                                                <p class="inv-update-review inv-update-review-rejected">
                                                    <i class="bi bi-x-circle"></i>
                                                    Not confirmed by <?= htmlspecialchars($u['reviewed_by_name'] ?? 'the freelancer') ?> on <?= $dateTime($u['reviewed_at']) ?>:
                                                    <em><?= htmlspecialchars((string)$u['review_note']) ?></em>
                                                </p>
                                            <?php elseif ($u['status'] === 'confirmed'): ?>
                                                <p class="inv-update-review inv-update-review-confirmed">
                                                    <i class="bi bi-check-circle"></i>
                                                    Confirmed by <?= htmlspecialchars($u['reviewed_by_name'] ?? 'the freelancer') ?> on <?= $dateTime($u['reviewed_at']) ?> and added to the payment history.
                                                </p>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($u['status'] === 'pending'): ?>
                                            <div class="inv-update-actions">
                                                <?php if ($canManage): ?>
                                                    <form method="POST" action="<?= Auth::base('invoices/payment-update/confirm') ?>" data-async
                                                          data-confirm="Confirm you received <?= htmlspecialchars(Money::format((float)$u['amount'])) ?> via <?= htmlspecialchars($u['payment_method']) ?> (TrxID <?= htmlspecialchars($u['transaction_id']) ?>)? It will be added to the payments and the balance will update."
                                                          data-confirm-label="Confirm Payment">
                                                        <div class="form-error-box" role="alert" hidden></div>
                                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                        <input type="hidden" name="update_id" value="<?= $uid ?>">
                                                        <button type="submit" class="btn-action-primary inv-full-btn"><i class="bi bi-check-lg"></i> <span>Confirm</span></button>
                                                    </form>
                                                    <details class="inv-reject">
                                                        <summary class="btn-secondary inv-full-btn"><i class="bi bi-x-lg"></i> Reject</summary>
                                                        <form method="POST" action="<?= Auth::base('invoices/payment-update/reject') ?>" data-async class="inv-reject-form">
                                                            <div class="form-error-box" role="alert" hidden></div>
                                                            <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                            <input type="hidden" name="update_id" value="<?= $uid ?>">
                                                            <input type="hidden" name="invoice_id" value="<?= $invoiceId ?>">
                                                            <label class="form-label" for="rejectReason<?= $uid ?>">Reason (the client will see it)</label>
                                                            <textarea id="rejectReason<?= $uid ?>" name="reason" class="form-textarea" rows="2" required
                                                                      minlength="3" maxlength="500" placeholder="e.g. No payment with this TrxID in my bKash account."></textarea>
                                                            <button type="submit" class="btn-secondary btn-danger-soft inv-full-btn"><span>Reject Update</span></button>
                                                        </form>
                                                    </details>
                                                <?php elseif ($isClient && (int)$u['submitted_by'] === Auth::id()): ?>
                                                    <form method="POST" action="<?= Auth::base('invoices/payment-update/cancel') ?>" data-async
                                                          data-confirm="Withdraw this payment update?" data-confirm-label="Withdraw" data-confirm-tone="danger">
                                                        <div class="form-error-box" role="alert" hidden></div>
                                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                        <input type="hidden" name="update_id" value="<?= $uid ?>">
                                                        <button type="submit" class="btn-secondary inv-full-btn"><i class="bi bi-arrow-counterclockwise"></i> <span>Withdraw</span></button>
                                                    </form>
                                                <?php else: ?>
                                                    <span class="inv-muted">Waiting for the freelancer.</span>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>

            <!-- Payment history -->
            <section class="profile-card inv-history no-print">
                <div class="profile-card-header"><h3><i class="bi bi-clock-history"></i> Payment History</h3></div>
                <div class="profile-card-body">
                    <?php if (!$payments): ?>
                        <p class="inv-placeholder">No payments recorded yet.</p>
                    <?php else: ?>
                        <div class="inv-table-container inv-table-flat">
                            <table class="inv-table">
                                <thead>
                                    <tr>
                                        <th scope="col">Date</th>
                                        <th scope="col">Amount</th>
                                        <th scope="col">Method</th>
                                        <th scope="col">Reference</th>
                                        <th scope="col">Recorded by</th>
                                        <?php if ($canManage): ?><th scope="col" class="inv-col-action"></th><?php endif; ?>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($payments as $pay): ?>
                                        <tr>
                                            <td data-label="Date"><?= $date($pay['payment_date']) ?></td>
                                            <td data-label="Amount"><strong><?= Money::format((float)$pay['amount']) ?></strong></td>
                                            <td data-label="Method"><?= htmlspecialchars($pay['payment_method']) ?></td>
                                            <td data-label="Reference">
                                                <?= $pay['transaction_reference'] !== null ? htmlspecialchars($pay['transaction_reference']) : '<span class="inv-muted">—</span>' ?>
                                                <?php if (!empty($pay['notes'])): ?><span class="inv-muted inv-pre"><?= htmlspecialchars($pay['notes']) ?></span><?php endif; ?>
                                            </td>
                                            <td data-label="Recorded by"><?= htmlspecialchars($pay['recorded_by_name'] ?? '—') ?></td>
                                            <?php if ($canManage): ?>
                                                <td class="inv-col-action">
                                                    <form method="POST" action="<?= Auth::base('invoices/payment/delete') ?>" data-async
                                                          data-confirm="Remove the <?= htmlspecialchars(Money::format((float)$pay['amount'])) ?> payment from <?= $date($pay['payment_date']) ?>? The balance will be recalculated."
                                                          data-confirm-label="Remove Payment" data-confirm-tone="danger">
                                                        <input type="hidden" name="csrf_token" value="<?= $csrf ?>">
                                                        <input type="hidden" name="payment_id" value="<?= (int)$pay['id'] ?>">
                                                        <button type="submit" class="btn-icon-sm btn-delete" title="Remove payment" aria-label="Remove payment">
                                                            <i class="bi bi-trash3"></i>
                                                        </button>
                                                    </form>
                                                </td>
                                            <?php endif; ?>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        </main>
    </div>
</div>

</body>
</html>
