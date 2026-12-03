<?php
/** FR1 - Registration, login (with rate limiting and optional 2FA), password reset and logout. */
class AuthController extends Controller
{
    private function finishLogin(array $user, string $note = '', bool $remember = false): void
    {
        session_regenerate_id(true);
        unset($_SESSION['2fa']);
        if ($remember) {
            remember_session();
        }
        $_SESSION['user_id'] = (int) $user['id'];
        $GLOBALS['current_user'] = $user;
        Audit::log('auth.login', 'user', (int) $user['id'], $user['email'] . $note);
        flash('success', 'Welcome back, ' . $user['full_name'] . '!');
        redirect(url('dashboard/index'));
    }

    private function tooManyAttempts(int $seconds): void
    {
        http_response_code(429);
        header('Retry-After: ' . $seconds);
        flash('danger', 'Too many failed attempts. Please try again in ' . max(1, (int) ceil($seconds / 60)) . ' minute(s).');
    }

    public function login(): void
    {
        if (current_user()) {
            redirect(url('dashboard/index'));
        }
        $email = '';
        if ($this->isPost()) {
            $email = $this->input('email');
            $wait = RateLimiter::loginLockedFor($email);
            if ($wait > 0) {
                Audit::log('auth.login_blocked', 'user', null, $email);
                $this->tooManyAttempts($wait);
                $this->render('auth/login', compact('email'), 'layout_public');
                return;
            }
            $user = User::authenticate($email, $_POST['password'] ?? '');
            if ($user) {
                RateLimiter::loginSucceeded($email);
                if ($user['totp_enabled']) {
                    session_regenerate_id(true);
                    $_SESSION['2fa'] = ['id' => (int) $user['id'], 'at' => time(), 'remember' => !empty($_POST['remember'])];
                    redirect(url('auth/twofactor'));
                }
                $this->finishLogin($user, '', !empty($_POST['remember']));
            }
            RateLimiter::loginFailed($email);
            Audit::log('auth.login_failed', 'user', null, $email);
            flash('danger', 'Invalid email or password, or the account is deactivated.');
            http_response_code(401);
        }
        $this->render('auth/login', compact('email'), 'layout_public');
    }

    /** Step 1 of "Continue with Google": send the browser to Google with an anti-forgery state value. */
    public function google(): void
    {
        if (!GoogleAuth::enabled()) {
            flash('info', __('auth.google_off'));
            redirect(url('auth/login'));
        }
        $_SESSION['google_state'] = bin2hex(random_bytes(16));
        redirect(GoogleAuth::authorizeUrl($_SESSION['google_state']));
    }

    /** Step 2: Google sends the person back with ?code=...&state=... */
    public function googleCallback(): void
    {
        if (!GoogleAuth::enabled()) {
            flash('info', __('auth.google_off'));
            redirect(url('auth/login'));
        }
        $state = (string) ($_SESSION['google_state'] ?? '');
        unset($_SESSION['google_state']);
        $profile = null;
        if ($state !== '' && hash_equals($state, (string) ($_GET['state'] ?? '')) && !empty($_GET['code'])) {
            $profile = GoogleAuth::profileFromCode((string) $_GET['code']);
        }
        if (!$profile) {
            flash('danger', 'Google sign-in did not complete. Try again, or sign in with your email and password.');
            redirect(url('auth/login'));
        }
        $user = User::findByEmail($profile['email']);
        if (!$user) {
            [$id] = User::create($profile['name'], $profile['email'], bin2hex(random_bytes(16)), 'member');
            $user = $id ? User::find((int) $id) : null;
            Audit::log('auth.google_signup', 'user', $id ? (int) $id : null, $profile['email']);
        }
        if (!$user || !$user['is_active']) {
            flash('danger', 'This account is deactivated. Ask a librarian for help.');
            redirect(url('auth/login'));
        }
        if ($user['totp_enabled']) {
            session_regenerate_id(true);
            $_SESSION['2fa'] = ['id' => (int) $user['id'], 'at' => time(), 'remember' => false];
            redirect(url('auth/twofactor'));
        }
        $this->finishLogin($user, ' (google)');
    }

