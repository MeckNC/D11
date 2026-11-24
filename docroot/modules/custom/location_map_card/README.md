# Location and Map Card

Version 1.1.2 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A Layout Builder block for one County location. It shows:

- the heading, an optional intro, and the street address
- a **Get directions** button, which links to Google Maps directions (no API key)
- inline **Hours** (up to 7 rows in AP Style, Hours notes and a More hours information link) and **Contact** (phone, email and a More contact info link)
- a map: an **Embedded Google map**, a **Map image** (Acquia DAM / Widen or the Media Library) or **None**, always with a required written **Map description**
- optional **Parking**, **Transit** (route tags, notes, trip-planner link) and **Building accessibility** sections

Layout: map on the left or map on top. On narrow screens the map is always on top. With Map type None, the details take the full width.

## Install or update

1. Copy the `location_map_card` folder to `docroot/modules/custom/` (in the Cloud IDE: right-click `docroot/modules/custom`, **Upload Files**, then unzip). When updating, delete the old `location_map_card` folder first.
2. New site: `drush en location_map_card -y && drush cr`. Update from 1.0.x: `drush updb -y && drush cr` (this runs the post update below). Update from 1.1.x: `drush updb -y && drush cr` (no pending updates; 1.1.2 is a CSS-only change).
3. In Layout Builder choose **Add block → Mecklenburg Components → Location and map card**.

The module creates no entity, media or config entity types. All settings are stored in the block configuration (`configuration.data`).

Dependencies: core `media` and `image` (in the info file). Core **Media Library** is used by the Map image picker when it is enabled; without it the Map image field falls back to a media autocomplete with an editor note. **Layout Builder** (core) is needed to place the block. Responsive Google Map is optional (see below).

## Embedded Google map

- **Default for new blocks:** Map type "Embedded Google map", loaded with the page (**Click to load** is off), Show on the map "Street address and city", Zoom "Automatic (Google decides)".
- **What it shows:** the street address and city, or the Directions address (**Show on the map**: "Street address and city" or "Directions address"). If the Directions address is empty, the street address is used.
- **Zoom:** Automatic (Google decides), City (12), Neighborhood (14), Streets (16), Block (17) or Building (18).
- **API key (soft reuse, no dependency):** if the Responsive Google Map module (`responsive_google_map`) is enabled and its config `responsive_google_map.settings:api_key` has a key, the map uses the Maps Embed API (`https://www.google.com/maps/embed/v1/place?key=…&q=…`). Otherwise it uses Google's keyless embed (`https://www.google.com/maps?q=…&z=…&hl=…&output=embed`), which Google does not document and may change. A Layout Builder editor note says so when the keyless embed is in use. The key only goes into the iframe URL; it is never logged or shown in the form.
- **iframe:** title "Google map of NAME" (or "Google map" when there is no name), `loading="lazy"`, `referrerpolicy="strict-origin-when-cross-origin"`, `allowfullscreen`. NAME is the Location name for links, else the card heading (Title, or the block Title when that is used as the heading), else the address. The form shows it read-only as **Map title for screen readers**.
- **Skip map:** a "Skip map" link before the map (screen readers also hear the map title), visible on keyboard focus. It moves focus to the map description, which is the figure's caption (`<figcaption tabindex="-1">`).
- **Click to load (optional):** a placeholder shows the map title, the note "The interactive map is not loaded. Loading it connects to Google, which may set cookies." and a **Load interactive map** button. No request goes to Google until the button is used. The map then loads and gets focus. Without JavaScript the button stays hidden, and a note points to the directions link.
- The front-end JavaScript (`js/map.js`, library `location_map_card/map`) is attached only to cards with an embedded Google map.

## Update from 1.0.x

- **Post update** `location_map_card_post_update_hours_more_link` covers block layout blocks, Layout Builder defaults and Layout Builder overrides (default and latest revisions, in batches). It runs with `drush updb -y`. For each block it:
  - moves the old second button link (`hours_url`, the outline "Hours and contact" button) into **More hours information link** (`hours_more_url`), unless that is already set;
  - removes `hours_url` and `hours_text`; the old button text is dropped because the new link has fixed text ("More hours information");
  - sets Map type to **Map image** when the block has a map image, otherwise **None**. Existing pages never start loading a Google map.
- **Lazy upgrade:** `LocationMapCardData::upgrade()` does the same at render and form time for anything the post update did not reach (for example unsaved Layout Builder changes in the tempstore, or imported old config). Only a block with no Map type and no address (a new block) gets Embedded Google map.
- **Schema:** `hours_text` and `hours_url` stay in the config schema, marked `deprecated`, so blocks that still have them validate.
- **Visual changes:** the second (outline) button is gone, the external-link icon on Get directions is removed, and card corners are 12px (were 8px). Phone and Email move from under the address into the Contact section.

## Editor form

The form is grouped as follows. Labels are shown exactly as in the form.

