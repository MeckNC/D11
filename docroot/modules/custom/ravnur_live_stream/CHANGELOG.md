# Changelog

## 1.5.1 – Dec. 16, 2026

- Drupal Canvas can offer this block (its settings are fully described). No change to pages.

## 1.4.10 – Nov. 30, 2026

- Removed the muted-meeting note ("Live meetings may start muted…") from
  the card and the pop-up player: Play starts with sound, and the player
  is wide enough to show its volume button (1.4.9). The Play button no
  longer points to the note.

## 1.4.9 – Nov. 30, 2026

- Ravnur's player shows its volume button only when it is about 620px wide
  or more (it is not a full-screen-only control). Side-by-side cards now
  start at a 64rem card width and keep the player at least 40rem (640px)
  wide, so the volume button shows; narrower cards stack, with the player
  full width.
- The live note: "Live meetings may start muted. Use the player’s volume
  button (on a small screen, open the player full screen first), or use
  “Watch on MeckTV.”"

## 1.4.8 – Nov. 30, 2026

- Ravnur's player does have a volume button, but only in full screen. The
  live note now reads "Live meetings may start muted. For sound, open the
  player full screen and use its volume button, or use “Watch on MeckTV.”"
  (the second part only when the card has that button).

## 1.4.7 – Nov. 30, 2026

- The muted-meeting note no longer sends people to a volume button: Ravnur's
  embedded player has none, and it starts live meetings muted. Live cards
  now say "Live meetings play muted in this player. For sound, use “Watch
  on MeckTV.”", naming the card's past-meetings button, or just the first
  sentence when the card has no such button. Same note in the pop-up
  player.
- Tests: version check reads 1.4.7 (it still expected 1.4.1).

## 1.4.6 – Nov. 26, 2026

- The Play and Close buttons keep the Meck Button classes that ButtonStyles::build() now returns (meck_component_base 1.6.0).

## 1.4.5 – Nov. 26, 2026

- The note under the player ("Live meetings may start muted. Use the player's volume button.") no longer has the accent bar on its left. The speaker icon still marks it.

## 1.4.2 – Nov. 21, 2026

- Drupal 11 readiness: replaced deprecated FileSystemInterface::EXISTS_REPLACE (and renderPlain) with 10.3+ APIs; no feature changes.

## 1.4.1 – Nov. 16, 2026

Click to play with sound (Mike, Nov. 16, 2026, option B).

- **No autoplay, no mute.** Nothing plays and no iframe is created until
  the visitor presses Play (click, Enter or Space). Play loads the player
  with `autostart=1` and never `mute=1`, so it starts with sound. The embed
  URL builder no longer sends `mute` at all.
- **Removed** the "Start playing automatically, muted" (`autostart_muted`)
  and "Try to start with sound" (`try_sound`) Player options, their warnings
  and editor notes, the "(starts muted)" label and the "Playing muted, use
  the player's volume to unmute" notice.
- **Live meetings note** on live channel and event cards (not videos):
  "Live meetings may start muted. Use the player's volume button." under the
  player and in the overlay window, card text color with the card's accent
  bar (MeckNC palette), linked to Play with `aria-describedby`. Ravnur's
  own live page forces a muted start while a meeting is on air (its
  `play()` passes `muted: true` over the URL), which the card cannot change.
- **Post update** `ravnur_live_stream_post_update_click_play_with_sound`:
  removes the two keys from block layout blocks, Layout Builder defaults and
  overrides, and field default values. Nothing else changes; a second run
  changes nothing. The keys are gone from the config schema.
- Kept: captions, the player's controls, keyboard Play, Stop, the overlay
  window, focus rings. HTML IDs stay the same for cards that had both
  options off.
- Install: replace the module folder, then `drush updb -y` and `drush cr`.

## 1.4.0 – Nov. 15, 2026

Theme-independent colors and type.

- Card background picker: the six theme styles plus every visible palette
  color (County 2020, County 2027, Park and Rec) that has a passing light
  (dark text, purple heading, blue links, 4.5:1) or dark (white, 4.5:1) card
  style; saved as the ref and printed as one inline --rls-bg (class
  rls--style-palette).
