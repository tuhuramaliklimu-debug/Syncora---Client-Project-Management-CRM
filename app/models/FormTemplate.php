<?php
// app/models/FormTemplate.php — Dynamic forms (PRD 5.13) and their client submissions.
// Every read is scoped to the caller, and both the web pages and the MCP server go through
// these methods, so MCP cannot see or change more than the same user could on the web.
//
//   freelancer → own forms (any status)      admin → every form
//   client     → published forms of a freelancer whose client record is linked to them

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/FormSchema.php';
require_once __DIR__ . '/Notification.php';

class FormTemplate {
    public const STATUSES = ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'];

    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    public static function isClientRole(string $role): bool {
        return $role === 'client' || $role === 'customer';
    }

    public static function canManage(string $role): bool {
        return $role === 'freelancer' || $role === 'admin';
    }

    /** Save a definition already checked by FormSchema::definition() as a draft. */
    public function create(int $ownerId, array $def): int {
        $this->db->prepare(
            "INSERT INTO form_templates (user_id, title, description, schema_json, status) VALUES (?, ?, ?, ?, 'draft')"
        )->execute([$ownerId, $def['title'], $def['description'] ?: null,
                    json_encode(['version' => 1, 'fields' => $def['fields']], JSON_UNESCAPED_UNICODE)]);
        return (int)$this->db->lastInsertId();
    }

    public function listFor(int $userId, string $role): array {
        if (self::isClientRole($role)) {
            $stmt = $this->db->prepare(
                "SELECT f.id, f.title, f.description, f.status, f.created_at, u.name AS owner_name,
                        EXISTS(SELECT 1 FROM form_submissions s WHERE s.form_template_id = f.id AND s.client_id = c.id) AS submitted
                 FROM form_templates f
                 JOIN users u ON u.id = f.user_id
                 JOIN clients c ON c.id = (SELECT MIN(c2.id) FROM clients c2 WHERE c2.user_id = f.user_id AND c2.client_user_id = ?)
                 WHERE f.status = 'published'
                 ORDER BY f.created_at DESC, f.id DESC"
            );
            $stmt->execute([$userId]);
            return $stmt->fetchAll();
        }
        $where  = $role === 'admin' ? '1=1' : 'f.user_id = ?';
        $stmt = $this->db->prepare(
            "SELECT f.id, f.title, f.description, f.status, f.created_at, u.name AS owner_name,
                    (SELECT COUNT(*) FROM form_submissions s WHERE s.form_template_id = f.id) AS responses
             FROM form_templates f
             JOIN users u ON u.id = f.user_id
             WHERE $where
             ORDER BY f.created_at DESC, f.id DESC"
        );
        $stmt->execute($role === 'admin' ? [] : [$userId]);
        return $stmt->fetchAll();
    }

    /**
     * One form the caller may see, with 'fields' decoded; null otherwise.
     * For clients it also carries 'client_id' (their client record with this freelancer) and 'submitted'.
     */
    public function findFor(int $id, int $userId, string $role): ?array {
        if (self::isClientRole($role)) {
            $stmt = $this->db->prepare(
                "SELECT f.*, u.name AS owner_name, c.id AS client_id,
                        EXISTS(SELECT 1 FROM form_submissions s WHERE s.form_template_id = f.id AND s.client_id = c.id) AS submitted
                 FROM form_templates f
                 JOIN users u ON u.id = f.user_id
                 JOIN clients c ON c.id = (SELECT MIN(c2.id) FROM clients c2 WHERE c2.user_id = f.user_id AND c2.client_user_id = ?)
                 WHERE f.id = ? AND f.status = 'published'"
            );
            $stmt->execute([$userId, $id]);
        } else {
            $stmt = $this->db->prepare(
                "SELECT f.*, u.name AS owner_name FROM form_templates f JOIN users u ON u.id = f.user_id
                 WHERE f.id = ?" . ($role === 'admin' ? '' : ' AND f.user_id = ?')
            );
            $stmt->execute($role === 'admin' ? [$id] : [$id, $userId]);
        }
        $form = $stmt->fetch();
        if (!$form) {
            return null;
        }
        $form['fields'] = json_decode($form['schema_json'], true)['fields'] ?? [];
        unset($form['schema_json']);
        return $form;
    }

    public function setStatus(int $id, string $status): void {
        $this->db->prepare('UPDATE form_templates SET status = ? WHERE id = ?')->execute([$status, $id]);
    }

    public function delete(int $id): void {
        $this->db->prepare('DELETE FROM form_templates WHERE id = ?')->execute([$id]);
    }

    /**
     * Store a client's answers (already checked by FormSchema::answers()) for a form from findFor().
     * Returns false if this client already answered. Notifies the form's owner.
     */
    public function submit(array $form, array $answers, string $clientName): bool {
        try {
            $this->db->prepare(
                'INSERT INTO form_submissions (form_template_id, client_id, response_json) VALUES (?, ?, ?)'
            )->execute([(int)$form['id'], (int)$form['client_id'], json_encode($answers, JSON_UNESCAPED_UNICODE)]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') { // unique (form, client): already submitted
                return false;
            }
            throw $e;
        }
        (new Notification())->create((int)$form['user_id'], 'form_submitted', 'New form response',
            "$clientName answered \"{$form['title']}\".", 'forms/view?id=' . (int)$form['id'], 'form', (int)$form['id']);
        return true;
    }

    /** Responses to one form (caller has checked it may manage the form). */
    public function submissions(int $formId): array {
        $stmt = $this->db->prepare(
            "SELECT s.id, s.response_json, s.submitted_at, c.name AS client_name, c.company_name
             FROM form_submissions s LEFT JOIN clients c ON c.id = s.client_id
             WHERE s.form_template_id = ? ORDER BY s.submitted_at DESC, s.id DESC"
        );
        $stmt->execute([$formId]);
        return array_map(function (array $r): array {
            $r['answers'] = json_decode($r['response_json'], true) ?: [];
            unset($r['response_json']);
            return $r;
        }, $stmt->fetchAll());
    }
}
