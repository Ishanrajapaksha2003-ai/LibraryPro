<?php $me = current_user(); $unread = Notification::unreadCount((int) $me['id']); $staff = is_staff(); ?>
<!doctype html>
<html lang="<?= e(I18n::current()) ?>">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title ?? 'Library') ?> · Library Management System</title>
<?php require __DIR__ . '/_head.php'; ?>
</head>
<body data-csrf="<?= e(csrf_token()) ?>">
<?php require __DIR__ . '/_icons.php'; ?>
<a class="skip" href="#main"><?= e(__('nav.skip')) ?></a>
<div class="shell">
  <aside class="sidebar"><div class="sidebar-inner">
    <div class="brand-row"><div class="brand"><span class="mark-img" aria-hidden="true"><img src="<?= e(asset('img/logo-dark.png')) ?>" alt="" width="64" height="46"></span>
        <span class="brand-name"><?= e(__('app.name')) ?><small><?= e(__('app.tagline')) ?></small></span></div>
      <button type="button" class="menu-btn" id="menu-btn" aria-label="<?= e(__('nav.menu')) ?>" aria-expanded="false" aria-controls="site-nav"><?= icon('menu') ?></button></div>
    <nav class="nav" id="site-nav" aria-label="<?= e(__('nav.main')) ?>">
      <?= nav_link('dashboard/index', __('nav.dashboard'), 'home', 'dashboard') ?>
      <?= nav_link('books/index', __('nav.books'), 'book', 'books') ?>
      <?php if ($staff): ?>
        <div class="label"><?= e(__('nav.circulation')) ?></div>
        <?= nav_link('loans/index', __('nav.loans'), 'swap', 'loans/index', 'loans/issueForm') ?>
        <?= nav_link('desk/index', __('nav.scan_desk'), 'scan', 'desk') ?>
        <?= nav_link('loans/overdue', __('nav.overdue'), 'clock-alert', 'loans/overdue') ?>
        <?= nav_link('payments/index', __('nav.payments'), 'card', 'payments') ?>
        <?= nav_link('reservations/index', __('nav.reservations'), 'bookmark', 'reservations') ?>
        <div class="label"><?= e(__('nav.administration')) ?></div>
        <?= nav_link('categories/index', __('nav.categories'), 'tag', 'categories') ?>
        <?= nav_link('members/index', __('nav.members'), 'users', 'members') ?>
        <?= nav_link('reports/index', __('nav.reports'), 'file', 'reports') ?>
        <?= nav_link('analytics/index', __('nav.analytics'), 'chart', 'analytics') ?>
        <?php if (is_admin()): ?>
        <?= nav_link('audit/index', __('nav.audit'), 'shield', 'audit/index') ?>
        <?= nav_link('audit/outbox', __('nav.outbox'), 'mail', 'audit/outbox') ?>
        <?= nav_link('api/docs', __('nav.api_docs'), 'code', 'api') ?>
        <?php endif; ?>
      <?php else: ?>
        <div class="label"><?= e(__('nav.my_library')) ?></div>
        <?= nav_link('loans/index', __('nav.my_loans'), 'swap', 'loans') ?>
        <?= nav_link('reservations/index', __('nav.my_reservations'), 'bookmark', 'reservations') ?>
        <?= nav_link('payments/index', __('nav.fines'), 'card', 'payments') ?>
      <?php endif; ?>
      <div class="label"><?= e(__('nav.account')) ?></div>
      <?= nav_link('profile/index', __('nav.profile'), 'user', 'profile') ?>
    </nav>
    <div class="userbox">
      <form method="post" action="<?= e(url('auth/logout')) ?>">
        <?= csrf_field() ?>
        <button class="logout" type="submit"><?= icon('logout') ?><span><?= e(__('nav.sign_out')) ?></span></button>
      </form>
      <div class="side-art" aria-hidden="true">
        <svg viewBox="0 0 120 84" width="120" height="84"><g stroke="#8b8af5" stroke-width="2" stroke-linejoin="round"><path d="M16 62l44-10 44 10-44 12z" fill="#4542b6"/><path d="M16 62v8l44 12 44-12v-8" fill="#322fa0"/><path d="M22 46l38-9 38 9-38 10z" fill="#5c5be9"/><path d="M22 46v8l38 10 38-10v-8" fill="#3f3cc0"/><path d="M30 31l30-7 30 7-30 8z" fill="#7a79f0"/><path d="M30 31v6l30 8 30-8v-6" fill="#5c5be9"/></g></svg>
        <p class="motto"><?= e(__('app.motto')) ?></p>
      </div>
    </div>
  </div></aside>
  <main class="main" id="main" tabindex="-1">
    <div class="topbar">
      <?php $first = explode(' ', trim($me['full_name']))[0]; ?>
      <div class="welcome">
        <?php if (!empty($welcome)): ?>
          <span class="wave" aria-hidden="true">👋</span>
          <div><h1><?= e(__('dash.welcome', ['name' => $first])) ?></h1><p><?= e(__('dash.tagline')) ?></p></div>
        <?php else: ?>
          <div><p class="hello"><?= e(__('dash.welcome', ['name' => $first])) ?></p></div>
        <?php endif; ?>
      </div>
      <div class="tools">
        <nav class="langs" aria-label="<?= e(__('nav.language')) ?>">
          <?php foreach (I18n::locales() as $code => $label): ?><a href="<?= e(lang_url($code)) ?>" class="<?= I18n::current() === $code ? 'on' : '' ?>" hreflang="<?= e($code) ?>"<?= I18n::current() === $code ? ' aria-current="true"' : '' ?>><?= e($label) ?></a><?php endforeach; ?>
        </nav>
        <button type="button" class="theme-btn" id="theme-btn" aria-label="<?= e(__('nav.theme')) ?>" title="<?= e(__('nav.theme')) ?>"><?= icon('contrast') ?></button>
        <div class="bell-wrap">
          <button type="button" id="bell" class="bell" aria-label="Notifications" aria-expanded="false" aria-controls="bell-panel">
            <?= icon('bell') ?><span id="bell-count" class="bell-count"<?= $unread ? '' : ' hidden' ?>><?= e($unread) ?></span></button>
          <div id="bell-panel" class="bell-panel" hidden>
            <div class="bell-head"><strong>Notifications</strong>
              <button type="button" id="bell-readall" class="linkbtn">Mark all read</button></div>
            <div id="bell-list" class="bell-list"><div class="empty small">Loading...</div></div>
            <div class="bell-foot"><a href="<?= e(url('notifications/index')) ?>">See all</a></div>
          </div>
        </div>
        <a class="me-chip" href="<?= e(url('profile/index')) ?>" aria-label="<?= e(__('nav.profile_menu')) ?>: <?= e($me['full_name']) ?>">
          <?php if ($myPhoto = Avatar::url($me['avatar'] ?? null)): ?><img class="avatar" src="<?= e($myPhoto) ?>" alt="" width="44" height="44">
          <?php else: ?><span class="avatar <?= e(spine_class($me['full_name'])) ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></span><?php endif; ?><?= icon('chevron-down') ?></a>
      </div>
    </div>
    <div id="page-region">
      <?php foreach (take_flashes() as [$cat, $msg]): ?>
        <div class="flash <?= e($cat) ?>" role="<?= $cat === 'danger' ? 'alert' : 'status' ?>"><?= e($msg) ?></div>
      <?php endforeach; ?>
      <?= $content ?>
    </div>
  </main>
</div>
<script src="<?= e(asset('js/charts.js')) ?>" defer></script>
<script src="<?= e(asset('js/app.js')) ?>" defer></script>
</body>
</html>
