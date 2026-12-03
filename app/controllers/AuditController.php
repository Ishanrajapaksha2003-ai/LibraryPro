<?php
/** Admin-only: audit trail, e-mail outbox and the reminder job. */
class AuditController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $action = $this->input('action');
        $q = $this->input('q');
        $page = max(1, $this->intParam('page') ?? 1);
        $perPage = 15;
        [$rows, $total] = Audit::search($action, $q, $page, $perPage);
        $this->render('audit/index', [
            'rows' => $rows, 'total' => $total, 'action' => $action, 'q' => $q, 'page' => $page,
            'pages' => max(1, (int) ceil($total / $perPage)), 'actions' => Audit::actions(),
        ]);
    }

    public function outbox(): void
    {
        $this->requireAdmin();
        $this->render('audit/outbox', ['mails' => Mailer::recent(50), 'mailEnabled' => (config('mail_driver') !== 'log')]);
    }

    public function runReminders(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $r = Reminder::run();
        flash('success', "Reminders sent: {$r['due_soon']} due-soon, {$r['overdue']} overdue.");
        redirect(url('audit/outbox'));
    }
}
