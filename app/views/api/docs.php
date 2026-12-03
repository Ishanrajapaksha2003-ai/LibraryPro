<?php $title = 'API docs';
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$base = $scheme . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME'] ?? '/index.php'), '/\\') . '/index.php';
$endpoints = [
  ['POST', 'api/login', 'none', '{"email","password"} - JSON body. Returns the user and a csrf_token.'],
  ['POST', 'api/logout', 'login', 'Ends the session.'],
  ['GET',  'api/me', 'login', 'Current user, member_code, csrf_token, unread notification count.'],
  ['GET',  'api/books', 'login', 'Search the catalogue: q, category, availability (available|unavailable), page, per_page (max 50).'],
  ['GET',  'api/book', 'login', 'One book: ?id=1'],
  ['GET',  'api/myLoans', 'login', 'Your loans (status filter: active|overdue|returned).'],
  ['POST', 'api/borrow', 'login', '{"book_id"} - members borrow for themselves; admins add "user_id".'],
  ['POST', 'api/renew', 'login', '{"id"} - renew a loan (once, not overdue, not reserved by others).'],
  ['POST', 'api/reserve', 'member', '{"book_id"} - join the waiting queue.'],
  ['POST', 'api/returnBook', 'admin', '{"id"} - return a loan; computes the fine.'],
  ['GET',  'api/notifications', 'login', 'Latest notifications + unread count.'],
  ['POST', 'api/markRead', 'login', '{"id"} or no id to mark all read.'],
  ['GET',  'api/stats', 'admin', 'KPI numbers.'],
  ['GET',  'api/analytics', 'admin', 'KPIs and chart series (monthly loans, fines, categories, weekdays, tops).'],
]; ?>
<div class="page-head"><div><h1>REST API</h1><div class="muted">JSON over HTTP. Same business rules as the web pages (they share the Model layer).</div></div></div>
<section class="panel"><header><h2>Authentication</h2></header>
  <p>Cookie session + CSRF. Log in with JSON, keep the cookie, and send the returned token in the <code>X-CSRF-Token</code> header on every POST.</p>
<pre class="code">curl -c jar -H "Content-Type: application/json" \
     -d '{"email":"admin@library.lk","password":"Admin@123"}' <?= e($base) ?>?route=api/login

curl -b jar "<?= e($base) ?>?route=api/books&amp;q=clean&amp;availability=available"

curl -b jar -H "X-CSRF-Token: TOKEN" -H "Content-Type: application/json" \
     -d '{"book_id":10,"user_id":2}' "<?= e($base) ?>?route=api/borrow"</pre>
  <p class="muted small">Every error has one shape: <code>{"ok": false, "error": {"code": "not_found", "message": "Book not found", "status": 404}}</code>. Business-rule failures use HTTP 422 with code <code>rule_violation</code>. Lists return <code>{"data": [...], "meta": {"page", "per_page", "total", "pages"}}</code>.</p></section>
<section class="panel"><header><h2>Endpoints</h2></header><table><thead><tr><th>Method</th><th>Route</th><th>Access</th><th>Description</th></tr></thead><tbody>
  <?php foreach ($endpoints as [$m, $r, $a, $d]): ?>
    <tr><td><span class="badge <?= $m === 'GET' ? 'info' : 'warn' ?>"><?= e($m) ?></span></td><td><code>?route=<?= e($r) ?></code></td><td><?= e($a) ?></td><td><?= e($d) ?></td></tr>
  <?php endforeach; ?></tbody></table></section>
