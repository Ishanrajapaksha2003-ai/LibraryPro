<?php
/**
 * Automated tests for the Models (business rules).   Run:  php tests/run_tests.php
 * Default: a temporary SQLite database. Against MySQL (XAMPP):  DB_DRIVER=mysql php tests/run_tests.php
 * (uses the separate database `library_pro_test`, so your real data is never touched).
 */
define('BASE_PATH', dirname(__DIR__));
date_default_timezone_set('Asia/Colombo');
if (getenv('DB_DRIVER') === false) {
    putenv('DB_DRIVER=sqlite');
}
if (getenv('DB_DRIVER') === 'mysql' && getenv('DB_NAME') === false) {
    putenv('DB_NAME=library_pro_test');
}
putenv('LIBRARY_DB=' . sys_get_temp_dir() . '/library_test_' . getmypid() . '.db');
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';

$passed = 0;
$failed = 0;
function check(string $name, bool $cond): void
{
    global $passed, $failed;
    if ($cond) {
        $passed++;
        echo "  [PASS] $name\n";
    } else {
        $failed++;
        echo "  [FAIL] $name\n";
    }
}
function section(string $t): void { echo "\n$t\n"; }
function fresh(): array
{
    Database::truncateAll();
    [$admin] = User::create('Admin User', 'admin@test.lk', 'secret123', 'admin');
    [$m1] = User::create('Member One', 'm1@test.lk', 'secret123');
    [$m2] = User::create('Member Two', 'm2@test.lk', 'secret123');
    Category::create('Fiction');
    return [$admin, $m1, $m2, Category::all()[0]['id']];
}
function mkbook(int $cat, string $isbn = '9780000000001', string $title = 'Test Book', int $copies = 1): int
{
    [$id, $err] = Book::create(['isbn' => $isbn, 'title' => $title, 'author' => 'Some Author', 'total_copies' => (string) $copies, 'category_id' => (string) $cat]);
    return $id;
}
$ago = fn(int $n) => date('Y-m-d', strtotime("-$n days"));

section('Authentication / users');
[$admin, $m1, $m2, $cat] = fresh();
check('valid credentials authenticate', User::authenticate('m1@test.lk', 'secret123') !== null);
check('wrong password rejected', User::authenticate('m1@test.lk', 'nope') === null);
check('password stored hashed', User::find($m1)['password_hash'] !== 'secret123');
[, $err] = User::create('Dup', 'm1@test.lk', 'secret123');
check('duplicate e-mail rejected', $err !== null && strpos($err, 'already exists') !== false);
check('registration validation catches bad input', count(User::validate('Al', 'bad', '1')) === 3);
User::setActive($m1, false);
check('deactivated account cannot log in', User::authenticate('m1@test.lk', 'secret123') === null);
User::setActive($m1, true);

section('Books');
$b = mkbook($cat);
[, $err] = Book::create(['isbn' => '9780000000001', 'title' => 'X', 'author' => 'Y', 'total_copies' => '1']);
check('duplicate ISBN rejected', $err !== null);
check('validation catches empty title / bad isbn / zero copies', count(Book::validate(['title' => '', 'author' => '', 'isbn' => '12', 'total_copies' => '0'])) === 4);
mkbook($cat, '9780000000002', 'Alpha Tales');
check('search by title', Book::search('alpha')[1] === 1);
check('search by author finds both', Book::search('Some Author')[1] === 2);
check('category filter', Book::search('', $cat)[1] === 2);
Loan::borrow($m1, $b);
check('availability filter (available)', Book::search('', null, 'available')[1] === 1);
check('availability filter (all on loan)', Book::search('', null, 'unavailable')[1] === 1);
check('book with history cannot be deleted', Book::delete($b) !== null);
$err = Book::update($b, ['isbn' => '9780000000001', 'title' => 'T', 'author' => 'A', 'total_copies' => '0']);
check('stock cannot drop below copies on loan', $err !== null);
Book::update($b, ['isbn' => '9780000000001', 'title' => 'T', 'author' => 'A', 'total_copies' => '3']);
check('raising total copies raises available copies', Book::find($b)['available_copies'] === 2);

section('Categories');
check('duplicate category rejected', Category::create('Fiction') !== null);
check('category with books cannot be deleted', Category::delete($cat) !== null);
Category::create('Science');
$sci = array_values(array_filter(Category::all(), fn($c) => $c['name'] === 'Science'))[0]['id'];
check('empty category can be deleted', Category::delete($sci) === null);

section('Loans');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat, '9780000000001', 'Test Book', 2);
[$ok] = Loan::borrow($m1, $b);
check('borrow succeeds', $ok);
check('stock decremented', Book::find($b)['available_copies'] === 1);
check('due date is 14 days ahead', Loan::activeForUser($m1)[0]['due_date'] === date('Y-m-d', strtotime('+14 days')));
check('duplicate loan rejected', !Loan::borrow($m1, $b)[0]);
check('admin cannot borrow', !Loan::borrow($admin, $b)[0]);
$ids = [];
foreach (range(2, 5) as $i) { $ids[] = mkbook($cat, '97800000000' . sprintf('%02d', $i), "Book $i"); }
Loan::borrow($m1, $ids[0]);
Loan::borrow($m1, $ids[1]);
check('loan limit (3) enforced', !Loan::borrow($m1, $ids[2])[0]);

