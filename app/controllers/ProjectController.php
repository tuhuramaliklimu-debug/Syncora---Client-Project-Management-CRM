<?php
// app/controllers/ProjectController.php — Manages project lifecycle (list, create, edit, view, delete, status)

require_once __DIR__ . '/../models/Project.php';
require_once __DIR__ . '/../helpers/Auth.php';

class ProjectController {
    private Project $model;

    public function __construct() {
        $this->model = new Project();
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
     * Guard: Ensure user has write permissions (admin or freelancer)
     */
    private function authorizeWrite(): void {
        $this->authorize();
        $role = Auth::role();
        if ($role === 'client' || $role === 'customer') {
            Auth::setFlash('error', 'Client portal accounts have read-only access to projects.');
            Auth::redirect('projects');
        }
    }

    /** A submitted client_id must be one of the user's own clients (admins: any). */
    private function ownsClient(int $clientId): bool {
        $ids = array_column($this->model->getUserClients(Auth::id(), Auth::role()), 'id');
        return in_array($clientId, array_map('intval', $ids), true);
    }

    /**
     * GET /projects — Projects directory (Grid Cards & Table List views)
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim($_GET['search'] ?? '');
        $status    = trim($_GET['status'] ?? '');
        $clientId  = !empty($_GET['client_id']) ? (int)$_GET['client_id'] : null;
        $sort      = trim($_GET['sort'] ?? 'created_at');
        $direction = trim($_GET['dir'] ?? 'DESC');
        $viewMode  = in_array($_GET['view'] ?? '', ['grid', 'list'], true) ? $_GET['view'] : 'grid';

        $stats    = $this->model->getStats($userId, $role);
        $pager    = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $clientId, $sort, $direction, max(1, (int)($_GET['page'] ?? 1)));
        $projects = $pager['rows'];
        $clients  = ($role !== 'client' && $role !== 'customer') ? $this->model->getUserClients($userId, $role) : [];

        require __DIR__ . '/../views/projects/index.php';
    }

    /**
     * GET /projects/create — Show project creation form
     */
    public function create(): void {
        $this->authorizeWrite();

        $userId = Auth::id();
        $role   = Auth::role();

        $clients = $this->model->getUserClients($userId, $role);
        $errors  = [];
        $old     = [
            'client_id'   => $_GET['client_id'] ?? '',
            'status'      => 'planning',
            'budget'      => '0.00',
            'progress'    => '0',
            'start_date'  => date('Y-m-d'),
        ];

        require __DIR__ . '/../views/projects/create.php';
    }

    /**
     * POST /projects/create — Process project creation
     */
    public function store(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects/create');
        }

        Auth::csrfCheck();

        $title       = trim($_POST['title'] ?? '');
        $clientId    = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $customerId  = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $budget      = trim($_POST['budget'] ?? '0');
        $startDate   = trim($_POST['start_date'] ?? '');
        $deadline    = trim($_POST['deadline'] ?? '');
        $status      = trim($_POST['status'] ?? 'planning');
        $progress    = trim($_POST['progress'] ?? '0');

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Project title is required.';
        }

        if ($clientId <= 0 || !$this->ownsClient($clientId)) {
            $errors['client_id'] = 'Please select a client for this project.';
        } elseif ($customerId !== null && !in_array($customerId, array_map('intval', array_column($this->model->getClientCustomers($clientId), 'id')), true)) {
            $customerId = null; // contact must belong to the chosen client
        }

        if (!is_numeric($budget) || (float)$budget < 0) {
            $errors['budget'] = 'Budget must be a valid non-negative number.';
        }

        if (!empty($startDate) && !empty($deadline) && $startDate > $deadline) {
            $errors['deadline'] = 'Deadline cannot be earlier than the start date.';
        }

        if (!array_key_exists($status, Project::STATUSES)) {
            $status = 'planning';
        }

        if (!empty($errors)) {
            $userId  = Auth::id();
            $role    = Auth::role();
            $clients = $this->model->getUserClients($userId, $role);
            $old     = $_POST;
            require __DIR__ . '/../views/projects/create.php';
            return;
        }

        $projectId = $this->model->create([
            'user_id'     => Auth::id(),
            'client_id'   => $clientId,
            'customer_id' => $customerId,
            'title'       => $title,
            'description' => $description,
            'budget'      => (float)$budget,
            'start_date'  => $startDate ?: null,
            'deadline'    => $deadline ?: null,
            'status'      => $status,
            'progress'    => min(100.0, max(0.0, (float)$progress)),
        ]);
        $this->model->notifyClientAdded($projectId, $clientId, $title);

