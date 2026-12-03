<?php
// app/views/milestones/_state.php — shared display state for a milestone row (list, roadmap, detail).

if (!function_exists('msState')) {
    /**
     * @return array{key:string,label:string,done:bool,overdue:bool,soon:bool,chip:string,chipClass:string,icon:string,days:?int}
     */
    function msState(array $m): array {
        $status  = $m['status'] ?? 'pending';
        $done    = $status === 'completed';
        $today   = date('Y-m-d');
        $target  = $m['target_date'] ?? null;
        $overdue = !$done && !empty($target) && $target < $today;
        $soon    = !$done && !$overdue && !empty($target) && $target <= date('Y-m-d', strtotime('+7 days'));
        $key     = $overdue ? 'overdue' : $status;
        $days    = !empty($target) ? (int)(new DateTime($today))->diff(new DateTime($target))->days : null;

        if ($done) {
            $chip = !empty($m['completed_at']) ? 'Reached ' . date('M j', strtotime($m['completed_at'])) : 'Reached';
            $chipClass = 'is-done'; $icon = 'bi-check-circle-fill';
        } elseif ($overdue) {
            $chip = $days . ' ' . ($days === 1 ? 'day' : 'days') . ' late';
            $chipClass = 'is-late'; $icon = 'bi-exclamation-circle-fill';
        } elseif ($soon) {
            $chip = $days === 0 ? 'Due today' : 'Due in ' . $days . ' ' . ($days === 1 ? 'day' : 'days');
            $chipClass = 'is-soon'; $icon = 'bi-alarm';
        } elseif (!empty($target)) {
            $chip = date('M j, Y', strtotime($target));
            $chipClass = ''; $icon = 'bi-calendar3';
        } else {
            $chip = 'No date yet';
            $chipClass = 'is-open'; $icon = 'bi-calendar';
        }

        return [
            'key' => $key, 'label' => Milestone::STATUSES[$key] ?? ucfirst($key),
            'done' => $done, 'overdue' => $overdue, 'soon' => $soon,
            'chip' => $chip, 'chipClass' => $chipClass, 'icon' => $icon, 'days' => $days,
        ];
    }

    /** Icon inside a journey node for each state. */
    function msNodeIcon(string $key): string {
        return match ($key) {
            'completed'   => 'bi-check-lg',
            'overdue'     => 'bi-exclamation-lg',
            'in_progress' => 'bi-play-fill',
            default       => 'bi-flag',
        };
    }
}
