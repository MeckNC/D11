# Ravnur Live Stream module: WCAG 2.1 AA report

Tested 22 Oct 2026 (Play button rechecked 23 Oct 2026, 1.2.1, with the meck theme CSS) on Drupal 10.6.20 and 11.4.11 (Olivero front end, Claro/off-canvas builder), headless Chromium (Playwright) with axe-core (wcag2a/2aa/21a/21aa + best practice).
Scope: the module's card, facade, buttons, form and builder preview. The Ravnur player inside the iframe is third-party and outside the module's control; it is reported separately.

## 1.4.1 recheck (Nov. 16, 2026): click to play with sound

Tested on Drupal 11.4.11 with the meck theme (box sandbox; Layout Builder
overrides and defaults, a block layout block; 28 cards in all six theme
styles and a palette background) with Playwright Chromium against the real
Ravnur host and axe-core (wcag2a/2aa/21a/21aa/22aa + best-practice):
**0 violations** on load at 1280 and 390 px, while playing in place and with
the overlay window open. The remaining "incomplete" color-contrast items are
the placeholder title and CC text over the gradient poster (unchanged since
1.3.x). The new live meetings note is 5.31:1 or better (white on Teal is the
lowest; #1b1b1b on white 17.22:1).
- 1.4.2 Audio Control / 2.2.2 Pause, Stop, Hide: nothing plays and no
  iframe exists before Play; the muted autostart option is removed. Sound
  starts only from the visitor's own Play (click or Enter), and Stop (in
  place) or Close/Escape (overlay) unloads the player.
- Play starts with sound: recording, 24/7 channel and finished event each
  played with `muted` false and volume 1 after a click and after Enter.
  While a meeting is on air Ravnur's own player starts muted (third party);
  the card says "Live meetings may start muted. Use the player's volume
  button." in visible text, and Play's `aria-describedby` points to it.
- 2.1.1 / 2.4.7 / 2.4.11: Play is a native button (Enter/Space); keyboard
  focus shows the 4px #2491ff ring 4px away; focus moves into the player (in
  place) or to Close (overlay) and back to Play after Stop/Escape.
- 1.2.4 Captions: unchanged; Ravnur's player shows its captions and the CC
  badge still needs the editor's live-captions confirmation.

## 1.3.6 recheck (Nov. 1, 2026)

Metadata-only fix (invalid `libraryOverrides` `version` key removed); no
change to markup, CSS or JavaScript. Rechecked on Drupal 10.6.20 and 11.4.11
(Olivero, nine field-formatter test pages) with Playwright Chromium and
axe-core (wcag2a/2aa/21a/21aa + best-practice): **0 violations** at 1280 px,
after Play and at 390 px. No horizontal scroll at 1280, 390 or 320 px.
Keyboard: Enter on the native Play button loads the player with
`autostart=1&mute=1` in one press, focus moves into the player, the polite
notice "Playing muted, use the player's volume to unmute" and Stop appear;
the button name still says "(starts muted)". Drupal 11 pages that returned
500 with 1.3.5 now render.

## 1.3.4 recheck (26 Oct 2026)

Tested on Drupal 10 (Olivero test page, three cards: in place, overlay, in
place) with Playwright Chromium, Chrome, WebKit (iPhone 13 profile) and
axe-core: 7 axe runs (Live, after Play, overlay, Recorded, overlay
Recorded, 390px, 390px overlay), 0 violations. Keyboard: Play is a native
button, focus moves into the player (in place) or to Close (overlay), Tab
stays in the overlay, Escape and Stop return focus to Play.
- 1.4.2 Audio Control: Play starts the player muted again (autostart=1&mute=1)
  unless the editor turns on "Try to start with sound". The button name says
  "(starts muted)" and a polite `role="status"` notice says "Playing muted,
  use the player's volume to unmute".
- iPhone/iPad play in place. On phones Ravnur's player ignores mute=1 and
  needs a tap on its own play button; there the button does not claim
  "(starts muted)" and the notice says "If the stream has not started, use
  the player's play button." (third-party player, reported to Ravnur).

