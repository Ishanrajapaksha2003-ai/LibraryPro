<?php
/**
 * Versioned schema migrations.
 *
 * database/migrations/NNN_name.php each return
 *   ['description' => '...', 'mysql' => [statements], 'sqlite' => [statements], 'sqlite_fk_off' => bool]
 * A statement is an SQL string, ['sql' => '...', 'optional' => true] (failure is ignored, e.g. dropping a
 * constraint that older servers do not have) or '@file:schema_mysql.sql' (every statement of that file).
 * Applied versions are recorded in schema_migrations, so `php bin/migrate.php` and the web app can both
 * bring any database - empty, old or current - to the latest schema.
 */
class Migrator
{
    public static function files(): array
    {
        $files = glob(BASE_PATH . '/database/migrations/*.php') ?: [];
        sort($files);
        return $files;
    }

    public static function version(string $file): string
    {
        return basename($file, '.php');
    }

    private static function ensureTable(PDO $pdo): void
    {
        $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) NOT NULL PRIMARY KEY, applied_at VARCHAR(19) NOT NULL)');
    }

    public static function applied(PDO $pdo): array
    {
        self::ensureTable($pdo);
        return array_column($pdo->query('SELECT version FROM schema_migrations ORDER BY version')->fetchAll(PDO::FETCH_ASSOC), 'version');
    }

    public static function pending(PDO $pdo): array
    {
        $done = self::applied($pdo);
        return array_values(array_filter(self::files(), fn($f) => !in_array(self::version($f), $done, true)));
    }

    /** Apply every pending migration. @return string[] versions applied now */
    public static function run(PDO $pdo, string $driver, bool $legacyDbExists = false): array
    {
        self::ensureTable($pdo);
        $done = self::applied($pdo);
        $applied = [];
        foreach (self::files() as $file) {
            $version = self::version($file);
            if (in_array($version, $done, true)) {
                continue;
            }
            // a database created before migrations existed already contains the baseline tables
            if ($legacyDbExists && $version === '001_baseline' && !$done) {
                self::record($pdo, $version);
                $applied[] = $version . ' (adopted)';
                continue;
            }
            $migration = require $file;
            self::apply($pdo, $driver, $migration);
            self::record($pdo, $version);
            $applied[] = $version;
        }
        return $applied;
    }

    private static function record(PDO $pdo, string $version): void
    {
        $stmt = $pdo->prepare('INSERT INTO schema_migrations (version, applied_at) VALUES (?, ?)');
        $stmt->execute([$version, date('Y-m-d H:i:s')]);
    }

    private static function apply(PDO $pdo, string $driver, array $migration): void
    {
        $statements = [];
        foreach ($migration[$driver] ?? [] as $item) {
            if (is_string($item) && strpos($item, '@file:') === 0) {
                foreach (self::splitFile(BASE_PATH . '/database/' . substr($item, 6)) as $sql) {
                    $statements[] = ['sql' => $sql, 'optional' => false];
                }
            } elseif (is_array($item)) {
                $statements[] = ['sql' => $item['sql'], 'optional' => !empty($item['optional'])];
            } else {
                $statements[] = ['sql' => $item, 'optional' => false];
            }
        }

        $fkOff = $driver === 'sqlite' && !empty($migration['sqlite_fk_off']);
        $transactional = $driver === 'sqlite';          // SQLite DDL is transactional, MySQL DDL auto-commits
        if ($fkOff) {
            $pdo->exec('PRAGMA foreign_keys = OFF');    // no-op inside a transaction, so it comes first
        }
        if ($transactional) {
            $pdo->beginTransaction();
        }
        try {
            foreach ($statements as $st) {
                try {
                    $pdo->exec($st['sql']);
                } catch (PDOException $ex) {
                    if (!$st['optional']) {
                        throw $ex;
                    }
                }
            }
            if ($transactional) {
                $pdo->commit();
            }
        } catch (Throwable $ex) {
            if ($transactional && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw new RuntimeException('Migration failed: ' . $ex->getMessage(), 0, $ex);
        } finally {
            if ($fkOff) {
                $pdo->exec('PRAGMA foreign_keys = ON');
            }
        }
    }

    /** Statements of a .sql file (comments removed). */
    public static function splitFile(string $path): array
    {
        $sql = preg_replace('/^\s*--.*$/m', '', (string) file_get_contents($path));
        $out = [];
        foreach (preg_split('/;\s*\n/', $sql) as $statement) {
            if (trim($statement) !== '') {
                $out[] = $statement;
            }
        }
        return $out;
    }
}