    /** Second step of sign-in for accounts with two-factor authentication. */
    public function twofactor(): void
    {
        $pending = $_SESSION['2fa'] ?? null;
        if (!$pending || $pending['at'] < time() - 300) {
            unset($_SESSION['2fa']);
            flash('warning', 'Please sign in again.');
            redirect(url('auth/login'));
        }
        $user = User::find((int) $pending['id']);
        if (!$user || !$user['is_active']) {
            unset($_SESSION['2fa']);
            redirect(url('auth/login'));
        }
        if ($this->isPost()) {
            $key = 'user' . $user['id'] . '|' . client_ip();
            if (RateLimiter::tooMany('twofa', $key, 5, 900)) {
                $this->tooManyAttempts(RateLimiter::retryAfter('twofa', $key, 900));
            } else {
                $how = User::checkSecondFactor($user, (string) ($_POST['code'] ?? ''));
                if ($how) {
                    RateLimiter::clear('twofa', $key);
                    $this->finishLogin(User::find((int) $user['id']), $how === 'recovery' ? ' (recovery code)' : ' (2FA)', !empty($pending['remember']));
                }
                RateLimiter::hit('twofa', $key);
                Audit::log('auth.2fa_failed', 'user', (int) $user['id']);
                flash('danger', 'That code is not valid. Try the next code from your app, or use a recovery code.');
                http_response_code(401);
            }
        }
        $this->render('auth/twofactor', ['email' => $user['email']], 'layout_public');
    }

    public function forgot(): void
    {
        if (current_user()) {
            redirect(url('profile/index'));
        }
        if ($this->isPost()) {
            $email = strtolower($this->input('email'));
            $keys = ['email:' . $email, 'ip:' . client_ip()];
            $limited = RateLimiter::tooMany('reset', $keys[0], (int) config('reset_max_requests'), 3600)
                    || RateLimiter::tooMany('reset', $keys[1], (int) config('reset_max_requests') * 3, 3600);
            foreach ($keys as $k) {
                RateLimiter::hit('reset', $k);
            }
            $user = !$limited && filter_var($email, FILTER_VALIDATE_EMAIL) ? User::findByEmail($email) : null;
            if ($user && $user['is_active']) {
                $token = PasswordReset::create((int) $user['id']);
                $link = url('auth/reset', ['token' => $token]);
                Mailer::send((int) $user['id'], $user['email'], '[Library] Reset your password',
                    "Dear {$user['full_name']},\n\nWe received a request to reset your password. The link below works once and expires in "
                    . (int) config('reset_ttl_min') . " minutes:\n\n" . Mailer::absoluteUrl($link)
                    . "\n\nIf you did not ask for this, you can ignore this e-mail - your password stays the same.", $link);
                Audit::log('auth.reset_requested', 'user', (int) $user['id']);
            }
            // identical answer whether or not the address exists (no account enumeration)
            flash('info', 'If that e-mail address belongs to an account, a reset link is on its way.');
            redirect(url('auth/forgot'));
        }
        $this->render('auth/forgot', [], 'layout_public');
    }

    public function reset(): void
    {
        $token = $this->input('token');
        if (!PasswordReset::find($token)) {
            flash('danger', 'This reset link is invalid or has expired. Please request a new one.');
            redirect(url('auth/forgot'));
        }
        if ($this->isPost()) {
            $password = $_POST['password'] ?? '';
            if (strlen($password) < 8) {
                flash('danger', 'Password must be at least 8 characters.');
            } elseif ($password !== ($_POST['confirm'] ?? '')) {
                flash('danger', 'Passwords do not match.');
            } elseif (PasswordReset::consume($token, $password)) {
                flash('success', 'Password updated. You can sign in now.');
                redirect(url('auth/login'));
            } else {
                flash('danger', 'This reset link is no longer valid.');
                redirect(url('auth/forgot'));
            }
        }
        $this->render('auth/reset', compact('token'), 'layout_public');
    }

    public function register(): void
    {
        if (current_user()) {
            redirect(url('dashboard/index'));
        }
        $form = ['full_name' => '', 'email' => '', 'phone' => ''];
        if ($this->isPost()) {
            foreach ($form as $k => $_) {
                $form[$k] = $this->input($k);
            }
            $password = $_POST['password'] ?? '';
            $errors = User::validate($form['full_name'], $form['email'], $password);
            if ($password !== ($_POST['confirm'] ?? '')) {
                $errors[] = 'Passwords do not match.';
            }
            if (!$errors) {
                [$id, $err] = User::create($form['full_name'], $form['email'], $password, 'member', $form['phone']);
                if ($err) {
                    $errors[] = $err;
                } else {
                    session_regenerate_id(true);
                    $_SESSION['user_id'] = $id;
                    flash('success', 'Account created. Welcome to the library!');
                    redirect(url('dashboard/index'));
                }
            }
            foreach ($errors as $error) {
                flash('danger', $error);
            }
        }
        $this->render('auth/register', compact('form'), 'layout_public');
    }

    public function logout(): void
    {
        $this->requirePost();
        Audit::log('auth.logout', 'user', (int) (current_user()['id'] ?? 0));
        session_unset();
        session_regenerate_id(true);
        flash('info', 'You have been signed out.');
        redirect(url('auth/login'));
    }
}
