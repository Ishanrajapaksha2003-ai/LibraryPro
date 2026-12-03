<?php $title = 'Categories'; ?>
<div class="page-head"><div><h1>Categories</h1><div class="muted">Organise the catalogue</div></div>
  <a class="btn" href="<?= e(url('categories/create')) ?>"><?= icon('plus') ?>New category</a></div>
<section class="panel">
  <table><thead><tr><th>Name</th><th>Description</th><th class="right">Books</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($categories as $c): ?>
    <tr><td><strong><?= e($c['name']) ?></strong></td><td class="muted"><?= e($c['description'] ?: '-') ?></td>
      <td class="right"><?= e($c['book_count']) ?></td>
      <td class="actions"><a class="btn ghost small" href="<?= e(url('categories/edit', ['id' => $c['id']])) ?>">Edit</a>
        <?= post_button(url('categories/delete', ['id' => $c['id']]), 'Delete', 'btn danger small', 'Delete this category?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$categories): ?><tr><td colspan="4" class="empty">No categories yet. Add one to organise the catalogue.</td></tr><?php endif; ?>
  </tbody></table>
</section>
