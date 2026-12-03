<?php $title = 'Members'; ?>
<div class="page-head"><div><h1>Members &amp; staff</h1><div class="muted"><?= e($total) ?> account(s)</div></div>
  <div class="actions-row"><a class="btn ghost" href="<?= e(url('members/exportCsv', ['q' => $q, 'role' => $role])) ?>"><?= icon('download') ?>Export CSV</a>
  <a class="btn" href="<?= e(url('members/create')) ?>"><?= icon('plus') ?>New account</a></div></div>
<form class="card filters" method="get" action="index.php" role="search">
  <input type="hidden" name="route" value="members/index">
  <div class="grow"><label for="q">Search name or email</label><input id="q" type="search" name="q" value="<?= e($q) ?>"></div>
  <div><label for="role">Role</label><select id="role" name="role">
    <option value="">All</option><option value="member" <?= $role === 'member' ? 'selected' : '' ?>>Members</option>
    <option value="librarian" <?= $role === 'librarian' ? 'selected' : '' ?>>Librarians</option>
    <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Administrators</option></select></div>
  <div style="flex:0"><button class="btn" type="submit">Filter</button></div>
</form>
<div class="card">
  <table><thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Loans</th><th>Status</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
  <?php foreach ($users as $u): ?>
    <tr><td><a href="<?= e(url('members/detail', ['id' => $u['id']])) ?>"><strong><?= e($u['full_name']) ?></strong></a><div class="small muted"><?= e($u['phone']) ?></div></td>
      <td><?= e($u['email']) ?></td>
      <td><span class="badge <?= $u['role'] !== 'member' ? 'info' : '' ?>"><?= e($u['role']) ?></span></td>
      <td><?= e($u['active_loans']) ?></td>
      <td><?= $u['is_active'] ? '<span class="badge ok">Active</span>' : '<span class="badge danger">Deactivated</span>' ?></td>
      <td class="actions"><?php if (is_admin()): ?><a class="btn ghost small" href="<?= e(url('members/edit', ['id' => $u['id']])) ?>">Edit</a>
        <?php if ($u['id'] != current_user()['id']): ?>
          <?= post_button(url('members/toggle', ['id' => $u['id']]), $u['is_active'] ? 'Deactivate' : 'Activate', 'btn ghost small') ?>
          <?= post_button(url('members/delete', ['id' => $u['id']]), 'Delete', 'btn danger small', 'Delete this account?') ?>
        <?php endif; endif; ?></td></tr>
  <?php endforeach; ?>
  <?php if (!$users): ?><tr><td colspan="6" class="empty">No accounts match. Clear the search or change the role filter.</td></tr><?php endif; ?>
  </tbody></table>
  <?= pager('members/index', $page, $pages, ['q' => $q, 'role' => $role]) ?>
</div>
