<?php
/**
 * JSON REST-style API. Same session cookie as the web UI; state-changing calls need the X-CSRF-Token header.
 * Business rules live in the models, so the API and the HTML pages can never disagree.
 */
class ApiController extends Controller
{
    private function needLogin(): array
    {
        $user = current_user();
        if (!$user) {
            api_error(401, 'Authentication required');
        }
        return $user;
    }

    private function needAdmin(): array
    {
        $user = $this->needLogin();
        if (!in_array($user['role'], User::STAFF_ROLES, true)) {
            api_error(403, 'Staff access required');
        }
        return $user;
    }

    private function needPost(): void
    {
        if (!$this->isPost()) {
            api_error(405, 'Use POST for this endpoint');
        }
    }

    private static function bookJson(array $b): array
    {
        return [
            'id' => (int) $b['id'], 'isbn' => $b['isbn'], 'title' => $b['title'], 'author' => $b['author'],
            'publisher' => $b['publisher'], 'year' => $b['year'] !== null ? (int) $b['year'] : null,
            'category' => $b['category_name'], 'total_copies' => (int) $b['total_copies'],
            'available_copies' => (int) $b['available_copies'], 'description' => $b['description'],
            'cover_url' => BookCover::url($b['cover_image'] ?? null),
        ];
    }

    private static function loanJson(array $l): array
    {
        return [
            'id' => (int) $l['id'], 'book_id' => (int) $l['book_id'], 'title' => $l['title'], 'member' => $l['full_name'],
            'borrowed_at' => $l['borrowed_at'], 'due_date' => $l['due_date'], 'returned_at' => $l['returned_at'],
            'status' => $l['status'], 'overdue_days' => $l['overdue_days'], 'fine' => (float) $l['current_fine'],
            'fine_paid' => (bool) $l['fine_paid'], 'renewals' => (int) $l['renewals'],
        ];
    }

    private function outcome(bool $ok, string $message, array $extra = []): void
    {
        if (!$ok) {
            api_error(422, $message);
        }
        json_response(['ok' => true, 'message' => $message] + $extra);
    }

    // ---- authentication --------------------------------------------------
    public function login(): void
    {
        $this->needPost();
        if (stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) {
            api_error(415, 'Send JSON: {"email": "...", "password": "..."}');
        }
        $email = (string) ($_POST['email'] ?? '');
        $wait = RateLimiter::loginLockedFor($email);
        if ($wait > 0) {
            header('Retry-After: ' . $wait);
            api_error(429, 'Too many failed attempts. Try again later.', null, ['retry_after' => $wait]);
        }
        $user = User::authenticate($email, (string) ($_POST['password'] ?? ''));
        if (!$user) {
            RateLimiter::loginFailed($email);
            Audit::log('auth.login_failed', 'user', null, $email);
            api_error(401, 'Invalid credentials', 'invalid_credentials');
        }
        if ($user['totp_enabled']) {
            $otp = (string) ($_POST['otp'] ?? '');
            if ($otp === '') {
                api_error(401, 'This account uses two-factor authentication: send the "otp" field.', 'otp_required');
            }
            if (RateLimiter::tooMany('twofa', 'user' . $user['id'] . '|' . client_ip(), 5, 900) || !User::checkSecondFactor($user, $otp)) {
                RateLimiter::hit('twofa', 'user' . $user['id'] . '|' . client_ip());
                api_error(401, 'Invalid one-time code', 'invalid_otp');
            }
        }
        RateLimiter::loginSucceeded($email);
        session_regenerate_id(true);
        $_SESSION['user_id'] = (int) $user['id'];
        $GLOBALS['current_user'] = $user;
        Audit::log('auth.login', 'user', (int) $user['id'], $user['email'] . ' (api)');
        json_response(['user' => ['id' => (int) $user['id'], 'name' => $user['full_name'], 'role' => $user['role']], 'csrf_token' => csrf_token()]);
    }

    public function isbn(): void
    {
        $this->needAdmin();
        $result = Isbn::lookup($this->input('isbn'));
        if (!$result['ok']) {
            api_error(422, (string) ($result['message'] ?? 'Lookup failed'), 'isbn_lookup_failed');
        }
        json_response($result);
    }

    /** OpenAPI 3 description of this API (machine readable, import into Postman / Swagger UI). */
    public function openapi(): void
    {
        json_response(OpenApi::spec());
    }

    /** Swagger UI page for the spec above. */
    public function swagger(): void
    {
        $this->requireAdmin();
        $this->render('api/swagger');
    }

