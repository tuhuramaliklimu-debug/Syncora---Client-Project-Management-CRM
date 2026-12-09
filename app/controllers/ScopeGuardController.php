<?php
// app/controllers/ScopeGuardController.php — ScopeGuard change-request workflow
//
// 1. Client submits a change request          (create / store)
// 2. Freelancer reviews it                     (view — first open is logged)
// 3. Freelancer sends a cost + time estimate   (estimate)
// 4. Client approves or rejects the estimate   (review / decide)
// 5. On approval the project budget and deadline are updated atomically
//    (ScopeRequest::decide) and every step is written to the request history.
//
// State-changing actions answer JSON when called with Fetch (Accept: application/json)
// and fall back to flash message + redirect for normal form posts.

require_once __DIR__ . '/../models/ScopeRequest.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/FileUpload.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';
require_once __DIR__ . '/../helpers/AiEstimator.php';

class ScopeGuardController {
    use JsonResponder;

    private const MAX_COST = 9999999999.99; // DECIMAL(12,2)
    private const MAX_DAYS = 3650;
    private const AI_DRAFTS_PER_10_MIN = 10;

    private ScopeRequest $model;

    public function __construct() {
        $this->model = new ScopeRequest();
    }

    // ── Pages ─────────────────────────────────────────────────────────────────

