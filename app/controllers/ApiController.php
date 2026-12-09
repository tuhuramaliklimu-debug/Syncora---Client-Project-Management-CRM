<?php
// app/controllers/ApiController.php — JSON API (PRD §9) for Fetch callers.
//
// Uses the logged-in session. Writes need the CSRF token in an X-CSRF-Token header
// (or csrf_token in the body). Bodies may be JSON or form-encoded.
// Every read and write goes through the same models as the web pages, so the
// role and ownership checks are the same SQL.

require_once __DIR__ . '/../helpers/Auth.php';

class ApiController {
    private const TASK_STATUSES   = ['to_do', 'in_progress', 'completed'];
    private const TASK_PRIORITIES = ['low', 'medium', 'high'];
    private const CLIENT_STATUSES = ['active', 'inactive', 'archived'];

    // ── Clients ───────────────────────────────────────────────────────────────

    /** GET /api/clients?search=&status=&page= */
    public function clients(): never {
        $this->requireStaff();
        $page = (new Client())->getAll(Auth::id(), Auth::role(), $this->query('search'), $this->query('status'), $this->page());
        $this->sendPage($page, fn($c) => $this->publicClient($c));
    }

    /** POST /api/clients */
    public function createClient(): never {
        $this->requireStaff();
        $in = $this->input();

        $name   = trim((string)($in['name'] ?? ''));
        $email  = trim((string)($in['email'] ?? ''));
        $status = (string)($in['status'] ?? 'active');

        $errors = [];
        if ($name === '' || strlen($name) > 100) {
            $errors['name'] = 'Name is required, up to 100 characters.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 150) {
            $errors['email'] = 'A valid email address is required, up to 150 characters.';
        }
        if (!in_array($status, self::CLIENT_STATUSES, true)) {
            $errors['status'] = 'Status must be active, inactive or archived.';
        }
        $this->failIf($errors);

        $model = new Client();
        // client_user_id is not accepted here: portal logins are linked by invite.
        $id = $model->create([
            'user_id'      => Auth::id(),
            'name'         => $name,
            'company_name' => trim((string)($in['company_name'] ?? '')),
            'email'        => $email,
            'phone'        => trim((string)($in['phone'] ?? '')),
            'address'      => trim((string)($in['address'] ?? '')),
            'website'      => trim((string)($in['website'] ?? '')),
            'notes'        => trim((string)($in['notes'] ?? '')),
            'status'       => $status,
        ]);
        $this->send(['data' => $this->publicClient($model->findById($id, Auth::id(), Auth::role()))], 201);
    }

    // ── Projects ──────────────────────────────────────────────────────────────

    /** GET /api/projects?search=&status=&client_id=&page= (clients see only their own) */
    public function projects(): never {
        $this->requireLogin();
        $page = (new Project())->getAll(
            Auth::id(), Auth::role(), $this->query('search'), $this->query('status'),
            ((int)($_GET['client_id'] ?? 0)) ?: null, 'created_at', 'DESC', $this->page()
        );
        $this->sendPage($page);
    }

    // ── Tasks ─────────────────────────────────────────────────────────────────

    /** GET /api/tasks?search=&status=&priority=&project_id=&page= */
    public function tasks(): never {
        $this->requireLogin();
        $page = (new Task())->getAll(
            Auth::id(), Auth::role(), $this->query('search'), $this->query('status'), $this->query('priority'),
            ((int)($_GET['project_id'] ?? 0)) ?: null, $this->page()
        );
        $this->sendPage($page);
    }

    /** POST /api/tasks */
    public function createTask(): never {
        $this->requireStaff();
        $model = new Task();
        $data  = $this->validTask($model, $this->input(), [
            'title' => '', 'description' => '', 'priority' => 'medium', 'status' => 'to_do',
            'due_date' => null, 'project_id' => null, 'assigned_to' => null,
        ]);
        $id = $model->create($data);
        $this->send(['data' => $model->findById($id, Auth::id(), Auth::role())], 201);
    }

    /** PATCH /api/tasks/{id} — only the fields sent change */
    public function updateTask(string $id): never {
        $this->requireStaff();
        $model = new Task();
        $task  = $this->findTask($model, (int)$id);
        $data  = $this->validTask($model, $this->input(), $task);
        $model->update((int)$id, Auth::id(), Auth::role(), $data);
        $this->send(['data' => $model->findById((int)$id, Auth::id(), Auth::role())]);
    }

    /** DELETE /api/tasks/{id} */
    public function deleteTask(string $id): never {
        $this->requireStaff();
        $model = new Task();
        $this->findTask($model, (int)$id);
        $model->delete((int)$id, Auth::id(), Auth::role());
        $this->send(['data' => ['id' => (int)$id, 'deleted' => true]]);
    }

    // ── ScopeGuard ────────────────────────────────────────────────────────────

