<?php
/**
 * End-to-end HTTP tests: starts PHP's built-in web server on a temporary SQLite database and drives the
 * real application with cURL (sessions, CSRF, JSON API, HTML forms).   Run:  php tests/http_tests.php
 */
define('BASE_PATH', dirname(__DIR__));
$port = 8700 + getmypid() % 200;
$db = sys_get_temp_dir() . '/library_http_' . getmypid() . '.db';
$env = ['DB_DRIVER' => 'sqlite', 'LIBRARY_DB' => $db, 'PATH' => getenv('PATH'), 'BASE_URL' => "http://127.0.0.1:$port",
    'STRIPE_SECRET_KEY' => 'sk_test_x', 'STRIPE_WEBHOOK_SECRET' => 'whsec_http', 'PAYHERE_MERCHANT_ID' => '121H', 'PAYHERE_MERCHANT_SECRET' => 'hsecret'];
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", '-t', BASE_PATH], [['pipe', 'r'], ['file', '/dev/null', 'w'], ['file', '/dev/null', 'w']], $pipes, BASE_PATH, $env);
register_shutdown_function(function () use ($proc, $db) { proc_terminate($proc); @unlink($db); });
usleep(600000);
ini_set("display_errors","1");

$passed = $failed = 0;
function check(string $n, bool $c): void { global $passed, $failed; $c ? $passed++ : $failed++; echo ($c ? '  [PASS] ' : '  [FAIL] ') . "$n\n"; }

class Client
{
    public string $jar;
    public ?string $csrf = null;
    public function __construct(public int $port) { $this->jar = tempnam(sys_get_temp_dir(), 'jar'); }
    public array $headers = [];
    public function req(string $route, array $o = []): array
    {
        $ch = curl_init("http://127.0.0.1:{$this->port}/index.php?route=$route" . ($o['query'] ?? ''));
        $h = [];
        if (!empty($o['json'])) { $h[] = 'Content-Type: application/json'; }
        if (!empty($o['csrf'])) { $h[] = 'X-CSRF-Token: ' . $this->csrf; }
        foreach ($o['headers'] ?? [] as $hh) { $h[] = $hh; }
        $this->headers = [];
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_COOKIEJAR => $this->jar, CURLOPT_COOKIEFILE => $this->jar,
            CURLOPT_HTTPHEADER => $h, CURLOPT_FOLLOWLOCATION => !empty($o['follow']),
            CURLOPT_HEADERFUNCTION => function ($c, $line) { if (strpos($line, ':') !== false) { [$k, $v] = explode(':', $line, 2); $this->headers[strtolower(trim($k))] = trim($v); } return strlen($line); }]);
        if (isset($o['raw'])) { curl_setopt($ch, CURLOPT_POSTFIELDS, $o['raw']); }
        if (isset($o['multipart'])) { curl_setopt($ch, CURLOPT_POSTFIELDS, $o['multipart']); }
        if (isset($o['json'])) { curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($o['json'])); }
        if (isset($o['form'])) { curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($o['form'])); }
        $body = (string) curl_exec($ch);
        $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $loc = curl_getinfo($ch, CURLINFO_REDIRECT_URL);
        curl_close($ch);
        return [$code, $body, json_decode($body, true), $loc];
    }
    /** Scrape the CSRF token from any HTML page. */
    public function token(string $route = 'auth/login'): string
    {
        [, $b] = $this->req($route);
        preg_match('/name="_csrf" value="([a-f0-9]+)"|data-csrf="([a-f0-9]+)"/', $b, $m);
        if (!$m) { throw new RuntimeException("No CSRF token on $route: " . substr(strip_tags($b), 0, 300)); }
        return $this->csrf = ($m[1] ?: $m[2]);
    }
}

// seed a small database through the normal code
putenv('DB_DRIVER=sqlite'); putenv("LIBRARY_DB=$db");
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';
date_default_timezone_set('Asia/Colombo');

echo "\nFirst-run installer\n";
$c0 = new Client($port);
[$code, , , $loc] = $c0->req('dashboard/index');
check('empty system redirects to install.php', $code === 302 && strpos((string) $loc, 'install.php') !== false);

