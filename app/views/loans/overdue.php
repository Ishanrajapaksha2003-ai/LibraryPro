<?php $title = 'Overdue & fines'; ?>
<div class="page-head"><div><h1>Overdue loans &amp; fines</h1>
  <div class="muted">Fine rate: Rs. <?= e(number_format(config('fine_per_day'), 0)) ?> per day after the due date</div></div></div>
<div class="figures">
  <div class="stat danger"><div class="n"><?= e($stats['overdue']) ?></div><div class="t">Overdue loans</div></div>
  <div class="stat warn"><div class="n"><?= e(money($stats['outstanding_fines'])) ?></div><div class="t">Outstanding fines</div></div>
  <div class="stat ok"><div class="n"><?= e(money($stats['collected_fines'])) ?></div><div class="t">Collected to date</div></div>
</div>
<section class="panel"><header><h2>Books overdue now</h2></header>
  <table><thead><tr><th>Book</th><th>Member</th><th>Due</th><th>Days late</th><th class="right">Fine so far</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($overdue as $l): ?>
    <tr><td><?= e($l['title']) ?></td><td><?= e($l['full_name']) ?><div class="small muted"><?= e($l['email']) ?></div></td>
      <td><?= e(pretty_date($l['due_date'])) ?></td><td><span class="badge danger"><?= e($l['overdue_days']) ?></span></td>
      <td class="right"><?= e(money($l['current_fine'])) ?></td>
      <td class="actions"><?= post_button(url('loans/returnBook', ['id' => $l['id']]), 'Return', 'btn small', '', '<input type="hidden" name="back" value="' . e(url('loans/overdue')) . '">') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$overdue): ?><tr><td colspan="6" class="empty">No overdue loans right now.</td></tr><?php endif; ?>
  </tbody></table>
</section>
<section class="panel"><header><h2>Unpaid fines on returned books</h2></header>
  <table><thead><tr><th>Book</th><th>Member</th><th>Returned</th><th class="right">Fine</th><th class="right">Balance</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($unpaid as $l): ?>
    <tr><td><?= e($l['title']) ?></td><td><?= e($l['full_name']) ?></td><td><?= e(pretty_date($l['returned_at'])) ?></td>
      <td class="right"><?= e(money($l['fine_amount'])) ?></td><td class="right"><strong><?= e(money($l['fine_balance'])) ?></strong></td>
      <td class="actions"><form method="post" action="<?= e(url('loans/payFine', ['id' => $l['id']])) ?>" class="inline" data-ajax><?= csrf_field() ?>
        <input class="mini" type="number" name="amount" step="0.01" min="0.01" max="<?= e(number_format($l['fine_balance'], 2, '.', '')) ?>" placeholder="full" aria-label="Cash amount">
        <button class="btn accent small" type="submit">Record cash</button></form></td></tr>
  <?php endforeach; ?>
  <?php if (!$unpaid): ?><tr><td colspan="6" class="empty">No unpaid fines.</td></tr><?php endif; ?>
  </tbody></table>
</section>
