# Changelog

## 1.7.3 – Dec. 16, 2026

- Drupal Canvas can offer this block (its settings are fully described). No change to pages.

## 1.7.2 – Dec. 10, 2026

- Editoria11y: video thumbnails are decorative (`role="presentation"`); the link or button names the video.

## 1.7.1 – Nov. 30, 2026

- Thumbnails fill their 16:9 box again, without YouTube's black bar along
  the top. The theme's `.layout-content img { height: auto; }` was beating
  the gallery's `height: 100%`, so the 4:3 thumbnail kept its own height.
- Tests: version check reads 1.7.1.

## 1.7.0 – Nov. 26, 2026

- The YouTube Data API key is now entered on **Configuration > Meck Components > Keys and settings** (`/admin/config/meck-components/keys`, group "YouTube gallery"), with the other component keys. New dependency: meck_keys 1.1.0.
- Update 10106 moves a key saved on the YouTube gallery settings page to Keys and settings and removes the old copy. It is never printed or logged.
- The YouTube gallery settings page (Configuration > Media > YouTube gallery) shows where the key comes from and its last four characters, and keeps **Test key**. It links to Keys and settings.
- Saving Keys and settings clears the gallery cache, so lengths and CC badges show right away.
- settings.php (`$settings['youtube_gallery_api_key']`, `$config[...]['api_key']` or `$settings['meck_keys']['responsive_youtube_gallery.api_key']`) and the Key module still take priority.

## 1.6.3 – Nov. 15, 2026

Muted gray (Mike approved; brief drewb-muted-gray-29-modules, Jarvis 9:17 PM ET).

- Muted text uses MeckNC Colors County 2020 Dark Grey #5d594d instead of the off-palette
  #565c65 (root `--meck-block-muted` reset and `var(--meck-block-muted, …)` fallbacks).
  7.0:1 on white (was 6.7:1); #5d594d is darker, so every light background gains contrast.
  Muted text on the 7 mid-tone tints keeps #3d4551 from meck_component_base.
- Unchanged on purpose: the gray accent option's link hover color (`--ryg-accent-hover`) and the disabled button's 2px inset ring stay #565c65 (not muted text).
- No update hook, no config change. Install: replace the module folder, then `drush cr`.

## 1.6.2 – Nov. 15, 2026

Hardcoded gray text now uses --meck-block-muted.

- Tints follow-up 2 (Checker, 2:35 PM ET): disabled control text that was a literal #565c65 now uses
  var(--meck-block-muted, #565c65) (or the component muted variable that
  already points at it), so it reaches 4.5:1 on the 7 mid-tone tint
  backgrounds. Borders and backgrounds are unchanged.
- Install: replace the module folder, then `drush updb -y` and `drush cr`.
  No update hook, no config change; saved blocks render as before.

## 1.6.1 – Nov. 15, 2026

Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## 1.6.0 – Nov. 15, 2026

Theme-independent colors and type.

- The "Link and accent color" picker keeps its three theme names and adds
  every visible palette color (County 2020, County 2027, Park and Rec) that
  reaches 4.5:1 on white; a palette pick is saved as its ref and printed
  only as an inline --meck-block-accent (class ryg--theme-block; hover is
  the same color darkened).
- Saved purple/teal/black (and the 1.0.x purple/teal/neutral) render exactly
  as before.
- The root .ryg resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Video titles use --meck-type-paragraph-size and the small labels
  --meck-type-small-size (fallbacks unchanged).
- Requires `meck_component_base (>=1.5.0)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## 1.5.8 – Nov. 14, 2026

- **Theme** (3 colors) and **Button color** use the MeckNC Colors swatch
  picker; a picked ref is saved as the same key. Saved values stay theme
  class names, so the markup is unchanged.
- County 2020 colors in the CSS are written as `var(--meck-county-2020-*,
  #hex)`, so a color changed on the MeckNC Colors page reaches this
  component; the fallback hex keeps today's look when the token CSS is
  missing.
- Update `responsive_youtube_gallery_update_10105` turns on MeckNC Colors.
  Requires `meck_component_base (>=1.4.2)` and `meck_colors (>=1.0.2)`.

## 1.5.7 – Nov. 13, 2026

- **Playback never depends on the API key.** `YouTubeData::videos()` and
  `playlist()` now catch every failure (missing, bad or restricted key,
  quota, network, an unexpected answer, a cache error) and fall back silently
  to the no-key behavior: videos show and play without length, the automatic
  CC badge or tags; a playlist gallery shows its "Watch the playlist on
  YouTube" link. Failures are logged without the exception message (it can
  contain the request URL and key) and pages keep them for 15 minutes only.
