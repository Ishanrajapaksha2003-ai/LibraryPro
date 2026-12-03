<?php /** Dark hero banner. Needs $heroIssue (staff also get an "Issue a book" button). */
$words = explode(' ', __('dash.hero_2')); $last = array_pop($words); ?>
<section class="hero" aria-labelledby="h-hero">
  <div class="hero-copy">
    <p class="hero-t" id="h-hero"><?= e(__('dash.hero_1')) ?><br><?= e(implode(' ', $words)) ?> <span><?= e($last) ?></span></p>
    <p class="hero-s"><?= e(__('dash.hero_sub')) ?></p>
    <div class="hero-actions">
      <a class="btn" href="<?= e(url('books/index')) ?>"><?= e(__('dash.explore')) ?> <?= icon('arrow-right') ?></a>
      <?php if ($heroIssue): ?><a class="btn hero-ghost" href="<?= e(url('loans/issueForm')) ?>"><?= icon('plus') ?><?= e(__('dash.issue_book')) ?></a><?php endif; ?>
    </div>
  </div>
</section>
