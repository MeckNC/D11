# WCAG 2.1 AA conformance report: Responsive Google Map (Drupal module)

Module: `responsive_google_map` 1.x, Drupal 10.3+ and 11. Tested on Drupal 10.6.20 and 11.4.11 with Olivero (front end) and Claro (admin), headless Chromium (Playwright) and axe-core 4.x, on 22 October 2026.

## Scope

- In scope: the markup, styles and script this module outputs (skip link, iframe wrapper and attributes, location text, links, click-to-load placeholder) and the editor form in Layout Builder and on the node edit form.
- **Out of scope: the content inside Google's map iframe.** It is third-party content served by Google (map imagery, labels, controls, keyboard shortcuts, tooltips). This module cannot change it. Google publishes its own accessibility information. The module provides text alternatives around it.
- Site-level criteria (page title, language of page, navigation) depend on the theme and are marked Not applicable here.

## Summary

- Supports: 35 criteria. Not applicable: 15. Does not support: 0.
- axe-core (WCAG 2.0/2.1 A and AA plus best practices): 0 violations for anonymous visitors on the block page and the field page at 1280, 390 and 320 px on both versions; 0 violations in the module's block form, node form and map blocks inside the Layout Builder UI. Drupal core messages and toolbar in the admin UI raised landmark/region rules that are not from this module.
- **Manual screen reader testing was not done** (NVDA, JAWS, VoiceOver, TalkBack). It is needed before claiming conformance.

## Criteria

