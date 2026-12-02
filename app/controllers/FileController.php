<?php
// app/controllers/FileController.php — Project Files: library, upload, preview, download, sharing
//
// Every action re-loads the file through ProjectFile::findById(), whose SQL applies
// the role/project/visibility rules, so guessing an id never reveals a file.

require_once __DIR__ . '/../models/ProjectFile.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/FileUpload.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';

class FileController {
    use JsonResponder;

    private const NAME_MAX        = 150;
    private const DESCRIPTION_MAX = 500;

    private ProjectFile $model;

    public function __construct() {
        $this->model = new ProjectFile();
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    /**
     * GET /files — stats, filters, search, sort, pagination
     */
    public function index(): void {
        $this->requireLogin();

        $userId = Auth::id();
        $role   = Auth::role();

        $get     = fn(string $k): string => trim((string)($_GET[$k] ?? ''));
        $filters = [
            'search'      => mb_substr($get('search'), 0, 100),
            'project_id'  => max(0, (int)$get('project_id')),
            'category'    => isset(ProjectFile::CATEGORIES[$get('category')]) ? $get('category') : '',
            'type'        => isset(ProjectFile::TYPES[$get('type')]) ? $get('type') : '',
            'visibility'  => isset(ProjectFile::VISIBILITY[$get('visibility')]) ? $get('visibility') : '',
            'uploaded_by' => max(0, (int)$get('uploaded_by')),
            'sort'        => isset(ProjectFile::SORTS[$get('sort')]) ? $get('sort') : 'newest',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        $stats     = $this->model->getStats($userId, $role);
        $result    = $this->model->getAll($userId, $role, $filters, $page);
        $files     = $result['rows'];
        $total     = $result['total'];
        $pages     = max(1, (int)ceil($total / ProjectFile::PER_PAGE));
        $options   = $this->model->getFilterOptions($userId, $role);
        $canUpload = (bool)$this->model->getUploadProjects($userId, $role);
        $isClient  = ProjectFile::isClientRole($role);

        require __DIR__ . '/../views/files/index.php';
    }

    /**
     * GET /files/upload — upload form (?project_id= preselects)
     */
    public function create(): void {
        $this->requireLogin();
        $projects = $this->uploadProjectsOrDeny();

        $errors = [];
        $old    = [
            'project_id'  => (string)($_GET['project_id'] ?? (count($projects) === 1 ? $projects[0]['id'] : '')),
            'category'    => 'documents',
            'description' => '',
            'visibility'  => 'private',
        ];
        $isClient = ProjectFile::isClientRole(Auth::role());

        require __DIR__ . '/../views/files/upload.php';
    }

    /**
     * GET /files/view?id= — preview, details, management forms, activity
     */
    public function view(): void {
        $this->requireLogin();

        $file      = $this->findOrFail((int)($_GET['id'] ?? 0));
        $userId    = Auth::id();
        $role      = Auth::role();
        $canManage = ProjectFile::canManage($file, $userId, $role);
        $canShare  = ProjectFile::canShare($file, $userId, $role);
        $canDelete = ProjectFile::canDelete($file, $userId, $role);
        $activity  = $canManage || $role === 'admin' ? $this->model->getActivity((int)$file['id']) : [];

        require __DIR__ . '/../views/files/view.php';
    }

    /**
     * GET /files/preview?id= — inline stream for images and PDFs only
     */
    public function preview(): void {
        $this->requireLogin();
        $file = $this->findOrFail((int)($_GET['id'] ?? 0));
        if (ProjectFile::previewKind($file['file_type']) === null) {
            $this->deny('This file type cannot be previewed. Please download it instead.', 415, 'files/view?id=' . (int)$file['id']);
        }
        FileUpload::send($file['file_path'], $file['original_filename'], $file['file_type'], true);
    }

    /**
     * GET /files/download?id=
     */
    public function download(): void {
        $this->requireLogin();
        $file = $this->findOrFail((int)($_GET['id'] ?? 0));
        $this->model->logDownload($file, Auth::id());
        FileUpload::send($file['file_path'], $file['original_filename'], $file['file_type']);
    }

    // ── Actions ───────────────────────────────────────────────────────────────

    /**
     * POST /files/upload — one or more files (files[])
     */
    public function store(): void {
        $this->requireLogin();
        // post_max_size overflow empties $_POST (and the CSRF token) — explain it instead of failing CSRF.
        if (empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
            $this->respond(false, 'The upload is larger than the server allows (' . ini_get('post_max_size') . ' in total).', 'files/upload', 413);
        }
        $this->requirePost('files/upload');
        $projects = $this->uploadProjectsOrDeny();

        $old = [
            'project_id'  => (string)($_POST['project_id'] ?? ''),
            'category'    => (string)($_POST['category'] ?? ''),
            'description' => trim((string)($_POST['description'] ?? '')),
            'visibility'  => (string)($_POST['visibility'] ?? ''),
        ];
        $files = $this->uploadedFiles();

        $errors = [];
        if ((int)$old['project_id'] <= 0) {
            $errors[] = 'Please choose a project.';
        }
        if (!isset(ProjectFile::CATEGORIES[$old['category']])) {
            $errors[] = 'Please choose a category.';
        }
        if (!isset(ProjectFile::VISIBILITY[$old['visibility']])) {
            $old['visibility'] = 'private';
        }
        if (mb_strlen($old['description']) > self::DESCRIPTION_MAX) {
            $errors[] = 'The description can be at most ' . self::DESCRIPTION_MAX . ' characters.';
        }
        if (!$files) {
            $errors[] = 'Please choose at least one file.';
        } elseif (count($files) > ProjectFile::MAX_FILES) {
            $errors[] = 'You can upload at most ' . ProjectFile::MAX_FILES . ' files at once.';
        }

        if (!$errors) {
            try {
                $count = $this->model->upload(
                    (int)$old['project_id'], Auth::id(), Auth::role(), $files,
                    $old['category'], $old['description'] !== '' ? $old['description'] : null, $old['visibility']
                );
                $this->respond(true, $count === 1 ? 'File uploaded.' : "$count files uploaded.",
                    'files?project_id=' . (int)$old['project_id']);
            } catch (InvalidArgumentException $e) {
                $errors[] = $e->getMessage();
            } catch (Throwable $e) {
                error_log('File upload failed: ' . $e->getMessage());
                $errors[] = 'The upload failed. Please try again.';
            }
        }

        if ($this->isAjax()) {
            $this->json(['success' => false, 'message' => implode(' ', $errors)], 422);
        }
        $isClient = ProjectFile::isClientRole(Auth::role());
        require __DIR__ . '/../views/files/upload.php';
    }

    /**
     * POST /files/update — rename, category, description (project freelancer)
     */
    public function update(): void {
        $this->requireLogin();
        $this->requirePost('files');

        $id   = (int)($_POST['id'] ?? 0);
        $back = 'files/view?id=' . $id;
        $file = $this->findOrFail($id);
        if (!ProjectFile::canManage($file, Auth::id(), Auth::role())) {
            $this->deny('Only the project freelancer can edit this file.', 403, $back);
        }

        $name        = trim((string)($_POST['name'] ?? ''));
        $category    = (string)($_POST['category'] ?? '');
        $description = trim((string)($_POST['description'] ?? ''));

        if ($name === '' || mb_strlen($name) > self::NAME_MAX || preg_match('#[\\\\/:*?"<>|\x00-\x1F\x7F]#u', $name)) {
            $this->respond(false, 'The name must be 1–' . self::NAME_MAX . ' characters and cannot contain \\ / : * ? " < > |.', $back, 422);
        }
        if (!isset(ProjectFile::CATEGORIES[$category])) {
            $this->respond(false, 'Please choose a valid category.', $back, 422);
        }
        if (mb_strlen($description) > self::DESCRIPTION_MAX) {
            $this->respond(false, 'The description can be at most ' . self::DESCRIPTION_MAX . ' characters.', $back, 422);
        }

        $ok = $this->model->updateDetails($id, Auth::id(), $name, $category, $description !== '' ? $description : null);
        $this->respond($ok, $ok ? 'File details saved.' : 'This file could not be updated.', $back, $ok ? 200 : 403);
    }

    /**
     * POST /files/visibility — share with the client or make private
     */
    public function visibility(): void {
        $this->requireLogin();
        $this->requirePost('files');

        $id         = (int)($_POST['id'] ?? 0);
        $visibility = (string)($_POST['visibility'] ?? '');
        $back       = $this->returnPath('files/view?id=' . $id);

        if (!isset(ProjectFile::VISIBILITY[$visibility])) {
            $this->respond(false, 'Invalid visibility.', $back, 422);
        }
        $file = $this->findOrFail($id);
        if (!ProjectFile::canShare($file, Auth::id(), Auth::role())) {
            $this->deny('Only the freelancer who uploaded this file can change who sees it.', 403, $back);
        }

        $this->model->setVisibility($id, Auth::id(), $visibility);
        $this->respond(true, $visibility === 'shared'
            ? 'File shared with ' . $file['client_name'] . '.'
            : 'File is now private.', $back);
    }

    /**
     * POST /files/delete
     */
    public function delete(): void {
        $this->requireLogin();
        $this->requirePost('files');

        $id   = (int)($_POST['id'] ?? 0);
        $back = $this->returnPath('files');
        $this->findOrFail($id);

        $ok = $this->model->delete($id, Auth::id(), Auth::role());
        $this->respond($ok, $ok ? 'File deleted.' : 'You do not have permission to delete this file.',
            $ok ? $back : 'files/view?id=' . $id, $ok ? 200 : 403);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findOrFail(int $id): array {
        $file = $id > 0 ? $this->model->findById($id, Auth::id(), Auth::role()) : null;
        if (!$file) {
            // Same answer for "missing" and "not yours", so ids can't be probed.
            $this->deny('File not found.', 404, 'files');
        }
        return $file;
    }

    private function uploadProjectsOrDeny(): array {
        $projects = $this->model->getUploadProjects(Auth::id(), Auth::role());
        if (!$projects) {
            $this->deny('You have no projects to upload files to.', 403, 'files');
        }
        return $projects;
    }

    /** $_FILES['files'] (multiple) as a list of single-file arrays, skipping empty slots. */
    private function uploadedFiles(): array {
        $raw = $_FILES['files'] ?? null;
        if (!is_array($raw) || !is_array($raw['name'] ?? null)) {
            return [];
        }
        $files = [];
        foreach (array_keys($raw['name']) as $i) {
            if (($raw['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            $files[] = array_combine(array_keys($raw), array_column($raw, $i));
        }
        return $files;
    }

    /** Where to go after a list action: the posted list URL, if it is a /files URL. */
    private function returnPath(string $fallback): string {
        $return = (string)($_POST['return'] ?? '');
        return preg_match('#^files(\?[\w=&%.+\-]*)?$#', $return) ? $return : $fallback;
    }
}
