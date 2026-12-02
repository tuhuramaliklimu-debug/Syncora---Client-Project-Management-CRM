<?php
// app/models/Report.php — Read-only project and financial reports (PRD §5.12)
//
// Access: freelancers see their own projects only; admins see everything (read-only).
// Clients have no reports (PRD: "Freelancers can export"). The controller enforces the
// role; every query here also applies the ownership condition in SQL.
//
// Dates: invoiced amounts count by invoice issue_date, collected amounts by payment_date.
// The project report lists projects active in the period with their lifetime figures.

require_once __DIR__ . '/../config/Database.php';

class Report {
    private PDO $db;

    public const PRESETS = [
        'month'   => 'This month',
        '30d'     => 'Last 30 days',
        'quarter' => 'This quarter',
        'year'    => 'This year',
        'custom'  => 'Custom range',
    ];

    public const PROJECT_STATUSES = [
        'planning'    => 'Planning',
        'in_progress' => 'In Progress',
        'review'      => 'Review',
        'completed'   => 'Completed',
    ];

    public function __construct() {
        $this->db = Database::connect();
    }

    /** Today on the database clock: PHP's timezone (php.ini) can differ from MySQL's, and every stored date is MySQL's. */
    public function today(): string {
        return (string)$this->db->query('SELECT CURDATE()')->fetchColumn();
    }

    /** [from, to] (Y-m-d) for a preset, relative to $today. */
    public static function presetRange(string $preset, string $today): array {
        $t = strtotime($today);
        return match ($preset) {
            'month'   => [date('Y-m-01', $t), $today],
            '30d'     => [date('Y-m-d', strtotime('-29 days', $t)), $today],
            'quarter' => [date('Y', $t) . '-' . sprintf('%02d', intdiv((int)date('n', $t) - 1, 3) * 3 + 1) . '-01', $today],
            default   => [date('Y-01-01', $t), $today],
        };
    }

    /**
     * Ownership + client/project filter. Expects projects `p`.
     * A project_id/client_id the user does not own simply matches nothing.
     */
    private function scope(int $userId, string $role, array $f): array {
        $where  = [];
        $params = [];
        if ($role !== 'admin') {
            $where[] = 'p.user_id = :uid';
            $params[':uid'] = $userId;
        }
        if (!empty($f['client_id'])) {
            $where[] = 'p.client_id = :client_id';
            $params[':client_id'] = (int)$f['client_id'];
        }
        if (!empty($f['project_id'])) {
            $where[] = 'p.id = :project_id';
            $params[':project_id'] = (int)$f['project_id'];
        }
        return [$where ? implode(' AND ', $where) : '1=1', $params];
    }

    // ── Projects report ───────────────────────────────────────────────────────

