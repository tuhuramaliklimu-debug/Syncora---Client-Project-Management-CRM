<?php
// app/controllers/LeadController.php — Manages lead and sales pipeline lifecycle

require_once __DIR__ . '/../models/Lead.php';
require_once __DIR__ . '/../helpers/Auth.php';

class LeadController {
    private Lead $model;

    public function __construct() {
        $this->model = new Lead();
    }

    /**
     * Guard: Ensure user is logged in and authorized
     */
    private function authorize(): void {
        Auth::start();
        if (!Auth::check()) {
            Auth::redirect('login');
        }

        if (in_array(Auth::role(), ['client', 'customer'], true)) {
            Auth::setFlash('error', 'Client portal users cannot access the sales leads pipeline.');
            Auth::redirect('dashboard');
        }
    }

    /** A submitted client id must be one of the user's own clients (admins: any). */
    private function ownsClient(int $clientId): bool {
        $ids = array_column($this->model->getUserClients(Auth::id(), Auth::role()), 'id');
        return in_array($clientId, array_map('intval', $ids), true);
    }

    /**
     * GET /leads — Leads directory (List and Pipeline/Kanban Board views)
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search    = trim($_GET['search'] ?? '');
        $status    = trim($_GET['status'] ?? '');
        $source    = trim($_GET['source'] ?? '');
        $sort      = trim($_GET['sort'] ?? 'created_at');
        $direction = trim($_GET['dir'] ?? 'DESC');
        $viewMode  = in_array($_GET['view'] ?? '', ['board', 'list'], true) ? $_GET['view'] : 'list';

        $stats   = $this->model->getStats($userId, $role);
        // The pipeline board shows every lead; the list view is paginated.
        $pager   = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, $source ?: null, $sort, $direction, $viewMode === 'board' ? 0 : max(1, (int)($_GET['page'] ?? 1)));
        $leads   = $pager['rows'];
        $pager   = $viewMode === 'board' ? null : $pager;
        $sources = $this->model->getSources();

        // Group leads by stage for Pipeline / Kanban Board view and calculate stage totals
        $boardLeads = [
            'new'           => [],
            'contacted'     => [],
            'discussion'    => [],
            'proposal_sent' => [],
            'converted'     => [],
            'rejected'      => [],
        ];
        $boardTotals = [
            'new'           => 0.0,
            'contacted'     => 0.0,
            'discussion'    => 0.0,
            'proposal_sent' => 0.0,
            'converted'     => 0.0,
            'rejected'      => 0.0,
        ];

        foreach ($leads as $l) {
            $st = $l['status'] ?? 'new';
            if (isset($boardLeads[$st])) {
                $boardLeads[$st][] = $l;
                $boardTotals[$st] += (float)($l['estimated_value'] ?? 0);
            } else {
                $boardLeads['new'][] = $l;
                $boardTotals['new'] += (float)($l['estimated_value'] ?? 0);
            }
        }

        require __DIR__ . '/../views/leads/index.php';
    }

    /**
     * GET /leads/create — Show lead creation form
     */
    public function create(): void {
        $this->authorize();

        $sources = $this->model->getSources();
        $errors  = [];
        $old     = [
            'status'          => 'new',
            'source'          => '',
            'estimated_value' => '0.00',
        ];

        require __DIR__ . '/../views/leads/create.php';
    }

    /**
     * POST /leads/create — Process lead creation
     */
    public function store(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('leads/create');
        }

        Auth::csrfCheck();

