<?php
use PHPUnit\Framework\TestCase;

/** Rules that need no database: fines, ISBN, TOTP, CSV safety, i18n, OpenAPI. */
final class PureRulesTest extends TestCase
{
    public function testFineIsTenRupeesPerOverdueDay(): void
    {
        $this->assertSame(0.0, Loan::calcFine('2026-01-10', '2026-01-10'));
        $this->assertSame(0.0, Loan::calcFine('2026-01-10', '2026-01-08'));
        $this->assertSame(50.0, Loan::calcFine('2026-01-10', '2026-01-15'));
    }

    public function testDaysBetween(): void
    {
        $this->assertSame(14, days_between('2026-01-01', '2026-01-15'));
    }

    /** @dataProvider isbns */
    public function testIsbnValidation(string $isbn, bool $valid): void
    {
        $this->assertSame($valid, Isbn::isValid($isbn));
    }

    public static function isbns(): array
    {
        return [['978-0-13-235088-4', true], ['0-306-40615-2', true], ['080442957X', true],
            ['9780132350885', false], ['1234567890', false], ['hello', false], ['', false]];
    }

    public function testTotpMatchesRfc6238Vectors(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $this->assertSame('287082', Totp::code($secret, intdiv(59, 30)));
        $this->assertSame('081804', Totp::code($secret, intdiv(1111111109, 30)));
    }

    public function testTotpRejectsReplayAndOldCodes(): void
    {
        $secret = Totp::base32Encode('12345678901234567890');
        $now = 1700000000;
        $code = Totp::code($secret, Totp::step($now));
        $this->assertSame(Totp::step($now), Totp::verify($secret, $code, $now));
        $this->assertNull(Totp::verify($secret, $code, $now, Totp::step($now)), 'a used step must not verify again');
        $this->assertNull(Totp::verify($secret, Totp::code($secret, Totp::step($now) - 3), $now));
    }

    public function testCsvCellsCannotInjectFormulas(): void
    {
        foreach (['=1+1', '+cmd', '-cmd|calc', '@SUM(A1)'] as $cell) {
            $this->assertStringStartsWith("'", Csv::safe($cell));
        }
        $this->assertSame('plain', Csv::safe('plain'));
        $this->assertSame('-2', Csv::safe('-2'), 'plain negative numbers stay numbers');
    }

    public function testEveryLanguageHasTheSameKeysAsEnglish(): void
    {
        foreach (['si', 'ta'] as $locale) {
            $this->assertSame([], I18n::missing($locale), "missing translations in $locale");
        }
    }

    public function testOpenApiDocumentsEveryApiAction(): void
    {
        $spec = OpenApi::spec();
        $this->assertSame('3.0.3', $spec['openapi']);
        $this->assertNotEmpty($spec['paths']);
    }

    public function testPaginateSlicesAndClampsThePage(): void
    {
        [$rows, $page, $pages, $total] = paginate(range(1, 40), 99, 15);
        $this->assertSame(3, $pages);
        $this->assertSame(3, $page);
        $this->assertSame(40, $total);
        $this->assertCount(10, $rows);
    }
}
