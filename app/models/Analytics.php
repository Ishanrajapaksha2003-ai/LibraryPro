<?php
/** Read-only analytics for the admin dashboard and the JSON API. Time series are aggregated in PHP so the SQL stays portable. */
class Analytics
{
    private static function monthKeys(int $months): array
    {
        $keys = [];
        for ($i = $months - 1; $i >= 0; $i--) {
            $d = new DateTime('first day of this month');
            $d->modify("-$i month");
            $keys[$d->format('Y-m')] = $d->format('M');
        }
        return $keys;
    }

    private static function since(int $months): string
    {
        $d = new DateTime('first day of this month');
        return $d->modify('-' . ($months - 1) . ' month')->format('Y-m-d');
    }

    public static function loansPerMonth(int $months = 6): array
    {
        $keys = self::monthKeys($months);
        $out = array_fill_keys(array_keys($keys), 0);
        foreach (Database::all('SELECT borrowed_at FROM loans WHERE borrowed_at >= ?', [self::since($months)]) as $r) {
            $k = substr($r['borrowed_at'], 0, 7);
            if (isset($out[$k])) {
                $out[$k]++;
            }
        }
        $result = [];
        foreach ($out as $k => $count) {
            $result[] = ['label' => $keys[$k], 'month' => $k, 'count' => $count];
        }
        return $result;
    }

    public static function finesPerMonth(int $months = 6): array
    {
        $keys = self::monthKeys($months);
        $out = array_fill_keys(array_keys($keys), 0.0);
        foreach (Database::all('SELECT amount, paid_at FROM payments WHERE paid_at >= ?', [self::since($months) . ' 00:00:00']) as $r) {
            $k = substr($r['paid_at'], 0, 7);
            if (isset($out[$k])) {
                $out[$k] += (float) $r['amount'];
            }
        }
        $result = [];
        foreach ($out as $k => $sum) {
            $result[] = ['label' => $keys[$k], 'month' => $k, 'amount' => round($sum, 2)];
        }
        return $result;
    }

    public static function loansByCategory(): array
    {
        $rows = Database::all("SELECT COALESCE(c.name, 'Uncategorised') AS name, COUNT(l.id) AS total FROM loans l "
            . 'JOIN books b ON b.id = l.book_id LEFT JOIN categories c ON c.id = b.category_id GROUP BY c.id, c.name ORDER BY total DESC');
        return array_map(fn($r) => ['name' => $r['name'], 'total' => (int) $r['total']], $rows);
    }

    public static function loansByWeekday(): array
    {
        $names = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $counts = array_fill(0, 7, 0);
        foreach (Database::all('SELECT borrowed_at FROM loans') as $r) {
            $counts[(int) date('N', strtotime($r['borrowed_at'])) - 1]++;
        }
        $out = [];
        foreach ($names as $i => $n) {
            $out[] = ['label' => $n, 'count' => $counts[$i]];
        }
        return $out;
    }

    public static function topMembers(int $limit = 5): array
    {
        $rows = Database::all('SELECT u.id, u.full_name, COUNT(l.id) AS loans FROM users u JOIN loans l ON l.user_id = u.id '
            . 'GROUP BY u.id, u.full_name ORDER BY loans DESC, u.full_name LIMIT ' . (int) $limit);
        return array_map(fn($r) => ['id' => (int) $r['id'], 'name' => $r['full_name'], 'loans' => (int) $r['loans']], $rows);
    }

    public static function kpis(): array
    {
        return Cache::remember('analytics.kpis.' . today(), [self::class, 'computeKpis']);
    }

    public static function computeKpis(): array
    {
        $copies = Book::totalCopies();
        $stats = Loan::stats();
        $onLoan = (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NULL');
        $returned = (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NOT NULL');
        $lateReturned = (int) Database::scalar('SELECT COUNT(*) FROM loans WHERE returned_at IS NOT NULL AND fine_amount > 0');
        $collected = Payment::total();
        $outstanding = $stats['outstanding_fines'];
        return [
            'titles'            => Book::count(),
            'copies'            => $copies,
            'members'           => User::count('member'),
            'active_loans'      => $onLoan,
            'overdue_loans'     => $stats['overdue'],
            'utilisation_pct'   => $copies ? round($onLoan * 100 / $copies, 1) : 0.0,
            'on_time_return_pct'=> $returned ? round(($returned - $lateReturned) * 100 / $returned, 1) : 100.0,
            'fines_collected'   => round($collected, 2),
            'fines_outstanding' => round($outstanding, 2),
            'open_reservations' => Reservation::countOpen(),
        ];
    }

    public static function all(): array
    {
        return Cache::remember('analytics.all.' . today(), [self::class, 'compute']);
    }

    public static function compute(): array
    {
        return [
            'kpis'            => self::kpis(),
            'loans_per_month' => self::loansPerMonth(6),
            'fines_per_month' => self::finesPerMonth(6),
            'by_category'     => self::loansByCategory(),
            'by_weekday'      => self::loansByWeekday(),
            'top_books'       => array_map(fn($b) => ['id' => (int) $b['id'], 'title' => $b['title'], 'loans' => (int) $b['times']], Book::mostBorrowed(5)),
            'top_members'     => self::topMembers(5),
        ];
    }
}
