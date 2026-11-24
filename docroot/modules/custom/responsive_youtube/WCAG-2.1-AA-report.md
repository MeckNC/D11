# Responsive YouTube: WCAG 2.1 AA conformance report

Module: `responsive_youtube` 1.0 (Drupal ^10.3 || ^11). Report date: 2026-10-22. Tested on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro admin) in headless Chromium (Playwright) with axe-core 4.x and the Chrome DevTools accessibility tree.

**Result:** every scripted check passes on both versions, and axe reports 0 violations for the module's markup. The YouTube player inside the iframe (its controls, caption display and keyboard handling) is third-party content. Caption accuracy, transcripts and audio description are editor responsibilities. Manual screen reader testing is still required.

## Automated and scripted checks

| Check | Drupal 10 | Drupal 11 |
|---|---|---|
| URL parser: 103 cases, accepted forms, rejects (javascript:, embed code, look-alike hosts, bad IDs), times, embed URLs | Pass | Pass |
| Block offered in the LB chooser as "Responsive YouTube video"; label hidden by default | Pass | Pass |
| LB form validation: 4 malicious or bad links, empty title, bad start, javascript: transcript link all rejected | Pass | Pass |
| Captions warning shown when unticked, hidden when ticked; preview note only in LB | Pass | Pass |
| axe: block form in the off-canvas panel | Pass | Pass |
| Off-canvas panel: no sideways overflow; computed text contrast 4.5:1 or more | Pass | Pass |
| 7 blocks in 1, 2 and 3 column sections, 16:9, 4:3, 9:16, 1:1, playlist, live, facade off | Pass | Pass |
| axe front end (LB page) at 1280, 768, 390, 320 and after Play | Pass | Pass |
| No page overflow at 1280/768/390/320, 200% and 400% zoom | Pass | Pass |
| Text spacing at 390 and 320: nothing clipped | Pass | Pass |
| Facade: native button named "Play video: <title>", decorative local poster | Pass | Pass |
| Enter on Play: iframe created with title, nocookie src, start, cc params; focus in iframe | Pass | Pass |
| Space (4:3 block) and click (playlist): iframe focused, correct src | Pass | Pass |
| YouTube player really loads in headless Chromium (video element found) | Pass | Pass |
| Transcript details opens with formatted CKEditor text; skip link visible on focus and moves focus | Pass | Pass |
| No JavaScript: every facade shows "Watch <title> on YouTube" link; axe 0 with site JS blocked | Pass | Pass |
| Reduced motion (no transitions) and forced colours (outline and border kept) | Pass | Pass |
| Field type offered in Field UI; formatter settings and summary | Pass | Pass |
| Field widget validation on node form: 6 bad inputs rejected | Pass | Pass |
| axe: node add form, filled form, edit form | Pass | Pass |
| Field front end: zero requests to YouTube/Google before Play | Pass | Pass |
| Field front end: axe at 1280, 390, 320 and after Play; no overflow at 320 | Pass | Pass |
| Field: Enter at 1280 and Space at 390 focus the iframe; transcript opens | Pass | Pass |
| Edit form reloads saved values (link, title, start 10s, captions, links) | Pass | Pass |
| XSS: script URL rejected; hostile title escaped and stripped; transcript script filtered; no script ran | Pass | Pass |

## Criteria

