<?php
/** User model: accounts, roles and password handling. */
class User
{
    public const ROLES = ['admin', 'librarian', 'member'];
    public const STAFF_ROLES = ['admin', 'librarian'];

    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM users WHERE id = ?', [$id]);
    }

    public static function findByEmail(string $email): ?array
    {
        return Database::one('SELECT * FROM users WHERE email = ?', [strtolower(trim($email))]);
    }

    public static function search(string $q = '', ?string $role = null): array
    {
        $sql = 'SELECT u.*, (SELECT COUNT(*) FROM loans l WHERE l.user_id = u.id AND l.returned_at IS NULL) AS active_loans '
             . 'FROM users u WHERE 1=1';
        $p = [];
        if ($q !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ?)';
            array_push($p, "%$q%", "%$q%");
        }
        if ($role) {
            $sql .= ' AND u.role = ?';
            $p[] = $role;
        }
        return Database::all($sql . ' ORDER BY u.full_name', $p);
    }

    public static function members(): array
    {
        return Database::all("SELECT id, full_name, email FROM users WHERE role = 'member' AND is_active = 1 ORDER BY full_name");
    }

    public static function count(?string $role = null): int
    {
        return $role
            ? (int) Database::scalar('SELECT COUNT(*) FROM users WHERE role = ?', [$role])
            : (int) Database::scalar('SELECT COUNT(*) FROM users');
    }

    /** @return string[] list of validation errors */
    public static function validate(string $name, string $email, ?string $password = null, bool $requirePassword = true): array
    {
        $errors = [];
        if (mb_strlen(trim($name)) < 3) {
            $errors[] = 'Full name must be at least 3 characters.';
        }
        if (!filter_var(trim($email), FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if ($requirePassword || $password) {
            if (!$password || strlen($password) < 8) {
                $errors[] = 'Password must be at least 8 characters.';
            }
        }
        return $errors;
    }

    /** @return array [id|null, error|null] */
    public static function create(string $name, string $email, string $password, string $role = 'member', string $phone = ''): array
    {
        try {
            $id = Database::insert(
                'INSERT INTO users (full_name, email, phone, password_hash, role) VALUES (?,?,?,?,?)',
                [trim($name), strtolower(trim($email)), trim($phone), password_hash($password, PASSWORD_DEFAULT), $role]
            );
            Audit::log('user.create', 'user', $id, "$role: " . trim($name));
            return [$id, null];
        } catch (PDOException $ex) {
            return [null, 'An account with that email already exists.'];
        }
    }

    public static function authenticate(string $email, string $password): ?array
    {
        $user = self::findByEmail($email);
        if ($user && $user['is_active'] && password_verify($password, $user['password_hash'])) {
            return $user;
        }
        return null;
    }

    public static function update(int $id, string $name, string $email, string $phone, string $role): ?string
    {
        try {
            Database::run('UPDATE users SET full_name=?, email=?, phone=?, role=? WHERE id=?',
                [trim($name), strtolower(trim($email)), trim($phone), $role, $id]);
            Audit::log('user.update', 'user', $id, trim($name));
            return null;
        } catch (PDOException $ex) {
            return 'Another account already uses that email.';
        }
    }

    public static function updateProfile(int $id, string $name, string $phone): void
    {
        Database::run('UPDATE users SET full_name=?, phone=? WHERE id=?', [trim($name), trim($phone), $id]);
    }

    /** Set (or clear, with null) the profile photo; the previous file is removed. */
    public static function setAvatar(int $id, ?string $file): void
    {
        $old = Database::scalar('SELECT avatar FROM users WHERE id = ?', [$id]);
        Database::run('UPDATE users SET avatar = ? WHERE id = ?', [$file, $id]);
        if ($old && $old !== $file) {
            Avatar::delete($old);
        }
    }

    public static function changePassword(int $id, string $newPassword): void
    {
        Database::run('UPDATE users SET password_hash=? WHERE id=?', [password_hash($newPassword, PASSWORD_DEFAULT), $id]);
        Audit::log('user.password', 'user', $id);
    }

    public static function verifyPassword(array $user, string $password): bool
    {
        return password_verify($password, $user['password_hash']);
    }

    public static function setActive(int $id, bool $active): void
    {
        Database::run('UPDATE users SET is_active=? WHERE id=?', [$active ? 1 : 0, $id]);
        Audit::log($active ? 'user.activate' : 'user.deactivate', 'user', $id);
    }

    /** Only users without borrowing history can be deleted. Returns error or null. */
    public static function delete(int $id): ?string
    {
        $avatar = Database::scalar('SELECT avatar FROM users WHERE id = ?', [$id]);
        if ((int) Database::scalar('SELECT COUNT(*) FROM loans WHERE user_id = ?', [$id]) > 0) {
            return 'This member has borrowing history and cannot be deleted. Deactivate the account instead.';
        }
        Database::run('DELETE FROM reservations WHERE user_id = ?', [$id]);
        Database::run('DELETE FROM notifications WHERE user_id = ?', [$id]);
        Avatar::delete($avatar);
        Database::run('DELETE FROM users WHERE id = ?', [$id]);
        Audit::log('user.delete', 'user', $id);
        return null;
    }

    // ---- two-factor authentication (TOTP) ------------------------------------------------
    /** @return string[] ten single-use recovery codes in the form xxxxx-xxxxx (shown once, stored hashed) */
    public static function newRecoveryCodes(): array
    {
        $codes = [];
        for ($i = 0; $i < 10; $i++) {
            $raw = strtolower(bin2hex(random_bytes(5)));
            $codes[] = substr($raw, 0, 5) . '-' . substr($raw, 5, 5);
        }
        return $codes;
    }

    private static function hashCode(string $code): string
    {
        return hash('sha256', strtolower(trim($code)));
    }

    public static function enableTotp(int $id, string $secret, array $recoveryCodes, int $step): void
    {
        Database::run('UPDATE users SET totp_secret = ?, totp_enabled = 1, totp_last_step = ?, recovery_codes = ? WHERE id = ?',
            [$secret, $step, json_encode(array_map([self::class, 'hashCode'], $recoveryCodes)), $id]);
        Audit::log('user.2fa_enable', 'user', $id);
    }

    public static function disableTotp(int $id): void
    {
        Database::run('UPDATE users SET totp_secret = NULL, totp_enabled = 0, totp_last_step = 0, recovery_codes = NULL WHERE id = ?', [$id]);
        Audit::log('user.2fa_disable', 'user', $id);
    }

    /**
     * Accept either a 6-digit authenticator code (each time step usable once) or a recovery code (burned on use).
     * @return string|null 'totp' | 'recovery' | null
     */
    public static function checkSecondFactor(array $user, string $input, ?int $time = null): ?string
    {
        $input = trim($input);
        if (!$user['totp_enabled'] || !$user['totp_secret']) {
            return null;
        }
        $step = Totp::verify($user['totp_secret'], $input, $time, (int) $user['totp_last_step']);
        if ($step !== null) {
            Database::run('UPDATE users SET totp_last_step = ? WHERE id = ?', [$step, $user['id']]);
            return 'totp';
        }
        $hashes = json_decode((string) $user['recovery_codes'], true) ?: [];
        $h = self::hashCode($input);
        $i = array_search($h, $hashes, true);
        if ($i !== false) {
            unset($hashes[$i]);
            Database::run('UPDATE users SET recovery_codes = ? WHERE id = ?', [json_encode(array_values($hashes)), $user['id']]);
            Audit::log('user.2fa_recovery_used', 'user', (int) $user['id'], count($hashes) . ' codes left');
            return 'recovery';
        }
        return null;
    }

    public static function recoveryCodesLeft(array $user): int
    {
        return count(json_decode((string) ($user['recovery_codes'] ?? ''), true) ?: []);
    }

    public static function setLocale(int $id, string $locale): void
    {
        Database::run('UPDATE users SET locale = ? WHERE id = ?', [$locale, $id]);
    }
}
