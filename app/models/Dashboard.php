<?php
// app/models/Dashboard.php — Retrieves dashboard statistics and records

require_once __DIR__ . '/../config/Database.php';

class Dashboard {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Freelancer metrics: Clients, active/completed projects, tasks, financials, ScopeGuard
     */
    public function getFreelancerStats(int $userId): array {
        // Total Clients
        $clients = (int)$this->queryValue(
            'SELECT COUNT(*) FROM clients WHERE user_id = ?',
            [$userId]
        );

        // Projects by status
        $activeProjects = (int)$this->queryValue(
            "SELECT COUNT(*) FROM projects WHERE user_id = ? AND status != 'completed'",
            [$userId]
        );

        $completedProjects = (int)$this->queryValue(
            "SELECT COUNT(*) FROM projects WHERE user_id = ? AND status = 'completed'",
            [$userId]
        );

        // Tasks
        $pendingTasks = (int)$this->queryValue(
            "SELECT COUNT(t.id) FROM tasks t
             JOIN projects p ON t.project_id = p.id
             WHERE p.user_id = ? AND t.status != 'completed'",
            [$userId]
        );

        $overdueTasks = (int)$this->queryValue(
            "SELECT COUNT(t.id) FROM tasks t
             JOIN projects p ON t.project_id = p.id
             WHERE p.user_id = ? AND t.status != 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE()",
            [$userId]
        );

        // Financials (Invoices)
        $totalRevenue = (float)$this->queryValue(
            "SELECT COALESCE(SUM(i.paid_amount), 0) FROM invoices i
             JOIN projects p ON i.project_id = p.id
             WHERE p.user_id = ?",
            [$userId]
        );

        $outstandingInvoices = (float)$this->queryValue(
            "SELECT COALESCE(SUM(i.total_amount - i.paid_amount), 0) FROM invoices i
             JOIN projects p ON i.project_id = p.id
             WHERE p.user_id = ? AND i.status != 'paid'",
            [$userId]
        );

        // ScopeGuard pending requests
        $pendingScopeRequests = (int)$this->queryValue(
            "SELECT COUNT(sr.id) FROM scope_requests sr
             JOIN projects p ON sr.project_id = p.id
             WHERE p.user_id = ? AND sr.status = 'pending'",
            [$userId]
        );

        return [
            'total_clients'          => $clients,
            'active_projects'        => $activeProjects,
            'completed_projects'     => $completedProjects,
            'pending_tasks'          => $pendingTasks,
            'overdue_tasks'          => $overdueTasks,
            'total_revenue'          => $totalRevenue,
            'outstanding_invoices'   => $outstandingInvoices,
            'pending_scope_requests' => $pendingScopeRequests,
        ];
    }

    /**
     * Admin platform-wide metrics
     */
    public function getAdminStats(): array {
        return [
            'total_clients'          => (int)$this->queryValue('SELECT COUNT(*) FROM clients'),
            'active_projects'        => (int)$this->queryValue("SELECT COUNT(*) FROM projects WHERE status != 'completed'"),
            'completed_projects'     => (int)$this->queryValue("SELECT COUNT(*) FROM projects WHERE status = 'completed'"),
            'pending_tasks'          => (int)$this->queryValue("SELECT COUNT(*) FROM tasks WHERE status != 'completed'"),
            'overdue_tasks'          => (int)$this->queryValue("SELECT COUNT(*) FROM tasks WHERE status != 'completed' AND due_date IS NOT NULL AND due_date < CURDATE()"),
            'total_revenue'          => (float)$this->queryValue('SELECT COALESCE(SUM(paid_amount), 0) FROM invoices'),
            'outstanding_invoices'   => (float)$this->queryValue("SELECT COALESCE(SUM(total_amount - paid_amount), 0) FROM invoices WHERE status != 'paid'"),
            'pending_scope_requests' => (int)$this->queryValue("SELECT COUNT(*) FROM scope_requests WHERE status = 'pending'"),
            'total_users'            => (int)$this->queryValue('SELECT COUNT(*) FROM users'),
            'total_freelancers'      => (int)$this->queryValue("SELECT COUNT(*) FROM users WHERE role = 'freelancer'"),
        ];
    }