- Accent bar picker offers every visible palette color; the existing 3:1
  check against the card background still runs on save.
- Saved theme styles, text and accent colors render exactly as before.
- The root .rls resets the block roles; the default purple heading and teal
  accent follow a .meck-colors--{group} section.
- Requires `meck_component_base (>=1.5.0)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## 1.3.12 – Nov. 14, 2026

- **Card colors use the MeckNC Colors picker**, one picker per colored part
  instead of the "Background" list: **Background** (None, Faded purple,
  Overlay gray, Purple, Logo blue, Teal; saved as the same theme names, so
  the markup is unchanged), **Text color** (Card style colors, White, Black,
  Purple, Logo blue; used for the text, heading and links) and **Accent bar
  color** (the bar beside the heading when Highlight is None). Each picker
  opens on the color the card shows today, so saving without a change keeps
  the look. A text color needs 4.5:1 and an accent bar 3:1 on the background
  (the form says which pick fails and its ratio). Changing the background
  while the other two are left as shown makes them follow the new
  background. A chosen color is printed on the card as
  `--rls-text/--rls-heading/--rls-link/--rls-accent: var(--meck-county-2020-*,
  #hex)`; a card using its style's colors prints nothing new.
- **Post update** `ravnur_live_stream_post_update_card_color_pickers`: every
  saved block (block layout, Layout Builder defaults and overrides) keeps
  its look: its style is saved as the theme name it already rendered as
  (1.0.x keys such as `meck_teal` included) and it gets `text_color: ''` and
  `accent_color: ''` (the style's colors). Field items keep their stored
  options (a missing key reads as ''). Running it again changes nothing.
  The HTML ID of a card is unchanged (empty new keys are left out of its
  seed).
- New config schema keys `text_color`, `accent_color`. Tests:
  `RavnurLiveStreamCardColorsTest` (real 1.3.11 block fixture,
  `tests/fixtures/blocks-1.3.11.yml`).

## 1.3.11 – Nov. 14, 2026

- **Play button color** and the button color menus use the MeckNC Colors
  swatch picker (button role). The card style menu stays a list (it mixes
  several color sets). The private `ButtonStyles` extends the shared one.
  Saved values stay theme class names, so the markup is unchanged.
- County 2020 colors in the CSS are written as `var(--meck-county-2020-*,
  #hex)`, so a color changed on the MeckNC Colors page reaches this
  component; the fallback hex keeps today's look when the token CSS is
  missing.
- Update `ravnur_live_stream_update_10139` turns on MeckNC Colors. Requires
  `meck_component_base (>=1.4.2)` and `meck_colors (>=1.0.2)`.

## 1.3.10 – Nov. 13, 2026

- **Watch how to update this component** now shows: the how-to video is
  added, so the button already wired at the top of the Layout Builder
  configure form (above Title) opens it in the shared accessible player.
- Ships the how-to video in this module: `howto/ravnur_live_stream.mp4` (2:22),
  `howto/ravnur_live_stream.vtt` captions and `howto/ravnur_live_stream.txt` transcript.
- No stored data or config changes; no update hook. Still depends on
  `meck_component_base` (heading library rules unchanged).

## 1.3.9 – Nov. 13, 2026

- Help text on the block form is cut to one or two short sentences, starting with what to type and using “For example:” and “Leave empty”. The long WCAG warning boxes under live captions and automatic start are unchanged.
- The Spanish-page label is shortened to “Spanish live stream page (optional)”.
- The form calls `HowtoVideo::addToForm()`. The “Watch how to update this component” button appears when a how-to video is added at `ravnur_live_stream/howto/ravnur_live_stream.mp4` (how-to videos stay paused except due_date_reminder).
- No update hook and no stored config changes.


## 1.3.8 – Nov. 12, 2026

- Headings use the shared heading API in `meck_component_base` 1.2.0: the shared `HeadingSettingsTrait` and `Heading` class replace this module's copy of `HeadingSettingsTrait`, its `heading` component and its `heading_fallback` library and `css/heading-fallback.css` (the shared zero-specificity `meck_component_base/heading` library is attached instead).
- Settings use the six shared keys (`heading`, `heading_level`, `heading_display`, `heading_highlight`, `heading_center`, `heading_none`) instead of the nested `heading` mapping.
- The block form shows the shared "Title and intro" group: Title (optional), Heading level H1–H6, Display heading style (now also "Hidden (screen readers only)"), Highlight, Text align center and No heading, with the shared help text.
- "No heading" now always means no heading.
- Update hooks `ravnur_live_stream_update_10138`, `ravnur_live_stream_post_update_shared_heading_api`: install `meck_component_base` and move saved settings onto the shared keys, so existing pages keep the same heading text, level and classes.
- Depends on `meck_component_base:meck_component_base (>=1.3.0)`.
- Block Title is relabelled "Admin label (editors only)"; the core "Display title" checkbox is hidden.
- URL parameters are taken out of labels ("Show the full-screen button", "Show the countdown before a scheduled live event"). "Automatic live status (prototype)" is now a closed "Advanced: automatic live status (test feature)" group at the end of the form.

## 1.3.7 (Nov. 5, 2026)

- **Live-status change log.** When a resolved channel status flips
  (Recorded→Live or Live→Recorded), the site writes one line to the Drupal
  log (`ravnur_live_stream` channel) and appends the same event to a text
  file under `private://ravnur_live_stream/status-changes.log` (or
  `public://…` when private files are not configured). Ordinary polls are
  not logged. The first successful read for a channel writes a short
  `baseline Recorded|Live` line so you can confirm the logger is alive.
  Each line includes an America/New_York timestamp, the channel id, the
  change, and the source (`channel list activeEventId`). The file rotates
  to `.1` at about 1&nbsp;MB.
- **Settings:** Configuration → Media → Ravnur Live Stream now has
  *Download status change log* and *Clear log* (permission: administer
  site configuration). Clear also resets remembered baselines so the next
  check writes a new baseline.
- **Optional cron poll** (off by default): *Also poll live status on cron*
  checks the site status channel (default `WRkqyx`) and an optional second
  channel (e.g. `ny1WRe`) so flips are logged even with no page views. The
  same 60-second cache still applies. Existing sites are unchanged until
  an admin turns it on.
- No change to the card markup, Play behavior, or the public status route
  (`/ravnur-live-stream/status/{channel}`). Update hook `10137` adds the
  new config keys. Run `drush updb -y && drush cr`.

## 1.3.6 (Nov. 1, 2026)

- **Drupal 11 fix.** Removed the invalid `version: 1.3.4` key from
  `libraryOverrides` in `components/live-stream-card/live-stream-card.component.yml`.
  The SDC metadata schema allows only `dependencies`, `css` and `js` there.
  Drupal 11 validates component metadata and threw "[library] The property
  version is not defined", so every page that renders a component returned
  a 500 error. Drupal 10 sites without the `justinrainbow/json-schema`
  package skip that check, which is why they kept working.
- No change to the card's markup, CSS, JavaScript, settings or behavior. The
  component library still depends on `core/drupal` and `core/once`. Without
  a library version, Drupal adds its cache-busting query string to the
  card's CSS and JS, and `drush cr` changes it.
- No update hook and no stored data changes: run `drush cr` after updating
  (`drush updb` reports nothing to do).

## 1.3.5 (Oct. 29, 2026)

- AP Style (the county standard for public dates): The "Upcoming message" help text now shows an AP Style example:
  "Next BOCC meeting: 6 p.m. Tuesday, Nov. 4, 2026". The README dates use
  AP Style too.
- No update hook and no stored data changes.

## 1.3.4 (Oct. 26, 2026)
No update hook and no data change: run `drush cr` after updating
(`drush updb` reports nothing to do). Saved cards read the new option as off.
- **One click starts the stream again.** 1.3.3 loaded the player with
  `autostart=1` but without `mute=1` (sound). Browsers only allow that when
  the click's permission reaches the Ravnur frame; inside embedded pages and
  previews without autoplay permission the player stayed paused until a
  second click. Play now always loads `autostart=1&mute=1` (as in 1.3.2) in
  place and in the overlay window. The button says "Play live stream (starts
  muted)" and the polite notice "Playing muted, use the player's volume to
  unmute" shows after Play.
- **New Player option "Try to start with sound (may need a second click in
  some browsers)"**, off by default. On: the 1.3.3 behavior (sound unless
  iOS/iPadOS or `navigator.getAutoplayPolicy()` says it is blocked).
