<?php
// public/index.php — Front controller: routes all requests

define('ROOT', dirname(__DIR__));

require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/User.php';
require ROOT . '/app/helpers/Auth.php';
require ROOT . '/app/controllers/AuthController.php';
require ROOT . '/app/controllers/DashboardController.php';

// Initialize session for all requests
Auth::start();

// Strip the base directory (e.g. /Syncora/public) so routes work as /signup, /login etc.
$base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');   // e.g. /Syncora/public
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = '/' . ltrim(substr($path, strlen($base)), '/');
$method = $_SERVER['REQUEST_METHOD'];

$auth      = new AuthController();
$dashboard = new DashboardController();

match (true) {
    $uri === '/signup'    && $method === 'GET'  => $auth->signupForm(),
    $uri === '/signup'    && $method === 'POST' => $auth->signup(),
    $uri === '/login'     && $method === 'GET'  => $auth->loginForm(),
    $uri === '/login'     && $method === 'POST' => $auth->login(),
    $uri === '/logout'                          => $auth->logout(),

    ($uri === '/portal' || $uri === '/select-role')       => $auth->selectRole(),

    ($uri === '/auth/google' || $uri === '/login/google') => $auth->googleRedirect(),
    $uri === '/auth/google/callback'                      => $auth->googleCallback(),

    $uri === '/' || $uri === '/dashboard'       => $dashboard->index(),
    $uri === '/dashboard/seed-demo'             => $dashboard->seedDemo(),

    default => (function () {
        http_response_code(404);
        echo '<h2 style="font-family:Inter,sans-serif;padding:2rem">404 — Page not found</h2>';
    })(),
};
