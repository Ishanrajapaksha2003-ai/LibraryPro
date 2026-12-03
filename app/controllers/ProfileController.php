<?php
/** FR14 - Profile, password, two-factor authentication and API tokens. */
class ProfileController extends Controller
{
    public function index(): void
    {
        $this->requireLogin();
        if ($this->isPost()) {
            $name = $this->input('full_name');
            if (mb_strlen($name) < 3) {
                flash('danger', 'Full name must be at least 3 characters.');
            } else {
                User::updateProfile((int) current_user()['id'], $name, $this->input('phone'));
                flash('success', 'Profile updated.');
                redirect(url('profile/index'));
            }
        }
        $this->render('profile/index');
    }

    /** Upload or remove the profile photo (any signed-in account). */
    public function photo(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $id = (int) current_user()['id'];
        [$file, $err] = Avatar::store($_FILES['photo'] ?? null);
        if ($err) {
            flash('danger', $err);
        } elseif ($file) {
            User::setAvatar($id, $file);
            flash('success', 'Profile photo updated.');
        } elseif (!empty($_POST['remove_photo'])) {
            User::setAvatar($id, null);
            flash('success', 'Profile photo removed.');
        } else {
            flash('danger', 'Choose a picture first.');
        }
        redirect(url('profile/index'));
    }

    public function password(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $new = $_POST['new'] ?? '';
        if (!User::verifyPassword(current_user(), $_POST['current'] ?? '')) {
            flash('danger', 'Current password is incorrect.');
        } elseif (strlen($new) < 8) {
            flash('danger', 'New password must be at least 8 characters.');
        } elseif ($new !== ($_POST['confirm'] ?? '')) {
            flash('danger', 'New passwords do not match.');
        } else {
            User::changePassword((int) current_user()['id'], $new);
            flash('success', 'Password changed.');
        }
        redirect(url('profile/index'));
    }

    // ---- security: 2FA + API tokens ----------------------------------------------------
    public function security(): void
    {
        $this->requireLogin();
        $me = current_user();
        $setup = null;
        if (!$me['totp_enabled']) {
            if (empty($_SESSION['totp_setup'])) {
                $_SESSION['totp_setup'] = Totp::generateSecret();
            }
            $setup = ['secret' => $_SESSION['totp_setup'], 'uri' => Totp::uri($_SESSION['totp_setup'], $me['email'])];
        }
        $this->render('profile/security', [
            'setup' => $setup,
            'recovery' => take_recovery_codes(),
            'tokens' => ApiToken::forUser((int) $me['id']),
            'newToken' => take_new_token(),
            'codesLeft' => User::recoveryCodesLeft($me),
        ]);
    }

    public function totpEnable(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $me = current_user();
        $secret = (string) ($_SESSION['totp_setup'] ?? '');
        $step = $secret !== '' ? Totp::verify($secret, (string) ($_POST['code'] ?? '')) : null;
        if ($me['totp_enabled'] || $step === null) {
            flash('danger', 'That code is not correct. Check the secret in your app and try again.');
        } else {
            $codes = User::newRecoveryCodes();
            User::enableTotp((int) $me['id'], $secret, $codes, $step);
            unset($_SESSION['totp_setup']);
            $_SESSION['recovery_codes'] = $codes;
            flash('success', 'Two-factor authentication is on. Save your recovery codes now.');
        }
        redirect(url('profile/security'));
    }

    public function totpDisable(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $me = current_user();
        if (!User::verifyPassword($me, $_POST['password'] ?? '') || !User::checkSecondFactor($me, (string) ($_POST['code'] ?? ''))) {
            flash('danger', 'Password or code is incorrect.');
        } else {
            User::disableTotp((int) $me['id']);
            flash('success', 'Two-factor authentication is off.');
        }
        redirect(url('profile/security'));
    }

    public function tokenCreate(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $name = $this->input('name');
        if ($name === '') {
            flash('danger', 'Give the token a name so you can recognise it later.');
        } else {
            $days = ctype_digit($this->input('days')) && (int) $this->input('days') > 0 ? min(365, (int) $this->input('days')) : null;
            $_SESSION['new_token'] = ApiToken::create((int) current_user()['id'], $name, $days);
            flash('success', 'Token created. Copy it now - it is shown only once.');
        }
        redirect(url('profile/security'));
    }

    public function tokenRevoke(): void
    {
        $this->requireLogin();
        $this->requirePost();
        flash(ApiToken::revoke($this->intParam('id') ?? 0, (int) current_user()['id']) ? 'success' : 'danger', 'Token revoked.');
        redirect(url('profile/security'));
    }

    public function language(): void
    {
        $this->requireLogin();
        $this->requirePost();
        $loc = $this->input('locale');
        if (in_array($loc, array_keys(I18n::locales()), true)) {
            User::setLocale((int) current_user()['id'], $loc);
            $_SESSION['locale'] = $loc;
        }
        redirect(safe_back($_POST['back'] ?? null, url('profile/index')));
    }
}
