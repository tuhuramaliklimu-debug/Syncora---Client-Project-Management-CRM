<?php
// app/models/ScopeRequest.php — ScopeGuard change requests, estimates, client decisions and history
//
// Every workflow step re-checks ownership and status inside SQL (and, for
// estimate/decision, under a row lock), so authorisation never depends on
// which buttons the UI happened to show.

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/Notification.php';
require_once __DIR__ . '/../helpers/FileUpload.php';
require_once __DIR__ . '/../helpers/Money.php';

class ScopeRequest {
    private PDO $db;
    private Notification $notifications;

    public const STATUSES = [
        'pending'   => 'Pending Review',
        'estimated' => 'Awaiting Decision',
        'approved'  => 'Approved',
        'rejected'  => 'Rejected',
    ];

    public const HISTORY_ACTIONS = [
        'submitted'        => ['Request submitted', 'bi-send'],
        'edited'           => ['Request edited by client', 'bi-pencil'],
        'reviewed'         => ['Freelancer started reviewing', 'bi-eye'],
        'estimate_sent'    => ['Estimate sent to client', 'bi-calculator'],
        'estimate_updated' => ['Estimate updated', 'bi-arrow-repeat'],
        'approved'         => ['Client approved — project updated', 'bi-check2-circle'],
        'rejected'         => ['Client rejected', 'bi-x-circle'],
    ];

    public const SORTS = ['newest' => 'Newest first', 'oldest' => 'Oldest first'];

    public const PER_PAGE = 10;
    public const UPLOAD_FOLDER = 'scope_requests';

    public function __construct() {
        $this->db = Database::connect();
        $this->notifications = new Notification();
    }

    // ── Static helpers ────────────────────────────────────────────────────────

    public static function isClientRole(string $role): bool {
        return $role === 'client' || $role === 'customer';
    }

    public static function formatMoney(float $amount): string {
        return Money::format($amount);
    }

    public static function describeEstimate(float $cost, int $days): string {
        return sprintf('+%s, +%d day%s', self::formatMoney($cost), $days, $days === 1 ? '' : 's');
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
        return ['budget' => round($budget + $cost, 2), 'deadline' => $newDeadline];
    }

