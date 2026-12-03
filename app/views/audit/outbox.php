<?php $title = 'E-mail outbox'; ?>
<div class="page-head"><div><h1>E-mail outbox &amp; reminders</h1>
  <div class="muted">Reminders go out <?= e(config('reminder_days')) ?> day(s) before the due date and once when a loan becomes overdue.
  Mode: <strong><?= e(['log' => 'logging only (no mail server needed)', 'mail' => 'sending with PHP mail()', 'smtp' => 'sending through SMTP (' . config('smtp_host') . ')'][config('mail_driver')] ?? config('mail_driver')) ?></strong></div></div>
  <?= post_button(url('audit/runReminders'), 'Run reminders now', 'btn accent') ?></div>
<div class="card"><table><thead><tr><th>When</th><th>To</th><th>Subject</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($mails as $m): ?>
    <tr><td class="small"><?= e($m['created_at']) ?></td><td><?= e($m['to_email']) ?></td>
      <td><details><summary><?= e($m['subject']) ?></summary><pre class="mailbody"><?= e($m['body']) ?></pre></details></td>
      <td><span class="badge <?= $m['status'] === 'failed' ? 'danger' : 'ok' ?>"><?= e($m['status']) ?></span></td></tr>
  <?php endforeach; ?>
  <?php if (!$mails): ?><tr><td colspan="4" class="empty">No e-mails yet. Press "Run reminders now".</td></tr><?php endif; ?>
  </tbody></table></div>
