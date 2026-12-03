<?php
/** FR4 - Member management (admin only). */
class MembersController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $q = $this->input('q');
        $role = $this->input('role');
        [$users, $page, $pages, $total] = paginate(User::search($q, $role ?: null), $this->intParam('page') ?? 1);
        $this->render('members/list', compact('users', 'q', 'role', 'page', 'pages', 'total'));
    }

    public function exportCsv(): void
    {
        $this->requireStaff();
        $rows = array_map(fn($u) => [$u['id'], member_code((int) $u['id']), $u['full_name'], $u['email'], $u['phone'] ?? '', $u['role'],
            $u['is_active'] ? 'active' : 'deactivated', $u['active_loans'], $u['created_at']], User::search($this->input('q'), $this->input('role') ?: null));
        Csv::send('members.csv', ['ID', 'Member code', 'Name', 'Email', 'Phone', 'Role', 'Status', 'Active loans', 'Created'], $rows);
    }

    public function create(): void
    {
        $this->requireStaff();
        $form = ['full_name' => '', 'email' => '', 'phone' => '', 'role' => 'member'];
        if ($this->isPost()) {
            foreach ($form as $k => $_) {
                $form[$k] = $this->input($k);
            }
            $password = $_POST['password'] ?? '';
            $errors = User::validate($form['full_name'], $form['email'], $password);
            if (!in_array($form['role'], is_admin() ? User::ROLES : ['member'], true)) {
                $errors[] = 'Invalid role (librarians can only create member accounts).';
            }
            if (!$errors) {
                [, $err] = User::create($form['full_name'], $form['email'], $password, $form['role'], $form['phone']);
                if (!$err) {
                    flash('success', 'Account created.');
                    redirect(url('members/index'));
                }
                $errors[] = $err;
            }
            foreach ($errors as $error) {
                flash('danger', $error);
            }
        }
        $this->render('members/form', ['form' => $form, 'editing' => false, 'member' => null]);
    }

    public function detail(): void
    {
        $this->requireStaff();
        $id = $this->intParam('id') ?? 0;
        $member = User::find($id);
        if (!$member) {
            abort(404);
        }
        $this->render('members/detail', ['member' => $member, 'loans' => Loan::search($id), 'fines' => Loan::unpaidFines($id)]);
    }

    /** Printable member card with barcode. */
    public function card(): void
    {
        $this->requireStaff();
        $member = User::find($this->intParam('id') ?? 0);
        if (!$member) {
            abort(404);
        }
        $this->render('members/card', compact('member'));
    }

    public function edit(): void
    {
        $this->requireAdmin();
        $id = $this->intParam('id') ?? 0;
        $member = User::find($id);
        if (!$member) {
            abort(404);
        }
        $form = ['full_name' => $member['full_name'], 'email' => $member['email'], 'phone' => $member['phone'] ?? '', 'role' => $member['role']];
        if ($this->isPost()) {
            foreach ($form as $k => $_) {
                $form[$k] = $this->input($k);
            }
            $errors = User::validate($form['full_name'], $form['email'], null, false);
            if (!in_array($form['role'], User::ROLES, true)) {
                $errors[] = 'Invalid role.';
            }
            if ($id === (int) current_user()['id'] && $form['role'] !== 'admin') {
                $errors[] = 'You cannot remove your own administrator role.';
            }
            if (!$errors) {
                $err = User::update($id, $form['full_name'], $form['email'], $form['phone'], $form['role']);
                if (!$err) {
                    flash('success', 'Account updated.');
                    redirect(url('members/index'));
                }
                $errors[] = $err;
            }
            foreach ($errors as $error) {
                flash('danger', $error);
            }
        }
        $this->render('members/form', ['form' => $form, 'editing' => true, 'member' => $member]);
    }

    public function toggle(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = $this->intParam('id') ?? 0;
        $member = User::find($id);
        if (!$member) {
            abort(404);
        }
        if ($id === (int) current_user()['id']) {
            flash('danger', 'You cannot deactivate your own account.');
        } else {
            User::setActive($id, !$member['is_active']);
            flash('success', 'Account ' . ($member['is_active'] ? 'deactivated.' : 'activated.'));
        }
        redirect(url('members/index'));
    }

    public function delete(): void
    {
        $this->requireAdmin();
        $this->requirePost();
        $id = $this->intParam('id') ?? 0;
        if ($id === (int) current_user()['id']) {
            flash('danger', 'You cannot delete your own account.');
        } else {
            $err = User::delete($id);
            flash($err ? 'danger' : 'success', $err ?: 'Account deleted.');
        }
        redirect(url('members/index'));
    }
}
