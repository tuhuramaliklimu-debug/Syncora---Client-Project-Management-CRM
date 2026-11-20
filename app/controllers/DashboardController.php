<?php
// app/controllers/DashboardController.php — Handles dashboard presentation & statistics

require_once __DIR__ . '/../models/Dashboard.php';
require_once __DIR__ . '/../helpers/Auth.php';

class DashboardController {
    private Dashboard $model;

    public function __construct() {
        $this->model = new Dashboard();
    }

    /**
     * Display the main role-specific dashboard
     */
    public function index(): void {
        Auth::start();
        if (!Auth::check()) {
            Auth::redirect('login');
        }

        $userId   = Auth::id();
        $role     = Auth::role();
        $userName = Auth::name();

        // 1. Retrieve role metrics
        $stats = match ($role) {
            'admin'              => $this->model->getAdminStats(),
            'client', 'customer' => $this->model->getClientStats($userId),
            default              => $this->model->getFreelancerStats($userId),
        };

        // 2. Retrieve recent records & charts
        $recentProjects = $this->model->getRecentProjects($userId, $role, 5);
        $recentTasks    = $this->model->getRecentTasks($userId, $role, 5);
        $statusChart    = $this->model->getProjectStatusDistribution($userId, $role);
        $revenueChart   = $this->model->getMonthlyRevenue($userId, $role);

        // 3. Render dashboard view
        require __DIR__ . '/../views/dashboard/index.php';
    }

    /**
     * Seed sample records for immediate live testing.
     * Requires POST + valid CSRF token to prevent cross-site request forgery.
     */
    public function seedDemo(): void {
        Auth::start();
        if (!Auth::check()) {
            Auth::redirect('login');
        }

        // Only accept POST — reject any GET/HEAD/etc. attempts
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            exit('Method Not Allowed');
        }

        Auth::csrfCheck();

        $this->model->seedDemoData(Auth::id());
        Auth::redirect('dashboard');
    }
}