    public function logout(): void
    {
        $this->needPost();
        $this->needLogin();
        Audit::log('auth.logout', 'user', (int) current_user()['id'], '(api)');
        session_unset();
        json_response(['ok' => true]);
    }

    public function me(): void
    {
        $u = $this->needLogin();
        json_response([
            'id' => (int) $u['id'], 'name' => $u['full_name'], 'email' => $u['email'], 'role' => $u['role'],
            'member_code' => member_code((int) $u['id']), 'csrf_token' => csrf_token(),
            'unread_notifications' => Notification::unreadCount((int) $u['id']),
        ]);
    }

    // ---- catalogue ------------------------------------------------------------
    public function books(): void
    {
        $this->needLogin();
        $page = max(1, $this->intParam('page') ?? 1);
        $perPage = min(50, max(1, $this->intParam('per_page') ?? (int) config('per_page')));
        [$rows, $total] = Book::search($this->input('q'), $this->intParam('category'), $this->input('availability'), $page, $perPage);
        json_response([
            'data' => array_map([self::class, 'bookJson'], $rows),
            'meta' => api_meta($page, $perPage, $total),
        ]);
    }

    public function book(): void
    {
        $this->needLogin();
        $book = Book::find($this->intParam('id') ?? 0);
        if (!$book) {
            api_error(404, 'Book not found');
        }
        json_response(self::bookJson($book));
    }

    // ---- circulation --------------------------------------------------------------
    public function myLoans(): void
    {
        $u = $this->needLogin();
        $perPage = min(50, max(1, $this->intParam('per_page') ?? (int) config('per_page')));
        [$rows, $page, , $total] = paginate(Loan::search((int) $u['id'], $this->input('status')), max(1, $this->intParam('page') ?? 1), $perPage);
        json_response(['data' => array_map([self::class, 'loanJson'], $rows), 'meta' => api_meta($page, $perPage, $total)]);
    }

    public function borrow(): void
    {
        $this->needPost();
        $u = $this->needLogin();
        $userId = in_array($u['role'], User::STAFF_ROLES, true) ? ($this->intParam('user_id') ?? 0) : (int) $u['id'];
        [$ok, $msg] = Loan::borrow($userId, $this->intParam('book_id') ?? 0);
        $this->outcome($ok, $msg);
    }

    public function renew(): void
    {
        $this->needPost();
        $u = $this->needLogin();
        $loan = Loan::find($this->intParam('id') ?? 0);
        if (!$loan) {
            api_error(404, 'Loan not found');
        }
        if (!in_array($u['role'], User::STAFF_ROLES, true) && (int) $loan['user_id'] !== (int) $u['id']) {
            api_error(403, 'Not your loan');
        }
        [$ok, $msg] = Loan::renew((int) $loan['id']);
        $this->outcome($ok, $msg);
    }

    public function returnBook(): void
    {
        $this->needPost();
        $this->needAdmin();
        [$ok, $msg] = Loan::returnBook($this->intParam('id') ?? 0);
        $this->outcome($ok, $msg);
    }

    public function reserve(): void
    {
        $this->needPost();
        $u = $this->needLogin();
        if ($u['role'] !== 'member') {
            api_error(403, 'Only members can reserve books');
        }
        [$ok, $msg] = Reservation::create((int) $u['id'], $this->intParam('book_id') ?? 0);
        $this->outcome($ok, $msg);
    }

    // ---- notifications ---------------------------------------------------------------
    public function notifications(): void
    {
        $u = $this->needLogin();
        $rows = Notification::recent((int) $u['id'], 15);
        json_response([
            'unread' => Notification::unreadCount((int) $u['id']),
            'data' => array_map(fn($n) => [
                'id' => (int) $n['id'], 'type' => $n['type'], 'title' => $n['title'], 'message' => $n['message'],
                'link' => $n['link'], 'is_read' => (bool) $n['is_read'], 'created_at' => $n['created_at'], 'ago' => time_ago($n['created_at']),
            ], $rows),
        ]);
    }

    public function markRead(): void
    {
        $this->needPost();
        $u = $this->needLogin();
        Notification::markRead((int) $u['id'], $this->intParam('id'));
        json_response(['ok' => true, 'unread' => Notification::unreadCount((int) $u['id'])]);
    }

    // ---- admin analytics ----------------------------------------------------------------
    public function stats(): void
    {
        $this->needAdmin();
        json_response(Analytics::kpis());
    }

    public function analytics(): void
    {
        $this->needAdmin();
        json_response(Analytics::all());
    }

    public function docs(): void
    {
        $this->requireAdmin();
        $this->render('api/docs');
    }
}
