<?php $title = 'Pay fine'; $balance = $loan['fine_balance']; ?>
<div class="page-head"><div><div class="small"><a href="<?= e(url('payments/index')) ?>">Back to fines</a></div><h1>Pay fine</h1></div></div>
<section class="panel" style="max-width:560px"><header><h2>Order summary</h2></header>
  <dl class="book-meta"><dt>Book</dt><dd><?= e($loan['title']) ?></dd>
    <dt>Due date</dt><dd><?= e(pretty_date($loan['due_date'])) ?></dd>
    <dt>Returned</dt><dd><?= e(pretty_date($loan['returned_at'])) ?></dd>
    <dt>Days late</dt><dd><?= e($loan['overdue_days']) ?></dd>
    <dt>Fine</dt><dd><?= e(money($loan['fine_amount'])) ?></dd>
    <?php if ((float) $loan['fine_paid_amount'] > 0): ?><dt>Already paid</dt><dd><?= e(money($loan['fine_paid_amount'])) ?></dd><?php endif; ?>
    <?php if ((float) $loan['fine_waived'] > 0): ?><dt>Waived</dt><dd><?= e(money($loan['fine_waived'])) ?></dd><?php endif; ?>
    <dt>Balance</dt><dd><strong><?= e(money($balance)) ?></strong></dd></dl>
  <?php if ($gateway === 'stripe'): ?>
    <div class="hint">You will be redirected to <strong>Stripe Checkout</strong> (test mode: card <code>4242 4242 4242 4242</code>, any future date, any CVC). Card details never touch this server.</div>
  <?php elseif ($gateway === 'payhere'): ?>
    <div class="hint">You will be redirected to <strong>PayHere</strong>. Card details never touch this server.</div>
  <?php else: ?>
    <div class="hint">This is a <strong>demo payment gateway</strong>. No card details are requested or stored; pressing the button simulates a successful payment.</div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('payments/pay', ['id' => $loan['id']])) ?>" style="margin-top:14px" class="stack"><?= csrf_field() ?>
    <label for="amount">Amount to pay now (leave as is to pay the whole balance)</label>
    <input id="amount" type="number" name="amount" step="0.01" min="0.01" max="<?= e(number_format($balance, 2, '.', '')) ?>" value="<?= e(number_format($balance, 2, '.', '')) ?>">
    <p><button class="btn accent" type="submit">Pay now<?= $gateway === 'demo' ? ' (demo)' : '' ?></button></p></form>
</section>
