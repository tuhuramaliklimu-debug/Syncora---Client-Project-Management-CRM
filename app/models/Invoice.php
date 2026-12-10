<?php
// app/models/Invoice.php — Invoices, line items and payments
//
// Money is calculated in integer cents (see Money) so totals are exact.
// Every write runs in a transaction that locks the invoice row and re-checks,
// in SQL, that the invoice belongs to the acting freelancer's project.

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Money.php';
require_once __DIR__ . '/../helpers/Mailer.php';
require_once __DIR__ . '/../helpers/FileUpload.php';
require_once __DIR__ . '/Notification.php';

class Invoice {
    private PDO $db;
    private Notification $notifications;

    public const STATUSES = [
        'unpaid'         => 'Unpaid',
        'partially_paid' => 'Partially Paid',
        'paid'           => 'Paid',
        'overdue'        => 'Overdue',
    ];

    public const SORTS = [
        'newest'  => 'Newest first',
        'oldest'  => 'Oldest first',
        'due'     => 'Due date',
        'amount'  => 'Highest amount',
    ];

    public const PAYMENT_METHODS = ['Bank Transfer', 'Cash', 'bKash', 'Nagad', 'Rocket', 'Card', 'Cheque', 'Other'];

    /** Methods a client can report a payment with (a subset of PAYMENT_METHODS). */
    public const CLIENT_PAYMENT_METHODS = ['bKash', 'Nagad', 'Rocket'];

    /** Client payment receipts: folder under storage/uploads and accepted file types. */
    public const RECEIPT_FOLDER = 'payment_receipts';
    public const RECEIPT_MIMES  = ['image/png', 'image/jpeg', 'image/webp', 'application/pdf'];

    public const UPDATE_STATUSES = ['pending' => 'Pending review', 'confirmed' => 'Confirmed', 'rejected' => 'Rejected'];

    public const PER_PAGE = 10;

    /** Minimum gap between two payment reminders for the same invoice. */
    public const REMINDER_COOLDOWN_HOURS = 24;

    /** Days past due on which cli/send_reminders.php sends an automatic reminder. */
    public const AUTO_REMINDER_DAYS = [1, 7, 14, 30];

    /**
     * Status derived from amounts and due date (PRD 5.8): fully paid → paid;
     * past due with a balance → overdue; some payment → partially paid; else unpaid.
     */
    private const STATUS_SQL = "CASE
        WHEN i.total_amount > 0 AND i.paid_amount >= i.total_amount THEN 'paid'
        WHEN i.due_date < CURDATE() THEN 'overdue'
        WHEN i.paid_amount > 0 THEN 'partially_paid'
        ELSE 'unpaid' END";

    public function __construct() {
        $this->db = Database::connect();
        $this->notifications = new Notification();
    }

    // ── Calculations ──────────────────────────────────────────────────────────

    public static function isClientRole(string $role): bool {
        return $role === 'client' || $role === 'customer';
    }

    public static function computeStatus(int $totalCents, int $paidCents, string $dueDate): string {
        return match (true) {
            $totalCents > 0 && $paidCents >= $totalCents => 'paid',
            $dueDate < date('Y-m-d')                     => 'overdue',
            $paidCents > 0                               => 'partially_paid',
            default                                      => 'unpaid',
        };
    }

    /**
     * @param array $items  [['description' => string, 'quantity' => float, 'unit_price' => float], ...]
     * @return array{items: array, subtotal: int, tax: int, total: int}  amounts in cents
     */
    public static function calculateTotals(array $items, float $taxRate): array {
        $lines    = [];
        $subtotal = 0;
        foreach ($items as $item) {
            $qtyHundredths = Money::toCents($item['quantity']);
            $priceCents    = Money::toCents($item['unit_price']);
            $lineCents     = (int)round($qtyHundredths * $priceCents / 100);
            $subtotal     += $lineCents;
            $lines[] = $item + ['total_cents' => $lineCents];
        }
        $tax = (int)round($subtotal * Money::toCents($taxRate) / 10000);

        return ['items' => $lines, 'subtotal' => $subtotal, 'tax' => $tax, 'total' => $subtotal + $tax];
    }

    // ── Queries ───────────────────────────────────────────────────────────────

    /**
     * Expects projects aliased `p` and clients aliased `c`.
     */
    private function scopeCondition(int $userId, string $role): array {
        if ($role === 'admin') {
            return ['1=1', []];
        }
        if (self::isClientRole($role)) {
            return ['c.client_user_id = :scope_uid', [':scope_uid' => $userId]];
        }
        return ['p.user_id = :scope_uid', [':scope_uid' => $userId]];
    }

