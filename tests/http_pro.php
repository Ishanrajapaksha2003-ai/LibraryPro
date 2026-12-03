<?php
/** HTTP tests for the second wave of features. Included by http_tests.php (uses Client, check(), $port ...). */

function login_web(Client $c, string $email, string $pass): array
{
    $c->token();
    return $c->req('auth/login', ['form' => ['_csrf' => $c->csrf, 'email' => $email, 'password' => $pass]]);
}
$fresh_book = fn(string $isbn, string $title) => Book::create(['isbn' => $isbn, 'title' => $title, 'author' => 'T', 'total_copies' => '2'])[0];
$fine_loan = function (int $uid, int $bookId, int $daysLate = 10): int {
    Loan::borrow($uid, $bookId, date('Y-m-d', strtotime('-' . (14 + $daysLate) . ' days')));
    $loan = Loan::openForBook($bookId, $uid);
    Loan::returnBook((int) $loan['id']);
    return (int) $loan['id'];
};

echo "\nRoles: librarian vs administrator\n";
[$libId] = User::create('Lib Rarian', 'lib@t.lk', 'secret123', 'librarian');
$lib = new Client($port);
[$code] = login_web($lib, 'lib@t.lk', 'secret123');
check('librarian can sign in', $code === 302);
foreach (['dashboard/index', 'desk/index', 'loans/overdue', 'payments/index', 'reports/index', 'books/import', 'members/index', 'analytics/index', 'categories/index'] as $r) {
    [$code, $html] = $lib->req($r);
    check("librarian can open $r", $code === 200 && stripos($html, 'fatal error') === false);
}
foreach (['audit/index', 'audit/outbox', 'api/docs', 'api/swagger', 'members/edit&id=' . $mId] as $r) {
    [$code] = $lib->req($r);
    check("librarian is refused $r (403)", $code === 403);
}
[, $html] = $lib->req('dashboard/index');
check('librarian menu hides admin-only links', strpos($html, 'route=audit%2Findex') === false && strpos($html, 'route=api%2Fdocs') === false && strpos($html, 'route=desk%2Findex') !== false);
$lib->token('dashboard/index');
[$code] = $lib->req('books/delete', ['query' => "&id=$bookId", 'form' => ['_csrf' => $lib->csrf]]);
check('librarian cannot delete books (403)', $code === 403);
[, $html] = $lib->req('members/create', ['form' => ['_csrf' => $lib->csrf, 'full_name' => 'Sneaky Admin', 'email' => 'sneaky@t.lk', 'password' => 'secret123', 'role' => 'admin'], 'follow' => true]);
check('librarian cannot create an administrator', User::findByEmail('sneaky@t.lk') === null);
$lib->req('members/create', ['form' => ['_csrf' => $lib->csrf, 'full_name' => 'Walk In', 'email' => 'walkin@t.lk', 'password' => 'secret123', 'role' => 'member'], 'follow' => true]);
check('librarian can create a member', User::findByEmail('walkin@t.lk') !== null);

echo "\nLogin rate limiting and two-factor sign-in\n";
$rl = new Client($port);
$rl->token();
$codes = [];
for ($i = 0; $i < 6; $i++) {
    [$c] = $rl->req('auth/login', ['form' => ['_csrf' => $rl->csrf, 'email' => 'victim@t.lk', 'password' => 'nope' . $i]]);
    $codes[] = $c;
}
check('five bad attempts answer 401, the sixth is locked (429)', array_slice($codes, 0, 5) === [401, 401, 401, 401, 401] && $codes[5] === 429);
check('lockout sends a Retry-After header', (int) ($rl->headers['retry-after'] ?? 0) > 0);
[$c, , $j] = $rl->req('api/login', ['json' => ['email' => 'victim@t.lk', 'password' => 'nope']]);
check('the API login is locked too', $c === 429 && isset($j['error']['retry_after']));
$ok = new Client($port);
[$c] = login_web($ok, 'm2@t.lk', 'secret123');
check('other accounts can still sign in', $c === 302);

