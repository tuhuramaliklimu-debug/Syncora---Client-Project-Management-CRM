<?php
// app/controllers/NotificationController.php — Mark in-app notifications as read

require_once __DIR__ . '/../models/Notification.php';
require_once __DIR__ . '/../helpers/Auth.php';

class NotificationController {
    private Notification $model;

    public function __construct() {
        $this->model = new Notification();
    }

    /**
     * POST /notifications/read — mark one notification read and open its link
     */
    public function read(): void {
        $this->guard();

        $notification = $this->model->markRead((int)($_POST['id'] ?? 0), Auth::id());
        $link = $notification['link'] ?? '';

        // Only follow app-relative links such as "scope-guard/view?id=3".
        Auth::redirect(preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*(\?[A-Za-z0-9_=&-]*)?$#', $link) ? $link : 'dashboard');
    }

    /**
     * POST /notifications/read-all — mark all of the user's notifications read
     */
    public function readAll(): void {
        $this->guard();
        $this->model->markAllRead(Auth::id());

        $back = (string)($_POST['redirect'] ?? '');
        Auth::redirect(preg_match('#^[a-z0-9-]+(/[a-z0-9-]+)*$#', $back) ? $back : 'dashboard');
    }

    private function guard(): void {
        if (!Auth::check()) {
            Auth::redirect('login');
        }
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect('dashboard');
        }
        Auth::csrfCheck();
    }
}
