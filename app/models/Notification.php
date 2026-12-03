<?php
/** In-app notifications (the bell icon). */
class Notification
{
    public static function push(int $userId, string $type, string $title, string $message, ?string $link = null): void
    {
        Database::run('INSERT INTO notifications (user_id, type, title, message, link, is_read, created_at) VALUES (?,?,?,?,?,0,?)',
            [$userId, $type, $title, $message, $link, date('Y-m-d H:i:s')]);
    }

    public static function unreadCount(int $userId): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$userId]);
    }

    public static function recent(int $userId, int $limit = 20): array
    {
        return Database::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT ' . (int) $limit, [$userId]);
    }

    public static function markRead(int $userId, ?int $id = null): void
    {
        if ($id) {
            Database::run('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?', [$id, $userId]);
        } else {
            Database::run('UPDATE notifications SET is_read = 1 WHERE user_id = ?', [$userId]);
        }
    }
}