    /**
     * SQL condition (and params) restricting rows to projects the user may see.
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

    // ── Queries ───────────────────────────────────────────────────────────────

    public function getStats(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);

        $stmt = $this->db->prepare(
            "SELECT
                COUNT(*)                     AS total,
                SUM(sr.status = 'pending')   AS pending,
                SUM(sr.status = 'estimated') AS estimated,
                SUM(sr.status = 'approved')  AS approved,
                SUM(sr.status = 'rejected')  AS rejected,
                COALESCE(SUM(CASE WHEN sr.status = 'approved' THEN sr.estimated_cost END), 0) AS approved_cost,
                COALESCE(SUM(CASE WHEN sr.status = 'approved' THEN sr.estimated_days END), 0) AS approved_days
             FROM scope_requests sr
             JOIN projects p ON p.id = sr.project_id
             JOIN clients c  ON c.id = p.client_id
             WHERE $where"
        );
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
        string $sort = 'newest',
        int $page = 1
    ): array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $conditions = [$scopeWhere];

        if ($status !== null && isset(self::STATUSES[$status])) {
            $conditions[] = 'sr.status = :status';
            $params[':status'] = $status;
        }

        if ($projectId !== null && $projectId > 0) {
            $conditions[] = 'sr.project_id = :project_id';
            $params[':project_id'] = $projectId;
        }

        if ($search !== null && $search !== '') {
            $conditions[] = '(sr.title LIKE :s1 OR p.title LIKE :s2 OR c.name LIKE :s3 OR c.company_name LIKE :s4)';
            $term = '%' . addcslashes($search, '%_\\') . '%';
            $params += [':s1' => $term, ':s2' => $term, ':s3' => $term, ':s4' => $term];
        }

        $from = "FROM scope_requests sr
                 JOIN projects p ON p.id = sr.project_id
                 JOIN clients c  ON c.id = p.client_id
                 JOIN users rq   ON rq.id = sr.requested_by
                 WHERE " . implode(' AND ', $conditions);

        $countStmt = $this->db->prepare("SELECT COUNT(*) $from");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        $direction = $sort === 'oldest' ? 'ASC' : 'DESC';
        $offset    = (max(1, $page) - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            "SELECT sr.id, sr.project_id, sr.title, sr.status, sr.estimated_cost, sr.estimated_days,
                    sr.attachment_file_id, sr.created_at, sr.estimated_at, sr.decided_at,
                    p.title AS project_title,
                    c.name  AS client_name,
                    rq.name AS requester_name
             $from
             ORDER BY sr.created_at $direction, sr.id $direction
             LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id, int $userId, string $role): ?array {
        [$scopeWhere, $params] = $this->scopeCondition($userId, $role);
        $params[':id'] = $id;

        $stmt = $this->db->prepare(
            "SELECT sr.*,
                    p.title          AS project_title,
                    p.status         AS project_status,
                    p.budget         AS project_budget,
                    p.deadline       AS project_deadline,
                    p.description    AS project_description,
                    p.start_date     AS project_start_date,
                    p.progress       AS project_progress,
                    p.user_id        AS freelancer_id,
                    c.name           AS client_name,
                    c.company_name   AS client_company,
                    c.email          AS client_email,
                    c.client_user_id AS client_user_id,
                    rq.name          AS requester_name,
                    fl.name          AS freelancer_name,
                    dc.name          AS decided_by_name,
                    pf.original_filename AS attachment_name,
                    pf.file_size     AS attachment_size,
                    pf.file_type     AS attachment_mime,
                    pf.file_path     AS attachment_path
             FROM scope_requests sr
             JOIN projects p       ON p.id = sr.project_id
             JOIN clients c        ON c.id = p.client_id
             JOIN users rq         ON rq.id = sr.requested_by
             JOIN users fl         ON fl.id = p.user_id
             LEFT JOIN users dc    ON dc.id = sr.decided_by
             LEFT JOIN project_files pf ON pf.id = sr.attachment_file_id
             WHERE sr.id = :id AND $scopeWhere
             LIMIT 1"
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    public function getHistory(int $requestId): array {
        $stmt = $this->db->prepare(
            "SELECT h.action, h.comment, h.created_at, u.name AS user_name, u.role AS user_role
             FROM scope_request_history h
             JOIN users u ON u.id = h.user_id
             WHERE h.scope_request_id = :id
             ORDER BY h.created_at ASC, h.id ASC"
        );
        $stmt->execute([':id' => $requestId]);
        return $stmt->fetchAll();
    }

    /**
     * Projects visible to the user (for filters); with $openOnly, only those
     * not yet completed (for raising a new request).
     */
    public function getProjectOptions(int $userId, string $role, bool $openOnly = false): array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        if ($openOnly) {
            $where .= " AND p.status != 'completed'";
        }

        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, p.budget, p.deadline, c.name AS client_name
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
     * Step 1 — client submits a change request on one of their open projects.
     * Returns the new id, or null if the project is not theirs / not open.
     */
    public function create(
        int $projectId,
        int $clientUserId,
        string $title,
        string $description,
        string $reason,
        ?array $attachment
    ): ?int {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT p.id, p.user_id, p.title
                 FROM projects p
                 JOIN clients c ON c.id = p.client_id
                 WHERE p.id = :pid AND c.client_user_id = :uid AND p.status != 'completed'"
            );
            $stmt->execute([':pid' => $projectId, ':uid' => $clientUserId]);
            $project = $stmt->fetch();
            if (!$project) {
                $this->db->rollBack();
                return null;
            }

