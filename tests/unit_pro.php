<?php
/** Tests for the second wave of features. Included by run_tests.php (uses check() / section() / fresh() / mkbook()). */

// ----------------------------------------------------------------------------------------------
section('Migrations');
$applied = Migrator::applied(Database::get());
check('both migrations are recorded', in_array('001_baseline', $applied, true) && in_array('002_pro_features', $applied, true));
check('running the migrator again changes nothing', Migrator::run(Database::get(), Database::driver()) === []);
// a database created before migrations existed (baseline tables only) is adopted and upgraded without data loss
$legacy = sys_get_temp_dir() . '/legacy_' . getmypid() . '.db';
@unlink($legacy);
$pdo = new PDO('sqlite:' . $legacy, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
foreach (Migrator::splitFile(BASE_PATH . '/database/schema_sqlite.sql') as $sql) { $pdo->exec($sql); }
$pdo->exec("INSERT INTO users (full_name, email, password_hash, role) VALUES ('Old Admin', 'old@x.lk', 'h', 'admin'), ('Old Member', 'oldm@x.lk', 'h', 'member')");
$pdo->exec("INSERT INTO books (isbn, title, author) VALUES ('9780000000001', 'Old Book', 'A')");
$pdo->exec("INSERT INTO loans (user_id, book_id, borrowed_at, due_date, returned_at, fine_amount, fine_paid) VALUES (2, 1, '2026-01-01', '2026-01-15', '2026-01-20', 50, 1)");
$done = Migrator::run($pdo, 'sqlite', true);
check('legacy database: baseline adopted, upgrade applied', $done === ['001_baseline (adopted)', '002_pro_features', '003_loan_indexes', '004_book_covers', '005_user_avatars']);
check('legacy data survives the users-table rebuild', (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn() === 2);
$pdo->exec("INSERT INTO users (full_name, email, password_hash, role) VALUES ('Lib', 'lib@x.lk', 'h', 'librarian')");
check('librarian role is now allowed', (int) $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'librarian'")->fetchColumn() === 1);
check('paid fines are backfilled into fine_paid_amount', (float) $pdo->query('SELECT fine_paid_amount FROM loans WHERE id = 1')->fetchColumn() === 50.0);
$bad = false;
try { $pdo->exec("INSERT INTO users (full_name, email, password_hash, role) VALUES ('X', 'x@x.lk', 'h', 'wizard')"); } catch (PDOException $e) { $bad = true; }
check('unknown roles are still rejected by the CHECK constraint', $bad);
check('foreign keys stay enforced after the rebuild', $pdo->query('PRAGMA foreign_key_check')->fetchAll() === []);
unset($pdo);
@unlink($legacy);

// ----------------------------------------------------------------------------------------------
section('Roles');
[$admin, $m1, $m2, $cat] = fresh();
[$libId] = User::create('Lib Rarian', 'lib@test.lk', 'secret123', 'librarian');
check('librarian account can be created', $libId > 0 && User::find($libId)['role'] === 'librarian');
check('librarian cannot borrow (staff accounts hold no loans)', Loan::borrow($libId, mkbook($cat))[0] === false);
check('role lists are consistent', User::STAFF_ROLES === ['admin', 'librarian'] && in_array('member', User::ROLES, true));

// ----------------------------------------------------------------------------------------------
section('Partial payments and waivers');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat, '9780000000001', 'Late Book');
Loan::borrow($m1, $b, $ago(24));                                    // due 10 days ago -> after return: 100
$lid = (int) Loan::openForBook($b)['id'];
Loan::returnBook($lid);
check('fine is Rs. 100', Loan::find($lid)['fine_amount'] == 100.0);
check('overpaying is refused', Payment::record($lid, 'cash', null, 150.0)[0] === false);
check('zero / negative amounts are refused', Payment::record($lid, 'cash', null, 0.0)[0] === false);
[$ok, , $p1] = Payment::record($lid, 'cash', null, 40.0);
$l = Loan::find($lid);
check('partial payment accepted, balance Rs. 60', $ok && Loan::balance($l) === 60.0 && (int) $l['fine_paid'] === 0);
check('member is still blocked while a balance remains', Loan::borrow($m1, $b)[0] === false);
check('unpaid fines report the balance, not the full fine', Loan::unpaidFines($m1) === 60.0);
check('stats outstanding uses the balance', Loan::stats()['outstanding_fines'] === 60.0);
check('waiver needs a reason', Payment::waive($lid, 10.0, '  ')[0] === false);
check('waiver cannot exceed the balance', Payment::waive($lid, 500.0, 'because')[0] === false);
[$ok] = Payment::waive($lid, 20.0, 'First offence', $admin);
check('partial waiver accepted', $ok && Loan::balance(Loan::find($lid)) === 40.0);
check('waiver is recorded with its reason', Payment::adjustments($lid)[0]['reason'] === 'First offence');
check('waiver is audited', Audit::search('fine.waive')[1] === 1);
[$ok] = Payment::record($lid, 'cash', null);                        // rest of the balance
$l = Loan::find($lid);
check('paying the remainder settles the fine', $ok && Loan::balance($l) === 0.0 && (int) $l['fine_paid'] === 1);
check('payments sum to what was actually paid (Rs. 80)', Payment::total() === 80.0);
check('member can borrow after settlement', Loan::borrow($m1, $b)[0] === true);
Loan::returnBook((int) Loan::openForBook($b)['id'], date('Y-m-d', strtotime('+3 days')));   // 3 days late -> Rs. 30 (due in 14d... returned later)
$lid2 = (int) Database::scalar('SELECT MAX(id) FROM loans');
check('second loan: no fine when returned within 14 days', Loan::find($lid2)['fine_amount'] == 0.0);
[$ok] = Payment::waive($lid2, null, 'nothing to waive');
check('waiving a loan without fine is refused', $ok === false);
Loan::borrow($m2, $b, $ago(20));                                    // 6 days late
$lid3 = (int) Loan::openForBook($b)['id'];
Loan::returnBook($lid3);
check('full waiver (no amount) clears the fine', Payment::waive($lid3, null, 'Library closed', $admin)[0] && (int) Loan::find($lid3)['fine_paid'] === 1);
check('waived fine does not block borrowing', Loan::borrow($m2, $b)[0] === true);

// ----------------------------------------------------------------------------------------------
section('Reservation hold expiry');
[$admin, $m1, $m2, $cat] = fresh();
[$m3] = User::create('Member Three', 'm3@test.lk', 'secret123');
$b = mkbook($cat, '9780000000002', 'Popular');
Loan::borrow($m1, $b);
Reservation::create($m2, $b);
Reservation::create($m3, $b);
Loan::returnBook((int) Loan::openForBook($b)['id']);
$r2 = Database::one("SELECT * FROM reservations WHERE user_id = ?", [$m2]);
check('first in queue becomes ready with a timestamp', $r2['status'] === 'ready' && $r2['ready_at'] !== null);
check('nothing expires inside the hold period', Reservation::expireStale() === 0);
$later = date('Y-m-d H:i:s', strtotime('+4 days'));
check('uncollected hold expires after reservation_hold_days', Reservation::expireStale($later) === 1);
$r2 = Database::one("SELECT * FROM reservations WHERE user_id = ?", [$m2]);
check('expired reservation is cancelled with reason', $r2['status'] === 'cancelled' && $r2['cancel_reason'] === 'expired');
check('copy is offered to the next member', Database::one("SELECT status FROM reservations WHERE user_id = ?", [$m3])['status'] === 'ready');
check('expiry notifies the member', Database::scalar("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'reservation_expired'", [$m2]) == 1);
check('the daily reminder job also expires holds', Reminder::run()['reservations_expired'] === 0);

// ----------------------------------------------------------------------------------------------
section('TOTP two-factor authentication');
$sec = Totp::base32Encode('12345678901234567890');
check('RFC 6238 vector (t=59)', Totp::code($sec, intdiv(59, 30)) === '287082');
check('RFC 6238 vector (t=1111111109)', Totp::code($sec, intdiv(1111111109, 30)) === '081804');
check('base32 round trip', Totp::base32Decode(Totp::base32Encode("hello\x00\xff")) === "hello\x00\xff");
$now = 1700000000;
$code = Totp::code($sec, Totp::step($now));
check('current code verifies', Totp::verify($sec, $code, $now) === Totp::step($now));
check('one step of clock drift is tolerated', Totp::verify($sec, Totp::code($sec, Totp::step($now) - 1), $now) !== null);
check('three steps old is rejected', Totp::verify($sec, Totp::code($sec, Totp::step($now) - 3), $now) === null);
check('a used step cannot be replayed', Totp::verify($sec, $code, $now, Totp::step($now)) === null);
check('non-numeric codes are rejected', Totp::verify($sec, 'abcdef', $now) === null && Totp::verify($sec, '12345', $now) === null);
check('otpauth URI carries secret and issuer', strpos(Totp::uri('ABC', 'a@b.lk'), 'secret=ABC') !== false && strpos(Totp::uri('ABC', 'a@b.lk'), 'issuer=') !== false);
[$admin, $m1, $m2, $cat] = fresh();
$secret = Totp::generateSecret();
$codes = User::newRecoveryCodes();
User::enableTotp($m1, $secret, $codes, 0);
$u = User::find($m1);
check('2FA is stored (recovery codes hashed)', (int) $u['totp_enabled'] === 1 && strpos((string) $u['recovery_codes'], $codes[0]) === false);
$t = time();
check('valid authenticator code accepted', User::checkSecondFactor($u, Totp::code($secret, Totp::step($t)), $t) === 'totp');
check('the same code is refused a second time', User::checkSecondFactor(User::find($m1), Totp::code($secret, Totp::step($t)), $t) === null);
check('wrong code refused', User::checkSecondFactor(User::find($m1), (string) ((int) Totp::code($secret, Totp::step($t) + 9) === 0 ? '000001' : Totp::code($secret, Totp::step($t) + 9)), $t) === null);
check('recovery code works once', User::checkSecondFactor(User::find($m1), $codes[0]) === 'recovery' && User::checkSecondFactor(User::find($m1), $codes[0]) === null);
check('recovery codes left decreases', User::recoveryCodesLeft(User::find($m1)) === 9);
User::disableTotp($m1);
check('disabling 2FA wipes the secret', User::find($m1)['totp_secret'] === null && (int) User::find($m1)['totp_enabled'] === 0);

// ----------------------------------------------------------------------------------------------
section('Rate limiting');
Database::run('DELETE FROM rate_limits');
check('a fresh visitor is not locked', RateLimiter::loginLockedFor('a@b.lk') === 0);
for ($i = 0; $i < config('login_max_attempts'); $i++) { RateLimiter::loginFailed('a@b.lk'); }
check('lockout after the maximum failed attempts', RateLimiter::loginLockedFor('a@b.lk') > 0);
check('lockout is per e-mail + IP (other accounts unaffected)', RateLimiter::loginLockedFor('other@b.lk') === 0);
RateLimiter::loginSucceeded('a@b.lk');
check('a successful login clears the counter', RateLimiter::loginLockedFor('a@b.lk') === 0);
Database::run('INSERT INTO rate_limits (bucket, subject, created_at) VALUES (?,?,?)', ['login', 'old', time() - 99999]);
check('old hits fall out of the window', RateLimiter::count('login', 'old', 900) === 0);
RateLimiter::purgeOld();
check('purge removes stale rows', (int) Database::scalar("SELECT COUNT(*) FROM rate_limits WHERE subject = 'old'") === 0);
for ($i = 0; $i < config('login_ip_max'); $i++) { RateLimiter::hit('login_ip', 'ip:' . client_ip()); }
check('per-IP lockout also works', RateLimiter::loginLockedFor('fresh@b.lk') > 0);
Database::run('DELETE FROM rate_limits');

// ----------------------------------------------------------------------------------------------
section('Password reset tokens');
[$admin, $m1, $m2, $cat] = fresh();
$token = PasswordReset::create($m1);
check('token is 64 hex chars and only its hash is stored', strlen($token) === 64 && Database::scalar('SELECT COUNT(*) FROM password_resets WHERE token_hash = ?', [$token]) == 0);
check('valid token is found', PasswordReset::find($token) !== null);
check('garbage tokens are rejected', PasswordReset::find('abc') === null && PasswordReset::find(str_repeat('0', 64)) === null);
check('consuming sets the new password', PasswordReset::consume($token, 'brandnew1') && User::authenticate('m1@test.lk', 'brandnew1') !== null);
check('the link works only once', PasswordReset::consume($token, 'again12') === false && PasswordReset::find($token) === null);
$t2 = PasswordReset::create($m1);
Database::run("UPDATE password_resets SET expires_at = '2000-01-01 00:00:00'");
check('expired links are refused', PasswordReset::find($t2) === null);
$t3 = PasswordReset::create($m1);
check('requesting a new link invalidates the previous one', PasswordReset::find($t3) !== null && Database::scalar('SELECT COUNT(*) FROM password_resets WHERE used_at IS NULL') == 1);

// ----------------------------------------------------------------------------------------------
section('API tokens');
$plain = ApiToken::create($m1, 'my script');
check('token has the lib_ prefix and is not stored in clear', strpos($plain, 'lib_') === 0 && Database::scalar('SELECT COUNT(*) FROM api_tokens WHERE token_hash = ?', [$plain]) == 0);
check('token authenticates its user', ApiToken::authenticate($plain)['id'] == $m1);
check('unknown / malformed tokens fail', ApiToken::authenticate('lib_' . str_repeat('0', 40)) === null && ApiToken::authenticate('nope') === null);
$short = ApiToken::create($m1, 'short', 1);
Database::run("UPDATE api_tokens SET expires_at = '2000-01-01 00:00:00' WHERE name = 'short'");
check('expired token fails', ApiToken::authenticate($short) === null);
check('only the owner can revoke', ApiToken::revoke((int) ApiToken::forUser($m1)[1]['id'], $m2) === false);
check('revoked token fails', ApiToken::revoke((int) Database::scalar("SELECT id FROM api_tokens WHERE name = 'my script'"), $m1) && ApiToken::authenticate($plain) === null);
$plain2 = ApiToken::create($m2, 't');
User::setActive($m2, false);
check('tokens of deactivated users stop working', ApiToken::authenticate($plain2) === null);

// ----------------------------------------------------------------------------------------------
section('ISBN validation and lookup');
check('valid ISBN-13', Isbn::isValid('978-0-13-235088-4'));
check('valid ISBN-10 (with X check digit)', Isbn::isValid('080442957X') && Isbn::isValid('0-306-40615-2'));
check('invalid checksum rejected', !Isbn::isValid('9780132350885') && !Isbn::isValid('1234567890'));
check('garbage rejected', !Isbn::isValid('hello') && !Isbn::isValid(''));
$ol = ['ISBN:9780132350884' => ['title' => 'Clean Code', 'subtitle' => 'A Handbook', 'authors' => [['name' => 'Robert C. Martin']], 'publishers' => [['name' => 'Prentice Hall']], 'publish_date' => 'August 1, 2008']];
$parsed = Isbn::parseOpenLibrary($ol, '9780132350884');
check('Open Library response is parsed', $parsed['title'] === 'Clean Code: A Handbook' && $parsed['author'] === 'Robert C. Martin' && $parsed['year'] === 2008 && $parsed['publisher'] === 'Prentice Hall');
check('empty Open Library response gives null', Isbn::parseOpenLibrary([], '9780132350884') === null);
$gb = Isbn::parseGoogleBooks(['items' => [['volumeInfo' => ['title' => 'Clean Code', 'authors' => ['A', 'B'], 'publishedDate' => '2008-08', 'publisher' => 'PH']]]]);
check('Google Books response is parsed', $gb['author'] === 'A, B' && $gb['year'] === 2008);
Http::$fake = function ($m, $url) use ($ol) {
    return strpos($url, 'openlibrary') !== false ? [200, json_encode($ol)] : [404, ''];
};
[$admin, $m1, $m2, $cat] = fresh();
$r = Isbn::lookup('9780132350884');
check('lookup returns Open Library data', $r['ok'] && $r['data']['title'] === 'Clean Code: A Handbook' && $r['data']['already_in_catalogue'] === false);
mkbook($cat, '9780132350884', 'Clean Code');
check('lookup flags ISBNs already in the catalogue', Isbn::lookup('9780132350884')['data']['already_in_catalogue'] === true);
Http::$fake = fn($m, $url) => strpos($url, 'googleapis') !== false ? [200, json_encode(['items' => [['volumeInfo' => ['title' => 'From Google']]]])] : [500, ''];
check('falls back to Google Books when Open Library fails', Isbn::lookup('9780141439518')['data']['source'] === 'Google Books');
Http::$fake = fn() => [0, 'offline'];
check('offline lookup degrades gracefully', Isbn::lookup('9780141439518')['ok'] === false);
check('invalid ISBN never hits the network', Isbn::lookup('123')['ok'] === false);
Http::$fake = null;

// ----------------------------------------------------------------------------------------------
section('CSV export / import');
check('formula injection is neutralised', Csv::safe('=SUM(A1)') === "'=SUM(A1)" && Csv::safe('@cmd') === "'@cmd" && Csv::safe('-5') === '-5' && Csv::safe('plain') === 'plain');
[$admin, $m1, $m2, $cat] = fresh();
mkbook($cat, '9780000000001', 'Existing');
$tmp = tempnam(sys_get_temp_dir(), 'csv');
file_put_contents($tmp, "\xEF\xBB\xBFISBN,Title,Author,Publisher,Year,Category,Total_Copies,Description\n"
    . "9780132350884,Clean Code,Robert Martin,Prentice Hall,2008,Technology,3,Good\n"
    . "9780000000001,Duplicate,Someone,,,,,\n"
    . ",No Isbn,Nobody,,,,1,\n"
    . "9780141439518,\"Pride, and Prejudice\",Jane Austen,,1813,technology,,\n"
    . "9780201633610,Bad Year,Gamma,,99999,,1,\n");
[$header, $rows] = Csv::parseFile($tmp);
check('BOM and header case are handled', $header[0] === 'isbn' && count($rows) === 5);
$res = Book::importRows($rows);
check('import creates valid rows', $res['created'] === 2);
check('import skips existing ISBNs', $res['skipped'] === 1);
check('import reports bad rows with line numbers', count($res['errors']) === 2 && strpos($res['errors'][0], 'Line 4') === 0);
check('new category is created once (case-insensitive)', (int) Database::scalar("SELECT COUNT(*) FROM categories WHERE LOWER(name) = 'technology'") === 1);
check('quoted commas survive', Book::findByIsbn('9780141439518')['title'] === 'Pride, and Prejudice');
check('copies default to 1', (int) Book::findByIsbn('9780141439518')['total_copies'] === 1);
check('import is audited', Audit::search('book.import')[1] === 1);
unlink($tmp);

// ----------------------------------------------------------------------------------------------
section('E-mail: message building and SMTP');
config_override(['mail_from' => 'lib@example.org', 'mail_from_name' => 'Lib "Name"', 'base_url' => 'https://lib.example.org']);
$raw = Mailer::buildMessage("a@b.lk\r\nBcc: evil@x.lk", "Hello\r\nBcc: evil@x.lk", "Plain text body", '<p>Html body</p>');
check('multipart/alternative with text and html parts', strpos($raw, 'multipart/alternative') !== false && strpos($raw, 'text/html') !== false && strpos($raw, 'Plain text body') !== false);
check('header injection is stripped', stripos($raw, "\r\nBcc:") === false);
check('non-ASCII subjects are RFC 2047 encoded', strpos(Mailer::buildMessage('a@b.lk', 'සිංහල', 'x', null), '=?UTF-8?B?') !== false);
check('absolute links use base_url', Mailer::absoluteUrl('index.php?route=x') === 'https://lib.example.org/index.php?route=x');
$html = Mailer::renderHtml('Subject', "Line1\nLine <b>2</b>", 'index.php?route=loans/index', 'Open');
check('HTML template escapes content and carries the button', strpos($html, '&lt;b&gt;') !== false && strpos($html, 'https://lib.example.org/index.php?route=loans/index') !== false);
// real SMTP conversation against the fake server
$port = 25000 + getmypid() % 2000;
$out = sys_get_temp_dir() . '/smtp_out_' . getmypid() . '.txt';
@unlink($out);
$srv = proc_open([PHP_BINARY, __DIR__ . '/fake_smtp.php', (string) $port, $out], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pp);
usleep(400000);
config_override(['mail_driver' => 'smtp', 'smtp_host' => '127.0.0.1', 'smtp_port' => $port, 'smtp_secure' => 'none', 'smtp_user' => 'user', 'smtp_pass' => 'secret']);
[$admin, $m1, $m2, $cat] = fresh();
$ok = Mailer::send($m1, 'member@example.org', 'Test subject', "Hello there\n.leading dot line", 'index.php?route=loans/index');
proc_close($srv);
$captured = is_file($out) ? file_get_contents($out) : '';
check('SMTP delivery succeeds (EHLO, AUTH PLAIN, MAIL, RCPT, DATA)', $ok === true && strpos($captured, 'RCPT TO:<member@example.org>') !== false && strpos($captured, 'MAIL FROM:<lib@example.org>') !== false);
check('SMTP message contains both parts and dot-stuffing works', strpos($captured, 'text/html') !== false && strpos($captured, 'leading dot line') !== false);
check('outbox status is "sent"', Database::scalar("SELECT status FROM email_outbox WHERE to_email = 'member@example.org'") === 'sent');
config_override(['smtp_port' => 1]);          // nothing listens there
check('SMTP failure is reported, not thrown', Mailer::send($m1, 'member@example.org', 'x', 'y') === false);
check('failed mail is recorded with status "failed"', Database::scalar("SELECT status FROM email_outbox ORDER BY id DESC LIMIT 1") === 'failed');
config_override(['mail_driver' => 'log']);
check('log driver never opens a connection', Mailer::send($m1, 'member@example.org', 'x', 'y') === true);
@unlink($out);

// ----------------------------------------------------------------------------------------------
section('Payment gateways (Stripe / PayHere)');
config_override(['stripe_secret_key' => 'sk_test_x', 'stripe_webhook_secret' => 'whsec_test', 'stripe_currency' => 'lkr', 'base_url' => 'http://localhost']);
$payload = '{"id":"evt_1","type":"checkout.session.completed"}';
$ts = 1700000000;
$sig = hash_hmac('sha256', "$ts.$payload", 'whsec_test');
check('Stripe signature: valid', StripeGateway::verifySignature($payload, "t=$ts,v1=$sig", 'whsec_test', 300, $ts + 10));
check('Stripe signature: tampered payload', !StripeGateway::verifySignature($payload . ' ', "t=$ts,v1=$sig", 'whsec_test', 300, $ts));
check('Stripe signature: wrong secret', !StripeGateway::verifySignature($payload, "t=$ts,v1=$sig", 'whsec_other', 300, $ts));
check('Stripe signature: replay outside tolerance', !StripeGateway::verifySignature($payload, "t=$ts,v1=$sig", 'whsec_test', 300, $ts + 1000));
check('Stripe signature: missing header', !StripeGateway::verifySignature($payload, '', 'whsec_test') && !StripeGateway::verifySignature($payload, "t=$ts,v1=$sig", ''));
check('Stripe signature: second v1 value (key rotation) accepted', StripeGateway::verifySignature($payload, "t=$ts,v1=bad,v1=$sig", 'whsec_test', 300, $ts));
check('Stripe minor units', StripeGateway::minorUnits(160.5, 'lkr') === 16050 && StripeGateway::minorUnits(500, 'jpy') === 500);
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat, '9780000000001', 'Late Book');
Loan::borrow($m1, $b, $ago(24));
$lid = (int) Loan::openForBook($b)['id'];
Loan::returnBook($lid);                                           // fine Rs. 100
$captured = null;
Http::$fake = function ($method, $url, $headers, $body) use (&$captured) {
    $captured = [$method, $url, $headers, $body];
    return [200, json_encode(['id' => 'cs_test_123', 'url' => 'https://checkout.stripe.com/c/pay/cs_test_123'])];
};
[$ok, $url, $sid] = StripeGateway::createCheckout(Loan::find($lid), 60.0, 'http://localhost/r', 'http://localhost/c');
parse_str($captured[3], $q);
check('Stripe checkout request is correct', $ok && $sid === 'cs_test_123' && $captured[0] === 'POST' && strpos($captured[1], '/v1/checkout/sessions') !== false
    && (int) $q['line_items'][0]['price_data']['unit_amount'] === 6000 && $q['line_items'][0]['price_data']['currency'] === 'lkr'
    && in_array('Authorization: Bearer sk_test_x', $captured[2], true) && strpos($q['success_url'], '{CHECKOUT_SESSION_ID}') !== false);
Http::$fake = fn() => [400, json_encode(['error' => ['message' => 'Invalid API Key']])];
[$ok, $msg] = StripeGateway::createCheckout(Loan::find($lid), 60.0, 'http://l/r', 'http://l/c');
check('Stripe error message is surfaced', !$ok && $msg === 'Invalid API Key');
Http::$fake = null;
PaymentIntent::create($lid, $m1, 'stripe', 'cs_test_123', 60.0);
check('mismatching amount is refused and audited', PaymentIntent::complete('cs_test_123', 10.0)[0] === false && Audit::search('payment.amount_mismatch')[1] === 1);
[$ok, , $pid] = PaymentIntent::complete('cs_test_123', 60.0);
check('verified payment is booked as a partial payment', $ok && Payment::find($pid)['method'] === 'stripe' && Loan::balance(Loan::find($lid)) === 40.0);
[$ok2, , $pid2] = PaymentIntent::complete('cs_test_123', 60.0);
check('completing twice (return page + webhook) books it only once', $ok2 && $pid2 === $pid && (int) Database::scalar('SELECT COUNT(*) FROM payments') === 1);
check('unknown reference is refused', PaymentIntent::complete('cs_nope', 1.0)[0] === false);
// PayHere
config_override(['payhere_merchant_id' => '121XXXX', 'payhere_merchant_secret' => 'secretkey', 'payhere_sandbox' => true]);
$expected = strtoupper(md5('121XXXX' . 'LOAN1-ABC' . '60.00' . 'LKR' . strtoupper(md5('secretkey'))));
check('PayHere checkout hash matches the documented formula', PayHereGateway::checkoutHash('LOAN1-ABC', 60.0) === $expected);
check('PayHere sandbox / live URLs', strpos(PayHereGateway::checkoutUrl(), 'sandbox.payhere.lk') !== false);
$fields = PayHereGateway::checkoutFields(Loan::find($lid), 'LOAN1-ABC', 60.0, 'http://r', 'http://c', 'http://n');
check('PayHere form fields are complete', $fields['amount'] === '60.00' && $fields['hash'] === $expected && $fields['currency'] === 'LKR' && !empty($fields['notify_url']));
$notify = ['merchant_id' => '121XXXX', 'order_id' => 'LOAN1-ABC', 'payhere_amount' => '60.00', 'payhere_currency' => 'LKR', 'status_code' => '2'];
$notify['md5sig'] = strtoupper(md5('121XXXX' . 'LOAN1-ABC' . '60.00' . 'LKR' . '2' . strtoupper(md5('secretkey'))));
check('PayHere notification: valid signature', PayHereGateway::verifyNotify($notify) === [true, 'LOAN1-ABC', 60.0]);
check('PayHere notification: forged signature', PayHereGateway::verifyNotify(['md5sig' => 'X'] + $notify)[0] === false);
check('PayHere notification: failed payment (status -2)', PayHereGateway::verifyNotify(['status_code' => '-2'] + $notify)[0] === false);
check('PayHere notification: other merchant', PayHereGateway::verifyNotify(['merchant_id' => '999'] + $notify)[0] === false);
check('PayHere notification: missing fields', PayHereGateway::verifyNotify(['order_id' => 'x'])[0] === false);

// ----------------------------------------------------------------------------------------------
section('Cache, pagination, i18n, OpenAPI');
Cache::clear();
$calls = 0;
$compute = function () use (&$calls) { $calls++; return ['n' => $calls]; };
Cache::remember('k', $compute); Cache::remember('k', $compute);
check('cache computes once', $calls === 1 && Cache::remember('k', $compute)['n'] === 1);
Cache::bump();
check('bump invalidates every key', Cache::remember('k', $compute)['n'] === 2);
Audit::log('book.update', 'book', 1, 'x');
check('audited writes invalidate the cache', Cache::remember('k', $compute)['n'] === 3);
Audit::log('auth.login', 'user', 1, 'x');
check('logins do not invalidate the cache', Cache::remember('k', $compute)['n'] === 3);
config_override(['cache_enabled' => false]);
Cache::remember('k', $compute); Cache::remember('k', $compute);
check('cache can be switched off', $calls === 5);
config_override(['cache_enabled' => true]);
[$slice, $page, $pages, $total] = paginate(range(1, 40), 3, 15);
check('paginate slices pages', $slice === range(31, 40) && $pages === 3 && $total === 40);
[$slice, $page] = paginate(range(1, 5), 99, 15);
check('paginate clamps out-of-range pages', $page === 1 && count($slice) === 5);
check('pager hides for one page, shows ellipsis for many', pager('x/y', 1, 1) === '' && strpos(pager('x/y', 10, 30), '&hellip;') !== false);
foreach (['si', 'ta'] as $loc) {
    check("translation $loc has every English key", I18n::missing($loc) === []);
}
I18n::set('si');
check('Sinhala translation is used', __('nav.books') === 'පොත්');
check('placeholders are replaced', strpos(__('dash.hello', ['name' => 'Ishan']), 'Ishan') !== false);
I18n::set('ta');
check('Tamil translation is used', __('nav.books') === 'புத்தகங்கள்');
I18n::set('en');
check('unknown keys fall back to the key', __('no.such.key') === 'no.such.key');
$spec = OpenApi::spec();
$methods = array_map(fn($m) => $m->name, array_filter((new ReflectionClass('ApiController'))->getMethods(ReflectionMethod::IS_PUBLIC), fn($m) => $m->class === 'ApiController'));
$missing = [];
foreach (OpenApi::operations() as [$http, $route]) {
    if (!in_array(explode('/', $route)[1], $methods, true)) { $missing[] = $route; }
}
check('every documented operation exists in ApiController', $missing === []);
check('OpenAPI document is valid JSON with security schemes', json_decode(json_encode($spec), true)['components']['securitySchemes']['bearerAuth']['scheme'] === 'bearer');
$api = ['login', 'logout', 'me', 'books', 'book', 'isbn', 'myLoans', 'borrow', 'renew', 'returnBook', 'reserve', 'notifications', 'markRead', 'stats', 'analytics'];
$documented = array_map(fn($o) => explode('/', $o[1])[1], OpenApi::operations());
check('every data endpoint of ApiController is documented', array_diff($api, $documented) === []);

echo "\nSecurity hardening\n";
check('CSP nonce is stable within a request and url-safe', csp_nonce() === csp_nonce() && preg_match('/^[A-Za-z0-9_-]{20,}$/', csp_nonce()) === 1);
check('post_button uses data-confirm, not an inline handler', strpos(post_button('x', 'Delete', 'btn', 'Sure?'), 'onsubmit') === false && strpos(post_button('x', 'Delete', 'btn', 'Sure?'), 'data-confirm="Sure?"') !== false);
check('passwords under 8 characters are rejected', User::validate('Test Person', 'short@t.lk', 'abc1234', true) !== [] && User::validate('Test Person', 'ok@t.lk', 'abc12345', true) === []);

echo "\nGoogle sign-in\n";
check('Google sign-in is off without keys', GoogleAuth::enabled() === false);
config_override(['google_client_id' => 'cid', 'google_client_secret' => 'sec', 'base_url' => 'http://localhost/LibraryPro']);
check('Google sign-in turns on when both keys are set', GoogleAuth::enabled() === true);
$gurl = GoogleAuth::authorizeUrl('abc123');
check('authorize URL carries client id, state and the callback', strpos($gurl, 'client_id=cid') !== false && strpos($gurl, 'state=abc123') !== false && strpos($gurl, urlencode('http://localhost/LibraryPro/index.php?route=auth/googleCallback')) !== false);
Http::$fake = function ($m, $u, $h, $b) {
    if (strpos($u, 'oauth2.googleapis.com/token') !== false) { return [200, json_encode(['access_token' => 'tok'])]; }
    return [200, json_encode(['email' => 'Reader@Example.com', 'email_verified' => true, 'name' => 'Reader One'])];
};
check('a verified Google profile is returned with a lower-cased email', GoogleAuth::profileFromCode('code') === ['email' => 'reader@example.com', 'name' => 'Reader One']);
Http::$fake = function ($m, $u, $h, $b) {
    if (strpos($u, 'oauth2.googleapis.com/token') !== false) { return [200, json_encode(['access_token' => 'tok'])]; }
    return [200, json_encode(['email' => 'x@example.com', 'email_verified' => false])];
};
check('an unverified Google email is refused', GoogleAuth::profileFromCode('code') === null);
Http::$fake = fn() => [400, '{"error":"invalid_grant"}'];
check('a failed code exchange is refused', GoogleAuth::profileFromCode('bad') === null);
Http::$fake = null;
config_override(['google_client_id' => '', 'google_client_secret' => '']);

// ----------------------------------------------------------------------------------------------
section('Book covers');
define('TESTING_UPLOADS', true);
$tmpPng = sys_get_temp_dir() . '/cover_' . getmypid() . '.png';
$im = imagecreatetruecolor(1200, 1600); imagefill($im, 0, 0, imagecolorallocate($im, 40, 80, 160)); imagepng($im, $tmpPng);
[$f1, $e1] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPng, 'size' => filesize($tmpPng)]);
check('a PNG upload is stored as a re-encoded JPEG', $f1 !== null && $e1 === null && preg_match('/^[a-f0-9]{16}\.jpg$/', $f1) === 1);
$saved = BookCover::dir() . '/' . $f1;
check('stored cover is at most 600px wide and really a JPEG', is_file($saved) && getimagesize($saved)[0] === 600 && getimagesize($saved)['mime'] === 'image/jpeg');
check('no upload is not an error', BookCover::store(['error' => UPLOAD_ERR_NO_FILE]) === [null, null] && BookCover::store(null) === [null, null]);
$tmpPhp = sys_get_temp_dir() . '/cover_' . getmypid() . '.png.php'; file_put_contents($tmpPhp, '<?php echo "pwned";');
[$f2, $e2] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPhp, 'size' => filesize($tmpPhp)]);
check('a non-image disguised as a cover is refused', $f2 === null && $e2 !== null);
[$f3, $e3] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPng, 'size' => BookCover::MAX_BYTES + 1]);
check('an oversized upload is refused', $f3 === null && $e3 !== null);
$catC = (int) Database::insert("INSERT INTO categories (name) VALUES ('CoverCat')");
$bk = mkbook($catC, '9780000000777', 'Cover Book');
Book::setCover($bk, $f1);
check('cover is attached and has a URL', Book::find($bk)['cover_image'] === $f1 && BookCover::url($f1) !== null);
[$f4] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPng, 'size' => filesize($tmpPng)]);
Book::setCover($bk, $f4);
check('replacing a cover deletes the previous file', !is_file($saved) && is_file(BookCover::dir() . '/' . $f4));
check('URL helper refuses path tricks', BookCover::url('../../index.php') === null && BookCover::url('x.php') === null);
check('cover URL points into uploads/covers', strpos((string) BookCover::url($f4), 'public/uploads/covers/') === 0);
Book::delete($bk);
check('deleting a book removes its cover file', !is_file(BookCover::dir() . '/' . $f4));
BookCover::$noGd = true;
[$f5, $e5] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPng, 'size' => filesize($tmpPng)]);
check('without GD a verified image is still stored (extension from detected type)', $f5 !== null && $e5 === null && substr($f5, -4) === '.png' && BookCover::url($f5) !== null);
[$f6, $e6] = BookCover::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpPhp, 'size' => filesize($tmpPhp)]);
check('without GD a fake image is still refused', $f6 === null && $e6 !== null);
BookCover::$noGd = false;
BookCover::delete($f5);
@unlink($tmpPng); @unlink($tmpPhp);

