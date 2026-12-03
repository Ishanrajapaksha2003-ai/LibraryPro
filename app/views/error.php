<div class="error-page">
  <div class="code"><?= e($title) ?></div>
  <h1><?= e($message) ?></h1>
  <p class="muted"><?php
    if ($title === '403') echo 'Your account does not have access to this page. Ask an administrator if you need it.';
    elseif ($title === '404') echo 'The link may be old or mistyped. Check the address or go back to the dashboard.';
    elseif ($detail !== '' && $title === '400') echo e($detail);
    else echo 'Something went wrong on our side. Try again, and tell the librarian if it keeps happening.';
  ?></p>
  <p><a class="btn" href="<?= e(url('dashboard/index')) ?>">Back to dashboard</a></p>
</div>
