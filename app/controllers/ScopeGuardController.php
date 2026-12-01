<?php
// app/controllers/ScopeGuardController.php — ScopeGuard change-request workflow
//
// 1. Client submits a change request          (create / store)
// 2. Freelancer reviews it                     (view)
// 3. Freelancer provides cost + time estimate  (estimate)
// 4. Client approves or rejects the estimate   (approve / reject)
// 5. On approval the project budget and deadline are updated atomically
//    and every step is recorded in scope_request_history.

require_once __DIR__ . '/../models/ScopeRequest.php';
require_once __DIR__ . '/../helpers/Auth.php';

class ScopeGuardController {
    private ScopeRequest $model;

    public function __construct() {
        $this->model = new ScopeRequest();
    }

    // ── Guards ────────────────────────────────────────────────────────────────

    private function authorize(): void {
        if (!Auth::check()) {
            Auth::redirect('login');
        }
    }

    private function authorizeClient(): void {
        $this->authorize();
        if (!ScopeRequest::isClientRole(Auth::role())) {
            Auth::setFlash('error', 'Only the client can perform this action.');
            Auth::redirect('scope-guard');
        }
    }

    private function authorizeFreelancer(): void {
        $this->authorize();
        if (ScopeRequest::isClientRole(Auth::role())) {
            Auth::setFlash('error', 'Only the project freelancer can provide estimates.');
            Auth::redirect('scope-guard');
        }
    }