    /**
     * Client user metrics
     */
    public function getClientStats(int $userId): array {
        $client = $this->db->prepare('SELECT id FROM clients WHERE client_user_id = ? LIMIT 1');
        $client->execute([$userId]);
        $clientId = $client->fetchColumn();

        if (!$clientId) {
            return [
                'total_clients'          => 0,
                'active_projects'        => 0,
                'completed_projects'     => 0,
                'pending_tasks'          => 0,
                'overdue_tasks'          => 0,
                'total_revenue'          => 0.0,
                'outstanding_invoices'   => 0.0,
                'pending_scope_requests' => 0,
            ];
        }

        return [
            'total_clients'          => 1,
            'active_projects'        => (int)$this->queryValue("SELECT COUNT(*) FROM projects WHERE client_id = ? AND status != 'completed'", [$clientId]),
            'completed_projects'     => (int)$this->queryValue("SELECT COUNT(*) FROM projects WHERE client_id = ? AND status = 'completed'", [$clientId]),
            'pending_tasks'          => (int)$this->queryValue("SELECT COUNT(t.id) FROM tasks t JOIN projects p ON t.project_id = p.id WHERE p.client_id = ? AND t.status != 'completed'", [$clientId]),
            'overdue_tasks'          => (int)$this->queryValue("SELECT COUNT(t.id) FROM tasks t JOIN projects p ON t.project_id = p.id WHERE p.client_id = ? AND t.status != 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE()", [$clientId]),
            'total_revenue'          => (float)$this->queryValue("SELECT COALESCE(SUM(paid_amount), 0) FROM invoices WHERE client_id = ?", [$clientId]),
            'outstanding_invoices'   => (float)$this->queryValue("SELECT COALESCE(SUM(total_amount - paid_amount), 0) FROM invoices WHERE client_id = ? AND status != 'paid'", [$clientId]),
            'pending_scope_requests' => (int)$this->queryValue("SELECT COUNT(*) FROM scope_requests WHERE requested_by = ? AND status = 'pending'", [$userId]),
        ];
    }

