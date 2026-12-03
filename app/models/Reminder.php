<?php
/**
 * Due-date reminders. Run daily from cron / Windows Task Scheduler (bin/send_reminders.php)
 * or on demand from the admin screen. Each loan is reminded once (flags on the loan row).
 */
class Reminder
{
    /** @return array{due_soon:int, overdue:int, reservations_expired:int} */
    public static function run(?string $today = null): array
    {
        $today = $today ?? today();
        $soonLimit = date('Y-m-d', strtotime($today . ' +' . config('reminder_days') . ' days'));
        $sent = ['due_soon' => 0, 'overdue' => 0, 'reservations_expired' => 0];

        $soon = Database::all(
            'SELECT l.id, l.user_id, l.due_date, b.title FROM loans l JOIN books b ON b.id = l.book_id '
            . 'WHERE l.returned_at IS NULL AND l.due_reminder_sent = 0 AND l.due_date >= ? AND l.due_date <= ?', [$today, $soonLimit]);
        foreach ($soon as $l) {
            Mailer::notifyUser((int) $l['user_id'], 'due_soon', 'Book due soon',
                "'{$l['title']}' is due on " . pretty_date($l['due_date']) . '. Renew it or return it on time to avoid a fine of ' . money(config('fine_per_day')) . ' per day.',
                url('loans/index'));
            Database::run('UPDATE loans SET due_reminder_sent = 1 WHERE id = ?', [$l['id']]);
            $sent['due_soon']++;
        }

        $late = Database::all(
            'SELECT l.id, l.user_id, l.due_date, b.title FROM loans l JOIN books b ON b.id = l.book_id '
            . 'WHERE l.returned_at IS NULL AND l.overdue_reminder_sent = 0 AND l.due_date < ?', [$today]);
        foreach ($late as $l) {
            $days = Loan::daysOverdue($l['due_date'], $today);
            Mailer::notifyUser((int) $l['user_id'], 'overdue', 'Book overdue',
                "'{$l['title']}' was due on " . pretty_date($l['due_date']) . " and is $days day(s) late. The fine grows by " . money(config('fine_per_day')) . ' every day until it is returned.',
                url('loans/index'));
            Database::run('UPDATE loans SET overdue_reminder_sent = 1 WHERE id = ?', [$l['id']]);
            $sent['overdue']++;
        }
        $sent['reservations_expired'] = Reservation::expireStale($today === today() ? null : $today . ' 12:00:00');
        RateLimiter::purgeOld();
        Audit::log('reminders.run', 'loan', null, "due soon: {$sent['due_soon']}, overdue: {$sent['overdue']}, reservations expired: {$sent['reservations_expired']}");
        return $sent;
    }
}