    private function requirePost(): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('scope-guard');
        }
        Auth::csrfCheck();
    }

    /**
     * Load a request the current user may see, or redirect with an error.
     */
    private function findOrFail(int $id): array {
        $request = $id > 0 ? $this->model->findById($id, Auth::id(), Auth::role()) : null;
        if (!$request) {
            Auth::setFlash('error', 'Change request not found or access denied.');
            Auth::redirect('scope-guard');
        }
        return $request;
    }

    private function redirectToRequest(int $id): void {
        Auth::redirect('scope-guard/view?id=' . $id);
    }

    // ── Actions ───────────────────────────────────────────────────────────────

    /**
     * GET /scope-guard — request list with status filter, project filter, search and pagination
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim($_GET['search'] ?? '');
        $status    = array_key_exists($_GET['status'] ?? '', ScopeRequest::STATUSES) ? $_GET['status'] : '';
        $projectId = (int)($_GET['project_id'] ?? 0);
        $page      = max(1, (int)($_GET['page'] ?? 1));

        $stats    = $this->model->getStats($userId, $role);
        $result   = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $projectId ?: null, $page);
        $requests = $result['rows'];
        $total    = $result['total'];
        $pages    = max(1, (int)ceil($total / ScopeRequest::PER_PAGE));
        $projects = $this->model->getProjectOptions($userId, $role);
        $isClient = ScopeRequest::isClientRole($role);

        require __DIR__ . '/../views/scope_guard/index.php';
    }

    /**
     * GET /scope-guard/create — client change-request form
     */
    public function create(): void {
        $this->authorizeClient();

        $projects = $this->model->getProjectOptions(Auth::id(), Auth::role(), true);
        $errors   = [];
        $old      = ['project_id' => $_GET['project_id'] ?? ''];

        require __DIR__ . '/../views/scope_guard/create.php';
    }

    /**
     * POST /scope-guard/create — step 1: client submits a change request
     */
    public function store(): void {
        $this->authorizeClient();
        $this->requirePost();

        $userId   = Auth::id();
        $projects = $this->model->getProjectOptions($userId, Auth::role(), true);

        $projectId   = (int)($_POST['project_id'] ?? 0);
        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $errors = $this->validateRequest($title, $description);
        if (!in_array($projectId, array_map('intval', array_column($projects, 'id')), true)) {
            $errors['project_id'] = 'Please select one of your active projects.';
        }

        if ($errors) {
            $old = $_POST;
            require __DIR__ . '/../views/scope_guard/create.php';
            return;
        }

        $id = $this->model->create($projectId, $userId, $title, $description);

        Auth::setFlash('success', 'Change request submitted. Your freelancer will review it and send an estimate.');
        $this->redirectToRequest($id);
    }

    /**
     * GET /scope-guard/view or /scope-guard/view/{id} — request detail, estimate/decision panels, history
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $request  = $this->findOrFail((int)($routeId ?? $_GET['id'] ?? 0));
        $history  = $this->model->getHistory((int)$request['id']);
        $role     = Auth::role();
        $isClient = ScopeRequest::isClientRole($role);
        $isOwner  = (int)$request['requested_by'] === Auth::id();

        $canEstimate = !$isClient && in_array($request['status'], ['pending', 'estimated'], true);
        $canDecide   = $isClient && $request['status'] === 'estimated';
        $canEdit     = $isClient && $isOwner && $request['status'] === 'pending';

        require __DIR__ . '/../views/scope_guard/view.php';
    }

    /**
     * GET /scope-guard/edit or /scope-guard/edit/{id} — client edits a pending request
     */
    public function edit(?string $routeId = null): void {
        $this->authorizeClient();

        $request = $this->findOrFail((int)($routeId ?? $_GET['id'] ?? 0));
        $this->ensureEditable($request);

        $errors = [];
        $old    = $request;

        require __DIR__ . '/../views/scope_guard/edit.php';
    }

    /**
     * POST /scope-guard/edit — save client edits
     */
    public function update(): void {
        $this->authorizeClient();
        $this->requirePost();

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $this->ensureEditable($request);

        $title       = trim($_POST['title'] ?? '');
        $description = trim($_POST['description'] ?? '');

        $errors = $this->validateRequest($title, $description);
        if ($errors) {
            $old = array_merge($request, ['title' => $title, 'description' => $description]);
            require __DIR__ . '/../views/scope_guard/edit.php';
            return;
        }

        if ($this->model->updateRequest((int)$request['id'], Auth::id(), $title, $description)) {
            Auth::setFlash('success', 'Change request updated.');
        } else {
            Auth::setFlash('error', 'This request can no longer be edited.');
        }
        $this->redirectToRequest((int)$request['id']);
    }

    /**
     * POST /scope-guard/estimate — steps 2–3: freelancer provides or revises the estimate
     */
    public function estimate(): void {
        $this->authorizeFreelancer();
        $this->requirePost();

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $id      = (int)$request['id'];

        $costRaw     = trim($_POST['estimated_cost'] ?? '');
        $daysRaw     = trim($_POST['estimated_days'] ?? '');
        $explanation = trim($_POST['explanation'] ?? '');

        $cost = filter_var($costRaw, FILTER_VALIDATE_FLOAT);
        $days = filter_var($daysRaw, FILTER_VALIDATE_INT);

        if ($cost === false || $cost < 0 || $cost > 9999999999.99) {
            Auth::setFlash('error', 'Additional cost must be a non-negative amount.');
            $this->redirectToRequest($id);
        }
        if ($days === false || $days < 0 || $days > 3650) {
            Auth::setFlash('error', 'Additional time must be a whole number of days between 0 and 3650.');
            $this->redirectToRequest($id);
        }
        if ($cost == 0 && $days === 0 && $explanation === '') {
            Auth::setFlash('error', 'Explain why no additional cost or time is needed.');
            $this->redirectToRequest($id);
        }

        if ($this->model->saveEstimate($id, Auth::id(), round($cost, 2), $days, $explanation)) {
            Auth::setFlash('success', 'Estimate sent to the client for a decision.');
        } else {
            Auth::setFlash('error', 'This request has already been decided and cannot be re-estimated.');
        }
        $this->redirectToRequest($id);
    }

    /**
     * POST /scope-guard/approve — steps 4–5: client approves; project is updated atomically
     */
    public function approve(): void {
        $this->decide(true);
    }

    /**
     * POST /scope-guard/reject — step 4: client rejects; project is left unchanged
     */
    public function reject(): void {
        $this->decide(false);
    }

    /**
     * POST /scope-guard/delete — client withdraws a request that has not been estimated yet
     */
    public function delete(): void {
        $this->authorizeClient();
        $this->requirePost();

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));

        if ($this->model->withdraw((int)$request['id'], Auth::id())) {
            Auth::setFlash('success', "Change request \"{$request['title']}\" withdrawn.");
            Auth::redirect('scope-guard');
        }

        Auth::setFlash('error', 'Only your own requests that have not been estimated yet can be withdrawn.');
        $this->redirectToRequest((int)$request['id']);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function decide(bool $approve): void {
        $this->authorizeClient();
        $this->requirePost();

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $id      = (int)$request['id'];
        $comment = trim($_POST['comment'] ?? '');
        $comment = $comment !== '' ? mb_substr($comment, 0, 2000) : null;

        $ok = $approve
            ? $this->model->approve($id, Auth::id(), $comment)
            : $this->model->reject($id, Auth::id(), $comment);

        if (!$ok) {
            Auth::setFlash('error', 'This request is not awaiting your decision.');
        } elseif ($approve) {
            Auth::setFlash('success', 'Estimate approved. The project budget and deadline have been updated.');
        } else {
            Auth::setFlash('success', 'Estimate rejected. The project budget and deadline are unchanged.');
        }
        $this->redirectToRequest($id);
    }

    private function ensureEditable(array $request): void {
        if ((int)$request['requested_by'] !== Auth::id() || $request['status'] !== 'pending') {
            Auth::setFlash('error', 'Only your own requests that have not been estimated yet can be edited.');
            $this->redirectToRequest((int)$request['id']);
        }
    }

    private function validateRequest(string $title, string $description): array {
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Please give the change request a title.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Title must be 200 characters or fewer.';
        }
        if ($description === '') {
            $errors['description'] = 'Please describe the additional features you want.';
        }
        return $errors;
    }
}
