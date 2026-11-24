# Project Status Tracker: WCAG 2.1 AA report (1.2.0)

The 1.2.0 retest (folding document lists) is at the end. The table below is
the 1.0.2 baseline; the 1.1.0 and 1.2.0 sections list what changed.

Tested 23 Oct 2026 on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro
Layout Builder), in Chromium with axe-core. All content was EXAMPLE data.

**Result: passes WCAG 2.1 AA. axe found 0 violations** on every layout
(1280 and 390 px, 5 and 8 phases) and on the Layout Builder form.

| Criterion | Result | Evidence |
|---|---|---|
| 1.1.1 Non-text content | Pass | Image alt text comes from the media item. Icons are `aria-hidden`. A text description link is offered for maps. |
| 1.3.1 Info and relationships | Pass | The section is labelled by the h2. Panels are h3 and update titles h4. Phases are an `ol`, facts a `dl`, dates use `time`. |
| 1.3.2 Meaningful sequence | Pass | DOM order matches the visual order; the stepper goes from vertical to horizontal with CSS only. |
| 1.4.1 Use of color | Pass | Each phase has its status as text ("Completed", "Current phase", "Upcoming"), plus `aria-current="step"`. |
| 1.4.3 Contrast | Pass | Title 15.2:1. Body text 17.2:1. Muted text 6.2 to 6.7:1. Links 9.0 to 9.6:1. Badge 16.5:1. |
| 1.4.10 Reflow | Pass | At 320 px there is one column and no horizontal scroll. |
| 1.4.11 Non-text contrast | Pass | Dot borders: #211746 is 16.5:1 and #565c65 is 6.7:1. The focus ring is #1a4480. |
| 1.4.12 Text spacing | Pass | No clipping at 390 px with WCAG spacing applied. |
| 2.1.1 Keyboard | Pass | All links can be reached with Tab; there are no other controls. |
| 2.4.4 Link purpose | Pass | Document links include the type and size; update links say where they go. |
| 2.4.6 Headings and labels | Pass | Descriptive panel headings, which editors can change. |
| 2.4.7 Focus visible | Pass | 3 px solid #1a4480 outline with a 2 px offset. |
| 3.3.1 / 3.3.3 Errors (editor) | Pass | Per-item messages such as "Phase 2: only one phase can be the current phase." Bad fields get `aria-invalid`; `javascript:` URLs are rejected. |
| 4.1.2 Name, role, value | Pass | Native elements only. |
| 4.1.3 Status messages (editor) | Pass | Announcements: "Phase 2 added.", "Phase 3 moved to position 2.", "Phase 2 removed. 2 left." |

Other checks:

- With no JavaScript, everything shows on the front end. (Since 1.1.0 the
  module ships `js/picker.js` for the block form only; since 1.2.0,
  `js/collapse.js` folds the document lists. See below.)
- No motion is used.
- No console errors.
- axe's "incomplete" contrast items (the text over the line and the image
  caption) were measured by hand and pass.

## 1.0.2 retest (23 Oct 2026)

- Full suite rerun on Drupal 10 and 11: 0 axe violations (form, full and
  many at 1280 and 390), no validation or console errors.
- New: an Acquia DAM image chosen through the Media Library in the Layout
  Builder form (DAM download and sync off) is saved and renders from the
  Widen CDN with the DAM alt text, caption and text-description link.

## 1.0.3 retest: title settings (23 Oct 2026)

Added the shared HeadingSettingsTrait (Title, Heading level H1 to H6 default
H2, Display heading style, Highlight, Text align center). The heading level
sets the real `<hN>`; the display style and highlight only change the look
(1.3.1, 2.4.6). Inner headings stay one level below the title, so the outline
has no skipped levels. Retested on D10 and D11: the form fields have labels
and descriptions, an editor-built block with level H2, display H4, gold
highlight and centred text rendered
`<h2 class="… meckco-heading-4 meckco-highlight secondary-color-gold meckco-heading-text-align--center">`,
and axe found 0 violations in the module on every page tested.

