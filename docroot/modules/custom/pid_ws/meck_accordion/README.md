# Meck Accordion

Version 1.2.0 · Drupal ^10.3 || ^11 · WCAG 2.2 AA

One Layout Builder block (**Add block → Mecklenburg Components → Meck Accordion**): a list of panels with a
title and rich text, in one of three styles. Replaces the look of the Datum accordion for new pages. The Datum
accordion is not changed or removed, and nothing is migrated (a later, separate job).

## Install
Copy `meck_accordion` to `docroot/modules/custom/pid_ws/` and `drush en meck_accordion`. Needs
meck_component_base 1.4.2 or later, block and filter. No entity types, no config entities, no update hooks:
all settings live in the block configuration (schema `block.settings.meck_accordion`).

## Editor form
- **Style**: Divider list (default), Cards or Numbered steps.
- **Panel title heading level**: H2 to H6 (default H3). Every panel title is a real heading with the button
  inside it.
- **Show an "Expand all / Collapse all" button**: off by default.
- **Panels** (up to 25; the form shows the saved panels plus 2 empty ones, at least 3 in all; "Add panel" adds more):
  - **Title** (plain text) and **Text** (CKEditor 5, opens on Full HTML when the editor may use it, else their
    first format; the same rule as the FAQ list and Step guide answers). Headings, lists, links, images, tables,
    buttons and embeds are all fine.
  - **Start open**: off by default (all panels start closed).
  - **Link ID**: the panel's own link (`#link-id`). Empty = made from the title when you save. Saved, so it
    does not change when the title changes; editable. Unique on the page: a link ID used by another panel or by
    another Meck Accordion in the same layout is refused with a message; IDs made from titles get -2, -3.
  - **Position**: the order of the panels. Clear a panel's title and text to remove it.

## Visitors
- Several panels can be open at once (opening one never closes another).
- `page#link-id` opens that panel and scrolls to it: on page load, on hashchange and when a link to the same
  hash is clicked again. The panel ID (`#link-id-panel`) works too.
- Without JavaScript every panel is open (`aria-expanded="true"`, nothing hidden), so all content is
  reachable and `#link-id` still jumps to the panel. The behavior closes the panels not marked Start open.
- Collapsed panels use `hidden="until-found"` where the browser supports it, so the browser's find opens them.
- Keyboard: Enter / Space (native button), Up / Down (wrap), Home / End between the headers of one accordion.
- Visible focus: 3px Meck purple ring. Reduced motion turns the reveal and the icon turn off. Forced colors
  keep the focus ring.
- Meck palette tokens only: purple #211746, teal #00768a, text #333333 and #5d594d, white, faded purple
  #f5f5fa, overlay gray #f5f5f6, border grays #c9c9c9 / #dedede (decorative). Every text pair is 4.5:1 or
  better (lowest: teal links on faded purple, 4.9:1).

## Markup (theme hooks)
`meck-accordion.html.twig`: `.meck-accordion.meck-accordion--{divider|cards|steps}[data-meck-accordion]`,
`.meck-accordion__item#link-id` > `hN.meck-accordion__heading` > `button.meck-accordion__button#link-id-button`
(`aria-expanded`, `aria-controls`, `data-start-open`), `.meck-accordion__panel#link-id-panel[role=region]`
(`aria-labelledby`) > `.meck-accordion__body` (the rich text). Library `meck_accordion/accordion`
(CSS + JS, core/drupal + core/once); `meck_accordion/builder` for the form.

## Tests
`tests/src/Unit/AccordionDataTest.php` (defaults, cleaning, link IDs, form checks) and
`tests/src/Kernel/AccordionKernelTest.php` (install, markup without JS, rich HTML, styles, schema, page
link IDs). Box e2e (Playwright, D10 + D11, 1280 and 390 wide) is described in the handoff report.

## 1.0.1: coexists with Datum/USWDS
The behavior is `Drupal.behaviors.meckAccordionPanels`. The meck theme's Datum
accordion owns `Drupal.behaviors.meckAccordion`; neither is overwritten, whatever
loads first. Our once keys are `meck-accordion-panels` and
`meck-accordion-panels-hash`, and the DOM property is `meckAccordionPanelsSync`.
Selectors stay scoped to `[data-meck-accordion]` / `.meck-accordion__*`. We never
select USWDS/Datum markup. No theme files are changed.
