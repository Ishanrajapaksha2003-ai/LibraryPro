# Interview talking points: LibraryPro

Five stories, each with a claim you can back up from the repo. Be honest about limits; it reads as maturity.

## 1. I built the fundamentals by hand, on purpose
**Say:** "I wrote the router, CSRF protection, rate limiter, migration runner and session handling myself to understand what a framework does for you. If this were a team product I would use Laravel, and now I know what it is doing underneath."
**Proof:** `index.php` (reflection-guarded router), `app/core/Migrator.php`, `app/models/RateLimiter.php`.
**If pushed:** the trade-off is that business rules live in the Models; a service layer is my next step (`docs/AUDIT.md`, open item 1).

## 2. Money and stock stay consistent
**Say:** "Issuing, returning and paying run inside database transactions, so stock and loan rows cannot diverge. Fines support partial payments and waivers, and Stripe and PayHere callbacks are signature-verified and idempotent."
**Proof:** `Loan::borrow`, `Payment::record`, `tests/unit_pro.php`, `tests/http_pro.php`.
**Honest limit:** concurrency under heavy load would need `SELECT ... FOR UPDATE`; gateways were tested with mocked HTTP, not live keys.

## 3. I audited my own work and fixed what I found
**Say:** "I ran an audit across security, accessibility, performance and structure. I added a CSP with nonces, removed inline handlers, hid PHP errors, raised the password minimum, and indexed the overdue query. The findings that I did not fix are listed with their priority."
**Proof:** `docs/AUDIT.md` (8 fixed, 9 open), `send_security_headers()` in `helpers.php`.

## 4. Accessibility is tested, not assumed
**Say:** "A Playwright script checks contrast ratios, labels, headings, table headers, keyboard focus and tap targets on 22 pages in light and dark mode. It caught a real bug: white text on the dark-mode danger button was 2.4:1."
**Proof:** `tests/a11y/check.js`, `docs/ACCESSIBILITY.md`.
**Honest limit:** no real screen-reader session yet.

## 5. One design system, no framework
**Say:** "The UI is one stylesheet of design tokens: light and dark mode, charts and print all read the same variables. The memorable idea is the category spine: a colour derived from the category name by the same hash in PHP and JavaScript, so server-rendered and live-search rows match."
**Proof:** `public/css/style.css`, `spine_class()` and `spine()` in `helpers.php` and `app.js`, `docs/DESIGN_SYSTEM.md`.

## Likely questions
| Question | Short answer |
|---|---|
| How do you handle SQL injection and XSS? | PDO prepared statements everywhere; all output through `e()`; CSP as a second layer. |
| How does auth work? | `password_hash`, session regeneration on login, optional TOTP 2FA with recovery codes, hashed API tokens, rate limits. |
| How would it scale? | Cache and rate limiter are DB/file backed; for several servers move them to Redis and sessions to a shared store; add a job queue for reminders and imports. |
| What was hardest? | Keeping the rules identical across web, API and cron; I solved it by keeping all rules in the models and testing both layers. |
| What would you do differently? | Start with a service layer and migrations from day one. |
