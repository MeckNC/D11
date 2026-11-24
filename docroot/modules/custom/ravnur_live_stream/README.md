# Ravnur Live Stream

Accessible Ravnur (MeckTV) live stream and video embeds for Drupal ^10.3 || ^11.
Editors paste a Ravnur embed link or the whole iframe code; the module stores
only the parsed parts (host, kind, id) and builds the player URL itself. The
pasted HTML is never output.

It provides:

- **Block** "Ravnur live stream" for Layout Builder (and block layout).
- **Field type** "Ravnur live stream" with its widget and formatter.
- **Single Directory Component** `ravnur_live_stream:live-stream-card` that
  renders the meck/USWDS-style card.
- **Settings page**: Configuration > Media > Ravnur Live Stream
  (`/admin/config/media/ravnur-live-stream`), including the live-status
  change log download and optional cron polling (off by default).

No media types, no CDN assets, no external libraries.

## Requirements

- Drupal core ^10.3 || ^11 (SDC is in core).
- Optional poster image: any media type listed in the settings (default `image`
  and `acquia_dam_image_asset`). When the contrib module
  media_library_form_element is installed the poster is picked in the Media
  Library dialog (including the Acquia DAM/Widen tab); otherwise it is an
  autocomplete on media name. With no image media types the styled placeholder
  is used.

## Content Security Policy

If the site sends a CSP, allow the Ravnur player in frames:

```
frame-src https://*.ravnur.com
```

