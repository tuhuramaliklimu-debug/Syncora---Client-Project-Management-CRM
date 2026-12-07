<?php
// app/models/Lead.php — Handles lead and sales pipeline database operations

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/PaginatedList.php';

class Lead {
    use PaginatedList;

    public const PER_PAGE = 10;

    private PDO $db;

    public const STAGES = [
        'new'           => 'New Lead',
        'contacted'     => 'Contacted',
        'discussion'    => 'In Discussion',
        'proposal_sent' => 'Proposal Sent',
        'converted'     => 'Converted',
        'rejected'      => 'Rejected',
    ];

    public const DEFAULT_SOURCES = [
        'Website',
        'Referral',
        'LinkedIn',
        'Cold Outreach',
        'Upwork',
        'Fiverr',
        'Social Media',
        'Event / Conference',
        'Other',
    ];

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Get aggregate statistics for leads
     */
    public function getStats(int $userId, string $role): array {
        $where = $role === 'admin' ? '1=1' : 'l.user_id = :u1';
        $params = $role === 'admin' ? [] : [':u1' => $userId];

        $sql = "SELECT 
                    COUNT(*) AS total_leads,
                    SUM(CASE WHEN l.status IN ('new', 'contacted', 'discussion', 'proposal_sent') THEN 1 ELSE 0 END) AS active_leads,
                    SUM(CASE WHEN l.status = 'converted' THEN 1 ELSE 0 END) AS converted_leads,
                    SUM(CASE WHEN l.status = 'rejected' THEN 1 ELSE 0 END) AS rejected_leads,
                    COALESCE(SUM(CASE WHEN l.status IN ('new', 'contacted', 'discussion', 'proposal_sent') THEN l.estimated_value ELSE 0 END), 0) AS pipeline_value,
                    COALESCE(SUM(CASE WHEN l.status = 'converted' THEN l.estimated_value ELSE 0 END), 0) AS won_value,
                    COALESCE(SUM(l.estimated_value), 0) AS total_value
                FROM leads l
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        $totalLeads     = (int)($row['total_leads'] ?? 0);
        $convertedLeads = (int)($row['converted_leads'] ?? 0);
        $rejectedLeads  = (int)($row['rejected_leads'] ?? 0);
        $decided        = $convertedLeads + $rejectedLeads;
        $conversionRate = $decided > 0 ? round(($convertedLeads / $decided) * 100, 1) : 0.0;

        return [
            'total_leads'     => $totalLeads,
            'active_leads'    => (int)($row['active_leads'] ?? 0),
            'converted_leads' => $convertedLeads,
            'rejected_leads'  => $rejectedLeads,
            'pipeline_value'  => (float)($row['pipeline_value'] ?? 0),
            'won_value'       => (float)($row['won_value'] ?? 0),
            'total_value'     => (float)($row['total_value'] ?? 0),
            'conversion_rate' => $conversionRate,
        ];
    }

    /**
     * Retrieve all leads with search, status, and source filters
     */
    public function getAll(
        int $userId,
        string $role,
        ?string $search = null,
        ?string $status = null,
        ?string $source = null,
        string $sort = 'created_at',
        string $direction = 'DESC',
        int $page = 0
    ): array {
        $conditions = [];
        $params = [];

        if ($role !== 'admin') {
            $conditions[] = 'l.user_id = :u1';
            $params[':u1'] = $userId;
        }

        if (!empty($status) && array_key_exists($status, self::STAGES)) {
            $conditions[] = 'l.status = :status';
            $params[':status'] = $status;
        }

        if (!empty($source)) {
            $conditions[] = 'l.source = :source';
            $params[':source'] = $source;
        }

        if (!empty($search)) {
            $conditions[] = '(l.name LIKE :s1 OR l.email LIKE :s2 OR l.company LIKE :s3 OR l.phone LIKE :s4 OR l.source LIKE :s5)';
            $searchVal = '%' . $search . '%';
            $params[':s1'] = $searchVal;
            $params[':s2'] = $searchVal;
            $params[':s3'] = $searchVal;
            $params[':s4'] = $searchVal;
            $params[':s5'] = $searchVal;
        }

        $whereClause = !empty($conditions) ? 'WHERE ' . implode(' AND ', $conditions) : '';

        // Allowed sort columns
        $allowedSorts = [
            'created_at'      => 'l.created_at',
            'estimated_value' => 'l.estimated_value',
            'name'            => 'l.name',
            'status'          => 'l.status',
            'company'         => 'l.company',
        ];
        $sortColumn = $allowedSorts[$sort] ?? 'l.created_at';
        $dir = strtoupper($direction) === 'ASC' ? 'ASC' : 'DESC';

        $select = "
                    l.*,
                    u.name AS owner_name,
                    c.name AS client_name,
                    c.company_name AS client_company";
        $from = "FROM leads l
                LEFT JOIN users u ON u.id = l.user_id
                LEFT JOIN clients c ON c.id = l.client_id
                $whereClause";

        return $this->paginate($select, $from, "$sortColumn $dir, l.id $dir", $params, $page);
    }

