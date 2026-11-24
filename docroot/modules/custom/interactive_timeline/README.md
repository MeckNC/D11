# Interactive Timeline

Current version: 1.0.10 (Nov. 1, 2026).

An accessible history or milestone timeline for Drupal ^10.3 || ^11, for
Layout Builder pages (park history, project milestones, "how we got here").

What it provides:

- **Block** "Interactive timeline" (category Mecklenburg Components, plugin id
  `interactive_timeline`) for Layout Builder and the block layout.
- **Single Directory Component** `interactive_timeline:timeline`.
- **Form element** `interactive_timeline_builder`: the entry list with Add
  entry, Move entry N up/down and Remove entry N (AJAX, announced, focus moves
  to the changed entry).

No entity types, media types or fields. Entries live in the block
configuration (schema `block.settings.interactive_timeline`). Images are
ordinary media entities picked with the County's shared DAM image picker (the
same one as Image with Long Description, Rammer Jammer Panorammer and
Responsive Photo Gallery), so Acquia DAM (Widen) assets work and are stored by
UUID.

## Requirements

- Drupal core ^10.3 || ^11 (SDC is in core).
- Core modules: filter, media, image.
- Image picker: with Entity Browser and the DAM Images view, the shared
  `meck_dam_image_modal_browser` entity browser ("Add media", "Select image").
  Without them, or when the setting below is "Media Library", the Media
  Library picker is used (an autocomplete without Media Library).
- Optional: `acquia_dam` (Widen images are listed first in the picker).
  Embed mode and "Download and sync assets" both work.
- The intro and "more" text use any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.
- Image styles `wide` and `large` (core standard profile).

## Acquia DAM (Widen) images

Acquia DAM image media work with **"Download and sync assets" on or off**.
Embed mode (off, the Acquia DAM default) has no local file, so the image
loads from the Widen CDN through Acquia DAM's own `acquia-dam://` stream
wrapper, sized with Widen's `w=` parameter to the image style widths. The
module looks for an image in this order:

1. A local image file that really exists (core Image media, or Acquia DAM
   with downloading on).
2. For Acquia DAM image media (source `acquia_dam_asset:image`), the Widen
   CDN.
3. The media thumbnail.

A media item with none of these is left out (no broken image) and a warning
is logged under the module name in **Reports > Recent log messages**. Alt
text is never empty. It comes from the Acquia DAM "Alt text" field, then the image alt, then the media
name without its file extension (logged). The picker offers every image
media type it detects, Acquia DAM types first. Blocks are re-rendered when
Acquia DAM syncs a new asset version (cache tag `acquia-dam-asset:ID`).

## Images only in the DAM picker (1.0.9)

The "Add media" pop-up lists and accepts images only:

- **Listing.** `interactive_timeline_views_pre_view()` calls
  `DamBrowserPicker::filterBrowserView()`. While the
  `meck_dam_image_modal_browser` pop-up is open (route
  `entity_browser.meck_dam_image_modal_browser`, or `views.ajax` paging
  from it), each of the browser's views on `media_field_data` gets a media
  type filter. Other views, other entity browsers and the Media Library are
  not touched, so the Document list and Project status tracker pickers
  still list PDFs.
- **Which types.** The `bundles` option of `DamBrowserPicker::element()`
  ("allowed media type ids"; empty means every image media type) is stored
  in the pop-up's widget context as `meck_dam_bundles`. Unknown ids are
  dropped; with none left it falls back to
  `DamBrowserPicker::imageMediaTypeIds()` (core Image source,
  `acquia_dam_asset:image`, or a source whose field is an image field).
  This block passes every image media type on the site (`TimelineData::imageMediaTypes()`).
- **Selection check.** `DamBrowserPicker::validateBrowserSelection()` runs
  on the pop-up form and refuses any pick that is not one of those types
  (also forged or stale picks from an old tab), with an error on the
  selection list. The field's own check repeats it when the form is saved.
- After upload: `drush updb -y && drush cr` (no update hook).

## Remote DAM view (1.0.10)

On the County site the DAM Images view (`acquia_dam_asset_entity_browser`)
is a remote Acquia DAM view (base table `acquia_dam_assets`). Its rows come
from the DAM search API, so a media type filter can't reach it. Inside the
`meck_dam_image_modal_browser` pop-up only:

- **Search.** `interactive_timeline_views_pre_execute()` calls
  `DamBrowserPicker::alterRemoteQuery()`, which adds one condition to the
  remote query (group `meck_dam_types`), built from each allowed media
  type's `acquia_dam_asset:*` source definition: `asset_search_key`
  (default `ft`) and `asset_search_value`. For Acquia DAM: Image that is
  `ft:(image)` in the search sent to the DAM. It is the same call acquia_dam's
  "File type" contextual filter makes, and it is added at run time, so the
  view needs no change. Search text typed in the pop-up still works
  (`budget ft:(image) …`).
