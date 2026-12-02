<?php
// app/controllers/HomeController.php — public landing page shown before login.
// Logged-in users go straight to their dashboard.

require_once __DIR__ . '/../helpers/Auth.php';

class HomeController {
    public function index(): void {
        Auth::start();
        if (Auth::check()) {
            Auth::redirect('dashboard');
        }
        require __DIR__ . '/../views/home/index.php';
    }
}