- **iPhone and iPad play in place**, never in the overlay window. Checked:
  the overlay inserted the iframe synchronously in the click, after
  `showModal()`, in a non-inert open dialog with user activation, so no
  activation was lost. The cause is Ravnur's player: in its mobile mode
  (iPhone, iPad and Android user agents) it ignores `mute=1` and its
  `<video>` has no `playsinline`, and iPhone Safari does not start such a
  video without a tap on it. On those devices the button drops "(starts
  muted)" and the notice says "If the stream has not started, use the
  player's play button."
- iframe `allow` back to 1.3.2's `autoplay; fullscreen; picture-in-picture`
  (`encrypted-media` removed).

## 1.3.3 (Oct. 26, 2026)
No update hook and no data change: run `drush cr` after updating
(`drush updb` reports nothing to do). Saved cards keep working; their stored
Spanish embed, Spanish title, pop-out and theater values are ignored.
- **"Ver en español" button**, shown only while Live, between "Meeting
  agendas" and "Watch past BOCC meetings": `lang="es"`, opens the *Spanish
  live stream page* (e.g. https://mecklenburg.ravnur.com/live/bocc-espanol)
  in a new window, new-window icon and "(opens in a new window)" for screen
  readers. When Recorded only "Watch past BOCC meetings" shows.
- **Live / Recorded from a status channel.** New site setting "Channel to
  watch for Live" (default WRkqyx, BOCC) with an optional per-card override.
  Live when that channel has an activeEventId; Recorded when it has none or
  is missing from a readable list (before, a missing channel hid the tag);
  hidden only when the list cannot be read. Status fetch sends
  `credentials: 'same-origin'`.
- **English | Español switch removed;** the embedded player is always
  English. **Pop out player** and **Theater mode** removed (settings, markup,
  CSS and JavaScript).
- **Sound like Responsive YouTube:** Play loads `autostart=1` without
  `mute=1`, so most browsers play with sound in one click. `mute=1` is used
  only on iOS/iPadOS or when `navigator.getAutoplayPolicy('mediaelement')`
  is not `allowed`; only then the button says "(starts muted)" and the
  "Playing muted, use the player's volume to unmute" notice shows. Button
  text is now "Play live stream". Autostart mode stays muted.
- **New "Where the stream plays" setting:** Play in place (default) or Play
  in a large overlay window (modal `<dialog>` styled like the YouTube
  gallery player, with title, Live/Recorded tag, Close, notice, Ver en
  español while Live and the CC badge). Focus goes to Close, Tab is kept
  inside, Escape/Close/backdrop close it and return focus to Play.
  Configurable Close button style.
- The Spanish watch page field is relabeled "Spanish live stream page (opens
  in new window, shown only when Live)" and moved to Buttons.

