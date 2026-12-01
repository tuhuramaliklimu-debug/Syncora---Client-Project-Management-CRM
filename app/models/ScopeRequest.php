<?php
// app/models/ScopeRequest.php — ScopeGuard change requests, estimates, client decisions and history

require_once __DIR__ . '/../config/Database.php';

class ScopeRequest {
    private PDO $db;

    public const STATUSES = [
        'pending'   => 'Pending Review',
        'estimated' => 'Awaiting Decision',
        'approved'  => 'Approved',
        'rejected'  => 'Rejected',
    ];

    public const CURRENCY = '৳';

    public const PER_PAGE = 10;

    public function __construct() {
        $this->db = Database::connect();
    }

    // ── Role helpers ──────────────────────────────────────────────────────────

    public static function isClientRole(string $role): bool {
        return $role === 'client' || $role === 'customer';
    }

    public static function formatMoney(float $amount): string {
        return self::CURRENCY . number_format($amount, 2);
    }

    /**
     * Project budget and deadline after an estimate is approved. Extra days are
     * added to the current deadline, or to today when the project has none.
     */
    public static function projectedChanges(float $budget, ?string $deadline, float $cost, int $days): array {
        $newDeadline = $deadline;
        if ($days > 0) {
            $base        = $deadline ?: date('Y-m-d');
            $newDeadline = date('Y-m-d', strtotime("$base +$days days"));
        }
        return ['budget' => $budget + $cost, 'deadline' => $newDeadline];
    }

    /**
     * SQL condition (and params) restricting rows to projects the user may see.
     * Expects the projects table to be aliased as `p`.
     */
    private function scopeCondition(int $userId, string $role): array {
        if ($role === 'admin') {
            return ['1=1', []];
        }
        if (self::isClientRole($role)) {
            return ['p.client_id IN (SELECT id FROM clients WHERE client_user_id = :scope_uid)', [':scope_uid' => $userId]];
        }
        return ['p.user_id = :scope_uid', [':scope_uid' => $userId]];
    }

    // ── Queries ───────────────────────────────────────────────────────────────

    public function getStats(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);

        $sql = "SELECT
                    COUNT(*) AS total,
                    SUM(sr.status = 'pending')   AS pending,
                    SUM(sr.status = 'estimated') AS estimated,
                    SUM(sr.status = 'approved')  AS approved,
                    SUM(sr.status = 'rejected')  AS rejected,
                    COALESCE(SUM(CASE WHEN sr.status = 'approved' THEN sr.estimated_cost END), 0) AS approved_cost,
                    COALESCE(SUM(CASE WHEN sr.status = 'approved' THEN sr.estimated_days END), 0) AS approved_days
                FROM scope_requests sr
                JOIN projects p ON p.id = sr.project_id
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch() ?: [];

