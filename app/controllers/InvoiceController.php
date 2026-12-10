<?php
// app/controllers/InvoiceController.php — Invoices, line items and payment tracking
//
// Roles (PRD §4): freelancers manage invoices on their own projects; clients
// view their own invoices; admins have read-only access to all invoices.
// Ownership is enforced in SQL by the Invoice model, never only by the UI.

require_once __DIR__ . '/../models/Invoice.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/Money.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';
require_once __DIR__ . '/../helpers/FileUpload.php';

class InvoiceController {
    use JsonResponder;

    private const MAX_ITEMS     = 100;
    private const MAX_QUANTITY  = 99999.99;
    private const MAX_UNIT      = 99999999.99;

    private Invoice $model;

    public function __construct() {
        $this->model = new Invoice();
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    /**
     * GET /invoices — stats, status tabs, search, client/project filters, sort, pagination
     */
    public function index(): void {
        $this->requireLogin();
        $this->model->refreshStatuses();

        $userId = Auth::id();
        $role   = Auth::role();

        $status  = (string)($_GET['status'] ?? '');
        $sort    = (string)($_GET['sort'] ?? 'newest');
        $filters = [
            'search'     => trim((string)($_GET['search'] ?? '')),
            'status'     => isset(Invoice::STATUSES[$status]) ? $status : '',
            'client_id'  => max(0, (int)($_GET['client_id'] ?? 0)),
            'project_id' => max(0, (int)($_GET['project_id'] ?? 0)),
            'sort'       => isset(Invoice::SORTS[$sort]) ? $sort : 'newest',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        $stats     = $this->model->getStats($userId, $role);
        $result    = $this->model->getAll($userId, $role, $filters, $page);
        $invoices  = $result['rows'];
        $total     = $result['total'];
        $pages     = max(1, (int)ceil($total / Invoice::PER_PAGE));
        $options   = $this->model->getFilterOptions($userId, $role);
        $canManage = $role === 'freelancer';
        $isClient  = Invoice::isClientRole($role);

        require __DIR__ . '/../views/invoices/index.php';
    }

    /**
     * GET /invoices/create — new invoice form (?project_id= or ?client_id= to preselect)
     */
    public function create(): void {
        $this->authorizeManage();

        $projects = $this->model->getBillableProjects(Auth::id());
        $clientId = (int)($_GET['client_id'] ?? 0);
        if ($clientId > 0) {
            $forClient = array_values(array_filter($projects, fn($p) => (int)$p['client_id'] === $clientId));
            $projects  = $forClient ?: $projects;
        }

        $errors = [];
        $old    = [
            'project_id' => (string)($_GET['project_id'] ?? (count($projects) === 1 ? $projects[0]['id'] : '')),
            'issue_date' => date('Y-m-d'),
            'due_date'   => date('Y-m-d', strtotime('+14 days')),
            'tax_rate'   => '0',
            'notes'      => '',
            'items'      => [['description' => '', 'quantity' => '1', 'unit_price' => '']],
        ];

        require __DIR__ . '/../views/invoices/create.php';
    }

    /**
     * GET /invoices/view, /invoices/view/{id} or /invoices/{id} — invoice document + payments
     */
    public function view(?string $routeId = null): void {
        $this->requireLogin();
        $this->model->refreshStatuses();

        $invoice   = $this->findOrFail((int)($routeId ?? $_GET['id'] ?? 0));
        $items     = $this->model->getItems((int)$invoice['id']);
        $payments  = $this->model->getPayments((int)$invoice['id']);
        $canManage = Auth::role() === 'freelancer' && (int)$invoice['freelancer_id'] === Auth::id();
        $lastReminder = $canManage ? $this->model->lastReminderAt((int)$invoice['id']) : null;
        $isClient       = Invoice::isClientRole(Auth::role());
        $paymentUpdates = $this->model->getPaymentUpdates((int)$invoice['id']);
        $pendingCents   = $this->model->pendingUpdateCents((int)$invoice['id']);

        require __DIR__ . '/../views/invoices/view.php';
    }

    /**
     * GET /invoices/edit or /invoices/edit/{id}
     */
    public function edit(?string $routeId = null): void {
        $this->authorizeManage();

        $invoice = $this->findOrFail((int)($routeId ?? $_GET['id'] ?? 0));
        $errors  = [];
        $old     = [
            'issue_date' => $invoice['issue_date'],
            'due_date'   => $invoice['due_date'],
            'tax_rate'   => rtrim(rtrim(number_format((float)$invoice['tax_rate'], 2, '.', ''), '0'), '.'),
            'notes'      => (string)$invoice['notes'],
            'items'      => array_map(fn($i) => [
                'description' => $i['description'],
                'quantity'    => rtrim(rtrim($i['quantity'], '0'), '.'),
                'unit_price'  => $i['unit_price'],
            ], $this->model->getItems((int)$invoice['id'])),
        ];

        require __DIR__ . '/../views/invoices/edit.php';
    }

    // ── Actions ───────────────────────────────────────────────────────────────

    /**
     * POST /invoices/create
     */
    public function store(): void {
        $this->authorizeManage();
        $this->requirePost('invoices/create');

        $projects  = $this->model->getBillableProjects(Auth::id());
        $projectId = (int)($_POST['project_id'] ?? 0);
        [$data, $items, $errors] = $this->parseInvoiceForm();

        if (!in_array($projectId, array_map('intval', array_column($projects, 'id')), true)) {
            $errors['project_id'] = 'Select one of your projects.';
        }

        if ($errors) {
            $old = $this->oldInput($projectId);
            require __DIR__ . '/../views/invoices/create.php';
            return;
        }

        $id = $this->model->create(Auth::id(), $projectId, $data, $items);
        if ($id === null) {
            $this->deny('You can only invoice your own projects.', 403, 'invoices/create');
        }

        Auth::setFlash('success', 'Invoice created. The client has been notified.');
        Auth::redirect('invoices/view?id=' . $id);
    }

    /**
     * POST /invoices/edit
     */
    public function update(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $invoice = $this->findOrFail((int)($_POST['id'] ?? 0));
        [$data, $items, $errors] = $this->parseInvoiceForm();

        if (!$errors) {
            $result = $this->model->update((int)$invoice['id'], Auth::id(), $data, $items);
            if ($result === 'ok') {
                Auth::setFlash('success', 'Invoice updated.');
                Auth::redirect('invoices/view?id=' . (int)$invoice['id']);
            }
            $errors['items'] = [$result === 'below_paid'
                ? 'The new total cannot be less than the ' . Money::format((float)$invoice['paid_amount']) . ' already paid.'
                : 'This invoice could not be updated.'];
        }

        $old = $this->oldInput((int)$invoice['project_id']);
        require __DIR__ . '/../views/invoices/edit.php';
    }

    /**
     * POST /invoices/delete — only invoices without payments
     */
    public function delete(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $invoice = $this->findOrFail((int)($_POST['id'] ?? 0));
        $result  = $this->model->delete((int)$invoice['id'], Auth::id());

        if ($result === 'has_payments') {
            $this->respond(false, 'This invoice has payments recorded. Remove the payments before deleting it.',
                'invoices/view?id=' . (int)$invoice['id'], 409);
        }
        if ($result === 'has_pending_updates') {
            $this->respond(false, 'The client has reported a payment on this invoice. Confirm or reject it before deleting the invoice.',
                'invoices/view?id=' . (int)$invoice['id'], 409);
        }
        if ($result !== 'ok') {
            $this->deny('Invoice not found or access denied.', 404, 'invoices');
        }
        $this->respond(true, "Invoice {$invoice['invoice_number']} deleted.", 'invoices');
    }

    /**
     * POST /invoices/payment — record a full or partial payment
     */
    public function recordPayment(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $invoice  = $this->findOrFail((int)($_POST['invoice_id'] ?? 0));
        $back     = 'invoices/view?id=' . (int)$invoice['id'];
        $balance  = Money::toCents($invoice['total_amount']) - Money::toCents($invoice['paid_amount']);

        $amount    = filter_var(trim((string)($_POST['amount'] ?? '')), FILTER_VALIDATE_FLOAT);
        $date      = trim((string)($_POST['payment_date'] ?? ''));
        $method    = (string)($_POST['payment_method'] ?? '');
        $reference = trim((string)($_POST['reference'] ?? ''));
        $notes     = trim((string)($_POST['notes'] ?? ''));

        $error = match (true) {
            $amount === false || !is_finite($amount) || $amount <= 0 => 'Enter a payment amount greater than 0.',
            round($amount, 2) != $amount                            => 'The amount can have at most 2 decimal places.',
            !$this->isValidDate($date)                              => 'Enter a valid payment date.',
            $date > date('Y-m-d')                                   => 'The payment date cannot be in the future.',
            !in_array($method, Invoice::PAYMENT_METHODS, true)      => 'Choose a payment method.',
            mb_strlen($reference) > 100                             => 'The reference must be 100 characters or fewer.',
            mb_strlen($notes) > 1000                                => 'Notes must be 1000 characters or fewer.',
            default                                                 => null,
        };
        if ($error === null && Money::toCents($amount) > $balance) {
            $error = 'The payment cannot exceed the outstanding balance of ' . Money::format(Money::fromCents($balance)) . '.';
        }
        if ($error !== null) {
            $this->respond(false, $error, $back, 422);
        }

        $result = $this->model->recordPayment((int)$invoice['id'], Auth::id(), Money::toCents($amount), [
            'payment_date'   => $date,
            'payment_method' => $method,
            'reference'      => $reference,
            'notes'          => $notes,
        ]);

        match ($result) {
            'ok'           => $this->respond(true, 'Payment of ' . Money::format($amount) . ' recorded.', $back),
            'already_paid' => $this->respond(false, 'This invoice is already fully paid.', $back, 409),
            'exceeds'      => $this->respond(false, 'The payment exceeds the outstanding balance. Please reload and try again.', $back, 409),
            default        => $this->deny('Invoice not found or access denied.', 404, 'invoices'),
        };
    }

    /**
     * POST /invoices/remind — notify the client about an overdue balance
     */
    public function remind(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $id   = (int)($_POST['invoice_id'] ?? 0);
        $back = 'invoices/view?id=' . $id;
        match ($this->model->sendReminder($id, Auth::id())) {
            'emailed'     => $this->respond(true, 'Payment reminder sent to the client — in the app and by email.', $back),
            'ok'          => $this->respond(true, Mailer::isConfigured()
                                ? 'Payment reminder sent in the app, but the email could not be delivered. Check the mail settings in .env.'
                                : 'Payment reminder sent in the app. Email is not set up yet (add MAIL_* settings to .env).', $back),
            'not_overdue' => $this->respond(false, 'Reminders can only be sent for overdue invoices.', $back, 409),
            'no_client'   => $this->respond(false, 'This client has no portal account, so they cannot be notified.', $back, 409),
            'too_soon'    => $this->respond(false, 'A reminder was already sent in the last ' . Invoice::REMINDER_COOLDOWN_HOURS . ' hours.', $back, 429),
            default       => $this->deny('Invoice not found or access denied.', 404, 'invoices'),
        };
    }

    /**
     * POST /invoices/payment/delete — remove a mistaken payment
     */
    public function deletePayment(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $invoiceId = $this->model->deletePayment((int)($_POST['payment_id'] ?? 0), Auth::id());
        if ($invoiceId === null) {
            $this->deny('Payment not found or access denied.', 404, 'invoices');
        }
        $this->respond(true, 'Payment removed and balance recalculated.', 'invoices/view?id=' . $invoiceId);
    }

    // ── Client payment updates ────────────────────────────────────────────────

    /**
     * POST /invoices/payment-update — the client reports a bKash / Nagad / Rocket payment
     */
    public function submitPaymentUpdate(): void {
        $this->authorizeClient();
        $this->requirePost('invoices');

        $invoice = $this->findOrFail((int)($_POST['invoice_id'] ?? 0));
        $back    = 'invoices/view?id=' . (int)$invoice['id'] . '#payment-updates';

        $amount = filter_var(trim((string)($_POST['amount'] ?? '')), FILTER_VALIDATE_FLOAT);
        $date   = trim((string)($_POST['payment_date'] ?? ''));
        $method = (string)($_POST['payment_method'] ?? '');
        $trx    = strtoupper(preg_replace('/\s+/', '', (string)($_POST['transaction_id'] ?? '')));
        $sender = self::normalizeWallet((string)($_POST['sender_number'] ?? ''));
        $note   = trim((string)($_POST['note'] ?? ''));

        $error = match (true) {
            $amount === false || !is_finite($amount) || $amount <= 0  => 'Enter the amount you paid (more than 0).',
            round($amount, 2) != $amount                             => 'The amount can have at most 2 decimal places.',
            !$this->isValidDate($date)                               => 'Enter the date you paid.',
            $date > date('Y-m-d')                                    => 'The payment date cannot be in the future.',
            !in_array($method, Invoice::CLIENT_PAYMENT_METHODS, true) => 'Choose bKash, Nagad or Rocket.',
            !preg_match('/^[A-Z0-9]{6,30}$/', $trx)                  => 'Enter the transaction ID (TrxID) from your ' . ($method ?: 'payment') . ' message: 6–30 letters and digits.',
            $sender === null                                         => 'The sender number must be a Bangladeshi mobile number like 01712345678.',
            mb_strlen($note) > 1000                                  => 'The note must be 1000 characters or fewer.',
            default                                                  => null,
        };
        if ($error !== null) {
            $this->respond(false, $error, $back, 422);
        }

        // Receipt (optional): a screenshot or PDF of the payment confirmation.
        $receipt = null;
        try {
            $receipt = FileUpload::store($_FILES['receipt'] ?? null, Invoice::RECEIPT_FOLDER);
        } catch (InvalidArgumentException $e) {
            $this->respond(false, 'Receipt: ' . $e->getMessage(), $back, 422);
        }
        if ($receipt !== null && !in_array($receipt['mime'], Invoice::RECEIPT_MIMES, true)) {
            FileUpload::delete($receipt['path']);
            $this->respond(false, 'The receipt must be an image (PNG, JPG, WEBP) or a PDF.', $back, 422);
        }

        try {
            [$result, $extra] = $this->model->submitPaymentUpdate((int)$invoice['id'], Auth::id(), Money::toCents($amount), [
                'payment_date'   => $date,
                'payment_method' => $method,
                'transaction_id' => $trx,
                'sender_number'  => $sender,
                'note'           => $note,
                'receipt_path'   => $receipt['path'] ?? null,
                'receipt_name'   => $receipt['original_name'] ?? null,
                'receipt_mime'   => $receipt['mime'] ?? null,
            ]);
        } catch (Throwable $e) {
            if ($receipt !== null) {
                FileUpload::delete($receipt['path']);
            }
            throw $e;
        }
        if ($result !== 'ok' && $receipt !== null) {
            FileUpload::delete($receipt['path']);
        }

        match ($result) {
            'ok'           => $this->respond(true, 'Payment update sent. Your freelancer will check it and confirm it soon.', $back),
            'already_paid' => $this->respond(false, 'This invoice is already fully paid.', $back, 409),
            'exceeds'      => $this->respond(false, $extra > 0
                                ? 'The amount is more than what is left to pay after your pending updates: ' . Money::format(Money::fromCents($extra)) . '.'
                                : 'Your pending updates already cover the full balance. Wait for the freelancer to review them.', $back, 409),
            'duplicate'    => $this->respond(false, "This $method transaction ID has already been reported or recorded.", $back, 409),
            default        => $this->deny('Invoice not found or access denied.', 404, 'invoices'),
        };
    }

    /**
     * POST /invoices/payment-update/cancel — the client withdraws a pending update
     */
    public function cancelPaymentUpdate(): void {
        $this->authorizeClient();
        $this->requirePost('invoices');

        $row = $this->model->cancelPaymentUpdate((int)($_POST['update_id'] ?? 0), Auth::id());
        if ($row === null) {
            $this->deny('This payment update cannot be withdrawn (it may already have been reviewed).', 404, 'invoices');
        }
        $this->respond(true, 'Payment update withdrawn.', 'invoices/view?id=' . (int)$row['invoice_id'] . '#payment-updates');
    }

    /**
     * POST /invoices/payment-update/confirm — the freelancer confirms; it becomes a recorded payment
     */
    public function confirmPaymentUpdate(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        [$result, $invoiceId] = $this->model->confirmPaymentUpdate((int)($_POST['update_id'] ?? 0), Auth::id());
        $back = 'invoices/view?id=' . $invoiceId . '#payment-updates';
        match ($result) {
            'ok'               => $this->respond(true, 'Payment confirmed and recorded. The client has been notified.', $back),
            'already_reviewed' => $this->respond(false, 'This payment update has already been reviewed.', $back, 409),
            'already_paid'     => $this->respond(false, 'This invoice is already fully paid. Reject the update instead.', $back, 409),
            'exceeds'          => $this->respond(false, 'This amount is more than the outstanding balance. Reject it, or record the correct amount with Record Payment.', $back, 409),
            default            => $this->deny('Payment update not found or access denied.', 404, 'invoices'),
        };
    }

    /**
     * POST /invoices/payment-update/reject — the freelancer rejects with a reason for the client
     */
    public function rejectPaymentUpdate(): void {
        $this->authorizeManage();
        $this->requirePost('invoices');

        $reason = trim((string)($_POST['reason'] ?? ''));
        $back   = 'invoices/view?id=' . (int)($_POST['invoice_id'] ?? 0) . '#payment-updates';
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 500) {
            $this->respond(false, 'Tell the client why (3–500 characters), e.g. "No payment with this TrxID in my bKash account."', $back, 422);
        }

        [$result, $invoiceId] = $this->model->rejectPaymentUpdate((int)($_POST['update_id'] ?? 0), Auth::id(), $reason);
        $back = 'invoices/view?id=' . $invoiceId . '#payment-updates';
        match ($result) {
            'ok'               => $this->respond(true, 'Payment update rejected. The client has been told why.', $back),
            'already_reviewed' => $this->respond(false, 'This payment update has already been reviewed.', $back, 409),
            default            => $this->deny('Payment update not found or access denied.', 404, 'invoices'),
        };
    }

    /**
     * GET /invoices/payment-update/receipt?id= — the receipt file, for the invoice's client, freelancer or an admin
     */
    public function paymentReceipt(): void {
        $this->requireLogin();
        $update = $this->model->findPaymentUpdate((int)($_GET['id'] ?? 0), Auth::id(), Auth::role());
        if (!$update || empty($update['receipt_path'])) {
            $this->deny('Receipt not found or access denied.', 404, 'invoices');
        }
        FileUpload::send($update['receipt_path'], $update['receipt_name'], $update['receipt_mime'], true);
    }

    // ── Guards & helpers ──────────────────────────────────────────────────────

    private function authorizeClient(): void {
        $this->requireLogin();
        if (!Invoice::isClientRole(Auth::role())) {
            $this->deny('Only the client can report a payment on an invoice.', 403, 'invoices');
        }
    }

    /**
     * Bangladeshi mobile wallet number: '' when not given, the 11-digit 01XXXXXXXXX form when valid, null when invalid.
     */
    private static function normalizeWallet(string $raw): ?string {
        $digits = preg_replace('/[\s\-()]/', '', trim($raw));
        if ($digits === '') {
            return '';
        }
        $digits = preg_replace('/^(\+?88)/', '', $digits);
        return preg_match('/^01[3-9]\d{8}$/', $digits) ? $digits : null;
    }

    private function authorizeManage(): void {
        $this->requireLogin();
        if (Auth::role() !== 'freelancer') {
            $this->deny('Only freelancers can create or change invoices.', 403, 'invoices');
        }
    }

    private function findOrFail(int $id): array {
        $invoice = $id > 0 ? $this->model->findById($id, Auth::id(), Auth::role()) : null;
        if (!$invoice) {
            $this->deny('Invoice not found or access denied.', 404, 'invoices');
        }
        return $invoice;
    }

    /**
     * Validate dates, tax, notes and line items from $_POST.
     * @return array{0: array, 1: array, 2: array}  [data, items, errors]
     */
    private function parseInvoiceForm(): array {
        $errors = [];
        $data = [
            'issue_date' => trim((string)($_POST['issue_date'] ?? '')),
            'due_date'   => trim((string)($_POST['due_date'] ?? '')),
            'tax_rate'   => 0.0,
            'notes'      => trim((string)($_POST['notes'] ?? '')),
        ];

        if (!$this->isValidDate($data['issue_date'])) {
            $errors['issue_date'] = 'Enter a valid issue date.';
        }
        if (!$this->isValidDate($data['due_date'])) {
            $errors['due_date'] = 'Enter a valid due date.';
        } elseif (!isset($errors['issue_date']) && $data['due_date'] < $data['issue_date']) {
            $errors['due_date'] = 'The due date cannot be before the issue date.';
        }

        $rate = filter_var(trim((string)($_POST['tax_rate'] ?? '0')) ?: '0', FILTER_VALIDATE_FLOAT);
        if ($rate === false || $rate < 0 || $rate > 100 || round($rate, 2) != $rate) {
            $errors['tax_rate'] = 'Tax must be a percentage between 0 and 100 (up to 2 decimals).';
        } else {
            $data['tax_rate'] = (float)$rate;
        }

        if (mb_strlen($data['notes']) > 2000) {
            $errors['notes'] = 'Notes must be 2000 characters or fewer.';
        }

        $items     = [];
        $itemError = [];
        $rows      = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];
        foreach ($rows as $n => $row) {
            $description = trim((string)($row['description'] ?? ''));
            $qtyRaw      = trim((string)($row['quantity'] ?? ''));
            $priceRaw    = trim((string)($row['unit_price'] ?? ''));
            if ($description === '' && $priceRaw === '' && ($qtyRaw === '' || $qtyRaw === '1')) {
                continue; // blank row
            }

            $line = 'Line ' . ($n + 1) . ': ';
            $qty   = filter_var($qtyRaw, FILTER_VALIDATE_FLOAT);
            $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);

            if ($description === '' || mb_strlen($description) > 255) {
                $itemError[] = $line . 'enter a description (up to 255 characters).';
            } elseif ($qty === false || $qty <= 0 || $qty > self::MAX_QUANTITY || round($qty, 2) != $qty) {
                $itemError[] = $line . 'quantity must be greater than 0 (up to 2 decimals).';
            } elseif ($price === false || $price < 0 || $price > self::MAX_UNIT || round($price, 2) != $price) {
                $itemError[] = $line . 'unit price must be 0 or more (up to 2 decimals).';
            } else {
                $items[] = ['description' => $description, 'quantity' => (float)$qty, 'unit_price' => (float)$price];
            }
        }

