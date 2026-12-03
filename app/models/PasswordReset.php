<?php
/** Single-use, time-limited password-reset links. Only the SHA-256 of the token is stored. */
class PasswordReset
{
    public static function create(int $userId): string
    {
        $token = bin2hex(random_bytes(32));
        Database::run('DELETE FROM password_resets WHERE user_id = ? AND used_at IS NULL', [$userId]);
        Database::run('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (?,?,?,?)', [
            $userId, hash('sha256', $token), date('Y-m-d H:i:s', time() + (int) config('reset_ttl_min') * 60), date('Y-m-d H:i:s'),
        ]);
        return $token;
    }

    public static function find(string $token): ?array
    {
        if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
            return null;
        }
        return Database::one('SELECT * FROM password_resets WHERE token_hash = ? AND used_at IS NULL AND expires_at > ?',
            [hash('sha256', $token), date('Y-m-d H:i:s')]);
    }

    /** Set the new password and burn the link. @return bool */
    public static function consume(string $token, string $newPassword): bool
    {
        $row = self::find($token);
        if (!$row) {
            return false;
        }
        $claimed = Database::run('UPDATE password_resets SET used_at = ? WHERE id = ? AND used_at IS NULL', [date('Y-m-d H:i:s'), $row['id']])->rowCount();
        if (!$claimed) {
            return false;
        }
        User::changePassword((int) $row['user_id'], $newPassword);
        return true;
    }
}
