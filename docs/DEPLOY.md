# Deploying LibraryPro

## 1. Docker (local or any VPS)

```bash
docker compose up --build        # http://localhost:8080  (demo accounts are on the login page)
```

`DEMO_MODE=1` loads sample data on first start and shows a demo banner. For a real library set it to `0`, run the
installer at `/install.php` once, then remove or protect that file.

Daily reminders and reservation expiry: run `php bin/send_reminders.php` once a day (host cron,
or uncomment the `cron` service in `docker-compose.yml`).

## 2. Free live demo on Render

1. Push the repo to GitHub.
2. Render -> New -> Blueprint -> pick the repo (it reads `render.yaml`).
3. After the first deploy set `BASE_URL` to `https://<service>.onrender.com` and redeploy.
4. Put the URL in the README. The demo uses SQLite on the container disk, so data resets on restart - that is intended.

## 3. Shared hosting (InfinityFree, cPanel ...)

1. Create a MySQL database in the hosting panel and upload the project via FTP.
2. Create `config/local.php` (not tracked by git):

```php
<?php
return [
    'base_url'  => 'https://yourname.example.com',
    'db_driver' => 'mysql',
    'db_host'   => 'sqlXXX.example.com',
    'db_name'   => 'your_db',
    'db_user'   => 'your_user',
    'db_pass'   => 'your_password',
    'cookie_secure' => true,
];
```

3. Open the site: migrations create the tables on the first request. Run `/install.php` to create the admin account.
4. Hosts without cron: use the "run reminders" button on the admin screen, or an external pinger.

## Environment variables

| Variable | Purpose |
|----------|---------|
| `BASE_URL`, `COOKIE_SECURE`, `APP_LOCALE` | public URL, secure cookies (HTTPS), default language `en`/`si`/`ta` |
| `DB_DRIVER` (`mysql`/`sqlite`), `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`, `LIBRARY_DB` | database |
| `MAIL_DRIVER` (`log`/`mail`/`smtp`), `MAIL_FROM`, `SMTP_HOST/PORT/USER/PASS/SECURE` | e-mail |
| `PAYMENT_GATEWAY` (`demo`/`stripe`/`payhere`) | online fine payments |
| `STRIPE_SECRET_KEY`, `STRIPE_WEBHOOK_SECRET`, `STRIPE_CURRENCY` | Stripe test/live keys; webhook URL `index.php?route=payments/stripeWebhook` |
| `PAYHERE_MERCHANT_ID`, `PAYHERE_MERCHANT_SECRET`, `PAYHERE_SANDBOX` | PayHere; notify URL `index.php?route=payments/payhereNotify` must be publicly reachable |
| `DEMO_MODE`, `CACHE_ENABLED` | demo banner + auto-seed, file cache |

## "Continue with Google" (optional)
1. In Google Cloud Console create an OAuth client (type: Web application).
2. Add the authorised redirect URI `BASE_URL/index.php?route=auth/googleCallback` (for XAMPP: `http://localhost/LibraryPro/index.php?route=auth/googleCallback`).
3. Set `GOOGLE_CLIENT_ID` and `GOOGLE_CLIENT_SECRET` (environment variables or `config/local.php`).

The button is always on the login page; until both keys are set it shows a message that Google sign-in is not set up yet. Google accounts are matched by verified email; a new email creates a member account. Accounts with 2FA still ask for the code. Tested here with mocked HTTP, not with live Google keys.

## "Remember me"
Keeps the session cookie for 30 days (HttpOnly, SameSite=Lax) instead of ending it when the browser closes.

## Book cover uploads

`public/uploads/covers/` must be writable by the web server (`chmod 775`, owned by the PHP user). Uploads are decoded with GD and re-saved as JPEG, so GD must be enabled (`extension=gd` in php.ini; XAMPP has it by default). `public/uploads/.htaccess` blocks script execution. Files named `sample-*.jpg` are demo covers created by the seeder and are never deleted by the app. In Docker, mount `public/uploads` as a volume so covers survive rebuilds.
