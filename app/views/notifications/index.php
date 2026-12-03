<?php $title = 'Notifications'; ?>
<div class="page-head"><div><h1>Notifications</h1></div>
  <?= post_button(url('notifications/read'), 'Mark all as read', 'btn ghost') ?></div>
<div class="card">
  <?php foreach ($items as $n): ?>
    <div class="notif <?= $n['is_read'] ? '' : 'unread' ?>">
      <div><strong><?= e($n['title']) ?></strong> <span class="muted small"><?= e(time_ago($n['created_at'])) ?></span>
        <div><?= e($n['message']) ?></div></div>
      <?php if ($n['link']): ?><a class="btn ghost small" href="<?= e($n['link']) ?>">Open</a><?php endif; ?>
    </div>
  <?php endforeach; ?>
  <?php if (!$items): ?><div class="empty">You are all caught up. New loan, reservation and fine updates appear here.</div><?php endif; ?>
</div>