- **Rows.** `interactive_timeline_views_post_execute()` drops any row that is not an allowed
  type (safety net). The pop-up skips the Views results cache.
- **Picks.** A row is `media:<DAM asset id>`. The pop-up's check finds the
  asset's type (imported media item, else the DAM) and refuses non-images.
- Not changed: views on `media_field_data` (filtered as in 1.0.9), other
  entity browsers, other views and the Media Library, so the Document list
  and Project status tracker pickers still list PDFs.
- Tested on local Drupal 10.6 and 11.4 with a remote view like the site's and
  a mocked DAM API. Not tested against the real Acquia DAM, and the site's own
  select field plugin (`meck_dam_entity_browser_select`) was not available.

To confirm on a site (read only), see the Drush checks in the guide.

## Install

1. Copy `interactive_timeline` to `web/modules/custom/`.
2. `drush en interactive_timeline -y && drush cr` (upgrading: `drush updb -y && drush cr`).
3. Optional: choose the picker at **Configuration > Media > Interactive
   Timeline** (`/admin/config/media/interactive-timeline`, setting
   `interactive_timeline.settings:picker_browser`, default
   `meck_dam_image_modal_browser`; empty = Media Library).

The module creates the shared `meck_dam_image_modal_browser` entity browser
when it does not exist yet (copying the widgets of the site's
`rjsf_dam_image_browser`, or from `config/optional`), exactly like the other
County components; an existing browser is left unchanged.

## Editor steps

1. Layout Builder: **Add block > Interactive timeline**. Leave **Display
   title** unticked; use the **Heading** field instead.
2. **Display**:
   - Heading, Show heading, Heading level (h2/h3/h4; entry titles use the
     next level down).
   - Intro (Basic HTML).
   - Layout:
     - **Vertical**: entries alternate along a line that fills as you
       scroll. It becomes one column with the line on the left when the
       block is narrower than 640 px.
     - **Horizontal**: a year picker shows one entry at a time. Below 640 px
       and without JavaScript it is a stacked list.
   - Collapse "more" text behind a Read more footer row at the bottom of
     each card (vertical only).
   - Animate (scroll reveal, line fill, pulse, slide fade). It is skipped
     for visitors who ask for reduced motion.
   - Background: Faded purple, White or None.
3. **Entries** (2 to 30):
   - **Date label** (required). Keep it short: "1927", "Spring 2024".
   - **Machine date** (optional, `YYYY`, `YYYY-MM` or `YYYY-MM-DD`) for the
     `<time datetime>`. A 4-digit year label is used when this is empty.
   - **Title** (required). **Summary** and **More** are formatted text (CKEditor 5; Full HTML or any format the editor may use). Summary is always visible; keep it to one or two sentences.
   - **Image (optional)**: **Add media** opens the DAM image pop-up (pick one
     card, then **Select image**). The field then shows "1 image selected.",
     a thumbnail, the image name and **Remove** ("Remove <image name>").
     Picking another image replaces it. The alt text comes from the media item
     (Acquia DAM alt text first). Add a caption only if there is an image.
   - Link text and URL (both or neither; `/`, `#`, `https://`, `http://`,
     `mailto:` and `tel:` only).
4. The preview shows editor notes (never shown to visitors) for a missing
   heading, fewer than 2 entries and very long date labels.

## Title settings (HeadingSettingsTrait)

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Timeline heading | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: entry titles are one level below the timeline heading (capped at H6). With "Show heading" off, a visually hidden "Timeline" heading at the chosen level is kept, so entries are still one level below it.
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`).
Heading CSS comes from the shared `meck_component_base/heading` library, a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `interactive_timeline.heading_settings`.

## Accessibility

See `WCAG-2.1-AA-report.md`. Summary:

- The section is labelled by its heading, and entries are an ordered list
  in date order.
- Horizontal mode:
  - Date buttons use `aria-current` and a roving tabindex.
  - Keys: Left/Right/Up/Down, Home and End.
  - Previous/Next buttons use `aria-disabled` at the ends.
  - Hidden slides are `inert`.
  - A polite live region announces "DATE: title. Entry i of n."
- All content is in the HTML. Without JavaScript or with reduced motion,
  every entry and its "more" text is visible.

## Known issues

- Horizontal mode is not a true carousel: it never auto-advances (WCAG
  2.2.2).
- The dates control relies on JavaScript. Without it, visitors get the full
  stacked list instead.
- phpcs (Drupal/DrupalPractice) reports style-only items: long array lines,
  and labels passed to `t()` from the spec class.

## Theme-independent colors and type (1.1.1)

<!-- theme-independent 1.1.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.6)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background picker offers every visible palette group; a palette pick
  renders as itl--bg-palette with an inline --meck-block-bg (before 1.1.0
  such a value would have failed).
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .itl resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
