<?php
// app/controllers/AdminController.php — Admin-only user management: list users, suspend/reactivate, change role.
// Suspension takes effect on the user's next request (Auth::check re-reads status).
// Admins can never act on their own account, so at least one active admin always remains.

require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';

class AdminController {
    use JsonResponder;

    private User $user;

    public function __construct() {
        $this->user = new User();
    }

    // GET /admin/users
    public function users(): void {
        $this->requireAdmin();

        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'role'   => isset(User::ROLES[$_GET['role'] ?? '']) ? $_GET['role'] : '',
            'status' => isset(User::STATUSES[$_GET['status'] ?? '']) ? $_GET['status'] : '',
        ];
        $page = max(1, (int)($_GET['page'] ?? 1));

        [$users, $total] = $this->user->adminList($filters['search'], $filters['role'], $filters['status'], $page);
        $pages = max(1, (int)ceil($total / User::ADMIN_PER_PAGE));
        $stats = $this->user->adminStats();
        $meId  = (int)Auth::id();

        require __DIR__ . '/../views/admin/users.php';
    }

    // POST /admin/users/status
    public function status(): void {
        $this->requireAdmin();
        $this->requirePost('admin/users');
        $target = $this->target();
        $status = $_POST['status'] ?? '';

        if (!in_array($status, ['active', 'suspended'], true)) {
            $this->deny('Choose a valid status.', 422, 'admin/users');
        }
        $this->user->setStatus((int)$target['id'], $status);
        $this->respond(true, $status === 'suspended'
            ? "{$target['name']} has been suspended and signed out."
            : "{$target['name']} has been reactivated.", 'admin/users');
    }

    // POST /admin/users/role
    public function role(): void {
        $this->requireAdmin();
        $this->requirePost('admin/users');
        $target = $this->target();
        $role   = $_POST['role'] ?? '';

        if (!isset(User::ROLES[$role])) {
            $this->deny('Choose a valid role.', 422, 'admin/users');
        }
        $this->user->setRole((int)$target['id'], $role);
        $this->respond(true, "{$target['name']} is now " . User::ROLES[$role] . '.', 'admin/users');
    }

    private function requireAdmin(): void {
        $this->requireLogin();
        if (Auth::role() !== 'admin') {
            $this->deny('Only administrators can manage users.');
        }
    }

    /** The user being acted on; never the signed-in admin themselves. */
    private function target(): array {
        $user = $this->user->findById((int)($_POST['id'] ?? 0));
        if (!$user) {
            $this->deny('User not found.', 404, 'admin/users');
        }
        if ((int)$user['id'] === (int)Auth::id()) {
            $this->deny('You cannot change your own role or status.', 422, 'admin/users');
        }
        return $user;
    }
}
