# Office Hours Card

Version 1.2.1 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

An office hours and contact card for a County office, library branch or service center: address with a **Get directions** button, phone (`tel:`, extensions supported), email, TTY / relay and fax, a weekly hours table (several time ranges per day, e.g. a lunch break) and notes, plus a live status badge — **Open now**, **Closing soon**, **Closed now** or **Closed today** — worked out in the visitor’s browser in Eastern time (America/New_York), so cached pages are always right. Three layouts: a **single** card, a **compact** sidebar card (summary line plus a “Full hours” expander or link), and a **grid** of up to 30 locations with a **Town** filter, an **Open now only** checkbox and a live count. Closed days (holidays and special closures) are entered in the block, and can also be pulled from a Holiday and Closure Schedule page (`holiday_schedule` module, optional). They are not listed on the card; they only switch the status badge to “Closed today”.

New in 1.2.1: the **Get directions** button has 12px corners, like the card, instead of the theme’s 8px. Nothing else changed.

New in 1.2.0: the Single card is a two-column card like the Location and map card. The map (when Map type is not None) runs flush down the left side with its **Map description** under it; the right column has the location name, address, a **Get directions** button, the hours and the contact details. On phones, in narrow sections and in the Compact sidebar the map sits flush across the top of the card. The block title and intro are above the card. The closure alert banner, the holidays list and the two optional buttons (“Make an appointment”, “Services offered”) are gone.

## Install

