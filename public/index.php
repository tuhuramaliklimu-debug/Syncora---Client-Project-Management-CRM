<?php
// public/index.php — Front controller: routes all requests

define('ROOT', dirname(__DIR__));

require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/User.php';
require ROOT . '/app/helpers/Auth.php';
require ROOT . '/app/controllers/AuthController.php';

$uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$method = $_SERVER['REQUEST_METHOD'];

$auth = new AuthController();

match (true) {
    $uri === '/signup' && $method === 'GET'  => $auth->signupForm(),
    $uri === '/signup' && $method === 'POST' => $auth->signup(),
    $uri === '/login'  && $method === 'GET'  => $auth->loginForm(),
    $uri === '/login'  && $method === 'POST' => $auth->login(),
    $uri === '/logout'                       => $auth->logout(),

    // Placeholder — will be replaced when dashboard is built
    $uri === '/dashboard' => (function () {
        Auth::start();
        if (!Auth::check()) { header('Location: /login'); exit; }
        echo '<h2 style="font-family:Inter,sans-serif;padding:2rem">
              Welcome, ' . htmlspecialchars($_SESSION['user_name']) . '!
              <br><small>' . htmlspecialchars($_SESSION['user_role']) . '</small>
              <br><a href="/logout">Logout</a></h2>';
    })(),

    default => (function () {
        http_response_code(404);
        echo '<h2 style="font-family:Inter,sans-serif;padding:2rem">404 — Page not found</h2>';
    })(),
};

