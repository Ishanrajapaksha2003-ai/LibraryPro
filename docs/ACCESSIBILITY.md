# Accessibility review (target: WCAG 2.1 AA)

## How it was checked
No axe-core in the build sandbox (offline), so two Playwright scripts are included and can be re-run any time:

- `tests/a11y/check.js` runs over 22 pages in light and dark: computed text contrast (WCAG ratio, 4.5:1 body, 3:1 large), every input has a label, every link and button has an accessible name, one `h1`, no skipped heading levels, `lang` set, `main` landmark, duplicate ids, table headers.
- `tests/a11y/keyboard.js` tabs through pages and checks that every focus stop shows a ring, that the skip link moves focus, that the mobile menu button exposes `aria-expanded`/`aria-controls`, and that tap targets on a phone are at least 40px.

Run: start the app (`DB_DRIVER=sqlite php -S 127.0.0.1:8099 -t .`), seed it, then `node tests/a11y/check.js`.

## Found and fixed
| Issue | WCAG | Fix |
|---|---|---|
| Delete button in dark mode: white text on light red, 2.43:1 | 1.4.3 | new `--on-danger` token (dark text on the dark-mode red) |
| Empty `<th>` on the action column of 8 tables | 1.3.1 | visually hidden "Actions" text |
| Two analytics tables had no header row | 1.3.1 | added `thead` |
| Skip link scrolled but left focus on `<body>` | 2.4.1 | handler moves focus to `#main` |
| Tap targets 19 to 36px (inline links, pager, small inputs) on phones | 2.5.5 (AAA), good practice | coarse-pointer rules raise them to 44px |
| Catalogue result count not announced after live search | 4.1.3 | `aria-live="polite"` |
| Search forms not exposed as search landmarks | 1.3.1 | `role="search"` |
| Error pages gave no recovery step | 3.3.3 | each error says what to do next |

## Already in place
Skip link; visible focus ring on every control; colour never the only signal (badges carry words, overdue says "Overdue"); `prefers-reduced-motion`; `prefers-color-scheme` plus a manual theme toggle; flash messages use `role="status"` or `role="alert"`; confirmations on destructive actions; language switcher with Sinhala and Tamil fonts; labels on every input.

## Known deviation
The login form follows the supplied design: placeholders ("Email", "Password") are the visible hints. Each input still has a real `<label>` (visually hidden), so screen readers and autofill work, but sighted users lose the label once they type. Use visible labels if you need strict WCAG 3.3.2 compliance.

## Not covered (be honest in interviews)
- No real screen-reader pass (NVDA/VoiceOver). Scripted checks catch structure, not how it sounds.
- Charts are `role="img"` SVGs with only a generic label ("Bar chart"); they don't describe the data. The dashboard and analytics pages show the key numbers as text next to them.
- Google Fonts need internet; the fallback stack is readable but not identical.
- Browser `confirm()` dialogs are used for destructive actions (accessible, but plain).
