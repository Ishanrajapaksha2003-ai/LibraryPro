<?php /** "Due soon" list. Needs $dueSoon, $dueLink, $showWho (bool). */ ?>
<section class="due-card" aria-labelledby="h-due-soon">
  <header><h2 id="h-due-soon"><?= icon('calendar') ?><?= e(__('dash.due_soon')) ?></h2><a href="<?= e($dueLink) ?>"><?= e(__('dash.view_all')) ?> <?= icon('arrow-right') ?></a></header>
  <?php foreach ($dueSoon as $l):
    $left = days_between(today(), $l['due_date']);
    if ($left < 0)      { $tone = 'late'; $txt = $left === -1 ? __('dash.day_late') : __('dash.days_late', ['n' => -$left]); }
    elseif ($left === 0) { $tone = 'late'; $txt = __('dash.today'); }
    else                { $tone = $left <= 4 ? 'soon' : 'ok'; $txt = $left === 1 ? __('dash.day_left') : __('dash.days_left', ['n' => $left]); }
  ?>
    <div class="due-row">
      <?php $img = BookCover::url($l['cover_image'] ?? null); ?>
      <?php if ($img): ?><span class="mini-cover has-img" aria-hidden="true"><img src="<?= e($img) ?>" alt=""></span>
      <?php else: ?><span class="mini-cover <?= e(spine_class($l['category_name'])) ?>" aria-hidden="true"><?= e(mb_substr($l['title'], 0, 14)) ?></span><?php endif; ?>
      <div class="what"><a href="<?= e(url('books/detail', ['id' => $l['book_id']])) ?>"><strong><?= e($l['title']) ?></strong></a>
        <div class="small muted"><?= e($showWho ? $l['full_name'] . ' · ' : '') ?><?= e(__('dash.due_prefix')) ?> <span class="<?= $left <= 4 ? 'due-hot' : '' ?>"><?= e(pretty_date($l['due_date'])) ?></span></div></div>
      <span class="pill pill-<?= e($tone) ?>"><?= e($txt) ?></span>
    </div>
  <?php endforeach; ?>
  <?php if (!$dueSoon): ?><div class="empty small"><?= e(__('dash.nothing_due')) ?></div><?php endif; ?>
</section>
