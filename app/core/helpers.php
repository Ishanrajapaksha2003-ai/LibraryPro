<?php
/** Small global helper functions used by controllers and views. */

function config(?string $key = null)
{
    $cfg = &config_store();
    return $key === null ? $cfg : ($cfg[$key] ?? null);
}

/** Replace configuration values at runtime (used by the automated tests). */
function config_override(array $values): void
{
    $cfg = &config_store();
    $cfg = array_replace($cfg, $values);
}

function &config_store(): array
{
    static $cfg = null;
    if ($cfg === null) {
        $cfg = require BASE_PATH . '/config/config.php';
    }
    return $cfg;
}

/** Translate a UI string (see app/lang). */
function __(string $key, array $vars = []): string
{
    return I18n::t($key, $vars);
}

/** Current page URL with another interface language. */
function lang_url(string $locale): string
{
    return 'index.php?' . http_build_query(array_merge($_GET, ['lang' => $locale]));
}

/** Escape output (prevents XSS). */
function e($value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/** Build a URL to a route such as "books/detail". */
function url(string $route, array $params = []): string
{
    $query = ['route' => $route] + $params;
    $query = array_filter($query, fn($v) => $v !== null && $v !== '');
    return 'index.php?' . http_build_query($query);
}

/** URL of a file in public/ with a ?v=<mtime> suffix, so browsers cache it for a long time but reload it after every change. */
/** "Remember me": keep the session cookie for 30 days instead of until the browser closes. */
function remember_session(): void
{
    $c = session_get_cookie_params();
    setcookie(session_name(), session_id(), ['expires' => time() + 30 * 86400, 'path' => $c['path'], 'domain' => $c['domain'],
        'secure' => (bool) $c['secure'], 'httponly' => true, 'samesite' => 'Lax']);
}

/** Per-request nonce for the few inline scripts; the Content-Security-Policy only trusts scripts that carry it. */
function csp_nonce(): string
{
    static $nonce = null;
    return $nonce ??= rtrim(strtr(base64_encode(random_bytes(16)), '+/', '-_'), '=');
}

function send_security_headers(string $route = ''): void
{
    if (headers_sent()) {
        return;
    }
    $swagger = $route === 'api/swagger';
    $unpkg   = $swagger ? ' https://unpkg.com' : '';
    $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'none'"
         . "; form-action 'self' https://checkout.stripe.com https://sandbox.payhere.lk https://www.payhere.lk"
         . "; script-src 'self' 'nonce-" . csp_nonce() . "'" . $unpkg
         . "; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com" . $unpkg
         . "; font-src 'self' https://fonts.gstatic.com"
         . "; img-src 'self' data:; connect-src 'self'";
    header('Content-Security-Policy: ' . $csp);
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: DENY');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (config('cookie_secure')) {
        header('Strict-Transport-Security: max-age=15552000');
    }
}

function asset(string $path): string
{
    $file = BASE_PATH . '/public/' . $path;
    return 'public/' . $path . (is_file($file) ? '?v=' . filemtime($file) : '');
}

function money($value): string
{
    return 'Rs. ' . number_format((float) $value, 2);
}

function pretty_date(?string $value): string
{
    return $value ? date('d M Y', strtotime(substr($value, 0, 10))) : '-';
}

function today(): string
{
    return date('Y-m-d');
}

function days_between(string $from, string $to): int
{
    return (int) round((strtotime($to) - strtotime($from)) / 86400);
}

// ---- session helpers -------------------------------------------------
function flash(string $category, string $message): void
{
    $_SESSION['flash'][] = [$category, $message];
}

