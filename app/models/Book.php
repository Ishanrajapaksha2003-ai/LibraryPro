<?php
/** Book model: catalogue CRUD, search and stock rules. */
class Book
{
    private const BASE = 'SELECT b.*, c.name AS category_name FROM books b LEFT JOIN categories c ON c.id = b.category_id';

    public static function find(int $id): ?array
    {
        return Database::one(self::BASE . ' WHERE b.id = ?', [$id]);
    }

    public static function findByIsbn(string $isbn): ?array
    {
        return Database::one(self::BASE . ' WHERE b.isbn = ?', [str_replace('-', '', trim($isbn))]);
    }

    /** Search by title / author / ISBN with category and availability filters. @return array [rows, total] */
    public static function search(string $q = '', ?int $categoryId = null, string $availability = '', int $page = 1, int $perPage = 8): array
    {
        $where = ['1=1'];
        $p = [];
        if ($q !== '') {
            $where[] = '(b.title LIKE ? OR b.author LIKE ? OR b.isbn LIKE ?)';
            array_push($p, "%$q%", "%$q%", "%$q%");
        }
        if ($categoryId) {
            $where[] = 'b.category_id = ?';
            $p[] = $categoryId;
        }
        if ($availability === 'available') {
            $where[] = 'b.available_copies > 0';
        } elseif ($availability === 'unavailable') {
            $where[] = 'b.available_copies = 0';
        }
        $clause = ' WHERE ' . implode(' AND ', $where);
        $total = (int) Database::scalar('SELECT COUNT(*) FROM books b' . $clause, $p);
        $limit = (int) $perPage;
        $offset = (int) (max(1, $page) - 1) * $limit;
        $rows = Database::all(self::BASE . $clause . " ORDER BY b.title LIMIT $limit OFFSET $offset", $p);
        return [$rows, $total];
    }

    public static function count(): int
    {
        return (int) Database::scalar('SELECT COUNT(*) FROM books');
    }

    public static function totalCopies(): int
    {
        return (int) Database::scalar('SELECT COALESCE(SUM(total_copies),0) FROM books');
    }

    public static function mostBorrowed(int $limit = 5): array
    {
        return Database::all('SELECT b.id, b.title, b.author, b.cover_image, c.name AS category_name, COUNT(l.id) AS times FROM books b JOIN loans l ON l.book_id = b.id '
            . 'LEFT JOIN categories c ON c.id = b.category_id GROUP BY b.id, b.title, b.author, b.cover_image, c.name ORDER BY times DESC, b.title LIMIT ' . (int) $limit);
    }

    /** @return string[] validation errors */
    public static function validate(array $f): array
    {
        $errors = [];
        if (trim($f['title'] ?? '') === '') {
            $errors[] = 'Title is required.';
        }
        if (trim($f['author'] ?? '') === '') {
            $errors[] = 'Author is required.';
        }
        $isbn = str_replace('-', '', trim($f['isbn'] ?? ''));
        if (!ctype_alnum($isbn) || strlen($isbn) < 10 || strlen($isbn) > 13) {
            $errors[] = 'ISBN must be 10 to 13 letters/digits (hyphens allowed).';
        }
        $year = trim($f['year'] ?? '');
        if ($year !== '' && (!ctype_digit($year) || (int) $year < 1000 || (int) $year > 2100)) {
            $errors[] = 'Publication year must be between 1000 and 2100.';
        }
        $copies = trim($f['total_copies'] ?? '');
        if (!ctype_digit($copies) || (int) $copies < 1) {
            $errors[] = 'Total copies must be a number of at least 1.';
        }
        return $errors;
    }

    private static function values(array $f): array
    {
        return [
            str_replace('-', '', trim($f['isbn'])),
            trim($f['title']),
            trim($f['author']),
            trim($f['publisher'] ?? ''),
            trim($f['year'] ?? '') !== '' ? (int) $f['year'] : null,
            !empty($f['category_id']) ? (int) $f['category_id'] : null,
            trim($f['description'] ?? ''),
        ];
    }

    /** @return array [id|null, error|null] */
    public static function create(array $f): array
    {
        $copies = (int) $f['total_copies'];
        try {
            $id = Database::insert(
                'INSERT INTO books (isbn, title, author, publisher, year, category_id, description, total_copies, available_copies) VALUES (?,?,?,?,?,?,?,?,?)',
                array_merge(self::values($f), [$copies, $copies])
            );
            Audit::log('book.create', 'book', $id, trim($f['title']));
            return [$id, null];
        } catch (PDOException $ex) {
            return [null, 'A book with that ISBN already exists.'];
        }
    }

