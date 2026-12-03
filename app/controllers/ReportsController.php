<?php
/** FR12 - Reports and CSV export (admin only). */
class ReportsController extends Controller
{
    private function filters(): array
    {
        return [$this->input('status'), $this->input('from'), $this->input('to')];
    }

    public function index(): void
    {
        $this->requireStaff();
        [$status, $from, $to] = $this->filters();
        $loans = Loan::search(null, $status, '', $from, $to);
        $count = fn(string $s) => count(array_filter($loans, fn($l) => $l['status'] === $s));
        $summary = [
            'total'   => count($loans),
            'returned' => $count('returned'),
            'active'  => $count('active'),
            'overdue' => $count('overdue'),
            'fines'   => array_sum(array_column($loans, 'current_fine')),
        ];
        $this->render('reports/index', [
            'loans' => $loans, 'summary' => $summary, 'status' => $status,
            'dateFrom' => $from, 'dateTo' => $to,
        ]);
    }

    private function csv(string $filename, array $header, array $rows): void
    {
        Csv::send($filename, $header, $rows);
    }

    public function loansCsv(): void
    {
        $this->requireStaff();
        [$status, $from, $to] = $this->filters();
        $rows = array_map(fn($l) => [
            $l['id'], $l['full_name'], $l['email'], $l['title'], $l['borrowed_at'], $l['due_date'],
            $l['returned_at'] ?: '', $l['status'], $l['overdue_days'], number_format($l['current_fine'], 2, '.', ''),
            $l['fine_paid'] ? 'yes' : 'no',
        ], Loan::search(null, $status, '', $from, $to));
        $this->csv('loans_report.csv',
            ['Loan ID', 'Member', 'Email', 'Book', 'Borrowed', 'Due', 'Returned', 'Status', 'Days overdue', 'Fine (Rs.)', 'Fine paid'], $rows);
    }

    public function booksCsv(): void
    {
        $this->requireStaff();
        [$books] = Book::search('', null, '', 1, 100000);
        $rows = array_map(fn($b) => [
            $b['isbn'], $b['title'], $b['author'], $b['publisher'] ?? '', $b['year'] ?? '',
            $b['category_name'] ?? '', $b['total_copies'], $b['available_copies'],
        ], $books);
        $this->csv('books_inventory.csv', ['ISBN', 'Title', 'Author', 'Publisher', 'Year', 'Category', 'Total copies', 'Available'], $rows);
    }
}