## 1.3.3 recheck (26 Oct 2026)

Tested on Drupal 10 and 11 (Olivero test page with three cards: in place,
overlay, no automatic status) with Playwright and axe-core
(wcag2a/2aa/21a/21aa + best-practice): **0 violations** for Live, Recorded,
in place playing, overlay open (Live and Recorded) and 390 px (card and
overlay). Remaining "incomplete" items are color-contrast checks over the
poster image, checked by hand (white on the dark scrim).
- 1.4.2 Audio Control: sound now starts only after the visitor presses Play
  (one click, like the YouTube videos); nothing plays on page load. Stop
  (in place) and Close (overlay) unload the player. Where the browser would
  block sound (iOS/iPadOS, autoplay policy not `allowed`) the player starts
  muted, the button name adds "(starts muted)" and a `role="status"` notice
  says so; otherwise no muted text is shown.
- 2.4.3 / 2.1.2 overlay: modal `<dialog>` via `showModal()`, Play has
  `aria-haspopup="dialog"`, focus moves to "Close live stream player", Tab
  and Shift+Tab stay in the dialog, Escape, Close or a backdrop click close
  it, the iframe is removed and focus returns to Play. Page scroll is locked
  while open. `aria-labelledby` points to the dialog's visible title.
- 3.1.2 Language of parts: "Ver en español" has `lang="es"`; its hidden
  "(opens in a new window)" has `lang="en"`. 3.2.5: the new window is
  announced and shown with an icon.
- 4.1.3: Live/Recorded changes are announced once in the polite region;
  when a live-only button that has focus disappears, focus moves to the next
  button (or Close in the overlay).
- 1.4.10: no horizontal scrolling at 390 px; the overlay fits the width.
- Removed controls (English | Español, Pop out, Theater) no longer apply;
  the notes about them below are historical.

## 1.3.2 recheck (26 Oct 2026)

Drupal 10.6.20 and 11.4.11, headless Chromium with axe-core: 0 violations
(wcag2a/2aa/21a/21aa + best practice) on the cards with the status stubbed
as Recorded and Live, after Play, at 390 px, and on the Layout Builder block
form.
- In-player Stop (2.1.1, 2.4.3, 2.4.7, 2.5.5 is AAA but met, 1.4.11,
  4.1.2): a `<button>` in the player's top-right corner, name "Stop live
  stream: <title>", 84×44 px. Tab from the player reaches it in one step
  (two from Return in pop-out). Enter stops, removes the iframe and returns
  focus to Play, in normal, theater and pop-out modes. White text and 2px
  white border: 17.2:1 on the hover/focus fill #1b1b1b, at least 6.8:1 over
  a white video frame at rest. Focus ring 3px white outline with a 5px
  #1b1b1b halo, visible on light and dark video. Forced colors use
  ButtonFace/ButtonText/Highlight. It does not cover Ravnur's controls
  (bottom bar) or logo (bottom right): 115 px clear above the bar at 1280,
  70 px at 390.
- Agenda button and status (4.1.3, 2.4.3, 3.2.5): only shown while the
  automatic status is Live; shown/hidden on the 60-second check without a
  reload; one polite announcement per change, none on page load or repeat.
  If it had focus when hidden, focus moves to the next button.
- 1.4.10: no horizontal scroll at 390 px.
- The manual badge is hidden while automatic status is on, so the card never
  shows "LIVE" and "Recorded" together (1.3.1, 3.2.4).

## 1.3.1 recheck (26 Oct 2026)

Drupal 10.6.20, headless Chromium with axe-core: 0 violations
(wcag2a/2aa/21a/21aa + best practice) on the cards with the status stubbed
as Live and as Recorded, and on the Layout Builder block form. Contrast:
white on #d93838 4.59:1, white on #211746 16.46:1. Changes: the automatic status reads "Live" (red
#d93838, solid dot) or "Recorded" (navy #211746, hollow dot), white text on
both; the word is always shown, so status is not conveyed by color alone
(1.4.1). The static always-on badge and the "Open player in new window"
button were removed. Without JavaScript the player cannot load, so a plain
"Watch on the Ravnur page" text link remains for that case (2.1.1, 1.2.x
alternative access); it is hidden once the script runs.

