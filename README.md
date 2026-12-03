<div align="center">

# 📚 Library Management System Pro

**A full-stack library circulation system built with hand-written PHP 8 MVC — no framework.**

![PHP](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479A1?logo=mysql&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-supported-003B57?logo=sqlite&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-ready-2496ED?logo=docker&logoColor=white)
![Tests](https://img.shields.io/badge/tests-391%20passing-2ea44f)
![License](https://img.shields.io/badge/license-MIT-blue)
[![CI](https://github.com/OWNER/REPO/actions/workflows/ci.yml/badge.svg)](https://github.com/OWNER/REPO/actions/workflows/ci.yml)

<sub>Replace `Ishanrajapaksha2003-ai/LibraryPro` in the CI badge with your GitHub path after pushing.</sub>

![Dashboard](docs/screenshots/dashboard.png)

</div>

---

## Table of contents

1. [About](#about)
2. [Features](#features)
3. [Screenshots](#screenshots)
4. [Quick start](#quick-start)
5. [Configuration](#configuration)
6. [Business rules](#business-rules)
7. [REST API](#rest-api)
8. [Scheduled reminders](#scheduled-reminders)
9. [Testing](#testing)
10. [Architecture](#architecture)
11. [Security](#security)
12. [Design decisions and trade-offs](#design-decisions-and-trade-offs)
13. [Known limitations and roadmap](#known-limitations-and-roadmap)
14. [Project structure](#project-structure)
15. [Further documentation](#further-documentation)
16. [License](#license)

---

## About

Library Management System Pro started as a university assignment (**IT 403061 – Enterprise Systems**) and was extended into a
portfolio-grade project. It covers the whole circulation workflow — catalogue, members, borrowing, returns, reservations and
fines — and adds a REST API, audit trail, e-mail reminders, analytics, barcode scanning and online fine payments.

**Built with:** PHP 8 (custom MVC) · MySQL / SQLite · vanilla JavaScript · CSS · Docker · GitHub Actions

**Author:** Ishan

---

## Features

### Core

| Area | What it does |
|------|--------------|
| **Circulation** | Catalogue with search, borrow / return / renew, reservation queue, overdue fines |
| **Roles** | `admin`, `librarian` (circulation, catalogue, reports) and `member`. Destructive and audit pages are admin-only |
| **Barcode desk** | Server-side Code 39 barcodes (SVG), printable book labels and member cards, scan-to-issue / scan-to-return with a USB scanner |
| **Fines and payments** | Cash at the desk or online (Stripe, PayHere, demo gateway), partial payments, receipts, admin waivers with an audited reason |
| **Reminders** | Due-soon and overdue e-mails plus in-app notifications, once per loan |
| **Analytics** | KPI cards and SVG charts (loans, fines, categories, weekdays, top books and members) from a ~100-line dependency-free chart library |
| **Audit log** | Who, what, when and from which IP — written by the model layer, so web, API and CLI are all covered |

### Integrations and extras

| Feature | Details |
|---------|---------|
| **REST API** | JSON API shared with the web UI, personal access tokens (`Authorization: Bearer lib_...`), OpenAPI spec and Swagger UI |
| **Online payments** | Stripe Checkout (test mode, signed webhook) and PayHere sandbox (MD5 signature check); `demo` is the default |
| **Real e-mail** | Built-in SMTP client (STARTTLS / SSL, AUTH), HTML + text templates; `log`, `mail` and `smtp` drivers |
| **Book covers** | JPEG / PNG / WebP upload, re-encoded to a 600 px JPEG under a random name |
| **ISBN lookup** | Open Library with Google Books fallback, check-digit validation, auto-fills the book form |
| **CSV** | Export books, members and loans; import books with a template; formula-injection guard |
| **Sign-in security** | Rate limiting and lock-out, password reset by e-mail (hashed, single-use, expiring tokens), TOTP 2FA with recovery codes, optional Google sign-in |
| **Migrations** | Versioned `database/migrations/*.php`; older databases upgrade automatically |
| **UI polish** | Pagination, file cache, dark mode, mobile menu, English / Sinhala / Tamil interface, WCAG 2.1 AA checks |
| **DevOps** | Docker Compose, GitHub Actions CI, Render blueprint, Composer + PHPUnit |

---

## Screenshots

| | |
|---|---|
| ![Login](docs/screenshots/login.png)<br>**Sign in** | ![Catalogue](docs/screenshots/catalogue.png)<br>**Catalogue with category spines** |
| ![Book](docs/screenshots/book-detail.png)<br>**Book detail** | ![Desk](docs/screenshots/scan-desk.png)<br>**Scan desk** |
| ![Analytics](docs/screenshots/analytics.png)<br>**Analytics** | ![Overdue](docs/screenshots/overdue.png)<br>**Overdue and fines** |
| ![Dark](docs/screenshots/dashboard-dark.png)<br>**Dark mode** | ![Mobile](docs/screenshots/member-mobile.png)<br>**Phone (member view)** |

---

## Quick start

Pick whichever option suits you. All of them end at the **login page** with demo data available.

### Option A — Docker (easiest)

```bash
docker compose up --build
```

Open <http://localhost:8080>. This starts PHP 8.3 + Apache + MySQL 8 and loads demo data automatically (`DEMO_MODE=1`).

### Option B — XAMPP on Windows

1. Copy the `LibraryPro` folder to `C:\xampp\htdocs\`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Open <http://localhost/LibraryPro/>.
4. The database `library_pro` and all tables are created automatically, and a **setup wizard** lets you load demo data or create your own administrator.

> Requires PHP 8.1+ with `pdo_mysql` (included in XAMPP). XAMPP's default DB credentials (`root`, empty password) are used unless you change them — see [Configuration](#configuration).

### Option C — No MySQL (SQLite)

```bash
DB_DRIVER=sqlite php database/seed.php     # create the database and demo data
DB_DRIVER=sqlite php -S localhost:8000     # then open http://localhost:8000
```

### Demo accounts

| Role | E-mail | Password |
|------|--------|----------|
| Admin | `admin@library.lk` | `Admin@123` |
| Librarian | `librarian@library.lk` | `Librarian@123` |
| Member | `nimal@example.com` | `Member@123` |

> ⚠️ Demo credentials are for local use only. For a real library, set `DEMO_MODE=0`, run the installer once, then delete or protect `install.php`.

### Deployment

A free live demo on **Render** (`render.yaml`), shared hosting (cPanel / InfinityFree) and VPS Docker setups are described in [`docs/DEPLOY.md`](docs/DEPLOY.md).

---

## Configuration

Every setting in `config/config.php` can be overridden by an **environment variable**, or — on shared hosting — by an untracked
`config/local.php` that returns an array of overrides.

| Variable | Default | Purpose |
|----------|---------|---------|
| `BASE_URL` | `http://localhost/LibraryPro` | Public URL of the app |
| `DB_DRIVER` | `mysql` | `mysql` or `sqlite` |
| `DB_HOST` / `DB_PORT` / `DB_NAME` | `127.0.0.1` / `3306` / `library_pro` | MySQL connection |
| `DB_USER` / `DB_PASS` | `root` / *(empty)* | MySQL credentials (XAMPP defaults) |
| `LIBRARY_DB` | `database/library.db` | SQLite file path |
| `DEMO_MODE` | `0` | Demo banner, demo logins and sample data |
| `APP_LOCALE` | `en` | `en`, `si` or `ta` |
| `APP_DEBUG` | *(off)* | Set to `1` to show PHP errors while developing |
| `COOKIE_SECURE` | `0` | Set to `1` behind HTTPS |
| `MAIL_DRIVER` | `log` | `log`, `mail` or `smtp` |
| `SMTP_HOST` / `SMTP_PORT` / `SMTP_USER` / `SMTP_PASS` / `SMTP_SECURE` | — / `587` / — / — / `tls` | SMTP settings |
| `PAYMENT_GATEWAY` | `demo` | `demo`, `stripe` or `payhere` |
| `STRIPE_SECRET_KEY` / `STRIPE_WEBHOOK_SECRET` | — | Stripe test keys |
| `PAYHERE_MERCHANT_ID` / `PAYHERE_MERCHANT_SECRET` | — | PayHere sandbox keys |
| `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` | — | Enables "Continue with Google" |

---

## Business rules

| Rule | Value |
|------|-------|
| Loan period | 14 days |
| Maximum active loans per member | 3 |
| Fine | Rs. 10 per overdue day, calculated on return |
| Renewals | One renewal (+7 days); refused if the loan is overdue or another member is waiting |
| Unpaid fines | Borrowing is blocked until they are paid |
| Reservations | *waiting → ready → fulfilled / cancelled*; a returned copy is held for the first member in the queue and released after 3 days if not collected |
| Deleting records | Books and members with history cannot be deleted — deactivate them instead |

All values live in `config/config.php`.

---

## REST API

The API uses the same models as the web UI. Authenticate with a **session cookie + CSRF header**, or with a **personal access token**.
The full endpoint list is available in the app under *API docs*, as an OpenAPI spec at `api/openapi`, and as Swagger UI at `api/swagger`.

```bash
# 1. Log in (returns a CSRF token)
curl -c jar -H "Content-Type: application/json" \
     -d '{"email":"admin@library.lk","password":"Admin@123"}' \
     "http://localhost/LibraryPro/index.php?route=api/login"

# 2. Search the catalogue
curl -b jar "http://localhost/LibraryPro/index.php?route=api/books&q=clean&availability=available"

# 3. Borrow a book
curl -b jar -H "X-CSRF-Token: <token>" -H "Content-Type: application/json" \
     -d '{"book_id":10,"user_id":2}' \
     "http://localhost/LibraryPro/index.php?route=api/borrow"
```

**Errors** are JSON: `401`, `403`, `404`, `405`. Business-rule violations return `422 {"ok": false, "message": "..."}`.

---

## Scheduled reminders

Sends due-soon and overdue reminders and expires uncollected reservations. Run it once a day, or trigger it from the admin screen.

```bash
# Linux cron (every day at 08:00)
0 8 * * * php /path/to/LibraryPro/bin/send_reminders.php

# Windows Task Scheduler
C:\xampp\php\php.exe C:\xampp\htdocs\LibraryPro\bin\send_reminders.php
```

Every message is stored in the `email_outbox` table (see *E-mail outbox* in the app), so the feature works on a laptop without a mail server.
Set `MAIL_DRIVER=smtp` (or `mail`) to actually deliver e-mail.

---

## Testing

```bash
php tests/run_tests.php      # 260 model-level checks: business rules, fines, payments, 2FA, SMTP, gateways, migrations
php tests/http_tests.php     # 131 end-to-end checks: real HTTP server + cURL, sessions, CSRF, roles, API tokens, payments
composer install && vendor/bin/phpunit --testdox     # PHPUnit wrapper
node tests/a11y/check.js     # WCAG 2.1 AA checks (needs Playwright)
```

Tests run on a temporary SQLite database and never touch your data. To run the model tests against MySQL:
`DB_DRIVER=mysql php tests/run_tests.php` (uses a separate `library_pro_test` database).

**CI** (GitHub Actions): lint, both suites on PHP 8.1 – 8.3 (SQLite), model tests on MySQL 8, PHPUnit and a Docker build.

---

## Architecture

![Architecture](docs/img/arch.png)

| Layer | Folder | Responsibility |
|-------|--------|----------------|
| **Front controller** | `index.php` | Session, JSON body parsing, CSRF check, routing via `?route=controller/action`. Only public, non-static methods declared on the controller itself are reachable |
| **Controllers** | `app/controllers` | Translate requests into model calls — no SQL |
| **Models** | `app/models` | All business rules and SQL (PDO prepared statements) |
| **Views** | `app/views` | PHP templates, progressively enhanced by `public/js/app.js` (everything still works with JavaScript disabled) |

<details>
<summary><b>Request flow: issuing a book at the scan desk</b></summary>

![Flow](docs/img/flow.png)

</details>

<details>
<summary><b>Data model (ER diagram)</b></summary>

![ER diagram](docs/img/er.png)

</details>

---

## Security

- **SQL:** prepared statements everywhere; all view output goes through `e()`.
- **CSRF:** token on every cookie-authenticated POST (form field or `X-CSRF-Token` header). Bearer-token API calls and signed gateway webhooks are exempt because they carry no ambient cookie.
- **Headers:** Content-Security-Policy with a per-request nonce, `X-Frame-Options: DENY`, `nosniff`, Referrer and Permissions policies. No inline event handlers.
- **Sessions and passwords:** session regeneration on login, strict mode, HttpOnly, SameSite=Lax; `password_hash`, minimum 8 characters, optional TOTP 2FA with recovery codes.
- **Abuse protection:** database-backed rate limiting with `Retry-After` on login, password reset and the API.
- **Tokens:** API tokens and password-reset tokens are stored hashed.
- **Errors:** PHP errors are never shown to visitors (`APP_DEBUG=1` to see them locally).
- **Files and data:** CSV import / export guards against formula injection; uploads are re-encoded; source folders are denied through `.htaccess`.
- **Payments:** Stripe webhook and PayHere signatures are verified.

---

## Design decisions and trade-offs

- **No framework, on purpose.** The goal was to understand routing, MVC separation, CSRF and PDO from first principles. For production I would use Laravel or Symfony.
- **Business rules live in the models.** This is a known trade-off; a service layer (`LoanService`, `FineService`) is the next step (see [`docs/AUDIT.md`](docs/AUDIT.md)).
- **Audit in the model layer, not the controllers.** One place records every change, whether it came from a form, the API or a cron job.
- **API and UI share models.** Rules cannot drift between them; the live search and the notification bell use the same JSON endpoints external clients would.
- **Portable SQL.** No vendor functions, time series bucketed in PHP, and the schema exists in MySQL and SQLite flavours.
- **Transactions** around issue, return and payment so stock and loan rows can never diverge.
- **Progressive enhancement.** AJAX is an upgrade, not a requirement.
- **Payments are simulated by default.** No card data is collected; `Payment::record` is the integration point for a real provider.
- **Barcodes** are Code 39 (pure PHP to SVG). QR codes are not implemented.

---

## Known limitations and roadmap

**Limitations**

- Stripe and PayHere are implemented against their documented APIs and unit-tested with mocked HTTP. Try them with your own sandbox keys before relying on them.
- The 2FA screen shows the secret and `otpauth://` URI for manual entry; QR rendering is not implemented.
- The SMTP client is deliberately small (no attachments or DKIM). Swap in PHPMailer for anything heavier.
- Sinhala and Tamil cover the main interface with English fallback; please have a native speaker review them.
- Autoloading is a classmap (classes are not namespaced), not PSR-4.
- Fines accrue on return, not daily; there is no automatic lost-book handling.
- The MySQL and Docker paths run in CI but were not re-verified locally with every change.

**Roadmap**

- [ ] Service layer for business rules
- [ ] Permission-based roles
- [ ] Database-backed job queue
- [ ] Installable PWA
- [ ] QR codes
- [ ] PSR-4 namespaces
- [ ] Per-branch libraries

---

## Project structure

```
LibraryPro/
├── index.php                front controller / router
├── install.php              first-run setup wizard
├── config/config.php        settings + business constants (env overridable)
├── app/
│   ├── core/                helpers, Database (MySQL/SQLite), base Controller
│   ├── models/              Loan, Reservation, Payment, Reminder, Analytics, Audit, Mailer, Barcode ...
│   ├── controllers/         Auth, Books, Loans, Desk, Payments, Audit, Analytics, Api ...
│   ├── views/               PHP templates
│   └── lang/                en, si, ta
├── public/                  css, js (app.js, charts.js), images, uploads
├── database/                schemas, migrations/, Seeder.php, seed.php
├── bin/                     send_reminders.php (cron), migrate.php
├── docker/                  entrypoint.sh
├── Dockerfile · docker-compose.yml · render.yaml
├── .github/workflows/       CI
├── tests/                   run_tests.php, http_tests.php, phpunit/, a11y/
└── docs/                    screenshots, diagrams, guides
```

**Database migrations:** `php bin/migrate.php [status]`

---

## Further documentation

| Document | Contents |
|----------|----------|
| [`docs/DEPLOY.md`](docs/DEPLOY.md) | Docker, Render and shared-hosting deployment, Google sign-in |
| [`docs/DESIGN_SYSTEM.md`](docs/DESIGN_SYSTEM.md) | The "shelf" design system: tokens, type, components |
| [`docs/ACCESSIBILITY.md`](docs/ACCESSIBILITY.md) | WCAG 2.1 AA checks and results |
| [`docs/AUDIT.md`](docs/AUDIT.md) | Findings, fixes and open items |
| [`docs/DEMO_SCRIPT.md`](docs/DEMO_SCRIPT.md) | Walk-through script for demos |
| [`docs/INTERVIEW.md`](docs/INTERVIEW.md) | Interview preparation notes |

---

## License

MIT — educational project.
