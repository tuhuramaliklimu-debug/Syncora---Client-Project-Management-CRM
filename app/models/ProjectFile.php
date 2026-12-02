<?php
// app/models/ProjectFile.php — Project file library: listing, sharing, renaming, deletion, activity
//
// Access rules (enforced in SQL on every read and write, never only by the UI):
//   admin       read-only, all files (same policy as ScopeGuard and Invoices)
//   freelancer  every file on projects they own; manages them; shares their own uploads
//   client      files on their assigned projects that are shared, or that they uploaded;
//               may delete only their own uploads
// File bytes live in storage/uploads/projects/<project_id>/ (see FileUpload).

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../helpers/FileUpload.php';

class ProjectFile {
    private PDO $db;

    public const CATEGORIES = [
        'documents'    => 'Documents',
        'designs'      => 'Designs',
        'images'       => 'Images',
        'requirements' => 'Requirements',
        'reports'      => 'Reports',
        'deliverables' => 'Deliverables',
        'other'        => 'Other',
    ];

    /** Filter key => [label, extensions, icon]. */
    public const TYPES = [
        'pdf'          => ['PDF', ['pdf'], 'bi-file-earmark-pdf'],
        'document'     => ['Document', ['doc', 'docx', 'txt'], 'bi-file-earmark-text'],
        'spreadsheet'  => ['Spreadsheet', ['xls', 'xlsx', 'csv'], 'bi-file-earmark-spreadsheet'],
        'presentation' => ['Presentation', ['ppt', 'pptx'], 'bi-file-earmark-slides'],
        'image'        => ['Image', ['png', 'jpg', 'jpeg', 'webp', 'gif'], 'bi-file-earmark-image'],
        'archive'      => ['ZIP archive', ['zip'], 'bi-file-earmark-zip'],
    ];

    public const VISIBILITY = ['private' => 'Private', 'shared' => 'Shared'];

    public const SORTS = [
        'newest'   => 'Newest first',
        'oldest'   => 'Oldest first',
        'name'     => 'Filename A–Z',
        'largest'  => 'Largest file',
        'smallest' => 'Smallest file',
    ];

    public const ACTIONS = [
        'file_uploaded'     => ['Uploaded', 'bi-cloud-arrow-up'],
        'file_downloaded'   => ['Downloaded', 'bi-download'],
        'file_renamed'      => ['Renamed', 'bi-input-cursor-text'],
        'file_updated'      => ['Details updated', 'bi-pencil'],
        'file_shared'       => ['Shared with client', 'bi-people'],
        'file_made_private' => ['Made private', 'bi-lock'],
        'file_deleted'      => ['Deleted', 'bi-trash'],
    ];

    public const PER_PAGE  = 12;
    public const MAX_FILES = 10; // per upload

    private const EXT_SQL = "LOWER(SUBSTRING_INDEX(pf.stored_filename, '.', -1))";

    private const FROM = "FROM project_files pf
                          JOIN projects p ON p.id = pf.project_id
                          JOIN clients c  ON c.id = p.client_id
                          JOIN users u    ON u.id = pf.uploaded_by";

    public function __construct() {
        $this->db = Database::connect();
    }

    // ── Static helpers ────────────────────────────────────────────────────────

    public static function isClientRole(string $role): bool {
        return $role === 'client' || $role === 'customer';
    }

    /** Per-file upload limit: FILES_MAX_MB in .env, default 10 MB. */
    public static function maxBytes(): int {
        return max(1, (int)(getenv('FILES_MAX_MB') ?: 10)) * 1024 * 1024;
    }

    /** [label, icon, type key] for a stored file name. */
    public static function typeInfo(string $storedName): array {
        $ext = strtolower(pathinfo($storedName, PATHINFO_EXTENSION));
        foreach (self::TYPES as $key => [$label, $extensions, $icon]) {
            if (in_array($ext, $extensions, true)) {
                return [$label, $icon, $key];
            }
        }
        return [strtoupper($ext) ?: 'File', 'bi-file-earmark', 'other'];
    }

    public static function previewKind(string $mime): ?string {
        if ($mime === 'application/pdf') return 'pdf';
        return in_array($mime, FileUpload::INLINE_MIMES, true) ? 'image' : null;
    }

