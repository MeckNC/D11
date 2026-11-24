# Responsive Table Builder: WCAG 2.1 AA conformance report

Module: `responsive_table_builder` 1.1 (Drupal ^10.3 || ^11), with header color styles and CKEditor 5 cells. Report date: 2026-10-22. Tested on Drupal 10.6.20 and 11.4.11 with the Olivero front end and the Claro admin theme. Tests ran in headless Chromium (Playwright) with axe-core and the Chrome DevTools Protocol accessibility tree.

**Result:** no automated failures on either version. The module supports every applicable WCAG 2.1 A and AA criterion that automated and scripted testing can check. Manual screen reader testing (NVDA, JAWS, VoiceOver) has not been done yet and is required, especially for stacked mode.

## Automated and scripted checks

| Check | Drupal 10 | Drupal 11 |
|---|---|---|
| Semantics: caption, thead/tbody, th scope, valid header refs, unique ids | Pass | Pass |
| axe, Layout Builder builder (.rtb-builder in the panel) | Pass | Pass |
| axe, whole Layout Builder panel | Pass | Pass |
| axe, field builder on the node form | Pass | Pass |
| axe, front end at 1280, 640, 390, 320 (7 LB tables) | Pass | Pass |
| axe, Article field at 1280 and 390 | Pass | Pass |
| AX tree desktop vs stacked: 1 table, 5 rows, 4 col headers, 3 row headers, 13 cells | Pass | Pass |
| Builder AJAX ops: focus target and announcement (10 ops, including Edit row) | Pass | Pass |
| Validation: empty caption shows an error with aria-invalid, and the table is kept | Pass | Pass |
| Keyboard: Tab reaches the scroll region, arrows scroll, 3 px focus outline | Pass | Pass |
| Text spacing at 390 and 320 px: nothing clipped, no overflow | Pass | Pass |
| 200% and 400% zoom: no page overflow | Pass | Pass |
| 320 px: no page overflow | Pass | Pass |
| Container queries in narrow LB columns (2 and 3 columns stack or scroll at 1280) | Pass | Pass |
| Field on Article: desktop table at 1280, stacked at 390 | Pass | Pass |
| No-JS: Add row, Add column and Edit row work as full submits, and the table saves | Pass | Pass |
| Visually hidden caption still names the table and region | Pass | Pass |
| Print: full table shown, hint hidden | Pass | Pass |
| Header styles: classes on the right th cells (purple both, teal columns, gold rows, default none) at 1280 and 390 | Pass | Pass |
| Header styles: measured pixel contrast of header text 4.5:1 or more (lowest: teal 5.31:1) | Pass | Pass |
| Link in a purple header: text 4.5:1 or more, 3 px focus outline 3:1 or more, underlined | Pass | Pass |
| CKEditor in the LB panel: bold (Ctrl+B), bulleted list and link (Ctrl+K) save as HTML | Pass | Pass |
| CKEditor in the LB panel: toolbar fits (no sideways scroll), dropdowns and link balloon above the panel, balloon focused | Pass | Pass |
| Formatted cells (bold, list, 2 paragraphs, link) render in the desktop table and stacked cards | Pass | Pass |
| Row-at-a-time editing: at most one row of editors open (4 here); Edit row moves focus to the row | Pass | Pass |
| No-JS: every row opens with labelled plain textareas and a format select; formatted HTML saves | Pass | Pass |
| Browser console errors | None | None |

## Criteria

