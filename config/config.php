<?php
/**
 * Application configuration.
 * Every value can be overridden with an environment variable (Docker, hosting panels, CI) or, on shared
 * hosting where env vars are awkward, with an untracked config/local.php that returns an array of overrides.
 */
$env = static function (string $name, $default) {
    $value = getenv($name);
    return $value === false ? $default : $value;
};
$bool = static function (string $name, bool $default = false) use ($env): bool {
    $v = $env($name, $default ? '1' : '0');
    return in_array(strtolower((string) $v), ['1', 'true', 'yes', 'on'], true);
};

$config = [
    'app_name'         => 'Library Management System',
    'base_url'         => rtrim((string) $env('BASE_URL', 'http://localhost/LibraryPro'), '/'),
    'demo_mode'        => $bool('DEMO_MODE'),           // shows the demo logins and a banner; see bin/reset_demo.php
    'default_locale'   => $env('APP_LOCALE', 'en'),     // en | si | ta
    'google_client_id'     => (string) $env('GOOGLE_CLIENT_ID', ''),      // enables "Continue with Google" (see docs/DEPLOY.md)
    'google_client_secret' => (string) $env('GOOGLE_CLIENT_SECRET', ''),
    'cookie_secure'    => $bool('COOKIE_SECURE'),       // set to 1 behind HTTPS

    // --- Database ---------------------------------------------------------
    'db_driver'        => $env('DB_DRIVER', 'mysql'),          // 'mysql' (XAMPP) or 'sqlite'
    'db_host'          => $env('DB_HOST', '127.0.0.1'),
    'db_port'          => (int) $env('DB_PORT', 3306),
    'db_name'          => $env('DB_NAME', 'library_pro'),       // created automatically
    'db_user'          => $env('DB_USER', 'root'),              // XAMPP default
    'db_pass'          => $env('DB_PASS', ''),                  // XAMPP default (empty)
    'db_path'          => $env('LIBRARY_DB', __DIR__ . '/../database/library.db'),   // sqlite only

    // --- Library business rules ---------------------------------------------
    'loan_days'        => 14,    // standard loan period
    'renew_days'       => 7,     // extension per renewal
    'max_renewals'     => 1,     // renewals allowed per loan
    'max_active_loans' => 3,     // books a member may hold at once
    'fine_per_day'     => 10.0,  // Rs. per overdue day
    'per_page'         => 8,     // catalogue page size
    'list_per_page'    => 15,    // page size of the long admin lists (loans, members, audit ...)
    'reservation_hold_days' => 3, // a 'ready' reservation is released after this many days if not collected

    // --- Notifications / e-mail ---------------------------------------------
    'reminder_days'    => 2,     // send a "due soon" reminder this many days before the due date
    'mail_driver'      => $env('MAIL_DRIVER', $bool('MAIL_ENABLED') ? 'mail' : 'log'),   // log | mail | smtp
    'mail_from'        => $env('MAIL_FROM', 'library@localhost'),
    'mail_from_name'   => $env('MAIL_FROM_NAME', 'Library Management System'),
    'smtp_host'        => $env('SMTP_HOST', ''),
    'smtp_port'        => (int) $env('SMTP_PORT', 587),
    'smtp_user'        => $env('SMTP_USER', ''),
    'smtp_pass'        => $env('SMTP_PASS', ''),
    'smtp_secure'      => $env('SMTP_SECURE', 'tls'),            // tls (STARTTLS) | ssl | none
    'smtp_timeout'     => 10,

    // --- Online payments ------------------------------------------------------
    'payment_gateway'  => $env('PAYMENT_GATEWAY', 'demo'),       // demo | stripe | payhere
    'stripe_secret_key'     => $env('STRIPE_SECRET_KEY', ''),    // sk_test_...
    'stripe_webhook_secret' => $env('STRIPE_WEBHOOK_SECRET', ''),// whsec_...
    'stripe_currency'       => $env('STRIPE_CURRENCY', 'lkr'),
    'payhere_merchant_id'     => $env('PAYHERE_MERCHANT_ID', ''),
    'payhere_merchant_secret' => $env('PAYHERE_MERCHANT_SECRET', ''),
    'payhere_sandbox'         => $bool('PAYHERE_SANDBOX', true),

    // --- Security ---------------------------------------------------------------
    'login_max_attempts'  => 5,      // failed sign-ins per e-mail + IP ...
    'login_window_min'    => 15,     // ... within this many minutes lock the sign-in
    'login_ip_max'        => 30,     // failed sign-ins from one IP in the same window
    'reset_ttl_min'       => 60,     // password-reset link lifetime
    'reset_max_requests'  => 3,      // reset e-mails per address / IP per hour
    'totp_issuer'         => 'Library',

    // --- Misc -----------------------------------------------------------------------
    'cache_enabled'    => $bool('CACHE_ENABLED', true),
    'cache_ttl'        => 300,       // seconds for analytics / dashboard caches
    'openlibrary_url'  => 'https://openlibrary.org',
    'googlebooks_url'  => 'https://www.googleapis.com/books/v1',
];

// untracked per-installation overrides (shared hosting without environment variables)
$local = __DIR__ . '/local.php';
if (is_file($local)) {
    $override = require $local;
    if (is_array($override)) {
        $config = array_replace($config, $override);
    }
}
return $config;
