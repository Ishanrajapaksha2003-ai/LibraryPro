<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Library') ?> · <?= e(__('app.tagline')) ?></title>
<?php require __DIR__ . '/_head.php'; ?>
</head>
<body>
<?php require __DIR__ . '/_icons.php'; ?>
<a class="skip" href="#main"><?= e(__('nav.skip')) ?></a>
<div class="auth-tools">
  <nav class="langs" aria-label="<?= e(__('nav.language')) ?>">
    <?php foreach (I18n::locales() as $code => $label): ?><a href="<?= e(lang_url($code)) ?>" class="<?= I18n::current() === $code ? 'on' : '' ?>" hreflang="<?= e($code) ?>"<?= I18n::current() === $code ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
  </nav>
  <button type="button" class="theme-btn" id="theme-btn" aria-label="<?= e(__('nav.theme')) ?>" title="<?= e(__('nav.theme')) ?>"><?= icon('contrast') ?></button>
</div>
<?php if (config('demo_mode')): ?><div class="flash info" style="margin:0;border-radius:0" role="status">Demo mode: data is reset regularly. Do not enter real personal information.</div><?php endif; ?>
<div class="auth-wrap">
  <aside class="auth-aside">
    <div class="auth-brand">
      <img class="logo logo-light" src="<?= e(asset('img/logo.png')) ?>" alt="" width="520" height="367"><img class="logo logo-dark" src="<?= e(asset('img/logo-dark.png')) ?>" alt="" width="520" height="367">
      <p class="auth-product">Library Management <span>System</span></p>
      <p class="auth-words"><span></span><?= e(__('auth.tagline_words')) ?><span></span></p>
    </div>
    <p class="auth-quote">&ldquo;<?= e(__('auth.quote')) ?>&rdquo;</p>
  </aside>
  <main class="auth-main" id="main" tabindex="-1">
    <?= $content ?>
  </main>
</div>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