        if (count($rows) > self::MAX_ITEMS) {
            $itemError[] = 'An invoice can have at most ' . self::MAX_ITEMS . ' line items.';
        } elseif (!$items && !$itemError) {
            $itemError[] = 'Add at least one line item.';
        }
        if (!$itemError) {
            $total = Invoice::calculateTotals($items, $data['tax_rate'])['total'];
            if ($total <= 0) {
                $itemError[] = 'The invoice total must be greater than 0.';
            } elseif ($total > Money::toCents(Money::MAX)) {
                $itemError[] = 'The invoice total is too large.';
            }
        }
        if ($itemError) {
            $errors['items'] = $itemError;
        }

        return [$data, $items, $errors];
    }

    /**
     * Re-populate the form from $_POST after a validation error.
     */
    private function oldInput(int $projectId): array {
        $rows = is_array($_POST['items'] ?? null) ? array_values($_POST['items']) : [];
        return [
            'project_id' => (string)$projectId,
            'issue_date' => (string)($_POST['issue_date'] ?? ''),
            'due_date'   => (string)($_POST['due_date'] ?? ''),
            'tax_rate'   => (string)($_POST['tax_rate'] ?? '0'),
            'notes'      => (string)($_POST['notes'] ?? ''),
            'items'      => array_map(fn($r) => [
                'description' => (string)($r['description'] ?? ''),
                'quantity'    => (string)($r['quantity'] ?? ''),
                'unit_price'  => (string)($r['unit_price'] ?? ''),
            ], array_slice($rows, 0, self::MAX_ITEMS)) ?: [['description' => '', 'quantity' => '1', 'unit_price' => '']],
        ];
    }

    private function isValidDate(string $date): bool {
        $d = DateTime::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }
}
