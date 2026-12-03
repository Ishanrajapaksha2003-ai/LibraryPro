<?php $title = 'Two-factor authentication'; ?>
<div class="card auth-card">
  <h1><?= e(__('auth.twofa_title')) ?></h1>
  <p class="muted"><?= e(__('auth.twofa_help')) ?> <strong><?= e($email) ?></strong></p>
  <?php foreach (take_flashes() as [$cat, $msg]): ?><div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('auth/twofactor')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <label for="code"><?= e(__('auth.code')) ?></label>
    <input id="code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required autofocus>
    <p><button class="btn" type="submit" style="width:100%;margin-top:16px"><?= e(__('auth.verify')) ?></button></p>
  </form>
  <p class="small"><a href="<?= e(url('auth/login')) ?>">&larr; <?= e(__('auth.back_to_login')) ?></a></p>
</div>
