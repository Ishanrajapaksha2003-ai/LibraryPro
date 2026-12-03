<?php $title = __('nav.books'); ?>
<div class="page-head">
  <div><h1><?= e(__('books.catalogue')) ?></h1><div class="muted" aria-live="polite"><?= str_replace(':n', '<span id="book-total">' . e($total) . '</span>', e(__('books.found'))) ?></div></div>
  <?php if (is_staff()): ?><div class="actions-row"><a class="btn ghost" href="<?= e(url('books/import')) ?>"><?= icon('upload') ?><?= e(__('books.import')) ?></a>
    <a class="btn ghost" href="<?= e(url('books/export', ['q' => $q, 'category' => $categoryId, 'availability' => $availability])) ?>"><?= icon('download') ?><?= e(__('books.export')) ?></a>
    <a class="btn ghost" href="<?= e(url('books/labels')) ?>" target="_blank" rel="noopener"><?= icon('printer') ?><?= e(__('books.labels')) ?></a>
    <a class="btn" href="<?= e(url('books/create')) ?>"><?= icon('plus') ?><?= e(ltrim(__('books.add'), '+ ')) ?></a></div><?php endif; ?>
</div>

<form class="card filters" method="get" action="index.php" id="book-filters" role="search">
  <input type="hidden" name="route" value="books/index">
  <div class="grow"><label for="q"><?= e(__('books.search_label')) ?></label>
    <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="e.g. Martin Wickramasinghe"></div>
  <div><label for="category"><?= e(__('books.category')) ?></label>
    <select id="category" name="category"><option value=""><?= e(__('books.all_categories')) ?></option>
      <?php foreach ($categories as $c): ?><option value="<?= e($c['id']) ?>" <?= $categoryId == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    </select></div>
  <div><label for="availability"><?= e(__('books.availability')) ?></label>
    <select id="availability" name="availability">
      <option value=""><?= e(__('common.any')) ?></option>
      <option value="available" <?= $availability === 'available' ? 'selected' : '' ?>><?= e(__('books.available_now')) ?></option>
      <option value="unavailable" <?= $availability === 'unavailable' ? 'selected' : '' ?>><?= e(__('books.all_on_loan')) ?></option>
    </select></div>
  <div style="flex:0"><button class="btn" type="submit"><?= e(__('common.search')) ?></button></div>
</form>

<div class="card">
  <table>
    <thead><tr><th><?= e(__('books.title')) ?></th><th><?= e(__('books.author')) ?></th><th><?= e(__('books.category')) ?></th><th><?= e(__('books.availability')) ?></th><th><span class="sr-only">Actions</span></th></tr></thead>
    <tbody id="book-rows">
    <?php foreach ($books as $b): ?>
      <tr>
        <td><div class="titlecell"><?php $img = BookCover::url($b['cover_image'] ?? null); if ($img): ?><img class="thumb" src="<?= e($img) ?>" alt="" width="40" height="54" loading="lazy"><?php else: ?><span class="spine <?= e(spine_class($b['category_name'])) ?>"></span><?php endif; ?>
            <div><a href="<?= e(url('books/detail', ['id' => $b['id']])) ?>"><strong><?= e($b['title']) ?></strong></a>
            <div class="small muted">ISBN <?= e($b['isbn']) ?></div></div></div></td>
        <td><?= e($b['author']) ?></td>
        <td><?= e($b['category_name'] ?: '-') ?></td>
        <td><?php if ($b['available_copies'] > 0): ?><span class="badge ok"><?= e($b['available_copies']) ?> of <?= e($b['total_copies']) ?> available</span>
            <?php else: ?><span class="badge danger">All on loan</span><?php endif; ?></td>
        <td class="actions">
          <a class="btn ghost small" href="<?= e(url('books/detail', ['id' => $b['id']])) ?>">View</a>
          <?php if (is_staff()): ?><a class="btn ghost small" href="<?= e(url('books/edit', ['id' => $b['id']])) ?>">Edit</a><?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$books): ?><tr><td colspan="5" class="empty">No books match your search. Try a shorter title or author, or <a href="<?= e(url('books/index')) ?>">clear the filters</a>.</td></tr><?php endif; ?>
    </tbody>
  </table>
  <div id="book-pager"><?= pager('books/index', $page, $pages, ['q' => $q, 'category' => $categoryId, 'availability' => $availability]) ?></div>
</div>
