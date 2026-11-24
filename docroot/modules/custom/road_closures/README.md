# Road Closures

Version 1.0.2 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A list of road closures and projects with status badges (icon + words: Road closed, Lane closure, Upcoming, Reopened), dates, detours and links, plus an optional map image (from Widen / Acquia DAM or the Media Library) with numbered pins that can be shown or hidden. Closures after their end date are hidden automatically.

## Install

1. Copy `road_closures` to `web/modules/custom/` and enable it (`drush en road_closures`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Road Closures**.
3. No new entity or media types are created. Media comes from Widen (acquia_dam) or the Media Library.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.


| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `map_image` | Map image (optional) |
| `map_show` | Map |
| `map_caption` | Map caption |
| `show_legend` | Show legend |
| `hide_ended` | Hide closures after their end date |
| `sort` | Order |
| `empty_text` | When there are no closures |
| `background` | Background |
| `location` | Location |
| `status` | Status |
| `project` | Project (optional) |
| `start` | Start date (optional) |
| `end` | End date (optional) |
| `detour` | Detour and details (optional) |
| `link_text` | Link text (optional) |
| `link_url` | Link (optional) |
| `lat` | Latitude (optional) |
| `lng` | Longitude (optional) |
| `pin_x` | Pin position on the map image: across (%) |
| `pin_y` | Pin position on the map image: down (%) |

## Accessibility

- The list is the main content and holds every fact; the map is supplementary. Pins are numbered and `aria-hidden`; each list heading starts “Map pin N:” so the numbers connect.
- Status is an icon plus words, never color alone. **Show legend** (on by default) shows a key that lists only the statuses used by the closures shown; if an ended closure is hidden in the browser, its status leaves the legend too.
- “Hide map / Show map” is a real `<button aria-expanded aria-controls>`; without JS the button is hidden and the map stays visible.
- Map image alt text comes from the media item; the caption is visible text.
- Links get the location for screen readers (“Project page: Example Rd …”).

## Design decisions

Map approach: a static map image with numbered CSS pins positioned by % (editor enters “across/down”), not a Google Maps iframe. A multi-pin Google embed needs a Maps JavaScript API key and an iframe whose contents we cannot make accessible; the static image + list approach works for keyboard and screen reader users and prints. Optional latitude/longitude per closure are stored for a future live map. Map image picker (1.0.2): the module has its own small picker that opens the core **Media Library** dialog (core `media_library` only; the contrib media_library_form_element module is not needed). The allowed media types are the site’s image types, found at runtime from the media source: Acquia DAM (Widen) image types first, then core Image types. If the Media Library module is off, or no image media type exists, the field falls back to an autocomplete with an editor note that explains why. There is no settings page. Saved blocks keep their stored image and still render.

## Files

- `src/Plugin/Block/RoadClosuresBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – test screenshots (Drupal 10 and 11, 1280 and 390 wide, with the meck theme CSS).
- `WCAG-2.1-AA-report.md` – test report.

## Theme-independent colors and type (1.2.1)

<!-- theme-independent 1.2.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.6)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .rdc resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .rdc--accent-primary-color-* rules and the unused
  --rdc-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
