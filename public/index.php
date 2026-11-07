<?php
// public/index.php — Front controller: routes all requests

define('ROOT', dirname(__DIR__));

require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/User.php';
require ROOT . '/app/helpers/Auth.php';
require ROOT . '/app/controllers/AuthController.php';

// Strip the base directory (e.g. /Syncora/public) so routes work as /signup, /login etc.
$base   = rtrim(dirname($_SERVER['SCRIPT_NAME']), '/');   // e.g. /Syncora/public
$path   = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$uri    = '/' . ltrim(substr($path, strlen($base)), '/');
$method = $_SERVER['REQUEST_METHOD'];

$auth = new AuthController();

match (true) {
    $uri === '/signup'    && $method === 'GET'  => $auth->signupForm(),
    $uri === '/signup'    && $method === 'POST' => $auth->signup(),
    $uri === '/login'     && $method === 'GET'  => $auth->loginForm(),
    $uri === '/login'     && $method === 'POST' => $auth->login(),
    $uri === '/logout'                          => $auth->logout(),

    // Placeholder — replaced when dashboard is built
    $uri === '/dashboard' => (function () {
        Auth::start();
        if (!Auth::check()) { Auth::redirect('login'); }
        echo '<h2 style="font-family:Inter,sans-serif;padding:2rem">
              Welcome, ' . htmlspecialchars($_SESSION['user_name']) . '!
              <br><small>' . htmlspecialchars($_SESSION['user_role']) . '</small>
              <br><a href="' . Auth::base('logout') . '">Logout</a></h2>';
    })(),

    default => (function () {
        http_response_code(404);
        echo '<h2 style="font-family:Inter,sans-serif;padding:2rem">404 — Page not found</h2>';
    })(),
};
