# Demo video script — LibraryPro (≈ 4 to 5 minutes)

**Setup before recording:** XAMPP running, fresh demo data loaded (`install.php → Load demo data`), two browser windows (admin + member, or one normal and one private), browser zoom 110 %, notifications closed. Record at 1080p; mic check; close other tabs.

Tip: speak slowly, don't read — each section has a **say** line (what to tell) and **do** line (what to click).

---

## 0:00 – 0:25  Intro
**Say:** "Hi, I'm Ishan. This is a library management system I built in PHP with a hand-written MVC architecture and MySQL. It started as a university assignment and I extended it into a full project: REST API, audit trail, e-mail reminders, analytics, barcode scanning and fine payments."
**Do:** Show the dashboard (admin). Point at the figures strip, then the category spines on the lists: "each category has its own colour, and it follows the book everywhere". Toggle dark mode with the moon button (5 s).

## 0:25 – 1:00  Architecture in 30 seconds
**Say:** "No framework — a front controller routes to controllers, controllers call models, models hold all the business rules and SQL with PDO prepared statements, views are PHP templates. The API and the web pages share the same models, so the rules can't drift."
**Do:** Show `docs/img/arch.png` (README) and mention the CSP and CSRF checks in the front controller or the folder tree in the editor.

## 1:00 – 1:40  Scan desk (the "wow" moment)
**Say:** "At the desk the librarian scans the member card and the book's barcode. These are Code 39 barcodes my app generates itself as SVG — no library."
**Do:** *Members → a member → Member card* (show barcode, 5 s). Go to *Scan desk*, type `LM000002`, Enter, type `9780132350884`, Enter. Flash message appears **without a page reload**.
**Say:** "The form posts in the background with fetch and swaps just the page region — and it still works without JavaScript."
**Do:** Try the same member + book again → show the rule message. Mention the 3-loan limit.

## 1:40 – 2:15  Business rules, fines, payment
**Do:** *Overdue & Fines*. Point at the Rs. 10/day rule.
**Say:** "Borrowing is blocked while a member has unpaid fines."
**Do:** Switch to the **member window** (Ruwan: `ruwan@example.com / Member@123`). Open the bell → fine notification. *Fines & payments → Pay now → Pay (demo)* → receipt.
**Say:** "This is a simulated gateway — no card data — but `Payment::record` is the integration point, wrapped in a transaction."

## 2:15 – 2:50  Reminders + audit trail
**Do:** Admin: *E-mail outbox → Run reminders now*. Expand one mail.
**Say:** "Due-soon and overdue reminders go out once per loan, as in-app notifications and e-mail. It's also a CLI script, so it runs from cron or Windows Task Scheduler."
**Do:** *Audit log* → filter `payment.received` or `loan.issue`.
**Say:** "Every change is recorded in the model layer — who, what, when, from which IP — so web, API and cron are all covered."

## 2:50 – 3:25  Analytics + API
**Do:** *Analytics* — let charts render.
**Say:** "Charts are drawn in the browser from the same `/api/analytics` endpoint using a small SVG library I wrote — around a hundred lines, no dependencies."
**Do:** *Books* → type in the search box → results update live.
**Say:** "That live search is calling my JSON API." Open *API docs*, show the curl example. (Optional: run the curl login + books in a terminal.)

## 3:25 – 4:10  Quality, accessibility and security
**Do:** Terminal: `php tests/run_tests.php` then `php tests/http_tests.php` → show green totals (236 and 126). Then show `docs/ACCESSIBILITY.md` and `docs/AUDIT.md` (10 s each).
**Say:** "Business rules and end-to-end HTTP tests run a real server and check sessions, CSRF, roles, the API and payments. I also audited my own code: I added a content security policy, hid PHP errors, raised the password minimum, and fixed a dark-mode contrast bug. The audit file lists what I fixed and what is still open."

## 4:10 – 4:40  Close
**Say:** "Next I would add a service layer for the business rules, permission-based roles, a background job queue and an installable PWA. The code and README are on GitHub. Thanks for watching."
**Do:** Show the GitHub README (screenshots, ER diagram).

---

### If the interviewer asks… (30-second answers)
* **Why no framework?** To learn routing, MVC, CSRF and PDO from first principles. For a team product I would use Laravel; see `docs/INTERVIEW.md`.
* **How do you prevent double-issuing a copy?** Rules are checked in the model; issue = insert loan + decrement stock in one transaction. For heavy concurrency the next step is row locking (`SELECT ... FOR UPDATE`) on MySQL.
* **How is CSRF handled for the API?** Cookie sessions need an `X-CSRF-Token` header; scripts use bearer tokens, which have no ambient cookie to forge.
* **What would you improve first?** A service layer, then MySQL/Docker verification in CI with real services.
* **How do you know it works?** 236 model checks and 126 HTTP checks; the model suite can also run against MySQL with `DB_DRIVER=mysql`.
