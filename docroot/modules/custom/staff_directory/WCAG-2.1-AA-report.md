# WCAG 2.1 AA report – Staff Directory 1.0.0

Tested Oct. 23, 2026 (1.0.0; 1.1.7 tested Oct. 29, 2026, see below) on local Drupal 10.3+ and Drupal 11 test sites, Olivero front end with the Mecklenburg (meck) theme CSS loaded and without it, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test content used a test bundle and EXAMPLE text.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 23 | 0 | 4.59:1 |
| Drupal 11 | 23 | 0 | 4.59:1 |

Scans cover the Layout Builder block form, every front-end case at 1280 and 390 wide in both themes, and interactive states.
`php -l`: no errors. PHPStan level 5 (with phpstan-drupal and deprecation rules): no errors.

## Manual / scripted checks

- A to Z cards with photos (14 people, accents, people without division, title or phone), by division as a compact list on faded purple, by job title as cards on overlay gray with heading H3 and a primary button, and a two-person list with the title hidden and tools off; each in both themes at 1280 and 390, plus the editor-built block.
- Combobox: “anal” suggestions at 1280 and 390, Down/Down/Up with aria-selected, Enter (one person shown, focus on the card), Escape twice, accent match “nunez”, phone match “0113” (contact matching on), “zzz” no-match message, Clear filter with the keyboard.
- A–Z jump with the keyboard (focus lands on the letter heading); Organize by division and job title (regrouped, announced, A–Z bar hidden); Division select “EXAMPLE Finance” alone and with the filter “budget”; back to A to Z; Back button restores the organization.
- Tab order: filter → (Clear filter) → Organize by → Division → A–Z letters → people links.
- Layout Builder form: required names and “at least 1 person”, bad phone, bad email and a bad pasted line are reported by name and line with `aria-invalid`. Paste from Excel (tab-separated with a header row) + **Add the pasted people** with the keyboard: 2 people added, a line without a name skipped and reported, focus moved to the first added person.
- Photo picker in the tray: **Choose image** opens the core Media Library dialog with Enter (Acquia DAM source list present; the local Image media were picked from “Media Types”), **Insert selected** shows the thumbnail and moves focus to **Replace image**. axe on the whole tray after picking: 0 violations.
- Editor notes: example people still present, people without a division, title fallback.
- Reflow at 320 CSS px: no horizontal scrolling. Text spacing at 390: no clipping.
- No JavaScript: content still complete (progressive enhancement).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | New and unset photos use the image's own alt text; editors can still choose Decorative (`alt=""`) when the name is adjacent. Saved choices are kept. Initials are `aria-hidden`. Decorative icons/tiles are `aria-hidden`; meaningful images use the media item alt. |
| 1.3.1 Info and Relationships | Pass | Real headings, lists, labels, fieldsets and tables; heading levels follow the chosen level. |
| 1.3.2 Meaningful Sequence | Pass | DOM order matches visual order at all widths. |
| 1.4.1 Use of Color | Pass | State is always text or icon + text. |
| 1.4.3 Contrast (Minimum) | Pass | Measured text contrast at least 4.59:1; button colors limited to passing pairs. |
| 1.4.4 Resize Text | Pass | rem-based; tested with text spacing. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px (checked on every case). |
| 1.4.11 Non-text Contrast | Pass | Focus rings and control borders at least 3:1. |
| 1.4.12 Text Spacing | Pass | WCAG text-spacing bookmarklet values applied at 390; no clipping. |
| 2.1.1 Keyboard | Pass | Every control works with the keyboard (tested). |
| 2.4.3 Focus Order | Pass | Tab order follows the visual order (tested). |
| 2.4.6 Headings and Labels | Pass | Descriptive headings and visible labels. |
| 2.4.7 Focus Visible | Pass | 3–4px focus outlines verified on each control. |
| 3.3.1 Error Identification | Pass | Server-side validation names the item and field; fields get `aria-invalid`. |
| 3.3.2 Labels or Instructions | Pass | Every form field has a label and help text. |
| 4.1.2 Name, Role, Value | Pass | Combobox follows the ARIA 1.2 pattern; checked with axe while open. Native elements first; ARIA only where needed. |
| 4.1.3 Status Messages | Pass | Suggestion count, results count and reorganizing are announced in a polite status region. Counts and changes use polite status regions where applicable. |
| 2.4.1 | Pass | A–Z jump links move focus to each letter heading. |
| 2.4.4 | Pass | Phone links include the person’s name as hidden text. Since 1.1.1 the name is the email link, with hidden text “, email” (“Leslie Rhodes, email”). |

