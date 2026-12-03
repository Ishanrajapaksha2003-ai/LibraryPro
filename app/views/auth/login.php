<?php $title = 'Login'; ?>
<div class="card auth-card">
  <span class="auth-lock" aria-hidden="true"><?= icon('lock') ?></span>
  <h1><?= e(__('auth.welcome')) ?></h1>
  <p class="auth-sub"><?= e(__('auth.welcome_sub')) ?></p>
  <?php foreach (take_flashes() as [$cat, $msg]): ?><div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div><?php endforeach; ?>
  <form method="post" action="<?= e(url('auth/login')) ?>" class="stack" novalidate>
    <?= csrf_field() ?>
    <div class="field">
      <label class="sr-only" for="email"><?= e(__('auth.email')) ?></label>
      <div class="control"><?= icon('user') ?><input id="email" type="email" name="email" value="<?= e($email) ?>" placeholder="<?= e(__('auth.email')) ?>" autocomplete="username" required autofocus></div>
    </div>
    <div class="field">
      <label class="sr-only" for="password"><?= e(__('auth.password')) ?></label>
      <div class="control"><?= icon('lock') ?><input id="password" type="password" name="password" placeholder="<?= e(__('auth.password')) ?>" autocomplete="current-password" required>
        <button type="button" class="reveal" data-reveal="password" aria-pressed="false" aria-label="<?= e(__('auth.show_password')) ?>" data-show="<?= e(__('auth.show_password')) ?>" data-hide="<?= e(__('auth.hide_password')) ?>"><?= icon('eye-off') ?><?= icon('eye') ?></button></div>
    </div>
    <div class="auth-row">
      <label class="check"><input type="checkbox" name="remember" value="1"> <?= e(__('auth.remember')) ?></label>
      <a href="<?= e(url('auth/forgot')) ?>"><?= e(__('auth.forgot')) ?></a>
    </div>
    <button class="btn auth-submit" type="submit"><?= icon('login') ?><?= e(__('auth.login')) ?></button>
  </form>
  <p class="auth-or"><span><?= e(__('auth.or')) ?></span></p>
  <a class="btn ghost auth-google" href="<?= e(url('auth/google')) ?>"><svg class="g" viewBox="0 0 48 48" aria-hidden="true"><path fill="#4285F4" d="M45.1 24.5c0-1.6-.1-3.1-.4-4.5H24v8.5h11.8c-.5 2.7-2 5-4.3 6.5v5.4h7c4.1-3.8 6.6-9.4 6.6-15.9z"/><path fill="#34A853" d="M24 46c5.9 0 10.9-2 14.5-5.3l-7-5.4c-2 1.3-4.5 2.1-7.5 2.1-5.8 0-10.7-3.9-12.4-9.1H4.4v5.6C8 41.1 15.4 46 24 46z"/><path fill="#FBBC05" d="M11.6 28.3c-.4-1.3-.7-2.7-.7-4.3s.3-2.9.7-4.3v-5.6H4.4C2.9 17.1 2 20.4 2 24s.9 6.9 2.4 9.9l7.2-5.6z"/><path fill="#EA4335" d="M24 10.6c3.3 0 6.2 1.1 8.5 3.3l6.3-6.3C34.9 4.1 29.9 2 24 2 15.4 2 8 6.9 4.4 14.1l7.2 5.6C13.3 14.5 18.2 10.6 24 10.6z"/></svg><?= e(__('auth.google')) ?></a>
  <p class="auth-alt"><?= e(__('auth.new_member')) ?> <a href="<?= e(url('auth/register')) ?>"><?= e(__('auth.create_account')) ?></a></p>
  <?php if (config('demo_mode')): ?>
  <div class="hint"><strong><?= e(__('auth.demo_accounts')) ?></strong>
    <div>Admin: <code>admin@library.lk</code> / <code>Admin@123</code></div>
    <div>Librarian: <code>librarian@library.lk</code> / <code>Librarian@123</code></div>
    <div>Member: <code>nimal@example.com</code> / <code>Member@123</code></div></div>
  <?php endif; ?>
</div>
