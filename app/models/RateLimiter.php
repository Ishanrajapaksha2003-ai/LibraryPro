<?php
/** Sliding-window rate limiter stored in the database (works the same on MySQL and SQLite). */
class RateLimiter
{
    public static function hit(string $bucket, string $subject): void
    {
        Database::run('INSERT INTO rate_limits (bucket, subject, created_at) VALUES (?,?,?)', [$bucket, mb_substr($subject, 0, 190), time()]);
    }

    public static function count(string $bucket, string $subject, int $windowSeconds): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND subject = ? AND created_at > ?',
            [$bucket, mb_substr($subject, 0, 190), time() - $windowSeconds]);
    }

    public static function tooMany(string $bucket, string $subject, int $max, int $windowSeconds): bool
    {
        return self::count($bucket, $subject, $windowSeconds) >= $max;
    }

    /** Seconds until the oldest hit in the window expires (>= 1). */
    public static function retryAfter(string $bucket, string $subject, int $windowSeconds): int
    {
        $oldest = (int) Database::scalar('SELECT MIN(created_at) FROM rate_limits WHERE bucket = ? AND subject = ? AND created_at > ?',
            [$bucket, mb_substr($subject, 0, 190), time() - $windowSeconds]);
        return max(1, $oldest ? $oldest + $windowSeconds - time() : 1);
    }

    public static function clear(string $bucket, string $subject): void
    {
        Database::run('DELETE FROM rate_limits WHERE bucket = ? AND subject = ?', [$bucket, mb_substr($subject, 0, 190)]);
    }

    /** Delete rows older than a day (run by the daily reminder job). */
    public static function purgeOld(): void
    {
        Database::run('DELETE FROM rate_limits WHERE created_at < ?', [time() - 86400]);
    }

    // ---- sign-in policy: per e-mail + IP, and per IP -------------------------------
    private static function loginSubject(string $email): string
    {
        return strtolower(trim($email)) . '|' . client_ip();
    }

    /** @return int seconds the visitor must wait (0 = not locked) */
    public static function loginLockedFor(string $email): int
    {
        $window = (int) config('login_window_min') * 60;
        $checks = [
            ['login', self::loginSubject($email), (int) config('login_max_attempts')],
            ['login_ip', 'ip:' . client_ip(), (int) config('login_ip_max')],
        ];
        foreach ($checks as [$bucket, $subject, $max]) {
            if (self::tooMany($bucket, $subject, $max, $window)) {
                return self::retryAfter($bucket, $subject, $window);
            }
        }
        return 0;
    }

    public static function loginFailed(string $email): void
    {
        self::hit('login', self::loginSubject($email));
        self::hit('login_ip', 'ip:' . client_ip());
    }

    public static function loginSucceeded(string $email): void
    {
        self::clear('login', self::loginSubject($email));
    }
}
