<?php
$heroIssue = false;
$title = __('nav.my_library'); $welcome = true; $n = count($loans); $max = (int) config('max_active_loans');
$late = count(array_filter($loans, fn($l) => $l['status'] === 'overdue'));
$cards = [
  ['book',     'lav',   $n . ' / ' . $max,    __('dash.on_loan')],
  ['bookmark', 'mint',  count($reservations), __('dash.open_res')],
  ['clock-alert','peach', $late,              __('dash.overdue_n')],
  ['card',     'sky',   money($fines),        __('dash.unpaid_fines')],
];
require __DIR__ . '/_dash_top.php';
?>
<div class="dash-grid">
  <?php require __DIR__ . '/_dash_hero.php'; ?>
  <?php $dueLink = url('loans/index'); $showWho = false; require __DIR__ . '/_dash_due.php'; ?>
  <?php require __DIR__ . '/_dash_popular.php'; ?>
  <aside class="promo" aria-labelledby="h-promo">
    <h2 id="h-promo"><?= e(__('dash.promo_1')) ?><br><?= e(__('dash.promo_2')) ?></h2>
    <p class="promo-s"><?php if ($fines > 0): ?><?= e(__('dash.unpaid_fines')) ?>: <b><?= e(money($fines)) ?></b>. <a href="<?= e(url('payments/index')) ?>">Pay online</a> to borrow again.<?php else: ?><?= e(__('dash.promo_sub')) ?><?php endif; ?></p>
    <a class="btn promo-btn" href="<?= e(url('books/index')) ?>"><?= e(__('dash.promo_cta')) ?> <?= icon('arrow-right') ?></a>
    <img class="promo-img" src="<?= e(asset('img/promo-cap.jpg')) ?>" alt="" width="160" height="243">
  </aside>
</div>

<section class="panel" aria-labelledby="h-cur">
  <header><h2 id="h-cur"><?= e(__('dash.current')) ?></h2></header>
  <?php foreach ($loans as $l): ?>
    <div class="work-row">
      <span class="spine <?= e(spine_class($l['category_name'])) ?>"></span>
      <div class="what"><a href="<?= e(url('books/detail', ['id' => $l['book_id']])) ?>"><strong><?= e($l['title']) ?></strong></a><div class="small muted"><?= e($l['author']) ?></div></div>
      <div class="meta"><b class="<?= $l['status'] === 'overdue' ? 'late' : '' ?>"><?= $l['status'] === 'overdue' ? 'Overdue since ' : 'Due ' ?><?= e(pretty_date($l['due_date'])) ?></b>
        <?= $l['current_fine'] > 0 ? e(money($l['current_fine'])) . ' fine so far' : status_badge($l['status']) ?></div>
      <?php if ($l['status'] === 'active' && $l['renewals'] < config('max_renewals')): ?><?= post_button(url('loans/renew', ['id' => $l['id']]), __('common.renew'), 'btn ghost small') ?><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$loans): ?><div class="empty"><?= e(__('dash.no_loans')) ?> <a href="<?= e(url('books/index')) ?>">Find a book to borrow</a>.</div><?php endif; ?>
</section>

<section class="panel" aria-labelledby="h-myres">
  <header><h2 id="h-myres"><?= e(__('dash.my_res')) ?></h2></header>
  <?php foreach ($reservations as $r): ?>
    <div class="work-row">
      <div class="what"><strong><?= e($r['title']) ?></strong><div class="small muted"><?= e($r['author']) ?></div></div>
      <div class="meta"><?php if ($r['status'] === 'ready'): ?><span class="badge ok">Ready to borrow</span><?php else: ?><span class="badge warn">Waiting, position <?= e($r['position']) ?></span><?php endif; ?></div>
      <?= post_button(url('reservations/cancel', ['id' => $r['id']]), 'Cancel reservation', 'btn ghost small') ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$reservations): ?><div class="empty"><?= e(__('dash.no_res')) ?></div><?php endif; ?>
</section>
