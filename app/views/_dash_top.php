<?php /** Mockup-style top block shared by both dashboards. Needs: $cards [[icon, tone, value, label]] and $explore (bool). */ ?>
<div class="stat-cards">
  <?php foreach ($cards as [$ic, $tone, $val, $label]): ?>
    <div class="stat-card tone-<?= e($tone) ?>"><span class="stat-ico"><?= icon($ic) ?></span>
      <div><div class="n"><?= e($val) ?></div><div class="t"><?= e($label) ?></div></div></div>
  <?php endforeach; ?>
</div>

<form class="bigsearch" method="get" action="index.php" role="search">
  <input type="hidden" name="route" value="books/index">
  <?= icon('search') ?>
  <label for="dash-q" class="sr-only"><?= e(__('books.search_label')) ?></label>
  <input id="dash-q" type="search" name="q" placeholder="<?= e(__('dash.search_ph')) ?>">
  <button class="btn" type="submit"><?= e(__('common.search')) ?></button>
</form>
