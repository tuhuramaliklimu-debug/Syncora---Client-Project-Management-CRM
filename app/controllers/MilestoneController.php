<?php
// app/controllers/MilestoneController.php — Manages project milestones and delivery phases

require_once __DIR__ . '/../models/Milestone.php';
require_once __DIR__ . '/../helpers/Auth.php';

class MilestoneController {
    private Milestone $model;

    public function __construct() {
        $this->model = new Milestone();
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
            Auth::setFlash('error', 'Client portal accounts have read-only access to milestones.');
            Auth::redirect('milestones');
        }
    }

    /** A submitted project_id must be one of the user's own projects (admins: any). */
    private function ownsProject(int $projectId): bool {
        $ids = array_column($this->model->getUserProjects(Auth::id(), Auth::role()), 'id');
        return in_array($projectId, array_map('intval', $ids), true);
    }

    /**
     * GET /milestones — Milestones directory (Roadmap & Table List views)
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim($_GET['search'] ?? '');
        $status    = trim($_GET['status'] ?? '');
        $projectId = !empty($_GET['project_id']) ? (int)$_GET['project_id'] : null;
        $sort      = trim($_GET['sort'] ?? 'target_date');
        $direction = trim($_GET['dir'] ?? 'ASC');
        $viewMode  = in_array($_GET['view'] ?? '', ['roadmap', 'list'], true) ? $_GET['view'] : 'roadmap';

        $stats      = $this->model->getStats($userId, $role, $projectId);
        $milestones = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $projectId, $sort, $direction);
        $projects   = ($role !== 'client' && $role !== 'customer') ? $this->model->getUserProjects($userId, $role) : [];

        // Group milestones by project for Roadmap / Timeline view
        $groupedMilestones = [];
        foreach ($milestones as $m) {
            $pId = (int)$m['project_id'];
            if (!isset($groupedMilestones[$pId])) {
                $groupedMilestones[$pId] = [
                    'project_id'       => $pId,
                    'project_title'    => $m['project_title'],
                    'client_name'      => $m['client_name'],
                    'client_company'   => $m['client_company'],
                    'project_status'   => $m['project_status'],
                    'project_progress' => (float)$m['project_progress'],
                    'milestones'       => [],
                ];
            }
            $groupedMilestones[$pId]['milestones'][] = $m;
        }

        require __DIR__ . '/../views/milestones/index.php';
    }

    /**
     * GET /milestones/create — Show milestone creation form
     */
    public function create(): void {
        $this->authorizeWrite();

        $userId = Auth::id();
        $role   = Auth::role();

        $projects = $this->model->getUserProjects($userId, $role);
        $errors   = [];
        $old      = [
            'project_id'  => $_GET['project_id'] ?? '',
            'status'      => 'pending',
            'target_date' => date('Y-m-d', strtotime('+14 days')),
        ];

        require __DIR__ . '/../views/milestones/create.php';
    }

    /**
     * POST /milestones/create — Process milestone creation
     */
    public function store(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('milestones/create');
        }

        Auth::csrfCheck();

        $title       = trim($_POST['title'] ?? '');
        $projectId   = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : 0;
        $description = trim($_POST['description'] ?? '');
        $targetDate  = trim($_POST['target_date'] ?? '');
        $status      = trim($_POST['status'] ?? 'pending');

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Milestone title is required.';
        }

        if ($projectId <= 0 || !$this->ownsProject($projectId)) {
            $errors['project_id'] = 'Please select a parent project for this milestone.';
        }

        if (!array_key_exists($status, Milestone::STATUSES)) {
            $status = 'pending';
        }

        if (!empty($errors)) {
            $userId   = Auth::id();
            $role     = Auth::role();
            $projects = $this->model->getUserProjects($userId, $role);
            $old      = $_POST;
            require __DIR__ . '/../views/milestones/create.php';
            return;
        }

        $milestoneId = $this->model->create([
            'project_id'  => $projectId,
            'title'       => $title,
            'description' => $description,
            'target_date' => $targetDate ?: null,
            'status'      => $status,
        ]);

        Auth::setFlash('success', "Milestone \"$title\" added to project roadmap!");
        Auth::redirect('milestones/view?id=' . $milestoneId);
    }

    /**
     * GET /milestones/view or /milestones/view/{id} — View milestone detail
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid milestone ID.');
            Auth::redirect('milestones');
        }

        $userId    = Auth::id();
        $role      = Auth::role();
        $milestone = $this->model->findById($id, $userId, $role);

        if (!$milestone) {
            Auth::setFlash('error', 'Milestone not found or access denied.');
            Auth::redirect('milestones');
        }

        // The project's other milestones, for the "where this sits" journey strip
        $siblings = $this->model->getAll($userId, $role, null, null, (int)$milestone['project_id'], 'target_date', 'ASC');

        require __DIR__ . '/../views/milestones/view.php';
    }

    /**
     * GET /milestones/edit or /milestones/edit/{id} — Show milestone edit form
     */
    public function edit(?string $routeId = null): void {
        $this->authorizeWrite();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid milestone ID.');
            Auth::redirect('milestones');
        }

        $userId    = Auth::id();
        $role      = Auth::role();
        $milestone = $this->model->findById($id, $userId, $role);

        if (!$milestone) {
            Auth::setFlash('error', 'Milestone not found or access denied.');
            Auth::redirect('milestones');
        }

        $projects = $this->model->getUserProjects($userId, $role);
        $errors   = [];
        $old      = $milestone;

        require __DIR__ . '/../views/milestones/edit.php';
    }

    /**
     * POST /milestones/edit — Update milestone record
     */
    public function update(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('milestones');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid milestone ID.');
            Auth::redirect('milestones');
        }

        $userId    = Auth::id();
        $role      = Auth::role();
        $milestone = $this->model->findById($id, $userId, $role);

        if (!$milestone) {
            Auth::setFlash('error', 'Milestone not found or access denied.');
            Auth::redirect('milestones');
        }

        $title       = trim($_POST['title'] ?? '');
        $projectId   = !empty($_POST['project_id']) ? (int)$_POST['project_id'] : (int)$milestone['project_id'];
        $description = trim($_POST['description'] ?? '');
        $targetDate  = trim($_POST['target_date'] ?? '');
        $status      = trim($_POST['status'] ?? $milestone['status']);

        $errors = [];

        if (empty($title)) {
            $errors['title'] = 'Milestone title is required.';
        }

        if ($projectId <= 0 || !$this->ownsProject($projectId)) {
            $errors['project_id'] = 'Please select a parent project.';
        }

        if (!array_key_exists($status, Milestone::STATUSES)) {
            $status = $milestone['status'];
        }

        if (!empty($errors)) {
            $projects = $this->model->getUserProjects($userId, $role);
            $old      = $_POST;
            $old['id'] = $id;
            require __DIR__ . '/../views/milestones/edit.php';
            return;
        }

        $this->model->update($id, [
            'project_id'  => $projectId,
            'title'       => $title,
            'description' => $description,
            'target_date' => $targetDate ?: null,
            'status'      => $status,
        ], $userId, $role);

        Auth::setFlash('success', "Milestone \"$title\" updated successfully.");
        Auth::redirect('milestones/view?id=' . $id);
    }

    /**
     * POST /milestones/toggle — Fast 1-click status cycle or transition
     */
    public function toggle(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('milestones');
        }

        Auth::csrfCheck();

        $id           = (int)($_POST['id'] ?? 0);
        $targetStatus = !empty($_POST['status']) ? trim($_POST['status']) : null;
        $isAjax       = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
                     || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($id <= 0) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Invalid ID']);
                exit;
            }
            Auth::setFlash('error', 'Invalid milestone ID.');
            Auth::redirect('milestones');
        }

        $userId     = Auth::id();
        $role       = Auth::role();
        $nextStatus = $this->model->toggleStatus($id, $userId, $role, $targetStatus);

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $nextStatus !== null,
                'status'  => $nextStatus,
                'label'   => Milestone::STATUSES[$nextStatus] ?? $nextStatus,
            ]);
            exit;
        }

        if ($nextStatus !== null) {
            $label = Milestone::STATUSES[$nextStatus] ?? $nextStatus;
            Auth::setFlash('success', "Milestone status changed to \"$label\".");
        } else {
            Auth::setFlash('error', 'Could not update milestone.');
        }

        $redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'milestones';
        Auth::redirect($redirect);
    }

    /**
     * POST /milestones/delete — Delete a milestone
     */
    public function delete(): void {
        $this->authorizeWrite();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('milestones');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid milestone ID.');
            Auth::redirect('milestones');
        }

        $userId    = Auth::id();
        $role      = Auth::role();
        $milestone = $this->model->findById($id, $userId, $role);

        if (!$milestone) {
            Auth::setFlash('error', 'Milestone not found or access denied.');
            Auth::redirect('milestones');
        }

        $deleted = $this->model->delete($id, $userId, $role);
        if ($deleted) {
            Auth::setFlash('success', "Milestone \"{$milestone['title']}\" deleted successfully.");
        } else {
            Auth::setFlash('error', 'Failed to delete milestone.');
        }

        Auth::redirect('milestones');
    }
}