1. Copy `office_hours_card` to `web/modules/custom/` and enable it (`drush en office_hours_card`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Office hours and contact card**.
3. No new entity or media types are created. The Holiday Schedule page link is optional; the `holiday_schedule` module is not required.
4. Updating from 1.0.x, 1.1.0 or 1.2.0: delete the old folder, copy in the new one, then run `drush updb -y && drush cr`. There is no update hook and no config to import (see **Updating to 1.2.0**; 1.2.1 is a CSS-only change). Blocks saved with 1.0.x have no map settings and read as Map type **None**.
5. Optional modules, none required:
   - **Media** with an image media type, for **Map image**. The picker is the Media Library dialog when the `media_library_form_element` module provides it, otherwise an autocomplete. Without Media, the Map image field says the Media module is needed.
   - **Responsive Google Map** (`responsive_google_map`). If its settings have a Google Maps Embed API key (`responsive_google_map.settings:api_key`), maps use the documented Maps Embed API with that key. Without the module or a key, maps use Google’s keyless `google.com/maps?q=…&output=embed` link. New blocks also take that module’s “click to load” default. The key is only written into the map’s `src`; it is never logged or shown to editors.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- Buttons use the theme classes: **Get directions** and the map’s **Load interactive map** are `usa-button usa-button--secondary` (the meck theme shows this as its red button), the grid **Details** buttons `usa-button usa-button--outline`; all follow **Button color**. No button or link in the card adds its own external-link icon; the site’s extlink module handles that.
- Cards, the map frame, the Full hours expander and the **Get directions** button have 12px corners. The button rule is `.ohc .ohc__dir-buttons a.usa-button { border-radius: 12px; }`, which is more specific than the meck theme’s `.usa-button` (8px), so it wins wherever the theme CSS loads; the map’s **Load interactive map** button and the grid **Details** buttons keep the theme’s 8px. **Button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `variant` | Layout |
| `group_days` | Group days with the same hours |
| `show_filter` | Show the Town filter (grid) |
| `show_open_only` | Show the "Open now only" checkbox (grid) |
| `details_text` | Details button text (grid) |
| `full_hours_text` | Full hours link text (compact) |
| `full_hours_url` | Full hours link (compact, optional) |
| `soon_minutes` | Show "Closing soon" this long before closing |
| `label_open` | Open label |
| `label_soon` | Closing soon label |
| `label_closed` | Closed label |
| `label_holiday` | Holiday label |
| `label_special` | Special closure label |
| `hs_source` | Holiday schedule page (optional; status badge only) |
| `hs_service` | Holiday schedule column |
| `map_type` | Map type (None · Map image · Embedded Google map; default None) |
| `map_zoom` | Zoom (Automatic (Google decides) · City (12) · Neighborhood (14) · Streets (16) · Block (17) · Building (18); Google map) |
| `map_click_to_load` | Click to load (default off: the map loads with the page; Google map) |
| `directions_text` | Directions button text (default “Get directions”) |
| `button_color` | Button color |
| `background` | Background |
| `name` | Location name |
| `town` | Town (optional) |
| `street` | Street address (optional) |
| `city` | City, state and ZIP (optional) |
| `map_url` | Directions link (optional) |
| `phone` | Phone (optional) |
| `email` | Email (optional) |
| `tty` | TTY / relay (optional) |
| `fax` | Fax (optional) |
| `hours_weekdays` | Monday to Friday hours |
| `mon` | Monday (only if different) |
| `tue` | Tuesday (only if different) |
| `wed` | Wednesday (only if different) |
| `thu` | Thursday (only if different) |
| `fri` | Friday (only if different) |
| `sat` | Saturday |
| `sun` | Sunday |
| `notes` | Notes (optional) |
| `details_url` | Details page link (optional) |
| `map_address` | Map address (optional) (Google map; empty = Street address and City) |
| `map_image` | Map image (Map image) |
| `map_description` | Map description (required while a map is shown) |
| `name` | Closure name (Closed days, status badge only) |
| `kind` | Type |
| `start` | First day closed |
| `end` | Last day closed (optional) |
| `locations` | Locations (optional) |
| `message` | Message (optional; for your records, not shown) |

## Map

- **Map** group in the form (closed until a Map type is chosen). Fields show and hide with the Map type: Zoom, Click to load and Map address only for the Google map; Map image only for the image; Map description for both. A read-only **Map title for screen readers** lists “Google map of LOCATION NAME” for each location.
- Validation (only when the layout is Single card or Compact sidebar and Map type is not None), per location: a **Map description** is required; Map image needs an image; Google map needs a Street address and City or a Map address. The grid layout with a Map type set saves with no errors and shows an editor-only note that the grid has no maps.
- Each map is a `<figure>`: a **Skip map** link (visible on focus; hidden text adds the map title, or the image’s alt text) that moves focus to the description, then the map, then a `<figcaption>` “**Map description:** …”.
- Google map: an `<iframe>` titled “Google map of LOCATION NAME”, `loading="lazy"`, `referrerpolicy="strict-origin-when-cross-origin"`, `allowfullscreen`, filling the left column at full card height on a wide Single card, or a 4:3 frame across the top on phones and in the Compact sidebar. Address is the Map address, or the Street address and City. Zoom is added only when chosen.
- Click to load: a placeholder with a pin, the map title, “The map loads from Google, which may set cookies.” and a **Load interactive map** button. Nothing loads from Google until it is pressed; then the iframe replaces the placeholder and gets focus. Without JavaScript, the button stays hidden and the placeholder says to use the Get directions link.
- Map image: the media item’s image (responsive `srcset`, lazy), with the media item’s alt text.
- Layout: a wide Single card (container wider than 46rem) has two columns: the map flush down the left side with the Map description under it, and the name, address, Get directions, hours and contact on the right. Narrower than that (phones, narrow sections) and in the Compact sidebar, the map sits flush across the top of the card with the description under it, then the details. With Map type None the Single card puts address, Get directions and contact on the left and hours on the right. DOM order matches what you see at every width.
- Cache: a Google map adds the `config:responsive_google_map.settings` and `config:core.extension` cache tags and the interface language context, so adding or changing the key updates cards at once.

## Updating to 1.2.0

- No update hook. Stored settings that 1.2.0 no longer uses (`map_position`, `notice_days`, `primary_text`, `primary_url`, `secondary_text`, `secondary_url`) are ignored when the card is built, stay valid in the config schema (labeled “removed in 1.2.0; ignored”), and are dropped the next time the block is saved. Every Map position (right, under the contact details, across the top) now renders as the two-column layout with the map on the left.
- A card that had the “Make an appointment” / “Services offered” buttons shows an editor-only note in the Layout Builder preview naming them, so editors can add those links elsewhere on the page if still needed. Visitors never see the note.
- Closures entered in 1.1.0 keep working: they switch the badge to “Closed today”, but the alert banner and the “Holiday and special closures” list are no longer shown. A closure’s Message is kept for the editor only.
- **Directions button text** is new; existing blocks get “Get directions”.

## Accessibility

- The status is an icon plus words (“Open now”, “Closing soon”, “Closed now”, “Closed today” — the Holiday label default is “Closed today (holiday)”) followed by plain-text detail (“Closes at noon, reopens at 1 p.m.”, “Opens Monday at 8 a.m.”), never color alone. Icons are `aria-hidden`; hidden text separates the badge from the detail for screen readers.
- The hours are a real `<table>` with a caption that includes the location name (“Regular hours, EXAMPLE Woodard Center”), `scope` row and column headers, and ranges read as “8 a.m. to 5 p.m.”, “9 a.m. to noon”, “9:30 a.m.” (AP Style, with a visible “to”, no en dash). Days with the same hours are grouped with full day names and a visible “to” (“Monday and Tuesday”, “Monday to Friday”); screen readers hear the same words that are shown. The compact summary reads “Regular hours: Monday to Friday, 8 a.m. to 5 p.m.; Saturday, 9 a.m. to noon”.
- Today’s row gets a visible **TODAY** tag (text, plus a left bar) and hidden “(Today)” for screen readers.
- Closed days are not listed on the card. On a closed day the badge says “Closed today” with the closure name and the next opening (“Reopens Tuesday at 8 a.m.”).
- Grid: **Town** is a native labeled `<select>` and **Open now only** a native checkbox; the count (“Showing 2 of 6 locations.”) is in a polite status region, and “No locations match these filters.” has a **Show all locations** button that resets the filters and returns focus to Town. An “as of” line states the time the status was worked out (Eastern time).
- **Get directions** opens Google Maps directions (`https://www.google.com/maps/dir/?api=1&destination=…`, the Map address or the street address and city) in a new tab with `target="_blank"` and `rel="noopener"`; visually hidden text adds “to LOCATION NAME (opens in a new tab)”. A location’s own **Directions link** is used instead when set (a link to another site also opens in a new tab; a page on this site opens in the same tab without the hidden “opens in a new tab”). On Single and Compact cards, phone, email and TTY links sit under a **Contact** heading that includes the location name as hidden text, and each has a hidden “Phone:”, “Email:” or “TTY or relay:” label (the Compact sidebar leaves out fax). In the grid, Details buttons are described by the location heading.
- Maps: see **Map** above (skip link, iframe title, required text description, click to load with focus moved to the map).
- Headings: block heading above the card at the chosen level (H1–H6, default H2), each location name one level below, and **Hours** and **Contact** one level below the name. When the title is the location name, the name is not repeated and Hours and Contact sit one level below the title.
- No JavaScript: the badge, filter and count stay hidden (`hidden`) and the full hours table (or summary line) and contact details show — nothing claims “Open now” without a live clock. No server-side “now” is used, so page caching is safe.
- Forced colors (Windows High Contrast) keep badge, card and map borders and the Skip map focus ring; print shows the hours and the map description, and leaves out the live status, the Google map and the skip link.

## Design decisions

Data stays in the block (no new entity or media types): up to 30 locations and 40 closures per block. Hours are typed as text (“8 a.m. to noon, 1 p.m. to 5 p.m.”, “Closed”, “24 hours”; the older “8:00 AM – 12:00 PM” form and “8–5”, read as 8 a.m. to 5 p.m., also work) with a Monday-to-Friday line and optional per-day overrides, then stored as minutes. The server renders the hours, closures and every location; the browser adds the badge, today’s row and the grid filter. All date and time math uses `Intl.DateTimeFormat` with `timeZone: America/New_York`, re-checked every minute, and looks ahead up to 21 days for the next opening. Holiday Schedule pages: give the page path and the column number; holidays marked “Closed” in that column are added, the page’s cache tags are attached so edits show at once, and if the `holiday_schedule` module or page is missing the block still works and shows an editor-only note.

## Files

- `src/Plugin/Block/OfficeHoursCardBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array (including the map).
- `src/OfficeHoursCardMedia.php` – Map image lookup (image style, `srcset`, alt).
- `src/ApDate.php` – AP Style dates and times.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – 1.2.0 and 1.2.1 test screenshots (Drupal 10 and 11, 1280 and 390 wide, with the meck theme CSS), listed in the WCAG report.
- Icons are small inline SVGs in the Twig template (`aria-hidden`), as in 1.1.0, so no icon library is needed.
- `WCAG-2.1-AA-report.md` – test report.

## Card top bar color (1.3.6)

The **Card accent bar color** setting picks the color of the bar on
the Compact sidebar card (its 6px top bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (teal); colors under 3:1 against the card
or the section background are refused.

## Theme-independent colors and type (1.4.1)

<!-- theme-independent 1.4.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.6)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.4.0)

<!-- theme-independent 1.4.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .ohc resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Removed the unused .ohc--accent-primary-color-* rules and the unused
  --ohc-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--ohc-bar: initial`, so a nested copy never inherits
  a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
