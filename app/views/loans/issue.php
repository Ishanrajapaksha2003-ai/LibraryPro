<?php $title = 'Issue a book'; ?>
<div class="page-head"><h1>Issue a book</h1></div>
<div class="card" style="max-width:640px">
  <form method="post" action="<?= e(url('loans/borrow')) ?>" class="stack">
    <?= csrf_field() ?>
    <label for="user_id">Member</label>
    <select id="user_id" name="user_id" required>
      <option value="">- Select a member -</option>
      <?php foreach ($members as $m): ?><option value="<?= e($m['id']) ?>"><?= e($m['full_name']) ?> (<?= e($m['email']) ?>)</option><?php endforeach; ?>
    </select>
    <label for="book_id">Book (available copies only)</label>
    <select id="book_id" name="book_id" required>
      <option value="">- Select a book -</option>
      <?php foreach ($books as $b): ?><option value="<?= e($b['id']) ?>" <?= $selectedBook == $b['id'] ? 'selected' : '' ?>><?= e($b['title']) ?> - <?= e($b['author']) ?> (<?= e($b['available_copies']) ?> left)</option><?php endforeach; ?>
    </select>
    <p class="small muted">Rules applied: max <?= e(config('max_active_loans')) ?> books per member, <?= e(config('loan_days')) ?>-day loan, no borrowing with unpaid fines.</p>
    <p><button class="btn" type="submit">Issue book</button> <a class="btn ghost" href="<?= e(url('loans/index')) ?>">Cancel</a></p>
  </form>
</div>
