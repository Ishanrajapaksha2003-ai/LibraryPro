<?php
/**
 * First-run setup wizard. Creates the database (automatic) and either loads demo data or
 * creates an empty system with your own administrator account. Locks itself once users exist.
 */
declare(strict_types=1);
define('BASE_PATH', __DIR__);
date_default_timezone_set('Asia/Colombo');
session_name('library_session');
session_start();
require BASE_PATH . '/app/core/helpers.php';
require BASE_PATH . '/app/core/autoload.php';
require BASE_PATH . '/database/Seeder.php';

$error = null;
$done = null;
try {
    $empty = Seeder::isEmpty();
} catch (RuntimeException $ex) {
    $dbError = $ex->getMessage();
    http_response_code(503);
    require BASE_PATH . '/app/views/db_error.php';
    exit;
}
if (!$empty) {
    header('Location: index.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($_SESSION['_csrf'] ?? '', (string) ($_POST['_csrf'] ?? ''))) {
        $error = 'Security token expired - reload the page.';
    } elseif (($_POST['mode'] ?? '') === 'demo') {
        Seeder::demo();
        $done = 'demo';
    } else {
        $name = trim((string) ($_POST['full_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $pass = (string) ($_POST['password'] ?? '');
        $errors = User::validate($name, $email, $pass);
        if ($errors) {
            $error = implode(' ', $errors);
        } else {
            [, $err] = Seeder::adminOnly($name, $email, $pass);
            $error = $err;
            $done = $err ? null : 'admin';
        }
    }
}
?>
<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Setup · Library Management System</title><link rel="stylesheet" href="public/css/style.css"></head>
<body><div class="auth-wrap"><div class="card" style="max-width:560px;width:100%">
<div class="brand" style="color:var(--brand-dark)"><span class="mark">&#128218;</span> Library setup</div>
<?php if ($done): ?>
  <div class="flash success">Installation complete<?= $done === 'demo' ? ' - demo data loaded.' : '.' ?></div>
  <?php if ($done === 'demo'): ?><p>Admin: <code>admin@library.lk</code> / <code>Admin@123</code><br>Librarian: <code>librarian@library.lk</code> / <code>Librarian@123</code><br>Member: <code>nimal@example.com</code> / <code>Member@123</code></p><?php endif; ?>
  <p><a class="btn" href="index.php">Open the application</a></p>
<?php else: ?>
  <p>Database <code><?= e(config('db_name')) ?></code> is connected and its tables were created. Choose how to start:</p>
  <?php if ($error): ?><div class="flash danger"><?= e($error) ?></div><?php endif; ?>
  <form method="post" class="stack" style="margin-bottom:18px"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="mode" value="demo">
    <h2>Option 1 - Demo data</h2><p class="muted">25 books, 8 members, loans, overdue items, fines and reservations - ideal for a demonstration.</p>
    <button class="btn accent" type="submit">Load demo data</button></form>
  <form method="post" class="stack"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="mode" value="admin">
    <h2>Option 2 - Empty library</h2>
    <label for="full_name">Administrator name</label><input id="full_name" name="full_name" type="text" required>
    <label for="email">E-mail</label><input id="email" name="email" type="email" required>
    <label for="password">Password (min 6)</label><input id="password" name="password" type="password" required>
    <p><button class="btn" type="submit">Create administrator</button></p></form>
<?php endif; ?>
</div></div></body></html>