function take_flashes(): array
{
    $messages = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $messages;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function current_user(): ?array
{
    return $GLOBALS['current_user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Admin or librarian: everyone who works the circulation desk. */
function is_staff(): bool
{
    return in_array(current_user()['role'] ?? '', ['admin', 'librarian'], true);
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Only allow redirects back to our own front controller. */
function safe_back(?string $target, string $fallback): string
{
    return ($target && strpos($target, 'index.php?') === 0) ? $target : $fallback;
}

function abort(int $code, string $detail = ''): void
{
    http_response_code($code);
    if (is_api_request()) {
        api_error($code, $detail !== '' ? $detail : ([400 => 'Bad request', 403 => 'Forbidden', 404 => 'Not found', 500 => 'Server error'][$code] ?? 'Error'));
    }
    $messages = [400 => 'Bad request', 403 => 'You do not have permission to view this page', 404 => 'Page not found', 500 => 'Something went wrong'];
    $message = $messages[$code] ?? 'Error';
    $title = (string) $code;
    $layout = current_user() ? 'layout' : 'layout_public';
    ob_start();
    require BASE_PATH . '/app/views/error.php';
    $content = ob_get_clean();
    require BASE_PATH . '/app/views/' . $layout . '.php';
    exit;
}

// ---- view fragments ---------------------------------------------------
function status_badge(string $status): string
{
    if ($status === 'returned') {
        return '<span class="badge info">' . e(__('status.returned')) . '</span>';
    }
    if ($status === 'overdue') {
        return '<span class="badge danger">' . e(__('status.overdue')) . '</span>';
    }
    return '<span class="badge ok">' . e(__('status.on_loan')) . '</span>';
}

/** A small POST form with a single button (used for delete / return / renew ...). Submitted via AJAX when JS is available. */
function post_button(string $url, string $label, string $cls = 'btn small', string $confirm = '', string $extra = ''): string
{
    $onsubmit = $confirm ? ' data-confirm="' . e($confirm) . '"' : '';
    return '<form method="post" action="' . e($url) . '" class="inline" data-ajax' . $onsubmit . '>'
        . csrf_field() . $extra
        . '<button class="' . e($cls) . '" type="submit">' . e($label) . '</button></form>';
}

/** Slice an in-memory list for one page. @return array [rowsOnPage, page, pages, total] */
function paginate(array $rows, int $page, ?int $perPage = null): array
{
    $perPage = max(1, $perPage ?? (int) config('list_per_page'));
    $total = count($rows);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min(max(1, $page), $pages);
    return [array_slice($rows, ($page - 1) * $perPage, $perPage), $page, $pages, $total];
}

/** Numbered pager with previous / next and "..." for long lists. */
function pager(string $route, int $page, int $pages, array $params = []): string
{
    if ($pages <= 1) {
        return '';
    }
    $link = fn(int $p, string $label, string $cls = '') => '<a class="' . $cls . '" href="' . e(url($route, ['page' => $p] + $params)) . '">' . $label . '</a>';
    $html = '<nav class="pager" aria-label="Pagination">';
    if ($page > 1) {
        $html .= $link($page - 1, '&laquo; ' . e(__('common.prev')));
    }
    $shown = array_unique(array_filter(array_merge([1, $pages], range(max(1, $page - 2), min($pages, $page + 2))), fn($p) => $p >= 1 && $p <= $pages));
    sort($shown);
    $prev = 0;
    foreach ($shown as $p) {
        if ($p - $prev > 1) {
            $html .= '<span class="gap">&hellip;</span>';
        }
        $html .= $p === $page ? '<span class="cur" aria-current="page">' . $p . '</span>' : $link($p, (string) $p);
        $prev = $p;
    }
    if ($page < $pages) {
        $html .= $link($page + 1, e(__('common.next')) . ' &raquo;');
    }
    return $html . '<span class="info">' . e(__('common.page_of', ['page' => $page, 'pages' => $pages])) . '</span></nav>';
}

function nav_active(string ...$prefixes): string
{
    $route = $_GET['route'] ?? 'dashboard/index';
    foreach ($prefixes as $prefix) {
        if (strpos($route, $prefix) === 0) {
            return 'active';
        }
    }
    return '';
}

// ---- JSON / API helpers ---------------------------------------------------
function is_api_request(): bool
{
    return strpos((string) ($_GET['route'] ?? ''), 'api/') === 0;
}

/** The token of an "Authorization: Bearer <token>" header, if any. */
function bearer_token(): ?string
{
    $h = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    return preg_match('/^Bearer\s+(\S+)$/i', $h, $m) ? $m[1] : null;
}

/** One-time display values kept in the session across the redirect after a POST. */
function take_recovery_codes(): ?array
{
    $codes = $_SESSION['recovery_codes'] ?? null;
    unset($_SESSION['recovery_codes']);
    return $codes;
}

function take_new_token(): ?string
{
    $t = $_SESSION['new_token'] ?? null;
    unset($_SESSION['new_token']);
    return $t;
}

function is_ajax_request(): bool
{
    return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch';
}

function json_response($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    exit;
}

/**
 * One error shape for the whole API:
 *   {"ok": false, "error": {"code": "not_found", "message": "Book not found", "status": 404}}
 * `code` is stable and machine-readable; `message` is for people. Extra fields (e.g. retry_after) go inside `error`.
 */
function api_error(int $status, string $message, ?string $code = null, array $extra = []): void
{
    $codes = [400 => 'bad_request', 401 => 'unauthenticated', 403 => 'forbidden', 404 => 'not_found', 405 => 'method_not_allowed',
              415 => 'unsupported_media_type', 422 => 'rule_violation', 429 => 'too_many_requests', 500 => 'server_error', 503 => 'unavailable'];
    json_response(['ok' => false, 'error' => ['code' => $code ?? ($codes[$status] ?? 'error'), 'message' => $message, 'status' => $status] + $extra], $status);
}

/** Pagination block shared by every list endpoint. */
function api_meta(int $page, int $perPage, int $total): array
{
    return ['page' => $page, 'per_page' => $perPage, 'total' => $total, 'pages' => max(1, (int) ceil($total / max(1, $perPage)))];
}

function client_ip(): string
{
    return (string) ($_SERVER['REMOTE_ADDR'] ?? 'cli');
}

/** "5 minutes ago" style label for a 'Y-m-d H:i:s' timestamp. */
function time_ago(string $datetime): string
{
    $diff = max(0, time() - strtotime($datetime));
    if ($diff < 60) {
        return 'just now';
    }
    foreach ([[86400, 'day'], [3600, 'hour'], [60, 'minute']] as [$secs, $name]) {
        if ($diff >= $secs) {
            $n = intdiv($diff, $secs);
            return $n . ' ' . $name . ($n > 1 ? 's' : '') . ' ago';
        }
    }
    return 'just now';
}

/** Member card number printed as a barcode: LM + 6 digit id. */
function member_code(int $id): string
{
    return 'LM' . str_pad((string) $id, 6, '0', STR_PAD_LEFT);
}

function parse_member_code(string $code): ?int
{
    $code = strtoupper(trim($code));
    return preg_match('/^LM(\d{1,9})$/', $code, $m) ? (int) $m[1] : null;
}


/** Inline SVG icon from the sprite in app/views/_icons.php (decorative: the label next to it carries the meaning). */
function icon(string $name, string $class = ''): string
{
    return '<svg class="i' . ($class !== '' ? ' ' . e($class) : '') . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"/></svg>';
}

/**
 * Stable "book cloth" colour class (sp0..sp7) for a category name. The same djb2 hash over UTF-8 bytes is used by
 * public/js/app.js, so rows rendered by PHP and by the live search always get the same spine colour.
 */
function spine_class(?string $categoryName): string
{
    $h = 5381;
    foreach (str_split((string) $categoryName) as $ch) {
        $h = (($h * 33) ^ ord($ch)) & 0xFFFFFFFF;
    }
    return 'sp' . ($h % 8);
}


/** One sidebar link: icon + label, marked as the current page when the route starts with one of the prefixes. */
function nav_link(string $route, string $label, string $iconName, string ...$prefixes): string
{
    $active = nav_active(...($prefixes ?: [explode('/', $route)[0]])) === 'active';
    return '<a href="' . e(url($route)) . '"' . ($active ? ' class="active" aria-current="page"' : '') . '>' . icon($iconName) . '<span>' . e($label) . '</span></a>';
}