    /**
     * Retrieve single lead by ID, scoped to user (unless admin)
     */
    public function findById(int $id, int $userId, string $role): ?array {
        $where = $role === 'admin' ? 'l.id = :id' : 'l.id = :id AND l.user_id = :u1';
        $params = [':id' => $id];
        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "SELECT 
                    l.*,
                    u.name AS owner_name,
                    u.email AS owner_email,
                    c.name AS client_name,
                    c.company_name AS client_company,
                    c.id AS converted_client_id
                FROM leads l
                LEFT JOIN users u ON u.id = l.user_id
                LEFT JOIN clients c ON c.id = l.client_id
                WHERE $where
                LIMIT 1";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $lead = $stmt->fetch(PDO::FETCH_ASSOC);

        return $lead ?: null;
    }

    /**
     * Create a new lead
     */
    public function create(array $data): int {
        $sql = "INSERT INTO leads (
                    user_id,
                    client_id,
                    name,
                    email,
                    phone,
                    company,
                    source,
                    estimated_value,
                    status,
                    notes,
                    created_at,
                    updated_at
                ) VALUES (
                    :user_id,
                    :client_id,
                    :name,
                    :email,
                    :phone,
                    :company,
                    :source,
                    :estimated_value,
                    :status,
                    :notes,
                    NOW(),
                    NOW()
                )";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':user_id'         => (int)$data['user_id'],
            ':client_id'       => !empty($data['client_id']) ? (int)$data['client_id'] : null,
            ':name'            => trim($data['name']),
            ':email'           => trim($data['email']),
            ':phone'           => !empty($data['phone']) ? trim($data['phone']) : null,
            ':company'         => !empty($data['company']) ? trim($data['company']) : null,
            ':source'          => !empty($data['source']) ? trim($data['source']) : null,
            ':estimated_value' => isset($data['estimated_value']) ? (float)$data['estimated_value'] : 0.00,
            ':status'          => !empty($data['status']) ? trim($data['status']) : 'new',
            ':notes'           => !empty($data['notes']) ? trim($data['notes']) : null,
        ]);

        return (int)$this->db->lastInsertId();
    }

    /**
     * Update an existing lead
     */
    public function update(int $id, array $data, int $userId, string $role): bool {
        $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :u1';
        $params = [
            ':id'              => $id,
            ':name'            => trim($data['name']),
            ':email'           => trim($data['email']),
            ':phone'           => !empty($data['phone']) ? trim($data['phone']) : null,
            ':company'         => !empty($data['company']) ? trim($data['company']) : null,
            ':source'          => !empty($data['source']) ? trim($data['source']) : null,
            ':estimated_value' => isset($data['estimated_value']) ? (float)$data['estimated_value'] : 0.00,
            ':status'          => !empty($data['status']) ? trim($data['status']) : 'new',
            ':notes'           => !empty($data['notes']) ? trim($data['notes']) : null,
            ':client_id'       => !empty($data['client_id']) ? (int)$data['client_id'] : null,
        ];

        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "UPDATE leads SET 
                    name = :name,
                    email = :email,
                    phone = :phone,
                    company = :company,
                    source = :source,
                    estimated_value = :estimated_value,
                    status = :status,
                    notes = :notes,
                    client_id = :client_id,
                    updated_at = NOW()
                WHERE $where";

        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Quick status update (for Kanban board or status dropdown)
     */
    public function updateStatus(int $id, string $status, int $userId, string $role): bool {
        if (!array_key_exists($status, self::STAGES)) {
            return false;
        }

        $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :u1';
        $params = [
            ':id'     => $id,
            ':status' => $status,
        ];
        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "UPDATE leads SET status = :status, updated_at = NOW() WHERE $where";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Convert lead to client:
     * Creates a new client record (or links to existing client) and marks lead as 'converted'.
     * Runs in a transaction for data integrity.
     */
    public function convertToClient(int $leadId, int $userId, string $role, ?int $existingClientId = null): int {
        $lead = $this->findById($leadId, $userId, $role);
        if (!$lead) {
            throw new Exception('Lead not found or permission denied.');
        }

        $this->db->beginTransaction();

        try {
            $clientId = $existingClientId;

            if (!$clientId) {
                // Create a new client from lead data
                $sqlClient = "INSERT INTO clients (
                                user_id,
                                name,
                                company_name,
                                email,
                                phone,
                                notes,
                                status,
                                created_at,
                                updated_at
                            ) VALUES (
                                :user_id,
                                :name,
                                :company_name,
                                :email,
                                :phone,
                                :notes,
                                'active',
                                NOW(),
                                NOW()
                            )";

                $leadNotes = "Converted from Lead #" . $leadId . " on " . date('Y-m-d H:i');
                if (!empty($lead['notes'])) {
                    $leadNotes .= "\n\nOriginal Lead Notes:\n" . $lead['notes'];
                }

                $stmtClient = $this->db->prepare($sqlClient);
                $stmtClient->execute([
                    ':user_id'      => (int)$lead['user_id'],
                    ':name'         => $lead['name'],
                    ':company_name' => $lead['company'] ?: null,
                    ':email'        => $lead['email'],
                    ':phone'        => $lead['phone'] ?: null,
                    ':notes'        => $leadNotes,
                ]);

                $clientId = (int)$this->db->lastInsertId();
            }

            // Update lead status to 'converted' and set client_id
            $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :u1';
            $params = [
                ':id'        => $leadId,
                ':client_id' => $clientId,
            ];
            if ($role !== 'admin') {
                $params[':u1'] = $userId;
            }

            $sqlLead = "UPDATE leads SET 
                            status = 'converted',
                            client_id = :client_id,
                            updated_at = NOW()
                        WHERE $where";

            $stmtLead = $this->db->prepare($sqlLead);
            $stmtLead->execute($params);

            $this->db->commit();
            return $clientId;

        } catch (Exception $e) {
            $this->db->rollBack();
            throw $e;
        }
    }

    /**
     * Delete lead
     */
    public function delete(int $id, int $userId, string $role): bool {
        $where = $role === 'admin' ? 'id = :id' : 'id = :id AND user_id = :u1';
        $params = [':id' => $id];
        if ($role !== 'admin') {
            $params[':u1'] = $userId;
        }

        $sql = "DELETE FROM leads WHERE $where";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Get distinct sources already recorded plus defaults
     */
    public function getSources(): array {
        try {
            $stmt = $this->db->query("SELECT DISTINCT source FROM leads WHERE source IS NOT NULL AND source != '' ORDER BY source ASC");
            $dbSources = $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $all = array_unique(array_merge(self::DEFAULT_SOURCES, $dbSources));
            sort($all);
            return $all;
        } catch (Exception $e) {
            return self::DEFAULT_SOURCES;
        }
    }

    /**
     * Get user clients for the "Link to existing client" option
     */
    public function getUserClients(int $userId, string $role): array {
        $where = $role === 'admin' ? '1=1' : 'user_id = :u1';
        $params = $role === 'admin' ? [] : [':u1' => $userId];

        $sql = "SELECT id, name, company_name, email FROM clients WHERE $where ORDER BY name ASC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
