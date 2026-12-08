<?php
// app/controllers/FormController.php — Dynamic forms on the web (PRD 5.13).
// Forms are created by an AI assistant through the MCP server (mcp/server.php) as drafts.
// Here the freelancer reviews, publishes, archives, deletes and reads responses;
// clients fill in published forms from their freelancer.

require_once __DIR__ . '/../models/FormTemplate.php';
require_once __DIR__ . '/../helpers/FormSchema.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';
require_once __DIR__ . '/ReportController.php';

class FormController {
    use JsonResponder;

    private FormTemplate $model;

    public function __construct() {
        $this->model = new FormTemplate();
    }

    // GET /forms
    public function index(): void {
        $this->requireLogin();
        $role     = Auth::role();
        $isClient = FormTemplate::isClientRole($role);
        $forms    = $this->model->listFor((int)Auth::id(), $role);
        require __DIR__ . '/../views/forms/index.php';
    }

    // GET /forms/view?id= — owner: preview + actions + responses; client: fill in
    public function view(): void {
        $this->requireLogin();
        $form = $this->findOrFail((int)($_GET['id'] ?? 0));
        $this->render($form);
    }

    // POST /forms/status — publish / archive / back to draft
    public function status(): void {
        $this->requireLogin();
        $this->requirePost('forms');
        $form   = $this->manageable((int)($_POST['id'] ?? 0));
        $status = (string)($_POST['status'] ?? '');
        if (!isset(FormTemplate::STATUSES[$status])) {
            $this->deny('Choose a valid status.', 422, 'forms/view?id=' . $form['id']);
        }
        $this->model->setStatus((int)$form['id'], $status);
        $this->respond(true, match ($status) {
            'published' => 'Form published. Your clients can now fill it in.',
            'archived'  => 'Form archived. Clients can no longer see it.',
            default     => 'Form moved back to draft.',
        }, 'forms/view?id=' . $form['id']);
    }

    // POST /forms/delete
    public function delete(): void {
        $this->requireLogin();
        $this->requirePost('forms');
        $form = $this->manageable((int)($_POST['id'] ?? 0));
        $this->model->delete((int)$form['id']);
        $this->respond(true, 'Form "' . $form['title'] . '" and its responses were deleted.', 'forms');
    }

    // POST /forms/submit — a client answers a published form
    public function submit(): void {
        $this->requireLogin();
        $this->requirePost('forms');
        if (!FormTemplate::isClientRole(Auth::role())) {
            $this->deny('Only clients can submit forms.', 403, 'forms');
        }
        $form = $this->findOrFail((int)($_POST['id'] ?? 0));
        if ($form['submitted']) {
            $this->deny('You have already answered this form.', 409, 'forms/view?id=' . $form['id']);
        }

        [$answers, $errors] = FormSchema::answers($form['fields'], $_POST['answers'] ?? []);
        if ($errors) {
            http_response_code(422);
            $this->render($form, $errors, (array)($_POST['answers'] ?? []));
            return;
        }
        if (!$this->model->submit($form, $answers, Auth::name())) {
            $this->deny('You have already answered this form.', 409, 'forms/view?id=' . $form['id']);
        }
        $this->respond(true, 'Thank you! Your answers were sent to ' . $form['owner_name'] . '.', 'forms');
    }

    // GET /forms/export?id= — responses as CSV
    public function export(): void {
        $this->requireLogin();
        $form = $this->manageable((int)($_GET['id'] ?? 0));
        $rows = $this->model->submissions((int)$form['id']);

        $name = 'syncora-form-' . $form['id'] . '-responses.csv';
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8
        fputcsv($out, array_merge(['Client', 'Company', 'Submitted'], array_column($form['fields'], 'label')));
        foreach ($rows as $r) {
            $cells = [$r['client_name'] ?? '(deleted client)', $r['company_name'] ?? '', $r['submitted_at']];
            foreach ($form['fields'] as $f) {
                $cells[] = FormSchema::display($r['answers'][$f['key']] ?? null);
            }
            fputcsv($out, array_map([ReportController::class, 'csvSafe'], $cells));
        }
        fclose($out);
        exit;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function findOrFail(int $id): array {
        $form = $this->model->findFor($id, (int)Auth::id(), Auth::role());
        if (!$form) {
            $this->deny('Form not found or you do not have access to it.', 404, 'forms');
        }
        return $form;
    }

    /** A form the caller owns (or any form, for an admin). */
    private function manageable(int $id): array {
        if (!FormTemplate::canManage(Auth::role())) {
            $this->deny('Only freelancers can manage forms.', 403, 'forms');
        }
        return $this->findOrFail($id);
    }

    private function render(array $form, array $errors = [], array $old = []): void {
        $isClient    = FormTemplate::isClientRole(Auth::role());
        $submissions = $isClient ? [] : $this->model->submissions((int)$form['id']);
        require __DIR__ . '/../views/forms/view.php';
    }
}
