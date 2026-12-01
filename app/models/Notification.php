<?php
// app/models/Notification.php — In-app notifications shown in the top bar

require_once __DIR__ . '/../config/Database.php';

class Notification {
    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Queue a notification. Runs on the shared connection, so it joins any
     * transaction the caller has open.
     */
    public function create(
        int $userId,
        string $type,
        string $title,
        ?string $message = null,
        ?string $link = null,
        ?string $entityType = null,
        ?int $entityId = null
    ): void {
        $this->db->prepare(
            "INSERT INTO notifications (user_id, type, title, message, link, entity_type, entity_id)
             VALUES (:user_id, :type, :title, :message, :link, :entity_type, :entity_id)"
        )->execute([
            ':user_id'     => $userId,
            ':type'        => $type,
            ':title'       => mb_substr($title, 0, 200),
            ':message'     => $message !== null ? mb_substr($message, 0, 500) : null,
            ':link'        => $link,
            ':entity_type' => $entityType,
            ':entity_id'   => $entityId,
        ]);
    }

    public function getRecent(int $userId, int $limit = 8): array {
        $stmt = $this->db->prepare(
            "SELECT id, type, title, message, link, read_at, created_at
             FROM notifications
             WHERE user_id = :uid
             ORDER BY created_at DESC, id DESC
             LIMIT " . max(1, $limit)
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    public function countUnread(int $userId): int {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND read_at IS NULL");
        $stmt->execute([':uid' => $userId]);
        return (int)$stmt->fetchColumn();
    }

    /**
     * Mark one of the user's notifications read and return it (null if it is not theirs).
     */
    public function markRead(int $id, int $userId): ?array {
        $stmt = $this->db->prepare("SELECT id, link FROM notifications WHERE id = :id AND user_id = :uid");
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $this->db->prepare("UPDATE notifications SET read_at = COALESCE(read_at, NOW()) WHERE id = :id")
            ->execute([':id' => $id]);
        return $row;
    }

    public function markAllRead(int $userId): void {
        $this->db->prepare("UPDATE notifications SET read_at = NOW() WHERE user_id = :uid AND read_at IS NULL")
            ->execute([':uid' => $userId]);
    }
}
