<?php
// app/controllers/ClientController.php — Manages client lifecycle (list, create, edit, delete, view)

require_once __DIR__ . '/../models/Client.php';
require_once __DIR__ . '/../helpers/Auth.php';

class ClientController {
    private Client $model;

    public function __construct() {
        $this->model = new Client();
    }

    /**
     * Guard: Ensure user is logged in and is authorized to manage clients
     */
    private function authorize(): void {
        Auth::start();
        if (!Auth::check()) {
            Auth::redirect('login');
        }

        if (Auth::role() === 'client') {
            Auth::setFlash('error', 'Client portal users cannot access the client directory.');
            Auth::redirect('dashboard');
        }
    }

    /**
     * GET /clients — Client directory list with search, status filters, and stats
     */
    public function index(): void {
        $this->authorize();

        $userId = Auth::id();
        $role   = Auth::role();

        $search = trim($_GET['search'] ?? '');
        $status = trim($_GET['status'] ?? '');

        $stats   = $this->model->getStats($userId, $role);
        $pager   = $this->model->getAll($userId, $role, $search ?: null, $status ?: null, max(1, (int)($_GET['page'] ?? 1)));
        $clients = $pager['rows'];

        require __DIR__ . '/../views/clients/index.php';
    }

    /**
     * GET /clients/create — Show new client creation form
     */
    public function create(): void {
        $this->authorize();

        $portalUsers = $this->model->getAvailablePortalUsers();
        $errors      = [];
        $old         = [];

        require __DIR__ . '/../views/clients/create.php';
    }

    /**
     * POST /clients/create — Process client creation
     */
    public function store(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('clients/create');
        }

        Auth::csrfCheck();

        $name         = trim($_POST['name'] ?? '');
        $companyName  = trim($_POST['company_name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $website      = trim($_POST['website'] ?? '');
        $address      = trim($_POST['address'] ?? '');
        $notes        = trim($_POST['notes'] ?? '');
        $status       = trim($_POST['status'] ?? 'active');
        $clientUserId = !empty($_POST['client_user_id']) ? (int)$_POST['client_user_id'] : null;

        $errors = [];

        if (empty($name)) {
            $errors['name'] = 'Client or contact name is required.';
        } elseif (strlen($name) > 100) {
            $errors['name'] = 'Name cannot exceed 100 characters.';
        }

        if (empty($email)) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 150) {
            $errors['email'] = 'Email cannot exceed 150 characters.';
        }

        if (!in_array($status, ['active', 'inactive', 'archived'], true)) {
            $status = 'active';
        }

        if (!empty($errors)) {
            $portalUsers = $this->model->getAvailablePortalUsers();
            $old         = $_POST;
            require __DIR__ . '/../views/clients/create.php';
            return;
        }

        $clientId = $this->model->create([
            'user_id'        => Auth::id(),
            'client_user_id' => $clientUserId,
            'name'           => $name,
            'company_name'   => $companyName,
            'email'          => $email,
            'phone'          => $phone,
            'address'        => $address,
            'website'        => $website,
            'notes'          => $notes,
            'status'         => $status,
        ]);

        Auth::setFlash('success', 'Client "' . $name . '" was successfully added.');
        Auth::redirect('clients/view?id=' . $clientId);
    }

    /**
     * GET /clients/view or /clients/view/{id} — Detailed client profile and history
     */
    public function view(?string $routeId = null): void {
        $this->authorize();

        $id = (int)($routeId ?: ($_GET['id'] ?? 0));
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid client ID.');
            Auth::redirect('clients');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $client = $this->model->findById($id, $userId, $role);
        if (!$client) {
            Auth::setFlash('error', 'Client not found or you do not have permission to view it.');
            Auth::redirect('clients');
        }

        $projects    = $this->model->getProjects($id, $userId, $role);
        $invoices    = $this->model->getInvoices($id);
        $clientStats = $this->model->getClientStats($id);

        require __DIR__ . '/../views/clients/view.php';
    }

    /**
     * GET /clients/edit or /clients/edit/{id} — Show client edit form
     */
    public function edit(?string $routeId = null): void {
        $this->authorize();

        $id = (int)($routeId ?: ($_GET['id'] ?? 0));
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid client ID.');
            Auth::redirect('clients');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $client = $this->model->findById($id, $userId, $role);
        if (!$client) {
            Auth::setFlash('error', 'Client not found or you do not have permission to edit it.');
            Auth::redirect('clients');
        }

        $portalUsers = $this->model->getAvailablePortalUsers();
        $errors      = [];
        $old         = $client;

        require __DIR__ . '/../views/clients/edit.php';
    }

    /**
     * POST /clients/edit — Process client updates
     */
    public function update(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('clients');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid client ID.');
            Auth::redirect('clients');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $existing = $this->model->findById($id, $userId, $role);
        if (!$existing) {
            Auth::setFlash('error', 'Client not found.');
            Auth::redirect('clients');
        }

        $name         = trim($_POST['name'] ?? '');
        $companyName  = trim($_POST['company_name'] ?? '');
        $email        = trim($_POST['email'] ?? '');
        $phone        = trim($_POST['phone'] ?? '');
        $website      = trim($_POST['website'] ?? '');
        $address      = trim($_POST['address'] ?? '');
        $notes        = trim($_POST['notes'] ?? '');
        $status       = trim($_POST['status'] ?? 'active');
        $clientUserId = !empty($_POST['client_user_id']) ? (int)$_POST['client_user_id'] : null;

        $errors = [];

        if (empty($name)) {
            $errors['name'] = 'Client or contact name is required.';
        } elseif (strlen($name) > 100) {
            $errors['name'] = 'Name cannot exceed 100 characters.';
        }

        if (empty($email)) {
            $errors['email'] = 'Email address is required.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Please enter a valid email address.';
        } elseif (strlen($email) > 150) {
            $errors['email'] = 'Email cannot exceed 150 characters.';
        }

        if (!in_array($status, ['active', 'inactive', 'archived'], true)) {
            $status = 'active';
        }

        if (!empty($errors)) {
            $portalUsers = $this->model->getAvailablePortalUsers();
            $client      = array_merge($existing, $_POST);
            $old         = $_POST;
            require __DIR__ . '/../views/clients/edit.php';
            return;
        }

        $this->model->update($id, $userId, $role, [
            'client_user_id' => $clientUserId,
            'name'           => $name,
            'company_name'   => $companyName,
            'email'          => $email,
            'phone'          => $phone,
            'address'        => $address,
            'website'        => $website,
            'notes'          => $notes,
            'status'         => $status,
        ]);

        Auth::setFlash('success', 'Client "' . $name . '" was updated successfully.');
        Auth::redirect('clients/view?id=' . $id);
    }

    /**
     * POST /clients/delete — Delete a client
     */
    public function delete(): void {
        $this->authorize();

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('clients');
        }

        Auth::csrfCheck();

        $id = (int)($_POST['id'] ?? 0);
        if ($id <= 0) {
            Auth::setFlash('error', 'Invalid client ID.');
            Auth::redirect('clients');
        }

        $userId = Auth::id();
        $role   = Auth::role();

        $client = $this->model->findById($id, $userId, $role);
        if (!$client) {
            Auth::setFlash('error', 'Client not found or you do not have permission to delete it.');
            Auth::redirect('clients');
        }

        $deleted = $this->model->delete($id, $userId, $role);
        if ($deleted) {
            Auth::setFlash('success', 'Client "' . $client['name'] . '" has been permanently deleted.');
        } else {
            Auth::setFlash('error', 'Unable to delete client. Check if any associated records prevent deletion.');
        }

        Auth::redirect('clients');
    }
}
