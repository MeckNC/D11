# Image with Long Description

Current version: 1.1.3 (Nov. 1, 2026).

A Layout Builder block for charts, maps, diagrams and infographics. It shows
one image with short alt text, a caption, and a full text description (with
an optional data table) in an expandable panel. The panel is a native HTML
`<details>` element, so it works without JavaScript and with the keyboard.

- Block: **Image with long description** (plugin `image_long_description`,
  category Mecklenburg Components).
- Component: `image_long_description:image-long-description` (SDC).
- No JavaScript, no fields, no new entity or media types.

## Data source (still to connect)

There is no outside feed. Images come from **Acquia DAM (Widen)** through
the `acquia_dam` Media Library, or from core image media. The description
and table are typed in by the editor, using the figures from the department
that owns the chart (for example the Library's annual visits report).
Everything in the test pages and screenshots is fictional **EXAMPLE** data.

## Requirements

- Drupal ^10.3 || ^11, core Layout Builder, Media, Media Library, Image,
  Filter.
- Optional: Acquia DAM (`acquia_dam`). Embed mode ("Download and sync
  assets" off) is supported and was tested.

## Install

1. Copy `image_long_description` to `modules/custom/`.
2. `drush en image_long_description && drush cr`.
3. Layout Builder > Add block > **Image with long description**.

## Editor steps

1. **Title and intro**: optional Title (with heading settings), tag and
   intro.
2. **Image**: choose **Add media**, tick the image in the DAM picker and
   press **Select image** (with the Media Library fallback, pick "Acquia
   DAM" in the source list for Widen assets). Optional image title (shown as a
   heading one level below the block title), short alternative text and
   caption.
   - Short alternative text replaces the media item's alt text in this
     block only. Keep it to a sentence: what the image is, its main point,
     and "Full description below."
3. **Long description** (required): the button text (default "Text
   description of this image"), the description itself, and "Show the
   description open when the page loads".
4. **Data table (optional)**: a table title and the data. Choose an .xlsx,
   .xls or .csv file (read in the browser, never uploaded) or copy the cells
   in Excel or Google Sheets and paste them into the box (1.1.6). The first
   row is the column headings and the first column labels each row. Text
   with `|` between cells (the format before 1.1.6) still works.

   Columns where every value is a number (including "Up 22%", "$1,200",
   "15%") are right-aligned. Up to 10 columns and 100 rows.
5. **Display**: footnote, background and accent color.

Validation: the image and long description are required; every table line
must have the same number of cells as the headings line, headings and row
labels need text, and a table needs a title. Errors are listed at the top
and the fields are marked `aria-invalid`.

Editor-only notes in the Layout Builder preview (visitors never see them):
the block is using the media item's own alt text; the short alt text is
long (over 150 characters); the selected image no longer exists.

## Image picker (DAM entity browser) (1.1.0)

The block form uses the same DAM picker as the Responsive Photo Gallery
block: **Add media** opens the `meck_dam_image_modal_browser` entity
browser (the DAM Images view, button **Select image**) in a dialog over the
Layout Builder sidebar. The picked image shows as a small card (thumbnail,
then name, then **Remove**; side by side in a wide form); picking another
image replaces it. Alt text comes from the media item unless **Short alternative text** is filled in.

- **Settings:** `/admin/config/media/image-long-description` → **Image picker in the block
  form**: the browser, or "Media Library".
- **Fallbacks:** if Entity Browser is off, the browser or its view is
  missing or disabled, or the setting is "Media Library", the block uses the
  Media Library picker as before; without `media_library_form_element`, the
  autocomplete field.
- **Installs on its own:** the module carries its own copy of the picker
  and the optional browser config (no dependency on responsive_photo_gallery
  or Entity Browser). On install the browser's widgets are copied from the
  site's `rjsf_dam_image_browser` (as the photo gallery does), or the YAML is
  installed if neither browser exists; an existing
  `meck_dam_image_modal_browser` keeps its id, uuid and modal display. When
  Entity Browser, RJSF Entity Browser, meck_dam or Views is enabled later, a
  missing browser is created.
- **Update hook:** `image_long_description_update_10101` creates the setting and installs the browser if
  missing. After upload: `drush updb`, `drush cr`.
- **Saved blocks:** unchanged. The block still stores the media UUID;
  saved blocks open in the picker with their image.
- **Admin theme for the pop-up (1.1.1):** a route subscriber marks
  `entity_browser.meck_dam_image_modal_browser` as an admin route, so the
  "Add media" page renders in Gin/Claro (editors need "View the
  administration theme"). After upload: `drush cr`.

## Images only in the DAM picker (1.1.2)

The "Add media" pop-up lists and accepts images only:

- **Listing.** `image_long_description_views_pre_view()` calls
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
  This block passes every image media type on the site (`ImageLongDescriptionData::imageMediaTypes()`).
- **Selection check.** `DamBrowserPicker::validateBrowserSelection()` runs
  on the pop-up form and refuses any pick that is not one of those types
  (also forged or stale picks from an old tab), with an error on the
  selection list. The field's own check repeats it when the form is saved.
- After upload: `drush updb -y && drush cr` (no update hook).

## Remote DAM view (1.1.3)

On the County site the DAM Images view (`acquia_dam_asset_entity_browser`)
is a remote Acquia DAM view (base table `acquia_dam_assets`). Its rows come
from the DAM search API, so a media type filter can't reach it. Inside the
`meck_dam_image_modal_browser` pop-up only:

- **Search.** `image_long_description_views_pre_execute()` calls
  `DamBrowserPicker::alterRemoteQuery()`, which adds one condition to the
  remote query (group `meck_dam_types`), built from each allowed media
  type's `acquia_dam_asset:*` source definition: `asset_search_key`
  (default `ft`) and `asset_search_value`. For Acquia DAM: Image that is
  `ft:(image)` in the search sent to the DAM. It is the same call acquia_dam's
  "File type" contextual filter makes, and it is added at run time, so the
  view needs no change. Search text typed in the pop-up still works
  (`budget ft:(image) …`).
- **Rows.** `image_long_description_views_post_execute()` drops any row that is not an allowed
  type (safety net). The pop-up skips the Views results cache.
- **Picks.** A row is `media:<DAM asset id>`. The pop-up's check finds the
  asset's type (imported media item, else the DAM) and refuses non-images.
- Not changed: views on `media_field_data` (filtered as in 1.1.2), other
  entity browsers, other views and the Media Library, so the Document list
  and Project status tracker pickers still list PDFs.
- Tested on local Drupal 10.6 and 11.4 with a remote view like the site's and
  a mocked DAM API. Not tested against the real Acquia DAM, and the site's own
  select field plugin (`meck_dam_entity_browser_select`) was not available.

To confirm on a site (read only), see the Drush checks in the guide.

## Title settings (HeadingSettingsTrait)

The heading text is the Title field. When it is empty, the block's own **Title**
(the first field in the Layout Builder form) is used, unless **No heading** is
checked. So a title typed in either place shows as the heading.

| Setting | Values | Default |
|---|---|---|
| Title | text, optional | empty (no heading, the block is a `div`) |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |
| No heading | checkbox: show no heading even when the Title field is empty | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. The image title is one level
below the block heading (capped at H6). Background uses `colors.bgColor`
(`bg-meckco-color-*`): faded purple, overlay gray, white or none. Accent
uses `colors.primaryColor` and colors the bar on the card, the panel
button edge and (teal) the table header. Heading CSS comes from the shared `meck_component_base/heading` library, a
zero-specificity fallback for sites without the meck theme.

## Acquia DAM (embed mode)

`ImageLongDescriptionMedia` follows the responsive_photo_gallery 1.0.1
pattern:

- It detects `acquia_dam_asset:image` media types and builds Widen CDN URLs
  from the asset (`acquia-dam://` / `embed.widencdn.net`, `w=480` and
  `w=1090` in the srcset), so nothing is downloaded.
- Alt text order: block "Short alternative text", then the DAM alt text,
  then the media item's image alt, then the media name.
- A broken source is skipped and logged. A deleted media item logs a
  warning (`image_long_description` channel) and the description still
  shows without the image.
- Core image media use the `wide` and `large` image styles.

## Accessibility

See `WCAG-2.1-AA-report.md`. In short: short alt text plus an adjacent long
description (1.1.1), a real `<figure>`/`<figcaption>`, a data table with
`<caption>`, `scope="col"` and `scope="row"` headers (1.3.1), a native
`<details>`/`<summary>` toggle (keyboard, screen reader state, no
JavaScript), a focusable scroll region for wide tables, a 48px tall toggle,
3px focus outlines, reduced motion and forced colors support.

## Known issues

- Text inside a chart image gets small on phones. That is why the text
  description and table carry the same information; tell editors to put
  every number in the description or table.
- Closed `<details>` panels do not print their content in most browsers.
  Tick "Show the description open" for pages that are often printed.
- On narrow screens a wide table scrolls sideways inside its own focusable
  region (allowed for data tables under 1.4.10).
- On Olivero, `meckco-heading-*` display sizes lose to the theme's own
  heading sizes (on purpose). The meck theme applies them.
- The meck theme's highlight SCSS styles `text-color-cool-black` but the
  enum value is `text-color-black`, so that highlight shows no bar until
  the theme is fixed.
- Screen readers not tested beyond automated checks.
- phpcs: warnings only (generated code line length, `version` in the info
  file).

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

- Accent picker offers every visible palette group (3:1 on white); a palette
  pick is the ild--accent-block modifier plus an inline --meck-block-accent.
- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .ild resets the block roles; the default purple (accent, table
  header) follows a .meck-colors--{group} section.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