            $fileId = null;
            if ($attachment !== null) {
                $this->db->prepare(
                    "INSERT INTO project_files (project_id, uploaded_by, original_filename, stored_filename, file_path, file_size, file_type, category, visibility)
                     VALUES (:pid, :uid, :original, :stored, :path, :size, :mime, 'requirements', 'shared')"
                )->execute([
                    ':pid'      => $projectId,
                    ':uid'      => $clientUserId,
                    ':original' => $attachment['original_name'],
                    ':stored'   => $attachment['stored_name'],
                    ':path'     => $attachment['path'],
                    ':size'     => $attachment['size'],
                    ':mime'     => $attachment['mime'],
                ]);
                $fileId = (int)$this->db->lastInsertId();
            }

            $this->db->prepare(
                "INSERT INTO scope_requests (project_id, requested_by, title, description, reason, attachment_file_id, status)
                 VALUES (:pid, :uid, :title, :description, :reason, :file_id, 'pending')"
            )->execute([
                ':pid'         => $projectId,
                ':uid'         => $clientUserId,
                ':title'       => $title,
                ':description' => $description,
                ':reason'      => $reason,
                ':file_id'     => $fileId,
            ]);
            $id = (int)$this->db->lastInsertId();

            $this->logHistory($id, $clientUserId, 'submitted',
                $attachment !== null ? 'Attachment: ' . $attachment['original_name'] : null);

            $this->notify((int)$project['user_id'], 'scope_submitted', 'New change request',
                "\"$title\" on {$project['title']} needs your estimate.", $id);

