<?php
// app/controllers/TaskController.php — Manages task lifecycle (list, board, create, edit, toggle, delete, view)

require_once __DIR__ . '/../models/Task.php';
require_once __DIR__ . '/../helpers/Auth.php';

class TaskController {
    private Task $model;

    public function __construct() {
        $this->model = new Task();
    }

    /**
     * Guard: Ensure user is logged in
     */
    private function authorize(): void {
        Auth::start();
        if (!Auth::check()) {
            Auth::redirect('login');
        }
    }

    /**
     * Guard: clients have read-only access to tasks
     */
    private function authorizeWrite(): void {
        $this->authorize();
        $role = Auth::role();
        if ($role === 'client' || $role === 'customer') {
            Auth::setFlash('error', 'Client portal accounts have read-only access to tasks.');
            Auth::redirect('tasks');
        }
    }

    /** A submitted project_id must be one of the user's own projects (admins: any). */
    private function ownsProject(int $projectId): bool {
        $ids = array_column($this->model->getUserProjects(Auth::id(), Auth::role()), 'id');
        return in_array($projectId, array_map('intval', $ids), true);
    }

    /**
     * GET /tasks — Main tasks list and Kanban board
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim($_GET['search'] ?? '');
        $status    = trim($_GET['status'] ?? '');
        $priority  = trim($_GET['priority'] ?? '');
        $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
        $viewMode  = in_array($_GET['view'] ?? '', ['board', 'list'], true) ? $_GET['view'] : 'list';

        $stats    = $this->model->getStats($userId, $role);
        // The Kanban board shows every task; the list view is paginated.
        $pager    = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $priority ?: null, $projectId, $viewMode === 'board' ? 0 : max(1, (int)($_GET['page'] ?? 1)));
        $tasks    = $pager['rows'];
        $pager    = $viewMode === 'board' ? null : $pager;
        $projects = $this->model->getUserProjects($userId, $role);

        // Group tasks by status for Kanban Board view
        $boardTasks = [
            'to_do'       => [],
            'in_progress' => [],
            'completed'   => [],
        ];
        foreach ($tasks as $t) {
            $st = $t['status'] ?? 'to_do';
            if (isset($boardTasks[$st])) {
                $boardTasks[$st][] = $t;
            } else {
                $boardTasks['to_do'][] = $t;
            }
        }

        require __DIR__ . '/../views/tasks/index.php';
    }

    /**
     * GET /tasks/create — Show task creation form
     */
    public function create(): void {
        $this->authorizeWrite();

        $userId = Auth::id();
        $role   = Auth::role();

        $projects = $this->model->getUserProjects($userId, $role);
        $users    = $this->model->getAssignableUsers();
        $errors   = [];
        $old      = [
            'project_id'  => $_GET['project_id'] ?? '',
            'priority'    => 'medium',
            'status'      => 'to_do',
            'assigned_to' => $userId,
        ];

        require __DIR__ . '/../views/tasks/create.php';
    }

    /**
     * POST /tasks/create — Process task creation
     */
    public function store(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('tasks/create');
        }