- **Title and intro:** Title (optional), Heading level H1–H6 (default H2), Display heading style (default "- Same as the heading level -"), Highlight (default None), Text align center, No heading (the page title already says it), and Intro (optional).
  - Sub-headings (Hours, Contact, Parking, Transit, Building accessibility) are one level below the heading.
  - If Title (optional) is empty, the block Title is used, unless No heading is checked.
- **Address and directions:** Location name for links (optional), Street address (required), City, state and ZIP (required), Directions address (optional), Directions button text (default "Get directions") and Open Google Maps in a new tab (default on).
- **Hours and contact:**
  - **Hours** rows, "Hours (N of up to 7)": First day (default "- Choose a day -"), Last day (optional) (default "- Same day -"), Opens (default 8 a.m.), Closes (default 5 p.m.) and Closed all day. Times are in 30-minute steps, labeled in AP Style.
    - The help text under Hours explains this: one row per day or range of days, then Opens and Closes or Closed all day. The card shows the days and times side by side, for example "Monday to Friday" with "8 a.m. to 5 p.m.".
    - New blocks start with one row. Leave the first day empty to hide the Hours rows.
    - Each row's legend sums it up, for example "Hours 1 (Monday to Friday: 8 a.m. to 5 p.m.)".
    - Checking Closed all day disables the times.
    - Rows can be moved up and down (Move hours N up/down), added (Add hours) and removed (Remove hours N). The last row cannot be removed.
  - Hours notes (optional): one per line.
  - More hours information link (optional).
  - A **Contact** sub-heading, then Phone (optional), Email (optional), More contact info link text (optional) and More contact info link (optional).
- **Map:**
  - Map type (None / Map image / Embedded Google map), each with a description.
  - Embedded Google map only: Show on the map, Zoom, Click to load, and the read-only "Map title for screen readers".
  - A note that the Map image and Map image alternative text values are kept while Embedded Google map is selected.
  - Map image only: Map image (Choose image opens the Media Library; Acquia DAM / Widen images appear there when the site has them as image media) and Map image alternative text (default: Short, "Map of LOCATION NAME").
  - Always: Map description (required) and Layout (default "Map on the left, details on the right"; or "Map on top, details below").
  - Fields that do not apply to the chosen Map type are hidden with `#states` (without JavaScript every field shows).
- **Parking, transit and accessibility** (closed by default): Parking (optional), Bus or train routes (optional), Transit (optional), Trip planner link text (optional) (default "Plan a trip on CATS"), Trip planner link (optional), and Building accessibility (optional).
- **Colors and background** (closed by default):
  - Button color (default "Theme color (no override)"). Its help text: "Applies to the Get directions button and the Load interactive map button. Plain poppy red is not offered: no text on it reaches 4.5:1."
  - Background (default "None (use the section background)"; White, Faded purple or Overlay gray).

**Validation (server side, with named errors and `aria-invalid`):**

- Street address, City, state and ZIP, and Map description are required.
- A Map image is required when Map type is Map image.
- In each hours row, Closes must be after Opens (midnight counts as the end of the day) unless Closed all day is checked.
- Last day must come after First day; the week starts on Monday (use two rows for a range across Sunday).
- Link fields must start with `/`, `#`, `https://` or `http://`; `mailto:` and `tel:` are refused there (use Phone or Email).
- More contact info needs both the text and the link. A Trip planner link needs its link text.
- Phone numbers (full numbers or 211, 311, 411, 511, 711, 911) and email addresses are checked.

All text fields are plain text.

| Key | Label |
|---|---|
| `heading`, `heading_level`, `heading_display`, `heading_highlight`, `heading_center`, `heading_none`, `intro` | Title and intro fields |
| `name`, `street`, `city`, `destination`, `directions_text`, `directions_new_tab` | Address and directions |
| `hours` (list of `first_day`, `last_day`, `opens`, `closes`, `closed`) | Hours rows (new in 1.1.0) |
| `hours_notes` | Hours notes (optional) (new) |
| `hours_more_url` | More hours information link (optional) (new; replaces `hours_url`) |
| `phone`, `email` | Phone (optional), Email (optional) |
| `contact_more_text`, `contact_more_url` | More contact info link text (optional) and More contact info link (optional) (new) |
| `map_type` | Map type: `none`, `image`, `google` (new) |
| `map_from` | Show on the map: `address`, `destination` (new) |
| `map_zoom` | Zoom: '' (automatic), `12`, `14`, `16`, `17`, `18` (new) |
| `map_click_to_load` | Click to load (new, default off) |
| `map_image`, `map_alt`, `map_description`, `layout` | Map image, Map image alternative text, Map description, Layout |
| `parking`, `routes`, `transit`, `transit_link_text`, `transit_link_url`, `accessibility` | Parking, transit and accessibility |
| `button_color`, `background` | Colors and background |
| `hours_text`, `hours_url` | Deprecated in 1.1.0; removed by the post update |

## Front end

