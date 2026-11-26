# Hero search 1.0.0 + 1.1.0 + 1.2.0: WCAG 2.1 / 2.2 AA check (box sandboxes, Nov 16, 2026)

Tools: axe-core (wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) in Chrome via Playwright, plus
scripted checks. Drupal 11.4.11 (meck theme) and Drupal 10.6.20 (Olivero).

| Check | Result |
|---|---|
| axe on the hero: mockup, no-card/no-pills, teal background; 1280, 390, 320 px and 200% zoom | 0 issues (D11 and D10) |
| axe on the whole page, same views | 0 issues |
| axe on the block form, the edited live block, the suggestions page | 0 issues |
| 1.3.1 / 4.1.2 search landmark | `<form role="search">`, visible `<label>` tied to the input |
| 1.3.1 pills | `<nav>` labelled by the "Popular searches" heading, `<ul>` of links |
| 1.3.1 / 2.4.6 headings | editor levels H1-H6; warning when a sub-heading outranks the main heading |
| 1.4.3 / 1.4.11 contrast | text 4.5:1 and fills 3:1 enforced on save; failing palette colors not offered |
| 1.4.10 reflow (320 px, 200% zoom) | no horizontal scroll; card stacks under the search |
| 2.4.7 / 2.4.11 focus visible | every hero control shows a 2px+ ring (input ring on its row) |
| 1.1.1 images | card image alt required (media alt or block alt) |
| 3.2.5 new tab | external pills/buttons that open a new tab say "(opens in a new tab)" |
| Layout shift | CLS < 0.01 with a slow image and with slow fonts, hero height unchanged |
| Forced colors | borders and focus rings kept |
| 1.1.0 settings page (connection, time range), with the custom field shown, with a validation error, with a range error | axe 0 issues (D11 and D10) |
| 1.3.1 / 3.3.2 time-range picker | radios in a fieldset with a legend ("Rank search terms from the last"); custom days field labelled with its limits (1 to 730) |
| 3.3.1 / 3.3.3 errors | plain messages naming the field and the fix; field marked invalid; the key is never echoed back |
| 1.2.0 block form: defaults, Top N + custom range shown, after an AJAX Re-rank | axe 0 issues (D11 and D10) |
| 1.2.0 front end: Most popular first, Top 12 automatic | axe 0 issues (D11 and D10) |
| 1.3.1 / 3.3.2 new block settings | "Which pills to show", "Sort pills" and "Count searches from the last" are radios in fieldsets with legends and descriptions; N is a labelled select (4 to 12); custom days labelled with its limits |
| 4.1.3 status messages | the Re-rank result is a `role="status"` live region, updated in place (no page reload, focus stays on the button) |
| 3.2.2 on input | choosing a radio only shows/hides the related field; nothing is sent until Re-rank or Save is pressed |

## 1.6.0 (Nov. 25, 2026): photo design, code-level targets, not yet tested

| Criterion | 1.6.0 code |
|---|---|
| 1.1.1 | The background photo is decorative: `alt=""` inside an `aria-hidden` backdrop, with the tint and wave. The feature card image keeps its required alt text. |
| 1.4.3 | White hero text on the tint. The tint is at least 0.85 opaque under text; the Tint color picker only offers colors where white passes 4.5:1 at 0.84 over pure white (the worst photo pixel), and saving refuses others. Default County 2027 Navy: 9.7:1 at that worst case. |
| 1.4.11 | Capsules: white text 4.5:1 on the capsule fill (default teal 5.3:1). The capsule edge is not checked 3:1 against the tint (teal on navy is 2.9:1): the link is identified by its text, not its shape. Search button still 3:1 against the white bar. Focus rings are 3px white, outside the bar and capsules. |
| 1.3.1, 2.4.6 | The search label is visually hidden in the photo design but still the input's label. Placeholder is a hint only. Same headings, nav and list markup as classic. |
| 1.4.10 | One column below 900px, no horizontal scroll at 320px; the wave height scales with the width. |
| Forced colors | Photo, tint and wave hidden; system colors. |

## 1.4.0 (Nov. 22, 2026): code-level targets, not yet tested

Built on the box without browser, axe or screen reader runs; Mike runs those (lock section 6,
items 20 and 24-29). What the code does:

| Criterion | 1.4.0 code |
|---|---|
| 4.1.2, 1.3.1 combobox | Search suggest's script adds role=combobox, aria-autocomplete=list, aria-expanded, aria-controls; a role=listbox named by the input's label; role=option rows with unique ids and aria-selected=true on the active one only. No roles without JavaScript. |
| 2.1.1, 2.4.3 keyboard | Focus stays in the input (aria-activedescendant). Down/Up (wrap), Alt+Down, Enter, Esc, Tab as in lock 5.1. Options are not tab stops. |
| 4.1.3 status | role=status live region, created empty: "N suggestions. Use up and down arrows to review." once per settled query when the count changes; "No suggestions." after a query that had results. |
| 3.2.2 on input | Typing never submits or moves focus; only Enter or a click submits. |
| 1.4.3, 1.4.11, 1.4.1 | Options: County 2020 Black on white (as the input). Active option: the block's pill colors (HeroColors-checked) plus a 2px inset border in the pill text color. List edge: 2px --mhs-text. |
| 2.4.11, 2.5.8 | The list sits below the row's focus ring; the active option scrolls into view (nearest). Option rows at least 44px high. |
| 1.4.10, 1.4.12 | Full row width, text wraps, no fixed heights. |
| Motion, forced colors | No animation; prefers-reduced-motion removes any. Forced colors: active option has a Highlight outline. |
| Block form lists | Each list is a fieldset with a visible legend; each checkbox label reads "term (1,234<span class="visually-hidden"> views</span>)"; checkbox targets 24 x 24 CSS px. Unavailable note is plain text (no alert). |
