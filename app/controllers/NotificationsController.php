<?php
/** Full notification list (the bell shows the latest few). */
class NotificationsController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        $uid = (int) current_user()['id'];
        $items = Notification::recent($uid, 100);
        $this->render('notifications/index', compact('items'));
    }

    public function read(): void
    {
        $this->requireLogin();
        $this->requirePost();
        Notification::markRead((int) current_user()['id'], $this->intParam('id'));
        redirect(url('notifications/index'));
    }
}
