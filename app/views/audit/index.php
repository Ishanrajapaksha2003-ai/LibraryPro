<?php $title = 'Audit log'; ?>
<div class="page-head"><div><h1>Audit log</h1><div class="muted"><?= e($total) ?> event(s): every important action is recorded with user, time and IP</div></div></div>
<form class="card filters" method="get" action="index.php" role="search"><input type="hidden" name="route" value="audit/index">
  <div class="grow"><label for="q">Search user or details</label><input id="q" type="search" name="q" value="<?= e($q) ?>"></div>
  <div><label for="action">Action</label><select id="action" name="action"><option value="">All actions</option>
    <?php foreach ($actions as $a): ?><option value="<?= e($a) ?>" <?= $a === $action ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?></select></div>
  <div style="flex:0"><button class="btn" type="submit">Filter</button></div></form>
<div class="card"><table><thead><tr><th>When</th><th>User</th><th>Action</th><th>Details</th><th>IP</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
    <tr><td class="small"><?= e($r['created_at']) ?></td><td><?= e($r['user_name']) ?></td>
      <td><span class="badge info"><?= e($r['action']) ?></span></td><td><?= e($r['details']) ?></td><td class="small muted"><?= e($r['ip']) ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">No events match.</td></tr><?php endif; ?>
  </tbody></table>
  <?= pager('audit/index', $page, $pages, ['q' => $q, 'action' => $action]) ?></div>