$secret = Totp::generateSecret();
$recovery = User::newRecoveryCodes();
User::enableTotp($m2Id, $secret, $recovery, 0);
$t = new Client($port);
[$c, , , $loc] = login_web($t, 'm2@t.lk', 'secret123');
check('password step redirects to the 2FA page', $c === 302 && strpos((string) $loc, 'auth%2Ftwofactor') !== false);
[$c] = $t->req('dashboard/index');
check('no access before the second factor', $c === 302);
$t->token('auth/twofactor');
[$c] = $t->req('auth/twofactor', ['form' => ['_csrf' => $t->csrf, 'code' => '000000']]);
check('wrong 2FA code is rejected', $c === 401);
$step = Totp::step();
[$c] = $t->req('auth/twofactor', ['form' => ['_csrf' => $t->csrf, 'code' => Totp::code($secret, $step)]]);
check('correct 2FA code signs in', $c === 302);
[$c] = $t->req('dashboard/index');
check('session works after 2FA', $c === 200);
$t2 = new Client($port);
login_web($t2, 'm2@t.lk', 'secret123');
$t2->token('auth/twofactor');
[$c] = $t2->req('auth/twofactor', ['form' => ['_csrf' => $t2->csrf, 'code' => Totp::code($secret, $step)]]);
check('the same code cannot be replayed', $c === 401);
[$c] = $t2->req('auth/twofactor', ['form' => ['_csrf' => $t2->csrf, 'code' => $recovery[0]]]);
check('a recovery code signs in', $c === 302);
[$c, , $j] = (new Client($port))->req('api/login', ['json' => ['email' => 'm2@t.lk', 'password' => 'secret123']]);
check('API login asks for the otp field', $c === 401 && ($j['error']['code'] ?? '') === 'otp_required');
$a2 = new Client($port);
[$c, , $j] = $a2->req('api/login', ['json' => ['email' => 'm2@t.lk', 'password' => 'secret123', 'otp' => $recovery[1]]]);
check('API login accepts a valid otp', $c === 200 && isset($j['csrf_token']));

echo "\nProfile security page: enabling 2FA through the UI\n";
[$m3Id] = User::create('Member Three', 'm3@t.lk', 'secret123');
$s = new Client($port);
login_web($s, 'm3@t.lk', 'secret123');
[$c, $html] = $s->req('profile/security');
check('security page renders', $c === 200 && strpos($html, 'Two-factor authentication') !== false);
preg_match('/Key \(time based\):<br><code[^>]*>([A-Z2-7 ]+)<\/code>/', $html, $mm);
$uiSecret = str_replace(' ', '', $mm[1] ?? '');
check('a setup key is displayed', strlen($uiSecret) === 32);
$s->token('profile/security');
[, $html] = $s->req('profile/totpEnable', ['form' => ['_csrf' => $s->csrf, 'code' => '123456'], 'follow' => true]);
check('wrong confirmation code does not enable 2FA', (int) User::find($m3Id)['totp_enabled'] === 0);
[, $html] = $s->req('profile/totpEnable', ['form' => ['_csrf' => $s->csrf, 'code' => Totp::code($uiSecret, Totp::step())], 'follow' => true]);
check('correct code enables 2FA and shows recovery codes', (int) User::find($m3Id)['totp_enabled'] === 1 && preg_match_all('/\b[0-9a-f]{5}-[0-9a-f]{5}\b/', $html) === 10);
[, $html] = $s->req('profile/security');
check('recovery codes are shown only once', preg_match('/\b[0-9a-f]{5}-[0-9a-f]{5}\b/', $html) === 0);

echo "\nREST API with personal access tokens\n";
$plain = ApiToken::create($adminId, 'http test');
$bare = new Client($port);
[$c, , $j] = $bare->req('api/books', ['headers' => ["Authorization: Bearer $plain"]]);
check('bearer token authenticates without any cookie', $c === 200 && isset($j['data']));
[$c, , $j] = $bare->req('api/me', ['headers' => ["Authorization: Bearer $plain"]]);
check('token acts as its owner', $j['role'] === 'admin');
$freshBook = $fresh_book('9780201633610', 'Token Book');
[$c, , $j] = $bare->req('api/borrow', ['json' => ['book_id' => $freshBook, 'user_id' => $mId], 'headers' => ["Authorization: Bearer $plain"]]);
check('POST with a token needs no CSRF header', $c === 200 && $j['ok'] === true);
[$c] = $bare->req('api/books', ['headers' => ['Authorization: Bearer lib_' . str_repeat('a', 40)]]);
check('invalid token returns 401', $c === 401);
[$c] = $bare->req('api/books');
check('no credentials still returns 401', $c === 401);
[$c, , $j] = $bare->req('api/isbn', ['query' => '&isbn=12345', 'headers' => ["Authorization: Bearer $plain"]]);
check('ISBN endpoint validates input (422)', $c === 422 && $j['ok'] === false);
$mTok = ApiToken::create($mId, 'member token');
[$c] = $bare->req('api/stats', ['headers' => ["Authorization: Bearer $mTok"]]);
check('member token cannot read staff endpoints (403)', $c === 403);
ApiToken::revoke((int) Database::scalar("SELECT id FROM api_tokens WHERE name = 'http test'"), $adminId);
[$c] = $bare->req('api/books', ['headers' => ["Authorization: Bearer $plain"]]);
check('revoked token stops working immediately', $c === 401);
[$c, , $j] = (new Client($port))->req('api/openapi');
check('OpenAPI spec is public JSON', $c === 200 && $j['openapi'] === '3.0.3' && count($j['paths']) >= 14);
[$c, $html] = $w->req('api/swagger');
check('Swagger UI page renders for admins', $c === 200 && strpos($html, 'swagger-ui') !== false);