    /**
     * GET /scope-guard — dashboard: stats, status tabs, search, project filter, sort, pagination
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim((string)($_GET['search'] ?? ''));
        $status    = (string)($_GET['status'] ?? '');
        $status    = isset(ScopeRequest::STATUSES[$status]) ? $status : '';
        $sort      = isset(ScopeRequest::SORTS[$_GET['sort'] ?? '']) ? $_GET['sort'] : 'newest';
        $projectId = (int)($_GET['project_id'] ?? 0);
        $page      = max(1, (int)($_GET['page'] ?? 1));

        $stats    = $this->model->getStats($userId, $role);
        $result   = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $projectId ?: null, $sort, $page);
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
        $old      = ['project_id' => (string)($_GET['project_id'] ?? '')];

        require __DIR__ . '/../views/scope_guard/create.php';
    }

    /**
     * GET /scope-guard/view or /scope-guard/view/{id} — full request detail
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id   = (int)($routeId ?? $_GET['id'] ?? 0);
        $role = Auth::role();

        // Step 2: the project's freelancer opening a pending request counts as "reviewed".
        if ($role === 'freelancer' && $id > 0) {
            $this->model->markReviewed($id, Auth::id());
        }

        $request     = $this->findOrFail($id);
        $history     = $this->model->getHistory($id);
        $isClient    = ScopeRequest::isClientRole($role);
        $status      = $request['status'];
        $canEstimate = !$isClient && in_array($status, ['pending', 'estimated'], true);
        $canDecide   = $isClient && $status === 'estimated' && (int)$request['client_user_id'] === Auth::id();
        $canEdit     = $isClient && $status === 'pending' && (int)$request['requested_by'] === Auth::id();

        require __DIR__ . '/../views/scope_guard/view.php';
    }

    /**
     * GET /scope-guard/review or /scope-guard/review/{id} — client estimate review & decision page
     */
    public function review(?string $routeId = null): void {
        $this->authorizeClient();

        $request = $this->findOrFail((int)($routeId ?? $_GET['id'] ?? 0));
        if ($request['status'] !== 'estimated' || (int)$request['client_user_id'] !== Auth::id()) {
            Auth::setFlash('error', $request['status'] === 'pending'
                ? 'The freelancer has not sent an estimate for this request yet.'
                : 'This request is not awaiting your decision.');
            $this->redirectToRequest((int)$request['id']);
        }

        require __DIR__ . '/../views/scope_guard/review.php';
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
     * GET /scope-guard/attachment?id= — download a request attachment (authorised users only)
     */
    public function attachment(): void {
        $this->authorize();

        $request = $this->findOrFail((int)($_GET['id'] ?? 0));
        if (empty($request['attachment_path'])) {
            $this->deny('This request has no attachment.', 404, 'scope-guard/view?id=' . (int)$request['id']);
        }

        FileUpload::send($request['attachment_path'], $request['attachment_name'], $request['attachment_mime']);
    }

    // ── Actions ───────────────────────────────────────────────────────────────

    /**
     * POST /scope-guard/create — step 1: client submits a change request
     */
    public function store(): void {
        $this->authorizeClient();
        $this->requirePost('scope-guard');

        $userId   = Auth::id();
        $projects = $this->model->getProjectOptions($userId, Auth::role(), true);

        $projectId   = (int)($_POST['project_id'] ?? 0);
        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $reason      = trim((string)($_POST['reason'] ?? ''));

        $errors = $this->validateRequest($title, $description, $reason);
        if (!in_array($projectId, array_map('intval', array_column($projects, 'id')), true)) {
            $errors['project_id'] = 'Please select one of your active projects.';
        }

        $attachment = null;
        if (!$errors) {
            try {
                $attachment = FileUpload::store($_FILES['attachment'] ?? null, ScopeRequest::UPLOAD_FOLDER);
            } catch (InvalidArgumentException $e) {
                $errors['attachment'] = $e->getMessage();
            }
        } elseif (($_FILES['attachment']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $errors['attachment'] = 'Please choose the attachment again after fixing the errors above.';
        }

        if ($errors) {
            $old = $_POST;
            require __DIR__ . '/../views/scope_guard/create.php';
            return;
        }

        try {
            $id = $this->model->create($projectId, $userId, $title, $description, $reason, $attachment);
        } catch (Throwable $e) {
            if ($attachment !== null) {
                FileUpload::delete($attachment['path']);
            }
            throw $e;
        }

        if ($id === null) {
            if ($attachment !== null) {
                FileUpload::delete($attachment['path']);
            }
            $this->deny('You can only raise change requests on your own active projects.', 403, 'scope-guard/create');
        }

        Auth::setFlash('success', 'Change request submitted. Your freelancer has been notified and will send an estimate.');
        $this->redirectToRequest($id);
    }

    /**
     * POST /scope-guard/edit — save client edits to a pending request
     */
    public function update(): void {
        $this->authorizeClient();
        $this->requirePost('scope-guard');

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $this->ensureEditable($request);

        $title       = trim((string)($_POST['title'] ?? ''));
        $description = trim((string)($_POST['description'] ?? ''));
        $reason      = trim((string)($_POST['reason'] ?? ''));

        $errors = $this->validateRequest($title, $description, $reason);
        if ($errors) {
            $old = array_merge($request, compact('title', 'description', 'reason'));
            require __DIR__ . '/../views/scope_guard/edit.php';
            return;
        }

        if ($this->model->updateRequest((int)$request['id'], Auth::id(), $title, $description, $reason)) {
            Auth::setFlash('success', 'Change request updated.');
        } else {
            Auth::setFlash('error', 'This request can no longer be edited.');
        }
        $this->redirectToRequest((int)$request['id']);
    }

    /**
     * POST /scope-guard/estimate — step 3: freelancer sends or revises the estimate
     */
    public function estimate(): void {
        $this->authorizeFreelancer();
        $this->requirePost('scope-guard');

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $id      = (int)$request['id'];

        $cost        = filter_var(trim((string)($_POST['estimated_cost'] ?? '')), FILTER_VALIDATE_FLOAT);
        $days        = filter_var(trim((string)($_POST['estimated_days'] ?? '')), FILTER_VALIDATE_INT);
        $explanation = trim((string)($_POST['explanation'] ?? ''));

        $error = match (true) {
            $cost === false || !is_finite($cost) || $cost < 0
                => 'Additional cost must be a valid amount of 0 or more.',
            $days === false || $days < 0 || $days > self::MAX_DAYS
                => 'Additional time must be a whole number of days between 0 and ' . self::MAX_DAYS . '.',
            $cost == 0 && $days === 0
                => 'Enter an additional cost or additional days — an estimate of nothing cannot be sent.',
            (float)$request['project_budget'] + $cost > self::MAX_COST
                => 'This cost would push the project budget past the maximum allowed amount.',
            mb_strlen($explanation) < 10
                => 'Explain the estimate to the client (at least 10 characters).',
            mb_strlen($explanation) > 5000
                => 'The explanation must be 5000 characters or fewer.',
            default => null,
        };
        if ($error !== null) {
            $this->respond(false, $error, 'scope-guard/view?id=' . $id, 422);
        }

        if (!$this->model->saveEstimate($id, Auth::id(), Auth::role(), round($cost, 2), $days, $explanation)) {
            $this->respond(false, 'This request has already been decided and cannot be re-estimated.', 'scope-guard/view?id=' . $id, 409);
        }

        $this->respond(true, $request['status'] === 'pending'
            ? 'Estimate sent. The client has been notified.'
            : 'Estimate updated. The client has been notified.', 'scope-guard/view?id=' . $id);
    }

    /**
     * POST /scope-guard/ai-draft — the freelancer asks the AI to draft an estimate.
     * The draft is saved on the request for the freelancer only; it is never sent to the client.
     */
    public function aiDraft(): void {
        $this->authorizeFreelancer();
        $this->requirePost('scope-guard');

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));
        $id      = (int)$request['id'];
        $back    = 'scope-guard/view?id=' . $id . '#estimate';

        if (!in_array($request['status'], ['pending', 'estimated'], true)) {
            $this->respond(false, 'This request has already been decided.', $back, 409);
        }
        if (!AiEstimator::isAvailable()) {
            $this->respond(false, 'AI drafting is not set up on this server.', $back, 503);
        }
        if (!$this->allowAiDraft()) {
            $this->respond(false, 'Too many AI drafts in a short time. Please wait a few minutes.', $back, 429);
        }

        @set_time_limit(180); // one model call can take a while
        try {
            $draft = (new AiEstimator())->draft($request, $this->model->getAiContext((int)$request['project_id'], $id));
        } catch (AiEstimatorException $e) {
            $this->respond(false, $e->getMessage(), $back, 502);
        }

        $this->model->saveAiDraft($id, $draft);
        $this->respond(true, 'AI draft ready. Check it, then use it to fill in the estimate.', $back);
    }

