<?php
/** Code 39 barcode renderer (pure PHP, outputs inline SVG - no library, no image files). */
class Barcode
{
    // n = narrow, w = wide; 9 elements per character: bar,space,bar,space,bar,space,bar,space,bar
    private const PATTERNS = [
        '0' => 'nnnwwnwnn', '1' => 'wnnwnnnnw', '2' => 'nnwwnnnnw', '3' => 'wnwwnnnnn', '4' => 'nnnwwnnnw',
        '5' => 'wnnwwnnnn', '6' => 'nnwwwnnnn', '7' => 'nnnwnnwnw', '8' => 'wnnwnnwnn', '9' => 'nnwwnnwnn',
        'A' => 'wnnnnwnnw', 'B' => 'nnwnnwnnw', 'C' => 'wnwnnwnnn', 'D' => 'nnnnwwnnw', 'E' => 'wnnnwwnnn',
        'F' => 'nnwnwwnnn', 'G' => 'nnnnnwwnw', 'H' => 'wnnnnwwnn', 'I' => 'nnwnnwwnn', 'J' => 'nnnnwwwnn',
        'K' => 'wnnnnnnww', 'L' => 'nnwnnnnww', 'M' => 'wnwnnnnwn', 'N' => 'nnnnwnnww', 'O' => 'wnnnwnnwn',
        'P' => 'nnwnwnnwn', 'Q' => 'nnnnnnwww', 'R' => 'wnnnnnwwn', 'S' => 'nnwnnnwwn', 'T' => 'nnnnwnwwn',
        'U' => 'wwnnnnnnw', 'V' => 'nwwnnnnnw', 'W' => 'wwwnnnnnn', 'X' => 'nwnnwnnnw', 'Y' => 'wwnnwnnnn',
        'Z' => 'nwwnwnnnn', '-' => 'nwnnnnwnw', '.' => 'wwnnnnwnn', ' ' => 'nwwnnnwnn', '*' => 'nwnnwnwnn',
        '$' => 'nwnwnwnnn', '/' => 'nwnwnnnwn', '+' => 'nwnnnwnwn', '%' => 'nnnwnwnwn',
    ];

    public static function supports(string $text): bool
    {
        return $text !== '' && preg_match('/^[0-9A-Z\-. $\/+%]+$/', strtoupper($text)) === 1;
    }

    public static function code39Svg(string $text, int $height = 56, int $narrow = 2): string
    {
        $text = strtoupper($text);
        if (!self::supports($text)) {
            return '<span class="muted small">(cannot encode)</span>';
        }
        $wide = $narrow * 3;
        $x = 10 * $narrow;   // quiet zone
        $bars = '';
        foreach (str_split('*' . $text . '*') as $i => $char) {
            if ($i > 0) {
                $x += $narrow;  // inter-character gap
            }
            foreach (str_split(self::PATTERNS[$char]) as $k => $w) {
                $width = $w === 'w' ? $wide : $narrow;
                if ($k % 2 === 0) {
                    $bars .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="' . $height . '"/>';
                }
                $x += $width;
            }
        }
        $total = $x + 10 * $narrow;
        return '<svg class="barcode" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $total . ' ' . $height . '" width="' . $total
            . '" height="' . $height . '" role="img" aria-label="Barcode ' . htmlspecialchars($text) . '"><rect width="100%" height="100%" fill="#fff"/><g fill="#000">'
            . $bars . '</g></svg>';
    }
}
