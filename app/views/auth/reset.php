<?php $title = 'Choose a new password'; ?>
<div class="card auth-card">
  <h1><?= e(__('auth.choose_password')) ?></h1>
  <?php foreach (take_flashes() as [$cat, $msg]): ?><div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('auth/reset', ['token' => $token])) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <label for="password"><?= e(__('auth.new_password')) ?></label><input id="password" type="password" name="password" required autofocus>
    <label for="confirm"><?= e(__('auth.confirm_password')) ?></label><input id="confirm" type="password" name="confirm" required>
    <p><button class="btn" type="submit" style="width:100%;margin-top:16px"><?= e(__('auth.update_password')) ?></button></p>
  </form>
</div>
