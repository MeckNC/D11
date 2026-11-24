# WCAG 2.1 AA report – Fee Schedule 1.2.0 (first tested as 1.0.0)

First tested Oct. 24, 2026 (version 1.0.0) on local Drupal 10.3+ and Drupal 11 test sites, with the Mecklenburg (meck) theme stylesheet (`themes/custom/meck/dist/style.css`) loaded on the front end, using Playwright (Chromium) and axe-core. Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans (flow) | WCAG A/AA violations | WCAG-only sweep scans | Sweep violations | Lowest measured text contrast |
|---|---|---|---|---|---|
| Drupal 10 | 11 | 0 | 10 | 0 | 4.59:1 |
| Drupal 11 | 11 | 0 | 10 | 0 | 4.59:1 |

The flow scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states; they also run axe best-practice rules. The only best-practice finding is `heading-order` on the test case that deliberately uses an H3 heading directly under the page H1 (to test the heading-level setting); it is not a WCAG failure and does not occur at the default H2. The WCAG-only sweep (tags wcag2a, wcag2aa, wcag21a, wcag21aa) covers every case at 1280 and 390 with the meck theme CSS, plus filtered and no-match states.
`php -l`: no errors. YAML files parse. Twig templates load and compile on Drupal 10 and 11. (No PHPStan run for this release.)

## Manual / scripted checks

- Grouped main table (4 categories, 9 fees) and a simple table with no categories on grey background and H3, on Drupal 10 and 11 at 1280 and 390, plus the editor-built block.
- Filter: “permit” (3 rows, Permits only), Records category (3), “copy” + Records (2), “zzzz” no-match message, Clear (all 9, focus back), “rental” at 390 (cards).
- Bulk paste in the tray: tab-separated rows with a header line and Word smart quotes/dash imported as rows on save.
- Validation: missing effective and reviewed dates, a row without a fee and a pasted line without a service are rejected (“line 2 needs a service and a fee”), with `aria-invalid` on those fields.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | The block has no images. Decorative icons (search, sort, print) are `aria-hidden`; their meaning is always in text next to them. |
| 1.3.1 Info and Relationships | Pass | Table with caption, row headers and row-group headers; ARIA table roles preserved in card view. Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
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

## Known notes

- Console messages on the test sites were only missing theme font files (test-site artifacts, not module errors).
- axe marks some items as “needs review” in the Layout Builder tray (core admin styles); these are not module markup.
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.
- axe reports `th-has-data-cells` as **needs review** (not a violation) for the category row-group header rows, which by design have no data cells in their own row.

## 1.1.0 sorting and print (Oct. 28, 2026, Drupal 10 and 11, Playwright + axe-core, meck theme CSS)
- axe (wcag2a/2aa/21a/21aa + best-practice) at 1280 and 390, unsorted and sorted: 0 violations.
- 1.3.1 / 4.1.2: sort controls are `<button>`s inside `<th>`; only the sorted column has `aria-sort` (ascending/descending), verified after each click and keyboard Enter; focus stays on the button.
- 4.1.3: polite status "Sorted by Fee, low to high" / "high to low" / "Sorted by Service, A to Z".
- 1.4.10 Reflow: in the 390px card layout a labelled "Sort by" select does the same sort (verified).
- Fee money sort verified: $40, $75, $150 within Permits; $0.25, $10, $25 within Records.
- Print: the button calls `window.print()` once, marks 10 surrounding elements to hide and cleans up on `afterprint`. In print media `thead` is `table-header-group`, all 9 rows are table rows with `break-inside: avoid`, and the tools bar is hidden.

## 1.2.0 Import from Excel (Oct. 31, 2026, Drupal 10 and 11, Playwright + axe-core, Layout Builder block form)

Test workbook: 4 visible sheets ("Permits 2026" with columns out of order, "Parks (in order)" with an extra column and a cell that starts with a quote, "Too many" with 250 rows, "Empty") plus 1 hidden sheet.

