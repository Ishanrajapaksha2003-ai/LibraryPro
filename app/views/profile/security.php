<?php $title = 'Security'; $me = current_user(); ?>
<div class="page-head"><div><div class="small"><a href="<?= e(url('profile/index')) ?>">Back to profile</a></div><h1>Security &amp; API tokens</h1></div></div>

<?php if ($recovery): ?>
<section class="panel" style="border-top-color:var(--warn)"><header><h2>Your recovery codes</h2></header>
  <p class="muted">Each code works <strong>once</strong> if you lose your phone. Store them somewhere safe. They are not shown again.</p>
  <pre class="code"><?= e(implode("\n", $recovery)) ?></pre></section>
<?php endif; ?>

<div class="grid cols-2">
  <section class="panel"><header><h2>Two-factor authentication</h2></header>
  <?php if ($me['totp_enabled']): ?>
    <p><span class="badge ok">On</span> Sign-in asks for a 6-digit code from your authenticator app. Recovery codes left: <strong><?= e($codesLeft) ?></strong>.</p>
    <form method="post" action="<?= e(url('profile/totpDisable')) ?>" class="stack"><?= csrf_field() ?>
      <label for="d_pw">Password</label><input id="d_pw" type="password" name="password" required>
      <label for="d_code">Authenticator or recovery code</label><input id="d_code" type="text" name="code" required autocomplete="one-time-code">
      <p style="margin-top:14px"><button class="btn danger" type="submit">Turn off 2FA</button></p></form>
  <?php else: ?>
    <p class="muted">Add a second step to sign-in with Google Authenticator, Microsoft Authenticator, Authy or any TOTP app.</p>
    <ol class="small">
      <li>In your app choose <em>Add account, then Enter a setup key</em>.</li>
      <li>Account: <code><?= e($me['email']) ?></code>. Key (time based):<br><code style="font-size:1.05rem;letter-spacing:.08em"><?= e(trim(chunk_split($setup['secret'], 4, ' '))) ?></code></li>
      <li>Enter the 6-digit code the app shows:</li>
    </ol>
    <form method="post" action="<?= e(url('profile/totpEnable')) ?>" class="stack"><?= csrf_field() ?>
      <label for="e_code">6-digit code</label><input id="e_code" type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required>
      <p style="margin-top:14px"><button class="btn" type="submit">Turn on 2FA</button></p></form>
    <details class="small"><summary>Setup link (otpauth://)</summary><code style="word-break:break-all"><?= e($setup['uri']) ?></code></details>
  <?php endif; ?>
  </section>

  <section class="panel"><header><h2>API tokens</h2></header>
    <p class="muted small">Use a token as <code>Authorization: Bearer lib_...</code> with the <a href="<?= e(url('api/swagger')) ?>">REST API</a>. Tokens have the same permissions as you. Revoke any you no longer use.</p>
    <?php if ($newToken): ?><div class="flash success">Your new token (copy it now): <br><code style="word-break:break-all"><?= e($newToken) ?></code></div><?php endif; ?>
    <form method="post" action="<?= e(url('profile/tokenCreate')) ?>" class="stack"><?= csrf_field() ?>
      <div class="row"><div><label for="t_name">Name</label><input id="t_name" type="text" name="name" placeholder="e.g. my script" required></div>
        <div><label for="t_days">Expires after (days, optional)</label><input id="t_days" type="number" name="days" min="1" max="365"></div></div>
      <p style="margin-top:14px"><button class="btn" type="submit">Create token</button></p></form>
    <table style="margin-top:12px"><thead><tr><th>Name</th><th>Created</th><th>Last used</th><th><span class="sr-only">Actions</span></th></tr></thead><tbody>
    <?php foreach ($tokens as $t): ?>
      <tr><td><?= e($t['name']) ?><?php if ($t['revoked_at']): ?> <span class="badge danger">revoked</span><?php elseif ($t['expires_at'] && $t['expires_at'] < date('Y-m-d H:i:s')): ?> <span class="badge warn">expired</span><?php endif; ?></td>
        <td class="small"><?= e(pretty_date($t['created_at'])) ?></td><td class="small"><?= $t['last_used_at'] ? e(time_ago($t['last_used_at'])) : 'never' ?></td>
        <td class="actions"><?php if (!$t['revoked_at']): ?><?= post_button(url('profile/tokenRevoke', ['id' => $t['id']]), 'Revoke', 'btn ghost small', 'Revoke this token?') ?><?php endif; ?></td></tr>
    <?php endforeach; ?>
    <?php if (!$tokens): ?><tr><td colspan="4" class="empty">No tokens yet. Create one above to call the API from a script.</td></tr><?php endif; ?>
    </tbody></table>
  </section>
</div>
