<?php
/**
 * Load demo data from the command line.
 *   php database/seed.php            (only if the database is empty)
 *   php database/seed.php --reset    (wipes every table first)
 */
define('BASE_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Colombo');
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';
require __DIR__ . '/Seeder.php';

try {
    Database::get();
} catch (RuntimeException $ex) {
    fwrite(STDERR, "Cannot connect to the database: " . $ex->getMessage() . "\nStart MySQL in XAMPP (or run with DB_DRIVER=sqlite).\n");
    exit(1);
}
if (in_array('--reset', $argv ?? [], true)) {
    Database::truncateAll();
}
if (!Seeder::isEmpty()) {
    echo "Database already has data - run with --reset to start over.\n";
    exit;
}
Seeder::demo();
echo "Demo data loaded.\n  Admin : admin@library.lk / Admin@123\n  Librarian: librarian@library.lk / Librarian@123\n  Member: nimal@example.com / Member@123\n";
