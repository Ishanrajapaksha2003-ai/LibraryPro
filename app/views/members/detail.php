<?php $title = $member['full_name'];
$current = count(array_filter($loans, fn($l) => $l['status'] !== 'returned')); ?>
<div class="page-head">
  <div><div class="small"><a href="<?= e(url('members/index')) ?>">Back to all accounts</a></div>
    <h1><?= e($member['full_name']) ?></h1><div class="muted"><?= e($member['email']) ?>, <?= e($member['role']) ?></div></div>
  <div><a class="btn ghost" href="<?= e(url('members/card', ['id' => $member['id']])) ?>" target="_blank">Member card</a> <?php if (is_admin()): ?><a class="btn ghost" href="<?= e(url('members/edit', ['id' => $member['id']])) ?>">Edit</a><?php endif; ?></div>
</div>
<div class="figures">
  <div class="stat"><div class="n"><?= count($loans) ?></div><div class="t">Total loans</div></div>
  <div class="stat ok"><div class="n"><?= $current ?></div><div class="t">Currently borrowed</div></div>
  <div class="stat <?= $fines > 0 ? 'danger' : 'ok' ?>"><div class="n"><?= e(money($fines)) ?></div><div class="t">Unpaid fines</div></div>
</div>
<section class="panel"><header><h2>Borrowing history</h2></header>
  <table><thead><tr><th>Book</th><th>Borrowed</th><th>Due</th><th>Returned</th><th>Status</th><th class="right">Fine</th></tr></thead><tbody>
  <?php foreach ($loans as $l): ?>
    <tr><td><?= e($l['title']) ?></td><td><?= e(pretty_date($l['borrowed_at'])) ?></td><td><?= e(pretty_date($l['due_date'])) ?></td>
      <td><?= e(pretty_date($l['returned_at'])) ?></td><td><?= status_badge($l['status']) ?></td><td class="right"><?= e(money($l['current_fine'])) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$loans): ?><tr><td colspan="6" class="empty">No borrowing history yet.</td></tr><?php endif; ?>
  </tbody></table>
</section>
