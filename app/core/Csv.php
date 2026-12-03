<?php
/** CSV helpers: safe export (spreadsheet formula injection guard) and tolerant import parsing. */
class Csv
{
    /** Neutralise cells that Excel / Sheets would execute as formulas. */
    public static function safe($value): string
    {
        $text = (string) ($value ?? '');
        return $text !== '' && strpos("=+-@\t\r", $text[0]) !== false && !is_numeric($text) ? "'" . $text : $text;
    }

    public static function send(string $filename, array $header, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9_.-]/', '_', $filename) . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");          // UTF-8 BOM so Excel opens Sinhala / Tamil text correctly
        fputcsv($out, $header);
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'safe'], $row));
        }
        fclose($out);
        exit;
    }

    /** @return array{0: string[], 1: array[]} header (lower-cased) and rows keyed by header */
    public static function parseFile(string $path): array
    {
        $fh = fopen($path, 'r');
        if (!$fh) {
            return [[], []];
        }
        $bom = fread($fh, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($fh);
        }
        $header = fgetcsv($fh);
        $header = $header ? array_map(fn($h) => strtolower(trim((string) $h)), $header) : [];
        $rows = [];
        while (($r = fgetcsv($fh)) !== false) {
            if ($r === [null] || !array_filter($r, fn($v) => trim((string) $v) !== '')) {
                continue;
            }
            $rows[] = array_combine($header, array_pad(array_slice($r, 0, count($header)), count($header), ''));
        }
        fclose($fh);
        return [$header, $rows];
    }
}
