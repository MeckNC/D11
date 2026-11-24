# Responsive Google Map

Accessible, responsive Google Maps embeds for Drupal 10.3+ and 11, as a
**Layout Builder block** and as a **field** (field type, widget and
formatter). Both use one Single Directory Component (`google-map`) to render
the map, so the block and the field produce the same markup.

Editors paste one of:

- a Google Maps link (`google.com/maps/place/...`, `google.com/maps/@lat,lng,15z`,
  `google.com/maps/search/?api=1&query=...`, `maps.google.com/?q=...`),
- a short share link (`maps.app.goo.gl/...` or `goo.gl/maps/...`),
- the **Share > Embed a map > Copy HTML** iframe code, or
- a plain address or place name (for example `600 E 4th St, Charlotte, NC`).

The module validates the input on the server against a Google-only
allowlist, keeps only the validated URL (pasted HTML is never stored or
output), and builds a clean `<iframe>` itself.

No extra entity types, media types or external libraries. Nothing is
loaded from a CDN.

## What visitors get

- A responsive map: shape 16:9, 4:3, 1:1 or 21:9, or a fixed height
  (300 to 600 px, which shrinks on short or zoomed screens). The map always
  fills the width of its column and never makes the page scroll sideways
  (tested down to 320 px).
- A required, descriptive iframe `title` (for example "Map of
  Charlotte-Mecklenburg Government Center"). Vague titles like "Google Map"
  or "map" are rejected.
- A **Skip map** link before the map (shown when it gets keyboard focus)
  that moves focus past the map, so keyboard users do not get stuck in the
  map's many controls.
- A visible text location below the map ("Location: ..."), plus
  **Open in Google Maps (opens in new tab)** and an optional
  **Get directions (opens in new tab)** link. People who cannot use the map
  still get the address and a way to get there.
- `loading="lazy"`, `referrerpolicy="strict-origin-when-cross-origin"` and
  `allowfullscreen` on the iframe.
- Optional **click to load** (off by default): a placeholder with the map
  title and a "Load interactive map" button. Nothing is requested from Google
  until the button is pressed. After loading, focus moves to the map and
  screen readers hear "<title> loaded."
- Focus styles: 3 px outline with 8.4:1 contrast. Fallback colors meet
  4.5:1 for text and 3:1 for focus and borders. Windows High Contrast
  (forced colors) and print are handled.

## Install (Acquia Cloud IDE)

1. Upload or unzip the `responsive_google_map` folder into
   `docroot/modules/custom/` (so you have
   `docroot/modules/custom/responsive_google_map/responsive_google_map.info.yml`).
2. In the Cloud IDE terminal:

   ```
   drush en responsive_google_map -y
   drush cr
   drush cex -y
   ```

3. Commit the module folder and the exported config, then deploy as usual.

Requirements: Drupal 10.3 or later, or Drupal 11. Layout Builder is needed
only for the block. The field works on any content type.

## Settings

**Configuration > Content authoring > Responsive Google Map**
(`/admin/config/content/responsive-google-map`, needs "Administer site
configuration").

- **Google Maps Embed API key** (optional). Without a key the module uses
  Google's keyless embed (`google.com/maps?...&output=embed`), which works
  but is not an official, documented API. With a key, links and addresses
  use the official Maps Embed API (`/maps/embed/v1/place`). Pasted embed code
  (`/maps/embed?pb=...`) never needs a key. Restrict the key to the Maps
  Embed API and to your site's HTTP referrers in Google Cloud.
- **Click to load by default**: sets the starting value of "Click to load"
  on new maps.

Recommended: keep the key out of exported config and set it in
`settings.php` (or an Acquia secrets file) instead:

```php
$config['responsive_google_map.settings']['api_key'] = 'YOUR-KEY';
```

When the key is set this way, the settings form shows it as overridden and
does not let editors change it.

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
module attaches a small fallback stylesheet (`responsive_google_map/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

### Empty heading: the block Title is used (1.1.1)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Using it (editors)

### As a Layout Builder block

1. Open the page's **Layout** tab (or the content type's
   **Manage display > Manage layout**).
2. Click **Add block** in a section and region (any 1, 2 or 3-column
   section works).
3. Pick **Responsive Google Map** (category "Mecklenburg Components").
   Typing "map" in the filter box finds it.
4. Optional: open **Title and heading** for a visible heading above the map
   (title, heading level H1–H6, display style, highlight, centered). See
   "Title and heading" below.
5. In **Google Maps link, embed code, or address**, paste the embed code,
   a Google Maps link, or type an address.
6. In **Map title**, describe what the map shows, for example
   "Map of Charlotte-Mecklenburg Government Center". It is not shown on the
   page; screen readers announce it.
7. Optional: **Location text shown below the map** (an address or place
   name). Leave it empty to use the place name from the link. It is
   required when the link only has coordinates.
8. Optional: untick **Show a "Get directions" link**, or tick **Click to load**.
9. Optional: open **Map size and options** for the shape (or a fixed height),
   zoom and map type (Map or Satellite). Zoom and map type apply to links and
   addresses; embed code keeps the view chosen on Google Maps.
10. Click **Add block**, then **Save layout**.

The block title is hidden by default (the map has its own title). Use
**Title and heading** for a visible heading above the map, so you can pick
the level that fits the page outline.

### As a field

1. **Structure > Content types > (type) > Manage fields > Create a new
   field**, choose **Google map (responsive)**.
2. The widget and formatter are set up automatically. The editor sees the
   same inputs as the block form.
3. Optional: in **Manage display**, the formatter settings have the same
   **Title and heading** group; the heading is printed once, above the
   first map.

## Accessibility notes

- WCAG 2.1 AA conformance report: `docs/WCAG-2.1-AA-conformance-report.md`.
- Google's map inside the iframe is **third-party content**. Its controls,
  keyboard support, contrast and labels are Google's, and this module cannot
  change them. The module provides the text alternatives around it (title,
  visible location, links, skip link) so the information is available
  without using the map.
- Avoid putting the only copy of important information in a map. If the map
  shows something people need (an office location, a polling site), also say
  it in text on the page. The location text and links help with this.
- Automated testing (axe-core, Playwright in headless Chromium) does not
  replace a manual check. Before you publish, test with real screen readers
  (NVDA with Firefox or Chrome, JAWS, VoiceOver on macOS and iOS, TalkBack on
  Android), keyboard only, and 200% / 400% browser zoom. In particular, check
  how each screen reader announces the iframe title, the skip link and
  the "loaded" message after click to load.
- Focus: the skip link, map, links, button and location area get a 3 px
  outline in `--rgm-focus` (#1a4d8f, 8.4:1 on white). Change the color with
  `.rgm { --rgm-focus: ...; }`. Link and button colors use low-specificity
  `:where()` fallbacks, so the theme's own styles win. Theme hooks:
  `.rgm`, `.rgm__skip`, `.rgm__frame`, `.rgm__info`, `.rgm__links`,
  `.rgm__load` (also has `usa-button`), and links have `usa-link`, so the
  `meck` USWDS theme styles apply. Override the colors with the
  `--rgm-*` custom properties on `.rgm`.

## Content Security Policy

If the site sends a Content Security Policy (for example with the CSP
module, Acquia Shield, or a CDN/WAF rule), allow Google Maps in frames:

```
frame-src https://www.google.com https://maps.google.com;
```

(Add to your existing `frame-src` or `child-src` list; keep the other
sources you need, such as YouTube.) No `script-src` changes are needed:
the module's own JavaScript is a local file, and Google's scripts run inside
its iframe.

## Security notes

- Allowed hosts: `www.google.com` / `google.com` (paths `/maps...`),
  `maps.google.com`, and the short-link hosts `maps.app.goo.gl` and
  `goo.gl/maps`. Everything else (other domains, look-alike domains,
  `javascript:` links, iframes with event handlers, `<script>`, quotes or
  angle brackets in URLs) is rejected with an error on the field.
- Short links are looked up once, when the form is saved (one request, no
  redirects followed, 5 second timeout), and the full Google URL is stored.
  Pages never make server-side requests to Google.
- The iframe markup is built by the component from validated values; pasted
  HTML is never output.

## Developer notes

- Render a map in code:

  ```php
  $build = \Drupal\responsive_google_map\MapRenderer::build([
    'source' => '600 E 4th St, Charlotte, NC 28202',
    'title' => 'Map of Charlotte-Mecklenburg Government Center',
  ], 'my-seed');
  ```

- Form element: `'#type' => 'responsive_google_map'`.
- Coding standards: `phpcs --standard=Drupal,DrupalPractice` and
  `phpstan` (level 6) report no errors.

## Theme-independent colors and type (1.1.7)

<!-- theme-independent 1.1.7 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- The facade title uses --meck-type-paragraph-size (fallback 1.125rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