- Details read from YouTube or the cache are checked before use (`details()`,
  `applyYouTubeDetails()`), so an odd answer can no longer cause warnings or
  type errors.
- The API key feature is unchanged: same settings page, same sources
  (settings.php, Key module, site setting), nothing set, changed or removed.
- No form, stored data or config changes. Still depends on
  `meck_component_base` and uses its heading library.

## 1.5.6 – Nov. 13, 2026

- **Watch how to update this component.** The Layout Builder configure form
  now calls `HowtoVideo::addToForm()`, so a **Watch how to update this
  component** button sits at the top of the form (above Title). It opens the
  shared accessible player from `meck_component_base` (captions on by
  default, transcript, Close and Esc). The button is a plain
  `type="button"`: it never submits, rebuilds or autosaves the form and
  stores no config.
- Ships the how-to video in this module: `howto/responsive_youtube_gallery.mp4` (1:50),
  `howto/responsive_youtube_gallery.vtt` captions and `howto/responsive_youtube_gallery.txt` transcript.
- No stored data or config changes; no update hook. Still depends on
  `meck_component_base` (heading library rules unchanged).

## 1.5.5 – Nov. 13, 2026

- **Readable notices in the Layout Builder tray.** The amber and green notes
  in the block form ("Captions to check", the API key note with the
  "YouTube gallery settings (opens in a new tab)" link, "From YouTube", the
  playlist notes) had a dark background with white text in the tray. Where
  the tray sets its own text color on form wrappers (as on the MikeT IDE),
  the white text lost and the notes showed dark text on a dark box (about
  1.1:1). In the tray they now use the same light colors as elsewhere, set
  on the note and everything in it so no tray style can override them:
  text 15.7:1 to 16.3:1, links 9.2:1 to 9.7:1, and a 3px focus ring with a
  white halo on the link. A light-blue "muted" text color that would also
  have been unreadable in a light tray now follows the tray's text color.
- **No empty "Captions to check" note on a new block.** A new gallery (one
  empty video row) showed "Not yet marked as having accurate captions: ."
  Only videos with a link are listed now; one with a link but no title yet
  is listed as "Video 1" and so on.
- **The key note says when YouTube refuses the key.** With a saved key that
  YouTube rejects (or can't be reached with), the form said "Uses the site's
  YouTube API key (saved)" in green while lengths and automatic CC badges
  were missing. It now shows an amber note with YouTube's reason (never the
  key), what visitors see meanwhile, and that it is checked again within 15
  minutes. The last failure is kept in the cache for 15 minutes (cleared by
  the next request that works or when the key changes). No stored settings
  change; no update hook.

## 1.5.4 – Nov. 13, 2026

- Button style and Button color are set once for the block (the standard pair). The color applies to carousel, Stop, dialog, Play buttons and slide numbers. The style applies to carousel Previous/Next and Stop; dialog player buttons stay “Primary on dark background” so they stay readable on the dark window.
- A saved gallery whose carousel and Stop styles already differed gets the majority style (first-wins on a tie). The common default (carousel Secondary, Stop Primary) therefore becomes Secondary for both.
- Update hook `responsive_youtube_gallery_post_update_button_pair` writes the pair on saved blocks and the link formatter. `VideoGalleryBuilder::migrateButtons()` also runs when the form or the page is built, so galleries look the same before the update.
- The “Required.” notes in help text are unchanged: the Optimizer recommended fix for this component asked for Move buttons, staff-only CSS classes, the standard button pair, and a new-tab settings link, not required markers.


## 1.5.3 – Nov. 13, 2026

