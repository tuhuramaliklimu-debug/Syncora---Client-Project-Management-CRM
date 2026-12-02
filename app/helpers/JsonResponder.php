<?php
// app/helpers/JsonResponder.php — Shared response helpers for controllers whose
// actions are called both by Fetch (expects JSON) and by plain form posts
// (expects a flash message + redirect).

trait JsonResponder {
    protected function isAjax(): bool {
        return str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json')
            || strtolower($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'xmlhttprequest';
    }

    /**
     * Finish an action: JSON for Fetch callers, flash + redirect otherwise.
     * On success the client script navigates to $redirect, so the flash is set
     * in both cases and shows on the next page.
     */
    protected function respond(bool $success, string $message, string $redirect, int $status = 200): never {
        if ($success || !$this->isAjax()) {
            Auth::setFlash($success ? 'success' : 'error', $message);
        }
        if ($this->isAjax()) {
            $this->json(['success' => $success, 'message' => $message, 'redirect' => Auth::base($redirect)], $status);
        }
        Auth::redirect($redirect);
        exit;
    }

    protected function deny(string $message, int $status = 403, string $redirect = 'dashboard'): never {
        $this->respond(false, $message, $redirect, $status);
    }

    protected function json(array $payload, int $status): never {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload);
        exit;
    }

    /**
     * Require login; answer 401 JSON to Fetch callers instead of redirecting.
     */
    protected function requireLogin(): void {
        if (!Auth::check()) {
            if ($this->isAjax()) {
                $this->json(['success' => false, 'message' => 'Please log in again.'], 401);
            }
            Auth::redirect('login');
        }
    }

    /**
     * Require POST + valid CSRF token.
     */
    protected function requirePost(string $fallback): void {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            Auth::redirect($fallback);
        }
        Auth::csrfCheck();
    }
}
