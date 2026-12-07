<?php
// app/models/Task.php — Handles Task database operations and project progress syncing

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/PaginatedList.php';

class Task {
    use PaginatedList;

    public const PER_PAGE = 10;

    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Get aggregate statistics for tasks (total, to_do, in_progress, completed, overdue)
     */
    public function getStats(int $userId, string $role): array {
        $where = "1=1";
        $params = [];

        if ($role === 'freelancer') {
            $where = "(t.project_id IS NULL OR p.user_id = :u1 OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where = "(p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1) OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        }

        $sql = "SELECT 
                    COUNT(*) AS total_tasks,
                    SUM(CASE WHEN t.status = 'to_do' THEN 1 ELSE 0 END) AS todo_tasks,
                    SUM(CASE WHEN t.status = 'in_progress' THEN 1 ELSE 0 END) AS in_progress_tasks,
                    SUM(CASE WHEN t.status = 'completed' THEN 1 ELSE 0 END) AS completed_tasks,
                    SUM(CASE WHEN t.status != 'completed' AND t.due_date IS NOT NULL AND t.due_date < CURDATE() THEN 1 ELSE 0 END) AS overdue_tasks
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total'       => (int)($row['total_tasks'] ?? 0),
            'to_do'       => (int)($row['todo_tasks'] ?? 0),
            'in_progress' => (int)($row['in_progress_tasks'] ?? 0),
            'completed'   => (int)($row['completed_tasks'] ?? 0),
            'overdue'     => (int)($row['overdue_tasks'] ?? 0),
        ];
    }

    /**
     * Retrieve all tasks with search, status, priority, and project filters
     */
    public function getAll(
        int $userId,
        string $role,
        ?string $search = null,
        ?string $status = null,
        ?string $priority = null,
        ?int $projectId = null,
        int $page = 0
    ): array {
        $conditions = [];
        $params = [];

        if ($role === 'freelancer') {
            $conditions[] = "(t.project_id IS NULL OR p.user_id = :u1 OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $conditions[] = "(p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1) OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        }

        if (!empty($status) && in_array($status, ['to_do', 'in_progress', 'completed'], true)) {
            $conditions[] = "t.status = :status";
            $params[':status'] = $status;
        }

        if (!empty($priority) && in_array($priority, ['low', 'medium', 'high'], true)) {
            $conditions[] = "t.priority = :priority";
            $params[':priority'] = $priority;
        }

        if (!empty($projectId) && $projectId > 0) {
            $conditions[] = "t.project_id = :project_id";
            $params[':project_id'] = $projectId;
        }

        if (!empty($search)) {
            $conditions[] = "(t.title LIKE :s1 OR t.description LIKE :s2 OR p.title LIKE :s3)";
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $select = "
                    t.*,
                    p.title AS project_title,
                    p.status AS project_status,
                    u.name AS assignee_name,
                    u.email AS assignee_email,
                    c.name AS client_name,
                    c.company_name AS client_company";
        $from = "FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                LEFT JOIN clients c ON p.client_id = c.id
                LEFT JOIN users u ON t.assigned_to = u.id
                $whereClause";

        return $this->paginate($select, $from, "(t.status = 'completed') ASC, 
                         (t.due_date IS NULL) ASC, 
                         t.due_date ASC, 
                         t.id DESC", $params, $page);
    }

    /**
     * Find single task with full relational info and authorization check
     */
    public function findById(int $id, int $userId, string $role): ?array {
        $where = "t.id = :id";
        $params = [':id' => $id];

        if ($role === 'freelancer') {
            $where .= " AND (t.project_id IS NULL OR p.user_id = :u1 OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where .= " AND (p.client_id IN (SELECT id FROM clients WHERE client_user_id = :u1) OR t.assigned_to = :u2)";
            $params[':u1'] = $userId;
            $params[':u2'] = $userId;
        }

        $sql = "SELECT 
                    t.*,
                    p.id AS project_id,
                    p.title AS project_title,
                    p.status AS project_status,
                    u.name AS assignee_name,
                    u.email AS assignee_email,
                    u.role AS assignee_role,
                    c.id AS client_id,
                    c.name AS client_name,
                    c.company_name AS client_company
                FROM tasks t
                LEFT JOIN projects p ON t.project_id = p.id
                LEFT JOIN clients c ON p.client_id = c.id
                LEFT JOIN users u ON t.assigned_to = u.id
                WHERE $where
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $task = $stmt->fetch(PDO::FETCH_ASSOC);
        return $task ?: null;
    }

    /**
     * Create a new task and sync project progress if project is linked
     */
    public function create(array $data): int {
        $sql = "INSERT INTO tasks (
                    project_id, assigned_to, title, description,
                    priority, status, due_date, completed_at
                ) VALUES (
                    :project_id, :assigned_to, :title, :description,
                    :priority, :status, :due_date, :completed_at
                )";

        $completedAt = ($data['status'] ?? 'to_do') === 'completed' ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':project_id'   => !empty($data['project_id']) ? (int)$data['project_id'] : null,
            ':assigned_to'  => !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
            ':title'        => $data['title'],
            ':description'  => !empty($data['description']) ? $data['description'] : null,
            ':priority'     => $data['priority'] ?? 'medium',
            ':status'       => $data['status'] ?? 'to_do',
            ':due_date'     => !empty($data['due_date']) ? $data['due_date'] : null,
            ':completed_at' => $completedAt,
        ]);

        $taskId = (int)$this->db->lastInsertId();

        if (!empty($data['project_id'])) {
            $this->updateProjectProgress((int)$data['project_id']);
        }

        return $taskId;
    }

    /**
     * Update task and recalculate project progress
     */
    public function update(int $id, int $userId, string $role, array $data): bool {
        $task = $this->findById($id, $userId, $role);
        if (!$task) {
            return false;
        }

        $oldProjectId = !empty($task['project_id']) ? (int)$task['project_id'] : null;
        $newProjectId = !empty($data['project_id']) ? (int)$data['project_id'] : null;

        $newStatus = $data['status'] ?? $task['status'];
        $completedAt = $task['completed_at'];

        if ($newStatus === 'completed' && $task['status'] !== 'completed') {
            $completedAt = date('Y-m-d H:i:s');
        } elseif ($newStatus !== 'completed') {
            $completedAt = null;
        }

        $sql = "UPDATE tasks SET 
                    project_id   = :project_id,
                    assigned_to  = :assigned_to,
                    title        = :title,
                    description  = :description,
                    priority     = :priority,
                    status       = :status,
                    due_date     = :due_date,
                    completed_at = :completed_at
                WHERE id = :id";

        $stmt = $this->db->prepare($sql);
        $success = $stmt->execute([
            ':id'           => $id,
            ':project_id'   => $newProjectId,
            ':assigned_to'  => !empty($data['assigned_to']) ? (int)$data['assigned_to'] : null,
            ':title'        => $data['title'],
            ':description'  => $data['description'] ?: null,
            ':priority'     => $data['priority'] ?? 'medium',
            ':status'       => $newStatus,
            ':due_date'     => !empty($data['due_date']) ? $data['due_date'] : null,
            ':completed_at' => $completedAt,
        ]);

        if ($success) {
            if ($oldProjectId) $this->updateProjectProgress($oldProjectId);
            if ($newProjectId && $newProjectId !== $oldProjectId) $this->updateProjectProgress($newProjectId);
        }

        return $success;
    }

    /**
     * Toggle or set status (e.g. from checkbox or kanban column move)
     */
    public function toggleStatus(int $id, int $userId, string $role, ?string $targetStatus = null): ?string {
        $task = $this->findById($id, $userId, $role);
        if (!$task) {
            return null;
        }

        if ($targetStatus !== null && in_array($targetStatus, ['to_do', 'in_progress', 'completed'], true)) {
            $nextStatus = $targetStatus;
        } else {
            // Cycle: to_do -> in_progress -> completed -> to_do
            $nextStatus = match ($task['status']) {
                'to_do'       => 'in_progress',
                'in_progress' => 'completed',
                'completed'   => 'to_do',
                default       => 'to_do',
            };
        }

        $completedAt = ($nextStatus === 'completed') ? date('Y-m-d H:i:s') : null;

        $stmt = $this->db->prepare("UPDATE tasks SET status = :status, completed_at = :completed_at WHERE id = :id");
        $stmt->execute([
            ':status'       => $nextStatus,
            ':completed_at' => $completedAt,
            ':id'           => $id,
        ]);

        if (!empty($task['project_id'])) {
            $this->updateProjectProgress((int)$task['project_id']);
        }

        return $nextStatus;
    }

    /**
     * Delete task and recalculate project progress
     */
    public function delete(int $id, int $userId, string $role): bool {
        $task = $this->findById($id, $userId, $role);
        if (!$task) {
            return false;
        }

        $projectId = !empty($task['project_id']) ? (int)$task['project_id'] : null;

        $stmt = $this->db->prepare("DELETE FROM tasks WHERE id = :id");
        $deleted = $stmt->execute([':id' => $id]);

        if ($deleted && $projectId) {
            $this->updateProjectProgress($projectId);
        }

        return $deleted;
    }

    /**
     * Automatically update parent project progress percentage (completed_tasks / total_tasks * 100)
     */
    public function updateProjectProgress(?int $projectId): void {
        if (!$projectId || $projectId <= 0) {
            return;
        }

        $stmt = $this->db->prepare("SELECT 
                                        COUNT(*) AS total,
                                        SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS completed
                                    FROM tasks 
                                    WHERE project_id = :project_id");
        $stmt->execute([':project_id' => $projectId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $total     = (int)($row['total'] ?? 0);
        $completed = (int)($row['completed'] ?? 0);

        $progress = ($total > 0) ? round(($completed / $total) * 100, 2) : 0.00;

        $updateStmt = $this->db->prepare("UPDATE projects SET progress = :progress WHERE id = :id");
        $updateStmt->execute([
            ':progress' => $progress,
            ':id'       => $projectId,
        ]);
    }

    /**
     * List user projects available for task assignment
     */
    public function getUserProjects(int $userId, string $role): array {
        $where = "1=1";
        $params = [];

        if ($role === 'freelancer') {
            $where = "p.user_id = :user_id";
            $params[':user_id'] = $userId;
        } elseif ($role === 'client' || $role === 'customer') {
            $where = "p.client_id IN (SELECT id FROM clients WHERE client_user_id = :user_id)";
            $params[':user_id'] = $userId;
        }

        $sql = "SELECT p.id, p.title, p.status, c.name AS client_name 
                FROM projects p 
                LEFT JOIN clients c ON p.client_id = c.id
                WHERE $where 
                ORDER BY p.title ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * List users who can be assigned to tasks
     */
    public function getAssignableUsers(): array {
        $stmt = $this->db->query("SELECT id, name, email, role FROM users WHERE status = 'active' ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