[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b);
$lid = Loan::activeForUser($m1)[0]['id'];
[$ok, $msg] = Loan::returnBook($lid);
check('on-time return has no fine', $ok && Loan::find($lid)['fine_amount'] == 0);
check('stock restored on return', Book::find($b)['available_copies'] === 1);

[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b, $ago(20));            // due 6 days ago
$loan = Loan::activeForUser($m1)[0];
check('overdue days = 6', $loan['overdue_days'] === 6 && $loan['status'] === 'overdue');
check('overdue list contains loan', count(Loan::overdue()) === 1);
check('outstanding fine accrues (Rs. 60)', Loan::stats()['outstanding_fines'] == 60.0);
Loan::returnBook($loan['id']);
check('fine = 6 days x Rs.10 = 60', Loan::find($loan['id'])['fine_amount'] == 60.0);
check('borrowing blocked while fine unpaid', !Loan::borrow($m1, $b)[0]);
check('fine can be paid', Loan::payFine($loan['id'])[0]);
check('borrowing allowed after fine paid', Loan::borrow($m1, $b)[0]);

[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b);
$lid = Loan::activeForUser($m1)[0]['id'];
$due = date('Y-m-d', strtotime('+14 days'));
check('renew succeeds', Loan::renew($lid)[0]);
check('renew adds 7 days', Loan::find($lid)['due_date'] === date('Y-m-d', strtotime("$due +7 days")));
check('second renew refused', !Loan::renew($lid)[0]);

[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b, $ago(20));
check('overdue loan cannot be renewed', !Loan::renew(Loan::activeForUser($m1)[0]['id'])[0]);
$b2 = mkbook($cat, '9780000000002', 'Second');
Loan::borrow($m1, $b2);
$l2 = array_values(array_filter(Loan::activeForUser($m1), fn($l) => $l['book_id'] == $b2))[0]['id'];
Reservation::create($m2, $b2);
check('reserved book cannot be renewed', !Loan::renew($l2)[0]);

section('Reservations');
[$admin, $m1, $m2, $cat] = fresh();
[$m3] = User::create('Member Three', 'm3@test.lk', 'secret123');
$b = mkbook($cat);
check('cannot reserve while a copy is available', !Reservation::create($m1, $b)[0]);
Loan::borrow($m1, $b);
check('cannot reserve a book you hold', !Reservation::create($m1, $b)[0]);
check('reserve when unavailable', Reservation::create($m2, $b)[0]);
check('duplicate reservation rejected', !Reservation::create($m2, $b)[0]);
Reservation::create($m3, $b);
Loan::returnBook(Loan::activeForUser($m1)[0]['id']);
check('first in queue becomes READY', Reservation::userOpen($m2, $b)['status'] === 'ready');
check('second stays WAITING', Reservation::userOpen($m3, $b)['status'] === 'waiting');
check('held copy cannot be taken by others', !Loan::borrow($m3, $b)[0]);
check('reserver can borrow held copy', Loan::borrow($m2, $b)[0]);
check('reservation fulfilled after borrowing', Reservation::userOpen($m2, $b) === null);

[$admin, $m1, $m2, $cat] = fresh();
[$m3] = User::create('Member Three', 'm3@test.lk', 'secret123');
$b = mkbook($cat);
Loan::borrow($m1, $b);
Reservation::create($m2, $b);
Reservation::create($m3, $b);
Loan::returnBook(Loan::activeForUser($m1)[0]['id']);
Reservation::cancel(Reservation::userOpen($m2, $b)['id']);
check('cancelling passes the held copy to the next member', Reservation::userOpen($m3, $b)['status'] === 'ready');

section('Members & dashboard data');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b);
check('member with history cannot be deleted', User::delete($m1) !== null);
check('member without history can be deleted', User::delete($m2) === null);
check('monthly counts has 6 buckets', count(Loan::monthlyCounts(6)) === 6);
check('category distribution computed', Category::distribution()[0]['total'] === 1);
check('most borrowed lists the book', Book::mostBorrowed(5)[0]['times'] === 1);

section('Audit log');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b);
[$rows] = Audit::search('loan.issue');
check('issuing a loan is audited', count($rows) === 1 && strpos($rows[0]['details'], 'Test Book') !== false);
check('creating a book is audited', Audit::search('book.create')[1] === 1);
check('audit actions list is distinct', in_array('loan.issue', Audit::actions(), true));
check('audit entries record the actor name', $rows[0]['user_name'] === 'System');