## 1.1.0 additions (Import people from Excel)

Editor-only form (block configuration tray); not yet re-tested with axe on a site. Built to the same rules:

- The file input has a visible label and description; the template link is a real link with visible text and a decorative (aria-hidden) icon.
- Preview tables have a caption (division and count) and column headers. Problem rows are flagged with an icon **and** the text "Problem: ..." (1.4.1); flag text #b51f1f on white and on #fff6f6 is above 4.5:1.
- Buttons use usa-button usa-button--secondary (white on #00768A, 5.3:1) and usa-button--outline (#00768A on white), 44px tall, 12px corners, 3px focus outline. Poppy red #ef3e3d is used only as a border accent, never behind text.
- After Preview, Replace or Cancel, focus moves to the preview heading, the first person, or the file input, and the result is announced (Drupal.announce). The success note has role="status"; upload errors have role="alert".
- Phone errors are plain text that says what to type (4.1/3.3.1, 3.3.3).

## 1.1.1 additions (name links to email)

- The visible email line is gone in cards and the compact list (all Organize by views). The name heading contains a `mailto:` link when there is an email, otherwise plain text; heading level rules are unchanged (1.3.1, 2.4.6).
- Link purpose (2.4.4): accessible name “NAME, email” from visually hidden text; the visible name is at the start of the accessible name (2.5.3).
- Link styling: theme link color #1a4480 (contrast 9.6:1 on white, 8.8:1 on the faded purple and gray backgrounds), underline (1.4.1), 3px visible focus outline (2.4.7). Local render check of cards and list in every Organize by view at heading levels 2 and 3: axe found no contrast, link-name or focus issues.

## 1.1.2 additions (Copy email and Save contact)

- **Copy email** is an icon-only `<button>`. Its accessible name is “Copy email for NAME” (visually hidden text) and the icon is `aria-hidden` (1.1.1, 4.1.2). The target is 32×32 px, above the 24×24 minimum. The teal #00768A icon and border on white are 5.3:1 (1.4.11), and hover/copied is white on teal at 5.3:1. Focus is a 3px #1a4480 outline (2.4.7). The button keeps focus after copying. The icon changes to a check, and “Email copied” is announced through the block’s existing `role="status"` region (4.1.3). It is hidden without JavaScript, so it is never a dead control.
- **Save contact** is a link with visible text “Save contact” and accessible name “Save contact for NAME”, so the visible label comes first (2.5.3) and the purpose is clear (2.4.4). It uses white on red (#d93838, 4.6:1) with a white hover and red text and border, 44px tall and 12px corners. The poppy red #ef3e3d is never used behind text. It works without JavaScript.
- In forced-colors mode both buttons get a system-color border. Both are hidden when printing.
- Local render check of cards and compact list in every Organize by view, at heading levels 2 and 3, at 1280 and 390 px: axe (WCAG 2.0/2.1 A/AA and best practice) found 0 module issues. The heading-order and landmark-unique findings come only from the multi-block test page. Keyboard Enter on Copy email copied the address, showed the check and announced “Email copied”. Save contact downloaded `avery-example.vcf` (vCard 3.0, CRLF). The Layout Builder e2e preview axe check found 0 violations.

## 1.1.6 change (Save contact on iOS)

- Save contact now links to the signed `/staff-directory/vcard` route instead of a `data:` link, so it works on iPhone and iPad. The visible text “Save contact”, the accessible name “Save contact for NAME”, the classes, colors, size, focus style and keyboard behavior are unchanged. Only the `download` attribute was removed, so screen readers announce it the same way (a link).
- The file opens in the device's own contacts app (iOS Add to Contacts, Android Contacts, Outlook), which uses the platform's accessible UI.
- Local check (D10 10.6 and D11 11.4): the rendered block has no `download` attributes, and each Save contact link returns 200 with `text/vcard`. An edited link returns 404.

## 1.1.3 changes (smaller Copy email, visible copied state, aligned Save contact)

- Copy email is a 14px teal #00768A glyph inline after the name. It is 5.3:1 on white and 4.6:1 on the light-teal hover/copied background #e6f1f3 (1.4.11). The target is 24×24 px, which meets the 2.5.8 minimum (WCAG 2.2, met as a best practice), with a 3px #1a4480 focus ring (2.4.7). Its name is still “Copy email for NAME”, and both icons are `aria-hidden`.
- Copied state: the check is shown by CSS on `.is-copied` for 4 seconds, so it works even when Font Awesome swaps the icons for `<svg>`. “Email copied” is still announced in the block’s `role="status"` region (4.1.3), and focus stays on the button. In forced-colors mode the copied button gets a Highlight outline.
- Cards in a row are the same height, and Save contact sits at the bottom of each card.
- Local render check at 1280 and 390 px with Font Awesome SVG replacement simulated (every icon replaced by an `<svg>`):
  - axe (WCAG 2.0/2.1 A/AA and best practice) found 0 module issues. The heading-order and landmark-unique findings come only from the multi-block test page.
  - Copy target 24×24, glyph 14px tall.
  - Pressing Enter copied the address and announced “Email copied”. The copy icon hid and the check showed (the screenshot changed), stayed at 3.8 s and went back after 4 s.
  - Across 18 (desktop) and 24 (mobile) card rows: 0 rows with unequal card heights and 0 with misaligned Save contact buttons.

## Known notes

- Console messages on the test sites were only missing theme font files and media icon thumbnails (test-site artifacts, not module errors).
- Screen reader spot checks with NVDA/JAWS/VoiceOver (including the “Email copied” announcement) and a .vcf check on real iPhone, Android and Outlook should still be done on the County site before launch; automated tools cannot confirm announcement wording.
- The A–Z bar includes an “Other” entry only when a last name starts with a number or symbol; this path was unit-checked in PHP (`letter('1abc')` → `#`) but not in a browser case.
- Olivero shows its own tray error messages with `role=contentinfo` (a core theme issue); the tray scan ran after the message was dismissed, as in Document List and Road Closures.

## Screenshots

- `screenshots/sdir-d11-az-desktop-1280.png`
- `screenshots/sdir-d11-az-mobile-390.png`
- `screenshots/sdir-d11-filter-suggestions-desktop-1280.png`
- `screenshots/sdir-d11-filter-suggestions-mobile-390.png`
- `screenshots/sdir-d11-division-desktop-1280.png`
- `screenshots/sdir-d11-division-mobile-390.png`
- `screenshots/sdir-d11-title-desktop-1280.png`
- `screenshots/sdir-d11-small-mobile-390.png`
- `screenshots/sdir-d11-layout-builder-form.png`
- `screenshots/sdir-d11-bulk-paste.png`
- `screenshots/sdir-d11-media-library-picker.png`
- `screenshots/sdir-d11-picker-selected.png`
- `screenshots/sdir-d10-az-desktop-1280.png`
- `screenshots/sdir-d10-filter-suggestions-desktop-1280.png`
- `screenshots/sdir-d10-division-desktop-1280.png`

## 1.1.5 changes (Copy email pinned to the card's top-right corner)

- Cards: Copy email is `position: absolute` in the top-right corner of the card. In the markup and tab order it still comes right after the name link (1.3.2, 2.4.3), and its name is still “Copy email for NAME” (4.1.2). The name row gets 1.75rem of right padding when the button shows, so names never run under it (1.4.10: checked at 1280, 1000, 768, 390 and 320 px, with no overlap and no horizontal scroll).
- The target is 32×32 px (above the 24×24 in 2.5.8, WCAG 2.2). The glyph is 14px teal #00768A, 5.3:1 on white (1.4.11). The 3px #1a4480 focus ring is drawn inside the target so the card edge can't clip it (2.4.7). The check mark and the “Email copied” announcement are unchanged (4.1.3), and the local test confirmed the address was copied to the clipboard.
- Compact list: the button sits in a column right next to the name, so it can't wrap onto a line by itself.

## 1.1.7 additions (LinkedIn profile link)

Tested Oct. 29, 2026 on local Drupal 10.6 and Drupal 11.4 sites with Playwright (Chromium) and axe-core 4 (WCAG 2.0/2.1 A and AA tags), cards and compact list, at 1280 and 375 px, with and without LinkedIn links: 0 violations.

- **Name and purpose (1.1.1, 2.4.4, 4.1.2):** the icon link's accessible name is “LinkedIn profile for NAME (opens in a new tab)” (visually hidden text; the SVG is `aria-hidden="true" focusable="false"`), with the same text as a tooltip. The new-tab warning is in the name, and the link uses `target="_blank" rel="noopener noreferrer"` (3.2.5 advisory met).
- **Color (1.4.11):** the mark is LinkedIn's own blue, not the module teal. **#0A66C2 vs white is about 5.7:1** (5.69:1), so the icon passes 3:1 for non-text graphics. The poppy red #ef3e3d is not used.
- **Hover and focus (2.4.7, 1.4.11):** the mark is never recolored. Hover adds a 2px #0A66C2 ring (5.7:1 on white), and keyboard focus adds a 3px #1a4480 outline (9.6:1 on white, well over 3:1) with a 2px offset. In forced-colors mode the mark keeps its colors and the outline uses Highlight.
- **Target size (2.5.5 AAA, 2.5.8):** 28px mark (above LinkedIn's ~21px minimum) in a 44×44px target, 8px from Save contact.
- **Order (1.3.2, 2.4.3):** the LinkedIn link follows Save contact in the DOM and visually (to its right); Tab goes name → Copy email → Save contact → LinkedIn.
- **Layout (1.4.10):** at 375px it stays on the Save contact row with no horizontal scrolling. Save contact buttons still line up at the bottom of each card row, and in the compact list all Save contact buttons share one right edge.
- **Builder:** the new field has a visible label “LinkedIn profile URL (optional)”, a description, `type="url"`-style `inputmode="url"` and an error message that names the field and gives an example.
- Screenshots: `shots/cards-linkedin-desktop-1280.png`, `cards-linkedin-mobile-375.png`, `list-linkedin-desktop-1280.png`, `list-linkedin-mobile-375.png`, `card-linkedin-hover.png`, `card-linkedin-focus.png`.

## 1.1.8 change (LinkedIn icon from Font Awesome)

Tested Oct. 29, 2026 on Drupal 10.6.20 and 11.4.11 using Chromium and axe-core. The test page loaded Font Awesome SVG+JS from a local file, the same way the meck theme does (no CDN). It was tested both with and without Font Awesome's own CSS.

- The icon is `fa-brands fa-linkedin` with `aria-hidden="true"`. Font Awesome swaps it for an inline `<svg>` that keeps `aria-hidden`. The link's accessible name is still the hidden text "LinkedIn profile for NAME (opens in a new tab)" (1.1.1 Non-text Content, 2.4.4 Link Purpose, 4.1.2 Name, Role, Value).
- Measured: a 44×44 target (2.5.5 enhanced, and well above 2.5.8) holding a 28×28 glyph, color rgb(10, 102, 194) = #0A66C2. That is about 5.7:1 against white (1.4.11 Non-text Contrast). The color is the same at rest, on hover and on focus.
- Hover adds a 2px #0A66C2 inset ring. Focus shows a 3px #1a4480 outline, about 10:1 against white (2.4.7 Focus Visible).
- axe: 0 violations at 1280px and 375px on the Font Awesome page, the no-LinkedIn page and the SVG-fallback page.
- In forced-colors mode the glyph uses `currentColor` and stays visible. Without the meck theme the 1.1.7 inline SVG is used, so the link always has a visible mark.


## 1.1.9 additions (photo lightbox)

Tested Oct. 29, 2026 on Drupal 10.6.20 and 11.4.11 using Chromium and axe-core, at 1280px and 375px (touch), with a real 1779×2848 JPEG test photo (CC0, Wikimedia Commons) in one media item with alt text and one without.

- Trigger: a real `<button type="button">` with the name "View larger photo of NAME" (2.1.1 Keyboard, 4.1.2 Name, Role, Value, 2.5.3 Label in Name). Focus shows a 3px #1a4480 outline at 2px offset (2.4.7 Focus Visible).
- Dialog: `showModal()` gives a modal dialog labelled by the caption ("Leslie Rhodes, Air Quality Manager"). Focus moves to Close (119×44) on open and Tab stays inside the dialog. Esc and a backdrop click close it, and focus returns to the photo button (2.4.3 Focus Order, 2.1.2 No Keyboard Trap). Clicking the image does not close it.
- Image alt: the media alt ("Leslie Rhodes smiling on a porch, wearing a pink shirt"), or "Photo of Sam Ng" for media with no alt (1.1.1 Non-text Content). The thumbnail inside the button has `alt=""` so the name is not doubled.
- Measured: image shown at 472×756 (1280px) and 337×540 (375px), within 90vw × 85vh, with 12px corners and `object-fit: contain` (1.4.10 Reflow). Backdrop rgba(0, 0, 0, 0.88). Caption: white on solid black. Close: #211746 on white, about 16:1 (1.4.3 Contrast). No Poppy red behind text.
- The full image was not requested before the dialog opened. Page scroll was locked while it was open and restored afterwards.
- prefers-reduced-motion: the animation is `none` (2.3.3 Animation from Interactions).
- axe: 0 violations in both the closed and open states at 1280px and 375px, on D10 and D11, and on the SVG-fallback page (no Font Awesome).
- Screenshots: `shots/` in the 1.1.9 build folder (card hover and focus, open lightbox, both widths, D10 and D11).


## 1.2.0 additions (photo focus)

Tested Oct. 29, 2026 on Drupal 10 and Drupal 11 in the Layout Builder off-canvas tray (Playwright, Chromium, axe-core).

- **axe-core on the block form with three Photo focus fieldsets:** 0 violations on both sites (27 rules passed). color-contrast "incomplete" items are text over photos and the tray's own background, checked by hand.
- **Focal dot:** `role="slider"`, `tabindex="0"`, 44×44px target, accessible name "Photo focus point" (role description "focus point", described by the help text), `aria-valuemin` 0 / `aria-valuemax` 100, `aria-valuetext` such as "57% from left, 30% from top". Reached with Tab (order: Remove image, dot, Reset to automatic, next field). Arrow keys move 1%, Shift + arrow 10%; Home and End jump to the left and right edges. Pointer drag works too; keyboard is never required to be precise (1.3.1, 2.1.1, 2.5.1, 2.5.5 advisory, 4.1.2).
- **Focus visible:** 3px solid #1a4480 outline with offset on the dot and the reset link; forced-colors uses Highlight (2.4.7).
- **Status messages:** one `aria-live="polite"` status line per person: "Face found, focus set automatically." / "Focus set by hand." / "No face found, using top crop. Drag the dot to set focus." / "Could not read this photo; drag the dot to set focus." Each state also has an icon and color, never color alone (1.4.1, 4.1.3).
- **Reset to automatic** is a real button styled as a link, shown only in manual mode; after reset, focus returns to the dot.
- **Contrast:** dark status text on light panels (success, info, neutral) at 4.5:1 or better; the panel is white inside the dark tray (1.4.3, 1.4.11).
- **Reflow and text spacing:** the photo and preview columns wrap (flex-wrap) and stack in a narrow tray; text wraps without hyphenation (1.4.10, 1.4.12).
- **Front end:** the only change is an inline `object-position` on the round photo; the alt text, lightbox button and focus order are unchanged.