| SC | Name | Level | Status | Notes |
|---|---|---|---|---|
| 1.1.1 | Non-text Content | A | Supports | The module outputs no images. The scroll hint's arrow icon is aria-hidden, and its meaning is in the text. With a format like core Basic HTML or a site "Simple" format, cells cannot contain images. If full_html is allowed, alt text for images in cells is the editor's job. |
| 1.2.1 | Audio-only and Video-only (Prerecorded) | A | Not applicable | No media. |
| 1.2.2 | Captions (Prerecorded) | A | Not applicable | No media. |
| 1.2.3 | Audio Description or Media Alternative (Prerecorded) | A | Not applicable | No media. |
| 1.2.4 | Captions (Live) | AA | Not applicable | No media. |
| 1.2.5 | Audio Description (Prerecorded) | AA | Not applicable | No media. |
| 1.3.1 | Info and Relationships | A | Supports | Optional block/formatter heading (1.2.0) is a real H1–H6 chosen per placement. Semantic <table> with caption as first child, thead/tbody, th with scope=col/row on every header, and aria-describedby for the description. Stacked mode keeps explicit table/rowgroup/row/columnheader/rowheader/cell roles, verified in the Chromium AX tree on D10 and D11. Manual screen reader testing of stacked mode is still required. |
| 1.3.2 | Meaningful Sequence | A | Supports | Stacked cards keep source order: row header first, then cells left to right. Visible labels are real spans placed before each value, not CSS ::before content. |
| 1.3.3 | Sensory Characteristics | A | Supports | The scroll hint gives a keyboard instruction and does not rely on shape or position alone. |
| 1.3.4 | Orientation | AA | Supports | Works in portrait and landscape. No orientation lock. |
| 1.3.5 | Identify Input Purpose | AA | Not applicable | The builder collects no personal data about the user. |
| 1.4.1 | Use of Color | A | Supports | Header cells are bold, tinted and programmatically th. A header color style is only decoration on top of that. Links in cells stay underlined, including in colored headers. Errors use Drupal's text messages plus aria-invalid. |
| 1.4.2 | Audio Control | A | Not applicable | No audio. |
| 1.4.3 | Contrast (Minimum) | AA | Supports | axe found 0 contrast violations on the front end. Every header style is checked for at least 4.5:1 when saved and when rendered. Measured from pixels, the lowest is teal at 5.31:1, and purple is 16.46:1. Links in colored headers use the header text color. Links in default headers use #1a4d8f (7.2:1), because the theme's #1475ad was 4.3:1 on the gray header (found and fixed during this run). 1.6.3: on the meck theme's teal first header row, text in header cells (including the `<p>` of plain-text cells) takes the cell's white (5.31:1; it was #333 at 2.38:1 on node 533) and header links use that white, underlined (was #1a4d8f, 1.58:1). 1.6.4: stacked-card labels use palette Dark Grey #5d594d (7.00:1 on white). A manual computed-colour pass in the dark Layout Builder panel found a minimum of 4.95:1 for module text. Core off-canvas buttons (#f5f5f5 on #777, 4.48:1) are overridden for the module's own buttons (white on #555). |
| 1.4.4 | Resize Text | AA | Supports | No loss of content or function at 200% zoom on D10 or D11. |
| 1.4.5 | Images of Text | AA | Not applicable | No images of text. |
| 1.4.10 | Reflow | AA | Supports | No page-level horizontal scroll at 320 px or at 400% zoom (1280 to 320 CSS px). Stacked mode reflows into cards, including paragraphs and lists in cells. Scroll mode uses the data-table exception: only the table region scrolls, and it is keyboard-operable. In the 300 px Layout Builder panel, the CKEditor toolbar fits and groups extra buttons under "Show more items", so the panel does not scroll sideways. |
| 1.4.11 | Non-text Contrast | AA | Supports | Cell borders are #737373 on white (4.7:1). The focus outline is a 3 px #1a4d8f ring. Inside colored headers, links get a 3 px outline in the header text color (16.46:1 on purple; at least 4.5:1 for every style). The meck theme focus color #2491ff is not used there, because it is only 1.66:1 on teal. Since 1.6.3 the same 3 px outline in the cell text color is used for links in the meck theme's teal first header row (white, 5.31:1). Since 1.6.4, on the meck theme, links in gray header cells (#e9eef3) get a 0.25rem palette Bright Blue #2058ca outline (5.43:1; the theme's #2491ff was 2.74:1). Builder buttons and inputs meet 3:1. Forced-colors mode keeps borders and focus rings. |
| 1.4.12 | Text Spacing | AA | Supports | With WCAG text-spacing overrides at 390 and 320 px, there was no clipped cell or caption text and no page overflow. Automatic hyphenation inherited from the theme is turned off. |
| 1.4.13 | Content on Hover or Focus | AA | Not applicable | The module adds no hover or focus popups. A title on <abbr> is a browser tooltip. |
| 2.1.1 | Keyboard | A | Supports | The scroll region is reached by Tab (tabindex=0 while it overflows, always without JS) and scrolls with the arrow keys (scrollLeft 0 to 191 in the test). Every builder control is a native input or button. |
| 2.1.2 | No Keyboard Trap | A | Supports | Tab moves into and out of the scroll region and through the builder. |
| 2.1.4 | Character Key Shortcuts | A | Not applicable | No shortcuts. |
| 2.2.1 | Timing Adjustable | A | Not applicable | No time limits. |
| 2.2.2 | Pause, Stop, Hide | A | Not applicable | No moving content. |
| 2.3.1 | Three Flashes or Below Threshold | A | Not applicable | No flashing. |
| 2.4.1 | Bypass Blocks | A | Not applicable | Provided by the theme. Scroll regions are named landmarks. |
| 2.4.2 | Page Titled | A | Not applicable | Provided by core and the theme. |
| 2.4.3 | Focus Order | A | Supports | After each AJAX operation, focus moves to a logical control. For example, after a move it lands on the same button in the new position, or on the opposite button at an edge. After Add column it lands on the new cell. Edit row N content moves focus to the "Editing row N" note at the top of that row, and Tab continues into its first cell editor. Verified for 10 operations on D10 and D11. |
| 2.4.4 | Link Purpose (In Context) | A | Supports | The module adds no links. Editors add links in cells with CKEditor and are responsible for the link text. |
| 2.4.5 | Multiple Ways | AA | Not applicable | Site-level. |
| 2.4.6 | Headings and Labels | AA | Supports | Optional heading above the table (1.2.0) with an editor-chosen level. Each cell editor is labelled by position, e.g. "Row 2, Column 3 content" and "Row 2, Column 3 cell type". Buttons say what they do, e.g. "Move column 3 right" and "Edit row 2 content". Header cells carry a hint to keep them short, plus a warning over 60 characters. |
| 2.4.7 | Focus Visible | AA | Supports | The scroll region has a 3 px solid #1a4d8f outline. Builder buttons in the off-canvas panel have a white outline plus a blue ring. |
| 2.5.1 | Pointer Gestures | A | Supports | No path-based or multipoint gestures. Horizontal scrolling also works with the keyboard and the scrollbar. |
| 2.5.2 | Pointer Cancellation | A | Supports | Native buttons only (activate on up-event). |
| 2.5.3 | Label in Name | A | Supports | Accessible names match the visible labels and button text. |
| 2.5.4 | Motion Actuation | A | Not applicable | No motion input. |
| 3.1.1 | Language of Page | A | Not applicable | Provided by core and the theme. |
| 3.1.2 | Language of Parts | AA | Supports | Depends on the cell's text format. With CKEditor, editors can mark language if the format allows lang. Version 1.0 cells allow lang on <a>, <abbr>, <strong>, <em>, <b> and <i>. |
| 3.2.1 | On Focus | A | Supports | Focusing a control or the scroll region causes no change of context. |
| 3.2.2 | On Input | A | Supports | Checkboxes, selects and radios cause no change of context. Only explicit buttons run AJAX operations. |
| 3.2.3 | Consistent Navigation | AA | Not applicable | Site-level. |
| 3.2.4 | Consistent Identification | AA | Supports | The same controls have the same names in every row and column. |
| 3.3.1 | Error Identification | A | Supports | An empty caption gives the error "Table caption is required.". The field gets aria-invalid=true, and the table content is kept. Saving with no cell content gives "Add content to at least one table cell." |
| 3.3.2 | Labels or Instructions | A | Supports | Every input has a visible label. There is help text for row-at-a-time editing, header cells (keep them short), header color styles (each option shows its contrast), size limits and breakpoints. |
| 3.3.3 | Error Suggestion | AA | Supports | Error messages say what to do. |
| 3.3.4 | Error Prevention (Legal, Financial, Data) | AA | Not applicable | No legal or financial transactions. Changes are saved only with Layout Builder's Save layout or the node Save button. |
| 4.1.1 | Parsing | A | Supports | Server-rendered, well-formed markup. IDs are unique per page, including duplicates of the same table (an "--2" suffix). This criterion is obsolete in WCAG 2.2. |
| 4.1.2 | Name, Role, Value | A | Supports | The table is named by its caption, including a visually hidden caption (verified). The scroll region is role=region, named by the caption. Builder inputs have programmatic labels, and each CKEditor box is labelled by its cell. Toolbar buttons expose their state, such as aria-pressed=true for Bold. axe found 0 violations in the builder (Layout Builder panel and node form) and on the front end. |
| 4.1.3 | Status Messages | AA | Supports | Each builder operation is announced with Drupal.announce, e.g. "Row 3 moved to position 4." and "Editing row 2.", and is shown in a visible status box. |

