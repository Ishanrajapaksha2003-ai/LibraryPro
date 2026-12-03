<?php
/** Loan model: borrowing, returning, renewing and fines (the core business rules). */
class Loan
{
    private const SELECT = 'SELECT l.*, b.title, b.author, b.isbn, b.cover_image, c.name AS category_name, u.full_name, u.email FROM loans l '
        . 'JOIN books b ON b.id = l.book_id LEFT JOIN categories c ON c.id = b.category_id JOIN users u ON u.id = l.user_id';

    // ---- pure calculations (no DB) -------------------------------------
    public static function daysOverdue(string $dueDate, ?string $until = null): int
    {
        return max(0, days_between($dueDate, $until ?? today()));
    }

    public static function calcFine(string $dueDate, ?string $returned = null): float
    {
        return self::daysOverdue($dueDate, $returned) * config('fine_per_day');
    }

    /** Outstanding balance of a returned loan's fine (fine - payments - waivers). */
    public static function balance(array $row): float
    {
        return max(0.0, round((float) $row['fine_amount'] - (float) ($row['fine_paid_amount'] ?? 0) - (float) ($row['fine_waived'] ?? 0), 2));
    }

    /** Add computed fields (overdue days, running fine, status) to a loan row. */
    public static function decorate(array $row, ?string $today = null): array
    {
        $today = $today ?? today();
        if ($row['returned_at']) {
            $row['overdue_days'] = self::daysOverdue($row['due_date'], substr($row['returned_at'], 0, 10));
            $row['current_fine'] = (float) $row['fine_amount'];
            $row['fine_balance'] = self::balance($row);
            $row['status'] = 'returned';
        } else {
            $row['overdue_days'] = self::daysOverdue($row['due_date'], $today);
            $row['current_fine'] = $row['overdue_days'] * config('fine_per_day');
            $row['fine_balance'] = 0.0;
            $row['status'] = $row['overdue_days'] > 0 ? 'overdue' : 'active';
        }
        return $row;
    }

    private static function decorateAll(array $rows): array
    {
        return array_map([self::class, 'decorate'], $rows);
    }

    // ---- queries ----------------------------------------------------------
    public static function find(int $id): ?array
    {
        return Database::one(self::SELECT . ' WHERE l.id = ?', [$id]);
    }

    public static function activeForUser(int $userId): array
    {
        return self::decorateAll(Database::all(self::SELECT . ' WHERE l.user_id = ? AND l.returned_at IS NULL ORDER BY l.due_date', [$userId]));
    }

