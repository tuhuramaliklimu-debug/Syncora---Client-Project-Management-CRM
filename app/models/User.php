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
}
