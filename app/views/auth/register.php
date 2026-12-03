<?php $title = 'Register'; ?>
<div class="card auth-card">
  <h1><?= e(__('auth.create_account_title')) ?></h1>
  <?php foreach (take_flashes() as [$cat, $msg]): ?><div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('auth/register')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <label for="full_name"><?= e(__('auth.full_name')) ?></label>
    <input id="full_name" type="text" name="full_name" value="<?= e($form['full_name']) ?>" required>
    <label for="email"><?= e(__('auth.email')) ?></label>
    <input id="email" type="email" name="email" value="<?= e($form['email']) ?>" required>
    <label for="phone"><?= e(__('auth.phone_optional')) ?></label>
    <input id="phone" type="text" name="phone" value="<?= e($form['phone']) ?>">
    <div class="row">
      <div><label for="password"><?= e(__('auth.password')) ?></label><input id="password" type="password" name="password" required></div>
      <div><label for="confirm"><?= e(__('auth.confirm')) ?></label><input id="confirm" type="password" name="confirm" required></div>
    </div>
    <p><button class="btn" type="submit" style="width:100%;margin-top:16px"><?= e(__('auth.register')) ?></button></p>
  </form>
  <p class="small"><?= e(__('auth.already')) ?> <a href="<?= e(url('auth/login')) ?>"><?= e(__('auth.sign_in')) ?></a></p>
</div>
