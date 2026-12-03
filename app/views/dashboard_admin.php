<?php
$heroIssue = true;
$title = __('dash.title'); $welcome = true;
$late = count($overdue); $dueN = count($dueToday); $readyN = count($ready);
$plural = fn(int $n, string $one, string $many) => $n . ' ' . ($n === 1 ? $one : $many);
$cards = [
  ['book',    'lav',   number_format($stats['books']),   __('dash.total_books')],
  ['users',   'mint',  number_format($stats['members']), __('dash.members')],
  ['calendar','peach', number_format($stats['active']),  __('dash.issued')],
  ['refresh', 'sky',   number_format($stats['returned']),__('dash.returned')],
];
require __DIR__ . '/_dash_top.php';
?>
<div class="dash-grid">
  <?php require __DIR__ . '/_dash_hero.php'; ?>
  <?php $dueLink = url('loans/index'); $showWho = true; require __DIR__ . '/_dash_due.php'; ?>
  <?php require __DIR__ . '/_dash_popular.php'; ?>
  <aside class="promo" aria-labelledby="h-fines">
    <h2 id="h-fines"><?= e(__('dash.fines_hub')) ?></h2>
    <dl class="promo-figs">
      <div><dt><?= e(__('dash.outstanding')) ?></dt><dd><?= e(money($stats['outstanding_fines'])) ?></dd></div>
      <div><dt><?= e(__('dash.collected')) ?></dt><dd><?= e(money($stats['collected_fines'])) ?></dd></div>
      <div><dt><?= e(__('dash.overdue')) ?></dt><dd><?= e($stats['overdue']) ?></dd></div>
    </dl>
    <a class="btn promo-btn" href="<?= e(url('payments/index')) ?>"><?= e(__('dash.pay_fines')) ?> <?= icon('arrow-right') ?></a>
    <img class="promo-img" src="<?= e(asset('img/promo-cap.jpg')) ?>" alt="" width="160" height="243">
  </aside>
</div>

<div class="page-head desk-head">
  <div>
    <h2 class="desk-h">At the desk</h2>
    <p class="desk-sum">
      <?php if (!$late && !$dueN && !$readyN): ?>
        Nothing is waiting at the desk. Every loan is on time.
      <?php else: ?>
        <b><?= e($plural($dueN, 'loan is', 'loans are')) ?></b> due today,
        <b><?= e($late) ?> overdue</b>, and
        <b><?= e($plural($readyN, 'reservation is', 'reservations are')) ?></b> ready for pickup.
      <?php endif; ?>
    </p>
  </div>
  <div class="actions-row"><a class="btn ghost" href="<?= e(url('desk/index')) ?>"><?= icon('scan') ?><?= e(__('nav.scan_desk')) ?></a></div>
</div>

<div class="desk-cols">
  <div>
    <section class="panel" aria-labelledby="h-overdue">
      <header><h2 id="h-overdue">Overdue</h2><?php if ($late): ?><a href="<?= e(url('loans/overdue')) ?>">Manage overdue loans and fines</a><?php endif; ?></header>
      <?php foreach (array_slice($overdue, 0, 6) as $l): ?>
        <div class="work-row">
          <span class="spine <?= e(spine_class($l['category_name'])) ?>"></span>
          <div class="what"><a href="<?= e(url('books/detail', ['id' => $l['book_id']])) ?>"><strong><?= e($l['title']) ?></strong></a>
            <div class="small muted"><?= e($l['full_name']) ?></div></div>
          <div class="meta"><b class="late"><?= e($plural((int) $l['overdue_days'], 'day', 'days')) ?> late</b><?= e(money($l['current_fine'])) ?> fine</div>
          <?= post_button(url('loans/returnBook', ['id' => $l['id']]), __('common.return'), 'btn ghost small') ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$late): ?><div class="empty">No overdue loans. Nothing to chase today.</div><?php endif; ?>
      <?php if ($late > 6): ?><p class="small muted">and <?= e($late - 6) ?> more.</p><?php endif; ?>
    </section>

    <section class="panel" aria-labelledby="h-due">
      <header><h2 id="h-due">Due today</h2></header>
      <?php foreach ($dueToday as $l): ?>
        <div class="work-row">
          <span class="spine <?= e(spine_class($l['category_name'])) ?>"></span>
          <div class="what"><a href="<?= e(url('books/detail', ['id' => $l['book_id']])) ?>"><strong><?= e($l['title']) ?></strong></a>
            <div class="small muted"><?= e($l['full_name']) ?></div></div>
          <?= post_button(url('loans/returnBook', ['id' => $l['id']]), __('common.return'), 'btn ghost small') ?>
        </div>
      <?php endforeach; ?>
      <?php if (!$dueN): ?><div class="empty">No loans fall due today.</div><?php endif; ?>
    </section>
  </div>

  <div>
    <section class="panel" aria-labelledby="h-ready">
      <header><h2 id="h-ready">Ready for pickup</h2><a href="<?= e(url('reservations/index')) ?>">All reservations</a></header>
      <?php foreach ($ready as $r): ?>
        <div class="work-row">
          <span class="spine <?= e(spine_class($r['category_name'])) ?>"></span>
          <div class="what"><strong><?= e($r['title']) ?></strong><div class="small muted"><?= e($r['full_name']) ?></div></div>
        </div>
      <?php endforeach; ?>
      <?php if (!$readyN): ?><div class="empty">No reserved copies are waiting.</div><?php endif; ?>
    </section>

  </div>
</div>

<div class="desk-cols">
  <section class="panel" aria-labelledby="h-month">
    <header><h2 id="h-month">Loans issued per month</h2></header>
    <div class="bars" role="img" aria-label="<?= e(implode(', ', array_map(fn($m) => $m['label'] . ': ' . $m['count'], $monthly))) ?>">
      <?php foreach ($monthly as $m): ?>
        <div class="bar"><span class="val"><?= e($m['count']) ?></span><div class="fill" style="height: <?= round($m['count'] / $top * 100) ?>%"></div></div>
      <?php endforeach; ?>
    </div>
    <div class="bar-labels"><?php foreach ($monthly as $m): ?><span><?= e($m['label']) ?></span><?php endforeach; ?></div>
  </section>
  <section class="panel" aria-labelledby="h-cat">
    <header><h2 id="h-cat">Books by category</h2></header>
    <div class="donut-wrap">
      <div class="donut" role="img" aria-label="Books by category" style="background: conic-gradient(<?= e($gradient) ?>)"></div>
      <ul class="legend">
        <?php foreach ($legend as $l): ?>
          <li><i style="background: <?= e($l['colour']) ?>"></i><?= e($l['name']) ?> <span class="muted">(<?= e($l['total']) ?>)</span></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </section>
</div>
