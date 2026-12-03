<?php
/** Personal access tokens for the REST API (Authorization: Bearer lib_...). Only a SHA-256 hash is stored. */
class ApiToken
{
    public const PREFIX = 'lib_';

    /** @return string the plain token - shown to the user exactly once */
    public static function create(int $userId, string $name, ?int $days = null): string
    {
        $plain = self::PREFIX . bin2hex(random_bytes(20));
        Database::run('INSERT INTO api_tokens (user_id, name, token_hash, created_at, expires_at) VALUES (?,?,?,?,?)', [
            $userId, mb_substr(trim($name), 0, 80) ?: 'token', hash('sha256', $plain), date('Y-m-d H:i:s'),
            $days ? date('Y-m-d H:i:s', strtotime("+$days days")) : null,
        ]);
        Audit::log('token.create', 'user', $userId, trim($name));
        return $plain;
    }

    /** @return array|null the active user the token belongs to */
    public static function authenticate(string $plain): ?array
    {
        if (strpos($plain, self::PREFIX) !== 0) {
            return null;
        }
        $row = Database::one('SELECT * FROM api_tokens WHERE token_hash = ? AND revoked_at IS NULL', [hash('sha256', $plain)]);
        if (!$row || ($row['expires_at'] && $row['expires_at'] < date('Y-m-d H:i:s'))) {
            return null;
        }
        $user = User::find((int) $row['user_id']);
        if (!$user || !$user['is_active']) {
            return null;
        }
        if (!$row['last_used_at'] || strtotime($row['last_used_at']) < time() - 60) {
            Database::run('UPDATE api_tokens SET last_used_at = ? WHERE id = ?', [date('Y-m-d H:i:s'), $row['id']]);
        }
        return $user;
    }

    public static function forUser(int $userId): array
    {
        return Database::all('SELECT id, name, created_at, last_used_at, expires_at, revoked_at FROM api_tokens WHERE user_id = ? ORDER BY id DESC', [$userId]);
    }

    public static function revoke(int $id, int $userId): bool
    {
        $n = Database::run('UPDATE api_tokens SET revoked_at = ? WHERE id = ? AND user_id = ? AND revoked_at IS NULL', [date('Y-m-d H:i:s'), $id, $userId])->rowCount();
        if ($n) {
            Audit::log('token.revoke', 'user', $userId, "token #$id");
        }
        return $n > 0;
    }
}