    public static function formatSize(int $bytes): string {
        if ($bytes < 1024) return $bytes . ' B';
        if ($bytes < 1048576) return round($bytes / 1024, 1) . ' KB';
        if ($bytes < 1073741824) return round($bytes / 1048576, 1) . ' MB';
        return round($bytes / 1073741824, 2) . ' GB';
    }

    // ── Access scope ──────────────────────────────────────────────────────────

    /**
     * SQL condition (and params) limiting rows to files the user may see.
     * Expects project_files `pf`, projects `p`, clients `c`.
     */
    private function scopeCondition(int $userId, string $role): array {
        if ($role === 'admin') {
            return ['1=1', []];
        }
        if ($role === 'freelancer') {
            return ['p.user_id = :scope_uid', [':scope_uid' => $userId]];
        }
        if (self::isClientRole($role)) {
            return [
                "c.client_user_id = :scope_uid AND (pf.visibility = 'shared' OR pf.uploaded_by = :scope_uid2)",
                [':scope_uid' => $userId, ':scope_uid2' => $userId],
            ];
        }
        return ['1=0', []];
    }

    // ── Queries ───────────────────────────────────────────────────────────────

    public function getStats(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        $params[':me'] = $userId;

        $stmt = $this->db->prepare(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(pf.file_size), 0) AS bytes,
                    COALESCE(SUM(pf.uploaded_by = :me), 0) AS mine,
                    COALESCE(SUM(pf.visibility = 'shared'), 0) AS shared
             " . self::FROM . " WHERE $where"
        );
        $stmt->execute($params);
        return array_map('intval', $stmt->fetch());
    }

    public function getAll(int $userId, string $role, array $filters, int $page = 1): array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        $conditions = [$where];

        if (!empty($filters['project_id'])) {
            $conditions[] = 'pf.project_id = :project_id';
            $params[':project_id'] = (int)$filters['project_id'];
        }
        if (isset(self::CATEGORIES[$filters['category'] ?? ''])) {
            $conditions[] = 'pf.category = :category';
            $params[':category'] = $filters['category'];
        }
        if (isset(self::TYPES[$filters['type'] ?? ''])) {
            // Extensions come from the TYPES constant, never from the request.
            $list = "'" . implode("','", self::TYPES[$filters['type']][1]) . "'";
            $conditions[] = self::EXT_SQL . " IN ($list)";
        }
        if (isset(self::VISIBILITY[$filters['visibility'] ?? ''])) {
            $conditions[] = 'pf.visibility = :visibility';
            $params[':visibility'] = $filters['visibility'];
        }
        if (!empty($filters['uploaded_by'])) {
            $conditions[] = 'pf.uploaded_by = :uploaded_by';
            $params[':uploaded_by'] = (int)$filters['uploaded_by'];
        }
        if (($filters['search'] ?? '') !== '') {
            $conditions[] = '(pf.original_filename LIKE :s1 OR p.title LIKE :s2 OR pf.description LIKE :s3)';
            $term = '%' . addcslashes($filters['search'], '%_\\') . '%';
            $params += [':s1' => $term, ':s2' => $term, ':s3' => $term];
        }

        $from = self::FROM . ' WHERE ' . implode(' AND ', $conditions);

        $count = $this->db->prepare("SELECT COUNT(*) $from");
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $order = match ($filters['sort'] ?? 'newest') {
            'oldest'   => 'pf.created_at ASC, pf.id ASC',
            'name'     => 'pf.original_filename ASC, pf.id ASC',
            'largest'  => 'pf.file_size DESC, pf.id DESC',
            'smallest' => 'pf.file_size ASC, pf.id ASC',
            default    => 'pf.created_at DESC, pf.id DESC',
        };
        $offset = (max(1, $page) - 1) * self::PER_PAGE;

        $stmt = $this->db->prepare(
            "SELECT pf.id, pf.project_id, pf.uploaded_by, pf.original_filename, pf.stored_filename,
                    pf.file_size, pf.file_type, pf.category, pf.visibility, pf.created_at,
                    p.title AS project_title, p.user_id AS freelancer_id, u.name AS uploader_name
             $from
             ORDER BY $order
             LIMIT " . self::PER_PAGE . " OFFSET $offset"
        );
        $stmt->execute($params);

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public function findById(int $id, int $userId, string $role): ?array {
        [$where, $params] = $this->scopeCondition($userId, $role);
        $params[':id'] = $id;

        $stmt = $this->db->prepare(
            "SELECT pf.*, p.title AS project_title, p.user_id AS freelancer_id,
                    c.name AS client_name, c.client_user_id,
                    u.name AS uploader_name, u.role AS uploader_role
             " . self::FROM . "
             WHERE pf.id = :id AND $where
             LIMIT 1"
        );
        $stmt->execute($params);
        return $stmt->fetch() ?: null;
    }

    /** Projects the user may upload to: the freelancer's own, or the client's assigned ones. */
    public function getUploadProjects(int $userId, string $role): array {
        if ($role === 'freelancer') {
            $where = 'p.user_id = :uid';
        } elseif (self::isClientRole($role)) {
            $where = 'c.client_user_id = :uid';
        } else {
            return [];
        }
        $stmt = $this->db->prepare(
            "SELECT p.id, p.title, c.name AS client_name
             FROM projects p JOIN clients c ON c.id = p.client_id
             WHERE $where ORDER BY p.title ASC"
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Projects (with visible file count/size, for the folder row) and uploaders in the user's visible files. */
    public function getFilterOptions(int $userId, string $role): array {
        [$where, $params] = $this->scopeCondition($userId, $role);

        $projects = $this->db->prepare(
            "SELECT p.id, p.title, COUNT(*) AS files, SUM(pf.file_size) AS bytes
             " . self::FROM . " WHERE $where GROUP BY p.id, p.title ORDER BY p.title"
        );
        $projects->execute($params);

        $uploaders = $this->db->prepare("SELECT DISTINCT u.id, u.name " . self::FROM . " WHERE $where ORDER BY u.name");
        $uploaders->execute($params);

        return ['projects' => $projects->fetchAll(), 'uploaders' => $uploaders->fetchAll()];
    }

    public function getActivity(int $fileId): array {
        $stmt = $this->db->prepare(
            "SELECT a.action, a.details, a.created_at, u.name AS user_name
             FROM activity_logs a
             LEFT JOIN users u ON u.id = a.user_id
             WHERE a.entity_type = 'project_file' AND a.entity_id = :id
             ORDER BY a.created_at DESC, a.id DESC
             LIMIT 50"
        );
        $stmt->execute([':id' => $fileId]);
        return $stmt->fetchAll();
    }

    // ── Permissions on a row loaded by findById()/getAll() ────────────────────

    public static function canManage(array $file, int $userId, string $role): bool {
        return $role === 'freelancer' && (int)$file['freelancer_id'] === $userId;
    }

    public static function canShare(array $file, int $userId, string $role): bool {
        return self::canManage($file, $userId, $role) && (int)$file['uploaded_by'] === $userId;
    }

    public static function canDelete(array $file, int $userId, string $role): bool {
        return self::canManage($file, $userId, $role)
            || ($role !== 'admin' && (int)$file['uploaded_by'] === $userId);
    }

    // ── Writes ────────────────────────────────────────────────────────────────

    /**
     * Validate, store and record uploaded files all-or-nothing: if any file is
     * rejected, no row is kept and no bytes stay on disk. Returns the number saved.
     *
     * @param array $files list of single-file $_FILES entries
     * @throws InvalidArgumentException with a user-facing message
     */
    public function upload(int $projectId, int $userId, string $role, array $files,
                           string $category, ?string $description, string $visibility): int {
        $allowed = array_map('intval', array_column($this->getUploadProjects($userId, $role), 'id'));
        if (!in_array($projectId, $allowed, true)) {
            throw new InvalidArgumentException('You cannot upload files to this project.');
        }
        // A client's upload is always visible to both sides of the project.
        if (self::isClientRole($role)) {
            $visibility = 'shared';
        }

        $stored = [];
        $this->db->beginTransaction();
        try {
            $insert = $this->db->prepare(
                "INSERT INTO project_files
                    (project_id, uploaded_by, original_filename, stored_filename, file_path,
                     file_size, file_type, category, description, visibility)
                 VALUES (:pid, :uid, :orig, :stored, :path, :size, :mime, :cat, :descr, :vis)"
            );
            foreach ($files as $file) {
                $saved = FileUpload::store($file, 'projects/' . $projectId, self::maxBytes());
                if ($saved === null) {
                    continue;
                }
                $stored[] = $saved['path'];
                $insert->execute([
                    ':pid' => $projectId, ':uid' => $userId,
                    ':orig' => $saved['original_name'], ':stored' => $saved['stored_name'],
                    ':path' => $saved['path'], ':size' => $saved['size'], ':mime' => $saved['mime'],
                    ':cat' => $category, ':descr' => $description, ':vis' => $visibility,
                ]);
                $this->log($userId, 'file_uploaded', (int)$this->db->lastInsertId(), $projectId,
                    ['name' => $saved['original_name'], 'visibility' => $visibility]);
            }
            if (!$stored) {
                throw new InvalidArgumentException('Please choose at least one file.');
            }
            $this->db->commit();
            return count($stored);
        } catch (Throwable $e) {
            $this->db->rollBack();
            array_walk($stored, fn($path) => FileUpload::delete($path));
            throw $e;
        }
    }

    /**
     * Rename (extension kept), recategorise and describe. Project freelancer only.
     */
    public function updateDetails(int $id, int $userId, string $baseName, string $category, ?string $description): bool {
        $file = $this->findById($id, $userId, 'freelancer');
        if (!$file) {
            return false;
        }

        $extension = strtolower(pathinfo($file['original_filename'], PATHINFO_EXTENSION));
        $newName   = $extension !== '' ? $baseName . '.' . $extension : $baseName;

        $this->db->prepare(
            "UPDATE project_files SET original_filename = :name, category = :cat, description = :descr WHERE id = :id"
        )->execute([':name' => $newName, ':cat' => $category, ':descr' => $description, ':id' => $id]);

        if ($newName !== $file['original_filename']) {
            $this->log($userId, 'file_renamed', $id, (int)$file['project_id'],
                ['from' => $file['original_filename'], 'to' => $newName]);
        }
        if ($category !== $file['category'] || $description !== $file['description']) {
            $this->log($userId, 'file_updated', $id, (int)$file['project_id'], ['category' => $category]);
        }
        return true;
    }

    /**
     * Share with / hide from the project client. Project freelancer, own uploads only.
     */
    public function setVisibility(int $id, int $userId, string $visibility): bool {
        $file = $this->findById($id, $userId, 'freelancer');
        if (!$file || (int)$file['uploaded_by'] !== $userId) {
            return false;
        }
        if ($file['visibility'] !== $visibility) {
            $this->db->prepare("UPDATE project_files SET visibility = :vis WHERE id = :id")
                ->execute([':vis' => $visibility, ':id' => $id]);
            $this->log($userId, $visibility === 'shared' ? 'file_shared' : 'file_made_private', $id,
                (int)$file['project_id'], ['name' => $file['original_filename']]);
        }
        return true;
    }

    /**
     * Delete the record, then the bytes. Returns false if the user may not delete it.
     */
    public function delete(int $id, int $userId, string $role): bool {
        $file = $this->findById($id, $userId, $role);
        if (!$file || !self::canDelete($file, $userId, $role)) {
            return false;
        }

        $this->db->beginTransaction();
        try {
            $this->db->prepare("DELETE FROM project_files WHERE id = :id")->execute([':id' => $id]);
            $this->log($userId, 'file_deleted', $id, (int)$file['project_id'], ['name' => $file['original_filename']]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        // Bytes go only after the row is gone, so a failed delete never leaves a dangling record.
        FileUpload::delete($file['file_path']);
        return true;
    }

    public function logDownload(array $file, int $userId): void {
        $this->log($userId, 'file_downloaded', (int)$file['id'], (int)$file['project_id'], []);
    }

    private function log(int $userId, string $action, int $fileId, int $projectId, array $details): void {
        $this->db->prepare(
            "INSERT INTO activity_logs (user_id, action, entity_type, entity_id, details, ip_address)
             VALUES (:uid, :action, 'project_file', :fid, :details, :ip)"
        )->execute([
            ':uid'     => $userId,
            ':action'  => $action,
            ':fid'     => $fileId,
            ':details' => json_encode(['project_id' => $projectId] + $details, JSON_UNESCAPED_UNICODE),
            ':ip'      => substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45) ?: null,
        ]);
    }
}
