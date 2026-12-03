<?php $title = 'Analytics'; $k = $data['kpis']; ?>
<div class="page-head"><div><h1>Analytics</h1><div class="muted">Live charts drawn in the browser from <code>GET api/analytics</code></div></div></div>
<div class="figures">
  <div class="stat"><div class="n"><?= e($k['utilisation_pct']) ?>%</div><div class="t">Collection utilisation (<?= e($k['active_loans']) ?> of <?= e($k['copies']) ?> copies out)</div></div>
  <div class="stat ok"><div class="n"><?= e($k['on_time_return_pct']) ?>%</div><div class="t">Returned on time</div></div>
  <div class="stat ok"><div class="n"><?= e(money($k['fines_collected'])) ?></div><div class="t">Fines collected</div></div>
  <div class="stat danger"><div class="n"><?= e(money($k['fines_outstanding'])) ?></div><div class="t">Fines outstanding</div></div>
</div>
<div class="grid cols-2">
  <div class="card"><h2>Loans per month</h2><div class="chart" data-chart="bar" data-src="loans_per_month" data-x="label" data-y="count"></div></div>
  <div class="card"><h2>Fines collected per month (Rs.)</h2><div class="chart" data-chart="line" data-src="fines_per_month" data-x="label" data-y="amount"></div></div>
  <div class="card"><h2>Loans by category</h2><div class="chart" data-chart="donut" data-src="by_category" data-x="name" data-y="total"></div></div>
  <div class="card"><h2>Busiest weekdays</h2><div class="chart" data-chart="bar" data-src="by_weekday" data-x="label" data-y="count"></div></div>
</div>
<div class="grid cols-2">
  <div class="card"><h2>Top books</h2><table><thead><tr><th>Book</th><th class="right">Loans</th></tr></thead><tbody>
    <?php foreach ($data['top_books'] as $b): ?><tr><td><a href="<?= e(url('books/detail', ['id' => $b['id']])) ?>"><?= e($b['title']) ?></a></td><td class="right"><strong><?= e($b['loans']) ?></strong></td></tr><?php endforeach; ?>
  </tbody></table></div>
  <div class="card"><h2>Most active members</h2><table><thead><tr><th>Member</th><th class="right">Loans</th></tr></thead><tbody>
    <?php foreach ($data['top_members'] as $m): ?><tr><td><a href="<?= e(url('members/detail', ['id' => $m['id']])) ?>"><?= e($m['name']) ?></a></td><td class="right"><strong><?= e($m['loans']) ?></strong></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
