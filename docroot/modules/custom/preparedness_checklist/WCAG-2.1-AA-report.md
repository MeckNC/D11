# WCAG 2.1 AA report – Preparedness Checklist 1.0.3

Tested Oct. 23, 2026 (1.0.0) and Oct. 29, 2026 (1.0.1 print fix, 1.0.2 print fix for iPhone and iPad, and 1.0.3 fix for a blank iPhone printout) on local Drupal 10.3+ and Drupal 11 test sites, Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 9 | 0 | 4.59:1 |
| Drupal 11 | 9 | 0 | 4.59:1 |
| Drupal 10.6.20, recheck of 1.0.3 on Nov. 1, 2026 | 3 | 0 | – |

Scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states. The Nov. 1, 2026 recheck scanned the default kit with 5 items checked at 1280 and 320 wide (meck theme CSS) and the block form in the Layout Builder side panel.
`php -l`: no errors. PHPStan level 5 (with phpstan-drupal and deprecation rules): no errors.

## Manual / scripted checks

- Default kit and a two-column pet-kit case in both themes at 1280 and 390.
- Keyboard: checkbox, Print and Clear focus visible; checks persist after reload; Clear confirm and cancel paths.
- Print media emulated and a PDF produced (prep-d10-print-pdf-page1.png).
- 1.0.1 print fix, Drupal 10 and 11, signed out and signed in as admin (toolbar and contextual links present), test page with two checklists and three other blocks: the Print button (a real `<button type="button">`, pressed with Enter and with the mouse) produced a 1-page PDF with only the chosen checklist, heading included, starting at the top of the page; the other checklist, header, menus, page title, footer, other blocks, toolbar and contextual links were not shown, and the buttons were hidden. Browser Print without the button still produced the full 3-page page with both checklists. Print classes were removed after `afterprint`, after print media ended, and on the next tap; focus returned to the Print button. Checked and unchecked items print as a ticked or empty black box (1.4.1: state is not shown by color alone).
- 1.0.2 print fix (Safari on iPhone and iPad printed the whole page), Drupal 10 and 11, signed out and signed in as admin, in Playwright Chromium and Playwright WebKit (the Safari engine): the Print button (Enter and mouse) printed a separate frame document holding only the clicked checklist, with `lang="en"`, a `<title>` from the checklist heading, the heading at its chosen level, the "N of M items checked" line and the checks exactly as on screen. That document had no buttons, form controls, progress bar, scripts, contextual links or Editoria11y marks. The page itself was never printed. Chromium PDF: 1 Letter page with only that checklist. Focus returned to the Print button. The frame was removed after `afterprint`, on the next tap, or when Print was pressed again; an early tap during printing did not remove it. The frame is `aria-hidden`, `tabindex="-1"` and 0 × 0, so it is not reachable by keyboard or screen reader (1.0.3 keeps `aria-hidden` and `tabindex="-1"` but makes the frame 816 × 1056 and moves it off screen). Each printed box also carries visually hidden "Checked:" or "Not checked:" text. Browser Print without the button still printed the whole 3-page page. With the frame blocked, the 1.0.1 fallback ran. No JavaScript errors.
- 1.0.3 print fix (1.0.2 printed a blank page on iPhone), Drupal 10 and 11, signed out and signed in as admin, 16 runs: Chromium and desktop WebKit (print frame), and Chromium with `?prep_print=swap` and WebKit emulating iPhone 13 (page swap). Page swap: at print time every other body child was hidden, the page was at the top and only the clicked checklist showed, visible (not blank), with the checks exactly as on screen, no form controls and no `id` attributes; focus was on Back to page, which was hidden in print media. Chromium PDF: 1 Letter page with only that checklist, no "Back to page". An `afterprint` in the first second (iPhone) did not restore the page; a later `afterprint`, Back to page and a tap after one second each restored it, with inline styles and scroll position as before and focus on the Print button. Print frame: 816 × 1056, off screen, fully opaque, document ready when printed, only the clicked checklist, frame removed after printing, focus returned to the Print button. No JavaScript errors (apart from a sandbox-only contextual links access-control message in WebKit as admin).
- Validation: an item listed twice in one group.
- Reflow at 320 CSS px: no horizontal scrolling (rechecked Nov. 1, 2026 on 1.0.3). Text spacing at 390: no clipping.
- Nov. 1, 2026 recheck of 1.0.3 (Drupal 10, Chromium): checks kept after reload in localStorage only; "5 of 23 items checked" announced through the status line; Clear all confirmation "Clear all 5 checked items?"; Print checklist with Enter printed a 1-page Letter document with only the checklist and focus returned to the button; `?prep_print=swap` and WebKit iPhone 13 emulation showed only the checklist with Back to page focused, and Back to page was hidden in print media.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | No images. The progress bar and printed check boxes are decorative and `aria-hidden`; the count and the visually hidden "Checked:" / "Not checked:" text carry the information. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels and fieldsets with legends; group headings are one level below the chosen heading level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | Check state is the native checkbox on screen and a ticked or empty box in print, plus the text count. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 4.59:1; button colors limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (checked on every case). |
| 1.4.11 Non-text Contrast | Pass | Focus rings and control borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing bookmarklet values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Every control works with the keyboard (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order (tested). |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on each control. |
| 3.3.1 Error Identification | Pass | Server-side validation names the group and problem (for example "Group 1 lists "water for pets" twice. Remove one."); the field gets `aria-invalid="true"` (rechecked Nov. 1, 2026). |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label; most have help text. |
| 3.3.4 Error Prevention (Legal, Financial, Data) | Pass | Clear all asks for confirmation before removing the visitor's saved checks. |
| 4.1.2 Name, Role, Value | Pass | Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | The new count is announced through a `role="status"` line after each check and after Clear all; the first count on load is silent. |

## Known notes

- Console messages on the test sites were only missing theme font files and media icon thumbnails (test-site artifacts, not module errors).
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.

## Screenshots

All in `screenshots/` (Oct. 23–29, 2026 test runs):

- `prep-d10-main-desktop-1280.png`, `prep-d11-main-desktop-1280.png` (default kit, 1280 wide)
- `prep-d10-main-mobile-390.png`, `prep-d11-main-mobile-390.png` (default kit, 390 wide)
- `prep-d10-two-desktop-1280.png`, `prep-d11-two-desktop-1280.png` (two-column pet kit, 1280 wide)
- `prep-d10-two-mobile-390.png`, `prep-d11-two-mobile-390.png` (two-column pet kit, 390 wide)
- `prep-checked-1280.png` (items checked)
- `prep-print-view.png` (1.0.0: print media emulated, the whole page as the browser's own Print shows it)
- `prep-d10-print-pdf-page1.png` (1.0.0: print PDF, page 1)
- `prep-print-only-this-checklist.png` (1.0.1: Print button output, second of two checklists)
- `prep-print-frame-webkit.png` (1.0.2: print document in WebKit, first of two checklists)
- `prep-print-frame-pdf.png` (1.0.2: Chromium PDF of the print document, second of two checklists)
- `prep-print-swap-iphone-screen.png` (1.0.3: iPhone 13 emulation, screen while printing, with Back to page)
- `prep-print-swap-iphone-print.png` (1.0.3: iPhone 13 emulation, print media, only the checklist)
- `prep-d10-layout-builder-form.png`, `prep-d11-layout-builder-form.png` (block form in the Layout Builder side panel)