## 1.3.0 recheck (26 Oct 2026, new features and YouTube alignment)

Drupal 10.6.20 and 11.4.11, headless Chromium with axe-core: 0 violations
(wcag2a/2aa/21a/21aa) at 1280 and 390 px before Play, playing, in theater
mode, popped out, and in the Layout Builder form.
- 1.4.11: focus ring #2491ff is 3.2:1 on white; on the faded purple and gray
  backgrounds it would be 2.94:1 and 2.93:1, so #1a4480 is kept there; white
  on dark backgrounds. Rings: 4px/3px offset on Play and the loaded player,
  3px/2px on links and buttons, Return button white 3px inset.
- 4.1.2/4.1.3: English | Español and Theater mode use `aria-pressed`;
  Español has `lang="es"` (3.1.2); language changes and the muted state are
  announced in polite live regions; the muted notice is `role="status"` and
  visible text (not color only, 4px border).
- 2.1.1/2.1.2/2.4.3: tab order Past, Agendas, Skip, Play,
  English, Español, Pop out, Theater. Escape exits theater and pop-out; Return
  and Escape send focus back to "Pop out player"; Stop returns focus to Play.
  No keyboard trap; the popped player does not cover focused content on
  scroll (fixed corner, Return always reachable).
- 2.3.3/2.2.2: no motion when reduced motion is requested; autostart still
  off by default and never for reduced motion.
- 1.4.10: no horizontal scroll at 390 px; the popped player is 256px wide
  there and never wider than the window minus 2rem.
- 1.1.1: CC badge is real text ("Captions available"); "CC" is hidden from
  screen readers.
- Known limit: the Spanish channel OKa74n has embedding disabled in Ravnur,
  so the embedded Spanish player shows "This content is restricted". Live
  status was not checked during a live event.

## 1.2.4 recheck (26 Oct 2026, rounded corners)

Drupal 10.6.20 and 11.4.11, headless Chromium with axe-core: 0 violations
(wcag2a/2aa/21a/21aa) on the cards at 1280 and 390 px, before and after
Play. Play button focus ring is fully inside the frame (16px clear on every
side); after Play the focus is in the iframe and the frame shows a 3px
#1a4480 ring 3px outside its rounded edge (white on dark palettes), not
clipped. Stop returns focus to Play. 16:9 kept, no horizontal scroll at
390 px. Forced colors: the frame gets a 1px CanvasText edge and a Highlight
focus ring.

## Summary

- axe on the front end: 0 violations at 1280, 768, 390 and 320 px, after Play, and with JavaScript off, on both versions.
- axe on the block form (off-canvas) and the field widget form: 0 violations from the module. Remaining hits are core: Olivero status messages flagged as duplicate `contentinfo` landmarks, and the core node form's date `h4` (heading-order).
- Keyboard: Tab reaches the buttons, skip link, then Play; Enter and Space load the player and move focus into it; Stop returns focus to Play.
- 320 px, 200 % and 400 % zoom, and WCAG text spacing: no horizontal scroll, nothing clipped.
- The homepage's current MeckTV embed autostarts muted with no pause control outside the player, which fails 2.2.2 Pause, Stop, Hide (Level A). See below.

## Success criteria

