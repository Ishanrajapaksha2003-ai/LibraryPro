<?php
/**
 * One autoloader shared by the web front controller, CLI scripts and the tests.
 * Classes are looked up by file name in app/core, app/models and app/controllers.
 * (composer.json declares the same folders as a classmap, so `composer dump-autoload -o` works too.)
 */
spl_autoload_register(static function (string $class): void {
    static $dirs = ['core', 'models', 'controllers'];
    if (strpbrk($class, '\\/') !== false) {
        return;
    }
    foreach ($dirs as $dir) {
        $file = BASE_PATH . "/app/$dir/$class.php";
        if (is_file($file)) {
            require $file;
            return;
        }
    }
});
