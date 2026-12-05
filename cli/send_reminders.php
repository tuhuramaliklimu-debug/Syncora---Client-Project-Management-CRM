<?php
// cli/send_reminders.php — Automatic payment reminders for overdue invoices.
//
// Sends a reminder (in-app + email when MAIL_* is set) when an invoice reaches
// 1, 7, 14 and 30 days overdue (Invoice::AUTO_REMINDER_DAYS). Safe to run any number of
// times a day: an invoice only gets a new reminder when it has had fewer reminders
// (manual ones count) than schedule steps reached, and never twice within 24 hours.
//
// Run:        C:\xampp\php\php.exe C:\xampp\htdocs\Syncora\cli\send_reminders.php
// Preview:    ... send_reminders.php --dry-run
// Schedule:   Windows Task Scheduler, daily — command in AI_LOG.md, Phase 23.

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

define('ROOT', dirname(__DIR__));
require ROOT . '/app/config/env.php';
require ROOT . '/app/config/Database.php';
require ROOT . '/app/models/Invoice.php';

// Links in emails need the app's address; there is no HTTP request to guess it from here.
if (!getenv('APP_URL')) {
    putenv('APP_URL=http://localhost/' . basename(ROOT) . '/public');
}

$dryRun = in_array('--dry-run', $argv, true);
$today  = strtotime(date('Y-m-d'));
$model  = new Invoice();
$counts = ['emailed' => 0, 'ok' => 0, 'skipped' => 0, 'failed' => 0];

echo '[' . date('Y-m-d H:i:s') . '] Automatic payment reminders' . ($dryRun ? ' (dry run)' : '') . PHP_EOL;

foreach ($model->getAutoReminderCandidates() as $inv) {
    $daysLate = (int)(($today - strtotime($inv['due_date'])) / 86400);
    $due      = Invoice::reminderStepsReached($daysLate);
    if ((int)$inv['reminders_sent'] >= $due) {
        continue; // already reminded for every step reached so far
    }

    $label = sprintf('%s (%d day%s late, reminder %d)', $inv['invoice_number'], $daysLate, $daysLate === 1 ? '' : 's', $inv['reminders_sent'] + 1);
    if ($dryRun) {
        echo "  would send  $label" . PHP_EOL;
        $counts['skipped']++;
        continue;
    }

    try {
        $result = $model->sendReminder((int)$inv['id'], (int)$inv['owner_id']);
    } catch (Throwable $e) {
        $result = 'error';
        error_log('[send_reminders] ' . $inv['invoice_number'] . ': ' . $e->getMessage());
    }

    match ($result) {
        'emailed' => [$counts['emailed']++, print("  sent       $label — in-app + email" . PHP_EOL)],
        'ok'      => [$counts['ok']++,      print("  sent       $label — in-app only (email off or failed)" . PHP_EOL)],
        'too_soon', 'not_overdue', 'no_client', 'not_found'
                  => [$counts['skipped']++, print("  skipped    $label — $result" . PHP_EOL)],
        default   => [$counts['failed']++,  print("  FAILED     $label" . PHP_EOL)],
    };
}

printf('Done: %d emailed, %d in-app only, %d skipped, %d failed.%s',
    $counts['emailed'], $counts['ok'], $counts['skipped'], $counts['failed'], PHP_EOL);
exit($counts['failed'] > 0 ? 1 : 0);