## 1.3.2 (Oct. 26, 2026)
No update hook and no schema change: run `drush cr` after updating
(`drush updb` reports nothing to do).
- **Stop is now inside the player.** The separate "Stop live stream" button
  below the player is gone. A "Stop" button with an × icon sits in the
  player's top-right corner once the player is loaded (Ravnur's own controls
  are on the bottom bar and its logo bottom-right, so nothing is covered).
  Accessible name "Stop live stream: <title>" ("Stop video" for recordings).
  44px tall, white text and border on a dark fill (17.2:1 on hover/focus,
  6.8:1 at rest over a white frame), white 3px focus ring with a dark halo,
  forced-colors and print styles. It comes right after the player in the
  tab order, works in theater and pop-out (stopping a popped player also
  returns it to the page) and returns focus to Play.
- **Agenda button follows the Live status.** With "Show "Live" or
  "Recorded" automatically" on, the agenda button (now placed before "Watch
  past BOCC meetings") is shown only while the status is Live and hidden when
  it is Recorded or cannot be read. The change happens on the 60-second check
  without reloading and is announced once in the polite status region
  ("Meeting is live. Meeting agenda available." / "The live meeting has
  ended. Showing recorded programming."). If the agenda link had focus when
  it hides, focus moves to the next button. Without automatic status (or
  without JavaScript) the agenda button is always shown when a link is set.
- **Manual badge hidden with automatic status.** The Badge option stays, but
  it is not shown while automatic status is on, so a manual "LIVE" cannot
  contradict "Recorded". Help text says so.
- **Live captions default on for new blocks.** "Live captions are provided"
  is ticked by default on new blocks, so the CC badge (still tied to it)
  shows out of the box. Saved blocks keep their stored value.
- Help text updated for the Badge, Agenda link, captions, CC badge and
  automatic status fields (including where the site-wide status setting is).
- Removed the obsolete Stop button styles from the button fallback CSS.

## 1.3.1 (Oct. 26, 2026)
No update hook: run `drush cr` after updating.
- **Live / Recorded status:** the automatic status badge now reads "Live"
  (red, solid dot) or "Recorded" (navy, hollow dot) when not live. MeckTV
  plays recorded programming whenever no meeting is live. Setting renamed
  "Show Live or Recorded automatically"; help text, README and WCAG report
  updated. The status is always a word, so it is not shown by color alone.
- **"Open player in new window" button removed** from every card, existing
  ones included (the stored setting is ignored and the form option is gone;
  Pop out player stays). The no-JavaScript fallback is kept, because without
  JavaScript the player cannot load, but it is now a plain "Watch on the
  Ravnur page" text link below the player instead of a button on the poster.
- **Always-on badge removed:** the static always-on option is gone from the
  Badge list (now No badge, LIVE, Custom text) and from the template, colors
  and docs. Cards that stored it render with no badge (the stored value is
  treated as "No badge" and is replaced the next time the card is saved), so
  no update hook is needed.

## 1.3.0 (Oct. 26, 2026)
New per-block settings (existing blocks render as 1.2.4; only the CC badge
is on by default). No update hook: run `drush cr` after updating.
- **Agenda button** (Buttons): optional text and link, outline style.
  Internal paths, node links and https only; javascript: and data: are
  rejected. The link field suggests the BOCC Legistar calendar.
- **CC badge** (Accessibility, on by default): "CC Captions available" in
  real text on the poster.
- **Spanish stream** (new Spanish stream group): English | Español switch
  with `aria-pressed` and `lang="es"`, using an editor-entered Spanish Ravnur
  link. Hidden when empty. Swaps the same iframe after Play (no extra frame).
- **Pop out player** and **Theater mode** (Player options, off by default):
  pop-out is `position: fixed` without moving the iframe (no reload), with a
  Return button, Escape, focus return and reduced-motion support; theater
  mode has `aria-pressed` and Escape exits. They cannot both be on.
- **Automatic live status** (prototype, off by default): reads the Ravnur
  portal channel list through a cached (60s) site route and shows a Live
  status (labels changed to "Live" / "Recorded" in 1.3.1). Endpoint on the settings page (https *.ravnur.com only).
- **Behaves like the YouTube videos** (Responsive YouTube 1.1.3, Gallery
  1.3.0), without changing those modules:
  - Stop is now a Primary `usa-button usa-button--secondary` (was a custom
    white/black button); a fallback is in button-fallback.css.
  - Visible "Playing muted, use the player's volume to unmute" notice below
    the player (`role="status"`, cleared by Stop).
  - Hovering anywhere on the poster gives Play its hover look.
  - Focus: 4px #2491ff 3px away on Play and on the loaded player; 3px
    #2491ff 2px away on links and buttons (was #1a4480, 3px away). The
    faded purple and gray backgrounds keep #1a4480 (#2491ff is under 3:1
    there); dark backgrounds keep white.
  - Form: "Player title" is now "Video title" (and "Spanish video title");
    "Ravnur player options" is "Player options" and now holds pop-out,
    theater, full screen, countdown, skip link and autostart; the
    Accessibility group holds live captions, the CC badge and the text
    alternative link.
