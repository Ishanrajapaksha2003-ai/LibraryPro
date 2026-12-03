<?php
/**
 * Database migrations from the command line.
 *   php bin/migrate.php            apply every pending migration
 *   php bin/migrate.php status     list applied / pending migrations
 */
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';

try {
    $pdo = Database::get();                      // connecting already applies pending migrations
    $applied = Migrator::applied($pdo);
    if (($argv[1] ?? '') === 'status') {
        foreach (Migrator::files() as $f) {
            $v = Migrator::version($f);
            echo (in_array($v, $applied, true) ? '[x] ' : '[ ] ') . $v . "\n";
        }
        exit(0);
    }
    echo 'Database is up to date (' . count($applied) . " migrations applied).\n";
} catch (RuntimeException $ex) {
    fwrite(STDERR, 'Migration error: ' . $ex->getMessage() . "\n");
    exit(1);
}