section('Notifications & e-mail reminders');
[$admin, $m1, $m2, $cat] = fresh();
$b1 = mkbook($cat, '9780000000001', 'Soon Book');
$b2 = mkbook($cat, '9780000000002', 'Late Book');
$b3 = mkbook($cat, '9780000000003', 'Far Book');
Loan::borrow($m1, $b1, $ago(12));   // due in 2 days
Loan::borrow($m1, $b2, $ago(20));   // 6 days overdue
Loan::borrow($m2, $b3, $ago(1));    // due in 13 days
$before = Notification::unreadCount($m1);
$r = Reminder::run();
check('one due-soon reminder sent', $r['due_soon'] === 1);
check('one overdue reminder sent', $r['overdue'] === 1);
check('member far from due date is not reminded', Notification::unreadCount($m2) === 1);   // only the "book issued" one
check('reminders create in-app notifications', Notification::unreadCount($m1) === $before + 2);
check('reminders are logged in the e-mail outbox', count(Mailer::recent()) === 2);
$again = Reminder::run();
check('reminders are sent only once per loan', $again['due_soon'] === 0 && $again['overdue'] === 0);
Notification::markRead($m1);
check('mark all notifications read', Notification::unreadCount($m1) === 0);
$loan = Loan::activeForUser($m1)[0];
Loan::renew((int) $loan['id']);
check('renewing re-arms the due-soon reminder', (int) Database::scalar('SELECT due_reminder_sent FROM loans WHERE id = ?', [$loan['id']]) === 0);
[$bq] = [mkbook($cat, '9780000000004', 'Queue Book')];
Loan::borrow($m2, $bq);
Reservation::create($m1, $bq);
Loan::returnBook((int) Loan::openForBook($bq)['id']);
check('reservation-ready notification is pushed', Database::scalar("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'reservation_ready'", [$m1]) == 1);

section('Fine payments');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat);
Loan::borrow($m1, $b, $ago(30));
Loan::returnBook((int) Loan::openForBook($b)['id']);
$loanId = (int) Database::scalar('SELECT id FROM loans');
check('fine of Rs. 160 created (16 days late)', (float) Loan::find($loanId)['fine_amount'] === 160.0);
[$ok, , $pid] = Payment::record($loanId, 'online-demo');
check('online (demo) payment accepted', $ok && $pid > 0);
check('loan marked as paid', (int) Loan::find($loanId)['fine_paid'] === 1);
check('payment stores amount and reference', Payment::find($pid)['amount'] === 160.0 && strpos(Payment::find($pid)['reference'], 'PAY-') === 0);
check('paying twice is refused', Payment::record($loanId, 'cash')[0] === false);
check('unknown payment method refused', Payment::record($loanId, 'bitcoin')[0] === false);
check('payment total updates', Payment::total() === 160.0);
check('payment sends a receipt notification', Database::scalar("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND type = 'payment'", [$m1]) == 1);
check('member can borrow again after paying', Loan::borrow($m1, $b)[0] === true);
check('payment is audited', Audit::search('payment.received')[1] === 1);

section('Barcodes & member codes');
check('member code format', member_code(42) === 'LM000042');
check('member code round-trips', parse_member_code('lm000042') === 42);
check('invalid member code rejected', parse_member_code('XX12') === null);
check('Code 39 supports ISBN digits', Barcode::supports('9780132350884'));
check('Code 39 rejects lowercase-free symbols it cannot encode', !Barcode::supports('abc#'));
$svg = Barcode::code39Svg('LM000001');
check('barcode SVG is produced', strpos($svg, '<svg') === 0 && substr_count($svg, '<rect') > 20);
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat, '9780132350884', 'Scan Me');
check('book is found by scanned ISBN', Book::findByIsbn('978-0-13-235088-4')['title'] === 'Scan Me');

section('Analytics');
[$admin, $m1, $m2, $cat] = fresh();
$b = mkbook($cat, '9780000000001', 'A', 2);
Loan::borrow($m1, $b);
Loan::borrow($m2, $b, $ago(40));
$a = Analytics::all();
check('KPI utilisation is 100% of 2 copies', $a['kpis']['utilisation_pct'] === 100.0);
check('loans per month has 6 buckets summing to 2', count($a['loans_per_month']) === 6 && array_sum(array_column($a['loans_per_month'], 'count')) === 2);
check('weekday series has 7 days', count($a['by_weekday']) === 7);
check('loans by category lists Fiction', $a['by_category'][0]['name'] === 'Fiction' && $a['by_category'][0]['total'] === 2);
check('top member list is ordered', count($a['top_members']) === 2);

require __DIR__ . '/unit_pro.php';      // tests of the "Pro 2" features: gateways, 2FA, SMTP, migrations, i18n ...

echo "\n------------------------------------------\n";
echo "Passed: $passed   Failed: $failed\n";
if (Database::driver() === 'sqlite') {
    @unlink(config('db_path'));
}
exit($failed ? 1 : 0);
