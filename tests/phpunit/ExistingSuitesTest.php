<?php
use PHPUnit\Framework\TestCase;

/** Runs the dependency-free suites too, so `phpunit` is a single entry point for CI. */
final class ExistingSuitesTest extends TestCase
{
    /** @dataProvider suites */
    public function testSuitePasses(string $script): void
    {
        putenv('CACHE_ENABLED=1');   // the bootstrap disables the cache; the legacy suites test it
        $cmd = escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg(BASE_PATH . '/tests/' . $script) . ' 2>&1';
        exec($cmd, $output, $code);
        $this->assertSame(0, $code, implode("\n", array_slice(array_filter($output, fn($l) => strpos($l, 'FAIL') !== false), 0, 10)));
    }

    public static function suites(): array
    {
        return [['run_tests.php'], ['http_tests.php']];
    }
}
