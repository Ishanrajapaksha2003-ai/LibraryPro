<?php /** "Popular books" cover row. Needs $popular. */ ?>
<section class="pop-card" aria-labelledby="h-popular">
  <header><h2 id="h-popular"><?= icon('flame') ?><?= e(__('dash.popular')) ?></h2><a href="<?= e(url('books/index')) ?>"><?= e(__('dash.view_all')) ?> <?= icon('arrow-right') ?></a></header>
  <div class="pop-row">
    <?php foreach ($popular as $b): ?>
      <a class="pop-item" href="<?= e(url('books/detail', ['id' => $b['id']])) ?>">
        <?php $img = BookCover::url($b['cover_image'] ?? null); ?>
        <?php if ($img): ?><span class="pop-cover has-img"><img src="<?= e($img) ?>" alt="" loading="lazy"></span>
        <?php else: ?><span class="pop-cover <?= e(spine_class($b['category_name'])) ?>"><span><?= e($b['title']) ?></span></span><?php endif; ?>
        <strong><?= e($b['title']) ?></strong><span class="small muted"><?= e($b['author']) ?></span>
        <span class="small pop-n"><?= e(__('dash.loans_n', ['n' => $b['times']])) ?></span>
      </a>
    <?php endforeach; ?>
  </div>
  <?php if (!$popular): ?><div class="empty small"><?= e(__('dash.no_popular')) ?></div><?php endif; ?>
</section>