[$adminId] = User::create('Admin', 'admin@t.lk', 'secret123', 'admin');
[$mId] = User::create('Member One', 'm@t.lk', 'secret123');
[$m2Id] = User::create('Member Two', 'm2@t.lk', 'secret123');
Category::create('Fiction');
[$bookId] = Book::create(['isbn' => '9780132350884', 'title' => 'Clean Code', 'author' => 'R. Martin', 'total_copies' => '1', 'category_id' => (string) Category::all()[0]['id']]);
[$book2] = Book::create(['isbn' => '9780141439518', 'title' => 'Pride', 'author' => 'J. Austen', 'total_copies' => '2']);

echo "\nREST API - authentication\n";
$a = new Client($port);
[$code, , $j] = $a->req('api/books');
check('API without login returns 401 JSON', $code === 401 && isset($j['error']));
[$code, , $j] = $a->req('api/login', ['json' => ['email' => 'admin@t.lk', 'password' => 'wrong']]);
check('bad credentials return 401', $code === 401);
[$code, , $j] = $a->req('api/login', ['json' => ['email' => 'admin@t.lk', 'password' => 'secret123']]);
$a->csrf = $j['csrf_token'] ?? null;
check('JSON login succeeds and returns CSRF token', $code === 200 && $a->csrf && $j['user']['role'] === 'admin');
[$code, , $j] = $a->req('api/me');
check('api/me returns member code', $j['member_code'] === 'LM' . str_pad((string) $adminId, 6, '0', STR_PAD_LEFT));

echo "\nREST API - catalogue\n";
[$code, , $j] = $a->req('api/books', ['query' => '&q=clean']);
check('search finds the book', $code === 200 && $j['meta']['total'] === 1 && $j['data'][0]['title'] === 'Clean Code');
check('JSON types are numbers', is_int($j['data'][0]['available_copies']));
[$code, , $j] = $a->req('api/book', ['query' => '&id=999']);
check('unknown book returns 404', $code === 404);

echo "\nREST API - CSRF and rules\n";
[$code] = $a->req('api/borrow', ['json' => ['book_id' => $bookId, 'user_id' => $m2Id]]);
check('POST without CSRF header is rejected (400)', $code === 400);
[$code, , $j] = $a->req('api/borrow', ['json' => ['book_id' => $bookId, 'user_id' => $m2Id], 'csrf' => 1]);
check('admin issues a book through the API', $code === 200 && $j['ok'] === true);
[$code, , $j] = $a->req('api/borrow', ['json' => ['book_id' => $bookId, 'user_id' => $m2Id], 'csrf' => 1]);
check('business-rule failure returns 422', $code === 422 && $j['ok'] === false);
[$code] = $a->req('api/borrow', ['query' => '&x=1']);
check('GET on a POST endpoint returns 405', $code === 405);

$m = new Client($port);
[, , $j] = $m->req('api/login', ['json' => ['email' => 'm@t.lk', 'password' => 'secret123']]);
$m->csrf = $j['csrf_token'];
[$code] = $m->req('api/analytics');
check('member cannot read analytics (403)', $code === 403);
$a->req('api/borrow', ['json' => ['book_id' => $book2, 'user_id' => $mId], 'csrf' => 1]);
[$code, , $j] = $m->req('api/myLoans');
check('member sees own loan', $code === 200 && count($j['data']) === 1 && $j['data'][0]['title'] === 'Pride');
[$code, , $j] = $m->req('api/reserve', ['json' => ['book_id' => $bookId], 'csrf' => 1]);
check('member reserves an unavailable book', $code === 200);
[$code, , $j] = $m->req('api/notifications');
check('member has an unread notification', $j['unread'] >= 1);
[, , $j] = $m->req('api/markRead', ['json' => [], 'csrf' => 1]);
check('mark-all-read zeroes the counter', $j['unread'] === 0);
[$code, , $j] = $a->req('api/analytics');
check('admin analytics has all series', $code === 200 && isset($j['kpis'], $j['loans_per_month'], $j['by_weekday']));