    /**
     * POST /scope-guard/decide — steps 4–5: client approves or rejects the estimate
     */
    public function decide(): void {
        $this->authorizeClient();
        $this->requirePost('scope-guard');

        $request  = $this->findOrFail((int)($_POST['id'] ?? 0));
        $id       = (int)$request['id'];
        $decision = (string)($_POST['decision'] ?? '');
        $comment  = trim((string)($_POST['comment'] ?? ''));

        if ($decision !== 'approve' && $decision !== 'reject') {
            $this->respond(false, 'Choose whether to approve or reject the estimate.', 'scope-guard/review?id=' . $id, 422);
        }
        if (mb_strlen($comment) > 2000) {
            $this->respond(false, 'Your comment must be 2000 characters or fewer.', 'scope-guard/review?id=' . $id, 422);
        }

        $approve = $decision === 'approve';
        if (!$this->model->decide($id, Auth::id(), $approve, $comment !== '' ? $comment : null)) {
            $this->respond(false, 'This request is not awaiting your decision.', 'scope-guard/view?id=' . $id, 409);
        }

        $this->respond(true, $approve
            ? 'Estimate approved. The project budget and deadline have been updated.'
            : 'Estimate rejected. The project budget and deadline are unchanged.', 'scope-guard/view?id=' . $id);
    }

    /**
     * POST /scope-guard/delete — requester withdraws a request that has not been estimated yet
     */
    public function delete(): void {
        $this->authorizeClient();
        $this->requirePost('scope-guard');

        $request = $this->findOrFail((int)($_POST['id'] ?? 0));

        if (!$this->model->withdraw((int)$request['id'], Auth::id())) {
            $this->respond(false, 'Only your own requests that have not been estimated yet can be withdrawn.',
                'scope-guard/view?id=' . (int)$request['id'], 409);
        }

        $this->respond(true, "Change request \"{$request['title']}\" withdrawn.", 'scope-guard');
    }

    // ── Guards ────────────────────────────────────────────────────────────────

    private function authorize(): void {
        $this->requireLogin();
    }

    private function authorizeClient(): void {
        $this->authorize();
        if (!ScopeRequest::isClientRole(Auth::role())) {
            $this->deny('Only the client can perform this action.', 403, 'scope-guard');
        }
    }

    private function authorizeFreelancer(): void {
        $this->authorize();
        if (!in_array(Auth::role(), ['freelancer', 'admin'], true)) {
            $this->deny('Only the project freelancer can provide estimates.', 403, 'scope-guard');
        }
    }

    /** shortcut: per-session cap on AI drafts; move to a per-user DB counter if real users abuse it. */
    private function allowAiDraft(): bool {
        $recent = array_filter($_SESSION['ai_drafts'] ?? [], fn($t) => $t > time() - 600);
        if (count($recent) >= self::AI_DRAFTS_PER_10_MIN) {
            return false;
        }
        $recent[] = time();
        $_SESSION['ai_drafts'] = array_values($recent);
        return true;
    }

    /**
     * Load a request the current user may see (role- and ownership-scoped in SQL), or deny.
     */
    private function findOrFail(int $id): array {
        $request = $id > 0 ? $this->model->findById($id, Auth::id(), Auth::role()) : null;
        if (!$request) {
            $this->deny('Change request not found or access denied.', 404, 'scope-guard');
        }
        return $request;
    }

    private function ensureEditable(array $request): void {
        if ((int)$request['requested_by'] !== Auth::id() || $request['status'] !== 'pending') {
            $this->deny('Only your own requests that have not been estimated yet can be edited.', 403,
                'scope-guard/view?id=' . (int)$request['id']);
        }
    }

    /** Also used by ApiController (POST /api/scope-requests). */
    public static function validateRequest(string $title, string $description, string $reason): array {
        $errors = [];
        if ($title === '') {
            $errors['title'] = 'Please give the change request a title.';
        } elseif (mb_strlen($title) > 200) {
            $errors['title'] = 'Title must be 200 characters or fewer.';
        }
        if (mb_strlen($description) < 10) {
            $errors['description'] = 'Describe the additional work (at least 10 characters).';
        } elseif (mb_strlen($description) > 10000) {
            $errors['description'] = 'Description must be 10,000 characters or fewer.';
        }
        if (mb_strlen($reason) < 5) {
            $errors['reason'] = 'Explain why this change is needed.';
        } elseif (mb_strlen($reason) > 5000) {
            $errors['reason'] = 'Reason must be 5000 characters or fewer.';
        }
        return $errors;
    }

    private function redirectToRequest(int $id): never {
        Auth::redirect('scope-guard/view?id=' . $id);
        exit;
    }
}
