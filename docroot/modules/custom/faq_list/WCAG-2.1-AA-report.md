# WCAG 2.1 AA report – FAQ List 1.0.0

Tested 2026-10-24 on local Drupal 10.3+ and Drupal 11 test sites, with the Mecklenburg (meck) theme stylesheet (`themes/custom/meck/dist/style.css`) loaded on the front end, using Playwright (Chromium) and axe-core. Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans (flow) | WCAG A/AA violations | WCAG-only sweep scans | Sweep violations | Lowest measured text contrast |
|---|---|---|---|---|---|
| Drupal 10 | 11 | 0 | 10 | 0 | 4.59:1 |
| Drupal 11 | 11 | 0 | 10 | 0 | 4.59:1 |

The flow scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states; they also run axe best-practice rules. The only best-practice finding is `heading-order` on the test case that deliberately uses an H3 heading directly under the page H1 (to test the heading-level setting); it is not a WCAG failure and does not occur at the default H2. The WCAG-only sweep (tags wcag2a, wcag2aa, wcag21a, wcag21aa) covers every case at 1280 and 390 with the meck theme CSS, plus filtered and no-match states.
`php -l`: no errors. YAML files parse. Twig templates load and compile on Drupal 10 and 11. (No PHPStan run for this release.)

## Manual / scripted checks

- Main (3 topics plus an untopiced question, structured data, help link) and flat (no topics, faded-purple background, H3) on Drupal 10 and 11 at 1280 and 390, plus the editor-built block.
- Filter: “appeal” (1 of 8, chips update), “tax bill” (two words), “zzzz” no-match message, **Clear the filter** (all 8), “records” at 390.
- Chip: Enter on the “Trash and recycling” chip moves to `#…-topic-2-h` and focus lands on that H3.
- No JavaScript: filter hidden, all 8 questions shown.
- Validation: a question with no answer and a `javascript:` help link are rejected with named errors and `aria-invalid` on both fields.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | Decorative icons are `aria-hidden`; meaningful images use the media item alt. |
| 1.3.1 Info and Relationships | Pass | Topic and question headings follow the chosen heading level. Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | State is always text or icon + text. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 4.59:1; button colors limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (checked on every case). |
| 1.4.11 Non-text Contrast | Pass | Focus rings and control borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Every control works with the keyboard (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order. |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on each control. |
| 3.3.1 Error Identification | Pass | Server-side validation names the item and field; fields get `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label and help text. |
| 4.1.2 Name, Role, Value | Pass | Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | Filter count announced in a polite status region (debounced). Counts and changes use polite status regions where applicable. |
| 2.4.1 | Pass | Topic chips and Back to top links help move around long lists. |

## Known notes

- Console messages on the test sites were only missing theme font files (test-site artifacts, not module errors).
- axe marks some items as “needs review” in the Layout Builder tray (core admin styles); these are not module markup.
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.

## Screenshots

The 1.0.0 test screenshots were delivered separately and are not in the module folder. Included in `screenshots/`:

- `faq-d10-copied-1280.png`, `faq-d11-copied-1280.png`
- `faq-d10-deeplink-target-1280.png`, `faq-d11-deeplink-target-1280.png`
- `faq-d10-deeplink-mobile-390.png`, `faq-d11-deeplink-mobile-390.png`

## 1.1.0 deep linking (2026-10-28, Drupal 10 and 11, Playwright + axe-core, meck theme CSS)
- axe (wcag2a/2aa/21a/21aa + best-practice) on the FAQ block at 1280 and 390, after loading `#faq-…`, and after "Link copied": 0 violations.
- 2.4.3 Focus order / 2.4.7 Focus visible: loading `page#faq-which-day-is-my-trash-picked-up` moves focus to that heading (`tabindex=-1`) and it is in view; with the filter hiding it, the filter is cleared first (also on `hashchange`).
- 4.1.2 Name, role, value: Copy link is a `<button>` named "Copy link to this question", described by the question heading; focus stays on it after copying.
- 4.1.3 Status messages: "Link copied" in a `role=status` region; `history.replaceState` adds no history entry (verified).
- 1.4.1 / 1.4.3: the target highlight is a poppy red bar plus focus ring, never text on red.
- Duplicate questions across two blocks on one page get unique ids (`-2`), and each button's `aria-describedby` points to its own heading (verified).

## 1.2.0 rich text answers (2026-10-30, Drupal 10, Playwright + axe-core, meck theme CSS)

- Answers are editor-authored HTML. Help text tells editors to use real lists, descriptive link text and no headings inside answers, so the question heading outline is kept (1.3.1, 2.4.4, 2.4.6). Accessibility of the content itself depends on the editor; the component can't guarantee it.
- Front end (rich block with bold, a link and a bulleted list): axe 0 WCAG violations. One best-practice notice (`landmark-unique`) appears only because the test page has two FAQ blocks, each with a search landmark named "Filter questions"; it was there before 1.2.0.
- The filter still announces counts through its status region. Matches are found across paragraphs and list items.
- Layout Builder tray: CKEditor 5 is fully keyboard-operable (core). The answer has a visible label and help text. axe found `color-contrast` on the small move/remove row buttons in the dark Claro off-canvas tray; that styling did not change in 1.2.0 and matches the other components' builders (admin UI only).
- Legacy plain answers: unchanged markup.