        Auth::csrfCheck();

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = trim($_POST['priority'] ?? 'medium');
        $status      = trim($_POST['status'] ?? 'to_do');
        $dueDate     = trim($_POST['due_date'] ?? '');
        $projectId   = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
        $assignedTo  = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Task title is required.';
        } elseif (strlen($title) > 200) {
            $errors['title'] = 'Title cannot exceed 200 characters.';
        }

        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium';
        }

        if (!in_array($status, ['to_do', 'in_progress', 'completed'], true)) {
            $status = 'to_do';
        }

        if ($projectId !== null && !$this->ownsProject($projectId)) {
            $errors['project_id'] = 'Please choose one of your projects.';
        }

        if (!empty($errors)) {
            $userId   = Auth::id();
            $role     = Auth::role();
            $projects = $this->model->getUserProjects($userId, $role);
            $users    = $this->model->getAssignableUsers();
            $old      = $_POST;
            require __DIR__ . '/../views/tasks/create.php';
            return;
        }

        $taskId = $this->model->create([
            'project_id'  => $projectId,
            'assigned_to' => $assignedTo,
            'title'       => $title,
            'description' => $description,
            'priority'    => $priority,
            'status'      => $status,
            'due_date'    => $dueDate ?: null,
        ]);

        Auth::setFlash('success', 'Task "' . $title . '" created successfully.');
        Auth::redirect('tasks');
    }

    /**
     * GET /tasks/view or /tasks/view/{id} — View single task
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id = (int)($routeId ?: ($_GET['id'] ?? 0));
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid task ID.');
            Auth::redirect('tasks');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $task = $this->model->findById($id, $userId, $role);
        if (!$task) {
            Auth::setFlash('error', 'Task not found or access denied.');
            Auth::redirect('tasks');
        }

        require __DIR__ . '/../views/tasks/view.php';
    }

    /**
     * GET /tasks/edit or /tasks/edit/{id} — Show task edit form
     */
    public function edit(?string $routeId = null): void {
        $this->authorizeWrite();

        $id = (int)($routeId ?: ($_GET['id'] ?? 0));
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid task ID.');
            Auth::redirect('tasks');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $task = $this->model->findById($id, $userId, $role);
        if (!$task) {
            Auth::setFlash('error', 'Task not found or access denied.');
            Auth::redirect('tasks');
        }

        $projects = $this->model->getUserProjects($userId, $role);
        $users    = $this->model->getAssignableUsers();
        $errors   = [];
        $old      = $task;

        require __DIR__ . '/../views/tasks/edit.php';
    }

    /**
     * POST /tasks/edit — Update task details
     */
    public function update(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('tasks');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid task ID.');
            Auth::redirect('tasks');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $task = $this->model->findById($id, $userId, $role);
        if (!$task) {
            Auth::setFlash('error', 'Task not found.');
            Auth::redirect('tasks');
        }

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $priority    = trim($_POST['priority'] ?? 'medium');
        $status      = trim($_POST['status'] ?? 'to_do');
        $dueDate     = trim($_POST['due_date'] ?? '');
        $projectId   = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : null;
        $assignedTo  = !empty($_POST['assigned_to']) ? (int)$_POST['assigned_to'] : null;

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Task title is required.';
        } elseif (strlen($title) > 200) {
            $errors['title'] = 'Title cannot exceed 200 characters.';
        }

        if (!in_array($priority, ['low', 'medium', 'high'], true)) {
            $priority = 'medium';
        }

        if (!in_array($status, ['to_do', 'in_progress', 'completed'], true)) {
            $status = 'to_do';
        }

        if ($projectId !== null && !$this->ownsProject($projectId)) {
            $errors['project_id'] = 'Please choose one of your projects.';
        }

        if (!empty($errors)) {
            $projects = $this->model->getUserProjects($userId, $role);
            $users    = $this->model->getAssignableUsers();
            $old      = array_merge($task, $_POST);
            require __DIR__ . '/../views/tasks/edit.php';
            return;
        }

        $this->model->update($id, $userId, $role, [
            'project_id'  => $projectId,
            'assigned_to' => $assignedTo,
            'title'       => $title,
            'description' => $description,
            'priority'    => $priority,
            'status'      => $status,
            'due_date'    => $dueDate ?: null,
        ]);

        Auth::setFlash('success', 'Task "' . $title . '" updated successfully.');
        Auth::redirect('tasks/view?id=' . $id);
    }

    /**
     * POST /tasks/toggle — Quickly toggle status or set specific status
     */
    public function toggle(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('tasks');
        }

        Auth::csrfCheck();

        $id           = (int)($_POST['id'] ?? 0);
        $targetStatus = !empty($_POST['status']) ? trim($_POST['status']) : null;

        $userId = Auth::id();
        $role   = Auth::role();

        $newStatus = $this->model->toggleStatus($id, $userId, $role, $targetStatus);

        // Check if AJAX request
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
            header('Content-Type: application/json');
            echo json_encode([
                'success'    => $newStatus !== null,
                'status'     => $newStatus,
                'status_lbl' => str_replace('_', ' ', ucfirst($newStatus ?? '')),
            ]);
            exit;
        }

        $redirect = $_SERVER['HTTP_REFERER'] ?? Auth::base('tasks');
        Auth::redirect(substr($redirect, strlen(Auth::base(''))));
    }

    /**
     * POST /tasks/delete — Delete a task
     */
    public function delete(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('tasks');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid task ID.');
            Auth::redirect('tasks');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $task = $this->model->findById($id, $userId, $role);
        if (!$task) {
            Auth::setFlash('error', 'Task not found or access denied.');
            Auth::redirect('tasks');
        }

        $this->model->delete($id, $userId, $role);
        Auth::setFlash('success', 'Task "' . $task['title'] . '" deleted.');
        Auth::redirect('tasks');
    }
}
