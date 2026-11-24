# Responsive YouTube Gallery

Accessible, responsive YouTube video galleries for Drupal 10.3+ and 11, built
as a Single Directory Component (`responsive_youtube_gallery:gallery`).

- **Layouts:** grid, featured (one player plus a list of videos) and carousel
  (WAI-ARIA APG pattern, Previous/Next buttons, no automatic rotation).
- **Player:** click-to-load. Nothing is loaded from YouTube's player until a
  visitor presses Play, and the embed uses the privacy-enhanced
  `youtube-nocookie.com` domain. Videos play in place or in a dialog player.
  Only one video plays at a time on the whole page. One click on Play starts
  the video, with sound; if the browser blocks sound, it plays muted and says
  so ("Playing muted, use the player's volume to unmute").
- **Ways to place a gallery:**
  - a **Layout Builder block** ("Responsive YouTube gallery");
  - a **link field formatter** for multi-value link fields.
- **Thumbnails:** from `img.youtube.com`, or optionally a poster image from
  the Media Library: any image media type the site has, including core Image
  media and Acquia DAM images (whether "Download and sync assets" is on or
  off). DAM posters that are not downloaded are shown straight from the Widen
  CDN in the right sizes. If a poster's image is missing or broken, a warning
  is logged and the YouTube thumbnail is used instead. The module adds no
  media or entity types.
- **Code:** vanilla JavaScript, no CDN and no bundled libraries. After a Play
  press it loads YouTube's own IFrame API (`www.youtube.com/iframe_api`) to
  start, mute or stop the player.

## Install (Acquia Cloud IDE)

1. Upload the `responsive_youtube_gallery` folder to `docroot/modules/custom/`.
2. Optional: for the Media Library poster picker, the site needs
   `drupal/media_library_form_element` (already used by the Responsive Photo
   Gallery). Without it, the poster field is an autocomplete that takes a
   media name. Without the Media module, there is no poster field and the
   YouTube thumbnail is always used.
3. Enable the module and clear caches:

   ```
   drush en responsive_youtube_gallery
   drush cr
   ```

4. Export the configuration so the two poster image styles
   (`ryg_poster_640`, `ryg_poster_1280`, from `config/optional`) are deployed:

   ```
   drush cex
   ```

### Updating an existing site to 1.4.0

1. Replace the `responsive_youtube_gallery` folder in `docroot/modules/custom/`.
2. Run the update and clear caches:

   ```
   drush updb -y
   drush cr
   ```

   Update 10103 gives saved galleries rounded corners, sets every video's CC
   badge to "Automatic" and keeps blocks on "Pick videos one by one".
3. Optional: add a YouTube Data API key (next section). Without one,
   galleries work exactly as in 1.3.0.

## YouTube API key (1.4.0)

**Configuration → Media → YouTube gallery** (`/admin/config/media/youtube-gallery`,
permission "Administer site configuration").

With a key, galleries show each video's length (h:mm:ss, also read out by
the Play button: "length 4 minutes 32 seconds"), show the CC badge
automatically from YouTube (`contentDetails.caption`) and can show a whole
**YouTube playlist**. Without a key nothing breaks: no lengths, the CC badge
follows the "accurate captions" box or the per-video override, and playlist
blocks show a "Watch the playlist on YouTube" link (editors also see a note).
The same happens while a saved key is refused by YouTube (or YouTube can't be
reached): since 1.5.5 the block form then shows an amber note with YouTube's
reason instead of the green "Uses the site's YouTube API key" note, and asks
again within 15 minutes. Use **Test key** on the settings page to check a key.

Getting a key: the help steps on the page walk through Google Cloud
Console → create a project → enable "YouTube Data API v3" → Credentials →
API key → restrict it to the YouTube Data API v3. Use an API restriction,
not an HTTP referrer restriction: the calls come from the web server.

The page has:

- the key field (masked; **Show key** reveals only the mask, never the
  saved key), **Test key**, and "Saved key ends in …abcd";
- a "What needs the key" box;
- **Keep YouTube details for** (cache lifetime: 1 hour to 1 week, default 6
  hours).

Where the key is stored, in order of priority:

1. `$settings['youtube_gallery_api_key'] = '…';` in settings.php or an
   included secrets file (recommended on Acquia:
   `/mnt/files/{site}.{env}/secrets.settings.php`);
2. `$config['responsive_youtube_gallery.settings']['api_key'] = '…';` in
   settings.php;
3. a Key module key (optional; set `key_id` in the module settings);
4. the key typed on the settings page, saved in State (not in exported
   config).

When 1 or 2 is set, the field is locked and shows "Set in settings file".

All YouTube calls are made by the web server to
`https://www.googleapis.com/youtube/v3/` (`videos` and `playlistItems`), 50
video IDs per request, and cached (cache tags; playlists are refreshed on
cron at the block's refresh interval). The key never reaches the browser.
If YouTube is down or the daily quota runs out, the last good details are
kept, a warning is logged (without the key) and the call is retried in 15
minutes.

Quota: each gallery costs about one unit per cache lifetime (plus one per
50 playlist items), far below the free 10,000 units a day.

## YouTube tags (1.5.0)

In the block (or field formatter) settings, tick **Show YouTube tags under
the videos** and choose **Most tags per video** (default 6). Each video then
shows a "Tags" label and a list of the uploader's YouTube tags under its
title (and description). Tags come from the same cached `videos.list`
request as the length and CC badge, so they need the API key and cost no
extra quota. Tags are plain text, not links. The setting is off by default.

The length label (12:34, 1:02:03) and "CC" label on each thumbnail have their
own switches next to it: **Show the length of each video** and **Show a CC
label on videos with captions**. Both are on by default. Screen readers hear
both facts with the Play button ("Play Summer of Fun, length 2 minutes 5
seconds, captions available").

## Playlists (1.4.0)

In the block, **Video source** → **YouTube playlist**: paste the playlist
link or ID, choose **Most videos to show** (1–50, default 12) and **Refresh
every** (hour, 6 hours, day or week). **Check playlist now** loads
the playlist into a table where each video can get a CC override (Automatic,
Always show, Never show) and a transcript link. Private and deleted videos
are skipped.

## Content Security Policy

If the site sends a Content Security Policy (for example with the CSP
module), allow:

```
frame-src https://www.youtube-nocookie.com;
img-src https://i.ytimg.com https://img.youtube.com;
script-src https://www.youtube.com;
```

`script-src` is for the YouTube IFrame API (`https://www.youtube.com/iframe_api`
and the script it loads), which is loaded only after a visitor presses Play.
It makes one-click play reliable in Safari and in stricter browsers, and
lets the gallery stop players and fall back to muted play. Without it videos
still play (`autoplay=1`), but some browsers may need a second click.

Visitors' browsers contact YouTube for thumbnails when the page loads (use a
poster image to avoid this) and for the player only after they press Play.
With a YouTube API key the web server also calls
`https://www.googleapis.com/youtube/v3/` (no CSP change needed; allow it in
any outbound firewall). The web server also sends one short `HEAD` request to `img.youtube.com` per
video to check whether a high-resolution thumbnail exists; the answer is
cached.

Acquia DAM posters that are not downloaded load from the Widen CDN, so also
add `https://embed.widencdn.net` to `img-src` (acquia_dam needs this for its
own images too).

## Editor steps: Layout Builder block

1. Open the page's **Layout** tab, choose **Add block** in a section, and pick
   **Responsive YouTube gallery**.
2. Under **Title and heading**, enter an optional **Title** (for example
   "Video highlights"), choose its **Heading level** (the level that fits the
   page outline, usually H2), and optionally a **Display heading style**,
   **Highlight** and **Text align center** (see "Title and heading (meck
   theme)" below). The title names the gallery region for screen readers.
   Leave it empty for no heading. (The core block **Title** is hidden when a
   heading title is set.)
3. For each video, under **Video 1**, **Video 2** and so on:
   - **YouTube link** (required): copy it from YouTube's Share button. These
     work: `youtube.com/watch?v=…`, `youtu.be/…`, `/shorts/…`, `/live/…`,
     `/embed/…`, `youtube-nocookie.com` links and playlist links
     (`/playlist?list=…`). Add `t=1m30s` (or `t=90`) to start part-way
     through.
   - **Title** (required): names the Play button ("Play video: Title") and
     the player's frame for screen reader users.
   - **Caption or description** (optional): text shown under the video.
   - **I checked that this video has accurate captions**: tick it only after
     checking the captions on YouTube. Until then the form shows a reminder.
   - **Transcript or audio-described version link** (optional): shown as
     "Transcript" under the video. Needed for videos whose important
     information is only in the pictures (WCAG 1.2.3/1.2.5).
   - **Poster image** (optional): press **Add media** and pick an image to
     replace the YouTube thumbnail. It is decorative (empty alt text).
   - **Move up** and **Move down** change the order. When JavaScript is off,
     use **Position** instead (lower numbers come first).
4. Press **Add another video** for more rows. Focus moves to the new row's
   link field. To remove a video, empty its link.
5. Open **Gallery settings** and choose:
   - the **layout** (grid, featured, carousel);
   - columns (grid) or videos per view (carousel) for narrow, medium and
     wide containers;
   - for carousels: numbered slide buttons and loop;
   - **where videos play**: in place, or in a larger player that opens over
     the page (grid and carousel; the featured layout always plays in its
     main player);
   - whether to show descriptions;
   - the **heading level** of the video titles when there is no heading
     title: one level below the heading above the gallery. When a heading
     title is set, video titles are automatically one level below it (H2
     title → H3 video titles), unless "plain text" is chosen;
   - turn captions on by default, and an optional caption language (`en`,
     `es`, …);
   - **Button style** and **Button color**, once for the block (carousel
     Previous/Next, Stop, Play buttons and slide numbers). Dialog player
     buttons stay “Primary on dark background”. Extra CSS classes are
     shown only to site staff.
6. Press **Add block** (or **Update**), then **Save layout**. The form refuses
   links that aren't YouTube links and rows without a title, and says which
   row is wrong.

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
module attaches a small fallback stylesheet (`responsive_youtube_gallery/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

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
properties (`--ryg-btn-bg`, `-fg`, `-border`, `-hover-bg`, `-hover-fg`,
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

Settings (block form and formatter settings), one **Button style** and
**Button color** for the block (1.5.4). The color applies to carousel
Previous/Next, Stop, dialog, Play buttons and slide numbers. The style
applies to carousel Previous/Next and Stop (default Secondary). Dialog
player buttons stay “Primary on dark background”, checked against the
dark player. The carousel and Stop contrast checks use the background
from **Extra CSS classes** (`bg-meckco-*`) when one is set (site staff only).

**Play buttons (1.3.0):** the Play / Watch on YouTube pills on the
thumbnails are always the site Primary button (`usa-button
usa-button--secondary`: #d93838, white text, 4.59:1; hover white with red
text and border, also on keyboard focus). **Button color** also colors the Play pills, slide numbers and “Now showing”
badge (text white or dark, at least 4.5:1). The carousel slide numbers (outlined, filled when current) and the
featured "Now showing" badge and current-video border use the same color.
Colors come from `--ryg-play-*` custom properties on the gallery
(`VideoGalleryBuilder::play()`), because the theme's `:hover` would only
match the pill, not the whole thumbnail. The accessible name is still
"Play video: <title>". The **Link and accent color** setting (was "Play
button, link and slide number color") now only colors title links and the
description border.
Update 10102 fills in the settings for saved galleries: purple (the old
default) gets the theme color, teal and black galleries keep that color.

Other themes (for example Olivero) do not style these classes, so the
module attaches `responsive_youtube_gallery/button_fallback` only when the active theme is
not meck or based on it. It copies the meck look; custom colors still win.

## Editor steps: field formatter

1. Add a multi-value **Link** field to a content type (allow external links
   and link text).
2. Go to **Manage display**, set the field's format to **Responsive YouTube
   gallery**, open the gear icon for the same settings as the block (plus a
   gallery name and **Title and heading**), press **Update**, then **Save**.
3. Editors enter the YouTube link as the URL and the video title as the link
   text. Items without link text or with a non-YouTube link are left out (and
   logged). The formatter has no descriptions, transcripts or posters; use
   the block for those.

## Accessibility notes

- **Play and sound:** the video starts from the visitor's click, with sound
  (WCAG 1.4.2: user-initiated, and YouTube's own controls pause and mute).
  When the browser only allows muted playback, the message "Playing muted,
  use the player's volume to unmute" appears under the player and is
  announced (`role="status"`, polite). Closing the dialog or starting
  another video stops and removes the previous player.
- **Names:** every Play button is "Play video: Title" (or "Play playlist:
  Title"), and every player `iframe` gets the video title as its `title`.
  Titles are required, so there are no unnamed frames.
- **Thumbnails** are decorative (`alt=""`), with `width`/`height` set, so the
  title is read once.
- **Focus:**
  - Pressing Play in place swaps the thumbnail for the player and moves focus
    to the player. **Stop video** removes it and returns focus to Play.
  - In the featured layout, the list buttons load the main player, mark the
    current video with `aria-current`, and Stop returns focus to the list
    button.
  - The dialog player is a native `<dialog>` opened with `showModal()`, so
    the page behind is inert. Focus starts on **Close video player**. Tab
    stays inside. Escape, Close or a click on the backdrop closes it, and
    focus returns to the Play button that opened it. It has Previous/Next
    buttons and a "Video N of M" counter, also announced.
  - The focus outline is 3 px `#0050d8` with a white ring, visible on any
    background and in forced-colors mode.
- **One at a time:** starting a video stops any other playing video on the
  page (removes its player), including ones in other galleries.
- **Carousel** (APG): a named `region` with `aria-roledescription="carousel"`.
  Each slide is a `group` labelled "N of M". Previous/Next buttons are
  `aria-disabled` at the ends unless the carousel loops. Optional numbered
  slide buttons, arrow keys on the controls, a polite live region, and
  hidden slides are `inert`. Moving away from a playing video stops it. There
  is no automatic rotation.
- **Buttons** are at least 44 × 44 px (the Transcript text link is 39 px
  tall). Layouts reflow at 320 px and with increased text spacing. Container
  queries set columns from the space the gallery actually has.
- **Reduced motion:** no transitions. **Print:** thumbnails and titles only.
- **No JavaScript:** every video is a normal link to YouTube.

### Known issues outside this module

Automated checks (axe-core) report these in core, not in this module:

- Core Layout Builder and off-canvas messages are inside a `contentinfo`
  landmark (axe landmark rules).
- Drupal core's dialog positioning code sometimes throws "cannot call methods
  on dialog prior to initialization" in the console just after the Media
  Library modal closes inside the Layout Builder sidebar. It has no visible
  effect, and the module has no JavaScript on the form.

The module fixes the contrast of the Media Library buttons and the "Add
another video" button in the dark Layout Builder sidebar
(`css/block-form.css`).

### What editors are responsible for

- **Captions** (1.2.2) and **audio description or a transcript** (1.2.3,
  1.2.5) are part of the video, on YouTube. The module can't check them; it
  only reminds editors.
- YouTube's player controls are YouTube's. Their accessibility isn't covered
  by this module.

### Manual testing still needed

Automated testing is not enough to claim conformance. Before going live, test
with NVDA, JAWS, VoiceOver (macOS and iOS) and TalkBack, on real touch
devices, and with voice control.

Known limit: while keyboard focus is inside YouTube's player in the dialog,
Escape is handled by YouTube, not the page. Press Tab or Shift+Tab to leave
the player, then Escape or Close.

## Design decisions

- No masonry layout: YouTube videos are all 16:9, so masonry would look the
  same as the grid.
- No automatic carousel rotation (avoids a pause control and 2.2.2 risks).
- Playlist URLs pasted as single videos still play as one item (YouTube's
  own playlist player). The "YouTube playlist" source (1.4.0) fetches the
  playlist's videos and needs an API key.
- 1.4.0 adds no entity or media types; the key is kept out of exported
  configuration.

## Changes

See `CHANGELOG.md`.

## Theme-independent colors and type (1.6.1)

<!-- theme-independent 1.6.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.6.0)

<!-- theme-independent 1.6.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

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

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
