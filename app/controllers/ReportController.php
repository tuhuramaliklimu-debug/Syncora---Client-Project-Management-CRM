<?php
// app/controllers/ReportController.php — Project & financial reports, CSV export, printable view
//
// Freelancers (own data) and admins (all data, read-only). Clients are refused (PRD §5.12).
// PDF = the browser's Print → Save as PDF on the print-styled report page (no PDF library).

require_once __DIR__ . '/../models/Report.php';
require_once __DIR__ . '/../helpers/Auth.php';
require_once __DIR__ . '/../helpers/Money.php';
require_once __DIR__ . '/../helpers/JsonResponder.php';

class ReportController {
    use JsonResponder;

    private const TABS     = ['projects' => 'Projects', 'financial' => 'Financial'];
    private const EXPORTS  = ['projects', 'invoices', 'payments'];
    private const MAX_DAYS = 1830; // ~5 years

    private Report $model;

    public function __construct() {
        $this->model = new Report();
    }

    /**
     * GET /reports — ?tab=projects|financial & preset/from/to/client_id/project_id
     */
    public function index(): void {
        $this->authorize();
        [$filters, $error] = $this->filters();
        $tab = isset(self::TABS[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'projects';

        $userId  = Auth::id();
        $role    = Auth::role();
        $options = $this->model->filterOptions($userId, $role);
        $tabs    = self::TABS;

        if ($tab === 'projects') {
            $report = $this->model->projectReport($userId, $role, $filters);
        } else {
            $summary  = $this->model->financialSummary($userId, $role, $filters);
            $monthly  = $this->model->monthly($userId, $role, $filters);
            $methods  = $this->model->byMethod($userId, $role, $filters);
            $clients  = $this->model->byClient($userId, $role, $filters);
            $invoices = $this->model->invoices($userId, $role, $filters);
            $payments = $this->model->payments($userId, $role, $filters);
        }

        require __DIR__ . '/../views/reports/index.php';
    }

    /**
     * GET /reports/export?type=projects|invoices|payments & same filters — CSV download
     */
    public function export(): void {
        $this->authorize();
        [$filters, $error] = $this->filters();
        $type = (string)($_GET['type'] ?? '');
        if (!in_array($type, self::EXPORTS, true) || $error) {
            Auth::setFlash('error', $error ?: 'Unknown export.');
            Auth::redirect('reports');
        }

        $userId = Auth::id();
        $role   = Auth::role();
        $cur    = Money::symbol();
        $money  = fn($v) => number_format((float)$v, 2, '.', '');

        if ($type === 'projects') {
            $report = $this->model->projectReport($userId, $role, $filters);
            $header = ['Project', 'Client', 'Status', 'Start', 'Deadline', "Budget ($cur)", 'Tasks done', 'Tasks total',
                       'Milestones done', 'Milestones total', 'Approved changes', "Change cost ($cur)",
                       "Invoiced ($cur)", "Paid ($cur)", "Outstanding ($cur)"];
            $rows = array_map(fn($r) => [
                $r['title'], $r['client_name'], Report::PROJECT_STATUSES[$r['status']] ?? $r['status'],
                $r['start_date'], $r['deadline'], $money($r['budget']), $r['tasks_done'], $r['tasks_total'],
                $r['milestones_done'], $r['milestones_total'], $r['changes_approved'], $money($r['changes_cost']),
                $money($r['invoiced']), $money($r['paid']), $money($r['outstanding']),
            ], $report['rows']);
            $t = $report['totals'];
            $rows[] = ['TOTAL', '', '', '', '', $money($t['budget']), '', '', '', '', '', $money($t['changes_cost']),
                       $money($t['invoiced']), $money($t['paid']), $money($t['outstanding'])];
        } elseif ($type === 'invoices') {
            $list   = $this->model->invoices($userId, $role, $filters);
            $header = ['Invoice', 'Client', 'Project', 'Issued', 'Due', "Total ($cur)", "Paid ($cur)", "Balance ($cur)", 'Status'];
            $rows   = array_map(fn($r) => [
                $r['invoice_number'], $r['client_name'], $r['project_title'], $r['issue_date'], $r['due_date'],
                $money($r['total_amount']), $money($r['paid_amount']), $money($r['balance']), $r['status'],
            ], $list);
            $rows[] = ['TOTAL', '', '', '', '', $money(array_sum(array_column($list, 'total_amount'))),
                       $money(array_sum(array_column($list, 'paid_amount'))), $money(array_sum(array_column($list, 'balance'))), ''];
        } else {
            $list   = $this->model->payments($userId, $role, $filters);
            $header = ['Date', 'Invoice', 'Client', 'Project', 'Method', 'Reference', "Amount ($cur)"];
            $rows   = array_map(fn($r) => [
                $r['payment_date'], $r['invoice_number'], $r['client_name'], $r['project_title'],
                $r['payment_method'], $r['transaction_reference'], $money($r['amount']),
            ], $list);
            $rows[] = ['TOTAL', '', '', '', '', '', $money(array_sum(array_column($list, 'amount')))];
        }

        $name = sprintf('syncora-%s-%s-to-%s.csv', $type, $filters['from'], $filters['to']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $name . '"');
        header('Cache-Control: private, no-store');
        header('X-Content-Type-Options: nosniff');

        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (৳, Bangla names)
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'csvSafe'], $row));
        }
        fclose($out);
        exit;
    }

    /** Neutralise spreadsheet formulas in text cells (CSV injection); numbers pass through. */
    public static function csvSafe(mixed $value): string {
        $value = (string)($value ?? '');
        return $value !== '' && !is_numeric($value) && strpbrk($value[0], "=+-@\t\r") !== false ? "'" . $value : $value;
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function authorize(): void {
        $this->requireLogin();
        if (!in_array(Auth::role(), ['freelancer', 'admin'], true)) {
            $this->deny('Reports are available to freelancers only.');
        }
    }

    /**
     * Validated filters + an error message (invalid custom dates fall back to "this year").
     * @return array{0: array, 1: ?string}
     */
    private function filters(): array {
        $today  = $this->model->today();
        $preset = (string)($_GET['preset'] ?? 'year');
        $preset = isset(Report::PRESETS[$preset]) ? $preset : 'year';
        $error  = null;

        if ($preset === 'custom') {
            $from = (string)($_GET['from'] ?? '');
            $to   = (string)($_GET['to'] ?? '');
            if (!$this->isDate($from) || !$this->isDate($to)) {
                $error = 'Please enter valid start and end dates.';
            } elseif ($from > $to) {
                $error = 'The start date must be on or before the end date.';
            } elseif ((strtotime($to) - strtotime($from)) / 86400 > self::MAX_DAYS) {
                $error = 'Please choose a range of 5 years or less.';
            }
            if ($error) {
                $preset = 'year';
            }
        }
        if ($preset !== 'custom') {
            [$from, $to] = Report::presetRange($preset, $today);
        }

        return [[
            'preset'     => $preset,
            'from'       => $from,
            'to'         => $to,
            'client_id'  => max(0, (int)($_GET['client_id'] ?? 0)),
            'project_id' => max(0, (int)($_GET['project_id'] ?? 0)),
        ], $error];
    }

    private function isDate(string $value): bool {
        $d = DateTime::createFromFormat('!Y-m-d', $value);
        return $d !== false && $d->format('Y-m-d') === $value;
    }
}
