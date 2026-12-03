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
        $taskChart      = $this->model->getTaskCompletion($userId, $role);
        $scopeChart     = $this->model->getScopeStats($userId, $role);

        // 3. Render dashboard view
        require __DIR__ . '/../views/dashboard/index.php';
    }
}