    /**
     * Re-derive stored statuses (e.g. an invoice whose due date just passed
     * becomes overdue) so every page and the dashboard agree.
     */
    public function refreshStatuses(): void {
        $this->db->exec("UPDATE invoices i SET i.status = " . self::STATUS_SQL . " WHERE i.status <> " . self::STATUS_SQL);
    }

    public function getStats(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(i.status = 'unpaid')         AS unpaid,
                    SUM(i.status = 'partially_paid') AS partially_paid,
                    SUM(i.status = 'paid')           AS paid,
                    SUM(i.status = 'overdue')        AS overdue,
                    COALESCE(SUM(i.total_amount), 0)                 AS invoiced,
                    COALESCE(SUM(i.paid_amount), 0)                  AS collected,
                    COALESCE(SUM(i.total_amount - i.paid_amount), 0) AS outstanding,
                    COALESCE(SUM(CASE WHEN i.status = 'overdue' THEN i.total_amount - i.paid_amount END), 0) AS overdue_amount
             FROM invoices i
             JOIN projects p ON p.id = i.project_id
             JOIN clients c  ON c.id = i.client_id
             WHERE $where"
        );
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        $stats = [];
        foreach (['total', 'unpaid', 'partially_paid', 'paid', 'overdue'] as $k) {
            $stats[$k] = (int)($row[$k] ?? 0);
        }
        foreach (['invoiced', 'collected', 'outstanding', 'overdue_amount'] as $k) {
            $stats[$k] = (float)($row[$k] ?? 0);
        }
        return $stats;
    }

    /**
     * Paginated, filtered listing. Returns ['rows' => [...], 'total' => int].
     */
    public function getAll(int $userId, string $role, array $filters, int $page = 1): array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $conditions = [$scopeWhere];

        if (!empty($filters['status']) && isset(self::STATUSES[$filters['status']])) {
            $conditions[] = 'i.status = :status';
            $params[':status'] = $filters['status'];
        }
        if (!empty($filters['client_id'])) {
            $conditions[] = 'i.client_id = :client_id';
            $params[':client_id'] = (int)$filters['client_id'];
        }
        if (!empty($filters['project_id'])) {
            $conditions[] = 'i.project_id = :project_id';
            $params[':project_id'] = (int)$filters['project_id'];
        }
        if (($filters['search'] ?? '') !== '') {
            $conditions[] = '(i.invoice_number LIKE :s1 OR p.title LIKE :s2 OR c.name LIKE :s3 OR c.company_name LIKE :s4)';
            $term = '%' . addcslashes($filters['search'], '%_\\') . '%';
            $params += [':s1' => $term, ':s2' => $term, ':s3' => $term, ':s4' => $term];
        }

        $from = "FROM invoices i
                 JOIN projects p ON p.id = i.project_id
                 JOIN clients c  ON c.id = i.client_id
                 WHERE " . implode(' AND ', $conditions);

        $count = $this->db->prepare("SELECT COUNT(*) $from");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $order = match ($filters['sort'] ?? 'newest') {
            'oldest' => 'i.issue_date ASC, i.id ASC',
            'due'    => 'i.due_date ASC, i.id ASC',
            'amount' => 'i.total_amount DESC, i.id DESC',
            default  => 'i.issue_date DESC, i.id DESC',
        };
        $offset = (max(1, $page) - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            "SELECT i.id, i.invoice_number, i.project_id, i.client_id, i.issue_date, i.due_date,
                    i.total_amount, i.paid_amount, i.status,
                    (i.total_amount - i.paid_amount) AS balance,
                    p.title AS project_title, c.name AS client_name, c.company_name AS client_company
             $from
             ORDER BY $order
             LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id, int $userId, string $role): ?array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $params[':id'] = $id;

        $stmt = $this->db->prepare(
            "SELECT i.*,
                    (i.total_amount - i.paid_amount) AS balance,
                    p.title   AS project_title,
                    p.user_id AS freelancer_id,
                    c.name AS client_name, c.company_name AS client_company, c.email AS client_email,
                    c.phone AS client_phone, c.address AS client_address, c.client_user_id,
                    fl.name AS freelancer_name, fl.email AS freelancer_email, fl.phone AS freelancer_phone
             FROM invoices i
             JOIN projects p ON p.id = i.project_id
             JOIN clients c  ON c.id = i.client_id
             JOIN users fl   ON fl.id = p.user_id
             WHERE i.id = :id AND $scopeWhere
             LIMIT 1"
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public function getItems(int $invoiceId): array {
        $stmt = $this->db->prepare("SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY id ASC");
        $stmt->execute([':id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    public function getPayments(int $invoiceId): array {
        $stmt = $this->db->prepare(
            "SELECT pay.*, u.name AS recorded_by_name
             FROM payments pay
             LEFT JOIN users u ON u.id = pay.recorded_by
             WHERE pay.invoice_id = :id
             ORDER BY pay.payment_date DESC, pay.id DESC"
        );
        $stmt->execute([':id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    /**
     * The freelancer's projects an invoice can be raised against, with billing totals.
     */
    public function getBillableProjects(int $userId): array {
        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, p.budget, p.client_id, c.name AS client_name,
                    COALESCE((SELECT SUM(i.total_amount) FROM invoices i WHERE i.project_id = p.id), 0) AS invoiced
             FROM projects p
             JOIN clients c ON c.id = p.client_id
             WHERE p.user_id = :uid
             ORDER BY p.title ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /**
     * Clients and projects that have invoices visible to the user (for filters).
     */
    public function getFilterOptions(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        $base = "FROM invoices i JOIN projects p ON p.id = i.project_id JOIN clients c ON c.id = i.client_id WHERE $where";

        $clients = $this->db->prepare("SELECT DISTINCT c.id, c.name $base ORDER BY c.name");
        $clients->execute($params);
        $projects = $this->db->prepare("SELECT DISTINCT p.id, p.title $base ORDER BY p.title");
        $projects->execute($params);

        return ['clients' => $clients->fetchAll(), 'projects' => $projects->fetchAll()];
    }

    // ── Writes ────────────────────────────────────────────────────────────────

    /**
     * Create an invoice on one of the freelancer's projects.
     * Returns the new id, or null when the project is not theirs.
     */
    public function create(int $userId, int $projectId, array $data, array $items): ?int {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT p.id, p.client_id, p.title, c.client_user_id
                 FROM projects p JOIN clients c ON c.id = p.client_id
                 WHERE p.id = :pid AND p.user_id = :uid"
            );
            $stmt->execute([':pid' => $projectId, ':uid' => $userId]);
            $project = $stmt->fetch();
            if (!$project) {
                $this->db->rollBack();
                return null;
            }

            $totals = self::calculateTotals($items, $data['tax_rate']);
            $number = $this->nextInvoiceNumber($data['issue_date']);

            $this->db->prepare(
                "INSERT INTO invoices (project_id, client_id, invoice_number, issue_date, due_date,
                                       subtotal, tax_rate, tax, total_amount, paid_amount, status, notes, created_by)
                 VALUES (:pid, :cid, :num, :issue, :due, :subtotal, :rate, :tax, :total, 0, :status, :notes, :uid)"
            )->execute([
                ':pid'      => $projectId,
                ':cid'      => $project['client_id'],
                ':num'      => $number,
                ':issue'    => $data['issue_date'],
                ':due'      => $data['due_date'],
                ':subtotal' => Money::fromCents($totals['subtotal']),
                ':rate'     => $data['tax_rate'],
                ':tax'      => Money::fromCents($totals['tax']),
                ':total'    => Money::fromCents($totals['total']),
                ':status'   => self::computeStatus($totals['total'], 0, $data['due_date']),
                ':notes'    => $data['notes'] !== '' ? $data['notes'] : null,
                ':uid'      => $userId,
            ]);
            $id = (int)$this->db->lastInsertId();

            $this->insertItems($id, $totals['items']);

            if ($project['client_user_id']) {
                $this->notifications->create((int)$project['client_user_id'], 'invoice_issued',
                    "New invoice $number",
                    sprintf('%s for %s, due %s.', Money::format(Money::fromCents($totals['total'])),
                        $project['title'], date('M j, Y', strtotime($data['due_date']))),
                    'invoices/view?id=' . $id, 'invoice', $id);
            }

            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Update dates, tax, notes and line items.
     * @return string 'ok' | 'not_found' | 'below_paid'
     */
    public function update(int $id, int $userId, array $data, array $items): string {
        $this->db->beginTransaction();
        try {
            $invoice = $this->lockOwned($id, $userId);
            if (!$invoice) {
                $this->db->rollBack();
                return 'not_found';
            }

            $totals = self::calculateTotals($items, $data['tax_rate']);
            $paid   = Money::toCents($invoice['paid_amount']);
            if ($totals['total'] < $paid) {
                $this->db->rollBack();
                return 'below_paid';
            }

            $this->db->prepare(
                "UPDATE invoices
                 SET issue_date = :issue, due_date = :due, subtotal = :subtotal, tax_rate = :rate, tax = :tax,
                     total_amount = :total, status = :status, notes = :notes
                 WHERE id = :id"
            )->execute([
                ':issue'    => $data['issue_date'],
                ':due'      => $data['due_date'],
                ':subtotal' => Money::fromCents($totals['subtotal']),
                ':rate'     => $data['tax_rate'],
                ':tax'      => Money::fromCents($totals['tax']),
                ':total'    => Money::fromCents($totals['total']),
                ':status'   => self::computeStatus($totals['total'], $paid, $data['due_date']),
                ':notes'    => $data['notes'] !== '' ? $data['notes'] : null,
                ':id'       => $id,
            ]);

            $this->db->prepare("DELETE FROM invoice_items WHERE invoice_id = :id")->execute([':id' => $id]);
            $this->insertItems($id, $totals['items']);

            $this->db->commit();
            return 'ok';
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete an invoice that has no payments recorded.
     * @return string 'ok' | 'not_found' | 'has_payments'
     */
    public function delete(int $id, int $userId): string {
        $this->db->beginTransaction();
        try {
            if (!$this->lockOwned($id, $userId)) {
                $this->db->rollBack();
                return 'not_found';
            }
            $count = $this->db->prepare("SELECT COUNT(*) FROM payments WHERE invoice_id = :id");
            $count->execute([':id' => $id]);
            if ((int)$count->fetchColumn() > 0) {
                $this->db->rollBack();
                return 'has_payments';
            }
            if ($this->pendingUpdateCents($id) > 0) {
                $this->db->rollBack();
                return 'has_pending_updates';
            }

            // Rejected reports go with the invoice (FK cascade); their receipt files are removed after commit.
            $files = $this->db->prepare("SELECT receipt_path FROM payment_updates WHERE invoice_id = :id AND receipt_path IS NOT NULL");
            $files->execute([':id' => $id]);
            $receipts = $files->fetchAll(PDO::FETCH_COLUMN);

            $this->db->prepare("DELETE FROM invoices WHERE id = :id")->execute([':id' => $id]); // items + updates cascade
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        foreach ($receipts as $path) {
            FileUpload::delete($path);
        }
        return 'ok';
    }

    /**
     * Record a full or partial payment. The amount may not exceed the
     * outstanding balance, checked under a row lock.
     * @return string 'ok' | 'not_found' | 'already_paid' | 'exceeds'
     */
    public function recordPayment(int $id, int $userId, int $amountCents, array $data): string {
        $this->db->beginTransaction();
        try {
            $invoice = $this->lockOwned($id, $userId);
            if (!$invoice) {
                $this->db->rollBack();
                return 'not_found';
            }

            $total   = Money::toCents($invoice['total_amount']);
            $paid    = Money::toCents($invoice['paid_amount']);
            $balance = $total - $paid;
            if ($balance <= 0) {
                $this->db->rollBack();
                return 'already_paid';
            }
            if ($amountCents > $balance) {
                $this->db->rollBack();
                return 'exceeds';
            }

            [, $newPaid, $status] = $this->insertPayment($invoice, $amountCents, $data, $userId);

            if ($invoice['client_user_id']) {
                $this->notifications->create((int)$invoice['client_user_id'], 'invoice_payment',
                    "Payment received for {$invoice['invoice_number']}",
                    sprintf('%s received. %s', Money::format(Money::fromCents($amountCents)),
                        $status === 'paid' ? 'The invoice is fully paid.'
                            : 'Balance due: ' . Money::format(Money::fromCents($total - $newPaid)) . '.'),
                    'invoices/view?id=' . $id, 'invoice', $id);
            }

            $this->db->commit();
            return 'ok';
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Remove a mistaken payment and recalculate the invoice.
     * Returns the invoice id, or null when the payment is not the freelancer's.
     */
    public function deletePayment(int $paymentId, int $userId): ?int {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT pay.invoice_id FROM payments pay
                 JOIN invoices i ON i.id = pay.invoice_id
                 JOIN projects p ON p.id = i.project_id
                 WHERE pay.id = :pid AND p.user_id = :uid"
            );
            $stmt->execute([':pid' => $paymentId, ':uid' => $userId]);
            $invoiceId = (int)$stmt->fetchColumn();
            $invoice   = $invoiceId ? $this->lockOwned($invoiceId, $userId) : null;
            if (!$invoice) {
                $this->db->rollBack();
                return null;
            }

            $this->db->prepare("DELETE FROM payments WHERE id = :id")->execute([':id' => $paymentId]);

            $sum = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE invoice_id = :id");
            $sum->execute([':id' => $invoiceId]);
            $paid   = Money::toCents($sum->fetchColumn());
            $status = self::computeStatus(Money::toCents($invoice['total_amount']), $paid, $invoice['due_date']);

            $this->db->prepare("UPDATE invoices SET paid_amount = :paid, status = :status WHERE id = :id")
                ->execute([':paid' => Money::fromCents($paid), ':status' => $status, ':id' => $invoiceId]);

            $this->db->commit();
            return $invoiceId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Notify the client that an overdue invoice still has a balance.
     * At most one reminder per invoice every REMINDER_COOLDOWN_HOURS (row lock stops double-clicks racing).
     * The in-app notification is saved first; the email goes out after commit so SMTP never holds the lock.
     * @return string 'emailed' | 'ok' (in-app only) | 'not_found' | 'not_overdue' | 'no_client' | 'too_soon'
     */
    public function sendReminder(int $id, int $userId): string {
        $this->db->beginTransaction();
        try {
            $invoice = $this->lockOwned($id, $userId);
            $result = match (true) {
                !$invoice => 'not_found',
                self::computeStatus(Money::toCents($invoice['total_amount']), Money::toCents($invoice['paid_amount']),
                    $invoice['due_date']) !== 'overdue' => 'not_overdue',
                !$invoice['client_user_id'] => 'no_client',
                $this->remindedWithinCooldown($id) => 'too_soon',
                default => 'ok',
            };
            if ($result !== 'ok') {
                $this->db->rollBack();
                return $result;
            }

            $balance = Money::fromCents(Money::toCents($invoice['total_amount']) - Money::toCents($invoice['paid_amount']));
            $days    = (int)((strtotime(date('Y-m-d')) - strtotime($invoice['due_date'])) / 86400);
            $title   = "Payment reminder: {$invoice['invoice_number']} is overdue";
            $message = sprintf('%s is still due (was due %s, %d day%s ago). Please arrange payment.',
                Money::format($balance), date('M j, Y', strtotime($invoice['due_date'])), $days, $days === 1 ? '' : 's');
            $link    = 'invoices/view?id=' . $id;
            $this->notifications->create((int)$invoice['client_user_id'], 'invoice_reminder', $title, $message, $link, 'invoice', $id);

            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return $this->emailReminder((int)$invoice['client_user_id'], $title, $message, $link) ? 'emailed' : 'ok';
    }

    /** Email the reminder to the client's account address. False when mail is not set up or sending failed. */
    private function emailReminder(int $clientUserId, string $title, string $message, string $link): bool {
        if (!Mailer::isConfigured()) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT name, email FROM users WHERE id = ? AND status = 'active'");
        $stmt->execute([$clientUserId]);
        $to = $stmt->fetch();

        return $to ? Notification::sendEmail($to['email'], $to['name'], $title, $message, $link) : false;
    }

    /**
     * Overdue invoices with a balance whose client has a portal account, plus how many
     * reminders (manual or automatic) each has already had. Used by cli/send_reminders.php.
     */
    public function getAutoReminderCandidates(): array {
        return $this->db->query(
            "SELECT i.id, i.invoice_number, i.due_date, p.user_id AS owner_id,
                    (SELECT COUNT(*) FROM notifications n
                      WHERE n.type = 'invoice_reminder' AND n.entity_type = 'invoice' AND n.entity_id = i.id) AS reminders_sent
             FROM invoices i
             JOIN projects p ON p.id = i.project_id
             JOIN clients c  ON c.id = i.client_id
             WHERE i.paid_amount < i.total_amount
               AND i.due_date < CURDATE()
               AND c.client_user_id IS NOT NULL
             ORDER BY i.due_date, i.id"
        )->fetchAll();
    }

    /** How many AUTO_REMINDER_DAYS steps an invoice this many days late has reached. */
    public static function reminderStepsReached(int $daysLate): int {
        return count(array_filter(self::AUTO_REMINDER_DAYS, fn(int $d) => $daysLate >= $d));
    }

    /** When the last payment reminder for this invoice was sent, or null. */
    public function lastReminderAt(int $invoiceId): ?string {
        $stmt = $this->db->prepare(
            "SELECT MAX(created_at) FROM notifications
             WHERE type = 'invoice_reminder' AND entity_type = 'invoice' AND entity_id = ?"
        );
        $stmt->execute([$invoiceId]);
        return $stmt->fetchColumn() ?: null;
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    /** Cooldown check uses the DB clock, the same clock that stamped created_at. */
    private function remindedWithinCooldown(int $invoiceId): bool {
        $stmt = $this->db->prepare(
            "SELECT 1 FROM notifications
             WHERE type = 'invoice_reminder' AND entity_type = 'invoice' AND entity_id = ?
               AND created_at > NOW() - INTERVAL " . self::REMINDER_COOLDOWN_HOURS . " HOUR
             LIMIT 1"
        );
        $stmt->execute([$invoiceId]);
        return (bool)$stmt->fetchColumn();
    }

    // ── Client payment updates (bKash / Nagad / Rocket) ────────────────────────
    //
    // A client reports a payment; it changes nothing until the freelancer confirms it,
    // which records a normal payment through insertPayment() under the same invoice lock.

    /** All reports on an invoice, pending first. */
    public function getPaymentUpdates(int $invoiceId): array {
        $stmt = $this->db->prepare(
            "SELECT pu.*, s.name AS submitted_by_name, r.name AS reviewed_by_name
             FROM payment_updates pu
             LEFT JOIN users s ON s.id = pu.submitted_by
             LEFT JOIN users r ON r.id = pu.reviewed_by
             WHERE pu.invoice_id = :id
             ORDER BY (pu.status = 'pending') DESC, pu.created_at DESC, pu.id DESC"
        );
        $stmt->execute([':id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    /** Sum of reports still waiting for the freelancer, in cents. */
    public function pendingUpdateCents(int $invoiceId): int {
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount), 0) FROM payment_updates WHERE invoice_id = :id AND status = 'pending'");
        $stmt->execute([':id' => $invoiceId]);
        return Money::toCents($stmt->fetchColumn());
    }

    /**
     * One report the user may see (same role/ownership scope as the invoice), e.g. to open its receipt.
     */
    public function findPaymentUpdate(int $updateId, int $userId, string $role): ?array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $params[':pid'] = $updateId;
        $stmt = $this->db->prepare(
            "SELECT pu.*, i.invoice_number
             FROM payment_updates pu
             JOIN invoices i ON i.id = pu.invoice_id
             JOIN projects p ON p.id = i.project_id
             JOIN clients c  ON c.id = i.client_id
             WHERE pu.id = :pid AND $scopeWhere
             LIMIT 1"
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /**
     * The client reports a payment on their own invoice.
     * The amount may not exceed the balance minus reports already pending; the same
     * method + transaction ID cannot be reported twice (unless the earlier one was rejected).
     * $data: payment_date, payment_method, transaction_id, sender_number, note, receipt_path|name|mime (nullable)
     * @return array{0: string, 1: int}  ['ok', newId] | ['not_found'|'already_paid'|'duplicate', 0] | ['exceeds', availableCents]
     */
    public function submitPaymentUpdate(int $invoiceId, int $clientUserId, int $amountCents, array $data): array {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT i.id, i.invoice_number, i.total_amount, i.paid_amount, p.user_id AS freelancer_id
                 FROM invoices i
                 JOIN projects p ON p.id = i.project_id
                 JOIN clients c  ON c.id = i.client_id
                 WHERE i.id = :id AND c.client_user_id = :uid
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $invoiceId, ':uid' => $clientUserId]);
            $invoice = $stmt->fetch();
            if (!$invoice) {
                $this->db->rollBack();
                return ['not_found', 0];
            }

            $balance   = Money::toCents($invoice['total_amount']) - Money::toCents($invoice['paid_amount']);
            $available = $balance - $this->pendingUpdateCents($invoiceId);
            if ($balance <= 0) {
                $this->db->rollBack();
                return ['already_paid', 0];
            }
            if ($amountCents > $available) {
                $this->db->rollBack();
                return ['exceeds', max(0, $available)];
            }

            $dup = $this->db->prepare(
                "SELECT (SELECT COUNT(*) FROM payment_updates
                         WHERE payment_method = :m1 AND transaction_id = :t1 AND status <> 'rejected')
                      + (SELECT COUNT(*) FROM payments
                         WHERE payment_method = :m2 AND transaction_reference = :t2)"
            );
            $dup->execute([':m1' => $data['payment_method'], ':t1' => $data['transaction_id'],
                           ':m2' => $data['payment_method'], ':t2' => $data['transaction_id']]);
            if ((int)$dup->fetchColumn() > 0) {
                $this->db->rollBack();
                return ['duplicate', 0];
            }

            $this->db->prepare(
                "INSERT INTO payment_updates
                    (invoice_id, submitted_by, amount, payment_date, payment_method, transaction_id, sender_number, note,
                     receipt_path, receipt_name, receipt_mime)
                 VALUES (:inv, :uid, :amount, :date, :method, :trx, :sender, :note, :rpath, :rname, :rmime)"
            )->execute([
                ':inv'    => $invoiceId,
                ':uid'    => $clientUserId,
                ':amount' => Money::fromCents($amountCents),
                ':date'   => $data['payment_date'],
                ':method' => $data['payment_method'],
                ':trx'    => $data['transaction_id'],
                ':sender' => $data['sender_number'] !== '' ? $data['sender_number'] : null,
                ':note'   => $data['note'] !== '' ? $data['note'] : null,
                ':rpath'  => $data['receipt_path'] ?? null,
                ':rname'  => $data['receipt_name'] ?? null,
                ':rmime'  => $data['receipt_mime'] ?? null,
            ]);
            $newId = (int)$this->db->lastInsertId();

            $this->notifications->create((int)$invoice['freelancer_id'], 'payment_update',
                "Payment reported for {$invoice['invoice_number']}",
                sprintf('%s via %s (TrxID %s). Check your %s account, then confirm or reject it.',
                    Money::format(Money::fromCents($amountCents)), $data['payment_method'], $data['transaction_id'], $data['payment_method']),
                'invoices/view?id=' . $invoiceId . '#payment-updates', 'invoice', $invoiceId);

            $this->db->commit();
            return ['ok', $newId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * The client withdraws their own report while it is still pending.
     * Returns the deleted row (for its invoice id and receipt file), or null.
     */
    public function cancelPaymentUpdate(int $updateId, int $clientUserId): ?array {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT pu.id, pu.invoice_id, pu.receipt_path
                 FROM payment_updates pu
                 JOIN invoices i ON i.id = pu.invoice_id
                 JOIN clients c  ON c.id = i.client_id
                 WHERE pu.id = :id AND pu.submitted_by = :uid AND c.client_user_id = :uid2 AND pu.status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $updateId, ':uid' => $clientUserId, ':uid2' => $clientUserId]);
            $row = $stmt->fetch();
            if (!$row) {
                $this->db->rollBack();
                return null;
            }
            $this->db->prepare("DELETE FROM payment_updates WHERE id = :id")->execute([':id' => $updateId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        if ($row['receipt_path']) {
            FileUpload::delete($row['receipt_path']);
        }
        return $row;
    }

    /**
     * The freelancer confirms a report: it becomes a normal payment and the balance/status update.
     * @return array{0: string, 1: int}  [result, invoiceId]; result 'ok' | 'not_found' | 'already_reviewed' | 'already_paid' | 'exceeds'
     */
    public function confirmPaymentUpdate(int $updateId, int $freelancerId): array {
        $this->db->beginTransaction();
        try {
            [$invoice, $update] = $this->lockUpdateForReview($updateId, $freelancerId);
            if (!$invoice) {
                $this->db->rollBack();
                return ['not_found', 0];
            }
            $invoiceId = (int)$invoice['id'];
            $amount    = Money::toCents($update['amount']);
            $balance   = Money::toCents($invoice['total_amount']) - Money::toCents($invoice['paid_amount']);
            $result = match (true) {
                $update['status'] !== 'pending' => 'already_reviewed',
                $balance <= 0                   => 'already_paid',
                $amount > $balance              => 'exceeds',
                default                         => 'ok',
            };
            if ($result !== 'ok') {
                $this->db->rollBack();
                return [$result, $invoiceId];
            }

            $notes = 'Reported by the client'
                . ($update['sender_number'] ? ' from ' . $update['sender_number'] : '')
                . ($update['note'] ? ': ' . $update['note'] : '.');
            [$paymentId, $newPaid, $status] = $this->insertPayment($invoice, $amount, [
                'payment_date'   => $update['payment_date'],
                'payment_method' => $update['payment_method'],
                'reference'      => $update['transaction_id'],
                'notes'          => $notes,
            ], $freelancerId);

            $this->db->prepare(
                "UPDATE payment_updates SET status = 'confirmed', reviewed_by = :uid, reviewed_at = NOW(), payment_id = :pay
                 WHERE id = :id"
            )->execute([':uid' => $freelancerId, ':pay' => $paymentId, ':id' => $updateId]);

            $this->notifications->create((int)$update['submitted_by'], 'payment_update',
                "Payment confirmed for {$invoice['invoice_number']}",
                sprintf('Your %s payment of %s was confirmed. %s', $update['payment_method'], Money::format(Money::fromCents($amount)),
                    $status === 'paid' ? 'The invoice is fully paid.'
                        : 'Balance due: ' . Money::format(Money::fromCents(Money::toCents($invoice['total_amount']) - $newPaid)) . '.'),
                'invoices/view?id=' . $invoiceId, 'invoice', $invoiceId);

            $this->db->commit();
            return ['ok', $invoiceId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * The freelancer rejects a report with a reason the client will see. Balances do not change.
     * @return array{0: string, 1: int}  [result, invoiceId]; result 'ok' | 'not_found' | 'already_reviewed'
     */
    public function rejectPaymentUpdate(int $updateId, int $freelancerId, string $reason): array {
        $this->db->beginTransaction();
        try {
            [$invoice, $update] = $this->lockUpdateForReview($updateId, $freelancerId);
            if (!$invoice) {
                $this->db->rollBack();
                return ['not_found', 0];
            }
            $invoiceId = (int)$invoice['id'];
            if ($update['status'] !== 'pending') {
                $this->db->rollBack();
                return ['already_reviewed', $invoiceId];
            }

            $this->db->prepare(
                "UPDATE payment_updates SET status = 'rejected', review_note = :note, reviewed_by = :uid, reviewed_at = NOW()
                 WHERE id = :id"
            )->execute([':note' => $reason, ':uid' => $freelancerId, ':id' => $updateId]);

            $this->notifications->create((int)$update['submitted_by'], 'payment_update',
                "Payment not confirmed for {$invoice['invoice_number']}",
                sprintf('Your %s payment of %s (TrxID %s) was not confirmed: %s',
                    $update['payment_method'], Money::format((float)$update['amount']), $update['transaction_id'], $reason),
                'invoices/view?id=' . $invoiceId . '#payment-updates', 'invoice', $invoiceId);

            $this->db->commit();
            return ['ok', $invoiceId];
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Lock the invoice (freelancer-owned) and then the report, in that order, like every invoice write.
     * Call inside a transaction. Returns [invoice, update] or [null, null].
     */
    private function lockUpdateForReview(int $updateId, int $freelancerId): array {
        $find = $this->db->prepare(
            "SELECT pu.invoice_id FROM payment_updates pu
             JOIN invoices i ON i.id = pu.invoice_id
             JOIN projects p ON p.id = i.project_id
             WHERE pu.id = :id AND p.user_id = :uid"
        );
        $find->execute([':id' => $updateId, ':uid' => $freelancerId]);
        $invoiceId = (int)$find->fetchColumn();
        $invoice   = $invoiceId ? $this->lockOwned($invoiceId, $freelancerId) : null;
        if (!$invoice) {
            return [null, null];
        }
        $stmt = $this->db->prepare("SELECT * FROM payment_updates WHERE id = :id AND invoice_id = :inv FOR UPDATE");
        $stmt->execute([':id' => $updateId, ':inv' => $invoiceId]);
        $update = $stmt->fetch();
        return $update ? [$invoice, $update] : [null, null];
    }

    /**
     * Insert a payment and update the invoice's paid amount and status.
     * Call inside a transaction with $invoice locked (lockOwned row).
     * @return array{0: int, 1: int, 2: string}  [paymentId, newPaidCents, status]
     */
    private function insertPayment(array $invoice, int $amountCents, array $data, int $userId): array {
        $id = (int)$invoice['id'];
        $this->db->prepare(
            "INSERT INTO payments (invoice_id, amount, payment_date, payment_method, transaction_reference, notes, recorded_by)
             VALUES (:id, :amount, :date, :method, :ref, :notes, :uid)"
        )->execute([
            ':id'     => $id,
            ':amount' => Money::fromCents($amountCents),
            ':date'   => $data['payment_date'],
            ':method' => $data['payment_method'],
            ':ref'    => $data['reference'] !== '' ? $data['reference'] : null,
            ':notes'  => $data['notes'] !== '' ? $data['notes'] : null,
            ':uid'    => $userId,
        ]);
        $paymentId = (int)$this->db->lastInsertId();

        $total   = Money::toCents($invoice['total_amount']);
        $newPaid = Money::toCents($invoice['paid_amount']) + $amountCents;
        $status  = self::computeStatus($total, $newPaid, $invoice['due_date']);
        $this->db->prepare("UPDATE invoices SET paid_amount = :paid, status = :status WHERE id = :id")
            ->execute([':paid' => Money::fromCents($newPaid), ':status' => $status, ':id' => $id]);

        return [$paymentId, $newPaid, $status];
    }

    /**
     * Lock an invoice belonging to the freelancer's project. Call inside a transaction.
     */
    private function lockOwned(int $id, int $userId): ?array {
        $stmt = $this->db->prepare(
            "SELECT i.id, i.invoice_number, i.total_amount, i.paid_amount, i.due_date, c.client_user_id
             FROM invoices i
             JOIN projects p ON p.id = i.project_id
             JOIN clients c  ON c.id = i.client_id
             WHERE i.id = :id AND p.user_id = :uid
             FOR UPDATE"
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        return $stmt->fetch() ?: null;
    }

    /**
     * Next INV-YYYY-NNNN number. The range lock serialises concurrent creators;
     * the UNIQUE index on invoice_number is the final guarantee.
     */
    private function nextInvoiceNumber(string $issueDate): string {
        $prefix = 'INV-' . substr($issueDate, 0, 4) . '-';
        $stmt = $this->db->prepare(
            "SELECT invoice_number FROM invoices
             WHERE invoice_number LIKE :prefix
             ORDER BY LENGTH(invoice_number) DESC, invoice_number DESC
             LIMIT 1 FOR UPDATE"
        );
        $stmt->execute([':prefix' => $prefix . '%']);
        $last = (string)$stmt->fetchColumn();
        $next = $last !== '' ? (int)substr($last, strlen($prefix)) + 1 : 1;
        return $prefix . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
    }

    private function insertItems(int $invoiceId, array $lines): void {
        $stmt = $this->db->prepare(
            "INSERT INTO invoice_items (invoice_id, description, quantity, unit_price, total)
             VALUES (:id, :description, :quantity, :unit_price, :total)"
        );
        foreach ($lines as $line) {
            $stmt->execute([
                ':id'          => $invoiceId,
                ':description' => $line['description'],
                ':quantity'    => $line['quantity'],
                ':unit_price'  => $line['unit_price'],
                ':total'       => Money::fromCents($line['total_cents']),
            ]);
        }
    }
}
