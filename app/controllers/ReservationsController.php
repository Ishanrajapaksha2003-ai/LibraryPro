<?php
/** FR9 - Reserve unavailable books and manage the waiting queue. */
class ReservationsController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $isAdmin = is_staff();
        $reservations = $isAdmin ? Reservation::allOpen() : Reservation::forUser((int) current_user()['id']);
        $this->render('reservations/list', compact('reservations', 'isAdmin'));
    }

    public function reserve(): void
    {
        $this->requireLogin();
        $this->requirePost();
        if (current_user()['role'] !== 'member') {
            flash('danger', 'Only members can place reservations.');
            redirect(url('books/index'));
        }
        $bookId = $this->intParam('book_id') ?? 0;
        [$ok, $message] = Reservation::create((int) current_user()['id'], $bookId);
        flash($ok ? 'success' : 'danger', $message);
        redirect(url('books/detail', ['id' => $bookId]));
    }

    public function cancel(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = $this->intParam('id') ?? 0;
        $res = Reservation::find($id);
        if (!$res) {
            abort(404);
        }
        if (!is_staff() && (int) $res['user_id'] !== (int) current_user()['id']) {
            abort(403);
        }
        Reservation::cancel($id);
        flash('info', 'Reservation cancelled.');
        redirect(url('reservations/index'));
    }
}
