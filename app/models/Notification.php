<?php
// app/models/Notification.php — In-app notifications shown in the top bar

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/Mailer.php';

class Notification {
    /** Types that email themselves right away (so the caller can report the result); not queued again. */
    private const SELF_EMAILED_TYPES = ['invoice_reminder'];

    /** Notification ids to email when the request ends. */
    private static array $emailQueue = [];

    private PDO $db;

    public function __construct() {
        $this->db = Database::connect();
    }

    /**
     * Queue a notification. Runs on the shared connection, so it joins any
     * transaction the caller has open. The recipient also gets it by email
     * (when MAIL_* is configured) once the request has finished.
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

        if (!in_array($type, self::SELF_EMAILED_TYPES, true) && Mailer::isConfigured()) {
            if (!self::$emailQueue) {
                register_shutdown_function([self::class, 'flushEmails']);
            }
            self::$emailQueue[] = (int)$this->db->lastInsertId();
        }
    }

    /**
     * Email every queued notification. Runs at shutdown, i.e. after the caller's
     * transaction committed; a row that was rolled back no longer exists and is skipped.
     * shortcut: sent inline at the end of the request (the user waits ~1s per email); move to a queue table + cron if volume grows.
     */
    public static function flushEmails(): void {
        $ids = self::$emailQueue;
        self::$emailQueue = [];
        $db = Database::connect();
        if (!$ids || $db->inTransaction()) {
            return; // request died mid-transaction: nothing is committed, so nothing to announce
        }
        $stmt = $db->prepare(
            "SELECT n.title, n.message, n.link, u.name, u.email
             FROM notifications n JOIN users u ON u.id = n.user_id
             WHERE n.id = ? AND u.status = 'active'"
        );
        foreach ($ids as $id) {
            try {
                $stmt->execute([$id]);
                if ($row = $stmt->fetch()) {
                    self::sendEmail($row['email'], $row['name'], $row['title'], $row['message'], $row['link']);
                }
            } catch (Throwable $e) {
                error_log('[Notification email] ' . $e->getMessage());
            }
        }
    }

    /** One email in the shared Syncora layout. Returns false when mail is off or delivery failed. */
    public static function sendEmail(string $toEmail, string $toName, string $title, ?string $message, ?string $link): bool {
        $url  = $link ? Mailer::url($link) : null;
        $e    = fn(string $s) => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
        $text = "Hi $toName,\n\n$title\n" . ($message ? "\n$message\n" : '') . ($url ? "\nOpen in Syncora: $url\n" : '') . "\n— Syncora";
        $html = '<div style="font-family:Arial,sans-serif;color:#263445;max-width:520px">'
              . '<h2 style="font-size:18px;color:#263445">' . $e($title) . '</h2>'
              . '<p>Hi ' . $e($toName) . ',</p>'
              . ($message ? '<p>' . nl2br($e($message)) . '</p>' : '')
              . ($url ? '<p><a href="' . $e($url) . '" style="display:inline-block;background:#7FABD6;color:#1F2B3A;'
                      . 'padding:10px 18px;border-radius:8px;text-decoration:none;font-weight:bold">Open in Syncora</a></p>' : '')
              . '<p style="color:#687586;font-size:12px">You received this because you have a Syncora account.</p></div>';

        return Mailer::send($toEmail, $toName, $title, $text, $html);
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