| SC | Result | Evidence |
|---|---|---|
| 1.1.1 Non-text content | Pass | Poster is decorative (`alt=""`); Play button names the stream; icons `aria-hidden`; Live/Recorded status is text, the dot is `aria-hidden` |
| 1.2.2 Captions (prerecorded) | Third-party | VOD `dAEN1Z` exposes an English caption track in the Ravnur player |
| 1.2.4 Captions (live) | Editor-controlled | "Live captions provided" checkbox; warning in form and builder preview until ticked. No caption track found on the live channel `ny1WRe` |
| 1.3.1 Info and relationships | Pass | Real heading, H1–H6 chosen per placement to fit the page outline (1.1.0); the display style is visual only, so the outline is not affected; list of links, button, status region |
| 1.3.2 Meaningful sequence | Pass | DOM order is text then player for "video right", player then text for "video left" |
| 1.4.1 Use of color | Pass | Badges always carry text |
| 1.4.3 Contrast (minimum) | Pass | Min 4.59:1 (white on #d93838 LIVE badge, red buttons and the Play button, default and hover; county Play colors 5.31–17.22:1); all palettes checked in `StreamStyles` and on the settings page |
| 1.4.10 Reflow | Pass | 320 px and 400 % zoom, all 9 blocks in 1/2/3-column sections |
| 1.4.2 Audio control | Pass | Nothing plays on page load; sound starts only from the visitor's Play (1.4.1, `autostart=1`, never `mute=1`); Stop/Close unload the player. Live meetings may start muted (Ravnur), and the card says so |
| 1.4.11 Non-text contrast | Pass | Focus ring 4 px #1a4480 (or white on dark palettes); on the Play button (1.2.1) the theme's 4 px #2491ff outline plus a 4 px white and 8 px #1b1b1b halo, visible on any poster |
| 1.4.12 Text spacing | Pass | No clipping at 390 and 320 px |
| 2.1.1 Keyboard | Pass (card) | Play with Enter/Space, Stop with Space/Enter |
| 2.1.2 No keyboard trap | Pass (card) | Skip link and Stop button sit outside the iframe |
| 2.2.2 Pause, Stop, Hide | Pass | Never autostarts (1.4.1 removed the optional muted autostart); the player loads only on Play and Stop/Close unload it |
| 2.4.1 Bypass blocks | Pass | "Skip past live stream player" link to an end marker |
| 2.4.3 Focus order | Pass | Focus moves into the iframe on Play and back to Play on Stop |
| 2.4.4 Link purpose | Pass | No new-window links in the card since 1.3.1; the no-JavaScript watch link and text-alternative link name their target |
| 2.4.6 Headings and labels | Pass | Required player title; labelled form fields |
| 2.4.7 Focus visible | Pass | See screenshot `ravnur-d11-play-button-focus-1280.png` |
| 3.3.1 / 3.3.3 Error identification and suggestion | Pass | Rejected URLs explain the allowed host and paths |
| 4.1.2 Name, role, value | Pass (card) | iframe `title` required; Play/Stop are `<button type=button>`; status message on autostart |

## Ravnur player (third-party, informational)

- Renders and plays in headless Chromium on both sites (live channel, live event, VOD).
- axe inside the player frame: 1 critical issue, `aria-required-attr` on the live progress bar (`.rmp-ext-progress__bar` is missing a required ARIA attribute for its role).
- Duplicate "Chapters" and "Language" buttons; controls hidden until hover; the access-code control is a clickable span.
- The player loads Matomo, Google Tag Manager/Analytics and Mux; the facade means none of this loads before the visitor presses Play.
- When a live event is running the Ravnur page forces autostart and mute itself.

## Current mecknc.gov homepage (MeckTV section)

The live iframe uses `autostart=1&mute=1&countdown=1` and no `allowfullscreen=1`. It plays muted on page load with its controls hidden until hover and no Stop or Pause control outside the player: this fails 2.2.2 Pause, Stop, Hide (Level A) for content longer than 5 seconds, and the full-screen button is missing. Screenshots: `current-mecknc-mecktv-1280.png`, `current-mecknc-mecktv-390.png`.

## Not tested

Real screen readers (NVDA, JAWS, VoiceOver), iOS/Android devices, Windows High Contrast on a real machine (forced colors was emulated), the production meck theme (tests ran on Olivero with the module's own styles), and a live BOCC meeting.
