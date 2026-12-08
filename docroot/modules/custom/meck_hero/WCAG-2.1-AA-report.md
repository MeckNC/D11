# WCAG 2.1 AA report – Meck hero 1.0.1

## 1.0.1 retest, Oct. 30, 2026

**1.3.0 (Dec. 8, 2026), not retested:** phones show the photo above the text band again (module markup for other themes, and the block form's Phone preview); the band itself, its colors and focus rings are unchanged. The results below that say phones get no photo, including "Photo requests, phone 390: 0", describe 1.0.1 to 1.2.0.

1.0.1 hides the photo on phones (below 640px) and shows the text as a #211746 band. Retested on the local Drupal 10 and Drupal 11 test sites (Olivero front end with the fallback CSS) and on a static page with the meck theme CSS, using Playwright and axe-core (WCAG 2.0/2.1 A and AA tags). Phone: 390×844 in Chromium (mobile emulation) and in WebKit with iPhone 13 emulation. Also tablet 768 (Chromium) and desktop 1280 (Chromium and WebKit). Test hero: "Early Voting is Oct. 15-31 in Mecklenburg County" with the county's early voting photo and two buttons.

| Check | Drupal 10 | Drupal 11 | meck theme CSS |
|---|---|---|---|
| Photo requests, phone 390 (Chromium and WebKit iPhone) | 0 | 0 | 0 |
| Photo requests, tablet 768 and desktop 1280 | 1 | 1 | 1 |
| axe violations (phone ×2, tablet, desktop, block form) | 0 | 0 | 0 |
| JavaScript errors | 0 | 0 | 0 |
| Horizontal scrolling at 390 | No | No | No |

Measured on the phone band: heading and text white on #211746 16.46:1; primary button white on #d93838 4.59:1; outline button white text and white border on #211746 16.46:1 (red text would have been 3.58:1, so it is not used on the band); focus ring 3px white on #211746 16.46:1. The band against the white page is 16.46:1. Poppy red #ef3e3d is only the 6px top stripe, never behind text. On tablets and desktops the white text box, colors and 3px #1a4480 focus ring are unchanged from 1.0.0.

Block form (both sites): the **Phone** preview shows the band with no photo and follows the Title field as you type; the note reads "Phones show the text band without the photo." The focus dot and arrow keys work as before and the **Wide screen** preview still moves with the dot. axe: 0 violations; color contrast "needs review" only for the preview text box over the photo, as in 1.0.0.

The 1.0.0 results below still apply to tablets and desktops. Where they mention 375px phone views with the photo, phones now get the band instead.

## 1.0.0 test, Oct. 29, 2026

Tested Oct. 29, 2026 on local Drupal 10.3+ and Drupal 11 test sites (Olivero front end, with the module's theme fallback CSS) and on a static page with the Mecklenburg (meck) theme CSS loaded, using Playwright (Chromium) and axe-core (WCAG 2.0/2.1 A and AA tags). Test photos: six local Image media items (a three-person group, a two-person scene, a nurse with a mother and child, one portrait, and two park photos with no people) plus Acquia DAM media for the URL checks.

## Automated results

| Site | axe scans | Violations | Lowest measured text contrast |
|---|---|---|---|
| Drupal 10 | 5 (block form after picking a photo, form with a no-face photo, front end at 1280, 375 and 320) | 0 | 4.59:1 (buttons) |
| Drupal 11 | 5 (same) | 0 | 4.59:1 (buttons) |
| meck theme CSS (static page) | 2 (1280 and 375) | 0 | – |

axe lists color contrast as "needs review" for text drawn over the photos inside the form previews (the image is the background); none of that is page text a visitor reads. The front-end hero had no "needs review" items.

Measured on the front end: heading #211746 on white 16.46:1, text #1b1b1b on white 17.22:1, primary button white on #d93838 4.59:1, outline button #d93838 on white 4.59:1. Poppy red `#ef3e3d` is never behind text.

`php -l`: no errors. `node --check js/face-focus.js`: no errors. No PHP errors in the site logs during the tests.

## Manual and scripted checks

- **Block form:** the block is under **Mecklenburg Components → Hero**. Defaults: Heading level H1, Heading style 2. The detector files are not requested before a photo is picked; after picking, the five vendor files load from the module (no outside requests).
- **Automatic focus:** group of three: "3 faces found, focus set on the middle of the group." (49% 31.2%). Two-person scene: 2 faces (44.4% 35.5%). Nurse, mother and child: 3 faces (52.2% 34.4%). Portrait: "Face found, focus set automatically." (56.8% 30.1%). Both park photos: "No face found, focus is centered. Drag the dot to set focus." (50% 50%). Same results on Drupal 10 and 11.
- **Keyboard:** the dot is 44×44px, `role="slider"` with `aria-valuetext` ("48% from left, 31% from top"), and shows a 3px solid #1a4480 focus outline. Left arrow moved it 1% (49 → 48); Shift + Up moved it 10% (31.2 → 21.2); status "Focus set by hand." **Reset to automatic** (a real button) ran detection again and returned to 49% 31.2%.
- **Pointer:** dragging the dot set 40% 35%, manual; both previews followed.
- **Previews:** the desktop and 375px phone previews use the same `object-position`; the shaded text box grew when the text got longer.
- **Validation:** a `javascript:` link and button text without a link were rejected with plain messages naming the button; the focus point was kept after the error.
- **Save and reopen:** the saved block config had `focus_x: 40`, `focus_y: 35`, `focus_mode: manual`. Reopening showed "Focus set by hand." with the dot at 40% 35% and **Reset to automatic**; the hand-set focus was kept.
- **Front end (1280 and 375):** `<h1 class="usa-hero__heading meckco-heading-2">`; the image had alt text from the media item, a five-size `srcset`, `sizes`, `loading="eager"`, `fetchpriority="high"`, `object-fit: cover` and `object-position: 40% 35%`; 12px corners on the hero and the text box; buttons in the theme classes. No face detection files were requested.
- **Reflow (320 CSS px):** no horizontal scrolling, no clipped text. **Text spacing** (WCAG 1.4.12 values) at 320: no clipping or overlap; the text box grows.
- **Focus image route:** anonymous visitors and editors without the token get 403.
- **Theme match:** with the meck theme CSS, the block's computed styles for the text box, heading, text and buttons matched the theme's own hero markup (the only differences: the theme's empty second button item, and image height from the theme's fixed crops).

## Success criteria

| Criterion | Result | Notes |
|---|---|---|
| 1.1.1 Non-text Content | Pass | The photo uses the media item's alt text, or `alt=""` when the editor marks it decorative. Form icons are `aria-hidden` next to text. |
| 1.3.1 Info and Relationships | Pass | Real heading at the chosen level (default H1), paragraphs, button list; the form uses labels and fieldsets. |
| 1.3.2 Meaningful Sequence | Pass | Image, then heading, text and buttons; DOM order matches visual order. |
| 1.4.1 Use of Color | Pass | Status uses icon plus text. Face boxes are dashed outlines, not color only. |
| 1.4.3 Contrast (Minimum) | Pass | Lowest 4.59:1 (buttons). Text never sits on the photo: a white text box on tablets and desktops, white on #211746 (16.46:1) on phones. |
| 1.4.4 Resize Text | Pass | rem-based; the text box grows. |
| 1.4.10 Reflow | Pass | No horizontal scrolling at 320 CSS px. |
| 1.4.11 Non-text Contrast | Pass | Focus outlines 3px #1a4480 (10.4:1 on white), 3px white on the phone band (16.46:1); the dot has a white and dark ring visible on any photo; button borders 4.59:1. |
| 1.4.12 Text Spacing | Pass | No clipping at 320 with the WCAG values. |
| 1.4.13 Content on Hover or Focus | Pass | Nothing appears on hover or focus. |
| 2.1.1 Keyboard | Pass | The focus dot works with arrow keys, Shift + arrows, Home/End and Page Up/Down; Reset and the picker are buttons. Dragging is never the only way (2.5.1 is not in 2.1 AA, but it is met). |
| 2.4.3 Focus Order | Pass | Picker → photo focus dot → Reset → button fields. |
| 2.4.6 Headings and Labels | Pass | Visible labels with help text on every field. |
| 2.4.7 Focus Visible | Pass | 3px #1a4480 outline on the dot and the buttons (fallback CSS adds a 2px offset); 3px white with a 2px offset on the phone band. |
| 2.5.3 Label in Name | Pass | Button names are their visible text. |
| 3.3.1 Error Identification | Pass | Server-side validation names the button and field. |
| 3.3.2 Labels or Instructions | Pass | The form explains link formats, heading level and the focus dot. |
| 4.1.2 Name, Role, Value | Pass | The dot is a `role="slider"` with `aria-valuenow`, `aria-valuetext` and a label. |
| 4.1.3 Status Messages | Pass | The focus status line is a polite `aria-live` region ("Looking for faces in this photo…", results, "Focus set by hand."). |

## Not tested

- Real phones (only Chromium mobile and WebKit iPhone emulation) and screen readers (VoiceOver, NVDA, TalkBack). Please check the photo focus dot with a screen reader before launch.
- The real meck theme in Drupal (the sandboxes don't have it); the theme CSS was compared on a static page.
- Real Acquia DAM images (the sandboxes use mock Widen URLs).