// ----------------------------------------------------------------------------------------------
section('Profile photos');
$tmpWide = sys_get_temp_dir() . '/avatar_' . getmypid() . '.png';
$im = imagecreatetruecolor(800, 400); imagefill($im, 0, 0, imagecolorallocate($im, 200, 60, 60)); imagepng($im, $tmpWide);
[$a1, $ae1] = Avatar::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpWide, 'size' => filesize($tmpWide)]);
check('a wide picture becomes a 256px square JPEG avatar', $a1 !== null && $ae1 === null && getimagesize(Avatar::dir() . '/' . $a1)[0] === 256 && getimagesize(Avatar::dir() . '/' . $a1)[1] === 256);
check('avatars live in uploads/avatars, covers stay separate', strpos((string) Avatar::url($a1), 'uploads/avatars/') !== false && Avatar::url('../x.jpg') === null && BookCover::url($a1) === null);
[$u] = User::create('Photo Person', 'photo@t.lk', 'secret123', 'member');
User::setAvatar((int) $u, $a1);
check('avatar is saved on the account', User::find((int) $u)['avatar'] === $a1);
[$a2] = Avatar::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpWide, 'size' => filesize($tmpWide)]);
User::setAvatar((int) $u, $a2);
check('replacing a photo removes the old file', !is_file(Avatar::dir() . '/' . $a1) && is_file(Avatar::dir() . '/' . $a2));
User::setAvatar((int) $u, null);
check('removing the photo clears the column and the file', User::find((int) $u)['avatar'] === null && !is_file(Avatar::dir() . '/' . $a2));
$tmpTxt = sys_get_temp_dir() . '/avatar_' . getmypid() . '.txt'; file_put_contents($tmpTxt, 'not a picture');
[$a3, $ae3] = Avatar::store(['error' => UPLOAD_ERR_OK, 'tmp_name' => $tmpTxt, 'size' => filesize($tmpTxt)]);
check('a non-picture is refused with a "photo" message', $a3 === null && strpos((string) $ae3, 'photo') !== false);
@unlink($tmpTxt);
@unlink($tmpWide);