        return [
            'total'         => (int)($row['total'] ?? 0),
            'pending'       => (int)($row['pending'] ?? 0),
            'estimated'     => (int)($row['estimated'] ?? 0),
            'approved'      => (int)($row['approved'] ?? 0),
            'rejected'      => (int)($row['rejected'] ?? 0),
            'approved_cost' => (float)($row['approved_cost'] ?? 0),
            'approved_days' => (int)($row['approved_days'] ?? 0),
        ];
    }

    /**
     * Paginated, filtered listing. Returns ['rows' => [...], 'total' => int].
     */
    public function getAll(
        int $userId,
        string $role,
        ?string $search = null,
        ?string $status = null,
        ?int $projectId = null,
        int $page = 1
    ): array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $conditions = [$scopeWhere];

        if ($status !== null && array_key_exists($status, self::STATUSES)) {
            $conditions[] = 'sr.status = :status';
            $params[':status'] = $status;
        }

        if ($projectId !== null && $projectId > 0) {
            $conditions[] = 'sr.project_id = :project_id';
            $params[':project_id'] = $projectId;
        }

        if ($search !== null && $search !== '') {
            $conditions[] = '(sr.title LIKE :s1 OR sr.description LIKE :s2 OR p.title LIKE :s3)';
            $term = '%' . $search . '%';
            $params[':s1'] = $term;
            $params[':s2'] = $term;
            $params[':s3'] = $term;
        }

        $where = implode(' AND ', $conditions);
        $from  = "FROM scope_requests sr
                  JOIN projects p ON p.id = sr.project_id
                  JOIN clients c  ON c.id = p.client_id
                  JOIN users rq   ON rq.id = sr.requested_by
                  WHERE $where";

        $countStmt = $this->db->prepare("SELECT COUNT(*) $from");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $page   = max(1, $page);
        $offset = ($page - 1) * self::PER_PAGE;

        // Requests needing action first, then newest
        $sql = "SELECT
                    sr.*,
                    p.title AS project_title,
                    c.name  AS client_name,
                    rq.name AS requester_name
                $from
                ORDER BY FIELD(sr.status, 'pending', 'estimated', 'approved', 'rejected'), sr.created_at DESC, sr.id DESC
                LIMIT " . self::PER_PAGE . " OFFSET $offset";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id, int $userId, string $role): ?array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $params[':id'] = $id;

        $sql = "SELECT
                    sr.*,
                    p.title     AS project_title,
                    p.status    AS project_status,
                    p.budget    AS project_budget,
                    p.deadline  AS project_deadline,
                    p.user_id   AS freelancer_id,
                    c.name      AS client_name,
                    c.company_name AS client_company,
                    rq.name     AS requester_name,
                    fl.name     AS freelancer_name
                FROM scope_requests sr
                JOIN projects p ON p.id = sr.project_id
                JOIN clients c  ON c.id = p.client_id
                JOIN users rq   ON rq.id = sr.requested_by
                JOIN users fl   ON fl.id = p.user_id
                WHERE sr.id = :id AND $scopeWhere
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public function getHistory(int $requestId): array {
        $stmt = $this->db->prepare(
            "SELECT h.*, u.name AS user_name, u.role AS user_role
             FROM scope_request_history h
             JOIN users u ON u.id = h.user_id
             WHERE h.scope_request_id = :id
             ORDER BY h.created_at ASC, h.id ASC"
        );
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll();
    }

    /**
     * Projects visible to the user (for filters), or — for clients — the
     * active projects they may raise a change request against.
     */
    public function getProjectOptions(int $userId, string $role, bool $openOnly = false): array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        if ($openOnly) {
            $where .= " AND p.status != 'completed'";
        }

        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, c.name AS client_name
             FROM projects p
             JOIN clients c ON c.id = p.client_id
             WHERE $where
             ORDER BY p.title ASC"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    // ── Workflow ──────────────────────────────────────────────────────────────

    /**
     * Step 1 — client submits a change request.
     */
    public function create(int $projectId, int $clientUserId, string $title, string $description): int {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "INSERT INTO scope_requests (project_id, requested_by, title, description, status)
                 VALUES (:project_id, :requested_by, :title, :description, 'pending')"
            );
            $stmt->execute([
                ':project_id'   => $projectId,
                ':requested_by' => $clientUserId,
                ':title'        => $title,
                ':description'  => $description,
            ]);
            $id = (int)$this->db->lastInsertId();

            $this->logHistory($id, $clientUserId, 'submitted', null);

            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Client edits their request while it is still awaiting review.
     */
    public function updateRequest(int $id, int $userId, string $title, string $description): bool {
        $stmt = $this->db->prepare(
            "UPDATE scope_requests
             SET title = :title, description = :description
             WHERE id = :id AND requested_by = :uid AND status = 'pending'"
        );
        $stmt->execute([':title' => $title, ':description' => $description, ':id' => $id, ':uid' => $userId]);

        if ($stmt->rowCount() === 0) {
            return false;
        }
        $this->logHistory($id, $userId, 'edited', null);
        return true;
    }

    /**
     * Steps 2–3 — freelancer reviews and provides (or revises) an estimate.
     */
    public function saveEstimate(int $id, int $userId, float $cost, int $days, string $explanation): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE scope_requests
                 SET estimated_cost = :cost, estimated_days = :days, explanation = :explanation, status = 'estimated'
                 WHERE id = :id AND status IN ('pending', 'estimated')"
            );
            $stmt->execute([
                ':cost'        => $cost,
                ':days'        => $days,
                ':explanation' => $explanation,
                ':id'          => $id,
            ]);

            if ($stmt->rowCount() === 0) {
                $this->db->rollBack();
                return false;
            }

            $summary = sprintf('Estimate: +%s, +%d day%s.', self::formatMoney($cost), $days, $days === 1 ? '' : 's');
            $this->logHistory($id, $userId, 'estimated', $summary . ($explanation !== '' ? "\n" . $explanation : ''));

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Steps 4–5 — client approves the estimate. The request status, project
     * budget/deadline and history entry are written in a single transaction.
     */
    public function approve(int $id, int $clientUserId, ?string $comment): bool {
        $this->db->beginTransaction();
        try {
            $request = $this->lockForDecision($id, $clientUserId);
            if ($request === null) {
                $this->db->rollBack();
                return false;
            }

            $oldBudget   = (float)$request['budget'];
            $oldDeadline = $request['deadline'];
            $new = self::projectedChanges(
                $oldBudget,
                $oldDeadline,
                (float)$request['estimated_cost'],
                (int)$request['estimated_days']
            );
            $newBudget   = $new['budget'];
            $newDeadline = $new['deadline'];

            $this->db->prepare("UPDATE projects SET budget = :budget, deadline = :deadline WHERE id = :id")
                ->execute([':budget' => $newBudget, ':deadline' => $newDeadline, ':id' => $request['project_id']]);

            $this->db->prepare("UPDATE scope_requests SET status = 'approved' WHERE id = :id")
                ->execute([':id' => $id]);

            $changes = sprintf(
                'Budget %s → %s. Deadline %s → %s.',
                self::formatMoney($oldBudget),
                self::formatMoney($newBudget),
                $oldDeadline ?: 'not set',
                $newDeadline ?: 'not set'
            );
            $this->logHistory($id, $clientUserId, 'approved', $changes . ($comment ? "\n" . $comment : ''));

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Step 4 — client rejects the estimate. Project data is left untouched.
     */
    public function reject(int $id, int $clientUserId, ?string $comment): bool {
        $this->db->beginTransaction();
        try {
            if ($this->lockForDecision($id, $clientUserId) === null) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare("UPDATE scope_requests SET status = 'rejected' WHERE id = :id")
                ->execute([':id' => $id]);

            $this->logHistory($id, $clientUserId, 'rejected', $comment ?: null);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Client withdraws a request that has not been estimated yet.
     */
    public function withdraw(int $id, int $clientUserId): bool {
        $stmt = $this->db->prepare(
            "DELETE FROM scope_requests WHERE id = :id AND requested_by = :uid AND status = 'pending'"
        );
        $stmt->execute([':id' => $id, ':uid' => $clientUserId]);
        return $stmt->rowCount() > 0;
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    /**
     * Row-locks the request and its project, returning them only when the
     * request is awaiting a decision and belongs to the given client user.
     * Must be called inside a transaction.
     */
    private function lockForDecision(int $id, int $clientUserId): ?array {
        $stmt = $this->db->prepare(
            "SELECT sr.id, sr.project_id, sr.estimated_cost, sr.estimated_days, p.budget, p.deadline
             FROM scope_requests sr
             JOIN projects p ON p.id = sr.project_id
             JOIN clients c  ON c.id = p.client_id
             WHERE sr.id = :id
               AND sr.status = 'estimated'
               AND c.client_user_id = :uid
             FOR UPDATE"
        );
        $stmt->execute([':id' => $id, ':uid' => $clientUserId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    private function logHistory(int $requestId, int $userId, string $action, ?string $comment): void {
        $this->db->prepare(
            "INSERT INTO scope_request_history (scope_request_id, user_id, action, comment)
             VALUES (:rid, :uid, :action, :comment)"
        )->execute([':rid' => $requestId, ':uid' => $userId, ':action' => $action, ':comment' => $comment]);
    }
}
