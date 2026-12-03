<?php
/** ISBN helpers: normalising, check-digit validation and metadata lookup (Open Library, then Google Books). */
class Isbn
{
    public static function normalize(string $isbn): string
    {
        return strtoupper(preg_replace('/[\s-]/', '', $isbn));
    }

    public static function isValid(string $isbn): bool
    {
        $isbn = self::normalize($isbn);
        if (preg_match('/^\d{9}[\dX]$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 10; $i++) {
                $sum += ($isbn[$i] === 'X' ? 10 : (int) $isbn[$i]) * (10 - $i);
            }
            return $sum % 11 === 0;
        }
        if (preg_match('/^\d{13}$/', $isbn)) {
            $sum = 0;
            for ($i = 0; $i < 12; $i++) {
                $sum += (int) $isbn[$i] * ($i % 2 ? 3 : 1);
            }
            return (10 - $sum % 10) % 10 === (int) $isbn[12];
        }
        return false;
    }

    /**
     * Look up title / author / publisher / year / description. Never throws and never reaches the network for an invalid ISBN.
     * @return array{ok:bool, error?:string, data?:array}
     */
    public static function lookup(string $isbn): array
    {
        $isbn = self::normalize($isbn);
        if (!self::isValid($isbn)) {
            return ['ok' => false, 'error' => 'That is not a valid ISBN (check the digits).'];
        }
        $data = null;
        $ol = Http::getJson(rtrim((string) config('openlibrary_url'), '/') . '/api/books?bibkeys=ISBN:' . rawurlencode($isbn) . '&format=json&jscmd=data');
        if ($ol) {
            $data = self::parseOpenLibrary($ol, $isbn);
        }
        if (!$data) {
            $gb = Http::getJson(rtrim((string) config('googlebooks_url'), '/') . '/volumes?q=isbn:' . rawurlencode($isbn) . '&maxResults=1');
            if ($gb) {
                $data = self::parseGoogleBooks($gb, $isbn);
            }
        }
        if (!$data) {
            return ['ok' => false, 'error' => 'No book details found online (or the lookup service is unreachable). Enter them manually.'];
        }
        $data['already_in_catalogue'] = Book::findByIsbn($isbn) !== null;
        return ['ok' => true, 'message' => 'Details found via ' . $data['source'] . ($data['already_in_catalogue'] ? ' (note: this ISBN is already in the catalogue).' : '. Empty fields were filled in.'), 'data' => $data];
    }

    public static function parseOpenLibrary(array $response, string $isbn): ?array
    {
        $b = $response['ISBN:' . self::normalize($isbn)] ?? null;
        if (!is_array($b) || empty($b['title'])) {
            return null;
        }
        $desc = $b['excerpts'][0]['text'] ?? ($b['notes'] ?? '');
        return self::result(self::normalize($isbn), 'Open Library',
            trim($b['title'] . (!empty($b['subtitle']) ? ': ' . $b['subtitle'] : '')),
            implode(', ', array_column($b['authors'] ?? [], 'name')), (string) ($b['publishers'][0]['name'] ?? ''),
            self::year((string) ($b['publish_date'] ?? '')), is_string($desc) ? $desc : '',
            (string) ($b['cover']['medium'] ?? ''), array_column($b['subjects'] ?? [], 'name'));
    }

    public static function parseGoogleBooks(array $response, string $isbn = ''): ?array
    {
        $v = $response['items'][0]['volumeInfo'] ?? null;
        if (!is_array($v) || empty($v['title'])) {
            return null;
        }
        return self::result(self::normalize($isbn), 'Google Books',
            trim($v['title'] . (!empty($v['subtitle']) ? ': ' . $v['subtitle'] : '')),
            implode(', ', $v['authors'] ?? []), (string) ($v['publisher'] ?? ''), self::year((string) ($v['publishedDate'] ?? '')),
            (string) ($v['description'] ?? ''), (string) ($v['imageLinks']['thumbnail'] ?? ''), $v['categories'] ?? []);
    }

    private static function year(string $date): ?int
    {
        return preg_match('/(\d{4})/', $date, $m) ? (int) $m[1] : null;
    }

    private static function result(string $isbn, string $source, string $title, string $author, string $publisher, ?int $year, string $description, string $cover, array $subjects): array
    {
        return [
            'isbn' => $isbn, 'source' => $source, 'title' => $title, 'author' => $author, 'publisher' => $publisher,
            'year' => $year, 'description' => mb_substr(trim($description), 0, 1000), 'cover' => $cover,
            'subjects' => array_values(array_filter(array_map('strval', array_slice($subjects, 0, 5)))),
        ];
    }
}
