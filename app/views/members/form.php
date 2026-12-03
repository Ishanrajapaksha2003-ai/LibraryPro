<?php $title = $editing ? 'Edit account' : 'New account'; ?>
<div class="page-head"><h1><?= $editing ? 'Edit account' : 'New account' ?></h1></div>
<div class="card" style="max-width:620px">
  <form method="post" action="<?= e($editing ? url('members/edit', ['id' => $member['id']]) : url('members/create')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="row">
      <div><label for="full_name">Full name *</label><input id="full_name" type="text" name="full_name" value="<?= e($form['full_name']) ?>" required></div>
      <div><label for="email">Email *</label><input id="email" type="email" name="email" value="<?= e($form['email']) ?>" required></div>
    </div>
    <div class="row">
      <div><label for="phone">Phone</label><input id="phone" type="text" name="phone" value="<?= e($form['phone']) ?>"></div>
      <div><label for="role">Role</label><select id="role" name="role">
        <option value="member" <?= $form['role'] === 'member' ? 'selected' : '' ?>>Member</option>
        <?php if (is_admin()): ?>
        <option value="librarian" <?= $form['role'] === 'librarian' ? 'selected' : '' ?>>Librarian (circulation staff)</option>
        <option value="admin" <?= $form['role'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
        <?php endif; ?></select></div>
    </div>
    <?php if (!$editing): ?>
      <label for="password">Initial password *</label><input id="password" type="password" name="password" required>
    <?php endif; ?>
    <p style="margin-top:18px"><button class="btn" type="submit">Save</button>
      <a class="btn ghost" href="<?= e(url('members/index')) ?>">Cancel</a></p>
  </form>
</div>
