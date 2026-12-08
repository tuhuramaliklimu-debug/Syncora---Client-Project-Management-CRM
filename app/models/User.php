<?php
// app/models/User.php — Handles user database operations

require_once __DIR__ . '/../config/Database.php';

class User {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    // Find a user by email
    public function findByEmail(string $email): array|false {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    // Find a user by Google ID
    public function findByGoogleId(string $googleId): array|false {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE google_id = ? LIMIT 1');
        $stmt->execute([$googleId]);
        return $stmt->fetch();
    }

    // Create a new user record (standard signup)
    public function create(string $name, string $email, string $password, string $role = 'freelancer'): bool {
        $allowed = ['freelancer', 'client', 'customer', 'admin'];
        if (!in_array($role, $allowed, true)) {
            $role = 'freelancer';
        }

        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)'
        );
        return $stmt->execute([$name, $email, password_hash($password, PASSWORD_DEFAULT), $role]);
    }

    // Create a new user record via Google OAuth
    public function createWithGoogle(string $name, string $email, string $googleId, ?string $avatar = null, string $role = 'freelancer'): array|false {
        $allowed = ['freelancer', 'client', 'customer', 'admin'];
        if (!in_array($role, $allowed, true)) {
            $role = 'freelancer';
        }

        // Secure random password hash so password-based login cannot be bypassed
        $randomPass = password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);

        $stmt = $this->db->prepare(
            'INSERT INTO users (name, email, google_id, password, avatar, role) VALUES (?, ?, ?, ?, ?, ?)'
        );
        $ok = $stmt->execute([$name, $email, $googleId, $randomPass, $avatar, $role]);

        return $ok ? $this->findByEmail($email) : false;
    }

    // Link Google ID to an existing email account
    public function linkGoogleAccount(int $userId, string $googleId, ?string $avatar = null): bool {
        $stmt = $this->db->prepare(
            'UPDATE users SET google_id = ?, avatar = COALESCE(avatar, ?) WHERE id = ?'
        );
        return $stmt->execute([$googleId, $avatar, $userId]);
    }

    // Find a user by ID
    public function findById(int $id): array|false {
        $stmt = $this->db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        return $stmt->fetch();
    }

    // Update a user's own profile details
    public function updateProfile(int $id, string $name, string $email, ?string $phone): bool {
        $stmt = $this->db->prepare('UPDATE users SET name = ?, email = ?, phone = ? WHERE id = ?');
        return $stmt->execute([$name, $email, $phone, $id]);
    }

    // Set a new password (hashed here, never stored plain)
    public function updatePassword(int $id, string $password): bool {
        $stmt = $this->db->prepare('UPDATE users SET password = ? WHERE id = ?');
        return $stmt->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
    }

    // ── MCP access token (only its SHA-256 hash is stored) ────────────────

    public function setMcpToken(int $id, ?string $token): void {
        $this->db->prepare('UPDATE users SET mcp_token_hash = ? WHERE id = ?')
                 ->execute([$token === null ? null : hash('sha256', $token), $id]);
    }

    /** The active account a token belongs to, or false. */
    public function findByMcpToken(string $token): array|false {
        if (!preg_match('/^syn_[a-f0-9]{48}$/', $token)) {
            return false;
        }
        $stmt = $this->db->prepare("SELECT * FROM users WHERE mcp_token_hash = ? AND status = 'active' LIMIT 1");
        $stmt->execute([hash('sha256', $token)]);
        return $stmt->fetch();
    }

    // ── Admin user management ──────────────────────────────────────────────

    public const ROLES    = ['admin' => 'Admin', 'freelancer' => 'Freelancer', 'client' => 'Client', 'customer' => 'Customer'];
    public const STATUSES = ['active' => 'Active', 'suspended' => 'Suspended', 'inactive' => 'Inactive'];
    public const ADMIN_PER_PAGE = 20;

    /** Counts for the admin stat cards: total, per role and per status. */
    public function adminStats(): array {
        $rows  = $this->db->query('SELECT role, status, COUNT(*) AS n FROM users GROUP BY role, status')->fetchAll();
        $stats = ['total' => 0] + array_fill_keys(array_keys(self::ROLES + self::STATUSES), 0);
        foreach ($rows as $r) {
            $stats['total']      += (int)$r['n'];
            $stats[$r['role']]   += (int)$r['n'];
            $stats[$r['status']] += (int)$r['n'];
        }
        return $stats;
    }

    /**
     * One page of users for the admin screen, with what each one owns
     * (so a role change can warn about it). Returns [rows, total].
     */
    public function adminList(string $search, string $role, string $status, int $page): array {
        $where  = ['1=1'];
        $params = [];
        if ($search !== '') {
            $where[]  = '(u.name LIKE ? OR u.email LIKE ?)';
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        if (isset(self::ROLES[$role])) {
            $where[]  = 'u.role = ?';
            $params[] = $role;
        }
        if (isset(self::STATUSES[$status])) {
            $where[]  = 'u.status = ?';
            $params[] = $status;
        }
        $whereSql = implode(' AND ', $where);

        $count = $this->db->prepare("SELECT COUNT(*) FROM users u WHERE $whereSql");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $offset = (max(1, $page) - 1) * self::ADMIN_PER_PAGE;
        $stmt = $this->db->prepare(
            "SELECT u.id, u.name, u.email, u.role, u.status, u.google_id, u.created_at,
                    (SELECT COUNT(*) FROM projects p WHERE p.user_id = u.id)       AS owned_projects,
                    (SELECT COUNT(*) FROM clients c WHERE c.user_id = u.id)        AS owned_clients,
                    (SELECT COUNT(*) FROM clients c WHERE c.client_user_id = u.id) AS portal_links
             FROM users u
             WHERE $whereSql
             ORDER BY u.created_at DESC, u.id DESC
             LIMIT " . self::ADMIN_PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);
        return [$stmt->fetchAll(), $total];
    }

    public function setStatus(int $id, string $status): bool {
        if (!isset(self::STATUSES[$status])) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE users SET status = ? WHERE id = ?');
        return $stmt->execute([$status, $id]);
    }

    public function setRole(int $id, string $role): bool {
        if (!isset(self::ROLES[$role])) {
            return false;
        }
        $stmt = $this->db->prepare('UPDATE users SET role = ? WHERE id = ?');
        return $stmt->execute([$role, $id]);
    }
}