            $this->db->commit();
            return $id;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Requester edits their request while it is still pending review.
     */
    public function updateRequest(int $id, int $clientUserId, string $title, string $description, string $reason): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "UPDATE scope_requests
                 SET title = :title, description = :description, reason = :reason
                 WHERE id = :id AND requested_by = :uid AND status = 'pending'"
            );
            $stmt->execute([
                ':title' => $title, ':description' => $description, ':reason' => $reason,
                ':id' => $id, ':uid' => $clientUserId,
            ]);

            // rowCount() is 0 both for "not allowed" and "nothing changed"; confirm which.
            $check = $this->db->prepare("SELECT 1 FROM scope_requests WHERE id = :id AND requested_by = :uid AND status = 'pending'");
            $check->execute([':id' => $id, ':uid' => $clientUserId]);
            if (!$check->fetchColumn()) {
                $this->db->rollBack();
                return false;
            }

            if ($stmt->rowCount() > 0) {
                $this->logHistory($id, $clientUserId, 'edited', null);
            }
            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Step 2 — record the first time the project's freelancer opens a pending request.
     */
    public function markReviewed(int $id, int $freelancerId): void {
        $stmt = $this->db->prepare(
            "UPDATE scope_requests sr
             JOIN projects p ON p.id = sr.project_id
             SET sr.reviewed_at = NOW()
             WHERE sr.id = :id AND p.user_id = :uid AND sr.status = 'pending' AND sr.reviewed_at IS NULL"
        );
        $stmt->execute([':id' => $id, ':uid' => $freelancerId]);
        if ($stmt->rowCount() > 0) {
            $this->logHistory($id, $freelancerId, 'reviewed', null);
        }
    }

    /**
     * Step 3 — the project's freelancer (or an admin) sends or revises the estimate.
     * Not allowed once the client has decided.
     */
    // ── AI estimate drafts (freelancer-only; see AiEstimator) ────────────────

    /**
     * What the AI needs besides the request itself: the project's tasks, milestones
     * and its other change requests (approved ones have already extended the scope).
     */
    public function getAiContext(int $projectId, int $excludeRequestId): array {
        $tasks = $this->db->prepare(
            "SELECT title, status FROM tasks WHERE project_id = ? ORDER BY id LIMIT 60"
        );
        $tasks->execute([$projectId]);

        $milestones = $this->db->prepare(
            "SELECT title, status, target_date FROM milestones WHERE project_id = ? ORDER BY target_date IS NULL, target_date, id LIMIT 30"
        );
        $milestones->execute([$projectId]);

        $others = $this->db->prepare(
            "SELECT title, status, estimated_cost, estimated_days FROM scope_requests
             WHERE project_id = ? AND id <> ? ORDER BY created_at DESC, id DESC LIMIT 15"
        );
        $others->execute([$projectId, $excludeRequestId]);

        return [
            'tasks'          => $tasks->fetchAll(PDO::FETCH_ASSOC),
            'milestones'     => $milestones->fetchAll(PDO::FETCH_ASSOC),
            'other_requests' => $others->fetchAll(PDO::FETCH_ASSOC),
        ];
    }

    public function saveAiDraft(int $id, array $draft): void {
        $stmt = $this->db->prepare('UPDATE scope_requests SET ai_draft = ?, ai_drafted_at = NOW() WHERE id = ?');
        $stmt->execute([json_encode($draft, JSON_UNESCAPED_UNICODE), $id]);
    }

    public function saveEstimate(int $id, int $userId, string $role, float $cost, int $days, string $explanation): bool {
        $this->db->beginTransaction();
        try {
            $ownerSql = $role === 'admin' ? '' : 'AND p.user_id = :uid';
            $params   = [':id' => $id] + ($role === 'admin' ? [] : [':uid' => $userId]);

            $stmt = $this->db->prepare(
                "SELECT sr.title, sr.status, sr.estimated_cost, sr.estimated_days, sr.requested_by,
                        p.title AS project_title, c.client_user_id
                 FROM scope_requests sr
                 JOIN projects p ON p.id = sr.project_id
                 JOIN clients c  ON c.id = p.client_id
                 WHERE sr.id = :id $ownerSql
                 FOR UPDATE"
            );
            $stmt->execute($params);
            $request = $stmt->fetch();

            if (!$request || !in_array($request['status'], ['pending', 'estimated'], true)) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare(
                "UPDATE scope_requests
                 SET estimated_cost = :cost, estimated_days = :days, explanation = :explanation,
                     status = 'estimated', estimated_at = NOW(), reviewed_at = COALESCE(reviewed_at, NOW())
                 WHERE id = :id"
            )->execute([':cost' => $cost, ':days' => $days, ':explanation' => $explanation, ':id' => $id]);

            $estimate = self::describeEstimate($cost, $days);
            if ($request['status'] === 'pending') {
                $this->logHistory($id, $userId, 'estimate_sent', "Estimate: $estimate.\n$explanation");
            } else {
                $previous = self::describeEstimate((float)$request['estimated_cost'], (int)$request['estimated_days']);
                $this->logHistory($id, $userId, 'estimate_updated', "Changed from $previous to $estimate.\n$explanation");
            }

            foreach (array_unique(array_filter([(int)$request['requested_by'], (int)$request['client_user_id']])) as $recipient) {
                $this->notify($recipient, 'scope_estimated', 'Estimate ready for your decision',
                    "\"{$request['title']}\" on {$request['project_title']}: $estimate.", $id);
            }

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Steps 4–5 — the project's client approves or rejects the estimate.
     *
     * Approval updates the project budget and deadline, the request status,
     * the decision snapshot, history and notification in ONE transaction.
     * The request row is locked and must still be 'estimated', so a repeated
     * or concurrent approval cannot apply the increase twice.
     */
    public function decide(int $id, int $clientUserId, bool $approve, ?string $comment): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT sr.id, sr.title, sr.project_id, sr.estimated_cost, sr.estimated_days,
                        p.title AS project_title, p.budget, p.deadline, p.user_id AS freelancer_id
                 FROM scope_requests sr
                 JOIN projects p ON p.id = sr.project_id
                 JOIN clients c  ON c.id = p.client_id
                 WHERE sr.id = :id AND sr.status = 'estimated' AND c.client_user_id = :uid
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $id, ':uid' => $clientUserId]);
            $request = $stmt->fetch();

            if (!$request) {
                $this->db->rollBack();
                return false;
            }

            if ($approve) {
                $before = ['budget' => (float)$request['budget'], 'deadline' => $request['deadline']];
                $after  = self::projectedChanges(
                    $before['budget'], $before['deadline'],
                    (float)$request['estimated_cost'], (int)$request['estimated_days']
                );

                $this->db->prepare("UPDATE projects SET budget = :budget, deadline = :deadline WHERE id = :id")
                    ->execute([':budget' => $after['budget'], ':deadline' => $after['deadline'], ':id' => $request['project_id']]);

                $this->db->prepare(
                    "UPDATE scope_requests
                     SET status = 'approved', decided_at = NOW(), decided_by = :uid, decision_comment = :comment,
                         budget_before = :b_before, deadline_before = :d_before,
                         budget_after  = :b_after,  deadline_after  = :d_after
                     WHERE id = :id"
                )->execute([
                    ':uid' => $clientUserId, ':comment' => $comment, ':id' => $id,
                    ':b_before' => $before['budget'], ':d_before' => $before['deadline'],
                    ':b_after'  => $after['budget'],  ':d_after'  => $after['deadline'],
                ]);

                $details = sprintf('Budget %s → %s. Deadline %s → %s.',
                    self::formatMoney($before['budget']), self::formatMoney($after['budget']),
                    $before['deadline'] ?: 'not set', $after['deadline'] ?: 'not set');
            } else {
                $this->db->prepare(
                    "UPDATE scope_requests
                     SET status = 'rejected', decided_at = NOW(), decided_by = :uid, decision_comment = :comment
                     WHERE id = :id"
                )->execute([':uid' => $clientUserId, ':comment' => $comment, ':id' => $id]);

                $details = 'Project budget and deadline unchanged.';
            }

            $action = $approve ? 'approved' : 'rejected';
            $this->logHistory($id, $clientUserId, $action, $details . ($comment ? "\nComment: $comment" : ''));

            $this->notify((int)$request['freelancer_id'], 'scope_' . $action,
                $approve ? 'Estimate approved' : 'Estimate rejected',
                "\"{$request['title']}\" on {$request['project_title']}. $details", $id);

            $this->db->commit();
            return true;
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Requester withdraws a request that has not been estimated yet.
     * Removes the request, its history and its attachment.
     */
    public function withdraw(int $id, int $clientUserId): bool {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT sr.attachment_file_id, pf.file_path
                 FROM scope_requests sr
                 LEFT JOIN project_files pf ON pf.id = sr.attachment_file_id
                 WHERE sr.id = :id AND sr.requested_by = :uid AND sr.status = 'pending'
                 FOR UPDATE"
            );
            $stmt->execute([':id' => $id, ':uid' => $clientUserId]);
            $request = $stmt->fetch();
            if (!$request) {
                $this->db->rollBack();
                return false;
            }

            $this->db->prepare("DELETE FROM scope_requests WHERE id = :id")->execute([':id' => $id]);
            if ($request['attachment_file_id']) {
                $this->db->prepare("DELETE FROM project_files WHERE id = :fid")
                    ->execute([':fid' => $request['attachment_file_id']]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        if (!empty($request['file_path'])) {
            FileUpload::delete($request['file_path']);
        }
        return true;
    }

    // ── Internals ─────────────────────────────────────────────────────────────

    private function logHistory(int $requestId, int $userId, string $action, ?string $comment): void {
        $this->db->prepare(
            "INSERT INTO scope_request_history (scope_request_id, user_id, action, comment)
             VALUES (:rid, :uid, :action, :comment)"
        )->execute([
            ':rid'     => $requestId,
            ':uid'     => $userId,
            ':action'  => $action,
            ':comment' => $comment !== null ? trim($comment) : null,
        ]);
    }

    private function notify(int $userId, string $type, string $title, string $message, int $requestId): void {
        $this->notifications->create($userId, $type, $title, $message,
            'scope-guard/view?id=' . $requestId, 'scope_request', $requestId);
    }
}