| SC | Name | Level | Status | Notes |
|---|---|---|---|---|
| 1.1.1 | Non-text Content | A | Supports | The poster is decorative (alt="") because the Play button carries the name "Play video: <title>". The icons are aria-hidden. The iframe has a title. The neutral placeholder is decorative. |
| 1.2.1 | Audio-only and Video-only (Prerecorded) | A | Editor / third party | For audio-only or silent videos, editors can add a transcript (CKEditor, in a details element) and/or a transcript link. Whether one is provided and accurate is the editor's responsibility. |
| 1.2.2 | Captions (Prerecorded) | A | Editor / third party | Captions are on by default (cc_load_policy=1, with an optional cc_lang_pref). Editors must confirm captions are accurate. Until they tick the box they see a warning on the form, a note in the Layout Builder preview and a messenger warning. Caption accuracy and rendering are the editor's and YouTube's responsibility; auto-captions usually fail. |
| 1.2.3 | Audio Description or Media Alternative (Prerecorded) | A | Editor / third party | Optional transcript (full text alternative) and audio-described version link. Editor responsibility. |
| 1.2.4 | Captions (Live) | AA | Editor / third party | /live/ links are accepted. Live captions depend on the broadcaster and YouTube. |
| 1.2.5 | Audio Description (Prerecorded) | AA | Editor / third party | Optional link to an audio-described version. Editor responsibility when visual information is not spoken. |
| 1.3.1 | Info and Relationships | A | Supports | The facade is a native button. The title is a paragraph; the optional block/formatter heading (1.1.0) is a real H1–H6 chosen per placement. Links are in a list. The transcript is details/summary with a summary that includes the title. The skip link targets a labelled end marker. Checked in the Chromium AX tree on D10 and D11. |
| 1.3.2 | Meaningful Sequence | A | Supports | Order: optional skip link, player, title, links, transcript. DOM order matches the visual order. |
| 1.3.3 | Sensory Characteristics | A | Supports | No instructions rely on shape, size or position. |
| 1.3.4 | Orientation | AA | Supports | No orientation lock. Players resize with aspect-ratio. 9:16 is capped at 80vh. |
| 1.3.5 | Identify Input Purpose | AA | Not applicable | No fields collect user data. |
| 1.4.1 | Use of Color | A | Supports | Links are underlined. Focus is shown with an outline, not colour alone. |
| 1.4.2 | Audio Control | A | Supports | Nothing plays on page load. autoplay=1 is only used in the iframe created after the visitor presses Play. With the facade off, there is no autoplay at all. |
| 1.4.3 | Contrast (Minimum) | AA | Supports | Play pill: white on #211746 (16.5:1). The text sits on a solid pill, not on the poster. The editor warning is #1b1b1b on #fff6e5. Computed contrast in the LB off-canvas: lowest 4.72:1 on D10 and 6.84:1 on D11. axe front end: 0 violations. |
| 1.4.4 | Resize Text | AA | Supports | At 200% zoom there is no overflow or clipping. |
| 1.4.5 | Images of Text | AA | Editor / third party | The module uses no images of text. YouTube thumbnails can contain text. They are decorative, and the title is real text. |
| 1.4.10 | Reflow | AA | Supports | No horizontal scroll at 320 px or 400% zoom in 1, 2 and 3 column LB sections or in the field. The LB off-canvas form also fits (258 px). |
| 1.4.11 | Non-text Contrast | AA | Supports | The focus ring is 4 px #2491ff with near-black and white rings around the pill, so it is visible on any poster. In forced colours the button keeps a border and outline. |
| 1.4.12 | Text Spacing | AA | Supports | With the WCAG text-spacing override at 390 and 320 px, nothing is clipped and nothing overflows. |
| 1.4.13 | Content on Hover or Focus | AA | Supports | The skip link appears on focus in normal flow and covers no content. There are no tooltips. |
| 2.1.1 | Keyboard | A | Supports | Native button: Enter and Space both load the player (tested). The transcript summary and links work with the keyboard. Controls inside the YouTube player are YouTube's. |
| 2.1.2 | No Keyboard Trap | A | Partially supports | The module adds no trap, and Tab moves into and out of the iframe in Chromium. Escaping the YouTube player itself is third party and needs manual checks across browsers and screen readers. |
| 2.1.4 | Character Key Shortcuts | A | Editor / third party | The module adds no shortcuts. YouTube's single-key shortcuts only work while focus is inside the player. |
| 2.2.1 | Timing Adjustable | A | Not applicable | No time limits. |
| 2.2.2 | Pause, Stop, Hide | A | Supports | Video only plays after the visitor's request. YouTube's player provides pause. |
| 2.3.1 | Three Flashes or Below Threshold | A | Editor / third party | The module has no flashing. Video content is the editor's responsibility. |
| 2.4.1 | Bypass Blocks | A | Supports | Optional "Skip past video: <title>" link. Tested: visible on focus, and focus moves to the end marker. |
| 2.4.2 | Page Titled | A | Not applicable | Page titles come from Drupal. |
| 2.4.3 | Focus Order | A | Supports | After Play, focus moves into the new iframe rather than being lost on the removed button (tested with Enter, Space and click on D10 and D11). |
| 2.4.4 | Link Purpose (In Context) | A | Supports | Link text includes the title: "Watch <title> on YouTube", "Read the transcript for <title>", "Watch the audio-described version of <title>". |
| 2.4.5 | Multiple Ways | AA | Not applicable | Site-level. |
| 2.4.6 | Headings and Labels | AA | Supports | Optional heading above the video (1.1.0) with an editor-chosen level. Form fields have visible labels and help text. Button and iframe names are unique per video. |
| 2.4.7 | Focus Visible | AA | Supports | 4 px outline with a 3 px offset on the Play button. Links, summary and skip link have visible focus. Screenshots taken. |
| 2.5.1 | Pointer Gestures | A | Not applicable | No multipoint or path gestures. |
| 2.5.2 | Pointer Cancellation | A | Supports | Native button click (activates on up-event). |
| 2.5.3 | Label in Name | A | Supports | The button's visible text "Play video" starts its accessible name "Play video: <title>". |
| 2.5.4 | Motion Actuation | A | Not applicable | None. |
| 3.1.1 | Language of Page | A | Not applicable | Site-level. |
| 3.1.2 | Language of Parts | AA | Supports | Optional player and caption language (hl, cc_lang_pref), validated as a language code. |
| 3.2.1 | On Focus | A | Supports | Focus never triggers loading or navigation. |
| 3.2.2 | On Input | A | Supports | Ticking the captions box only toggles the editor warning (via #states). No navigation. |
| 3.2.3 | Consistent Navigation | AA | Not applicable | Site-level. |
| 3.2.4 | Consistent Identification | AA | Supports | Every player uses the same component, button and link wording. |
| 3.3.1 | Error Identification | A | Supports | Bad links, embed code, look-alike domains, bad IDs, empty title, bad start time and javascript: links are rejected server-side with specific messages. The field gets aria-invalid. |
| 3.3.2 | Labels or Instructions | A | Supports | Each field has a label and description with examples of accepted links and times. |
| 3.3.3 | Error Suggestion | AA | Supports | Messages say what is accepted, for example "must be seconds or a time like 1m30s or 1:30". |
| 3.3.4 | Error Prevention (Legal, Financial, Data) | AA | Not applicable | No such transactions. |
| 4.1.1 | Parsing | A | Supports | Obsolete in WCAG 2.2. Output comes from Twig with escaping. IDs are unique per player. Required/aria-required were removed from the wrapping fieldset (D10 core added them). |
| 4.1.2 | Name, Role, Value | A | Supports | Button (name includes title), iframe title, details/summary state. axe: 0 violations on the module's markup on D10 and D11. |
| 4.1.3 | Status Messages | AA | Supports | Drupal messenger is used for the post-save captions warning. Note: the Olivero and core off-canvas message markup triggers axe landmark rules, which is core and theme behaviour, not this module's. |

## Core and theme findings (not this module)

- axe in the LB page and panel reports landmark-contentinfo rules on `.messages--warning` / `.messages--error`. This is the Olivero and off-canvas status message markup (role=contentinfo) from core, not this module.
- axe on Manage display reports color-contrast on Claro's "No field is hidden" row (3.78:1). This is core Claro.

## Not tested / caveats

- Screen readers were not tested: NVDA, JAWS, VoiceOver (macOS/iOS), TalkBack. Check the Play button announcement, focus landing in the player, the transcript disclosure and the skip link.
- Only Chromium was tested; Firefox and Safari were not. Focus moving into a cross-origin iframe can differ there.
- The YouTube player UI inside the iframe is not covered by axe (it is cross-origin). Headless Chromium did load and render the real player, but its controls were not audited.
- Caption accuracy cannot be tested automatically. The "accurate captions" checkbox records what the editor says.
- Forced colours were emulated in Chromium and checked visually only.
- Zoom was tested as equivalent CSS viewports, not with the browser zoom UI.
- Tests used the Olivero theme, not meck. Check the colours and focus ring again in meck, especially if meck overrides button or link styles.
- The test page's "facade off" block loads YouTube on page load, as designed. Only facade players were checked for zero third-party requests.

## 1.1.0 retest (23 Oct 2026)

- Title and heading settings: heading level H1–H6 chosen per placement
  (1.3.1, 2.4.6), display style set separately, highlight bar decorative
  (CSS pseudo-element, hidden in forced colors). Heading text color and
  contrast unchanged.
- axe (WCAG 2.1 A/AA) on the block form and on an H3 styled as H2 with the
  Teal highlight: 0 violations on Drupal 10 and 11.

## 1.1.1 retest: text format fallback (23 Oct 2026)

Retested on Drupal 10 and 11 with `basic_html`, `full_html` and
`restricted_html` deleted and "Simple" as the only HTML format. Blocks saved
with "Simple" and blocks still pointing at the deleted `basic_html` both
render (the latter as plain text through the fallback format). The block
form opens with "Simple" selected and no disabled editors. axe-core
(WCAG 2.1 A/AA tags) found no violations in the block output or the block
form. No change to any criterion result.
