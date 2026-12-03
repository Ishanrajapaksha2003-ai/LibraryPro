<?php $title = 'Receipt'; ?>
<div class="page-head noprint"><div><div class="small"><a href="<?= e(url('payments/index')) ?>">&larr; Payments</a></div><h1>Receipt</h1></div>
  <button class="btn" type="button" data-print>Print</button></div>
<div class="card receipt">
  <div class="mc-head">&#128218; Library Management System</div>
  <h2>Payment receipt</h2>
  <dl class="book-meta"><dt>Reference</dt><dd><strong><?= e($payment['reference']) ?></strong></dd>
    <dt>Date</dt><dd><?= e($payment['paid_at']) ?></dd>
    <dt>Member</dt><dd><?= e($payment['full_name']) ?></dd>
    <dt>For</dt><dd>Overdue fine - <?= e($payment['title']) ?></dd>
    <dt>Method</dt><dd><?= e($payment['method']) ?></dd>
    <dt>Amount paid</dt><dd><strong><?= e(money($payment['amount'])) ?></strong></dd></dl>
  <?php if ($payment["method"] === "online-demo"): ?><p class="muted small">Demo gateway - this receipt is for demonstration purposes only.</p><?php endif; ?>
</div>