- Deliberately different from YouTube: rounded 12px corners (requested; a
  Square option exists); Ravnur has no player API, so it always starts
  muted, says so on the Play button and cannot detect unmute (the notice
  stays until Stop); card layouts instead of a "show title below"
  checkbox; no aspect ratio or start-time options (live streams are 16:9);
  a text alternative link instead of a transcript box.

## 1.2.4 (Oct. 26, 2026)
- The video player has rounded corners (12px): the poster or placeholder,
  the Play overlay and the loaded Ravnur iframe are clipped to the rounded
  frame (`overflow: hidden`, plus `isolation: isolate` so Safari clips the
  iframe too). The 16:9 ratio, one-click muted play, Play button and Stop
  button work as before.
- Edge trim: the poster and placeholder overscan the frame by 1px, so no
  dark sliver shows at the bottom or sides at fractional column widths.
- New **Corner style** setting (Card text and layout): Rounded (default)
  or Square. Blocks and field items saved before 1.2.4 have no value and
  render rounded. No update hook.
- Focus: when the player is loaded and focus is inside it, a 3px ring
  (3px away) is drawn on the frame, outside its rounded edge, so it is
  never clipped. The Play button ring stays inside the frame as before.
- The component library and the fallback libraries have version 1.2.4, so
  cached CSS is replaced. Run `drush cr` after updating (no `drush updb`).