- Button colors use the shared `meck_component_base` ButtonStyles class. Plain Poppy red is not offered; a saved `primary-color-poppy-red` value becomes Poppy red (adjusted). The form and the page already map it, so galleries look the same before the update.
- Update hook `responsive_youtube_gallery_post_update_button_color` writes that mapping on saved blocks and the link formatter.
- Videos are reordered with Move up and Move down (with an announcement and focus on the moved row). The Position weight field is only shown when JavaScript is off.


## 1.5.2 – Nov. 12, 2026

- Headings use the shared heading API in `meck_component_base` 1.2.0: the shared `HeadingSettingsTrait` and `Heading` class replace this module's copy of `HeadingSettingsTrait`, its `heading` component and its `heading_fallback` library and `css/heading-fallback.css` (the shared zero-specificity `meck_component_base/heading` library is attached instead).
- Settings use the six shared keys (`heading`, `heading_level`, `heading_display`, `heading_highlight`, `heading_center`, `heading_none`) instead of the nested `heading` mapping (in the YouTube gallery link formatter they sit under `heading_settings`, because that formatter already has its own `heading_level` for video titles).
- The block form shows the shared "Title and intro" group: Title (optional), Heading level H1–H6, Display heading style (now also "Hidden (screen readers only)"), Highlight, Text align center and No heading, with the shared help text.
- "No heading" now always means no heading. An empty Title now uses the Admin label, as in every other component.
- Update hooks `responsive_youtube_gallery_update_10104`, `responsive_youtube_gallery_post_update_shared_heading_api`: install `meck_component_base` and move saved settings onto the shared keys, so existing pages keep the same heading text, level and classes.
- Depends on `meck_component_base:meck_component_base (>=1.3.0)`.
- Block Title is relabelled "Admin label (editors only)"; the core "Display title" checkbox is hidden.
- "Extra CSS classes" is shown only to site staff (people who can administer site configuration). A saved value is kept.
- The "YouTube gallery settings" link opens in a new tab and says so, so unsaved Layout Builder work is not lost.

## 1.5.1 (Oct. 29, 2026)

- Dates now follow AP Style, the county standard for all public dates:
  Jan., Feb., Aug., Sept., Oct., Nov. and Dec. are abbreviated with a day;
  March, April, May, June and July are always spelled out; no ordinals;
  weekdays spelled out; the year is always shown (public record).
- Times follow AP Style: "9 a.m.", "4:30 p.m.", "noon", "midnight", and
  ranges as "9 a.m. to 5 p.m.".
  Applies to the "Last refreshed" notes in the block and settings form,
  e.g. "4:30 p.m. Oct. 29, 2026 EDT".
- New `src/ApDate.php` helper (copied into this module, no dependency on any
  other module). `<time datetime>` attributes stay machine-readable ISO.
- No update hook and no stored data changes.

## 1.5.0 (Oct. 27, 2026)

### Added

- **YouTube tags** under each video (`snippet.tags` from `videos.list`,
  already requested with `part=contentDetails,snippet`, so no extra quota).
  New gallery settings (block and field formatter): **Show YouTube tags
  under the videos** (off by default, so saved galleries look the same) and
  **Most tags per video** (3–20, default 6; the first tags in YouTube's
  order). Needs the API key; videos without tags show nothing.
- Markup: a visible "Tags" label (with the video title for screen readers)
  and a `<ul role="list">` of plain-text items, not links, so nothing new
  to tab through. Small rounded pills (12px, or square with Square corners),
  #1b1b1b on #f1f1f1; a small decorative #ef3e3d dot, never behind text.
  Forced colors use system colors.
- `YouTubeData::tags()` cleans tags (plain text, no blanks or repeats, at
  most 30 kept, 60 characters each). Video details cached by 1.4.0 (without
  tags) are fetched again once.
- Settings **Show the length of each video** and **Show a CC label on
  videos with captions** (block and field formatter). The length label
  (12:34 or 1:02:03, from `contentDetails.duration`) and the "CC" text label
  (from `contentDetails.caption` or the per-video CC setting) have shown since
  1.4.0; these settings only let editors turn them off. Both are **on** by
  default, so saved galleries look the same. Turning one off also drops its
  words from the Play button's accessible name ("length 12 minutes 34
  seconds", "captions available").
