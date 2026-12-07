<?php
// app/models/Client.php — Handles client database operations

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/PaginatedList.php';

class Client {
    use PaginatedList;

    public const PER_PAGE = 10;

    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Get aggregate statistics for clients belonging to a user (or all if admin)
     */
    public function getStats(int $userId, string $role): array {
        $where = $role === 'admin' ? '1=1' : 'c.user_id = :user_id';
        $params = $role === 'admin' ? [] : [':user_id' => $userId];

        $sql = "SELECT 
                    COUNT(*) AS total_clients,
                    SUM(CASE WHEN c.status = 'active' THEN 1 ELSE 0 END) AS active_clients,
                    SUM(CASE WHEN c.status = 'inactive' THEN 1 ELSE 0 END) AS inactive_clients,
                    SUM(CASE WHEN c.status = 'archived' THEN 1 ELSE 0 END) AS archived_clients
                FROM clients c
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $counts = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return [
            'total_clients'    => (int)($counts['total_clients'] ?? 0),
            'active_clients'   => (int)($counts['active_clients'] ?? 0),
            'inactive_clients' => (int)($counts['inactive_clients'] ?? 0),
            'archived_clients' => (int)($counts['archived_clients'] ?? 0),
        ];
    }

    /**
     * Retrieve all clients with filters and related counts (projects, billing)
     */
    public function getAll(int $userId, string $role, ?string $search = null, ?string $status = null, int $page = 0): array {
        $conditions = [];
        $params = [];

        if ($role !== 'admin') {
            $conditions[] = 'c.user_id = :user_id';
            $params[':user_id'] = $userId;
        }

        if (!empty($status) && in_array($status, ['active', 'inactive', 'archived'], true)) {
            $conditions[] = 'c.status = :status';
            $params[':status'] = $status;
        }

        if (!empty($search)) {
            $conditions[] = '(c.name LIKE :s1 OR c.company_name LIKE :s2 OR c.email LIKE :s3 OR c.phone LIKE :s4)';
            $searchVal = '%' . $search . '%';
            $params[':s1'] = $searchVal;
            $params[':s2'] = $searchVal;
            $params[':s3'] = $searchVal;
            $params[':s4'] = $searchVal;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        $select = "
                    c.*,
                    (SELECT COUNT(*) FROM projects p WHERE p.client_id = c.id) AS projects_count,
                    COALESCE((SELECT SUM(i.total_amount) FROM invoices i WHERE i.client_id = c.id), 0) AS total_billed,
                    COALESCE((SELECT SUM(i.paid_amount) FROM invoices i WHERE i.client_id = c.id), 0) AS total_paid";
        $from = "FROM clients c
                $whereClause";

        return $this->paginate($select, $from, "c.created_at DESC, c.id DESC", $params, $page);
    }

    /**
     * Find a single client by ID (with authorization check)
     */
    public function findById(int $id, int $userId, string $role): ?array {
        $where = $role === 'admin' ? 'c.id = :id' : 'c.id = :id AND c.user_id = :user_id';
        $params = [':id' => $id];
        if ($role !== 'admin') {
            $params[':user_id'] = $userId;
        }

        $sql = "SELECT 
                    c.*,
                    u.name AS portal_user_name,
                    u.email AS portal_user_email,
                    u.role AS portal_user_role
                FROM clients c
                LEFT JOIN users u ON c.client_user_id = u.id
                WHERE $where
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $client = $stmt->fetch(PDO::FETCH_ASSOC);
        return $client ?: null;
    }

    /**
     * Create a new client record
     */
    public function create(array $data): int {
        $sql = "INSERT INTO clients (
                    user_id, client_user_id, name, company_name, email,
                    phone, address, website, notes, status
                ) VALUES (
                    :user_id, :client_user_id, :name, :company_name, :email,
                    :phone, :address, :website, :notes, :status
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'        => $data['user_id'],
            ':client_user_id' => !empty($data['client_user_id']) ? (int)$data['client_user_id'] : null,
            ':name'           => $data['name'],
            ':company_name'   => !empty($data['company_name']) ? $data['company_name'] : null,
            ':email'          => $data['email'],
            ':phone'          => !empty($data['phone']) ? $data['phone'] : null,
            ':address'        => !empty($data['address']) ? $data['address'] : null,
            ':website'        => !empty($data['website']) ? $data['website'] : null,
            ':notes'          => !empty($data['notes']) ? $data['notes'] : null,
            ':status'         => $data['status'] ?? 'active',
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update an existing client record
     */
    public function update(int $id, int $userId, string $role, array $data): bool {
        $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :user_id';
        $params = [
            ':id'             => $id,
            ':client_user_id' => $data['client_user_id'] ?: null,
            ':name'           => $data['name'],
            ':company_name'   => $data['company_name'] ?: null,
            ':email'          => $data['email'],
            ':phone'          => $data['phone'] ?: null,
            ':address'        => $data['address'] ?: null,
            ':website'        => $data['website'] ?: null,
            ':notes'          => $data['notes'] ?: null,
            ':status'         => $data['status'] ?? 'active',
        ];

        if ($role !== 'admin') {
            $params[':user_id'] = $userId;
        }

        $sql = "UPDATE clients SET 
                    client_user_id = :client_user_id,
                    name           = :name,
                    company_name   = :company_name,
                    email          = :email,
                    phone          = :phone,
                    address        = :address,
                    website        = :website,
                    notes          = :notes,
                    status         = :status
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a client record
     */
    public function delete(int $id, int $userId, string $role): bool {
        $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :user_id';
        $params = [':id' => $id];
        if ($role !== 'admin') {
            $params[':user_id'] = $userId;
        }

        $stmt = $this->db->prepare("DELETE FROM clients WHERE $where");
        return $stmt->execute($params);
    }

    /**
     * Get projects linked to a specific client
     */
    public function getProjects(int $clientId, int $userId, string $role): array {
        $where = $role === 'admin' ? 'p.client_id = :client_id' : 'p.client_id = :client_id AND p.user_id = :user_id';
        $params = [':client_id' => $clientId];
        if ($role !== 'admin') {
            $params[':user_id'] = $userId;
        }

        $sql = "SELECT p.*,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id) AS total_tasks,
                    (SELECT COUNT(*) FROM tasks t WHERE t.project_id = p.id AND t.status = 'completed') AS completed_tasks
                FROM projects p
                WHERE $where
                ORDER BY p.created_at DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get invoices linked to a specific client
     */
    public function getInvoices(int $clientId): array {
        $sql = "SELECT i.*, p.title AS project_title
                FROM invoices i
                JOIN projects p ON i.project_id = p.id
                WHERE i.client_id = :client_id
                ORDER BY i.issue_date DESC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Get detailed client metrics for view page
     */
    public function getClientStats(int $clientId): array {
        $sql = "SELECT 
                    COUNT(DISTINCT p.id) AS total_projects,
                    SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) AS completed_projects,
                    SUM(CASE WHEN p.status != 'completed' THEN 1 ELSE 0 END) AS active_projects,
                    COALESCE(SUM(i.total_amount), 0) AS total_billed,
                    COALESCE(SUM(i.paid_amount), 0) AS total_paid,
                    COALESCE(SUM(i.total_amount - i.paid_amount), 0) AS balance_due
                FROM clients c
                LEFT JOIN projects p ON p.client_id = c.id
                LEFT JOIN invoices i ON i.client_id = c.id
                WHERE c.id = :client_id
                GROUP BY c.id";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':client_id' => $clientId]);
        $stats = $stmt->fetch(PDO::FETCH_ASSOC);

        return [
            'total_projects'     => (int)($stats['total_projects'] ?? 0),
            'completed_projects' => (int)($stats['completed_projects'] ?? 0),
            'active_projects'    => (int)($stats['active_projects'] ?? 0),
            'total_billed'       => (float)($stats['total_billed'] ?? 0.00),
            'total_paid'         => (float)($stats['total_paid'] ?? 0.00),
            'balance_due'        => (float)($stats['balance_due'] ?? 0.00),
        ];
    }

    /**
     * Retrieve users that have client or customer role to optionally link as portal users
     */
    public function getAvailablePortalUsers(): array {
        $stmt = $this->db->query("SELECT id, name, email, role FROM users WHERE role IN ('client', 'customer') ORDER BY name ASC");
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // ── Portal invites ────────────────────────────────────────────────────────

    public const INVITE_DAYS = 7;

    /**
     * Start (or restart) a portal invite. Returns the raw token for the link — only its hash
     * is stored — or null if the client is already linked to an account.
     */
    public function createInvite(int $id): ?string {
        $token = bin2hex(random_bytes(32));
        $stmt  = $this->db->prepare(
            "UPDATE clients SET invite_token = ?, invite_expires_at = DATE_ADD(NOW(), INTERVAL " . self::INVITE_DAYS . " DAY)
             WHERE id = ? AND client_user_id IS NULL"
        );
        $stmt->execute([hash('sha256', $token), $id]);
        return $stmt->rowCount() === 1 ? $token : null;
    }

    /** The client record a still-valid invite link points to (plus the freelancer's name), or null. */
    public function findByInvite(string $token): ?array {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        $stmt = $this->db->prepare(
            "SELECT c.id, c.name, c.email, c.company_name, u.name AS owner_name
             FROM clients c
             JOIN users u ON u.id = c.user_id
             WHERE c.invite_token = ? AND c.invite_expires_at > NOW() AND c.client_user_id IS NULL
             LIMIT 1"
        );
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }

    /** Link the portal account and use up the invite. False if it was used or linked meanwhile. */
    public function acceptInvite(int $clientId, int $userId): bool {
        $stmt = $this->db->prepare(
            "UPDATE clients SET client_user_id = ?, invite_token = NULL, invite_expires_at = NULL
             WHERE id = ? AND client_user_id IS NULL AND invite_token IS NOT NULL"
        );
        $stmt->execute([$userId, $clientId]);
        return $stmt->rowCount() === 1;
    }
}