    public static function activeCount(int $userId): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE user_id = ? AND returned_at IS NULL', [$userId]);
    }

    /** Unpaid fines on already-returned books. */
    public static function unpaidFines(int $userId): float
    {
        return (float) Database::scalar('SELECT COALESCE(SUM(fine_amount - fine_paid_amount - fine_waived),0) FROM loans WHERE user_id = ? AND returned_at IS NOT NULL AND fine_paid = 0', [$userId]);
    }

    public static function search(?int $userId = null, string $status = '', string $q = '', string $from = '', string $to = ''): array
    {
        $sql = self::SELECT . ' WHERE 1=1';
        $p = [];
        if ($userId) {
            $sql .= ' AND l.user_id = ?';
            $p[] = $userId;
        }
        if ($q !== '') {
            $sql .= ' AND (b.title LIKE ? OR u.full_name LIKE ?)';
            array_push($p, "%$q%", "%$q%");
        }
        if ($from !== '') {
            $sql .= ' AND l.borrowed_at >= ?';
            $p[] = $from;
        }
        if ($to !== '') {
            $sql .= ' AND l.borrowed_at <= ?';
            $p[] = $to;
        }
        $rows = self::decorateAll(Database::all($sql . ' ORDER BY l.borrowed_at DESC, l.id DESC', $p));
        if ($status !== '') {
            $rows = array_values(array_filter($rows, fn($r) => $r['status'] === $status));
        }
        return $rows;
    }

    public static function overdue(?string $today = null): array
    {
        $today = $today ?? today();
        return self::decorateAll(Database::all(self::SELECT . ' WHERE l.returned_at IS NULL AND l.due_date < ? ORDER BY l.due_date', [$today]));
    }

    /** Unreturned loans due within $days (overdue ones included), earliest first; optionally for one member. */
    public static function dueSoon(int $days = 7, ?int $userId = null, int $limit = 5): array
    {
        $until = (new DateTime(today()))->modify("+$days day")->format('Y-m-d');
        $sql = self::SELECT . ' WHERE l.returned_at IS NULL AND l.due_date <= ?' . ($userId ? ' AND l.user_id = ?' : '') . ' ORDER BY l.due_date, l.id LIMIT ' . (int) $limit;
        return self::decorateAll(Database::all($sql, $userId ? [$until, $userId] : [$until]));
    }

    /** Loans that fall due on a given day (default: today), still not returned. */
    public static function dueOn(?string $day = null): array
    {
        return self::decorateAll(Database::all(self::SELECT . ' WHERE l.returned_at IS NULL AND l.due_date = ? ORDER BY l.id', [$day ?? today()]));
    }

    public static function unpaidFineLoans(): array
    {
        return self::decorateAll(Database::all(self::SELECT . ' WHERE l.returned_at IS NOT NULL AND l.fine_amount > 0 AND l.fine_paid = 0 ORDER BY l.returned_at DESC'));
    }

    public static function stats(): array
    {
        $today = today();
        $overdueRows = self::overdue();
        $outstanding = (float) Database::scalar('SELECT COALESCE(SUM(fine_amount - fine_paid_amount - fine_waived),0) FROM loans WHERE fine_paid = 0 AND returned_at IS NOT NULL');
        $accruing = array_sum(array_column($overdueRows, 'current_fine'));
        return [
            'active'            => (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL'),
            'overdue'           => (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL AND due_date < ?', [$today]),
            'outstanding_fines' => $outstanding + $accruing,
            'collected_fines'   => Payment::total(),
            'returned'          => (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NOT NULL'),
        ];
    }

    /** Loans issued per calendar month for the last N months (oldest first). */
    public static function monthlyCounts(int $months = 6): array
    {
        $result = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = new DateTime('first day of this month');
            $d->modify("-$i month");
            $start = $d->format('Y-m-01');
            $end = (clone $d)->modify('first day of next month')->format('Y-m-d');
            $count = (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE borrowed_at >= ? AND borrowed_at < ?', [$start, $end]);
            $result[] = ['label' => $d->format('M'), 'count' => $count];
        }
        return $result;
    }

    // ---- commands -------------------------------------------------------------
    /** Issue a book, enforcing every borrowing rule. @return array [ok, message] */
    public static function borrow(int $userId, int $bookId, ?string $today = null): array
    {
        $today = $today ?? today();
        $user = Database::one('SELECT * FROM users WHERE id = ?', [$userId]);
        $book = Database::one('SELECT * FROM books WHERE id = ?', [$bookId]);
        if (!$user || !$book) {
            return [false, 'Member or book not found.'];
        }
        if (!$user['is_active']) {
            return [false, 'This member account is deactivated.'];
        }
        if ($user['role'] !== 'member') {
            return [false, 'Only member accounts can borrow books.'];
        }
        if (self::activeCount($userId) >= config('max_active_loans')) {
            return [false, 'Loan limit reached (' . config('max_active_loans') . ' books at a time).'];
        }
        if (self::unpaidFines($userId) > 0) {
            return [false, 'Outstanding fines must be paid before borrowing again.'];
        }
        if (Database::one('SELECT 1 FROM loans WHERE user_id=? AND book_id=? AND returned_at IS NULL', [$userId, $bookId])) {
            return [false, 'This member already has this book on loan.'];
        }
        $myHold = Database::one("SELECT id FROM reservations WHERE user_id=? AND book_id=? AND status='ready'", [$userId, $bookId]);
        $free = $book['available_copies'] - Reservation::readyCount($bookId) + ($myHold ? 1 : 0);
        if ($free <= 0) {
            return [false, 'No copy is available. You can reserve this book instead.'];
        }

        $due = date('Y-m-d', strtotime($today . ' +' . config('loan_days') . ' days'));
        Database::begin();
        try {
            $loanId = Database::insert('INSERT INTO loans (user_id, book_id, borrowed_at, due_date) VALUES (?,?,?,?)', [$userId, $bookId, $today, $due]);
            Database::run('UPDATE books SET available_copies = available_copies - 1 WHERE id = ?', [$bookId]);
            Database::run("UPDATE reservations SET status='fulfilled' WHERE user_id=? AND book_id=? AND status IN ('waiting','ready')", [$userId, $bookId]);
            Database::commit();
        } catch (Throwable $ex) {
            Database::get()->rollBack();
            return [false, 'The loan could not be saved. Please try again.'];
        }
        Audit::log('loan.issue', 'loan', $loanId, "'{$book['title']}' to {$user['full_name']}, due $due");
        Notification::push($userId, 'loan_issued', 'Book issued', "'{$book['title']}' is due on " . pretty_date($due) . '.', url('loans/index'));
        return [true, "'{$book['title']}' issued. Due on " . date('d M Y', strtotime($due)) . '.'];
    }

    /** Mark a loan returned, compute the fine and release the copy. @return array [ok, message] */
    public static function returnBook(int $loanId, ?string $today = null): array
    {
        $today = $today ?? today();
        $loan = self::find($loanId);
        if (!$loan || $loan['returned_at']) {
            return [false, 'Loan not found or already returned.'];
        }
        $fine = self::calcFine($loan['due_date'], $today);
        Database::begin();
        try {
            Database::run('UPDATE loans SET returned_at = ?, fine_amount = ? WHERE id = ?', [$today, $fine, $loanId]);
            Database::run('UPDATE books SET available_copies = available_copies + 1 WHERE id = ?', [$loan['book_id']]);
            Database::commit();
        } catch (Throwable $ex) {
            Database::get()->rollBack();
            return [false, 'The return could not be saved. Please try again.'];
        }
        Audit::log('loan.return', 'loan', $loanId, "'{$loan['title']}' from {$loan['full_name']}" . ($fine > 0 ? ', fine ' . money($fine) : ''));
        if ($fine > 0) {
            Notification::push((int) $loan['user_id'], 'fine', 'Fine issued', "A fine of " . money($fine) . " applies to '{$loan['title']}'. You can pay it online.", url('payments/index'));
        }
        Reservation::promote((int) $loan['book_id']);
        $msg = "'{$loan['title']}' returned.";
        if ($fine > 0) {
            $msg .= ' Overdue fine: ' . money($fine) . '.';
        }
        return [true, $msg];
    }

    /** Extend the due date once, if not overdue and nobody is waiting. @return array [ok, message] */
    public static function renew(int $loanId, ?string $today = null): array
    {
        $today = $today ?? today();
        $loan = self::find($loanId);
        if (!$loan || $loan['returned_at']) {
            return [false, 'Loan not found or already returned.'];
        }
        if ($loan['renewals'] >= config('max_renewals')) {
            return [false, 'This loan has already been renewed the maximum number of times.'];
        }
        if ($loan['due_date'] < $today) {
            return [false, 'Overdue loans cannot be renewed. Please return the book.'];
        }
        if (Reservation::waitingForOthers((int) $loan['book_id'], (int) $loan['user_id']) > 0) {
            return [false, 'Another member has reserved this book, so it cannot be renewed.'];
        }
        $newDue = date('Y-m-d', strtotime($loan['due_date'] . ' +' . config('renew_days') . ' days'));
        Database::run('UPDATE loans SET due_date = ?, renewals = renewals + 1, due_reminder_sent = 0 WHERE id = ?', [$newDue, $loanId]);
        Audit::log('loan.renew', 'loan', $loanId, "'{$loan['title']}' new due date $newDue");
        return [true, 'Renewed. New due date: ' . date('d M Y', strtotime($newDue)) . '.'];
    }

    /** Staff records a cash payment at the desk (whole balance unless an amount is given). @return array [ok, message] */
    public static function payFine(int $loanId, ?float $amount = null): array
    {
        [$ok, $msg] = Payment::record($loanId, 'cash', current_user()['id'] ?? null, $amount);
        return [$ok, $msg];
    }

    /** Returned loans of one member that still carry an unpaid fine. */
    public static function unpaidFineLoansForUser(int $userId): array
    {
        return self::decorateAll(Database::all(self::SELECT . ' WHERE l.user_id = ? AND l.returned_at IS NOT NULL AND l.fine_amount > 0 AND l.fine_paid = 0 ORDER BY l.returned_at DESC', [$userId]));
    }

    /** Open loan of a book (optionally for one member) - used by the scan desk. Oldest due date first. */
    public static function openForBook(int $bookId, ?int $userId = null): ?array
    {
        $sql = self::SELECT . ' WHERE l.book_id = ? AND l.returned_at IS NULL';
        $p = [$bookId];
        if ($userId) {
            $sql .= ' AND l.user_id = ?';
            $p[] = $userId;
        }
        $row = Database::one($sql . ' ORDER BY l.due_date, l.id LIMIT 1', $p);
        return $row ? self::decorate($row) : null;
    }
}