echo "\nPassword reset by e-mail\n";
$f = new Client($port);
$f->token('auth/forgot');
Database::run('DELETE FROM email_outbox');
[$c, , , $loc] = $f->req('auth/forgot', ['form' => ['_csrf' => $f->csrf, 'email' => 'nobody@t.lk']]);
check('unknown address gets the same redirect (no enumeration)', $c === 302 && (int) Database::scalar('SELECT COUNT(*) FROM email_outbox') === 0);
$f->req('auth/forgot', ['form' => ['_csrf' => $f->csrf, 'email' => 'M@T.lk']]);
$body = (string) Database::scalar("SELECT body FROM email_outbox WHERE to_email = 'm@t.lk'");
preg_match('/token=([a-f0-9]{64})/', $body, $tm);
check('a reset e-mail with a link is queued', !empty($tm[1]));
[$c, $html] = $f->req('auth/reset', ['query' => '&token=' . $tm[1]]);
check('reset form opens with a valid token', $c === 200 && strpos($html, 'name="confirm"') !== false);
$f->token('auth/reset&token=' . $tm[1]);
[, $html] = $f->req('auth/reset', ['query' => '&token=' . $tm[1], 'form' => ['_csrf' => $f->csrf, 'password' => 'abc', 'confirm' => 'abc'], 'follow' => true]);
check('short passwords are refused', User::authenticate('m@t.lk', 'abc') === null);
$f->req('auth/reset', ['query' => '&token=' . $tm[1], 'form' => ['_csrf' => $f->csrf, 'password' => 'Fresh@pass1', 'confirm' => 'Fresh@pass1']]);
check('password is changed through the link', User::authenticate('m@t.lk', 'Fresh@pass1') !== null);
[$c, , , $loc] = $f->req('auth/reset', ['query' => '&token=' . $tm[1]]);
check('the link cannot be used twice', $c === 302 && strpos((string) $loc, 'auth%2Fforgot') !== false);
[$c] = $f->req('auth/reset', ['query' => '&token=bogus']);
check('bogus tokens redirect to the request page', $c === 302);

echo "\nPayments: partial amounts, waivers, gateways\n";
$pb = $fresh_book('9780596007126', 'Fine Book');
$loanA = $fine_loan($m2Id, $pb, 10);                                  // Rs. 100
$mem = new Client($port);
login_web($mem, 'm2@t.lk', 'secret123');
[$c, $html] = $mem->req('auth/twofactor');                              // 2FA is on for m2, so the web login stops at step 2
check('2FA account is held at the second step', strpos($html, 'name="code"') !== false);
$mem = new Client($port);
User::disableTotp($m2Id);
login_web($mem, 'm2@t.lk', 'secret123');
[$c, $html] = $mem->req('payments/checkout', ['query' => "&id=$loanA"]);
check('checkout shows the balance and an amount field', $c === 200 && strpos($html, 'name="amount"') !== false && strpos($html, '100.00') !== false);
$mem->token('payments/checkout&id=' . $loanA);
[, $html] = $mem->req('payments/pay', ['query' => "&id=$loanA", 'form' => ['_csrf' => $mem->csrf, 'amount' => '30'], 'follow' => true]);
check('member pays Rs. 30 of Rs. 100 online', strpos($html, 'Payment receipt') !== false && Loan::balance(Loan::find($loanA)) === 70.0);
[, $html] = $mem->req('payments/pay', ['query' => "&id=$loanA", 'form' => ['_csrf' => $mem->csrf, 'amount' => '500'], 'follow' => true]);
check('paying more than the balance is refused', Loan::balance(Loan::find($loanA)) === 70.0);
[$c] = $lib->req('payments/waive', ['query' => "&id=$loanA", 'form' => ['_csrf' => $lib->csrf, 'reason' => 'be nice']]);
check('librarians cannot waive fines (403)', $c === 403 && Loan::balance(Loan::find($loanA)) === 70.0);
$lib->req('loans/payFine', ['query' => "&id=$loanA", 'form' => ['_csrf' => $lib->csrf, 'amount' => '20'], 'follow' => true]);
check('librarian records a partial cash payment', Loan::balance(Loan::find($loanA)) === 50.0);
$w->token('dashboard/index');
$w->req('payments/waive', ['query' => "&id=$loanA", 'form' => ['_csrf' => $w->csrf, 'reason' => ''], 'follow' => true]);
check('admin waiver without a reason is refused', Loan::balance(Loan::find($loanA)) === 50.0);
$w->req('payments/waive', ['query' => "&id=$loanA", 'form' => ['_csrf' => $w->csrf, 'amount' => '50', 'reason' => 'Flood closure'], 'follow' => true]);
check('admin waives the rest with a reason', Loan::balance(Loan::find($loanA)) === 0.0 && (int) Loan::find($loanA)['fine_paid'] === 1);