- axe (wcag2a/2aa/21a/21aa + best-practice) on the import box, after loading a file: 0 violations on both sites. Before loading a file: 0 on Drupal 11; the first Drupal 10 scan flagged `color-contrast` on 4 nodes (the file and sheet labels and the help text) while the side tray was still opening. The Nov. 1 rerun on Drupal 10 (below) found 0 violations. axe lists color contrast as "needs review" only for text over the core off-canvas tray background; the status box text is #1b1b1b on #eef7f1 and errors are #8a1c1c on #fff4f4 (both above 4.5:1).
- 1.3.1 / 3.3.2 / 4.1.2: the file input, Sheet select and "First row is headers" checkbox are native controls with visible `<label for>` labels; the file input has help text through `aria-describedby`. The load control is a native `<button type="button">` (`button button--small usa-button usa-button--secondary`, 12px corners).
- 2.1.1 Keyboard: sheet chosen with the keyboard, then Tab to the button and Enter (tested). Focus order follows the visual order.
- 2.4.7 Focus Visible: 3px #1a4d8f outline on the file input, select and checkbox. In the Layout Builder side tray the load button (#555 background) gets a 3px white outline with a 5px #1a4d8f ring outside it.
- 3.3.1 Error Identification / 4.1.3 Status Messages: messages go to a polite `role="status"` region (cleared, then set after 50 ms so repeats are announced). Errors start with "Error:", set `aria-invalid="true"` on the file input and add the message to its `aria-describedby`. Tested: no file chosen (focus moves to the file input), wrong file type (.txt), a sheet with 250 rows (refused, paste box unchanged), an empty sheet. Success messages say how many rows were loaded, from which sheet, how columns were matched and what to do next.
- 1.4.1 Use of Color: errors are marked by the "Error:" text, not color alone. Poppy red is not used.
- Results: "Permits 2026" matched by headings into Category, Service, Fee, Unit, Notes with money shown as in Excel ($150.00, $425.50). "Add the pasted fees" added 4 fees and announced it. "Parks (in order)" with the header box unchecked loaded the header row too; the existing server rule skipped it as a header, and saving the block added 3 more fees (7 total, quote cell kept as "Early bird" price).
- Privacy: no request during the test carried the file (checked every POST). The controls have no `name` attribute.
- No JavaScript: the import box stays `hidden`; the paste box works as before.
- No JavaScript console errors.

## 1.2.0 recheck for the user guide (Nov. 1, 2026, Drupal 10.6.20, Playwright + axe-core 4.14.0, meck theme CSS)

EXAMPLE data: 9 fees in 3 categories (Permits, Records, Parks), H2 title, filter, category, sort and print on, a document link and a contact link. EXAMPLE workbook: 2 visible sheets ("Fees 2026" with columns Service, Fee, Unit, Category, Notes; "Old 2025").

- Front end at 1280 and 320 CSS px: axe (wcag2a/2aa/21a/21aa) 0 violations; with best-practice rules added also 0. Only `th-has-data-cells` is "needs review" (the category row-group headers, by design). Filtered state ("copy", 2 of 9 fees): 0 violations.
- 1.4.10 Reflow at 320: rows are labeled cards (`display: block`), no horizontal scrolling of the page or the block.
- Heading is a real H2 (default level). The block adds no external-link icon.
- Block form in the Layout Builder side tray (WCAG tags): 0 violations (color contrast "needs review" only over the core tray background). Import box before and after loading the workbook: 0 violations.
- "First row is headers" is checked by default; the 5 rows of "Fees 2026" were matched by heading and loaded as tab-separated plain text. The file input, Sheet select and checkbox have no `name`.
- With "Replace the current fees" checked, "Add the pasted fees" replaced the starter fee with 5 fees ("5 fees added from the pasted text.") and the Replace checkbox was unchecked afterward.
