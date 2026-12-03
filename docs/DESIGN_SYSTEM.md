# LibraryPro design system ("shelf")

One stylesheet (`public/css/style.css`), no framework. Everything is a CSS custom property, so light and dark mode, charts and print all read the same tokens.

## Principles
1. **One memorable thing.** The category "spine": a 5px coloured bar beside each book. Everything else stays quiet.
2. **Borders before shadows.** Surfaces are separated by 1px lines; sections use a 2px ink rule on top (a ledger). No drop-shadow card stacks.
3. **Colour never works alone.** Status badges always carry words; overdue is red *and* says "Overdue".
4. **Plain verbs.** Buttons say what happens: "Issue a book", "Save changes", "Cancel reservation". Never "Submit" or "OK".
5. **Empty states give the next step.** "No loans match. Clear the filters to see every loan."

## Tokens
| Token | Light | Use |
|---|---|---|
| `--bg` | cool grey | page ground |
| `--surface` | white | panels, inputs |
| `--ink` / `--muted` | near-black / slate | text (both pass 4.5:1 on surface) |
| `--primary` | buckram blue | actions, active nav |
| `--danger` | stamp red | overdue, destructive |
| `--warn`, `--ok` | amber, green | waiting, available |
| `--sp0..--sp7` | 8 category colours | spines and covers |
| `--ch1..--ch8` | chart palette | charts (read by `charts.js`) |

Dark mode redefines the same tokens under `[data-theme=dark]` and `prefers-color-scheme`.

## Type
- Titles and h1: **Literata** (serif), because the product is about books.
- Interface: **Atkinson Hyperlegible Next**, designed for legibility.
- Sinhala and Tamil fall back to Noto families. Scale: 14 / 16 / 20 / 28 px, tabular numbers in tables and figures.

## Spacing and layout
4/8 pt rhythm. Content max-width 1240px, line length under 75ch. Breakpoints 960 / 900 / 600. Below 900px the sidebar collapses to a menu button; tables scroll inside their own panel, never the page.

## Components
| Class | Pattern |
|---|---|
| `.page-head` | h1 + one-line context + actions (`.actions-row`) |
| `.figures` / `.figure` | ledger strip of key numbers (`.danger`, `.warn`, `.ok`) |
| `.panel` | titled section: `<section class="panel"><header><h2>` |
| `.work-row` | spine + what + meta + action (dashboard lists) |
| `.titlecell` + `.spine` | catalogue title with category bar |
| `.cover` | book cover, colour from category |
| `.btn` (+ `.ghost .danger .accent .small .icon`) | buttons; icon-only ones need `aria-label` |
| `.badge` (+ `.ok .warn .danger .info`) | status, always with text |
| `.filters` | search form (`role="search"`) |
| `.pager` | pagination, `aria-current` on the page |
| `.flash` | success/error messages |

## Page patterns
List (filters + table + pager), detail (cover + panels), form (single column, visible labels), dashboard (figures + two columns), desk (two forms + latest transactions).

## Rules for new UI
- Use tokens, never hard-coded hex (charts read `--ch*` at runtime).
- Add a visible label to every input; placeholders are examples only.
- Destructive actions use `post_button()` with a named confirmation.
- Motion: only on user action, 150 ms, disabled under `prefers-reduced-motion`.
- Touch: 44px minimum targets on coarse pointers.