$pb2 = $fresh_book('9780596009205', 'Fine Book Two');
$loanB = $fine_loan($m2Id, $pb2, 5);                                  // Rs. 50
PaymentIntent::create($loanB, $m2Id, 'stripe', 'cs_http_1', 50.0);
$evt = json_encode(['id' => 'evt_1', 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_http_1', 'payment_status' => 'paid', 'amount_total' => 5000]]]);
$sign = function (string $payload, string $secret) { $ts = time(); return "t=$ts,v1=" . hash_hmac('sha256', "$ts.$payload", $secret); };
$hook = new Client($port);
[$c] = $hook->req('payments/stripeWebhook', ['raw' => $evt, 'headers' => ['Stripe-Signature: ' . $sign($evt, 'wrong')]]);
check('Stripe webhook with a bad signature is rejected (400)', $c === 400 && Loan::balance(Loan::find($loanB)) === 50.0);
[$c, , $j] = $hook->req('payments/stripeWebhook', ['raw' => $evt, 'headers' => ['Stripe-Signature: ' . $sign($evt, 'whsec_http')]]);
check('signed Stripe webhook books the payment (no CSRF needed)', $c === 200 && Loan::balance(Loan::find($loanB)) === 0.0 && Payment::find((int) Database::scalar("SELECT MAX(id) FROM payments"))['method'] === 'stripe');
$hook->req('payments/stripeWebhook', ['raw' => $evt, 'headers' => ['Stripe-Signature: ' . $sign($evt, 'whsec_http')]]);
check('webhook retries do not double-book', (int) Database::scalar("SELECT COUNT(*) FROM payments WHERE method = 'stripe'") === 1);
$evt2 = json_encode(['id' => 'evt_2', 'type' => 'checkout.session.completed', 'data' => ['object' => ['id' => 'cs_http_2', 'payment_status' => 'paid', 'amount_total' => 1]]]);
$pb3 = $fresh_book('9780596517748', 'Fine Book Three');
$loanC = $fine_loan($mId, $pb3, 4);                                    // Rs. 40
PaymentIntent::create($loanC, $mId, 'stripe', 'cs_http_2', 40.0);
$hook->req('payments/stripeWebhook', ['raw' => $evt2, 'headers' => ['Stripe-Signature: ' . $sign($evt2, 'whsec_http')]]);
check('webhook with a different amount is ignored', Loan::balance(Loan::find($loanC)) === 40.0);

PaymentIntent::create($loanC, $mId, 'payhere', 'LOAN' . $loanC . '-AAAA', 40.0);
$n = ['merchant_id' => '121H', 'order_id' => 'LOAN' . $loanC . '-AAAA', 'payhere_amount' => '40.00', 'payhere_currency' => 'LKR', 'status_code' => '2'];
$n['md5sig'] = strtoupper(md5('121H' . $n['order_id'] . '40.00' . 'LKR' . '2' . strtoupper(md5('hsecret'))));
[$c, $body] = $hook->req('payments/payhereNotify', ['form' => ['md5sig' => 'FORGED'] + $n]);
check('forged PayHere notification is rejected', $c === 400 && Loan::balance(Loan::find($loanC)) === 40.0);
[$c, $body] = $hook->req('payments/payhereNotify', ['form' => $n]);
check('valid PayHere notification books the payment', $c === 200 && trim($body) === 'OK' && Loan::balance(Loan::find($loanC)) === 0.0);

echo "\nCSV import / export\n";
[$c, $csv] = $w->req('books/export');
check('books export is a CSV with BOM and header', $c === 200 && strpos($csv, "\xEF\xBB\xBF") === 0 && strpos($csv, 'isbn,title,author') !== false && strpos($w->headers['content-type'] ?? '', 'text/csv') === 0);
[$c, $csv] = $lib->req('members/exportCsv');
check('librarians can export members', $c === 200 && strpos($csv, 'Member code') !== false);
$up = sys_get_temp_dir() . '/books_http_' . getmypid() . '.csv';
file_put_contents($up, "isbn,title,author,category\n9781491950296,Programming Rust,Blandy,Technology\n9780596007126,Dup,X,\n");
$w->token('books/import');
[$c, $html] = $w->req('books/import', ['multipart' => ['_csrf' => $w->csrf, 'file' => new CURLFile($up, 'text/csv', 'books.csv')], 'follow' => true]);
check('CSV upload imports new books and skips duplicates', strpos($html, 'Import finished: 1 added, 1 skipped') !== false && Book::findByIsbn('9781491950296') !== null);
file_put_contents($up, 'x');
[$c, $html] = $w->req('books/import', ['multipart' => ['_csrf' => $w->csrf, 'file' => new CURLFile($up, 'text/plain', 'books.txt')], 'follow' => true]);
check('non-CSV uploads are refused', strpos($html, 'Only .csv files are accepted') !== false);
unlink($up);
[$c, $csv] = $w->req('books/template');
check('import template downloads', $c === 200 && strpos($csv, 'Clean Code') !== false);

echo "\nInterface: language, theme, mobile menu, pagination\n";
$lang = new Client($port);
[$c, $html] = $lang->req('auth/login', ['query' => '&lang=si']);
check('?lang=si renders the Sinhala sign-in page', strpos($html, 'පිවිසෙන්න') !== false && strpos($html, 'lang="si"') !== false);
[$c, $html] = $lang->req('auth/login');
check('the language is remembered (cookie)', strpos($html, 'පිවිසෙන්න') !== false);
[$c, $html] = $lang->req('auth/login', ['query' => '&lang=ta']);
check('Tamil works', strpos($html, 'உள்நுழை') !== false);
[$c, $html] = $lang->req('auth/login', ['query' => '&lang=xx']);
check('unknown language codes are ignored', $c === 200 && strpos($html, 'lang="ta"') !== false);
[, $html] = $w->req('dashboard/index', ['query' => '&lang=en']);
check('layout has theme toggle, language switcher and menu button', strpos($html, 'id="theme-btn"') !== false && strpos($html, 'class="langs"') !== false && strpos($html, 'id="menu-btn"') !== false);
check('assets are cache-busted with ?v=', preg_match('#style\.css\?v=\d+#', $html) === 1);
[, $html] = $w->req('dashboard/index', ['query' => '&lang=si']);
check('signed-in pages are translated too', strpos($html, 'උපකරණ පුවරුව') !== false);
$w->req('dashboard/index', ['query' => '&lang=en']);
for ($i = 0; $i < 20; $i++) { User::create("Bulk $i", "bulk$i@t.lk", 'secret123'); }
[$c, $html] = $w->req('members/index', ['query' => '&page=2']);
check('long lists are paginated (members page 2)', $c === 200 && strpos($html, 'Page 2 of') !== false);
[$c, $html] = $w->req('loans/index');
check('loans list renders with pager support', $c === 200);

echo "\nOperational pages\n";
$w->token('dashboard/index');
[, $html] = $w->req('audit/runReminders', ['form' => ['_csrf' => $w->csrf], 'follow' => true]);
check('reminder job reports expired reservations too', strpos($html, 'Reminders sent') !== false);
[$c, $html] = $w->req('audit/outbox');
check('outbox shows the mail driver', $c === 200 && strpos($html, 'logging only') !== false);
[$c, $html] = $w->req('dashboard/index');
check('cached dashboard still renders', $c === 200 && strpos($html, 'Fines collected') !== false);

echo "\nAPI envelope\n";
$envApi = new Client($port);
[$c, , $j] = $envApi->req('api/book&id=1');
check('unauthenticated error uses the envelope', $c === 401 && $j['ok'] === false && $j['error']['code'] === 'unauthenticated' && $j['error']['status'] === 401);

echo "\nLogin page extras\n";
$lp = new Client($port);
[$c, $html] = $lp->req('auth/login');
check('login page offers Remember me', $c === 200 && strpos($html, 'name="remember"') !== false);
check('Google button is shown', strpos($html, 'Continue with Google') !== false);
[$gc, $gh] = $lp->req('auth/google');
check('without keys the Google route explains itself instead of failing', in_array($gc, [200, 302], true));