    /** POST /api/scope-requests — client raises a change request (attachments: use the web form) */
    public function createScopeRequest(): never {
        $this->requireLogin();
        if (!ScopeRequest::isClientRole(Auth::role())) {
            $this->fail(403, 'Only clients can submit change requests.');
        }
        $in = $this->input();

        $projectId   = (int)($in['project_id'] ?? 0);
        $title       = trim((string)($in['title'] ?? ''));
        $description = trim((string)($in['description'] ?? ''));
        $reason      = trim((string)($in['reason'] ?? ''));

        $this->failIf(ScopeGuardController::validateRequest($title, $description, $reason));

        $model = new ScopeRequest();
        $id = $model->create($projectId, Auth::id(), $title, $description, $reason, null);
        if ($id === null) {
            $this->fail(422, 'Please choose one of your active projects.', ['project_id' => 'Not one of your active projects.']);
        }
        $this->send(['data' => $model->findById($id, Auth::id(), Auth::role())], 201);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    /**
     * Merge $in over $base and check it. Missing keys keep $base's value (PATCH).
     * Bad values are rejected here; the web form quietly falls back to defaults instead.
     */
    private function validTask(Task $model, array $in, array $base): array {
        $get = fn(string $k) => array_key_exists($k, $in) ? $in[$k] : ($base[$k] ?? null);

        $data = [
            'title'       => trim((string)$get('title')),
            'description' => trim((string)$get('description')),
            'priority'    => (string)$get('priority'),
            'status'      => (string)$get('status'),
            'due_date'    => ($d = trim((string)$get('due_date'))) === '' ? null : $d,
            'project_id'  => ((int)$get('project_id')) ?: null,
            'assigned_to' => ((int)$get('assigned_to')) ?: null,
        ];

        $errors = [];
        if ($data['title'] === '' || strlen($data['title']) > 200) {
            $errors['title'] = 'Title is required, up to 200 characters.';
        }
        if (!in_array($data['priority'], self::TASK_PRIORITIES, true)) {
            $errors['priority'] = 'Priority must be low, medium or high.';
        }
        if (!in_array($data['status'], self::TASK_STATUSES, true)) {
            $errors['status'] = 'Status must be to_do, in_progress or completed.';
        }
        if ($data['due_date'] !== null) {
            $dt = DateTime::createFromFormat('!Y-m-d', $data['due_date']);
            if (!$dt || $dt->format('Y-m-d') !== $data['due_date']) {
                $errors['due_date'] = 'Due date must be YYYY-MM-DD.';
            }
        }
        $projectIds = array_map('intval', array_column($model->getUserProjects(Auth::id(), Auth::role()), 'id'));
        if ($data['project_id'] !== null && !in_array($data['project_id'], $projectIds, true)) {
            $errors['project_id'] = 'Not one of your projects.';
        }
        $userIds = array_map('intval', array_column($model->getAssignableUsers(), 'id'));
        if ($data['assigned_to'] !== null && !in_array($data['assigned_to'], $userIds, true)) {
            $errors['assigned_to'] = 'This user cannot be assigned tasks.';
        }
        $this->failIf($errors);
        return $data;
    }

    private function findTask(Task $model, int $id): array {
        // findById is scoped to what this user may see, so "not yours" and "missing" look the same.
        return $model->findById($id, Auth::id(), Auth::role()) ?? $this->fail(404, 'Task not found.');
    }

    /** Drop columns an API caller must never see. */
    private function publicClient(?array $c): ?array {
        unset($c['invite_token'], $c['invite_expires_at']);
        return $c;
    }

    /** Logged in; writes (any method but GET) also need a valid CSRF token. */
    private function requireLogin(): void {
        if (!Auth::check()) {
            $this->fail(401, 'Please log in.');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
            $sent  = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($this->input()['csrf_token'] ?? '');
            $token = $_SESSION['csrf_token'] ?? '';
            if ($token === '' || !is_string($sent) || !hash_equals($token, $sent)) {
                $this->fail(403, 'Invalid CSRF token. Send it in the X-CSRF-Token header.');
            }
        }
    }

    /** Freelancers and admins only (clients have read-only task access and no client directory). */
    private function requireStaff(): void {
        $this->requireLogin();
        if (!in_array(Auth::role(), ['freelancer', 'admin'], true)) {
            $this->fail(403, 'Your account cannot do this.');
        }
    }

    /** JSON or form body; PATCH/DELETE bodies are not in $_POST, so parse them here. */
    private function input(): array {
        static $in = null;
        if ($in === null) {
            $raw = file_get_contents('php://input');
            if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
                $in = json_decode($raw, true);
                if (!is_array($in)) {
                    $in = [];
                    if (trim($raw) !== '') {
                        $this->fail(400, 'The request body is not valid JSON.');
                    }
                }
            } elseif ($_POST) {
                $in = $_POST;
            } else {
                parse_str($raw, $in);
            }
        }
        return $in;
    }

    private function query(string $key): ?string {
        $v = trim((string)($_GET[$key] ?? ''));
        return $v === '' ? null : $v;
    }

    private function page(): int {
        return max(1, (int)($_GET['page'] ?? 1));
    }

    private function sendPage(array $page, ?callable $map = null): never {
        $this->send([
            'data' => $map ? array_map($map, $page['rows']) : $page['rows'],
            'meta' => ['page' => $page['page'], 'pages' => $page['pages'], 'per_page' => $page['per'], 'total' => $page['total']],
        ]);
    }

    private function failIf(array $errors): void {
        if ($errors) {
            $this->fail(422, 'Please fix the highlighted fields.', $errors);
        }
    }

    private function fail(int $status, string $message, array $errors = []): never {
        $this->send(['error' => $message] + ($errors ? ['errors' => $errors] : []), $status);
    }

    private function send(array $payload, int $status = 200): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }
}
