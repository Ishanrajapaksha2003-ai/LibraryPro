<?php
/** PHPUnit bootstrap: SQLite test database, application autoloader (works with or without `composer install`). */
define('BASE_PATH', dirname(__DIR__, 2));
date_default_timezone_set('Asia/Colombo');
putenv('DB_DRIVER=sqlite');
putenv('LIBRARY_DB=' . sys_get_temp_dir() . '/library_phpunit_' . getmypid() . '.db');
putenv('CACHE_ENABLED=0');

require_once BASE_PATH . '/app/core/helpers.php';
require_once BASE_PATH . '/app/core/autoload.php';
register_shutdown_function(static fn() => @unlink((string) getenv('LIBRARY_DB')));