- Unit tests for `tags()`.

### Unchanged

- No update hook: galleries saved before 1.5.0 get the defaults (tags off,
  6, length and CC labels on) when they are displayed. No new permissions, config objects or
  libraries; the key storage is unchanged.

## 1.4.0 (Oct. 27, 2026)

### Added

- **Rounded corners**: 12px on thumbnails, the focus ring and the overlay
  player frame. Setting **Corner style**: Rounded (default) or Square.
- **CC badge from YouTube** (`contentDetails.caption`) when an API key is
  set. Each video has **CC badge**: Automatic, Always show or Never show.
  The "accurate captions" box stays and is used when YouTube can't be asked.
- **Video length** on thumbnails (h:mm:ss). The Play button's accessible
  name adds the length and "captions available".
- **Overlay player**: "Video 2 of 8" counter with chips, Previous/Next with
  the next title ("Next video: …"), Left/Right arrow keys (not while focus
  is in the YouTube player) with wraparound, a polite live region, and a
  keyboard tip on desktop only.
- **Video source**: "Pick videos one by one" or "YouTube playlist" (link or
  ID, most videos to show 1–50, refresh every hour/6 hours/day/week, **Check
  playlist now**, per-video CC override and transcript link).
- **Settings page** at `/admin/config/media/youtube-gallery`: masked key,
  Show key, Test key, "Saved key ends in", help steps, "What needs the
  key", cache lifetime. A settings.php key (`$settings['youtube_gallery_api_key']`
  or `$config['responsive_youtube_gallery.settings']['api_key']`) locks the
  field. Optional Key module support.
- `YouTubeData` service: server-side, cached, batched (50 IDs per call)
  YouTube Data API v3 requests; the key never reaches the browser. Errors
  keep the last good data, log a warning without the key and retry in 15
  minutes. hook_cron refreshes due playlists.
- Update 10103: saved galleries get rounded corners, CC "Automatic" and the
  "Pick videos one by one" source; default settings (6-hour cache, no key).
- Unit tests (`tests/src/Unit/YouTubeDataTest.php`) for duration parsing,
  h:mm:ss, the caption flag, CC overrides and playlist IDs.

### Unchanged

- With no key, galleries behave as in 1.3.0; playlist blocks show "Watch
  the playlist on YouTube" (and an editors-only note).
- Drupal ^10.3 || ^11, the "Mecklenburg Components" category, heading and
  button settings, no #ef3e3d, plain-text paste, no new entity or media
  types.

## 1.3.0 (Oct. 23, 2026)

### Changed

- The thumbnail **Play** / **Watch on YouTube** pills use the site Primary
  button look (`usa-button usa-button--secondary`: #d93838 with white text,
  4.59:1, rounded 0.5rem, uppercase) instead of the purple/teal accent.
  Hovering or focusing the thumbnail gives the theme's Primary hover
  (white, red text and border). A white ring keeps the pill visible on any
  thumbnail. Accessible names are unchanged ("Play video: <title>").
- Carousel slide numbers (current one filled) and the featured "Now
  showing" badge and current-video border use the same red (or the chosen
  color). Slide numbers underline on hover.
- The **Play button, link and slide number color** setting is now **Link
  and accent color** (title links and the description border only).
- Forced colors: the pills drop their ring and use system button colors.

### Added

- Setting **Play buttons and slide numbers: button color**
  (`button_color_play`, default theme red) with the same county colors as
  the other button settings; text is white or dark, at least 4.5:1. No
  update hook: saved galleries get the default (theme red).
- `button_fallback` library: uppercase bold pill text in non-meck themes.
- `tools/play.mjs`: pill, dot and badge contrast, hover, focus, names and
  axe with and without the meck CSS, desktop and mobile screenshots.

## 1.2.0 (Oct. 23, 2026)

### Changed

