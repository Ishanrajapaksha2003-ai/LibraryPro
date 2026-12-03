<?php $title = 'Forgot password'; ?>
<div class="card auth-card">
  <h1><?= e(__('auth.forgot_title')) ?></h1>
  <p class="muted"><?= e(__('auth.forgot_help')) ?></p>
  <?php foreach (take_flashes() as [$cat, $msg]): ?><div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('auth/forgot')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <label for="email"><?= e(__('auth.email')) ?></label>
    <input id="email" type="email" name="email" required autofocus>
    <p><button class="btn" type="submit" style="width:100%;margin-top:16px"><?= e(__('auth.send_link')) ?></button></p>
  </form>
  <p class="small"><a href="<?= e(url('auth/login')) ?>">&larr; <?= e(__('auth.back_to_login')) ?></a></p>
</div>