        $name           = trim($_POST['name'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $company        = trim($_POST['company'] ?? '');
        $source         = trim($_POST['source'] ?? '');
        $customSource   = trim($_POST['custom_source'] ?? '');
        $estimatedValue = trim($_POST['estimated_value'] ?? '0');
        $status         = trim($_POST['status'] ?? 'new');
        $notes          = trim($_POST['notes'] ?? '');

        // If 'Other' source selected and custom source specified, use custom
        if ($source === 'Other' && !empty($customSource)) {
            $source = $customSource;
        }

        $errors = [];
        if (empty($name)) {
            $errors['name'] = 'Lead name or contact person is required.';
        }

        if (empty($email)) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (!is_numeric($estimatedValue) || (float)$estimatedValue < 0) {
            $errors['estimated_value'] = 'Estimated value must be a valid positive number.';
        }

        if (!array_key_exists($status, Lead::STAGES)) {
            $status = 'new';
        }

        if (!empty($errors)) {
            $sources = $this->model->getSources();
            $old     = $_POST;
            require __DIR__ . '/../views/leads/create.php';
            return;
        }

        $leadId = $this->model->create([
            'user_id'         => Auth::id(),
            'name'            => $name,
            'email'           => $email,
            'phone'           => $phone,
            'company'         => $company,
            'source'          => $source,
            'estimated_value' => (float)$estimatedValue,
            'status'          => $status,
            'notes'           => $notes,
        ]);

        Auth::setFlash('success', "Lead \"$name\" has been added to your pipeline!");
        Auth::redirect('leads/view?id=' . $leadId);
    }

    /**
     * GET /leads/view or /leads/view/{id} — View lead details & sales stage
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid lead ID.');
            Auth::redirect('leads');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $lead   = $this->model->findById($id, $userId, $role);

        if (!$lead) {
            Auth::setFlash('error', 'Lead not found or access denied.');
            Auth::redirect('leads');
        }

        $userClients = $this->model->getUserClients($userId, $role);

        require __DIR__ . '/../views/leads/view.php';
    }

    /**
     * GET /leads/edit or /leads/edit/{id} — Show lead edit form
     */
    public function edit(?string $routeId = null): void {
        $this->authorize();

        $id = $routeId !== null ? (int)$routeId : (int)($_GET['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid lead ID.');
            Auth::redirect('leads');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $lead   = $this->model->findById($id, $userId, $role);

        if (!$lead) {
            Auth::setFlash('error', 'Lead not found or access denied.');
            Auth::redirect('leads');
        }

        $sources = $this->model->getSources();
        $errors  = [];
        $old     = $lead;

        require __DIR__ . '/../views/leads/edit.php';
    }

    /**
     * POST /leads/edit — Update lead record
     */
    public function update(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('leads');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid lead ID.');
            Auth::redirect('leads');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $lead   = $this->model->findById($id, $userId, $role);

        if (!$lead) {
            Auth::setFlash('error', 'Lead not found or access denied.');
            Auth::redirect('leads');
        }

        $name           = trim($_POST['name'] ?? '');
        $email          = trim($_POST['email'] ?? '');
        $phone          = trim($_POST['phone'] ?? '');
        $company        = trim($_POST['company'] ?? '');
        $source         = trim($_POST['source'] ?? '');
        $customSource   = trim($_POST['custom_source'] ?? '');
        $estimatedValue = trim($_POST['estimated_value'] ?? '0');
        $status         = trim($_POST['status'] ?? 'new');
        $notes          = trim($_POST['notes'] ?? '');
        $clientId       = !empty($_POST['client_id']) && $this->ownsClient((int)$_POST['client_id']) ? (int)$_POST['client_id'] : $lead['client_id'];

        if ($source === 'Other' && !empty($customSource)) {
            $source = $customSource;
        }

        $errors = [];
        if (empty($name)) {
            $errors['name'] = 'Lead name or contact person is required.';
        }

        if (empty($email)) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        }

        if (!is_numeric($estimatedValue) || (float)$estimatedValue < 0) {
            $errors['estimated_value'] = 'Estimated value must be a valid positive number.';
        }

        if (!array_key_exists($status, Lead::STAGES)) {
            $status = $lead['status'];
        }

        if (!empty($errors)) {
            $sources = $this->model->getSources();
            $old     = $_POST;
            $old['id'] = $id;
            require __DIR__ . '/../views/leads/edit.php';
            return;
        }

        $this->model->update($id, [
            'name'            => $name,
            'email'           => $email,
            'phone'           => $phone,
            'company'         => $company,
            'source'          => $source,
            'estimated_value' => (float)$estimatedValue,
            'status'          => $status,
            'notes'           => $notes,
            'client_id'       => $clientId,
        ], $userId, $role);

        Auth::setFlash('success', "Lead \"$name\" updated successfully.");
        Auth::redirect('leads/view?id=' . $id);
    }

    /**
     * POST /leads/status — Quick status change (AJAX or form POST)
     */
    public function status(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('leads');
        }

        Auth::csrfCheck();

        $id     = (int)($_POST['id'] ?? 0);
        $status = trim($_POST['status'] ?? '');
        $isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
               || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

        if ($id <= 0 || !array_key_exists($status, Lead::STAGES)) {
            if ($isAjax) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Invalid parameters']);
                exit;
            }
            Auth::setFlash('error', 'Invalid status update parameters.');
            Auth::redirect('leads');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $updated = $this->model->updateStatus($id, $status, $userId, $role);

        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode([
                'success' => $updated,
                'status'  => $status,
                'label'   => Lead::STAGES[$status] ?? $status,
            ]);
            exit;
        }

        if ($updated) {
            $stageName = Lead::STAGES[$status] ?? $status;
            Auth::setFlash('success', "Lead stage updated to \"$stageName\".");
        } else {
            Auth::setFlash('error', 'Unable to update lead stage.');
        }

        $redirect = !empty($_POST['redirect']) ? $_POST['redirect'] : 'leads';
        Auth::redirect($redirect);
    }

    /**
     * POST /leads/convert — Convert lead to client
     */
    public function convert(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('leads');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        $existingClientId = !empty($_POST['existing_client_id']) ? (int)$_POST['existing_client_id'] : null;

        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid lead ID for conversion.');
            Auth::redirect('leads');
        }

        if ($existingClientId !== null && !$this->ownsClient($existingClientId)) {
            Auth::setFlash('error', 'Choose one of your own clients to merge this lead into.');
            Auth::redirect('leads/view?id=' . $id);
        }

        $userId = Auth::id();
        $role   = Auth::role();

        try {
            $clientId = $this->model->convertToClient($id, $userId, $role, $existingClientId);
            Auth::setFlash('success', 'Lead successfully converted to Client! You can now create projects and invoices for this client.');
            Auth::redirect('clients/view?id=' . $clientId);
        } catch (Exception $e) {
            Auth::setFlash('error', 'Failed to convert lead: ' . $e->getMessage());
            Auth::redirect('leads/view?id=' . $id);
        }
    }

    /**
     * POST /leads/delete — Delete a lead
     */
    public function delete(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('leads');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid lead ID.');
            Auth::redirect('leads');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $lead   = $this->model->findById($id, $userId, $role);

        if (!$lead) {
            Auth::setFlash('error', 'Lead not found or permission denied.');
            Auth::redirect('leads');
        }

        $deleted = $this->model->delete($id, $userId, $role);
        if ($deleted) {
            Auth::setFlash('success', "Lead \"{$lead['name']}\" deleted successfully.");
        } else {
            Auth::setFlash('error', 'Failed to delete lead.');
        }

        Auth::redirect('leads');
    }
}
