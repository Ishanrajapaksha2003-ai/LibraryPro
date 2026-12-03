<?php
/**
 * Tiny translation layer: app/lang/<locale>.php return flat key => text arrays; missing keys fall back to English.
 * Locale priority: ?lang= (remembered in session + cookie + account), account setting, session, cookie, APP_LOCALE.
 */
class I18n
{
    private static ?string $current = null;
    private static array $tables = [];

    public static function locales(): array
    {
        return ['en' => 'English', 'si' => 'සිංහල', 'ta' => 'தமிழ்'];
    }

    public static function valid(?string $loc): bool
    {
        return $loc !== null && isset(self::locales()[$loc]);
    }

    /** Resolve once per request; call early (front controller) so ?lang= is remembered. */
    public static function boot(): string
    {
        $fromQuery = $_GET['lang'] ?? null;
        if (is_string($fromQuery) && self::valid($fromQuery)) {
            $_SESSION['locale'] = $fromQuery;
            if (PHP_SAPI !== 'cli' && !headers_sent()) {
                setcookie('lang', $fromQuery, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax']);
            }
            if (!empty(current_user()['id']) && (current_user()['locale'] ?? null) !== $fromQuery) {
                User::setLocale((int) current_user()['id'], $fromQuery);
            }
            return self::$current = $fromQuery;
        }
        foreach ([current_user()['locale'] ?? null, $_SESSION['locale'] ?? null, $_COOKIE['lang'] ?? null, config('default_locale')] as $cand) {
            if (is_string($cand) && self::valid($cand)) {
                return self::$current = $cand;
            }
        }
        return self::$current = 'en';
    }

    public static function current(): string
    {
        return self::$current ?? self::boot();
    }

    public static function set(string $loc): void
    {
        self::$current = self::valid($loc) ? $loc : 'en';
    }

    private static function table(string $loc): array
    {
        if (!isset(self::$tables[$loc])) {
            $file = BASE_PATH . "/app/lang/$loc.php";
            self::$tables[$loc] = is_file($file) ? (require $file) : [];
        }
        return self::$tables[$loc];
    }

    public static function t(string $key, array $vars = []): string
    {
        $text = self::table(self::current())[$key] ?? self::table('en')[$key] ?? $key;
        $map = [];
        foreach ($vars as $k => $v) {
            $map[':' . $k] = (string) $v;   // strtr prefers the longest key, so ':pages' is not eaten by ':page'
        }
        return $vars ? strtr($text, $map) : $text;
    }

    /** All keys of the English table (used by the translation-completeness test). */
    public static function keys(): array
    {
        return array_keys(self::table('en'));
    }

    public static function missing(string $loc): array
    {
        return array_values(array_diff(self::keys(), array_keys(self::table($loc))));
    }
}