(The Ravnur player itself then loads its own scripts, analytics and the Mux
video service inside its frame; those are governed by Ravnur's page, not ours.)

## Editor steps

1. In Layout Builder choose **Add block > Ravnur live stream** (or add the
   "Ravnur live stream" field to a content type).
2. Paste the embed link or iframe code from Ravnur, for example
   `https://mecklenburg-embed.ravnur.com/embed/live/ny1WRe` or the whole
   `<iframe ...>` from the Ravnur share dialog.
3. Enter a **Video title** (required; it becomes the iframe title and the Play
   button name, e.g. "MeckTV: County services, initiatives, and live Board of
   County Commissioners meetings").
4. Optional card heading: in the block, **Title and heading** (title,
   heading level, display style, highlight, centering); in a field, the item
   heading and level (H1–H6), with style/highlight in the field display
   settings. Then the card text: description, badge (LIVE or
   custom), schedule text, layout and background.
5. Optional poster image from the Media Library (alt text is not used; the
   poster is decorative because the Play button names the stream).
6. Buttons: "Watch Past BOCC Meetings" (default https://watch.mecknc.gov)
   and an optional Agenda link. The watch page link is only used by the
   no-JavaScript text link and print.
7. Accessibility: tick **Live captions are provided** only when real-time
   captions are on for live meetings (WCAG 1.2.4). A warning shows in the form
   and in the Layout Builder preview until it is ticked. Add a text-alternative
   link (agenda/minutes/transcript) when you have one.
8. Nothing to set for sound (1.4.1): the card never plays by itself, and
   Play always starts the player with sound. The old **Start playing
   automatically, muted** and **Try to start with sound** options are gone.

## Accepted input

- Hosts: only those in the allowed-hosts list (default
  `mecklenburg-embed.ravnur.com`); every entry must end in `.ravnur.com`.
- Paths: `/embed/live/<id>`, `/embed/live/event/<id>`, `/embed/media/<id>`.
- `https` only; no user:password, ports, fragments, scripts or other attributes.
- Query parameters in the pasted code are ignored; the card's own options
  build the query.

## Ravnur player parameters (verified Oct. 22, 2026 against the live player)

| Parameter | Used by the module | Notes |
|---|---|---|
| `autostart=1` | Added only after the visitor presses Play (or in autostart mode) | Only `1` is true |
| `mute=1` | Never (1.4.1) | Play starts the player with sound. 1.3.4 to 1.4.0 sent it on every Play (muted start) |
| `countdown=1` | Live and event embeds, option | Countdown before a scheduled event |
| `allowfullscreen=1` | Option, on by default | Needed for the player's full-screen button; the current homepage iframe omits it |
| `loop`, `start` (seconds) | Not used | VOD only |
| `hideplaylist`, `listposition` | Not used | Playlists |

Parameter names are case-insensitive. No effect was observed for `starttime`,
`t`, `time`, `end`, `endtime`, `captions`, `muted`, `fullscreen`, `eventId`.
When a live event is on air, the Ravnur page forces autostart and mute itself
(checked Nov. 16, 2026: its `play()` for an on-air event passes
`{ autoStart: true, muted: true }` over the URL parameters), so a live meeting
starts muted whatever the card sends; visitors unmute with the player's
volume button. Recordings (`/embed/media/…`), finished events and the 24/7
channel between meetings follow the URL and start with sound.
The player has no postMessage API, so Stop unloads the iframe.

The embed URL refuses to open as a top-level page ("Use Iframe for
embedding"), so the no-JavaScript "Watch on the Ravnur page" text link (plain
link, hidden once the script runs) uses the watch page URL from the settings (default
`https://mecklenburg.ravnur.com/live/meckcountylive`).

## How the card works for visitors

- A poster (or a branded placeholder) with a real `<button>` (the site's
  Primary button) showing "Play live stream"; its accessible name is "Play
  live stream: <title>". No third-party request is made before Play.
- Click to play with sound (1.4.1): nothing plays and no iframe exists until
  the visitor presses Play (click, Enter or Space). Play creates the iframe
  inside that press with `autostart=1` and no `mute` parameter (plus the
  `countdown` and `allowfullscreen` options) and
  `allow="autoplay; fullscreen; picture-in-picture"`, so the press lets the
  player start with sound. There is no muted start, no "(starts muted)" and
  no muted notice.
- Live meetings note (1.4.1): live channels and events (not videos) show
  "Live meetings may start muted. Use the player's volume button." under the
  player (and in the overlay window), in the card's text color with its
  accent bar; the Play button points to it with `aria-describedby`. Ravnur's
  own live page starts an on-air meeting muted (see above).
- iPhone and iPad (1.3.4): the stream always plays in place (the overlay
  setting is ignored there). Phones are limited by Ravnur's player, not the
  card: in its mobile mode (iPhone, iPad and Android user agents) it creates
  its `<video>` without `playsinline` (its `disableAutoFullScreenOnIOS`
  option is not set), and iPhone Safari may not start such a video by
  itself. On those devices the notice says "If the stream has not started,
  use the player's play button." Ravnur can fix it on their side (set
  `disableAutoFullScreenOnIOS`).
- Where the stream plays (1.3.3, Player options): **Play in place**
  (default) loads the player in the card; **Play in a large overlay window**
  opens a modal `<dialog>` like the YouTube gallery (up to 72rem wide, dark
  backdrop, title, Live/Recorded tag, Close button, the player, the live
  meetings note on live cards, "Ver en español" while Live and the CC badge). Play has
  `aria-haspopup="dialog"`, focus moves to Close, Tab stays inside, Escape,
  Close or a backdrop click close it, unload the player and return focus to
  Play. Browsers without `<dialog>`, and iPhone/iPad (1.3.4), play in place.
- Focus moves into the player on Play; a "Stop" button (× icon, accessible
  name "Stop live stream: <title>") appears in the player's top-right corner,
  next in the tab order after the player, and returns focus to Play (1.3.2;
  before that it sat below the player).
- WCAG: 1.4.2 Audio Control is met (no audio starts on its own: sound only
  follows the visitor's Play, and Stop unloads the player); 2.2.2 is met
  because nothing moves until the visitor presses Play (1.4.1 removed the
  optional muted autostart).
- A "Skip past live stream player" link and an end marker let keyboard users
  bypass the third-party player.
- Without JavaScript a "Watch on the Ravnur page" link is shown.
- 16:9 frame, container queries (works in 1/2/3-column sections), 320 px
  reflow, reduced motion, forced colors, and print (prints the watch link).

## Click to play with sound (1.4.1)

Install: replace the module folder, then `drush updb -y` and `drush cr`.
`ravnur_live_stream_post_update_click_play_with_sound` removes
`autostart_muted` and `try_sound` from every saved card (block layout,
Layout Builder defaults and overrides, Ravnur live stream field default
values); nothing else changes, and a second run changes nothing. Field items
on content keep the two keys until they are next saved; they are ignored.
Cards that had both off keep their HTML ID; a card that had one on gets a
new ID once (the ID is only used inside the card).

- Never autoplays: the "Start playing automatically, muted" option is gone.
- Never `mute=1`: Play starts the player with sound (`autostart=1`).
- "(starts muted)", "Use the player's volume control to unmute." and
  "Playing muted, use the player's volume to unmute" are gone.
- Live channels and events: "Live meetings may start muted. Use the
  player's volume button." (Ravnur's live page mutes an on-air meeting).
- Captions (Ravnur's own captions, the CC badge), the player's controls,
  keyboard Play, Stop, the overlay window and focus rings are unchanged.

## Title and heading (meck theme)

The heading settings match the meck theme's subheading and image-text
components:

| Setting | Values |
| --- | --- |
| Title | Optional; empty renders no heading |
| Heading level | H1–H6 (default H2). Pick the level that fits the page outline, not the size. |
| Display heading style | Same as heading level (default), H1–H6 |
| Highlight | None, Teal, Poppy red, Poppy red adjusted, Purple, Black, Adjusted cool gray, White, Cool gray, Gold, Blue, Green, Logo blue |
| Text align center | Checkbox |

Markup (same as the meck theme):
`<hN class="meckco-heading-M meckco-highlight <highlight> meckco-heading-text-align--center">`.
With the meck theme active the theme styles it; with any other theme the
module attaches a small fallback stylesheet (`ravnur_live_stream/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

On the card, choosing a highlight replaces the card's own accent bar.

### Empty heading: the block Title is used (1.1.1)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Buttons (meck theme, 1.2.0)

The text buttons use the meck theme's button classes, so they look like the
site's other buttons and change with the theme:

| Button style | Classes |
|---|---|
| Primary (filled) | `usa-button usa-button--secondary` |
| Secondary (outline) | `usa-button usa-button--outline` |
| Primary on dark background (white) | `usa-button usa-button--secondary_dark_bg` |

Each button (or group of buttons) has a **style** and a **color** setting.
**Theme color (no override)** is the default and adds no CSS. A county color
adds `__button--custom` and `__button--<color>` classes plus custom
properties (`--rls-btn-bg`, `-fg`, `-border`, `-hover-bg`, `-hover-fg`,
`-hover-border`) worked out in PHP (`src/ButtonStyles.php`):

- Text is white or dark (#1b1b1b), whichever reaches 4.5:1 on the button
  color (white is tried first). Poppy red #ef3e3d is not offered: neither
  white (3.87:1) nor dark text (4.45:1) reaches 4.5:1. Use "Poppy red
  (adjusted)".
- Outline text uses the color only where it reaches 4.5:1 on the background
  behind the button; otherwise the text (and, under 3:1, the border) is
  white or dark. The theme's own red outline gets the same check on light
  gray and dark backgrounds.
- Hover matches the theme: Primary turns white with colored text, outline
  and "on dark background" fill with the color.

Without the meck theme (or USWDS) CSS the buttons have no button styling.

Settings: **Main button style/color** and **Agenda button style/color** in the block form, the field widget and
Layout Builder. Defaults: main button Primary, Agenda Secondary (the
new-window button and its style settings were removed in 1.3.1). Saved
blocks get these defaults from update 10102; field items get them when
rendered.

The **Play** button on the video (and the no-JavaScript watch link) is
always the Primary button (`usa-button usa-button--secondary`), because it
sits on the dark video frame; **Play button color** picks the theme color
(default) or a county color with the same rules (update 10103 adds the
setting to saved blocks). Its focus ring is the theme's 0.25rem #2491ff
outline with a white and dark halo. The Stop control on the player keeps
its own dark overlay style.

Other themes (for example Olivero) do not style these classes, so the
module attaches `ravnur_live_stream/button_fallback` only when the active theme is
not meck or based on it. It copies the meck look; custom colors still win.

## Palettes

Palette keys are the meck background/color values: `''` "None (page colors)",
`color-faded-purple` "Faded purple", `color-overlay-gray` "Overlay gray",
`primary-color-purple` "Purple", `secondary-color-logo-blue` "Logo blue",
`primary-color-teal` "Teal". Keys saved by 1.0.x (`none`, `meck_*`) still
work.

`StreamStyles` lists each palette's meck utility class and the fallback colors
the card uses; the settings page shows the computed contrast ratios. Confirm
the fallbacks against the meck theme tokens.

### Card color pickers (1.3.12)

With MeckNC Colors on, the block form shows three swatch pickers instead of
the Background list, each opened on the color the card shows today:

| Picker | Choices | Saved as | Check |
|---|---|---|---|
| Background | None, Faded purple, Overlay gray, Purple, Logo blue, Teal | `style`: the theme name above (unchanged) | each palette passes its own checks |
| Text color | Card style colors, White, Black, Purple, Logo blue | `text_color`: palette ref, `''` for the card style colors | 4.5:1 on the background (text, heading and links) |
| Accent bar color | the shared accent colors plus White | `accent_color`: palette ref, `''` for the card style accent | 3:1 on the background |

Light cards mix three text colors (#1b1b1b text, purple heading, #1a4480
links), so their Text color opens on "Card style colors"; dark cards open on
White. A color that matches the card style is saved as `''`, so only a real
change prints `--rls-text`, `--rls-heading`, `--rls-link` or `--rls-accent`
on the card (as `var(--meck-county-2020-*, #hex)`). Changing the background
while the other two pickers are left as shown makes them follow the new
background. `ravnur_live_stream_post_update_card_color_pickers` maps every
saved block (style saved as its theme name, both new keys `''`): same look.

## Development

- phpcs (Drupal, DrupalPractice) and phpstan level 6 clean.
- Tested on Drupal 10.6 and 11.4 with Playwright and axe-core.

## Corner style (1.2.4)

**Card text and layout > Corner style**: Rounded (default, 12px corners on
the video player, poster and loaded player) or Square. Cards saved before
1.2.4 render rounded. Stored as `corners` (`rounded` or `square`) in the
block's `stream` settings or the field item's options.

## 1.3.7 changes (Nov. 5, 2026)

Run `drush updb -y && drush cr` (update hook `10137` adds the new settings).
- **Live-status change log.** Flips between Recorded and Live (and a one-time
  baseline per channel) are written to the Drupal log channel
  `ravnur_live_stream` and to
  `private://ravnur_live_stream/status-changes.log` (or `public://…` when
  private files are not set). Ordinary polls are not logged. Lines use
  America/New_York timestamps and name the source
  (`channel list activeEventId`). The file rotates to `.1` at about 1 MB.
- **Admin:** Configuration → Media → Ravnur Live Stream
  (`/admin/config/media/ravnur-live-stream`) → *Download status change log*
  and *Clear log* (needs *Administer site configuration*). Clear also resets
  remembered baselines.
- **Optional cron poll** (off by default): *Also poll live status on cron*
  checks the site status channel (default `WRkqyx`) plus an optional second
  channel (e.g. `ny1WRe`) so the log updates without page views. The same
  60-second cache applies. Leave off unless you need that.
- The public status route and card behavior are unchanged. The Drupal server
  still only checks Ravnur when a page with automatic status is visited, or
  when cron polling is on.

### Live-status change log (how it works)

1. A card with **Show "Live" or "Recorded" automatically** asks
   `/ravnur-live-stream/status/{channel}` (or cron calls the same resolver).
2. The server reads
   `https://mecklenburg.ravnur.com/api/v1.0/live/channel` at most once a
   minute and treats a channel as Live while `activeEventId` is set.
3. `StatusChangeLogger` compares that answer to the last stored value for
   the channel. Same value → nothing. First value → one `baseline …` line.
   Different value → one `Recorded → Live` (or reverse) line in watchdog and
   the text file.

## 1.3.6 changes (Nov. 1, 2026)

Run `drush cr` only (no update hook, `drush updb` reports nothing).
- Fixes 500 errors on Drupal 11: the live stream card component no longer
  sets `version` under `libraryOverrides`, which the SDC schema does not
  allow. Nothing else changed; the card looks and plays as in 1.3.5.
- The card's CSS and JS now use Drupal's cache-busting query string, which
  `drush cr` refreshes, so run it after every update.

## 1.3.4 changes (Oct. 26, 2026)

Run `drush cr` only (no update hook, `drush updb` reports nothing). Saved
cards get the new option off, so Play starts muted in one click again.
- Play loads `autostart=1&mute=1` again; button "Play live stream (starts
  muted)", notice "Playing muted, use the player's volume to unmute".
- New Player option "Try to start with sound (may need a second click in
  some browsers)", off by default (stored as `try_sound`).
- iPhone/iPad play in place, never in the overlay window.
- iframe `allow` back to 1.3.2's `autoplay; fullscreen; picture-in-picture`.

## 1.3.3 changes (Oct. 26, 2026)

Run `drush cr` only (no update hook, `drush updb` reports nothing). Blocks
and field items saved earlier keep working; their old Spanish embed, pop-out
and theater values are ignored and dropped the next time the card is saved.
- **Buttons when Live:** Meeting agendas, **Ver en español**, Watch past
  BOCC meetings. "Ver en español" (`lang="es"`, opens the Spanish live stream
  page in a new window, new-window icon, screen-reader text "(opens in a new
  window)") links to the *Spanish live stream page* setting, e.g.
  `https://mecklenburg.ravnur.com/live/bocc-espanol`. **When Recorded:** only
  Watch past BOCC meetings. Without automatic status (or without
  JavaScript) every button with a link is shown.
- **Live / Recorded tags follow a status channel.** New site setting
  *Channel to watch for Live* (default `WRkqyx`, the BOCC channel) and an
  optional per-card override. The card is Live when that channel has an
  `activeEventId`, Recorded when it has none or is missing from a readable
  channel list; the tag is hidden only when the list cannot be read. So a
  card embedding the 24/7 MeckTV channel (`ny1WRe`) shows Live during Board
  meetings. The status request is same-origin with
  `credentials: 'same-origin'`.
- **No English | Español switch:** the embedded player is always English.
  Removed the Spanish embed/title settings, Pop out player and Theater mode
  (settings and code).
- **Play with sound** (see "How the card works"): `mute=1` only on
  iOS/iPadOS or when the browser's autoplay policy is not `allowed`.
- **Where the stream plays:** in place (default) or a large overlay window,
  with a configurable Close button style.
- Kept: agenda only when Live, CC badge, rounded corners, Stop inside the
  player, focus handling.

### Where the settings are (1.3.3, Layout Builder block form)

- Buttons > Agenda button text / Agenda link; Buttons > **Spanish live
  stream page (opens in new window, shown only when Live)**.
- Automatic live status > Show "Live" or "Recorded" automatically, and
  **Channel to watch for Live** (empty = site setting). Site-wide: Configuration
  > Media > Ravnur Live Stream (/admin/config/media/ravnur-live-stream) >
  *Live status: channel to watch for Live*.
- Player options > **Where the stream plays** (Play in place / Play in a
  large overlay window) and *Overlay Close button* style and color.
- Accessibility > Live captions are provided; Show a "CC Captions
  available" badge.

## 1.3.2 changes (Oct. 26, 2026)

Run `drush cr` (no update hook).
- Stop moved into the player (top-right overlay, 44px, keyboard reachable,
  theater and pop-out included).
- With automatic Live/Recorded status on, the agenda button sits before
  "Watch past BOCC meetings" and only shows while Live; it appears and
  disappears on the 60-second check with one polite announcement. Without
  automatic status it is always shown when a link is set.
- The manual Badge is hidden while automatic status is on.
- "Live captions are provided" is ticked by default on new blocks; the CC
  badge still depends on it.

### Where the settings are (Layout Builder block form)

- Automatic status: Automatic live status (prototype) > Show "Live" or
  "Recorded" automatically. Site-wide channel list: Configuration > Media >
  Ravnur Live Stream (/admin/config/media/ravnur-live-stream).
- Captions: Accessibility > Live captions are provided, and Accessibility >
  Show a "CC Captions available" badge on the poster.
- Spanish (removed in 1.3.3, see above).
- Agenda: Buttons > Agenda button text and Agenda link.
- Pop-out and theater: Player options (removed in 1.3.3).

## 1.3.1 changes (Oct. 26, 2026)

- The automatic status reads "Live" or "Recorded" (MeckTV plays recorded
  programming whenever no meeting is live). "Recorded" has a hollow dot and
  "Live" a solid one; the word is always shown, so color is not the only cue.
- The "Open player in new window" button was removed from every card,
  including cards saved with it on (the stored setting is ignored, so no
  update hook). Use **Pop out player** instead. Without JavaScript the player
  cannot load, so a plain "Watch on the Ravnur page" text link (not a button)
  is shown below the player in that case only.
- The static always-on badge option was removed. Cards that used it now show
  no badge. Run `drush cr` only (no update hook).

## 1.3.0 features (Oct. 26, 2026)

Every feature is a per-block (or per-field-item) setting. Blocks and field
items saved before 1.3.0 have no values for them and render exactly as in
1.2.4, except that the "CC Captions available" badge is on by default. No
new entity or media types and no update hook: run `drush cr` only.

Settings form order (matches Responsive YouTube): Live stream link, **Video
title**, Card text and layout, Poster, Buttons, Accessibility, Spanish
stream, Automatic live status, **Player options**.

Rows marked *removed in 1.3.3* describe settings that no longer exist.

| Setting (group) | Stored as | Default | What it does |
|---|---|---|---|
| Agenda button text / Agenda link (Buttons) | `agenda_label`, `agenda_url` | empty (hidden) | Outline button after the main button. Accepts `/internal/path`, `node/123` (or autocomplete) and `https://` links; `javascript:`, `data:` and other schemes are rejected. Placeholder suggests the BOCC Legistar calendar `https://mecklenburg.legistar.com/Calendar.aspx`. |
| Show a "CC Captions available" badge (Accessibility) | `cc_badge` | on | Real-text badge on the poster/placeholder ("CC" is `aria-hidden`, the text "Captions available" is read). |
| *Removed in 1.3.3* Spanish embed link, Spanish video title, Spanish watch page (Spanish stream) | `es_url`, `es_title`, `es_player_page_url` | empty (hidden) | English / Español switch (`aria-pressed`, the Español button has `lang="es"`). Before Play it chooses which stream Play loads; after Play it swaps the same iframe's `src` (one load) and its `title`, and the no-JavaScript Spanish link stays available. A polite announcement confirms the change. Hidden when no Spanish link is set. |
| Show "Live" or "Recorded" automatically (Automatic live status, prototype) | `live_status` | off | Live channels only. The browser asks `/ravnur-live-stream/status/{channel}`, which reads the Ravnur portal channel list (Configuration > Media > Ravnur Live Stream > *Live status: Ravnur channel list*, default `https://mecklenburg.ravnur.com/api/v1.0/live/channel`, https `*.ravnur.com` only) and caches it 60 seconds. A channel is live when its `activeEventId` is set. The API is undocumented; on any error the badge stays as the editor set it. |
| *Removed in 1.3.3* Add a "Pop out player" button (Player options) | `popout` | off | Floats the frame (`position: fixed`, lower right, up to 384px wide; 256px on a 390px phone). The iframe is not moved in the DOM, so the stream does not reload. A "Return" button and Escape put it back and return focus to "Pop out player". No animation when reduced motion is requested. |
| *Removed in 1.3.3* Add a "Theater mode" button (Player options) | `theater` | off | Side-by-side layouts only: widens the video to the card width with the text below. `aria-pressed`; press again or Escape to exit. Pop-out and theater are mutually exclusive. |
| Full screen, countdown, skip link, autostart (Player options) | as before | as before | Moved from their own groups into Player options; values unchanged. |

### Behaves like the YouTube videos (1.3.0)

Where the two overlap, the card follows Responsive YouTube (1.1.3) and the
Responsive YouTube Gallery (1.3.0): click-to-load facade on a decorative
poster (`alt=""`), the whole poster is the Play button and hovering anywhere
on it gives Play its hover look, a no-JS "Watch on" link, the iframe is
created on click and focused, a visible "Playing muted, use the player's
volume to unmute" notice (`role="status"`) below the player, Play and Stop
in the site's Primary button look (`usa-button usa-button--secondary`),
focus rings of 4px #2491ff 3px away on Play and the loaded player and 3px
#2491ff 2px away on links and buttons (#1a4480 kept on the faded purple and
gray backgrounds, where #2491ff is under 3:1), the skip link and end marker,
the heading group with "No heading", an Accessibility group, and a Player
options group. See the CHANGELOG for what is deliberately different.

### Research

- Agendas: https://mecklenburg.legistar.com/Calendar.aspx
- MeckTV: https://www.mecknc.gov/MeckTV and https://blog.mecknc.gov/watch-a-meeting/
- Channel list (live status): https://mecklenburg.ravnur.com/api/v1.0/live/channel
- Ravnur: https://docs.ravnur.com/hc/en-us/articles/21781280996498-Embedding-a-channel-and-a-live-event
  and https://docs.ravnur.com/hc/en-us/articles/14375844617106-What-player-parameters-can-I-manage
  (the player has no language parameter, so Spanish is a separate stream).
- The county's Spanish channel `OKa74n` ("bocc-espanol") currently has
  embedding turned off in Ravnur (`allowEmbedding: false`): embedded, it
  shows "This content is restricted" until a Ravnur admin allows embedding.

## Theme-independent colors and type (1.4.0)

<!-- theme-independent 1.4.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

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

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
