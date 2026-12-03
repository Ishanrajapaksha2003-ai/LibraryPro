<?php $title = __('nav.loans'); ?>
<div class="page-head"><div><h1><?= e($isAdmin ? __('loans.all') : __('loans.mine')) ?></h1><div class="muted"><?= e(__('common.records', ['n' => $total ?? count($loans)])) ?></div></div>
  <?php if ($isAdmin): ?><a class="btn" href="<?= e(url('loans/issueForm')) ?>"><?= icon('plus') ?><?= e(ltrim(__('loans.issue'), '+ ')) ?></a><?php endif; ?></div>
<form class="card filters" method="get" action="index.php" role="search">
  <input type="hidden" name="route" value="loans/index">
  <div class="grow"><label for="q">Search <?= $isAdmin ? 'book or member' : 'book' ?></label><input id="q" type="search" name="q" value="<?= e($q) ?>"></div>
  <div><label for="status">Status</label><select id="status" name="status">
    <option value="">All</option>
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>On loan</option>
    <option value="overdue" <?= $status === 'overdue' ? 'selected' : '' ?>>Overdue</option>
    <option value="returned" <?= $status === 'returned' ? 'selected' : '' ?>>Returned</option></select></div>
  <div style="flex:0"><button class="btn" type="submit"><?= e(__('common.filter')) ?></button></div>
</form>
<div class="card">
  <table><thead><tr><th>Book</th><?php if ($isAdmin): ?><th>Member</th><?php endif; ?><th>Borrowed</th><th>Due</th><th>Status</th><th class="right">Fine</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($loans as $l): ?>
    <tr><td><a href="<?= e(url('books/detail', ['id' => $l['book_id']])) ?>"><?= e($l['title']) ?></a></td>
      <?php if ($isAdmin): ?><td><?= e($l['full_name']) ?></td><?php endif; ?>
      <td><?= e(pretty_date($l['borrowed_at'])) ?></td>
      <td><?= e(pretty_date($l['due_date'])) ?><?= $l['renewals'] ? '<div class="small muted">renewed</div>' : '' ?></td>
      <td><?= status_badge($l['status']) ?><?php if ($l['status'] === 'returned'): ?><div class="small muted"><?= e(pretty_date($l['returned_at'])) ?></div><?php endif; ?></td>
      <td class="right"><?= $l['current_fine'] ? e(money($l['current_fine'])) : '-' ?></td>
      <td class="actions">
        <?php if ($l['status'] !== 'returned'): ?>
          <?php if ($l['status'] === 'active' && $l['renewals'] < config('max_renewals')): ?><?= post_button(url('loans/renew', ['id' => $l['id']]), __('common.renew'), 'btn ghost small') ?><?php endif; ?>
          <?php if ($isAdmin): ?><?= post_button(url('loans/returnBook', ['id' => $l['id']]), __('common.return'), 'btn small') ?><?php endif; ?>
        <?php endif; ?>
      </td></tr>
  <?php endforeach; ?>
  <?php if (!$loans): ?><tr><td colspan="7" class="empty">No loans match. Clear the filters to see every loan.</td></tr><?php endif; ?>
  </tbody></table>
  <?= pager('loans/index', $page, $pages, ['q' => $q, 'status' => $status]) ?>
</div>