    /**
     * Projects active in the period (started by `to`, and not finished before `from`),
     * with lifetime task, milestone, scope-change and invoice figures.
     */
    public function projectReport(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $params += [':from' => $f['from'], ':to' => $f['to']];

        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, p.status, p.budget, p.start_date, p.deadline, p.progress,
                    c.name AS client_name, c.company_name,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS tasks_total,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'completed') AS tasks_done,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id) AS milestones_total,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id AND m.status = 'completed') AS milestones_done,
                    (SELECT COUNT(*) FROM scope_requests s WHERE s.project_id = p.id AND s.status = 'approved') AS changes_approved,
                    (SELECT COALESCE(SUM(s.estimated_cost), 0) FROM scope_requests s WHERE s.project_id = p.id AND s.status = 'approved') AS changes_cost,
                    (SELECT COALESCE(SUM(i.total_amount), 0) FROM invoices i WHERE i.project_id = p.id) AS invoiced,
                    (SELECT COALESCE(SUM(i.paid_amount), 0) FROM invoices i WHERE i.project_id = p.id) AS paid
             FROM projects p
             JOIN clients c ON c.id = p.client_id
             WHERE $where
               AND COALESCE(p.start_date, DATE(p.created_at)) <= :to
               AND (p.status <> 'completed' OR p.deadline IS NULL OR p.deadline >= :from)
             ORDER BY p.title ASC, p.id ASC"
        );
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        $totals = ['budget' => 0.0, 'changes_cost' => 0.0, 'invoiced' => 0.0, 'paid' => 0.0, 'outstanding' => 0.0];
        foreach ($rows as &$r) {
            $r['outstanding'] = round((float)$r['invoiced'] - (float)$r['paid'], 2);
            foreach (array_keys($totals) as $k) {
                $totals[$k] += (float)$r[$k];
            }
        }
        unset($r);

        return ['rows' => $rows, 'totals' => array_map(fn($v) => round($v, 2), $totals)];
    }

    // ── Financial report ──────────────────────────────────────────────────────

    public function financialSummary(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);

        $inv = $this->db->prepare(
            "SELECT COUNT(*) AS invoices,
                    COALESCE(SUM(i.total_amount), 0) AS invoiced,
                    COALESCE(SUM(i.total_amount - i.paid_amount), 0) AS outstanding,
                    COALESCE(SUM(CASE WHEN i.due_date < CURDATE() AND i.paid_amount < i.total_amount
                                      THEN i.total_amount - i.paid_amount ELSE 0 END), 0) AS overdue
             FROM invoices i JOIN projects p ON p.id = i.project_id
             WHERE $where AND i.issue_date BETWEEN :from AND :to"
        );
        $inv->execute($params + [':from' => $f['from'], ':to' => $f['to']]);
        $summary = $inv->fetch();

        $pay = $this->db->prepare(
            "SELECT COUNT(*) AS payments, COALESCE(SUM(pm.amount), 0) AS collected
             FROM payments pm
             JOIN invoices i ON i.id = pm.invoice_id
             JOIN projects p ON p.id = i.project_id
             WHERE $where AND pm.payment_date BETWEEN :from AND :to"
        );
        $pay->execute($params + [':from' => $f['from'], ':to' => $f['to']]);

        return array_map('floatval', $summary + $pay->fetch());
    }

    /** One bucket per month in the range: invoiced (by issue date) and collected (by payment date). */
    public function monthly(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $params += [':from' => $f['from'], ':to' => $f['to']];

        $months = [];
        for ($m = strtotime(date('Y-m-01', strtotime($f['from']))); $m <= strtotime($f['to']); $m = strtotime('+1 month', $m)) {
            $months[date('Y-m', $m)] = ['label' => date('M Y', $m), 'invoiced' => 0.0, 'collected' => 0.0];
        }

        $inv = $this->db->prepare(
            "SELECT DATE_FORMAT(i.issue_date, '%Y-%m') AS ym, SUM(i.total_amount) AS v
             FROM invoices i JOIN projects p ON p.id = i.project_id
             WHERE $where AND i.issue_date BETWEEN :from AND :to GROUP BY ym"
        );
        $inv->execute($params);
        foreach ($inv->fetchAll() as $r) {
            $months[$r['ym']]['invoiced'] = (float)$r['v'];
        }

        $pay = $this->db->prepare(
            "SELECT DATE_FORMAT(pm.payment_date, '%Y-%m') AS ym, SUM(pm.amount) AS v
             FROM payments pm JOIN invoices i ON i.id = pm.invoice_id JOIN projects p ON p.id = i.project_id
             WHERE $where AND pm.payment_date BETWEEN :from AND :to GROUP BY ym"
        );
        $pay->execute($params);
        foreach ($pay->fetchAll() as $r) {
            $months[$r['ym']]['collected'] = (float)$r['v'];
        }

        return array_values($months);
    }

    public function byMethod(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $stmt = $this->db->prepare(
            "SELECT pm.payment_method AS method, COUNT(*) AS payments, SUM(pm.amount) AS amount
             FROM payments pm JOIN invoices i ON i.id = pm.invoice_id JOIN projects p ON p.id = i.project_id
             WHERE $where AND pm.payment_date BETWEEN :from AND :to
             GROUP BY pm.payment_method ORDER BY amount DESC"
        );
        $stmt->execute($params + [':from' => $f['from'], ':to' => $f['to']]);
        return $stmt->fetchAll();
    }

    public function byClient(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $params += [':from' => $f['from'], ':to' => $f['to']];
        $clients = [];

        $inv = $this->db->prepare(
            "SELECT c.id, c.name, SUM(i.total_amount) AS invoiced, SUM(i.total_amount - i.paid_amount) AS outstanding
             FROM invoices i JOIN projects p ON p.id = i.project_id JOIN clients c ON c.id = p.client_id
             WHERE $where AND i.issue_date BETWEEN :from AND :to GROUP BY c.id, c.name"
        );
        $inv->execute($params);
        foreach ($inv->fetchAll() as $r) {
            $clients[$r['id']] = ['name' => $r['name'], 'invoiced' => (float)$r['invoiced'],
                                  'outstanding' => (float)$r['outstanding'], 'collected' => 0.0];
        }

        $pay = $this->db->prepare(
            "SELECT c.id, c.name, SUM(pm.amount) AS collected
             FROM payments pm JOIN invoices i ON i.id = pm.invoice_id JOIN projects p ON p.id = i.project_id
             JOIN clients c ON c.id = p.client_id
             WHERE $where AND pm.payment_date BETWEEN :from AND :to GROUP BY c.id, c.name"
        );
        $pay->execute($params);
        foreach ($pay->fetchAll() as $r) {
            $clients[$r['id']] ??= ['name' => $r['name'], 'invoiced' => 0.0, 'outstanding' => 0.0];
            $clients[$r['id']]['collected'] = (float)$r['collected'];
        }

        uasort($clients, fn($a, $b) => ($b['invoiced'] <=> $a['invoiced']) ?: strcmp($a['name'], $b['name']));
        return array_values($clients);
    }

    public function invoices(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $stmt = $this->db->prepare(
            "SELECT i.id, i.invoice_number, i.issue_date, i.due_date, i.total_amount, i.paid_amount,
                    (i.total_amount - i.paid_amount) AS balance, i.status,
                    p.title AS project_title, c.name AS client_name
             FROM invoices i JOIN projects p ON p.id = i.project_id JOIN clients c ON c.id = p.client_id
             WHERE $where AND i.issue_date BETWEEN :from AND :to
             ORDER BY i.issue_date ASC, i.id ASC"
        );
        $stmt->execute($params + [':from' => $f['from'], ':to' => $f['to']]);
        return $stmt->fetchAll();
    }

    public function payments(int $userId, string $role, array $f): array {
        [$where, $params] = $this->scope($userId, $role, $f);
        $stmt = $this->db->prepare(
            "SELECT pm.payment_date, pm.amount, pm.payment_method, pm.transaction_reference,
                    i.id AS invoice_id, i.invoice_number, p.title AS project_title, c.name AS client_name
             FROM payments pm JOIN invoices i ON i.id = pm.invoice_id JOIN projects p ON p.id = i.project_id
             JOIN clients c ON c.id = p.client_id
             WHERE $where AND pm.payment_date BETWEEN :from AND :to
             ORDER BY pm.payment_date ASC, pm.id ASC"
        );
        $stmt->execute($params + [':from' => $f['from'], ':to' => $f['to']]);
        return $stmt->fetchAll();
    }

    /** Clients and projects for the filter dropdowns (owned ones only). */
    public function filterOptions(int $userId, string $role): array {
        [$where, $params] = $this->scope($userId, $role, []);
        $clients = $this->db->prepare(
            "SELECT DISTINCT c.id, c.name FROM projects p JOIN clients c ON c.id = p.client_id WHERE $where ORDER BY c.name"
        );
        $clients->execute($params);
        $projects = $this->db->prepare("SELECT p.id, p.title, p.client_id FROM projects p WHERE $where ORDER BY p.title");
        $projects->execute($params);
        return ['clients' => $clients->fetchAll(), 'projects' => $projects->fetchAll()];
    }
}
