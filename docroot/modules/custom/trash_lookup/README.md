# Trash and Recycling Day Lookup

A block for Drupal ^10.3 || ^11. A resident types a street address and sees
their trash, recycling, yard waste and next holiday pickup days.

> **Data source still needed.** This module ships in **demo mode**. In demo
> mode every lookup shows fictional EXAMPLE days with an "Example data"
> label. It contains no county data. Before go-live, a site administrator
> must connect the county's real pickup-day lookup service: Mecklenburg
> County or the City of Charlotte Solid Waste Services address/route API,
> or whatever JSON endpoint the GIS team publishes. Check with Solid Waste
> and GIS which service is authoritative for each town (Charlotte, Cornelius,
> Davidson, Huntersville, Matthews, Mint Hill, Pineville, unincorporated).

What it provides:

- **Block** "Trash and recycling day lookup" (category Mecklenburg Components, plugin id
  `trash_lookup`) for Layout Builder and the block layout.
- **Single Directory Component** `trash_lookup:trash-lookup`.
- **Settings form** at Configuration > Web services > Trash and recycling
  day lookup (`/admin/config/services/trash-lookup`). It needs the
  permission "Administer trash and recycling day lookup".
- **Service** `trash_lookup.client`, which calls the data service.

There are no entity types, media types or fields. The block text is stored
in block configuration (`block.settings.trash_lookup`). The connection is
stored in `trash_lookup.settings`.

No field was added. The lookup is a site-wide tool that is usually placed
once, on a "Trash and recycling" page.

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- The summary uses any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.

## Install

1. Copy `trash_lookup` to `web/modules/custom/`.
2. `drush en trash_lookup -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Trash and recycling day lookup**.
   Leave **Display title** unticked.
2. **Heading and intro**: an optional heading, its level, a tag and a
   summary.
3. **Form**: the form heading (required), the field label, the hint and the
   button text.
4. **Results**: labels for the four cards, plus an optional notice (heading
   and text) that is shown with every result, for example a holiday change.
5. **Links** (optional): a calendar link and a "report a missed pickup"
   link. In a URL, `{address}` is replaced by the address the resident
   typed, for example `/pickup.ics?address={address}`.
6. **Messages**: the "not found" and "service error" text.
7. **Display**: a footnote and the background (faded purple, white or none).

In the Layout Builder preview the form is shown but does nothing. It works
on the saved page. Editor notes in the preview say when demo mode is on.

## Connecting the data service (site administrator)

At **Configuration > Web services > Trash and recycling day lookup**:

1. **Mode**: Live.
2. **Lookup URL**: the service URL with `{address}` where the address goes,
   for example `https://gis.example.gov/pickup?address={address}`. It must
   be https (http is allowed only for localhost). The address is URL-encoded.
3. **Where each value is in the JSON**: a dot path for each value, for
   example `result.trash.day`. Paths: found flag, matched address, trash day
   and note, recycling day and note, yard day and note, holiday day and
   note, and notice. Leave a path empty if the service has no such value.
4. **Timeout**, **Remember each answer for** (cache time) and **New lookups
   allowed per visitor per hour**.
5. **API key**, if the service needs one. The key is never stored in
   config or in the database. Put it in `settings.php` (or Acquia's secrets
   file):

   ```php
   $settings['trash_lookup_api_key'] = getenv('TRASH_LOOKUP_API_KEY');
   ```

   Then set the header or query parameter name (for example `X-Api-Key`)
   and choose header or query. The form shows only whether a key is set.

How the service's answers are read:

- HTTP 200 with JSON: the values are read with the dot paths. If the found
  flag is false, or no day values come back, it counts as "not found".
- HTTP 404: not found. Any other status, a timeout, a body over 1 MB, a
  redirect or invalid JSON: the "service error" message. Errors are logged
  to the `trash_lookup` channel without the URL or key.
- Values are plain text: HTML is stripped and each value is cut at 300
  characters.

## How it works

- The form is a plain GET form (`?trash_address=…`), so it works with no
  JavaScript. The page reloads and shows the results.
- With JavaScript, the script fetches the same page URL, takes the
  results from it and swaps them in without a reload. It updates the URL
  (Back works), announces the result in a polite live region and moves
  focus to the field when the address is not valid. If the fetch fails, the
  form submits normally.
- Results pages are not cached: a lookup turns off the page cache for that
  response. Each answer from the service is cached (cache.data) for the
  cache time and cleared when the settings change.
- Flood control counts only lookups that reach the service, per IP address
  per hour. Over the limit, residents see "Too many lookups".
- Addresses are cleaned (control characters removed, 100 characters max).
  Under 3 characters, the field shows an error.

## Title settings (HeadingSettingsTrait)

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Heading (optional) | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: the result card headings are one level below the block heading (capped at H6). Without a heading they use the chosen level.
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`).
`css/heading.css` is a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `trash_lookup.heading_settings`.

### Empty heading: the block Title is used (1.0.3)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Accessibility

See `WCAG-2.1-AA-report.md`. The form has `role="search"`, a visible label,
a hint and an error linked with `aria-describedby`, and `aria-invalid`.
The cards are 4 per row in containers 56rem (about 900 px) and wider, 2
per row in narrower ones, and 1 per row below 30rem.

## Known issues

- **No real data yet.** Demo mode only until the county service is
  connected (see the top of this file). The JSON paths have been tested
  against a local mock service only.
- **One result per address.** If the service returns several matches, only
  the values at the configured paths are shown. There is no "did you mean"
  list.
- **Full-page fetch.** The script downloads the whole page to get the
  results. This is simple and keeps one code path, but costs more than a
  JSON endpoint would.
- **Calendar file.** The calendar link points to a URL you provide. This
  module does not create .ics files.
- **Drupal 11 label_display.** Core saves Layout Builder's unticked "Display
  title" as the integer 0. Strict config validation reports this for every
  block placed in the UI. It is a core issue and harmless.
- **phpcs.** Drupal/DrupalPractice reports style-only items (long array
  lines, `t()` with variables in the generated builder).
