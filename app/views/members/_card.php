<div class="member-card">
  <div class="mc-head">&#128218; Library Management System</div>
  <div class="mc-name"><?= e($member['full_name']) ?></div>
  <div class="mc-meta"><?= e($member['email']) ?></div>
  <?= Barcode::code39Svg(member_code((int) $member['id']), 54, 2) ?>
  <div class="mc-code"><?= e(member_code((int) $member['id'])) ?></div>
</div>
