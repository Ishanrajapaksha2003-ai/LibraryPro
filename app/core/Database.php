<?php
/**
 * PDO connection shared by all models. Supports MySQL/MariaDB (XAMPP, the default) and SQLite.
 * The database and all tables are created automatically on first use.
 */
class Database
{
    private static ?PDO $pdo = null;

    public static function driver(): string
    {
        return config('db_driver') === 'sqlite' ? 'sqlite' : 'mysql';
    }

    public static function isMysql(): bool
    {
        return self::driver() === 'mysql';
    }

    public static function get(): PDO
    {
        if (self::$pdo === null) {
            try {
                self::$pdo = self::connect();
            } catch (PDOException $ex) {
                throw new RuntimeException($ex->getMessage(), 0, $ex);
            }
        }
        return self::$pdo;
    }

    private static function connect(): PDO
    {
        $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC];

        if (self::isMysql()) {
            $name = (string) config('db_name');
            if (!preg_match('/^[A-Za-z0-9_]+$/', $name)) {
                throw new RuntimeException('Invalid database name in config.');
            }
            $dsn = sprintf('mysql:host=%s;port=%d;charset=utf8mb4', config('db_host'), config('db_port'));
            $pdo = new PDO($dsn, config('db_user'), config('db_pass'), $options + [PDO::ATTR_EMULATE_PREPARES => false]);
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$name`");
            $exists = $pdo->query("SHOW TABLES LIKE 'users'")->fetch();
        } else {
            $pdo = new PDO('sqlite:' . config('db_path'), null, null, $options);
            $pdo->exec('PRAGMA foreign_keys = ON');
            $exists = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='users'")->fetch();
        }

        try {
            Migrator::run($pdo, self::driver(), (bool) $exists);
        } catch (RuntimeException $ex) {
            throw $ex;
        }
        return $pdo;
    }

    /** Remove every row (used by the automated tests). */
    public static function truncateAll(): void
    {
        Cache::clear();
        $pdo = self::get();
        $tables = ['audit_log', 'email_outbox', 'notifications', 'payment_intents', 'fine_adjustments', 'payments', 'reservations', 'loans', 'books', 'categories',
            'rate_limits', 'password_resets', 'api_tokens', 'users'];
        if (self::isMysql()) {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
            foreach ($tables as $t) {
                $pdo->exec("TRUNCATE TABLE $t");
            }
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        } else {
            foreach ($tables as $t) {
                $pdo->exec("DELETE FROM $t");
            }
        }
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::get()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    public static function scalar(string $sql, array $params = [])
    {
        $value = self::run($sql, $params)->fetchColumn();
        return $value === false ? null : $value;
    }

    public static function insert(string $sql, array $params = []): int
    {
        self::run($sql, $params);
        return (int) self::get()->lastInsertId();
    }

    public static function begin(): void
    {
        self::get()->beginTransaction();
    }

    public static function commit(): void
    {
        self::get()->commit();
    }
}
