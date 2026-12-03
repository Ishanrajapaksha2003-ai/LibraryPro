<?php $title = 'Fines & payments'; ?>
<div class="page-head"><div><h1><?= $admin ? 'Payments' : 'Fines &amp; payments' ?></h1>
  <div class="muted">Fine rate: <?= e(money(config('fine_per_day'))) ?> per overdue day. Online payments:
    <strong><?= e(['demo' => 'demo gateway (no real money)', 'stripe' => 'Stripe (test mode)', 'payhere' => 'PayHere'][$gateway]) ?></strong>.
    Partial payments are accepted.</div></div></div>
<section class="panel"><header><h2>Unpaid fines</h2></header>
  <table><thead><tr><th>Book</th><?php if ($admin): ?><th>Member</th><?php endif; ?><th>Returned</th><th class="right">Fine</th><th class="right">Balance</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($unpaid as $l): ?>
    <tr><td><?= e($l['title']) ?></td><?php if ($admin): ?><td><?= e($l['full_name']) ?></td><?php endif; ?>
      <td><?= e(pretty_date($l['returned_at'])) ?></td><td class="right"><?= e(money($l['fine_amount'])) ?></td>
      <td class="right"><strong><?= e(money($l['fine_balance'])) ?></strong></td>
      <td class="actions"><a class="btn accent small" href="<?= e(url('payments/checkout', ['id' => $l['id']])) ?>">Pay online</a>
        <?php if ($admin): ?>
          <form method="post" action="<?= e(url('loans/payFine', ['id' => $l['id']])) ?>" class="inline" data-ajax><?= csrf_field() ?>
            <input class="mini" type="number" name="amount" step="0.01" min="0.01" max="<?= e(number_format($l['fine_balance'], 2, '.', '')) ?>" placeholder="full" aria-label="Cash amount">
            <button class="btn small" type="submit">Cash</button></form>
          <?php if (is_admin()): ?>
          <form method="post" action="<?= e(url('payments/waive', ['id' => $l['id']])) ?>" class="inline" data-ajax><?= csrf_field() ?>
            <input class="mini" type="number" name="amount" step="0.01" min="0.01" placeholder="full" aria-label="Waive amount">
            <input class="mini wide" type="text" name="reason" placeholder="Reason" required aria-label="Waiver reason">
            <button class="btn ghost small" type="submit">Waive</button></form>
          <?php endif; ?>
        <?php endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$unpaid): ?><tr><td colspan="6" class="empty">No unpaid fines.</td></tr><?php endif; ?>
  </tbody></table></section>
<section class="panel"><header><h2>Payment history</h2></header>
  <table><thead><tr><th>Reference</th><th>Date</th><?php if ($admin): ?><th>Member</th><?php endif; ?><th>Book</th><th>Method</th><th class="right">Amount</th></tr></thead><tbody>
  <?php foreach ($history as $p): ?>
    <tr><td><a href="<?= e(url('payments/receipt', ['id' => $p['id']])) ?>"><?= e($p['reference']) ?></a></td><td><?= e(pretty_date($p['paid_at'])) ?></td>
      <?php if ($admin): ?><td><?= e($p['full_name']) ?></td><?php endif; ?><td><?= e($p['title']) ?></td>
      <td><span class="badge info"><?= e($p['method']) ?></span></td><td class="right"><?= e(money($p['amount'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$history): ?><tr><td colspan="6" class="empty">No payments yet.</td></tr><?php endif; ?>
  </tbody></table></section>
