<?php $title = 'Redirecting to the payment page'; ?>
<div class="card auth-card"><h1>Redirecting...</h1>
  <p class="muted">Taking you to the secure payment page. If nothing happens, press the button.</p>
  <form id="gw" method="post" action="<?= e($action) ?>">
    <?php foreach ($fields as $k => $v): ?><input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>"><?php endforeach; ?>
    <button class="btn" type="submit">Continue to payment</button>
  </form></div>
<script nonce="<?= e(csp_nonce()) ?>">document.getElementById('gw').submit();</script>