- The text buttons (Stop, carousel Previous/Next, dialog Close/Previous/
  Next) use the meck theme's button classes (`usa-button
  usa-button--secondary` for Primary, `usa-button usa-button--outline` for
  Secondary, `usa-button--secondary_dark_bg` in the dark player) instead of
  the module's own accent buttons. The `.ryg__btn` color CSS is removed;
  the class stays for layout. The disabled (aria-disabled) carousel button
  keeps its gray style.
- The "Button color" setting is now **Play button, link and slide number
  color**; it still colors the play overlay, slide dots and picker.
- The block is listed under **Mecklenburg Components** in Layout Builder's
  "Add block" list and the block library.

### Added

- Button **style** and **color** settings for the carousel buttons, the Stop
  button and the dialog player buttons (block and formatter). Text color is
  picked for at least 4.5:1 against the button and its background; poppy
  red #ef3e3d is not offered. See README "Buttons".
- Update 10102: saved galleries (block layout, view displays, Layout
  Builder defaults and overrides) get the button settings; teal and black
  galleries keep that color on their buttons.
- `responsive_youtube_gallery/button_fallback` library (`css/button-fallback.css`): when the
  active theme is not meck (or a meck sub-theme), the button classes get
  the meck look (red filled, red outline, white) so the buttons stay
  readable (4.5:1) in other themes. The render cache varies by theme.

## 1.1.0 (Oct. 23, 2026)

### Added

- Heading settings, matching the meck theme (subheading / image-text): a
  **Title and heading** group in the block form and the formatter settings
  with **Title** (optional; empty renders no heading), **Heading level**
  (H1–H6, default H2), **Display heading style** ("Same as heading level" or
  H1–H6), **Highlight** (None or the meck colors) and **Text align center**.
  Markup: `<hN class="meckco-heading-M meckco-highlight <color>
  meckco-heading-text-align--center">` above the gallery. The title also
  names the gallery region for screen readers.
- When a title is set, video titles are one level below it (capped at H6)
  instead of the "Video titles are" choice; "Plain text" is kept. Without a
  title, "Video titles are" works as before.
- Minimal fallback CSS for the meck heading classes when the meck theme is not
  the active theme.

### Changed

- Button colour values are now meck colour values: `primary-color-purple`
  "Purple" (was `purple` "Mecklenburg purple"), `primary-color-teal` "Teal"
  (was `teal` "Mecklenburg teal"), `text-color-black` "Black" (was `neutral`
  "Neutral dark gray"). Colours and contrast are unchanged; the old values
  and CSS classes keep working.
- Update 10101 maps saved button colours to the new values and adds the
  heading settings (empty title) to blocks and formatters. A block whose core
  title was displayed gets that text as an H2 heading and the core title is
  hidden, so the page looks the same. Covers the block layout, view displays
  and Layout Builder defaults and overrides.

### Fixed

- One-click play: pressing a video's Play button now starts the video in the
  dialog (and in place) without a second click in the YouTube player, also in
  browsers that only allow autoplay inside a frame after a gesture in that
  frame (Safari, stricter Chrome/Firefox settings). The player frame is
  created inside the click (dialog opened first), uses
  `youtube-nocookie.com/embed/…?autoplay=1&playsinline=1&enablejsapi=1&origin=…`
  and `allow="autoplay; encrypted-media; picture-in-picture; fullscreen"`,
  and the YouTube IFrame API calls `playVideo()` when the player is ready.
  Videos start with sound. If the browser blocks sound, the video plays muted
  and "Playing muted, use the player's volume to unmute" is shown and
  announced (polite live region). Closing the dialog, Previous/Next and
  playing another video stop and destroy the previous player. Focus still
  moves to the dialog's Close button and back to the Play button on close.
- The IFrame API script loads from `https://www.youtube.com` only after a
  Play press; if it is blocked (for example by a Content Security Policy),
  the `autoplay=1` frame still works as in 1.0.1.

## 1.0.1 (Oct. 23, 2026)

### Fixed

- The poster picker now lists Acquia DAM images when "Download and sync
  assets" is off (the default). Before, it only offered media types that
  store a local image file, so DAM images could not be chosen.
- DAM posters are shown from the Widen CDN, cropped to 16:9 at 640 and
  1280 pixels wide, and are refreshed when the asset changes in the DAM.
- A poster whose image is missing or broken is skipped: a warning is logged
  and the YouTube thumbnail is used.

## 1.0.0

- First release.