        Auth::setFlash('success', "Project \"$title\" created successfully!");
        Auth::redirect('projects/view?id=' . $projectId);
    }

    /**
     * GET /projects/view or /projects/view/{id} — View project dashboard
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid project ID.');
            Auth::redirect('projects');
        }

        $userId  = Auth::id();
        $role    = Auth::role();
        $project = $this->model->findById($id, $userId, $role);

        if (!$project) {
            Auth::setFlash('error', 'Project not found or access denied.');
            Auth::redirect('projects');
        }

        $tasks      = $this->model->getProjectTasks($id);
        $milestones = $this->model->getProjectMilestones($id);
        $invoices   = $this->model->getProjectInvoices($id);
        $updates    = $this->model->getUpdates($id);
        $updateErrors = $_SESSION['project_update_errors'] ?? [];
        $updateOld    = $_SESSION['project_update_old'] ?? [];
        unset($_SESSION['project_update_errors'], $_SESSION['project_update_old']);

        require __DIR__ . '/../views/projects/view.php';
    }

    /**
     * POST /projects/updates — Freelancer posts a progress update (% done, pending work, how it's going)
     */
    public function postUpdate(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects');
        }

        Auth::csrfCheck();

        $id      = (int)($_POST['project_id'] ?? 0);
        $project = $id > 0 ? $this->model->findById($id, Auth::id(), Auth::role()) : null;
        if (!$project) {
            Auth::setFlash('error', 'Project not found or access denied.');
            Auth::redirect('projects');
        }

        $progressRaw = trim($_POST['progress'] ?? '');
        $health      = $_POST['health'] ?? '';
        $summary     = trim($_POST['summary'] ?? '');
        $pending     = trim($_POST['pending'] ?? '');

        $errors = [];
        if ($progressRaw === '' || !is_numeric($progressRaw) || (float)$progressRaw < 0 || (float)$progressRaw > 100) {
            $errors['progress'] = 'Enter a percentage between 0 and 100.';
        }
        if (!is_string($health) || !isset(Project::HEALTH[$health])) {
            $errors['health'] = 'Choose how the project is going.';
        }
        if ($summary === '') {
            $errors['summary'] = 'Describe how the work is going.';
        } elseif (mb_strlen($summary) > 2000) {
            $errors['summary'] = 'Keep the update under 2000 characters.';
        }
        if (mb_strlen($pending) > 2000) {
            $errors['pending'] = 'Keep the pending list under 2000 characters.';
        }

        if ($errors) {
            $_SESSION['project_update_errors'] = $errors;
            $_SESSION['project_update_old']    = ['progress' => $progressRaw, 'health' => $health, 'summary' => $summary, 'pending' => $pending];
            Auth::setFlash('error', 'Progress update not posted — please fix the highlighted fields.');
            Auth::redirect('projects/view?id=' . $id . '#updates');
        }

        $progress = round((float)$progressRaw, 2);
        $this->model->addUpdate($project, Auth::id(), $progress, $health, $summary, $pending !== '' ? $pending : null);

        Auth::setFlash('success', 'Progress update posted. Project is now ' . (string)round($progress, 2) . '% complete.');
        Auth::redirect('projects/view?id=' . $id . '#updates');
    }

    /**
     * GET /projects/edit or /projects/edit/{id} — Show project edit form
     */
    public function edit(?string $routeId = null): void {
        $this->authorizeWrite();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid project ID.');
            Auth::redirect('projects');
        }

        $userId  = Auth::id();
        $role    = Auth::role();
        $project = $this->model->findById($id, $userId, $role);

        if (!$project) {
            Auth::setFlash('error', 'Project not found or access denied.');
            Auth::redirect('projects');
        }

        $clients   = $this->model->getUserClients($userId, $role);
        $customers = $this->model->getClientCustomers((int)$project['client_id']);
        $errors    = [];
        $old       = $project;

        require __DIR__ . '/../views/projects/edit.php';
    }

    /**
     * POST /projects/edit — Update project record
     */
    public function update(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid project ID.');
            Auth::redirect('projects');
        }

        $userId  = Auth::id();
        $role    = Auth::role();
        $project = $this->model->findById($id, $userId, $role);

        if (!$project) {
            Auth::setFlash('error', 'Project not found or access denied.');
            Auth::redirect('projects');
        }

        $title       = trim($_POST['title'] ?? '');
        $clientId    = !empty($_POST['client_id']) ? (int)$_POST['client_id'] : 0;
        $customerId  = !empty($_POST['customer_id']) ? (int)$_POST['customer_id'] : null;
        $description = trim($_POST['description'] ?? '');
        $budget      = trim($_POST['budget'] ?? '0');
        $startDate   = trim($_POST['start_date'] ?? '');
        $deadline    = trim($_POST['deadline'] ?? '');
        $status      = trim($_POST['status'] ?? 'planning');
        $progress    = trim($_POST['progress'] ?? $project['progress']);

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Project title is required.';
        }

        if ($clientId <= 0 || !$this->ownsClient($clientId)) {
            $errors['client_id'] = 'Please select a client for this project.';
        } elseif ($customerId !== null && !in_array($customerId, array_map('intval', array_column($this->model->getClientCustomers($clientId), 'id')), true)) {
            $customerId = null; // contact must belong to the chosen client
        }

        if (!is_numeric($budget) || (float)$budget < 0) {
            $errors['budget'] = 'Budget must be a valid non-negative number.';
        }

        if (!empty($startDate) && !empty($deadline) && $startDate > $deadline) {
            $errors['deadline'] = 'Deadline cannot be earlier than the start date.';
        }

        if (!array_key_exists($status, Project::STATUSES)) {
            $status = $project['status'];
        }

        if (!empty($errors)) {
            $clients   = $this->model->getUserClients($userId, $role);
            $customers = $this->model->getClientCustomers($clientId ?: (int)$project['client_id']);
            $old       = $_POST;
            $old['id'] = $id;
            require __DIR__ . '/../views/projects/edit.php';
            return;
        }

        $this->model->update($id, [
            'client_id'   => $clientId,
            'customer_id' => $customerId,
            'title'       => $title,
            'description' => $description,
            'budget'      => (float)$budget,
            'start_date'  => $startDate ?: null,
            'deadline'    => $deadline ?: null,
            'status'      => $status,
            'progress'    => min(100.0, max(0.0, (float)$progress)),
        ], $userId, $role);
        if ($clientId !== (int)$project['client_id']) {
            $this->model->notifyClientAdded($id, $clientId, $title); // the project moved to a new client
        }

        Auth::setFlash('success', "Project \"$title\" updated successfully.");
        Auth::redirect('projects/view?id=' . $id);
    }

    /**
     * POST /projects/status — Quick status change
     */
    public function status(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects');
        }

        Auth::csrfCheck();

        $id     = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($id <= 0 || !array_key_exists($status, Project::STATUSES)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
                exit;
            }
            Auth::setFlash('error', 'Invalid status update parameters.');
            Auth::redirect('projects');
        }

        $userId  = Auth::id();
        $role    = Auth::role();
        $updated = $this->model->updateStatus($id, $status, $userId, $role);

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $updated,
                'status'  => $status,
                'label'   => Project::STATUSES[$status] ?? $status,
            ]);
            exit;
        }

        if ($updated) {
            $statusName = Project::STATUSES[$status] ?? $status;
            Auth::setFlash('success', "Project status updated to \"$statusName\".");
        } else {
            Auth::setFlash('error', 'Unable to update project status.');
        }

        $redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'projects/view?id=' . $id;
        Auth::redirect($redirect);
    }

    /**
     * POST /projects/recalculate — Recompute progress percentage from tasks
     */
    public function recalculate(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        // Only the owning freelancer (or an admin) may touch this project.
        if ($id <= 0 || !$this->model->findById($id, Auth::id(), Auth::role())) {
            Auth::setFlash('error', 'Project not found or access denied.');
            Auth::redirect('projects');
        }

        $progress = $this->model->recalculateProgress($id);
        Auth::setFlash('success', "Project progress recalculated to " . number_format($progress, 1) . "%.");

        Auth::redirect('projects/view?id=' . $id);
    }

    /**
     * POST /projects/delete — Delete a project
     */
    public function delete(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('projects');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid project ID.');
            Auth::redirect('projects');
        }

        $userId  = Auth::id();
        $role    = Auth::role();
        $project = $this->model->findById($id, $userId, $role);

        if (!$project) {
            Auth::setFlash('error', 'Project not found or permission denied.');
            Auth::redirect('projects');
        }

        $deleted = $this->model->delete($id, $userId, $role);
        if ($deleted) {
            Auth::setFlash('success', "Project \"{$project['title']}\" deleted successfully.");
        } else {
            Auth::setFlash('error', 'Failed to delete project.');
        }

        Auth::redirect('projects');
    }
}
