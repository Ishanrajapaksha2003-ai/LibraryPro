<?php
/** FR7 / FR8 / FR10 / FR13 - Borrow, return, renew, overdue tracking and fines. */
class LoansController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $status = $this->input('status');
        $q = $this->input('q');
        $isAdmin = is_staff();
        [$loans, $page, $pages, $total] = paginate(Loan::search($isAdmin ? null : (int) current_user()['id'], $status, $q), $this->intParam('page') ?? 1);
        $this->render('loans/list', compact('loans', 'status', 'q', 'isAdmin', 'page', 'pages', 'total'));
    }

    public function issueForm(): void
    {
        $this->requireStaff();
        [$books] = Book::search('', null, 'available', 1, 500);
        $this->render('loans/issue', ['members' => User::members(), 'books' => $books, 'selectedBook' => $this->intParam('book_id')]);
    }

    public function borrow(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $bookId = $this->intParam('book_id') ?? 0;
        if (is_staff()) {
            $userId = $this->intParam('user_id');
            if (!$userId) {
                flash('danger', 'Choose a member to issue the book to.');
                redirect(url('loans/issueForm'));
            }
        } else {
            $userId = (int) current_user()['id'];
        }
        [$ok, $message] = Loan::borrow($userId, $bookId);
        flash($ok ? 'success' : 'danger', $message);
        redirect($ok ? url('loans/index') : ($bookId ? url('books/detail', ['id' => $bookId]) : url('books/index')));
    }

    public function returnBook(): void
    {
        $this->requireStaff();
        $this->requirePost();
        [$ok, $message] = Loan::returnBook($this->intParam('id') ?? 0);
        flash($ok ? 'success' : 'danger', $message);
        redirect(safe_back($_POST['back'] ?? null, url('loans/index')));
    }

    public function renew(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = $this->intParam('id') ?? 0;
        $loan = Loan::find($id);
        if (!$loan) {
            abort(404);
        }
        if (!is_staff() && (int) $loan['user_id'] !== (int) current_user()['id']) {
            abort(403);
        }
        [$ok, $message] = Loan::renew($id);
        flash($ok ? 'success' : 'danger', $message);
        redirect(url('loans/index'));
    }

    public function overdue(): void
    {
        $this->requireStaff();
        $this->render('loans/overdue', ['overdue' => Loan::overdue(), 'unpaid' => Loan::unpaidFineLoans(), 'stats' => Loan::stats()]);
    }

    public function payFine(): void
    {
        $this->requireStaff();
        $this->requirePost();
        $raw = trim((string) ($_POST['amount'] ?? ''));
        [$ok, $msg] = Loan::payFine($this->intParam('id') ?? 0, $raw === '' ? null : (is_numeric($raw) ? (float) $raw : 0.0));
        flash($ok ? 'success' : 'danger', $msg);
        redirect(safe_back($_POST['back'] ?? null, url('loans/overdue')));
    }
}
