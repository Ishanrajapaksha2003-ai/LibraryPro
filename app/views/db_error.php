<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Database unavailable</title><link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>"></head>
<body><div class="auth-wrap"><div class="card" style="max-width:560px">
  <h1>Cannot reach the database</h1>
  <p>The application could not connect to <strong><?= e(config('db_driver')) ?></strong>.</p>
  <ol>
    <li>Open the <strong>XAMPP Control Panel</strong> and start <strong>Apache</strong> and <strong>MySQL</strong>.</li>
    <li>Check <code>config/config.php</code> (host <code><?= e(config('db_host')) ?></code>, user <code><?= e(config('db_user')) ?></code>).</li>
    <li>Reload this page - the database <code><?= e(config('db_name')) ?></code> is created automatically.</li>
  </ol>
  <div class="hint"><strong>Technical detail:</strong> <?= e($dbError ?? '') ?></div>
</div></div></body></html>
