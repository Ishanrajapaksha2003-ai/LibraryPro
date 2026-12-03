<?php
/**
 * File cache for expensive read-only queries (analytics, dashboard). Keys include a version number that
 * Cache::bump() increments whenever circulation data changes, so cached numbers never go stale after a write.
 */
class Cache
{
    private static ?int $version = null;

    private static function dir(): string
    {
        $dir = BASE_PATH . '/storage/cache';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private static function version(): int
    {
        if (self::$version === null) {
            $f = self::dir() . '/.version';
            self::$version = is_file($f) ? (int) @file_get_contents($f) : 1;
        }
        return self::$version;
    }

    /** Invalidate everything (call after any loan / payment / book change). */
    public static function bump(): void
    {
        self::$version = self::version() + 1;
        @file_put_contents(self::dir() . '/.version', (string) self::$version, LOCK_EX);
    }

    public static function remember(string $key, callable $producer, ?int $ttl = null)
    {
        if (!config('cache_enabled')) {
            return $producer();
        }
        $ttl = $ttl ?? (int) config('cache_ttl');
        $file = self::dir() . '/' . md5(config('db_name') . '|' . config('db_path') . '|' . $key . '|v' . self::version()) . '.cache';
        if (is_file($file) && (time() - (int) filemtime($file)) < $ttl) {
            $data = @unserialize((string) file_get_contents($file), ['allowed_classes' => false]);
            if (is_array($data) && array_key_exists('v', $data)) {
                return $data['v'];
            }
        }
        $value = $producer();
        @file_put_contents($file, serialize(['v' => $value]), LOCK_EX);
        return $value;
    }

    public static function clear(): void
    {
        foreach (glob(self::dir() . '/*.cache') ?: [] as $f) {
            @unlink($f);
        }
        self::bump();
    }
}
