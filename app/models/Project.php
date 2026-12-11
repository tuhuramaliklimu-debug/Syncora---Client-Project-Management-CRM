<?php
// app/models/Project.php — Handles project database operations and lifecycle management

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/PaginatedList.php';

class Project {
    use PaginatedList;

    public const PER_PAGE = 10;

    private PDO $db;

    public const STATUSES = [
        'planning'    => 'Planning',
        'in_progress' => 'In Progress',
        'review'      => 'In Review',
        'completed'   => 'Completed',
    ];

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Get aggregate statistics for projects scoped to user/role
     */
    public function getStats(int $userId, string $role): array {
        $where = "1=1";
        $params = [];

        if ($role === 'freelancer') {
            $where = "p.user_id = :u1";
            $params[':u1'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where = "p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1)";
            $params[':u1'] = $userId;
        }

        $sql = "SELECT 
                    COUNT(*) AS total_projects,
                    SUM(CASE WHEN p.status = 'planning' THEN 1 ELSE 0 END) AS planning_projects,
                    SUM(CASE WHEN p.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_projects,
                    SUM(CASE WHEN p.status = 'review' THEN 1 ELSE 0 END) AS review_projects,
                    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) AS completed_projects,
                    SUM(CASE WHEN p.status != 'completed' AND p.deadline IS NOT NULL AND p.deadline < CURDATE() THEN 1 ELSE 0 END) AS overdue_projects,
                    SUM(CASE WHEN p.status != 'completed' AND p.deadline IS NOT NULL AND p.deadline >= CURDATE() AND p.deadline <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS due_soon_projects,
                    COALESCE(SUM(p.budget), 0) AS total_budget,
                    COALESCE(SUM(CASE WHEN p.status != 'completed' THEN p.budget ELSE 0 END), 0) AS active_budget,
                    COALESCE(SUM(CASE WHEN p.status = 'completed' THEN p.budget ELSE 0 END), 0) AS completed_budget,
                    COALESCE(AVG(p.progress), 0) AS avg_progress
                FROM projects p
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        // Tasks aggregate across these projects
        $whereTasks = "1=1";
        $paramsTasks = [];
        if ($role === 'freelancer') {
            $whereTasks = "p.user_id = :u2";
            $paramsTasks[':u2'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $whereTasks = "p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u2)";
            $paramsTasks[':u2'] = $userId;
        }

        $sqlTasks = "SELECT 
                        COUNT(t.id) AS total_tasks,
                        SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks
                    FROM tasks t
                    JOIN projects p ON t.project_id = p.id
                    WHERE $whereTasks";
        $stmtTasks = $this->db->prepare($sqlTasks);
        $stmtTasks->execute($paramsTasks);
        $taskRow = $stmtTasks->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalProjects = (int)($row['total_projects'] ?? 0);
        $completedProjects = (int)($row['completed_projects'] ?? 0);
        $activeProjects = $totalProjects - $completedProjects;
        $overdue = (int)($row['overdue_projects'] ?? 0);
        $dueSoon = (int)($row['due_soon_projects'] ?? 0);

        // Schedule health evaluation
        if ($overdue > 0) {
            $healthStatus = 'At Risk';
            $healthClass = 'health-danger';
        } elseif ($dueSoon > 0) {
            $healthStatus = 'Needs Attention';
            $healthClass = 'health-warning';
        } else {
            $healthStatus = 'Healthy / On Track';
            $healthClass = 'health-good';
        }

        return [
            'total'            => $totalProjects,
            'active'           => $activeProjects,
            'planning'         => (int)($row['planning_projects'] ?? 0),
            'in_progress'      => (int)($row['in_progress_projects'] ?? 0),
            'review'           => (int)($row['review_projects'] ?? 0),
            'completed'        => $completedProjects,
            'overdue'          => $overdue,
            'due_soon'         => $dueSoon,
            'total_budget'     => (float)($row['total_budget'] ?? 0),
            'active_budget'    => (float)($row['active_budget'] ?? 0),
            'completed_budget' => (float)($row['completed_budget'] ?? 0),
            'avg_progress'     => round((float)($row['avg_progress'] ?? 0), 1),
            'total_tasks'      => (int)($taskRow['total_tasks'] ?? 0),
            'completed_tasks'  => (int)($taskRow['completed_tasks'] ?? 0),
            'health_status'    => $healthStatus,
            'health_class'     => $healthClass,
        ];
    }

    /**
     * Retrieve all projects with search, status, and client filters
     */
    public function getAll(
        int $userId,
        string $role,
        ?string $search = null,
        ?string $status = null,
        ?int $clientId = null,
        string $sort = 'created_at',
        string $direction = 'DESC',
        int $page = 0
    ): array {
        $conditions = [];
        $params = [];

        if ($role === 'freelancer') {
            $conditions[] = "p.user_id = :u1";
            $params[':u1'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $conditions[] = "p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1)";
            $params[':u1'] = $userId;
        }

        if (!empty($status) && array_key_exists($status, self::STATUSES)) {
            $conditions[] = "p.status = :status";
            $params[':status'] = $status;
        }

        if (!empty($clientId) && $clientId > 0) {
            $conditions[] = "p.client_id = :client_id";
            $params[':client_id'] = $clientId;
        }

        if (!empty($search)) {
            $conditions[] = "(p.title LIKE :s1 OR p.description LIKE :s2 OR c.name LIKE :s3 OR c.company_name LIKE :s4)";
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Allowed sorts
        $allowedSorts = [
            'created_at' => 'p.created_at',
            'deadline'   => 'p.deadline',
            'budget'     => 'p.budget',
            'progress'   => 'p.progress',
            'title'      => 'p.title',
            'status'     => 'p.status',
        ];
        $sortColumn = $allowedSorts[$sort] ?? 'p.created_at';
        $dir = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $select = "
                    p.*,
                    c.name AS client_name,
                    c.company_name AS client_company,
                    u.name AS owner_name,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'completed') AS completed_tasks,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id) AS total_milestones,
                    COALESCE((SELECT SUM(i.total_amount) FROM invoices i WHERE i.project_id = p.id), 0) AS total_invoiced,
                    COALESCE((SELECT SUM(i.paid_amount) FROM invoices i WHERE i.project_id = p.id), 0) AS total_paid";
        $from = "FROM projects p
                JOIN clients c ON c.id = p.client_id
                JOIN users u ON u.id = p.user_id
                $whereClause";

        return $this->paginate($select, $from, "$sortColumn $dir, p.id $dir", $params, $page);
    }

    /**
     * Retrieve single project by ID with full relations
     */
    public function findById(int $id, int $userId, string $role): ?array {
        $where = "p.id = :id";
        $params = [':id' => $id];

        if ($role === 'freelancer') {
            $where .= " AND p.user_id = :u1";
            $params[':u1'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where .= " AND p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1)";
            $params[':u1'] = $userId;
        }

        $sql = "SELECT 
                    p.*,
                    c.name AS client_name,
                    c.company_name AS client_company,
                    c.email AS client_email,
                    c.phone AS client_phone,
                    u.name AS owner_name,
                    u.email AS owner_email,
                    cust.name AS customer_contact_name,
                    cust.email AS customer_contact_email,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'completed') AS completed_tasks,
                    (SELECT COUNT(*) FROM milestones m WHERE m.project_id = p.id) AS total_milestones,
                    COALESCE((SELECT SUM(i.total_amount) FROM invoices i WHERE i.project_id = p.id), 0) AS total_invoiced,
                    COALESCE((SELECT SUM(i.paid_amount) FROM invoices i WHERE i.project_id = p.id), 0) AS total_paid
                FROM projects p
                JOIN clients c ON c.id = p.client_id
                JOIN users u ON u.id = p.user_id
                LEFT JOIN customers cust ON cust.id = p.customer_id
                WHERE $where
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $project = $stmt->fetch(PDO::FETCH_ASSOC);

        return $project ?: null;
    }

    /**
     * Create a new project
     */
    public function create(array $data): int {
        $sql = "INSERT INTO projects (
                    user_id,
                    client_id,
                    customer_id,
                    title,
                    description,
                    budget,
                    start_date,
                    deadline,
                    status,
                    progress,
                    created_at,
                    updated_at
                ) VALUES (
                    :user_id,
                    :client_id,
                    :customer_id,
                    :title,
                    :description,
                    :budget,
                    :start_date,
                    :deadline,
                    :status,
                    :progress,
                    NOW(),
                    NOW()
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'     => (int)$data['user_id'],
            ':client_id'   => (int)$data['client_id'],
            ':customer_id' => !empty($data['customer_id']) ? (int)$data['customer_id'] : null,
            ':title'       => trim($data['title']),
            ':description' => !empty($data['description']) ? trim($data['description']) : null,
            ':budget'      => isset($data['budget']) ? (float)$data['budget'] : 0.00,
            ':start_date'  => !empty($data['start_date']) ? $data['start_date'] : null,
            ':deadline'    => !empty($data['deadline']) ? $data['deadline'] : null,
            ':status'      => !empty($data['status']) ? trim($data['status']) : 'planning',
            ':progress'    => isset($data['progress']) ? (float)$data['progress'] : 0.00,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update an existing project
     */
    public function update(int $id, array $data, int $userId, string $role): bool {
        $where = $role === 'admin' ? "id = :id" : "id = :id AND user_id = :u1";
        $params = [
            ':id'          => $id,
            ':client_id'   => (int)$data['client_id'],
            ':customer_id' => !empty($data['customer_id']) ? (int)$data['customer_id'] : null,
            ':title'       => trim($data['title']),
            ':description' => !empty($data['description']) ? trim($data['description']) : null,
            ':budget'      => isset($data['budget']) ? (float)$data['budget'] : 0.00,
            ':start_date'  => !empty($data['start_date']) ? $data['start_date'] : null,
            ':deadline'    => !empty($data['deadline']) ? $data['deadline'] : null,
            ':status'      => !empty($data['status']) ? trim($data['status']) : 'planning',
            ':progress'    => isset($data['progress']) ? (float)$data['progress'] : 0.00,
        ];

        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "UPDATE projects SET 
                    client_id = :client_id,
                    customer_id = :customer_id,
                    title = :title,
                    description = :description,
                    budget = :budget,
                    start_date = :start_date,
                    deadline = :deadline,
                    status = :status,
                    progress = :progress,
                    updated_at = NOW()
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Quick status update for a project
     */
    public function updateStatus(int $id, string $status, int $userId, string $role): bool {
        if (!array_key_exists($status, self::STATUSES)) {
            return false;
        }

        $where = $role === 'admin' ? "id = :id" : "id = :id AND user_id = :u1";
        $params = [
            ':id'     => $id,
            ':status' => $status,
        ];
        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        // If marked completed, auto set progress to 100%
        $progressSql = ($status === 'completed') ? ", progress = 100.00" : "";

        $sql = "UPDATE projects SET status = :status $progressSql, updated_at = NOW() WHERE $where";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a project
     */
    public function delete(int $id, int $userId, string $role): bool {
        $where = $role === 'admin' ? "id = :id" : "id = :id AND user_id = :u1";
        $params = [':id' => $id];
        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "DELETE FROM projects WHERE $where";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Recalculate progress based on completed tasks
     */
    public function recalculateProgress(int $projectId): float {
        $sql = "SELECT 
                    COUNT(*) AS total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
                FROM tasks
                WHERE project_id = :project_id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':project_id' => $projectId]);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC);

        $total = (int)($counts['total'] ?? 0);
        $completed = (int)($counts['completed'] ?? 0);

        $progress = ($total > 0) ? round(($completed / $total) * 100, 2) : 0.00;

        $updateSql = "UPDATE projects SET progress = :progress, updated_at = NOW() WHERE id = :id";
        $updateStmt = $this->db->prepare($updateSql);
        $updateStmt->execute([
            ':progress' => $progress,
            ':id'       => $projectId,
        ]);

        return $progress;
    }

    /**
     * Get tasks belonging to a project
     */
    public function getProjectTasks(int $projectId): array {
        $sql = "SELECT 
                    t.*,
                    u.name AS assignee_name,
                    u.avatar AS assignee_avatar
                FROM tasks t
                LEFT JOIN users u ON u.id = t.assigned_to
                WHERE t.project_id = :project_id
                ORDER BY 
                    CASE WHEN t.status = 'completed' THEN 2 ELSE 1 END,
                    CASE WHEN t.due_date IS NOT NULL AND t.due_date < CURDATE() AND t.status != 'completed' THEN 1 ELSE 2 END,
                    t.due_date ASC,
                    t.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':project_id' => $projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get milestones for a project
     */
    public function getProjectMilestones(int $projectId): array {
        $sql = "SELECT * FROM milestones WHERE project_id = :project_id ORDER BY target_date ASC, created_at ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':project_id' => $projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get invoices for a project
     */
    public function getProjectInvoices(int $projectId): array {
        $sql = "SELECT * FROM invoices WHERE project_id = :project_id ORDER BY issue_date DESC, created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':project_id' => $projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get clients available for project assignment
     */
    public function getUserClients(int $userId, string $role): array {
        $where = $role === 'admin' ? "1=1" : "user_id = :u1";
        $params = $role === 'admin' ? [] : [':u1' => $userId];

        $sql = "SELECT id, name, company_name, email FROM clients WHERE $where ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get contacts under a client organization
     */
    public function getClientCustomers(int $clientId): array {
        $sql = "SELECT id, name, email, company FROM customers WHERE client_id = :client_id ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public const HEALTH = [
        'on_track' => 'On track',
        'at_risk'  => 'At risk',
        'delayed'  => 'Delayed',
    ];

    /**
     * Tell the client's portal login that a project was shared with them.
     * Does nothing when the client has no linked login yet.
     */
    public function notifyClientAdded(int $projectId, int $clientId, string $title): void {
        require_once __DIR__ . '/Notification.php';
        $stmt = $this->db->prepare("SELECT client_user_id FROM clients WHERE id = :cid");
        $stmt->execute([':cid' => $clientId]);
        $clientUserId = (int)$stmt->fetchColumn();
        if ($clientUserId > 0) {
            (new Notification())->create($clientUserId, 'project_added', 'New project: ' . $title,
                'You have been added to this project. You can now follow its progress, tasks, milestones and files.',
                'projects/view?id=' . $projectId, 'project', $projectId);
        }
    }

    /**
     * Post a progress update: log it, set the project's progress to the new %,
     * and notify the client's portal account. Caller must have checked access.
     */
    public function addUpdate(array $project, int $userId, float $progress, string $health, string $summary, ?string $pending): int {
        require_once __DIR__ . '/Notification.php';

        $this->db->beginTransaction();
        try {
            $this->db->prepare(
                "INSERT INTO project_updates (project_id, user_id, progress, health, summary, pending)
                 VALUES (:pid, :uid, :progress, :health, :summary, :pending)"
            )->execute([
                ':pid' => $project['id'], ':uid' => $userId, ':progress' => $progress,
                ':health' => $health, ':summary' => $summary, ':pending' => $pending,
            ]);
            $updateId = (int)$this->db->lastInsertId();

            $this->db->prepare("UPDATE projects SET progress = :progress, updated_at = NOW() WHERE id = :id")
                ->execute([':progress' => $progress, ':id' => $project['id']]);

            $stmt = $this->db->prepare("SELECT client_user_id FROM clients WHERE id = :cid");
            $stmt->execute([':cid' => $project['client_id']]);
            $clientUserId = (int)$stmt->fetchColumn();
            if ($clientUserId > 0) {
                (new Notification())->create($clientUserId, 'project_update',
                    'Progress update: ' . $project['title'],
                    sprintf('%s%% done · %s. %s', (string)round($progress, 2),
                        self::HEALTH[$health], $summary),
                    'projects/view?id=' . $project['id'] . '#updates', 'project', (int)$project['id']);
            }

            $this->db->commit();
            return $updateId;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Progress updates for a project, newest first.
     */
    public function getUpdates(int $projectId): array {
        $stmt = $this->db->prepare(
            "SELECT pu.*, u.name AS author_name
             FROM project_updates pu
             JOIN users u ON u.id = pu.user_id
             WHERE pu.project_id = :pid
             ORDER BY pu.created_at DESC, pu.id DESC"
        );
        $stmt->execute([':pid' => $projectId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
