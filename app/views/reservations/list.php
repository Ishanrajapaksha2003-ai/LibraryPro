<?php $title = 'Reservations'; ?>
<div class="page-head"><div><h1><?= $isAdmin ? 'Reservation queue' : 'My reservations' ?></h1>
  <div class="muted">When a copy is returned, the first person waiting is marked ready and the copy is held for them.</div></div></div>
<section class="panel">
  <table><thead><tr><th>Book</th><?php if ($isAdmin): ?><th>Member</th><?php endif; ?><th>Reserved on</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($reservations as $r): ?>
    <tr><td><?= e($r['title']) ?></td>
      <?php if ($isAdmin): ?><td><?= e($r['full_name']) ?><div class="small muted"><?= e($r['email']) ?></div></td><?php endif; ?>
      <td><?= e(pretty_date($r['created_at'])) ?></td>
      <td><?php if ($r['status'] === 'ready'): ?><span class="badge ok">Ready to borrow</span>
          <?php else: ?><span class="badge warn">Waiting<?= !$isAdmin ? ', position ' . e($r['position']) : '' ?></span><?php endif; ?></td>
      <td class="actions"><?= post_button(url('reservations/cancel', ['id' => $r['id']]), 'Cancel', 'btn ghost small', 'Cancel this reservation?') ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$reservations): ?><tr><td colspan="5" class="empty">No open reservations. Reserve a book from its page when all copies are on loan.</td></tr><?php endif; ?>
  </tbody></table>
</section>
