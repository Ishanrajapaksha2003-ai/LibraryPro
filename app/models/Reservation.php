<?php
/**
 * Reservation model - a waiting queue for books with no free copy.
 * Lifecycle: waiting -> ready (a returned copy is held) -> fulfilled | cancelled
 */
class Reservation
{
    public static function find(int $id): ?array
    {
        return Database::one('SELECT * FROM reservations WHERE id = ?', [$id]);
    }

    /** Copies currently held for members whose reservation is 'ready'. */
    public static function readyCount(int $bookId): int
    {
        return (int) Database::scalar("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND status = 'ready'", [$bookId]);
    }

    public static function userOpen(int $userId, int $bookId): ?array
    {
        return Database::one("SELECT * FROM reservations WHERE user_id = ? AND book_id = ? AND status IN ('waiting','ready')", [$userId, $bookId]);
    }

    public static function forUser(int $userId): array
    {
        return Database::all(
            "SELECT r.*, b.title, b.author, (SELECT COUNT(*) FROM reservations r2 WHERE r2.book_id = r.book_id AND r2.status = 'waiting' AND r2.id <= r.id) AS position "
            . "FROM reservations r JOIN books b ON b.id = r.book_id WHERE r.user_id = ? AND r.status IN ('waiting','ready') ORDER BY r.created_at DESC",
            [$userId]
        );
    }

    /** Reservations whose copy is waiting at the desk. */
    public static function readyList(): array
    {
        return Database::all("SELECT r.*, b.title, b.author, c.name AS category_name, u.full_name FROM reservations r JOIN books b ON b.id = r.book_id "
            . "LEFT JOIN categories c ON c.id = b.category_id JOIN users u ON u.id = r.user_id WHERE r.status = 'ready' ORDER BY r.ready_at, r.id");
    }

    public static function allOpen(): array
    {
        return Database::all("SELECT r.*, b.title, u.full_name, u.email FROM reservations r JOIN books b ON b.id = r.book_id "
            . "JOIN users u ON u.id = r.user_id WHERE r.status IN ('waiting','ready') ORDER BY r.created_at");
    }

    public static function countOpen(): int
    {
        return (int) Database::scalar("SELECT COUNT(*) FROM reservations WHERE status IN ('waiting','ready')");
    }

    public static function waitingForOthers(int $bookId, int $userId): int
    {
        return (int) Database::scalar("SELECT COUNT(*) FROM reservations WHERE book_id = ? AND user_id != ? AND status IN ('waiting','ready')", [$bookId, $userId]);
    }

    /** @return array [ok, message] */
    public static function create(int $userId, int $bookId): array
    {
        $book = Database::one('SELECT * FROM books WHERE id = ?', [$bookId]);
        if (!$book) {
            return [false, 'Book not found.'];
        }
        if (self::userOpen($userId, $bookId)) {
            return [false, 'You already have an open reservation for this book.'];
        }
        $held = (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE user_id = ? AND book_id = ? AND returned_at IS NULL', [$userId, $bookId]);
        if ($held > 0) {
            return [false, 'You are already borrowing this book.'];
        }
        if ($book['available_copies'] - self::readyCount($bookId) > 0) {
            return [false, 'Copies are available right now - you can borrow this book instead.'];
        }
        $id = Database::insert('INSERT INTO reservations (user_id, book_id, created_at) VALUES (?, ?, ?)', [$userId, $bookId, date('Y-m-d H:i:s')]);
        Audit::log('reservation.create', 'reservation', $id, "'{$book['title']}'");
        return [true, "Reservation placed. You will be marked 'ready' when a copy is returned."];
    }

    public static function cancel(int $id): bool
    {
        $res = self::find($id);
        if (!$res || !in_array($res['status'], ['waiting', 'ready'], true)) {
            return false;
        }
        Database::run("UPDATE reservations SET status = 'cancelled' WHERE id = ?", [$id]);
        Audit::log('reservation.cancel', 'reservation', $id);
        self::promote((int) $res['book_id']);   // a held copy may now go to the next person
        return true;
    }

    /** Move waiting reservations to 'ready' while un-held copies are available. */
    public static function promote(int $bookId): void
    {
        $book = Database::one('SELECT available_copies FROM books WHERE id = ?', [$bookId]);
        if (!$book) {
            return;
        }
        $free = $book['available_copies'] - self::readyCount($bookId);
        if ($free > 0) {
            $title = (string) Database::scalar('SELECT title FROM books WHERE id = ?', [$bookId]);
            $waiting = Database::all("SELECT id, user_id FROM reservations WHERE book_id = ? AND status = 'waiting' ORDER BY created_at, id LIMIT " . (int) $free, [$bookId]);
            foreach ($waiting as $row) {
                Database::run("UPDATE reservations SET status = 'ready', ready_at = ? WHERE id = ?", [date('Y-m-d H:i:s'), $row['id']]);
                $days = (int) config('reservation_hold_days');
                Mailer::notifyUser((int) $row['user_id'], 'reservation_ready', 'Your reserved book is ready',
                    "'$title' is now waiting for you. Please borrow it within $days day(s); after that the copy is released to the next member in the queue.", url('books/detail', ['id' => $bookId]));
            }
        }
    }

    /**
     * Release 'ready' reservations that were not collected within reservation_hold_days and offer the copy
     * to the next member. Run by the daily reminder job. @return int number of reservations expired
     */
    public static function expireStale(?string $now = null): int
    {
        $cutoff = date('Y-m-d H:i:s', strtotime(($now ?? date('Y-m-d H:i:s')) . ' -' . (int) config('reservation_hold_days') . ' days'));
        $stale = Database::all("SELECT r.id, r.user_id, r.book_id, b.title FROM reservations r JOIN books b ON b.id = r.book_id "
            . "WHERE r.status = 'ready' AND r.ready_at IS NOT NULL AND r.ready_at <= ? ORDER BY r.id", [$cutoff]);
        foreach ($stale as $r) {
            Database::run("UPDATE reservations SET status = 'cancelled', cancel_reason = 'expired' WHERE id = ?", [$r['id']]);
            Audit::log('reservation.expire', 'reservation', (int) $r['id'], "'{$r['title']}' not collected in time");
            Mailer::notifyUser((int) $r['user_id'], 'reservation_expired', 'Reservation expired',
                "Your reservation for '{$r['title']}' expired because it was not collected within " . (int) config('reservation_hold_days') . ' days. You can reserve it again.',
                url('books/detail', ['id' => (int) $r['book_id']]));
            self::promote((int) $r['book_id']);
        }
        return count($stale);
    }
}
