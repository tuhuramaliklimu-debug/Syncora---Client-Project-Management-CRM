<?php
// public/index.php — Syncora front controller
//
// Every HTTP request is routed through this file (enforced by public/.htaccess).
// Responsibilities:
//   1. Define ROOT and load environment variables from .env
//   2. Bootstrap shared dependencies (DB, helpers)
//   3. Resolve the current URI and HTTP method
//   4. Dispatch to the matching controller action via routes/web.php
//   5. Render a styled 404 if no route matches

// ── 1. Bootstrap ──────────────────────────────────────────────────────────────
define('ROOT', dirname(__DIR__));

require ROOT . '/app/config/env.php';       // Load .env  (must come first)
require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/User.php';
require ROOT . '/app/models/Client.php';
require ROOT . '/app/models/Lead.php';
require ROOT . '/app/models/Project.php';
require ROOT . '/app/models/Milestone.php';
require ROOT . '/app/models/Task.php';
require ROOT . '/app/models/Notification.php';
require ROOT . '/app/models/ScopeRequest.php';
require ROOT . '/app/models/Invoice.php';
require ROOT . '/app/models/ProjectFile.php';
require ROOT . '/app/models/Report.php';
require ROOT . '/app/helpers/Auth.php';
require ROOT . '/app/controllers/AuthController.php';
require ROOT . '/app/controllers/HomeController.php';
require ROOT . '/app/controllers/DashboardController.php';
require ROOT . '/app/controllers/ClientController.php';
require ROOT . '/app/controllers/LeadController.php';
require ROOT . '/app/controllers/ProjectController.php';
require ROOT . '/app/controllers/MilestoneController.php';
require ROOT . '/app/controllers/TaskController.php';
require ROOT . '/app/controllers/ScopeGuardController.php';
require ROOT . '/app/controllers/NotificationController.php';
require ROOT . '/app/controllers/InvoiceController.php';
require ROOT . '/app/controllers/FileController.php';
require ROOT . '/app/controllers/ReportController.php';
require ROOT . '/app/controllers/ProfileController.php';
require ROOT . '/app/controllers/AdminController.php';
require ROOT . '/app/controllers/FormController.php';
require ROOT . '/app/controllers/ApiController.php';

// Start session once for all requests
Auth::start();

// ── 2. Resolve request URI and method ─────────────────────────────────────────
// Strip the application base (e.g. /Syncora/public) so routes are plain /slug paths
$base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = '/' . ltrim(substr($path, strlen($base)), '/');
$method = $_SERVER['REQUEST_METHOD'];

// ── 3. Dispatch ───────────────────────────────────────────────────────────────
// routes/web.php returns an array of [ METHOD, URI, ControllerClass, action ]
$routes = require ROOT . '/routes/web.php';

foreach ($routes as [$routeMethod, $routeUri, $controllerClass, $action]) {
    if ($method !== $routeMethod) {
        continue;
    }

    // 1. Direct exact match
    if ($uri === $routeUri) {
        (new $controllerClass())->$action();
        exit;
    }

    // 2. Dynamic route parameters match (e.g. /clients/view/{id})
    if (strpos($routeUri, '{') !== false) {
        $pattern = '#^' . preg_replace('#\{[a-zA-Z0-9_]+\}#', '([^/]+)', $routeUri) . '$#';
        if (preg_match($pattern, $uri, $matches)) {
            array_shift($matches);
            (new $controllerClass())->$action(...$matches);
            exit;
        }
    }
}

// ── 4. No route matched → 404 ─────────────────────────────────────────────────
http_response_code(404);
if (str_starts_with($uri, '/api/')) {
    // API callers get JSON; 405 when the path exists but not for this method.
    $known = array_filter($routes, fn($r) => preg_match('#^' . preg_replace('#\{[a-zA-Z0-9_]+\}#', '[^/]+', $r[1]) . '$#', $uri));
    if ($known) {
        http_response_code(405);
        header('Allow: ' . implode(', ', array_unique(array_column($known, 0))));
    }
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => $known ? 'Method not allowed.' : 'Not found.']);
    exit;
}
require ROOT . '/app/views/errors/404.php';