| SC | Name | Level | Status | How the module meets it | How it was tested | Notes |
|---|---|---|---|---|---|---|
| 1.1.1 | Non-text Content | A | Supports | Every map needs a descriptive iframe title (empty and vague titles such as "Google Map" are rejected on save). The visible location text and the "Open in Google Maps" link give the same information as text. The placeholder pin icon is decorative (aria-hidden). | Scripted: title present on all 8 test maps; validation rejected missing and vague titles. axe: frame-title passes. | Map imagery inside the iframe is Google content. |
| 1.2.1 | Audio-only and Video-only (Prerecorded) | A | Not applicable | No audio or video. | Code review. |  |
| 1.2.2 | Captions (Prerecorded) | A | Not applicable | No video. | Code review. |  |
| 1.2.3 | Audio Description or Media Alternative (Prerecorded) | A | Not applicable | No video. | Code review. |  |
| 1.2.4 | Captions (Live) | AA | Not applicable | No live media. | Code review. |  |
| 1.2.5 | Audio Description (Prerecorded) | AA | Not applicable | No video. | Code review. |  |
| 1.3.1 | Info and Relationships | A | Supports | Front end: optional block/formatter heading (1.1.0) is a real H1–H6 chosen per placement; links are a real list, "Location:" is marked up as a label, the skip link points to the location area. Editor form: every input has a label, radio buttons are in a fieldset, related options are grouped in a details element, errors are tied to their fields (aria-invalid). | Accessibility tree (Chrome CDP) read on D10 and D11; axe 0 violations on the block form and the field form. |  |
| 1.3.2 | Meaningful Sequence | A | Supports | Reading order matches the visual order: skip link, map, location, links. | Accessibility tree and DOM order checked. |  |
| 1.3.3 | Sensory Characteristics | A | Supports | Instructions do not depend on shape, size, position or sound. | Content review of all help text and messages. |  |
| 1.3.4 | Orientation | AA | Supports | No orientation lock; the map resizes to any viewport. | Tested at 1280, 768, 390 and 320 px widths and in short (landscape-like) viewports. |  |
| 1.3.5 | Identify Input Purpose | AA | Not applicable | The form collects map details, not information about the user. | Code review. |  |
| 1.4.1 | Use of Color | A | Supports | Links are underlined; errors use text, not only color. | Visual check of screenshots. |  |
| 1.4.2 | Audio Control | A | Not applicable | No audio. | Code review. |  |
| 1.4.3 | Contrast (Minimum) | AA | Supports | Module text: location 12.5:1, links 5.0:1 (Olivero link color; meck fallback #005ea2 is 7.0:1), placeholder text 15.1:1, button 7.0:1. Fallback colors meet 4.5:1. | Computed contrast in the browser on D10 and D11; axe color-contrast passes for module content. | Text inside the Google map (labels, controls) is Google content and was not evaluated. |
| 1.4.4 | Resize text | AA | Supports | Text and the map scale at 200% zoom with nothing cut off; fixed-height maps shrink on short screens. | 200% zoom (640 CSS px) on D10 and D11: no horizontal scroll, no clipped text. |  |
| 1.4.5 | Images of Text | AA | Supports | No images of text. | Code review. |  |
| 1.4.10 | Reflow | AA | Supports | No horizontal scrolling at 320 CSS px (400% zoom), including 2 and 3-column Layout Builder sections. Maps are an exception in WCAG, but the module still fits them to the column. | Scripted at 320 px and 400% zoom on D10 and D11 for the block (7 maps in 1/2/3-column sections) and the field: page width equals the viewport and no map overflows its column. | A fix was needed during testing: an aspect-ratio map with a minimum height made narrow grid columns 560 px wide; fixed with CSS containment. |
| 1.4.11 | Non-text Contrast | AA | Supports | Focus outline 3 px at 8.4:1, map border #757575 (4.6:1), button 7.0:1. | Computed in the browser; forced-colors mode checked. | Google map controls are Google content. |
| 1.4.12 | Text Spacing | AA | Supports | With WCAG text spacing applied, no module text is clipped or overlaps; the placeholder grows with its text. | Text-spacing CSS injected at 320 and 1280 px on D10 and D11: 0 clipped elements. |  |
| 1.4.13 | Content on Hover or Focus | AA | Supports | No hover or focus popups. The skip link becomes visible when it is focused itself (it is the focused control, not extra content) and stays until focus leaves. | Keyboard test. | Google tooltips inside the map are Google content. |
| 2.1.1 | Keyboard | A | Supports | Skip link, links and the "Load interactive map" button work with the keyboard. The editor form works with the keyboard in Layout Builder and on the node form. | Playwright keyboard-only runs: Tab order through the form, Enter on the skip link and on the load button. | Map panning and zooming inside the iframe use Google keyboard support. |
| 2.1.2 | No Keyboard Trap | A | Supports | Tab enters the map, goes through Google controls (11 Tab stops in the test) and exits to "Open in Google Maps"; Shift+Tab exits back to the skip link. The skip link lets users avoid the map completely. | Scripted Tab and Shift+Tab test through a live Google iframe on D11. |  |
| 2.1.4 | Character Key Shortcuts | A | Supports | The module adds no single-key shortcuts. | Code review. | Google map single-key shortcuts (arrows, +/-) work only while the map has focus, which WCAG allows. |
| 2.2.1 | Timing Adjustable | A | Not applicable | No time limits. | Code review. |  |
| 2.2.2 | Pause, Stop, Hide | A | Not applicable | No moving or auto-updating content. | Code review. |  |
| 2.3.1 | Three Flashes or Below Threshold | A | Supports | Nothing flashes. | Visual check. |  |
| 2.4.1 | Bypass Blocks | A | Supports | Each map has a "Skip map: <title>" link that moves focus to the location text after the map. | Keyboard test on D10 and D11 (block and field): Enter moves focus to the location area; the next Tab reaches "Open in Google Maps". Also works without JavaScript. |  |
| 2.4.2 | Page Titled | A | Not applicable | Page titles come from the theme and the page, not the module. | Not tested (site level). |  |
| 2.4.3 | Focus Order | A | Supports | Focus order follows the reading order. After "Load interactive map", focus moves to the map that replaced the button; after "Skip map", focus moves to the location area. | Scripted on D10 and D11. |  |
| 2.4.4 | Link Purpose (In Context) | A | Supports | "Open in Google Maps (opens in new tab)" and "Get directions (opens in new tab)" follow the "Location:" text in the same block, which gives their context. | Accessibility tree check. | With several maps on one page the link text repeats; the location text before each set gives the context. |
| 2.4.5 | Multiple Ways | AA | Not applicable | Site level. | Not tested (site level). |  |
| 2.4.6 | Headings and Labels | AA | Supports | Optional heading above the map (1.1.0) with an editor-chosen level. Form labels describe the input ("Google Maps link, embed code, or address", "Map title"). The skip link includes the map title. | Content review; axe label rules pass. |  |
| 2.4.7 | Focus Visible | AA | Supports | 3 px outline on the skip link, map, links, button and location area; Highlight color in forced-colors mode. | Focus style measured in the browser on D10 and D11; screenshot of the focused skip link. |  |
| 2.5.1 | Pointer Gestures | A | Supports | Module controls are single taps or clicks. | Code review. | Inside the map, Google offers zoom buttons as a single-pointer alternative to pinching; the text links are an alternative to dragging. |
| 2.5.2 | Pointer Cancellation | A | Supports | Native links and buttons only (activate on click release). | Code review. |  |
| 2.5.3 | Label in Name | A | Supports | Accessible names start with the visible text ("Skip map", "Load interactive map", link texts). | Accessibility tree. |  |
| 2.5.4 | Motion Actuation | A | Not applicable | No motion input. | Code review. |  |
| 3.1.1 | Language of Page | A | Not applicable | Set by the theme. | Not tested (site level). |  |
| 3.1.2 | Language of Parts | AA | Supports | The keyless and API embeds pass the site interface language to Google (hl / language). | Code review and iframe src check. | Pasted embed code keeps the language chosen when it was copied. |
| 3.2.1 | On Focus | A | Supports | Focusing anything does not change context. Nothing loads from Google on focus. | Keyboard test. |  |
| 3.2.2 | On Input | A | Supports | Choosing "Fixed height" only reveals the Height select; nothing submits or navigates on input. | Scripted check of the Height select appearing and hiding on D10 and D11. |  |
| 3.2.3 | Consistent Navigation | AA | Not applicable | Site level. | Not tested (site level). |  |
| 3.2.4 | Consistent Identification | AA | Supports | Every map uses the same skip link, link texts and button text. | Scripted across 8 maps. |  |
| 3.3.1 | Error Identification | A | Supports | Errors name the field and say what is wrong (for example "Only Google Maps links (google.com/maps, maps.google.com or maps.app.goo.gl) can be used. evil.example.com is not allowed."). The field is marked aria-invalid. | On each version, 12 invalid inputs in the Layout Builder block form and 9 on the field form were rejected: javascript: link, other domain, look-alike domain, iframe with onload, iframe plus script, iframe to another domain, quote injection, YouTube link, missing title, vague title, coordinates without location, unknown short link. Field errors set aria-invalid="true". |  |
| 3.3.2 | Labels or Instructions | A | Supports | Each input has a label and help text with examples; required fields are marked. | Content review; screenshot of the block form. |  |
| 3.3.3 | Error Suggestion | AA | Supports | Errors say how to fix the problem (for example "Use a title like Map of Charlotte-Mecklenburg Government Center", or how to copy the embed code). | Error text reviewed. |  |
| 3.3.4 | Error Prevention (Legal, Financial, Data) | AA | Not applicable | No legal or financial transactions. | Code review. |  |
| 4.1.1 | Parsing | A | Supports | Valid markup; ids are unique per map, also with several maps on one page. | axe duplicate-id rules pass with 7 maps on a page. | Removed in WCAG 2.2; kept here for 2.1. |
| 4.1.2 | Name, Role, Value | A | Supports | iframe has a title, the button is a native button with a name and description, links have names, form inputs have labels. | axe and the accessibility tree on D10 and D11. | Controls inside the Google iframe are Google content. |
| 4.1.3 | Status Messages | AA | Supports | After click to load, "<title> loaded." is announced through Drupal.announce (aria-live). Form errors use Drupal messages. | Live region text checked in the test. | Screen reader announcement not verified with a real screen reader. |

## Still to test by hand

- Screen readers: iframe title announcement, skip link, "loaded" message after click to load, error messages in Layout Builder off-canvas.
- Real devices: iOS and Android with zoom and screen readers.
- Your production theme (`meck`) with its own colors and focus styles; the tests used Olivero.
- Google Maps Embed API key mode with a real key (only the URL building was tested).

## 1.1.0 retest (23 Oct 2026)

- Title and heading settings: heading level H1–H6 chosen per placement
  (1.3.1, 2.4.6), display style set separately, highlight bar decorative
  (CSS pseudo-element, hidden in forced colors). Heading text color and
  contrast unchanged.
- axe (WCAG 2.1 A/AA) on the block form and on an H3 styled as H2 with the
  Teal highlight: 0 violations on Drupal 10 and 11.
