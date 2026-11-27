<?php
// app/models/Milestone.php — Handles Milestone database operations and project milestone tracking

require_once __DIR__ . '/../config/Database.php';

class Milestone {
    private PDO $db;

    public const STATUSES = [
        'pending'     => 'Pending',
        'in_progress' => 'In Progress',
        'completed'   => 'Completed',
        'overdue'     => 'Overdue',
    ];

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Get aggregate statistics for milestones scoped to user/role
     */
    public function getStats(int $userId, string $role, ?int $projectId = null): array {
        $where = "1=1";
        $params = [];

        if ($role === 'freelancer') {
            $where = "p.user_id = :u1";
            $params[':u1'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where = "p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1)";
            $params[':u1'] = $userId;
        }

        if ($projectId !== null && $projectId > 0) {
            $where .= " AND m.project_id = :project_id";
            $params[':project_id'] = $projectId;
        }

        $sql = "SELECT 
                    COUNT(*) AS total_milestones,
                    SUM(CASE WHEN m.status = 'pending' THEN 1 ELSE 0 END) AS pending_milestones,
                    SUM(CASE WHEN m.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_milestones,
                    SUM(CASE WHEN m.status = 'completed' THEN 1 ELSE 0 END) AS completed_milestones,
                    SUM(CASE WHEN (m.status = 'overdue' OR (m.status != 'completed' AND m.target_date IS NOT NULL AND m.target_date < CURDATE())) THEN 1 ELSE 0 END) AS overdue_milestones,
                    SUM(CASE WHEN m.status != 'completed' AND m.target_date IS NOT NULL AND m.target_date >= CURDATE() AND m.target_date <= DATE_ADD(CURDATE(), INTERVAL 7 DAY) THEN 1 ELSE 0 END) AS due_soon_milestones
                FROM milestones m
                JOIN projects p ON p.id = m.project_id
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $total     = (int)($row['total_milestones'] ?? 0);
        $completed = (int)($row['completed_milestones'] ?? 0);
        $rate      = $total > 0 ? round(($completed / $total) * 100, 1) : 0.0;

        return [
            'total'           => $total,
            'pending'         => (int)($row['pending_milestones'] ?? 0),
            'in_progress'     => (int)($row['in_progress_milestones'] ?? 0),
            'completed'       => $completed,
            'overdue'         => (int)($row['overdue_milestones'] ?? 0),
            'due_soon'        => (int)($row['due_soon_milestones'] ?? 0),
            'completion_rate' => $rate,
        ];
    }

    /**
     * Retrieve all milestones with project info, client info, and filters
     */
    public function getAll(
        int $userId,
        string $role,
        ?string $search = null,
        ?string $status = null,
        ?int $projectId = null,
        string $sort = 'target_date',
        string $direction = 'ASC'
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

        if (!empty($projectId) && $projectId > 0) {
            $conditions[] = "m.project_id = :project_id";
            $params[':project_id'] = $projectId;
        }

        if (!empty($status)) {
            if ($status === 'overdue') {
                $conditions[] = "(m.status = 'overdue' OR (m.status != 'completed' AND m.target_date IS NOT NULL AND m.target_date < CURDATE()))";
            } elseif (array_key_exists($status, self::STATUSES)) {
                $conditions[] = "m.status = :status";
                $params[':status'] = $status;
            }
        }

        if (!empty($search)) {
            $conditions[] = "(m.title LIKE :s1 OR m.description LIKE :s2 OR p.title LIKE :s3 OR c.name LIKE :s4)";
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
            $params[':s4'] = $term;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Allowed sort columns
        $allowedSorts = [
            'target_date' => 'm.target_date',
            'created_at'  => 'm.created_at',
            'title'       => 'm.title',
            'status'      => 'm.status',
            'project'     => 'p.title',
        ];
        $sortColumn = $allowedSorts[$sort] ?? 'm.target_date';
        $dir = strtoupper($direction) === 'DESC' ? 'DESC' : 'ASC';

        // Order target_date NULLs last when sorting ASC
        $nullHandling = ($sortColumn === 'm.target_date' && $dir === 'ASC') ? "CASE WHEN m.target_date IS NULL THEN 1 ELSE 0 END, " : "";

        $sql = "SELECT 
                    m.*,
                    p.title AS project_title,
                    p.status AS project_status,
                    p.progress AS project_progress,
                    c.id AS client_id,
                    c.name AS client_name,
                    c.company_name AS client_company,
                    u.name AS owner_name
                FROM milestones m
                JOIN projects p ON p.id = m.project_id
                JOIN clients c ON c.id = p.client_id
                JOIN users u ON u.id = p.user_id
                $whereClause
                ORDER BY $nullHandling $sortColumn $dir, m.id ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Retrieve single milestone by ID with full project & client relation
     */
    public function findById(int $id, int $userId, string $role): ?array {
        $where = "m.id = :id";
        $params = [':id' => $id];

        if ($role === 'freelancer') {
            $where .= " AND p.user_id = :u1";
            $params[':u1'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where .= " AND p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1)";
            $params[':u1'] = $userId;
        }

        $sql = "SELECT 
                    m.*,
                    p.title AS project_title,
                    p.status AS project_status,
                    p.progress AS project_progress,
                    p.budget AS project_budget,
                    p.deadline AS project_deadline,
                    c.id AS client_id,
                    c.name AS client_name,
                    c.company_name AS client_company,
                    c.email AS client_email,
                    u.name AS owner_name,
                    u.email AS owner_email
                FROM milestones m
                JOIN projects p ON p.id = m.project_id
                JOIN clients c ON c.id = p.client_id
                JOIN users u ON u.id = p.user_id
                WHERE $where
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $milestone = $stmt->fetch(PDO::FETCH_ASSOC);

        return $milestone ?: null;
    }

    /**
     * Create a new milestone
     */
    public function create(array $data): int {
        $completedAt = ($data['status'] ?? 'pending') === 'completed' ? date('Y-m-d H:i:s') : null;

        $sql = "INSERT INTO milestones (
                    project_id,
                    title,
                    description,
                    target_date,
                    status,
                    completed_at,
                    created_at,
                    updated_at
                ) VALUES (
                    :project_id,
                    :title,
                    :description,
                    :target_date,
                    :status,
                    :completed_at,
                    NOW(),
                    NOW()
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':project_id'   => (int)$data['project_id'],
            ':title'        => trim($data['title']),
            ':description'  => !empty($data['description']) ? trim($data['description']) : null,
            ':target_date'  => !empty($data['target_date']) ? $data['target_date'] : null,
            ':status'       => !empty($data['status']) ? trim($data['status']) : 'pending',
            ':completed_at' => $completedAt,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update an existing milestone
     */
    public function update(int $id, array $data, int $userId, string $role): bool {
        $milestone = $this->findById($id, $userId, $role);
        if (!$milestone) {
            return false;
        }

        $newStatus = !empty($data['status']) ? trim($data['status']) : 'pending';
        $completedAt = ($newStatus === 'completed') ? ($milestone['completed_at'] ?: date('Y-m-d H:i:s')) : null;

        $sql = "UPDATE milestones SET 
                    project_id   = :project_id,
                    title        = :title,
                    description  = :description,
                    target_date  = :target_date,
                    status       = :status,
                    completed_at = :completed_at,
                    updated_at   = NOW()
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            ':id'           => $id,
            ':project_id'   => (int)$data['project_id'],
            ':title'        => trim($data['title']),
            ':description'  => !empty($data['description']) ? trim($data['description']) : null,
            ':target_date'  => !empty($data['target_date']) ? $data['target_date'] : null,
            ':status'       => $newStatus,
            ':completed_at' => $completedAt,
        ]);
    }

    /**
     * Toggle or cycle milestone status:
     * pending -> in_progress -> completed -> pending
     */
    public function toggleStatus(int $id, int $userId, string $role, ?string $targetStatus = null): ?string {
        $milestone = $this->findById($id, $userId, $role);
        if (!$milestone) {
            return null;
        }

        if ($targetStatus !== null && array_key_exists($targetStatus, self::STATUSES)) {
            $nextStatus = $targetStatus;
        } else {
            $nextStatus = match ($milestone['status']) {
                'pending'     => 'in_progress',
                'in_progress' => 'completed',
                'completed'   => 'pending',
                'overdue'     => 'completed',
                default       => 'pending',
            };
        }

        $completedAt = ($nextStatus === 'completed') ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare("UPDATE milestones SET status = :status, completed_at = :completed_at, updated_at = NOW() WHERE id = :id");
        $stmt->execute([
            ':status'       => $nextStatus,
            ':completed_at' => $completedAt,
            ':id'           => $id,
        ]);

        return $nextStatus;
    }

    /**
     * Delete milestone
     */
    public function delete(int $id, int $userId, string $role): bool {
        $milestone = $this->findById($id, $userId, $role);
        if (!$milestone) {
            return false;
        }

        $stmt = $this->db->prepare("DELETE FROM milestones WHERE id = :id");
        return $stmt->execute([':id' => $id]);
    }

    /**
     * Get user projects for the project selector dropdown
     */
    public function getUserProjects(int $userId, string $role): array {
        $where = $role === 'admin' ? "1=1" : "p.user_id = :u1";
        $params = $role === 'admin' ? [] : [':u1' => $userId];

        $sql = "SELECT p.id, p.title, p.status, c.name AS client_name 
                FROM projects p 
                JOIN clients c ON c.id = p.client_id
                WHERE $where 
                ORDER BY p.title ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