    /**
     * Recent projects list with client name and progress
     */
    public function getRecentProjects(int $userId, string $role, int $limit = 5): array {
        $sql = "SELECT p.id, p.title, p.budget, p.deadline, p.status, p.progress,
                       COALESCE(c.name, 'No Client') AS client_name
                FROM projects p
                LEFT JOIN clients c ON p.client_id = c.id ";
        $params = [];

        if ($role === 'freelancer') {
            $sql .= "WHERE p.user_id = ? ";
            $params[] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $sql .= "WHERE c.client_user_id = ? ";
            $params[] = $userId;
        }

        $sql .= "ORDER BY p.updated_at DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Upcoming / priority tasks
     */
    public function getRecentTasks(int $userId, string $role, int $limit = 5): array {
        $sql = "SELECT t.id, t.title, t.priority, t.status, t.due_date, p.title AS project_title
                FROM tasks t
                JOIN projects p ON t.project_id = p.id ";
        $params = [];

        if ($role === 'freelancer') {
            $sql .= "WHERE p.user_id = ? ";
            $params[] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $sql .= "JOIN clients c ON p.client_id = c.id WHERE c.client_user_id = ? ";
            $params[] = $userId;
        }

        $sql .= "ORDER BY (t.status = 'completed') ASC, t.due_date ASC, t.id DESC LIMIT " . (int)$limit;
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    /**
     * Project status distribution for Doughnut Chart
     */
    public function getProjectStatusDistribution(int $userId, string $role): array {
        $counts = ['planning' => 0, 'in_progress' => 0, 'review' => 0, 'completed' => 0];

        $sql = "SELECT p.status, COUNT(*) AS count FROM projects p ";
        $params = [];

        if ($role === 'freelancer') {
            $sql .= "WHERE p.user_id = ? ";
            $params[] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $sql .= "JOIN clients c ON p.client_id = c.id WHERE c.client_user_id = ? ";
            $params[] = $userId;
        }

        $sql .= "GROUP BY p.status";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            if (isset($counts[$row['status']])) {
                $counts[$row['status']] = (int)$row['count'];
            }
        }

        return $counts;
    }

    /**
     * Monthly revenue for the last 6 months for Bar/Line Chart
     */
    public function getMonthlyRevenue(int $userId, string $role): array {
        $labels = [];
        $data   = [];

        for ($i = 5; $i >= 0; $i--) {
            $monthKey = date('Y-m', strtotime("-$i months"));
            $labels[] = date('M Y', strtotime("-$i months"));
            $data[$monthKey] = 0.0;
        }

        $sql = "SELECT DATE_FORMAT(i.issue_date, '%Y-%m') AS month_key,
                       SUM(i.paid_amount) AS total_paid
                FROM invoices i
                JOIN projects p ON i.project_id = p.id ";
        $params = [];

        if ($role === 'freelancer') {
            $sql .= "WHERE p.user_id = ? ";
            $params[] = $userId;
        }

        $sql .= "GROUP BY month_key";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        foreach ($rows as $row) {
            if (isset($data[$row['month_key']])) {
                $data[$row['month_key']] = (float)$row['total_paid'];
            }
        }

        return [
            'labels' => $labels,
            'values' => array_values($data),
        ];
    }

    /**
     * Seed realistic sample data for quick demonstration
     */
    public function seedDemoData(int $userId): void {
        $existing = (int)$this->queryValue('SELECT COUNT(*) FROM clients WHERE user_id = ?', [$userId]);
        if ($existing > 0) {
            return;
        }

        $this->db->beginTransaction();
        try {
            // 1. Clients
            $stmtClient = $this->db->prepare(
                'INSERT INTO clients (user_id, name, company_name, email, phone, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            );
            $stmtClient->execute([$userId, 'Sarah Jenkins', 'Acme Digital Labs', 'sarah@acmelabs.io', '+1 555-0192', 'active']);
            $clientId1 = (int)$this->db->lastInsertId();

            $stmtClient->execute([$userId, 'Marcus Vance', 'Vance Studio', 'marcus@vancestudio.design', '+1 555-0847', 'active']);
            $clientId2 = (int)$this->db->lastInsertId();

            // 2. Projects
            $stmtProj = $this->db->prepare(
                'INSERT INTO projects (user_id, client_id, title, description, budget, start_date, deadline, status, progress)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtProj->execute([
                $userId, $clientId1, 'E-Commerce Platform Redesign',
                'Modern headless storefront with checkout overhaul.',
                4800.00, date('Y-m-d', strtotime('-30 days')), date('Y-m-d', strtotime('+20 days')),
                'in_progress', 65.00
            ]);
            $projId1 = (int)$this->db->lastInsertId();

            $stmtProj->execute([
                $userId, $clientId2, 'Brand Identity & Web App UI',
                'Design system tokens and responsive dashboard prototypes.',
                2400.00, date('Y-m-d', strtotime('-15 days')), date('Y-m-d', strtotime('+10 days')),
                'review', 90.00
            ]);
            $projId2 = (int)$this->db->lastInsertId();

            $stmtProj->execute([
                $userId, $clientId1, 'Mobile App API Integration',
                'RESTful backend endpoints for iOS and Android sync.',
                3200.00, date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('-5 days')),
                'completed', 100.00
            ]);
            $projId3 = (int)$this->db->lastInsertId();

            // 3. Tasks
            $stmtTask = $this->db->prepare(
                'INSERT INTO tasks (project_id, title, priority, status, due_date)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $stmtTask->execute([$projId1, 'Integrate Stripe payment webhook', 'high', 'in_progress', date('Y-m-d', strtotime('+3 days'))]);
            $stmtTask->execute([$projId1, 'Responsive layout QA & cross-browser check', 'medium', 'to_do', date('Y-m-d', strtotime('+7 days'))]);
            $stmtTask->execute([$projId2, 'Design system token export for developers', 'low', 'to_do', date('Y-m-d', strtotime('+5 days'))]);
            $stmtTask->execute([$projId3, 'Documentation & API OpenAPI spec delivery', 'medium', 'completed', date('Y-m-d', strtotime('-6 days'))]);

            // 4. Invoices
            $stmtInv = $this->db->prepare(
                'INSERT INTO invoices (project_id, client_id, invoice_number, issue_date, due_date, total_amount, paid_amount, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtInv->execute([$projId3, $clientId1, 'INV-2026-001', date('Y-m-d', strtotime('-40 days')), date('Y-m-d', strtotime('-25 days')), 3200.00, 3200.00, 'paid']);
            $stmtInv->execute([$projId1, $clientId1, 'INV-2026-002', date('Y-m-d', strtotime('-10 days')), date('Y-m-d', strtotime('+15 days')), 2400.00, 1200.00, 'partially_paid']);
            $stmtInv->execute([$projId2, $clientId2, 'INV-2026-003', date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('+20 days')), 2400.00, 0.00, 'unpaid']);

            // 5. ScopeGuard Request
            $stmtScope = $this->db->prepare(
                'INSERT INTO scope_requests (project_id, requested_by, title, description, estimated_cost, estimated_days, status)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmtScope->execute([
                $projId1, $userId, 'Multi-currency checkout support',
                'Client requested automated currency conversion and EUR/GBP checkout options.',
                650.00, 4, 'pending'
            ]);

            $this->db->commit();
        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Reusable helper to run a single scalar query
     */
    private function queryValue(string $sql, array $params = []): mixed {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }
}

