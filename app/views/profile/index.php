<?php $title = 'Profile'; $me = current_user(); ?>
<div class="page-head"><h1>My profile</h1></div>
<section class="panel photo-panel"><header><h2>Profile photo</h2></header>
  <form method="post" action="<?= e(url('profile/photo')) ?>" enctype="multipart/form-data" class="photo-form" novalidate><?= csrf_field() ?>
    <div class="photo-preview" id="photo-preview"><?php if ($img = Avatar::url($me['avatar'] ?? null)): ?><img src="<?= e($img) ?>" alt="Your profile photo" width="120" height="120"><?php else: ?><span class="avatar-big <?= e(spine_class($me['full_name'])) ?>" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($me['full_name'], 0, 1))) ?></span><?php endif; ?></div>
    <div class="stack">
      <div><label for="photo">Choose a picture</label>
        <input id="photo" type="file" name="photo" accept="image/jpeg,image/png,image/webp,image/gif">
        <div class="small muted">JPEG, PNG, WebP or GIF, up to 4 MB. It is cropped to a square.</div></div>
      <div class="actions-row"><button class="btn" type="submit">Save photo</button>
        <?php if ($img): ?><button class="btn ghost" type="submit" name="remove_photo" value="1">Remove photo</button><?php endif; ?></div>
    </div>
  </form></section>
<div class="grid cols-2">
  <section class="panel"><header><h2>Personal details</h2></header>
    <form method="post" action="<?= e(url('profile/index')) ?>" class="stack" novalidate><?= csrf_field() ?>
      <label for="email">Email</label><input id="email" type="email" value="<?= e($me['email']) ?>" disabled>
      <label for="full_name">Full name</label><input id="full_name" type="text" name="full_name" value="<?= e($me['full_name']) ?>" required>
      <label for="phone">Phone</label><input id="phone" type="text" name="phone" value="<?= e($me['phone']) ?>">
      <p style="margin-top:16px"><button class="btn" type="submit">Save changes</button></p>
    </form></section>
  <section class="panel"><header><h2>Change password</h2></header>
    <form method="post" action="<?= e(url('profile/password')) ?>" class="stack" novalidate><?= csrf_field() ?>
      <label for="current">Current password</label><input id="current" type="password" name="current" required>
      <label for="new">New password</label><input id="new" type="password" name="new" required>
      <label for="confirm">Confirm new password</label><input id="confirm" type="password" name="confirm" required>
      <p style="margin-top:16px"><button class="btn" type="submit">Update password</button></p>
    </form></section>
</div>
<section class="panel"><header><h2>Security</h2></header>
  <p class="muted">Two-factor authentication: <strong><?= $me['totp_enabled'] ? 'on' : 'off' ?></strong>. Create personal API tokens for scripts.</p>
  <a class="btn ghost" href="<?= e(url('profile/security')) ?>">Manage 2FA &amp; API tokens</a></section>
<?php if ($me['role'] === 'member'): $member = $me; ?>
<section class="panel"><header><h2>My library card</h2></header><p class="muted small">Show this barcode at the desk to borrow books.</p>
  <?php require BASE_PATH . '/app/views/members/_card.php'; ?></section>
<?php endif; ?>
