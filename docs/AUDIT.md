# Audit (Phase 4)

Scope: the PHP/MySQL/vanilla-JS code in this repo. The ten audit lenses were applied where they fit a PHP MVC app; Rust, React and desktop-IPC lenses do not apply. Method: targeted greps (SQL, output escaping, handlers, headers), reading every controller's authorisation path, browser runs with Playwright, and the two test suites (236 + 125 checks).

## Findings fixed in this pass
| # | Severity | Finding | Fix |
|---|---|---|---|
| 1 | High | No HTTP security headers: pages could be framed (clickjacking), no CSP to limit XSS impact | `send_security_headers()`: CSP with per-request nonce, `X-Frame-Options: DENY`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, HSTS when `cookie_secure` |
| 2 | High | Inline `onsubmit`/`onclick` handlers would force `'unsafe-inline'` scripts | replaced with `data-confirm` and `data-print`, handled in `app.js`; inline scripts carry the nonce |
| 3 | High | PHP errors shown to visitors on XAMPP defaults (path and query disclosure) | `display_errors=0` unless `APP_DEBUG=1`; global exception handler logs and shows a generic 500 page |
| 4 | Medium | 6-character minimum password | 8 characters (register, admin create, profile change) |
| 5 | Medium | Session id could be adopted from a crafted cookie | `session.use_strict_mode=1` |
| 6 | Medium | Overdue/due-today queries scan every loan | migration 003 adds `loans(returned_at, due_date)` |
| 7 | Low | Dark-mode contrast on danger buttons (2.43:1) | `--on-danger` token (see ACCESSIBILITY.md) |
| 8 | Low | Pager text read "Page 1 of 1s" | placeholder replacement now longest-key-first (`strtr`) |

## Checked and found sound
- **SQL injection:** every query uses PDO prepared statements; the only interpolated identifiers are internal table names in test-reset code.
- **XSS:** all view output goes through `e()`; no raw `<?= $var` found by grep. JSON for the OpenAPI/swagger page uses `json_encode`.
- **CSRF:** every cookie-authenticated POST needs the form field or `X-CSRF-Token`; bearer-token calls are exempt because no ambient cookie exists.
- **Authorisation (IDOR):** receipts, checkout and renew verify ownership or staff role (`payments/receipt`, `ownLoanOr404`, `loans/renew`); role gates `requireStaff()`/`requireAdmin()` on admin actions.
- **Sessions:** `session_regenerate_id(true)` on login, 2FA completion, password reset and API login; cookies are `HttpOnly`, `SameSite=Lax`, `Secure` when configured.
- **Passwords and tokens:** `password_hash`, TOTP with replay protection, API tokens stored hashed, reset tokens expire.
- **Uploads:** CSV import checks size (2 MB), extension, header columns; CSV export neutralises formula injection.
- **Brute force:** DB-backed rate limiter on login and API with `Retry-After`.
- **Direct file access:** `.htaccess` deny rules in `app/`, `config/`, `database/`, `storage/`, `tests/`, `bin/`; installer locks once users exist.
- **Payments:** Stripe webhook signature and PayHere `md5sig` are verified; amounts come from the server-side balance, not the client.

## Open items (not fixed, ordered by value)
1. **Business rules live in the Models.** `Loan::borrow()` mixes validation, SQL, notifications and audit. A service layer (`LoanService`, `FineService`) would make controllers and models thinner and unit tests easier. This is the main architecture improvement.
2. **CSP still allows inline `style=""`** (`style-src 'unsafe-inline'`) because many views use small inline styles. Moving them to classes would let the policy drop it.
3. **MySQL and Docker were not exercised in this build environment.** The suites run on SQLite. Run the suites against XAMPP MySQL before claiming MySQL support.
4. **No account lockout notification or CAPTCHA** after repeated failures; the rate limiter only slows attempts.
5. **Password policy is length-only** (no breached-password check, no complexity rules). Length plus a breached list is the modern recommendation.
6. **No centralised log or metrics.** Errors go to PHP's `error_log`; a `/health` endpoint and JSON logs would help operations.
7. **Single branch, single currency.** A `branch_id` on books, loans and users would support multi-branch libraries.
8. **No real screen-reader test** and charts have only generic text alternatives.
9. **File cache** is per-server; fine for XAMPP, wrong for several app servers (needs Redis or similar).

## Lens summary
| Lens | Result |
|---|---|
| Security / production readiness | items 1 to 5 above fixed; open 3, 4, 5, 6 |
| Backend | prepared statements and transactions around borrow/return are sound; open 1 |
| Frontend / design engineering | tokens, dark mode, no hard-coded colours (charts read CSS variables) |
| Accessibility | see ACCESSIBILITY.md |
| UX | empty states and errors now give a next step; verb-first buttons |
| Performance | loan index added; paginated lists; file cache with version bump |
| Repo hygiene | classmap autoload, migrations, CI workflow, PHPUnit config |
| Structure | open 1, 7 |
