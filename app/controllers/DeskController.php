<?php
/** Circulation desk: issue and return books by scanning (or typing) the member card and book barcodes. */
class DeskController extends Controller
{
    public function index(): void
    {
        $this->requireStaff();
        $this->render('desk/index', ['recent' => array_slice(Loan::search(), 0, 6)]);
    }

    public function issue(): void
    {
        $this->requireStaff();
        $this->requirePost();
        $memberId = parse_member_code($this->input('member_code'));
        $member = $memberId ? User::find($memberId) : null;
        $book = Book::findByIsbn($this->input('book_code'));
        if (!$member || $member['role'] !== 'member') {
            flash('danger', 'Member card not recognised. Scan the barcode on the card (format LM000123).');
        } elseif (!$book) {
            flash('danger', 'Book barcode not recognised.');
        } else {
            [$ok, $msg] = Loan::borrow((int) $member['id'], (int) $book['id']);
            flash($ok ? 'success' : 'danger', $ok ? $member['full_name'] . ': ' . $msg : $msg);
        }
        redirect(url('desk/index'));
    }

    public function receive(): void
    {
        $this->requireStaff();
        $this->requirePost();
        $book = Book::findByIsbn($this->input('book_code'));
        $memberId = parse_member_code($this->input('member_code'));
        $loan = $book ? Loan::openForBook((int) $book['id'], $memberId) : null;
        if (!$book) {
            flash('danger', 'Book barcode not recognised.');
        } elseif (!$loan) {
            flash('danger', "'{$book['title']}' is not currently on loan" . ($memberId ? ' to that member.' : '.'));
        } else {
            [$ok, $msg] = Loan::returnBook((int) $loan['id']);
            flash($ok ? 'success' : 'danger', $ok ? $loan['full_name'] . ': ' . $msg : $msg);
        }
        redirect(url('desk/index'));
    }
}
