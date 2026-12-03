<?php $title = 'Reports'; $qs = ['status' => $status, 'from' => $dateFrom, 'to' => $dateTo]; ?>
<div class="page-head"><div><h1>Reports</h1><div class="muted">Borrowing activity and exports</div></div>
  <div class="actions-row">
    <a class="btn ghost" href="<?= e(url('reports/booksCsv')) ?>"><?= icon('download') ?>Export inventory (CSV)</a>
    <a class="btn" href="<?= e(url('reports/loansCsv', $qs)) ?>"><?= icon('download') ?>Export loans (CSV)</a>
  </div></div>
<form class="card filters" method="get" action="index.php" role="search">
  <input type="hidden" name="route" value="reports/index">
  <div><label for="from">Borrowed from</label><input id="from" type="date" name="from" value="<?= e($dateFrom) ?>"></div>
  <div><label for="to">Borrowed to</label><input id="to" type="date" name="to" value="<?= e($dateTo) ?>"></div>
  <div><label for="status">Status</label><select id="status" name="status">
    <option value="">All</option>
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>On loan</option>
    <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Overdue</option>
    <option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Returned</option></select></div>
  <div style="flex:0"><button class="btn" type="submit">Generate</button></div>
</form>
<div class="figures">
  <div class="stat"><div class="n"><?= e($summary['total']) ?></div><div class="t">Loans in report</div></div>
  <div class="stat ok"><div class="n"><?= e($summary['returned']) ?></div><div class="t">Returned</div></div>
  <div class="stat accent"><div class="n"><?= e($summary['active'] + $summary['overdue']) ?></div><div class="t">Still out (<?= e($summary['overdue']) ?> overdue)</div></div>
  <div class="stat warn"><div class="n"><?= e(money($summary['fines'])) ?></div><div class="t">Total fines</div></div>
</div>
<section class="panel"><header><h2>Loan records</h2></header>
  <table><thead><tr><th>Book</th><th>Member</th><th>Borrowed</th><th>Due</th><th>Status</th><th class="right">Fine</th></tr></thead><tbody>
  <?php foreach ($loans as $l): ?>
    <tr><td><?= e($l['title']) ?></td><td><?= e($l['full_name']) ?></td><td><?= e(pretty_date($l['borrowed_at'])) ?></td>
      <td><?= e(pretty_date($l['due_date'])) ?></td><td><?= status_badge($l['status']) ?></td><td class="right"><?= $l['current_fine'] ? e(money($l['current_fine'])) : '-' ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$loans): ?><tr><td colspan="6" class="empty">No loans match these filters.</td></tr><?php endif; ?>
  </tbody></table>
</section>
