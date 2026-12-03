<?php $title = 'Scan desk'; ?>
<div class="page-head"><div><h1>Scan desk</h1>
  <div class="muted">Scan the member card and the book barcode (a USB scanner types the code and presses Enter), or type them in.</div></div>
  <div><a class="btn ghost" href="<?= e(url('books/labels')) ?>" target="_blank" rel="noopener"><?= icon('printer') ?>Print book labels</a></div></div>
<div class="grid cols-2">
  <form class="card stack" method="post" action="<?= e(url('desk/issue')) ?>" data-ajax data-focus="member_code">
    <?= csrf_field() ?><h2>Issue a book</h2>
    <label for="issue_member">Member card</label>
    <input id="issue_member" name="member_code" type="text" placeholder="LM000002" autocomplete="off" required autofocus>
    <label for="issue_book">Book barcode (ISBN)</label>
    <input id="issue_book" name="book_code" type="text" placeholder="9780132350884" autocomplete="off" required>
    <p><button class="btn" type="submit">Issue</button></p>
  </form>
  <form class="card stack" method="post" action="<?= e(url('desk/receive')) ?>" data-ajax data-focus="book_code">
    <?= csrf_field() ?><h2>Receive a return</h2>
    <label for="ret_book">Book barcode (ISBN)</label>
    <input id="ret_book" name="book_code" type="text" placeholder="9780132350884" autocomplete="off" required>
    <label for="ret_member">Member card <span class="muted small">(optional - needed only if several members hold the same title)</span></label>
    <input id="ret_member" name="member_code" type="text" placeholder="LM000002" autocomplete="off">
    <p><button class="btn accent" type="submit">Return</button></p>
  </form>
</div>
<section class="panel"><header><h2>Latest transactions</h2></header>
  <table><thead><tr><th>Book</th><th>Member</th><th>Borrowed</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($recent as $l): ?>
    <tr><td><?= e($l['title']) ?></td><td><?= e($l['full_name']) ?> <span class="muted small"><?= e(member_code((int) $l['user_id'])) ?></span></td>
      <td><?= e(pretty_date($l['borrowed_at'])) ?></td><td><?= status_badge($l['status']) ?></td></tr>
  <?php endforeach; ?>
  </tbody></table>
</section>
