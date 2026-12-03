<?php
/**
 * Daily reminder job (due-soon and overdue notices).
 *   php bin/send_reminders.php
 * Schedule it: Linux cron  `0 8 * * * php /path/LibraryPro/bin/send_reminders.php`
 *              Windows Task Scheduler: C:\xampp\php\php.exe C:\xampp\htdocs\LibraryPro\bin\send_reminders.php
 */
define('BASE_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Colombo');
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';
try {
    $r = Reminder::run();
} catch (RuntimeException $ex) {
    fwrite(STDERR, 'Database error: ' . $ex->getMessage() . "\n");
    exit(1);
}
echo "Reminders sent - due soon: {$r['due_soon']}, overdue: {$r['overdue']}, reservations expired: {$r['reservations_expired']}\n";