## 1.0.4 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.

## 1.1.0 retest: documents from the Media Library, by phase (Nov. 1, 2026)

Tested Nov. 1, 2026 on Drupal 10 and Drupal 11 test sites (Olivero front
end with the meck theme's `dist/style.css` added, Claro Layout Builder), in
Chromium with axe-core, WCAG 2.1 A and AA tags. All content was EXAMPLE
data. 51 of 51 browser checks passed on each site.

**Result: passes WCAG 2.1 AA. axe found 0 violations** on the front end at
1280 and 320 px (a 5-phase tracker with 7 documents in 4 groups, and a
1.0.6-style tracker with 2 older links), on the Layout Builder form after a
local pick and with 3 phases and 6 documents, and on the page saved from
the form.

| Criterion | Result | Evidence (1.1.0) |
|---|---|---|
| 1.1.1 Non-text content | Pass | File icons (Font Awesome `<i>`, or the SVG fallback) are in an `aria-hidden` span. The "PDF · 2.4 MB" badge is `aria-hidden`; the link holds " (PDF, 2.4 MB)" as screen-reader text, so nothing is said twice. |
| 1.3.1 Info and relationships | Pass | Documents are a `ul` per phase, under a real heading one level below the panel heading (h4 under the h3 "Related documents" with an H2 title). With no phase used, there are no subheadings. Dates use `<time datetime>`. |
| 1.4.1 Use of color | Pass | Icon colors by file type are extra; the type is also in the badge and the link text. |
| 1.4.3 Contrast | Pass | Badge text #1b1b1b 17.2:1. "Updated" date #5d594d 7.0:1. Group headings #211746 16.5:1. Form buttons: Add white on #d93838 4.6:1; Move/Remove #b51f1f on white 6.6:1. The "Phase: ..." badge (white on #211746, 16.5:1) is fixed under the meck theme (it was 1.3:1, see the changelog). |
| 1.4.10 Reflow | Pass | At 320 px, no horizontal scroll; long file names wrap. |
| 1.4.11 Non-text contrast | Pass | File icons 6.5 to 15.4:1. The badge border (#a9aeb1, 2.2:1) is decorative: the badge text identifies it. Form buttons: outline 2px #b51f1f, focus ring #1a4480. |
| 2.4.1 / 2.4.4 Link purpose | Pass | Each timeline phase links to its documents: "2 documents" plus screen-reader text ": Planning"; the target group heading is underlined on `:target`. Document links say the title, type and size. No external-link icon is added. |
| 2.4.6 Headings and labels | Pass | Form labels: Document, Title, Show under phase. Picker buttons: Choose document, Replace document, Remove document. |
| 3.3.1 / 3.3.3 Errors (editor) | Pass | "Document 5: choose a document.", "Document 2: this older link needs a Title, or choose a document." |
| 4.1.2 Name, role, value | Pass | Native buttons, select and inputs. The picker's read-only facts are a list. |
| 4.1.3 Status messages (editor) | Pass | "Selected document: [name] ([type, size, Updated date])." after a pick, the Title fill-in ("Filled in from the media name. You can change it."), "No document selected yet." after Remove, and "Phase 4 removed. 3 left. Its document now has no phase." |

Notes:

- The front end still needs no JavaScript. The block form needs it for the
  Media Library dialog (core), the Title fill-in and the live "Show under
  phase" labels.
- The Acquia DAM browser itself was not tested against a live DAM (the test
  sites have none). DAM document media that already exist were picked by
  replaying the picker's selection step; their title fill-in, facts, DAM
  date (Aug. 18, 2021) and Widen links were checked.
- With the meck theme missing, the plain SVG file icon is shown (checked).
- Ignored console errors: the meck CSS copied into the test sites asks for
  fonts that are not there (404), and Media Library thumbnail 404s.

## 1.2.0 retest: folding document lists (Nov. 1, 2026)

Tested Nov. 1, 2026 on the Drupal 10 and Drupal 11 test sites (Olivero
front end with the meck theme's `dist/style.css` added, Claro Layout
Builder), in Chromium with axe-core, WCAG 2.1 A and AA tags, reduced motion.
All content was EXAMPLE data. Front-end suite: 59 of 59 checks passed on
each site. The 1.1.0 browser suite, rerun with the new radios: 55 of 55 on
each site.

**Result: passes WCAG 2.1 AA. axe found 0 violations** at 1280, 390 and
320 px on a tracker set to Open, one set to Closed, a block saved before
1.2.0 (no setting, read as Open) and a tracker with no phase groups (one
fold); on the markup visitors get with every Drupal script blocked; on the
Layout Builder form with the new radios; and on the page saved from the
form. No sideways scroll at 320 px.

| Criterion | Result | Evidence (1.2.0) |
|---|---|---|
| 1.3.1 Info and relationships | Pass | Each toggle is inside the real group heading (h4 under the h3 "Related documents" with an H2 title), so the outline is unchanged. With no phase groups the h3 panel heading holds the toggle. The count is text ("Documents (2)"). |
| 1.3.2 Meaningful sequence | Pass | Each button controls the list that follows it in the same group. |
| 1.4.1 Use of color | Pass | The current phase's group says "Current phase" in text; the #ef3e3d badge border is an accent only. |
| 1.4.3 Contrast | Pass | Toggle text #211746 16.5:1 on white (15.1:1 on the #f5f5fa hover). Count #5d594d 7.0:1. Badge text #1b1b1b 17.2:1. |
| 1.4.10 Reflow | Pass | At 320 px, headings wrap by word, the chevron stays at the end, and a phase's "N documents" link stays on one line in the text column (fixed in 1.2.0; it wrapped letter by letter). No horizontal scroll, JavaScript on or off. |
| 1.4.11 Non-text contrast | Pass | Chevron #211746 16.5:1. Focus ring 3 px solid #1a4480 (9.6:1). The group border #dfe1e2 and the #ef3e3d badge border (3.9:1) are decorative; the text names the control. In forced colors the buttons get a ButtonText border. |
| 2.1.1 Keyboard | Pass | Native `<button type="button">`: Enter and Space toggle and focus stays on the button. Tab from an open toggle goes to its first document; from a folded one it skips the hidden links to the next toggle. |
| 2.4.3 Focus order | Pass | A phase's "3 documents" link opens that group and moves focus to its button (in view, address set). |
| 2.4.4 Link purpose | Pass | Unchanged: "3 documents" plus screen-reader text ": Permits and bidding". |
| 2.4.7 Focus visible | Pass | 3 px solid #1a4480 outline, 2 px offset, on the toggles. |
| Motion (extra; 2.3.3 is AAA) | Pass | The chevron turn (0.2 s) is off with `prefers-reduced-motion: reduce`. |
| 4.1.2 Name, role, value | Pass | Name "Planning, Documents (2)" (plus "Current phase" on the current group), role button, `aria-expanded` true or false, `aria-controls` points to the list in the same group; folded lists use `hidden`. The chevron is `aria-hidden`. Editor: the **Documents at page load** radios are a fieldset with the legend "Documents at page load" and a description. |

Notes:

- Without JavaScript (and with every Drupal script blocked) the headings
  stay plain headings, no button or chevron shows, and every list shows
  even when the setting is Closed. Folded lists print.
- A visit to a group's address (for example `#...-docs-p2`) opens it.
- Blocks saved before 1.2.0 are read as Open; no update hook is needed.
- Ignored console errors, as in 1.1.0: meck font 404s from the copied theme
  CSS, Media Library thumbnail 404s, and the sandboxes' CKEditor 5 plugin
  load errors (they also occur on core's own node form).
