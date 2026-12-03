<?php
/**
 * Front controller - every request enters here:  index.php?route=<controller>/<action>
 * It starts the session, loads the current user, checks the CSRF token on POST
 * requests and dispatches to the matching Controller method.
 */
declare(strict_types=1);

define('BASE_PATH', __DIR__);
date_default_timezone_set('Asia/Colombo');

session_name('library_session');
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';

// never show PHP errors or stack traces to visitors (XAMPP ships with display_errors on); set APP_DEBUG=1 while developing
if (getenv('APP_DEBUG') !== '1') {
    ini_set('display_errors', '0');
}
ini_set('session.use_strict_mode', '1');
ini_set('session.gc_maxlifetime', (string) (30 * 86400));   // lets "Remember me" sessions survive on the server
set_exception_handler(function (Throwable $ex): void {
    error_log('Library unhandled ' . get_class($ex) . ': ' . $ex->getMessage() . ' at ' . $ex->getFile() . ':' . $ex->getLine());
    if (getenv('APP_DEBUG') === '1') {
        throw $ex;
    }
    abort(500);
});
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => (bool) config('cookie_secure')]);
session_start();
send_security_headers((string) ($_GET['route'] ?? ''));

// JSON request bodies are exposed through $_POST so controllers read input one way
if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') === 0) {
    $decoded = json_decode((string) file_get_contents('php://input'), true);
    $_POST = is_array($decoded) ? $decoded : [];
}

try {
    // first run: no accounts yet -> setup wizard
    if (!is_api_request() && (int) Database::scalar('SELECT COUNT(*) FROM users') === 0 && ($_GET['route'] ?? '') !== 'install/index') {
        redirect('install.php');
    }

    // load the signed-in user (and drop deactivated accounts)
    if (!empty($_SESSION['user_id'])) {
        $user = User::find((int) $_SESSION['user_id']);
        if ($user && $user['is_active']) {
            $GLOBALS['current_user'] = $user;
        } else {
            session_unset();
        }
    }

    // API clients may authenticate with a personal access token instead of the session cookie
    $bearer = bearer_token();
    if ($bearer !== null && is_api_request()) {
        $tokenUser = ApiToken::authenticate($bearer);
        if (!$tokenUser) {
            api_error(401, 'Invalid, expired or revoked API token');
        }
        $GLOBALS['current_user'] = $tokenUser;
        $GLOBALS['token_auth'] = true;
    }
} catch (RuntimeException $ex) {
    http_response_code(503);
    if (is_api_request()) {
        api_error(503, 'Database unavailable');
    }
    $dbError = $ex->getMessage();
    require BASE_PATH . '/app/views/db_error.php';
    exit;
}

I18n::boot();

// CSRF protection for every cookie-authenticated POST (form field or X-CSRF-Token header).
// Exempt: JSON login (needs credentials), bearer-token API calls (no ambient cookie to abuse) and the
// gateway server-to-server callbacks, which are authenticated by their own signatures.
const CSRF_EXEMPT_ROUTES = ['api/login', 'payments/stripeWebhook', 'payments/payhereNotify'];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($GLOBALS['token_auth']) && !in_array($_GET['route'] ?? '', CSRF_EXEMPT_ROUTES, true)) {
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if ($sent === '' || !hash_equals($_SESSION['_csrf'] ?? '', (string) $sent)) {
        abort(400, 'Invalid or missing security token. Please reload the page.');
    }
}

// routing
$route = (string) ($_GET['route'] ?? 'dashboard/index');
$parts = explode('/', $route) + [1 => 'index'];
[$controllerName, $action] = [$parts[0], $parts[1] ?: 'index'];

if (!preg_match('/^[a-z]+$/', $controllerName) || !preg_match('/^[a-zA-Z]+$/', $action)) {
    abort(404);
}
$class = ucfirst($controllerName) . 'Controller';
if (!class_exists($class) || !method_exists($class, $action)) {
    abort(404);
}
$method = new ReflectionMethod($class, $action);
if (!$method->isPublic() || $method->isStatic() || $method->class !== $class) {
    abort(404);
}

(new $class())->$action();
