# Responsive YouTube

Accessible, responsive YouTube embeds for Drupal 10.3+ and 11 that editors set up from a plain YouTube link. There are no media types, no Remote video media and no extra entity types.

You get two ways to place a video. Both render through the same Single Directory Component (`responsive_youtube:youtube-embed`):

1. **Layout Builder block**: "Responsive YouTube video" (category Mecklenburg Components). It works in any section and column, including narrow 3-column regions.
2. **Field type**: "YouTube video (responsive)". Add it to any content type with Field UI. It comes with its own widget and formatter.

## What editors enter

| Field | Notes |
|---|---|
| YouTube link (required) | Paste the address from the browser or YouTube's Share button. These forms are accepted: `watch?v=`, `youtu.be/`, `/embed/`, `/shorts/`, `/live/` and `m.`/`music.` hosts, with `t=` or `start=` timestamps (`90`, `1m30s`, `1:30`) and playlists (`list=`). Embed code, other sites and `javascript:` links are rejected. |
| Video title (required) | Used as the iframe `title`, the Play button name ("Play video: …") and the visible title. HTML tags are stripped. |
| Start at | Optional. Overrides the link's `t=`. |
| Shape | Automatic (16:9, or 9:16 for Shorts), 16:9, 4:3, 9:16, 1:1. |
| Accessibility › This video has accurate captions | Editors see a warning while this is unticked. In Layout Builder the preview also shows a note that visitors never see. A messenger warning appears after saving the block. |
| Transcript (CKEditor) | Optional. Shown under the video in a `<details>` element labelled "Transcript". |
| Transcript link / Audio-described version link | Optional. Must start with `https://`, `http://` or `/`. |
| Title and heading (block / formatter) | Optional heading above the player: title, level H1–H6, display style, highlight, centered. See "Title and heading" below. |
| Player options (block) / formatter settings (field) | Click-to-load facade (on by default), captions on by default, caption and player language, show the title, and a "Skip past video" link. |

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
module attaches a small fallback stylesheet (`responsive_youtube/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

### Empty heading: the block Title is used (1.1.2)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## How the player behaves

- **Server-side parsing.** The link is parsed into an 11-character ID, start seconds and a playlist ID, each checked against a strict pattern. Only these values are stored and output. Nothing editors paste is ever printed as HTML.
- **Embed domain.** `https://www.youtube-nocookie.com/embed/…` is used by default. You can switch to `www.youtube.com` at *Configuration › Media › Responsive YouTube* (`/admin/config/media/responsive-youtube`).
- **Parameters.**
  - Always: `rel=0` (related videos come from the same channel), `playsinline=1`, `iv_load_policy=3` (no annotations).
  - When captions are on: `cc_load_policy=1`.
  - When a language is set: `cc_lang_pref` and `hl`.
  - When set: `start`.
  - `modestbranding` is not used because YouTube has deprecated it.
- **Facade (default).**
  - Before Play, the page shows a poster image and a real `<button>` labelled "Play video: <title>". Nothing is requested from YouTube or Google.
  - The poster is cached on your server in `public://responsive_youtube/`. You can choose "remote" (load from i.ytimg.com) or "none" (a neutral placeholder) instead. The poster is decorative (`alt=""`).
  - Pressing the button (click, Enter or Space) replaces the poster with the iframe and moves keyboard focus into the iframe.
- **Autoplay.** `autoplay=1` is added only to the iframe created after the visitor presses Play. This meets WCAG 1.4.2 and 2.2.2: nothing starts on page load, and the visitor's own action starts playback. Without autoplay they would have to press play a second time inside the player. Some browsers (Safari, stricter Chrome/Firefox settings) block that autoplay, so after the press the module loads YouTube's IFrame API and calls `playVideo()`. Sound is on. If the browser only allows muted playback, the video plays muted and "Playing muted, use the player's volume to unmute" appears below the player and is announced (`role="status"`, polite).
- **No JavaScript.** If JavaScript is off or fails, the poster is a normal link, "Watch <title> on YouTube", which opens the video on YouTube at the same start time.
- **Facade off.** The iframe is in the page from the start. It is still lazy-loaded and titled, and never autoplays.
- **Reduced motion and forced colours.** Transitions are disabled under `prefers-reduced-motion`. The Play button keeps a border and focus ring in Windows High Contrast and forced-colours mode.
- **Responsive.**
  - Uses `aspect-ratio`, so the player always fills its column.
  - Tall shapes (9:16) are capped at 80% of the viewport height.
  - There is no horizontal scroll at 320 px or at 400% zoom.

## Install with Acquia Cloud IDE

1. Unzip `responsive_youtube.zip`. Upload or drag the `responsive_youtube` folder into `docroot/modules/custom/` in the Cloud IDE.
2. In the IDE terminal:
   ```
   drush en responsive_youtube -y
   drush cr
   drush cex -y
   ```
3. Commit `docroot/modules/custom/responsive_youtube` and the exported config (`core.extension.yml`, `responsive_youtube.settings.yml`), then deploy as usual.

The module only depends on core `filter`. Layout Builder and Field UI are optional.

## Content Security Policy

If the site sends a CSP header (for example from the Seckit or CSP module), allow these sources:

- `frame-src https://www.youtube-nocookie.com` (add `https://www.youtube.com` if privacy-enhanced mode is off).
- `img-src 'self'` is enough for the default local poster. Add `https://i.ytimg.com` only if the poster setting is "remote".
- `script-src https://www.youtube.com` for the YouTube IFrame API (`/iframe_api` and the script it loads), loaded only after a visitor presses Play. It makes one-click play reliable in Safari and stricter browsers and enables the muted fallback. If it is blocked, videos still autoplay from `autoplay=1`, but some browsers may need a second click inside the player.
- The server fetches posters from `https://i.ytimg.com` when an editor saves a video. Outbound HTTPS from Acquia must be allowed for this, which it is by default. If the fetch fails, the neutral placeholder is used.

## Theming (meck)

The component CSS sets custom properties on `.ryt`, with fallback colours that pass AA. Override them in the meck theme to use its own tokens. For example:

```css
.ryt {
  --ryt-play-bg: #211746;       /* pill background (16.5:1 with white) */
  --ryt-play-bg-hover: #00768a;
  --ryt-focus: #2491ff;         /* USWDS focus colour */
  --ryt-max-height: 80vh;
}
```

The block and field markup use the `.ryt`, `.ryt__frame`, `.ryt__meta`, `.ryt__links` and `details.ryt__transcript` classes.

## Accessibility notes

- **1.2.2 Captions.**
  - Captions are turned on by default, but their accuracy is the editor's responsibility. Auto-generated captions usually do not meet 1.2.2.
  - The "accurate captions" checkbox is a reminder only and does not change the output.
- **1.2.1 and 1.2.3/1.2.5 Transcript and audio description.** Add a transcript, plus an audio-described version when important visual content is not spoken.
- **The YouTube player.** The player inside the iframe is third-party content: its controls, caption rendering, keyboard support and contrast belong to YouTube. The module controls everything around the iframe: the title, facade, focus, links, transcript and layout.
- **Skip link.** Use the "Skip past video" link on long pages. It lets keyboard users jump past the player's many tab stops.
- **Automated tests are not enough.** Automated and scripted tests (axe-core, keyboard, viewport and zoom) were run on Drupal 10.6 and 11.4 in headless Chromium. Manual screen reader testing is still needed before production: NVDA + Firefox/Chrome, JAWS, VoiceOver on macOS and iOS, and TalkBack.

## Uninstall

`drush pmu responsive_youtube`. First remove any fields of this type and any blocks that use it. Cached posters in `public://responsive_youtube/` can then be deleted.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- The root .ryt resets the block roles; the default purple play button (teal
  hover) follows a .meck-colors--{group} section.
- The placeholder title uses --meck-type-paragraph-size (fallback 1.125rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