echo "\nWeb UI - HTML pages\n";
$w = new Client($port);
$w->token();
[$code, $html, , $loc] = $w->req('auth/login', ['form' => ['_csrf' => $w->csrf, 'email' => 'admin@t.lk', 'password' => 'secret123']]);
check('web login redirects to the dashboard', $code === 302);
foreach (['dashboard/index', 'desk/index', 'analytics/index', 'audit/index', 'audit/outbox', 'payments/index', 'notifications/index', 'api/docs', 'books/labels', 'members/card&id=' . $mId] as $r) {
    [$code, $html] = $w->req($r);
    check("admin page $r renders", $code === 200 && stripos($html, 'fatal error') === false && stripos($html, '<b>Warning') === false);
}
[, $html] = $w->req('books/detail', ['query' => "&id=$bookId"]);
check('book page shows the barcode SVG', strpos($html, 'class="barcode"') !== false);
[$code] = $w->req('audit/index'); 
$w->token('dashboard/index');

echo "\nWeb UI - scan desk & payments\n";
$post = fn($route, $form, $q = '') => $w->req($route, ['form' => $form + ['_csrf' => $w->csrf], 'follow' => true, 'query' => $q]);
[, $html] = $post('desk/receive', ['book_code' => '9780132350884']);
check('desk return by scanned ISBN works', strpos($html, 'returned') !== false);
$post('desk/receive', ['book_code' => '9780141439518']);   // loan created earlier through the API
[, $html] = $post('desk/issue', ['member_code' => member_code($mId), 'book_code' => '9780141439518']);
check('desk issue by member card + ISBN works', strpos($html, 'issued') !== false);
[, $html] = $post('desk/issue', ['member_code' => 'BAD', 'book_code' => '9780141439518']);
check('desk rejects an unknown member card', strpos($html, 'not recognised') !== false);
Database::run('UPDATE loans SET due_date = ? WHERE book_id = ? AND returned_at IS NULL', [date('Y-m-d', strtotime('-10 days')), $book2]);
$loanId = (int) Database::scalar('SELECT MAX(id) FROM loans WHERE book_id = ?', [$book2]);
$post('desk/receive', ['book_code' => '9780141439518']);
check('late return creates a Rs.100 fine', (float) Loan::find($loanId)['fine_amount'] === 100.0);
$mw = new Client($port);
$mw->token();
$mw->req('auth/login', ['form' => ['_csrf' => $mw->csrf, 'email' => 'm@t.lk', 'password' => 'secret123']]);
[$cc, $bb] = $mw->req("dashboard/index"); if ($cc !== 200) { echo "member dashboard HTTP $cc\n"; } $mw->token("dashboard/index");
[, $html] = $mw->req('payments/checkout', ['query' => "&id=$loanId"]);
check('member sees the demo checkout page', strpos($html, 'demo payment gateway') !== false);
[$code, $html] = $mw->req('payments/pay', ['query' => "&id=$loanId", 'form' => ['_csrf' => $mw->csrf], 'follow' => true]);
check('member pays online and gets a receipt', strpos($html, 'Payment receipt') !== false && strpos($html, 'PAY-') !== false);
check('fine is marked paid in the database', (int) Loan::find($loanId)['fine_paid'] === 1);
[$code] = $mw->req('desk/index');
check('member cannot open the scan desk (403)', $code === 403);
[$code] = $mw->req('audit/index');
check('member cannot open the audit log (403)', $code === 403);
[$code] = $mw->req('payments/pay', ['query' => "&id=$loanId", 'form' => []]);
check('web POST without CSRF is rejected', $code === 400);
[, $html] = $w->req('audit/index');
check('audit log lists the payment', strpos($html, 'payment.received') !== false);
[$code, $html] = $w->req('audit/runReminders', ['form' => ['_csrf' => $w->csrf], 'follow' => true]);
check('admin can run reminders from the UI', $code === 200 && strpos($html, 'Reminders sent') !== false);

require __DIR__ . '/http_pro.php';

echo "\n------------------------------------------\nPassed: $passed   Failed: $failed\n";
exit($failed ? 1 : 0);