## Not tested / caveats

- Screen readers were not tested: NVDA, JAWS, VoiceOver (macOS/iOS) and TalkBack. Do this before production, especially for stacked mode: check that headers are announced and table navigation keys work.
- Only Chromium was tested. Firefox and Safari were not run. They behave differently with tables whose CSS display is changed, which is why the explicit ARIA roles are there.
- Windows High Contrast was emulated with forced-colors in Chromium and checked visually only.
- Print was emulated with print media at 390 px. A real printout was not checked.
- Zoom was tested as equivalent CSS viewports (deviceScaleFactor), not with browser zoom UI.
- Core Drupal: the off-canvas panel's default button colours are 4.48:1, which is a core issue. The module overrides them for its own buttons only; core buttons such as Add block/Update in the panel are out of scope.
- colspan and rowspan are not supported, by design.
- The header color palette was taken from the public CSS of www.mecknc.gov, not from the site's admin UI or theme source. Check the class names and hex values against the real theme. The contrast checks cover the module's configured hex values.
- CKEditor was tested with the mouse-free paths used here (keyboard shortcuts and the toolbar in the Layout Builder panel). CKEditor's own accessibility, such as Alt+F10 toolbar focus and its screen reader output, is CKEditor's and was not retested.
- With full_html, editors can put headings, images or nested tables in cells. These are allowed but discouraged, and were not tested in stacked mode.
- Editors are responsible for meaningful captions, link text, and choosing correct header cells.