## 1.2.3 (Oct. 25, 2026)
- The card now has the same side padding and 72rem max width as the other
  Mecklenburg Components and is centered, so it no longer runs edge to edge.
  Colored backgrounds use the shared 2rem 1.5rem 2.5rem padding.
- CSS only. Run `drush cr` after updating.

## 1.2.2
- Type hints only for the IDE code checker (no behavior change).

## 1.2.1 (Oct. 23, 2026)

### Changed

- The Play button on the video (and the no-JavaScript "Watch on the Ravnur
  page" link) is now the site's Primary button (`usa-button
  usa-button--secondary`: #d93838, white uppercase Lato text, 0.5rem
  corners; hover turns white with red text and a red edge), centered on
  the poster, instead of the old purple pill. The old `.rls__pill`,
  `.rls__play` and `--rls-play-bg` CSS is removed.
- Clicking anywhere on the poster still plays (now done in JavaScript); the
  Play button stays the keyboard and screen reader control.
- Focus ring on Play: the theme's 0.25rem #2491ff outline plus a white and
  dark halo, so it shows on any poster.
- The placeholder title no longer overlaps the Play button: title and button
  are stacked, and in narrow frames the title is cut to two lines (one
  under 22rem) and "(starts muted)" goes on its own line.

### Added

- **Play button color** setting (block form, field widget, Layout Builder):
  theme color (default) or a county color, with the same 4.5:1 text rule as
  the other buttons; poppy red #ef3e3d is not offered.
- Update 10103: saved blocks and Layout Builder blocks get `play_color: ''`
  (theme color). Run `drush updb` after installing.
- The `button_fallback` library styles the Play button for non-meck themes.

## 1.2.0 (Oct. 23, 2026)

### Changed

- The Main, New-window and Agenda buttons use the meck theme's button
  classes (`usa-button usa-button--secondary` for Primary,
  `usa-button usa-button--outline` for Secondary) instead of the module's
  own button colors, so they match the site's buttons. The old
  `--rls-primary-bg` button CSS is removed.
- The block is listed under **Mecklenburg Components** in Layout Builder's
  "Add block" list and the block library; the field type is grouped under
  **Mecklenburg Components** in "Add field".

### Added

- Per-button **style** (Primary, Secondary, Primary on dark background) and
  **color** (theme color or a county color) settings. Text color is picked
  for at least 4.5:1; poppy red #ef3e3d is not offered. See README
  "Buttons".
- Update 10102: saved blocks (block layout and Layout Builder) get the
  button settings with the styles they had and the theme color.
- `ravnur_live_stream/button_fallback` library (`css/button-fallback.css`): when the
  active theme is not meck (or a meck sub-theme), the button classes get
  the meck look (red filled, red outline, white) so the buttons stay
  readable (4.5:1) in other themes. The render cache varies by theme.

### Fixed

- Play button and placeholder title text stay white on light card palettes
  with the meck theme
  (the theme sets `span` text to #333 on light backgrounds).

## 1.1.1 (Oct. 23, 2026)

### Fixed

- The heading did not show when the title was typed only in the block's own
  **Title** field (the one Layout Builder pre-fills with the block name) and
  the component's heading **Title** (under "Title and heading") was left
  empty. Now an empty heading uses the block Title, at the chosen heading
  level and style. This is read at render time, so blocks saved with older
  versions get their heading without being re-saved and no update hook is
  needed.
- New **No heading (the page title already says it)** checkbox, for blocks
  that should have no heading at all (`heading_none` in the block settings
  schema).
- Checking the core **Display title** box no longer prints the title twice:
  the Title becomes the component heading and the core title stays hidden.
  Blocks saved earlier with **Display title** on keep their single core title
  until they are re-saved.
- The Layout Builder preview has an editor note when the block Title is used
  as the heading (where the component has editor notes).

## 1.1.0 (Oct. 23, 2026)

- Heading settings, matching the meck theme (subheading / image-text):
  **Title**, **Heading level** (H1–H6, default H2), **Display heading
  style** (H1–H6 or "Same as heading level"), **Highlight** (meck colors or
  None) and **Text align center**. Markup:
  `<hN class="rls__heading meckco-heading-M meckco-highlight <color>
  meckco-heading-text-align--center">`.
  - Block: the card heading moved from the stream form to the block's
    "Title and heading" settings.
  - Field formatter: display style, highlight and alignment for every item,
    plus an optional title/level for items without their own heading. The
    item widget keeps its heading and level (now H1–H6).
- Without a highlight the card keeps its own accent bar; choosing a meck
  highlight replaces it.
- Card palette keys now use the meck values: `color-faded-purple`,
  `color-overlay-gray`, `primary-color-purple`, `secondary-color-logo-blue`,
  `primary-color-teal`, and `''` for none. Labels: "Purple" (was "Meck
  purple"), "Teal" (was "Meck teal"), "None (page colors)". 1.0.x keys still
  work. CSS modifier classes changed to match (`rls--style-<value>`).
- Update 10101: block heading → block heading settings with display style H4
  (unchanged look); a visible block label with no heading becomes the title
  (H2) and the label is hidden; block palettes renamed; formatter settings get
  display style H4. Covers the block layout, view displays and Layout Builder
  defaults/overrides. Item palettes in field data are mapped when rendered.
- New blocks and formatters default to "Same as heading level", so a new H2
  card heading is styled as H2 (1.0.x always used H4 styling).
- Minimal fallback CSS for the meck heading classes when the meck theme is not
  active.

## 1.0.1 (Oct. 22, 2026)

- Play now loads the Ravnur player with `autostart=1&mute=1` (was `mute=0`).
  Browsers block autoplay with sound in a cross-origin iframe, so visitors had
  to press Play and then the player's own play button. One click now plays,
  muted; visitors unmute with the player's volume control.
- Play button reads "Play live stream (starts muted)" (or "Play video (starts
  muted)"); its accessible name adds the player title and "Use the player's
  volume control to unmute."
- After Play a status message announces "<title> is playing without sound.
  Use the player's volume control to unmute."; Stop clears it.
- No configuration or schema changes: there was no mute setting; existing
  blocks and fields need no re-save.

## 1.0.0 (Oct. 22, 2026)

- Initial release: Layout Builder block, field type/widget/formatter, SDC
  card, click-to-load facade with Play/Stop, settings page.
