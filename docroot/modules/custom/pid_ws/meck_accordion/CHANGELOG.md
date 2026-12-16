# Changelog

## 1.3.0 (Dec. 16, 2026)

- The block's settings are strictly validated, so Drupal Canvas can offer it.
  Saved blocks and the settings form do not change.

## 1.2.0 (Dec. 15, 2026)

- Up to 25 panels in one accordion (was 20).
- New "Add panel" button under the panel list. The form starts with three
  panels, and more used to need a save and a second edit. Typed text stays in
  place when a panel is added. Saved blocks do not change.

## 1.1.0 (Dec. 9, 2026)

- Panel title style: a Panel title style choice next to the panel title
  heading level, so the panel titles can look like any level wherever the
  block is placed. It does not change the heading level. Saved blocks look
  the same (empty style: no class, no extra library).

## 1.0.3

- Clear the panel's opening class when the reveal ends, with a 300 ms fallback.
  Cancel pending cleanup on another toggle and skip the reveal for reduced motion.

## 1.0.2

- Add optional Meck Colors backgrounds for accordion headers and panels.
- Add an optional decorative Font Awesome icon to each panel header.

## 1.0.1 (Nov 17, 2026)
- Fix (MeckNC Checker): use the unique behavior `Drupal.behaviors.meckAccordionPanels`,
  the DOM property `meckAccordionPanelsSync` and once keys `meck-accordion-panels` /
  `meck-accordion-panels-hash`. The meck theme owns `Drupal.behaviors.meckAccordion`
  (Datum/USWDS); neither script may overwrite the other, whichever loads first.
- Selectors stay scoped to `[data-meck-accordion]` / `.meck-accordion__*`; no theme
  or Datum code is changed. Both accordions tested on the same page in both load orders.
- 1.0.0 was packaged and tested in sandboxes only (not IDE or production), but the
  patch version is bumped so the fixed code is unambiguous. No data/config changes.

## 1.0.0 (Nov 17, 2026)
- New: Meck Accordion block for Layout Builder (locked by Mike, Nov 17, 2026 8:28 AM ET).
- Three styles: Divider list, Cards, Numbered steps.
- Full rich text in every panel (headings, lists, links, images, tables, buttons, embeds).
- Several panels open at once; the editor picks which start open (all closed by default).
- Optional Expand all / Collapse all button per accordion (off by default).
- Every panel has a stable, editable link ID, unique on the page; `#link-id` opens and scrolls to it
  (load, hashchange, same-hash link).
- Meck palette tokens only; WCAG 2.2 AA: buttons in headings with aria-expanded / aria-controls,
  role=region + aria-labelledby, keyboard, visible focus, reduced motion, all content without JavaScript.
- The Datum accordion is not changed; no migration.