## 1.2.0 retest (23 Oct 2026)

- Title and heading settings: heading level H1–H6 chosen per placement
  (1.3.1, 2.4.6), display style set separately, highlight bar decorative
  (CSS pseudo-element, hidden in forced colors). Heading text color and
  contrast unchanged.
- axe (WCAG 2.1 A/AA) on the block form and on an H3 styled as H2 with the
  Teal highlight: 0 violations on Drupal 10 and 11.

## 1.2.1 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.3.0 retest: Paste from spreadsheet (23 Oct 2026)

Tested on Drupal 10 and 11 in the field widget (with and without
JavaScript) and the Layout Builder block form, pasting the Charlotte Hornets
roster (18 rows × 7 columns) as plain TSV and as an Office-HTML/`&nbsp;`
wrapped copy.

- **1.3.1 Info and Relationships:** the imported table matched the source
  exactly, with `th scope="col"` on the first row and `th scope="row"` on the
  first column when the options were chosen. No Office markup, inline styles
  or non-breaking spaces reached any cell.
- **3.3.2 Labels or Instructions:** the paste box has a visible label
  ("Spreadsheet cells") and the instruction "Copy cells from Excel or Google
  Sheets and paste here. Formatting is not kept.", linked with
  `aria-describedby`. "Replace current table" is marked required when it
  applies.
- **3.3.1 Error Identification / 3.3.3 Error Suggestion:** empty paste, more
  than 30 rows or 10 columns, an over-long cell, and an unchecked "Replace
  current table" each show an "Error:" message in the field's description
  (linked with `aria-describedby`), set `aria-invalid="true"` and move focus
  to the field.
- **4.1.3 Status Messages:** preview, error and import results are announced
  through `Drupal.announce` (aria-live) and shown in a visible status
  (`role="status"`); focus moves to the preview or the status.
- **3.3.4 Error Prevention (applied as good practice):** a table with content
  is replaced only after "Replace current table" is checked and a preview of
  the exact pasted data has been shown.
- axe-core (WCAG 2.1 A/AA + best practice) on the form with the preview,
  after import, in the off-canvas panel and on the rendered table: 0
  violations from the paste feature on Drupal 10 and 11. (On the Drupal 10
  test site the article page shows the same table twice, in two blocks, so
  axe flags `landmark-unique` for two scroll regions with the same caption;
  that comes from the test site's block layout, not from the import.)

