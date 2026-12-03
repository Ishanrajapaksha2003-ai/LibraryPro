<?php /** HTML e-mail template. Variables: $subject, $bodyHtml, $actionUrl (optional), $actionLabel */ ?>
<!doctype html>
<html><head><meta charset="utf-8"><title><?= e($subject) ?></title></head>
<body style="margin:0;background:#f6f3ec;font-family:Segoe UI,Arial,sans-serif;color:#1d2733">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f6f3ec;padding:24px 0"><tr><td align="center">
  <table role="presentation" width="560" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border:1px solid #e2ddd1;border-radius:10px">
    <tr><td style="background:#1f4e5f;color:#ffffff;padding:16px 24px;border-radius:10px 10px 0 0;font-size:18px;font-weight:600">&#128218; <?= e(config('mail_from_name')) ?></td></tr>
    <tr><td style="padding:24px;font-size:15px;line-height:1.55">
      <?= $bodyHtml ?>
      <?php if (!empty($actionUrl)): ?>
        <p style="margin:24px 0 8px"><a href="<?= e($actionUrl) ?>" style="background:#c8553d;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-weight:600;display:inline-block"><?= e($actionLabel ?? 'Open') ?></a></p>
      <?php endif; ?>
    </td></tr>
    <tr><td style="padding:14px 24px;border-top:1px solid #e2ddd1;color:#667385;font-size:12px">You receive this message because you have an account at the library. Please do not reply to this automated e-mail.</td></tr>
  </table>
</td></tr></table>
</body></html>