- **Hours:** shown in AP Style as a `<dl>`: each row is the days (`<dt>`, bold) and the time (`<dd>`) side by side, for example "Monday to Friday | 8 a.m. to 5 p.m.", "Saturday | 9 a.m. to noon" or "Sunday | Closed". On very narrow cards the time goes under the days.
  - Notes are a list.
  - The More hours information link reads "More hours information for NAME" to screen readers.
  - The Hours and Contact sub-headings show only when there are hours rows or notes. Without them (for example an updated 1.0.x block), the phone, email, More contact info and More hours information links show under the button without sub-headings.
- **Contact:** phone as a `tel:` link (N11 numbers with a hint, for example "711 (TTY relay)"), email as a `mailto:` link, and More contact info.
- **Address:** a `<p>` with a visually hidden "Address:" label.
- **Buttons:** Get directions and Load interactive map use the theme classes `usa-button usa-button--secondary` (the site's filled button). 1.1.0 has no outline (`usa-button--outline`) button: the old outline second button was replaced by the inline Hours and Contact sections. A Button color other than the theme color adds `lmc__button--custom` and inline color variables, picked so text stays at 4.5:1 or more. A `button_fallback` library styles the buttons when the meck theme is not active. Screen readers hear "Get directions to NAME (opens in a new tab)" (or "… on Google Maps" when the new tab is off).
- **External links:** the component adds no external-link icon of its own; the site's extlink module adds one where it is set to.
- **Corners:** the card and the **Get directions** button have 12px rounded corners. The button rule is `.lmc .lmc__buttons a.usa-button { border-radius: 12px; }`, which is more specific than the meck theme’s `.usa-button` (8px), so it wins wherever the theme CSS loads. The map’s **Load interactive map** button keeps the theme’s 8px.
- **Icons:** inline SVG, `aria-hidden="true"`. No Font Awesome is loaded or required.
- **Poppy red:** an accent only. It is a heading Highlight option; as a Button color only "Poppy red (adjusted)" is offered, because no text on plain poppy red reaches 4.5:1.

## Files

- `src/Plugin/Block/LocationMapCardBlock.php`: the block.
- `src/Element/LocationMapCardBuilder.php`: the form element (groups, repeaters, add, remove and move buttons).
- `src/Element/LocationMapCardMediaPicker.php`, `src/LocationMapCardMedia*.php`: the Media Library picker and image output.
- `src/LocationMapCardSpec.php`: fields, form groups and the form changes (`#states`, map title, Contact sub-heading).
- `src/LocationMapCardData.php`: normalizing, the 1.0.x lazy upgrade and validation.
- `src/LocationMapCardHours.php`: AP Style hours.
- `src/LocationMapCardRenderer.php`: the render array, embed and directions URLs, and the soft API key lookup.
- `src/ButtonStyles.php`: button classes and color contrast.
- `src/LayoutUpdater.php`, `location_map_card.post_update.php`: the 1.1.0 update.
- `components/location-map-card/`: Single Directory Component (Twig, CSS).
- `js/map.js`: Click to load and Skip map.
- `config/schema/location_map_card.schema.yml`: config schema.
- `WCAG-2.1-AA-report.md`: test report.

## Screenshots

`screenshots/` (Drupal 10 test site unless marked d11, Nov. 1, 2026, EXAMPLE content):

- `lmc-110-google-left-1280.png`, `lmc-110-google-left-320.png`, `lmc-110-google-top-1280.png`: Embedded Google map, map on the left and on top
- `lmc-110-click-to-load-1280.png`, `lmc-110-click-to-load-after-click-1280.png`, `lmc-110-click-to-load-no-js-1280.png`: Click to load before, after and without JavaScript
- `lmc-110-skip-map-link-focus-1280.png`: Skip map link on focus
- `lmc-110-image-1280.png`: Map image
- `lmc-110-none-1280.png`, `lmc-110-none-320.png`: Map type None
- `lmc-110-legacy-override-before-updb-1280.png`, `lmc-110-legacy-override-after-updb-1280.png`: a 1.0.1 Layout Builder override before and after `drush updb`
- `lmc-110-form-new-block-offcanvas-1280.png`, `lmc-110-form-hours-and-contact-group-1280.png`, `lmc-110-form-map-group-1280.png`, `lmc-110-form-validation-errors-1280.png`: the editor form
- `lmc-110-d11-google-left-1280.png`, `lmc-110-d11-legacy-207-1280.png`: Drupal 11
- `lmc-111-form-hours-help-1280.png`, `lmc-111-d11-form-hours-help-1280.png`: the 1.1.1 Hours help text (Drupal 10 and 11)
- `lmc-111-hours-1280.png`, `lmc-111-hours-390.png`: the two-column hours list the help text describes (1.1.1)
- `lmc-112-button-corners-1280.png`, `lmc-112-button-corners-390.png`, `lmc-112-d11-button-corners-1280.png`: the 12px Get directions button (1.1.2)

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
- The root .lmc resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .lmc--accent-primary-color-* rules and the unused
  --lmc-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
