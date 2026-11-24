# WCAG 2.1 AA report – Contact Us Router 1.0.1 (first tested as 1.0.0)

First tested Oct. 24, 2026 (version 1.0.0) on local Drupal 10.3+ and Drupal 11 test sites, with the Mecklenburg (meck) theme stylesheet (`themes/custom/meck/dist/style.css`) loaded on the front end, using Playwright (Chromium) and axe-core. Test content used a test bundle and EXAMPLE text.

## Retest of 1.0.1 – Nov. 1, 2026

Drupal 10 local test site, meck theme CSS, Playwright (Chromium) and axe-core (tags wcag2a, wcag2aa, wcag21a, wcag21aa). Test content: 4 EXAMPLE topics (one with an extension, one 211, one 311, one with an external online-form link), interpreter phone 704-555-0123 and the 711 relay line.

- Front end at 1280, 390 and 320 wide, before and after choosing a topic: 0 violations; no element or page overflow.
- Title is H2 and each department name is H3. The status message reads “Showing who to contact: EXAMPLE Assessor’s Office. It is after the topics.” Focus stays on the radio; Arrow Down moves to the next topic and updates the panel and status.
- Phone links: `tel:+17045550130,45` (“704-555-0130 x 45”), `tel:211` (“211 (community help line)”), `tel:311` (“311 (city and county services)”), `tel:711` (“711 (TTY relay)”).
- Buttons: online form `usa-button usa-button--secondary`, department page `usa-button usa-button--outline`; the external link ends with the hidden text “(another website)”. No external-link icons are added by the component.
- No JavaScript: picker hidden, all 4 panels listed.
- Layout Builder tray with default groups: 0 violations. With every group open: 1 color-contrast finding on the **Add topic** button, which uses Drupal core's off-canvas button style (`core/misc/dialog/off-canvas/css/button.css`, light text on #777), not module CSS. See Known notes.

## Automated results (1.0.0, Oct. 24, 2026)

| Site | axe scans (flow) | WCAG A/AA violations | WCAG-only sweep scans | Sweep violations | Lowest measured text contrast |
|---|---|---|---|---|---|
| Drupal 10 | 11 | 0 | 8 | 0 | 8.85:1 |
| Drupal 11 | 11 | 0 | 8 | 0 | 8.85:1 |

The flow scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states; they also run axe best-practice rules. The only best-practice finding is `heading-order` on the test case that deliberately uses an H3 heading directly under the page H1 (to test the heading-level setting); it is not a WCAG failure and does not occur at the default H2. The WCAG-only sweep (tags wcag2a, wcag2aa, wcag21a, wcag21aa) covers every case at 1280 and 390 with the meck theme CSS, plus a chosen topic.
`php -l`: no errors. YAML files parse. Twig templates load and compile on Drupal 10 and 11. (No PHPStan run for this release.)

## Manual / scripted checks

- Main (4 topics) and simple (2 topics, faded-purple background, H3, blue buttons) on Drupal 10 and 11 at 1280 and 390, plus the editor-built block.
- Keyboard: Tab to the first radio, Space selects (panel and status update), Arrow Down moves to the next topic and updates the panel; mouse click on a card label; focus stays on the radio.
- No JavaScript: picker hidden, all 4 panels listed.
- Validation: a `tel:` link in the online-form URL field is rejected (“Use the Phone or Email field…”) and button text is required when a link is set, with `aria-invalid` on both fields.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | The only images are decorative inline SVG icons, marked `aria-hidden` and `focusable="false"`; the module has no images or media. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels and a fieldset with a legend; heading levels follow the chosen level and department names are one level lower. Facts have visually hidden labels (Office, Phone, Email, Hours). |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | State is always text or icon + text. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 8.85:1; button colors limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (checked on every case). |
| 1.4.11 Non-text Contrast | Pass | Focus rings and control borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Every control works with the keyboard (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order. |
| 2.4.4 Link Purpose (In Context) | Pass | Button text is set by the editor and required when a link is set; links to other websites add “(another website)”; N11 numbers add a hint such as “711 (TTY relay)”. |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on each control. |
| 3.2.2 On Input | Pass | Choosing a radio shows content after the list and announces it; focus and context do not change. |
| 3.3.1 Error Identification | Pass | Server-side validation names the item and field; fields get `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label and help text. |
| 4.1.2 Name, Role, Value | Pass | Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | The chosen department is announced in a polite status region (`role="status"`). In the editor form, adding, removing or moving a topic is announced. |

## Known notes

- Console messages on the test sites were only missing theme font files (test-site artifacts, not module errors).
- axe marks some items as “needs review” in the Layout Builder tray (core admin styles); these are not module markup.
- In the Layout Builder tray, the **Add topic** button uses Drupal core's off-canvas button colors (#f5f5f5 text on #777, below 4.5:1) under Olivero/Claro on the test site. It is core admin styling, not module markup; recheck under the Gin admin theme used on the live site.
- Screen reader spot checks with NVDA/JAWS/VoiceOver should still be done on the County site before launch; automated tools cannot confirm announcement wording.

## Screenshots

Module screenshots from the Oct. 24, 2026 test (Drupal 10 at 1280 and 390, Drupal 11 at 1280 and the tray):

- `screenshots/crt-d10-chosen-1280.png`
- `screenshots/crt-d10-chosen-mobile-390.png`
- `screenshots/crt-d11-main-desktop-1280.png`
- `screenshots/crt-d11-simple-desktop-1280.png`
- `screenshots/crt-d11-layout-builder-form.png`