    /** Available copies follow the change in total copies but never below what is on loan. */
    public static function update(int $id, array $f): ?string
    {
        $book = self::find($id);
        $onLoan = $book['total_copies'] - $book['available_copies'];
        $newTotal = (int) $f['total_copies'];
        if ($newTotal < $onLoan) {
            return "Total copies cannot be less than the $onLoan copy/copies currently on loan.";
        }
        try {
            Database::run(
                'UPDATE books SET isbn=?, title=?, author=?, publisher=?, year=?, category_id=?, description=?, total_copies=?, available_copies=? WHERE id=?',
                array_merge(self::values($f), [$newTotal, $newTotal - $onLoan, $id])
            );
            Audit::log('book.update', 'book', $id, trim($f['title']));
            return null;
        } catch (PDOException $ex) {
            return 'Another book already uses that ISBN.';
        }
    }

    /** Replace (or clear, with null) the cover image; the previous file is removed. */
    public static function setCover(int $id, ?string $file): void
    {
        $old = Database::scalar('SELECT cover_image FROM books WHERE id = ?', [$id]);
        Database::run('UPDATE books SET cover_image = ? WHERE id = ?', [$file, $id]);
        if ($old && $old !== $file) {
            BookCover::delete($old);
        }
    }

    /** Books with borrowing history cannot be deleted. */
    public static function delete(int $id): ?string
    {
        if ((int) Database::scalar('SELECT COUNT(*) FROM loans WHERE book_id = ?', [$id]) > 0) {
            return 'This book has borrowing history and cannot be deleted.';
        }
        $book = self::find($id);
        Database::run('DELETE FROM reservations WHERE book_id = ?', [$id]);
        Database::run('DELETE FROM books WHERE id = ?', [$id]);
        BookCover::delete($book['cover_image'] ?? null);
        Audit::log('book.delete', 'book', $id, $book['title'] ?? '');
        return null;
    }

    public const IMPORT_COLUMNS = ['isbn', 'title', 'author', 'publisher', 'year', 'category', 'total_copies', 'description'];
    public const IMPORT_MAX_ROWS = 2000;

    /**
     * Bulk-add books from parsed CSV rows (header names as in IMPORT_COLUMNS). Existing ISBNs are skipped, unknown
     * categories are created. @return array{created:int, skipped:int, errors:string[]}
     */
    public static function importRows(array $rows): array
    {
        $result = ['created' => 0, 'skipped' => 0, 'errors' => []];
        if (count($rows) > self::IMPORT_MAX_ROWS) {
            $result['errors'][] = 'Too many rows (maximum ' . self::IMPORT_MAX_ROWS . ' per file).';
            return $result;
        }
        $categoryIds = [];
        foreach (Category::all() as $c) {
            $categoryIds[mb_strtolower($c['name'])] = (int) $c['id'];
        }
        foreach ($rows as $i => $row) {
            $line = $i + 2;                                   // +1 header, +1 for 1-based numbering
            $f = [];
            foreach (self::IMPORT_COLUMNS as $col) {
                $f[$col] = trim((string) ($row[$col] ?? ''));
            }
            if ($f['total_copies'] === '') {
                $f['total_copies'] = '1';
            }
            if ($errors = self::validate($f)) {
                $result['errors'][] = "Line $line: " . implode(' ', $errors);
                continue;
            }
            if (self::findByIsbn($f['isbn'])) {
                $result['skipped']++;
                continue;
            }
            $f['category_id'] = '';
            if ($f['category'] !== '') {
                $key = mb_strtolower($f['category']);
                if (!isset($categoryIds[$key])) {
                    Category::create($f['category']);
                    $found = Database::scalar('SELECT id FROM categories WHERE name = ?', [$f['category']]);
                    $categoryIds[$key] = $found ? (int) $found : 0;
                }
                $f['category_id'] = $categoryIds[$key] ?: '';
            }
            [$id, $err] = self::create($f);
            if ($err) {
                $result['errors'][] = "Line $line: $err";
            } else {
                $result['created']++;
            }
        }
        Audit::log('book.import', 'book', null, "created {$result['created']}, skipped {$result['skipped']}, errors " . count($result['errors']));
        return $result;
    }
}
