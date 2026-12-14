# Responsive Photo Gallery

Current version: 1.3.3 (Nov. 1, 2026).

Accessible, responsive photo galleries for Drupal 10.3+ and 11, built as a
Single Directory Component (`responsive_photo_gallery:gallery`).

- **Layouts:** grid, masonry, **Featured (large photo with thumbnails)**
  (`featured_strip`, new in 1.3.0), **Big first tile** (`featured`, the
  pre-1.3 featured layout, unchanged) and carousel.
- **Lightbox:** optional, for every layout except carousel, with a
  **Download full-size** link (on by default).
- **Ways to place a gallery:**
  - a **Layout Builder block** that picks images in the Media Library;
  - a **media field formatter** for multi-value media reference fields;
  - an **image field formatter** for multi-value image fields.
- **Media:** works with the image media types you already have: core
  **Image** media and **Acquia DAM (Widen)** images, whether "Download and
  sync assets" is on or off. The module adds no media types.
- **Code:** vanilla JavaScript, no external libraries. Widen images load from
  the Widen CDN.

## Install (Acquia Cloud IDE)

1. Upload the `responsive_photo_gallery` folder to `docroot/modules/custom/`.
2. The block uses the shared Meck DAM image picker with core Media Library
   and meck_component_base 1.5.10 or later. When the shared picker is
   unavailable, it uses an autocomplete field for comma-separated media names.
3. Enable the module and clear caches:

   ```
   drush en responsive_photo_gallery
   drush cr
   ```

   **Upgrading from 1.0.0:** replace the folder, then run `drush updb` and
   `drush cr`. The update adds the module's settings.

4. Export the configuration so the new image styles are deployed with
   everything else:

   ```
   drush cex
   ```

   The module adds seven image styles (`rpg_square_400/800`,
   `rpg_landscape_480/960`, `rpg_natural_480/960/1600`) from
   `config/optional`.

## Settings: which media types galleries accept

Go to **Configuration > Media > Responsive photo gallery**
(`/admin/config/media/responsive-photo-gallery`, needs the "Administer site
configuration" permission).

- The page lists every image media type the module finds: core Image media,
  Acquia DAM image types (source `acquia_dam_asset:image`) and any other type
  whose source field is an image field.
- Leave every box empty (the default) to accept all of them. New image media
  types are then accepted automatically.
- Tick boxes to limit the Media Library picker to those types.

### How Acquia DAM images are shown

- **"Download and sync assets" off (embed mode, the Acquia DAM default):**
  images load from the Widen CDN. The module asks Acquia DAM for the asset's
  URL (the `acquia-dam://` stream wrapper) and adds Widen's own resize
  options (`w`, `h`, `crop=yes`), sized to match the module's image styles.
  The gallery images, `srcset` and the lightbox image all come from the CDN.
  If the site sends a Content Security Policy, `img-src` must allow
  `https://embed.widencdn.net` (Acquia DAM needs this for its own images too).
- **"Download and sync assets" on:** the module uses the local copy in the
  `acquia_dam_managed_image` field and the normal image styles.
- **Alt text** comes from the media's alt text (Acquia DAM's
  `acquia_dam_alt_text` or the image field), or the block's **Alt text
  override**. Since 1.3.0 the block form **will not save** until every photo
  has one of them. Blocks saved before 1.3.0 that still lack alt text keep
  the old front-end fallback (the media name, without the file extension,
  plus a log warning) until they are edited.
- **Credits** fill in from Widen's **Credit** or **Photographer** metadata
  (a leading "Photo:" / "Credit:" is removed so it isn't doubled). Each photo
  has a **Photo credit** override.

### Missing or broken images

If a media item has no usable image (the file is gone from disk, the DAM asset
was deleted or can't be reached, or there is no asset id), the gallery leaves
it out and writes a warning to **Reports > Recent log messages** (type
`responsive_photo_gallery`) naming the media item. The "When a media item has
no usable image" setting chooses whether the media thumbnail is shown instead
or the item is hidden. Images in formats that image styles can't change (for
example SVG) are shown at their original size.

## Editor steps: Layout Builder block

1. Open the page's **Layout** tab, choose **Add block** in a section, and pick
   **Responsive photo gallery** under **Mecklenburg Components**.
2. Enter the block **Title** (admin label). To show a heading above the
   gallery, open **Title and heading**, fill in **Title** and pick the
   **Heading level** that fits the page outline (see "Title and heading"
   below). That title also names the carousel and lightbox for screen
   readers; without it the block title is used. If you check the core
   **Display title** instead, the block Title becomes the gallery heading;
   the title is never printed twice.
3. Under **Images**, each photo has its own **Choose image** button. The
   shared Meck DAM image picker opens the Media
   Library on the Acquia DAM image tab (only DAM images on a site that has
   Acquia DAM; every image type otherwise). Pick one image and press
   **Insert selected**; the row shows "Selected image: NAME" with **Replace
   image** and **Remove image**. Press **Add another image** for the next
   photo. Closing the dialog returns focus to the button that opened it.
4. To change the order, drag the rows. Keyboard users can press **Show row
   weights** and pick numbers instead (lower numbers come first). Overrides
   move with their image.
5. **Alt text is required.** A yellow warning (shown only to editors) marks
   any photo without alt text. Type an **Alt text override**, fix the alt
   text on the media item (for Acquia DAM images, in Widen), or remove the
   photo. Pressing **Add block** / **Update** with a photo still missing alt
   text is blocked: a summary lists each photo with a link that moves focus
   to its alt text box, and the box is marked invalid.
6. Caption and credit overrides are optional; empty keeps the photo's own
   caption or credit.
   With the shared picker or in autocomplete mode, each photo has the same
   per-row boxes (there are no “one line per image” text boxes). After changing
   the autocomplete list, press **Refresh photo list**.
7. Open **Gallery settings** and choose:
   - the layout (picture cards: Grid, Masonry, Featured (large photo with
     thumbnails), Big first tile, Carousel; arrow keys move between them);
   - **Corner style** (Rounded 12px, default, or Square);
   - whether to show the photo count ("12 photos");
   - columns for narrow, medium and wide containers;
   - the image shape (square or natural);
   - whether to use the lightbox;
   - whether to show captions, and **Photo credits** (under the photo and in
     the overlay, only in the overlay, or don't show);
   - **Add a Download full-size link** in the overlay (on by default);
   - the caption source (a media field such as the mapped DAM Description,
     the image Title, or the media name) and the credit field;
   - the button color (Purple, Teal or Black; the meck theme values
     `primary-color-purple`, `primary-color-teal`, `text-color-black`);
   - for carousels: slides per view, numbered slide buttons, loop, and
     automatic rotation (off by default).
8. Press **Add block**, then **Save layout**.

## Image picker

Since 1.4.6, the gallery uses the shared picker even when
`responsive_photo_gallery.settings:picker_browser` names an available entity
browser. The settings form manages the allowed media types. The module retains
the legacy picker setting, its schema and the entity browser integration for
compatibility.

Saved galleries retain their ordered `media_uuids` and per-photo overrides in
`captions`, `alts` and `credits`. The form loads the saved images and their
overrides.

## Legacy DAM entity browser (1.3.2)

The "Add media" pop-up lists and accepts images only:

- **Listing.** `responsive_photo_gallery_views_pre_view()` calls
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
  This block passes the image types the gallery accepts (`allowedMediaTypes()`: the "Which media types galleries accept" setting, else every image media type).
- **Selection check.** `DamBrowserPicker::validateBrowserSelection()` runs
  on the pop-up form and refuses any pick that is not one of those types
  (also forged or stale picks from an old tab), with an error on the
  selection list. The field's own check repeats it when the form is saved.
- After upload: `drush updb -y && drush cr` (no update hook).

## Remote DAM view (1.3.3)

On the County site the DAM Images view (`acquia_dam_asset_entity_browser`)
is a remote Acquia DAM view (base table `acquia_dam_assets`). Its rows come
from the DAM search API, so a media type filter can't reach it. Inside the
`meck_dam_image_modal_browser` pop-up only:

- **Search.** `responsive_photo_gallery_views_pre_execute()` calls
  `DamBrowserPicker::alterRemoteQuery()`, which adds one condition to the
  remote query (group `meck_dam_types`), built from each allowed media
  type's `acquia_dam_asset:*` source definition: `asset_search_key`
  (default `ft`) and `asset_search_value`. For Acquia DAM: Image that is
  `ft:(image)` in the search sent to the DAM. It is the same call acquia_dam's
  "File type" contextual filter makes, and it is added at run time, so the
  view needs no change. Search text typed in the pop-up still works
  (`budget ft:(image) …`).
- **Rows.** `responsive_photo_gallery_views_post_execute()` drops any row that is not an allowed
  type (safety net). The pop-up skips the Views results cache.
- **Picks.** A row is `media:<DAM asset id>`. The pop-up's check finds the
  asset's type (imported media item, else the DAM) and refuses non-images.
- Not changed: views on `media_field_data` (filtered as in 1.3.2), other
  entity browsers, other views and the Media Library, so the Document list
  and Project status tracker pickers still list PDFs.
- Tested on local Drupal 10.6 and 11.4 with a remote view like the site's and
  a mocked DAM API. Not tested against the real Acquia DAM, and the site's own
  select field plugin (`meck_dam_entity_browser_select`) was not available.

To confirm on a site (read only), see the Drush checks in the guide.

## Editor steps: Photo collection grid (1.7.0)

Needs Meck DAM Collections on the site.

1. In Layout Builder, **Add block → Mecklenburg Components → Photo collection grid**.
2. Optional **Title**, for example "Latest photo collections" (it also names the grid).
3. For each collection (1 to 30; **Add another collection** for more):
   - **Section heading** (optional) starts a group, for example "Events"; the collections after
     it stay in the group until the next section heading.
   - **Acquia DAM collection**: start typing its name and pick it from the list.
   - **Title on the tile** (optional; default: the collection's name).
   - **Cover image** (optional; default: the collection's first photo), picked from Acquia DAM.
   - **Remove this collection when saving** takes a saved collection out.
4. **Display**: tiles per row on wide screens (2–4; phones show 1, tablets 2), photo count,
   photo credits, and a "Download full size" link in the viewer (on by default from 1.7.1).

In the viewer, visitors can click a photo (or **Zoom in**) to zoom in; drag or use the arrow keys
to move around, and click again, **Zoom out** or Esc to go back. While photos download, a progress
ring shows and the photo controls wait until they're in.

To replace the Widen portal on the photos site (node 1), add the block above the embed, pick the
portal's collections in the same order, save, check the page, then remove the embed block.

## Editor steps: field formatters

1. Go to **Structure > Content types > (type) > Manage display > Default**.
2. Set a multi-value media reference field (or image field) to **Responsive
   photo gallery**.
3. Use the gear icon for the same settings as the block, plus an optional
   **Title and heading** shown once above the gallery. Press **Update**, then
   **Save**.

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
module attaches a small fallback stylesheet (`responsive_photo_gallery/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

## Accessibility notes

- **Alt text is required.** The block form can't be saved while any photo
  (Media Library or Widen) has no alt text: per-photo errors link to and focus
  the field, plus a summary. Editors (not visitors) see a warning on the page.
  Old blocks still missing alt text fall back to the media name and log a
  warning until they are edited.
- Captions and credits are real `<figure>`/`<figcaption>` text, never images.
- **Reading order** (1.3.2 / 2.4.3): masonry is a CSS grid filled row by row
  (JavaScript only sets each item's height span), so the DOM order, focus
  order and visual order match, left to right.
- **Carousel** (WAI-ARIA APG pattern):
  - The carousel is a named `region` with `aria-roledescription="carousel"`.
    Each slide is a `group` labelled "N of M".
  - It has Previous/Next buttons and optional numbered slide buttons. Swipe
    works on touch screens, and the arrow keys work when focus is on the
    controls.
  - **Automatic rotation is off by default.** When it is turned on:
    - Pause/Play is the first control in the Tab order.
    - Focus or mouse hover inside the carousel stops rotation, and it starts
      again **only when the user presses Play**. This is stricter than the
      APG, which resumes after hover.
    - With "reduce motion" set in the OS, there is no autoplay and no slide
      animation.
    - `aria-live` is `off` while rotating and `polite` otherwise.
  - Slides that aren't visible are `inert`, so they can't be focused.
- **Lightbox:**
  - It is a native `<dialog>` opened with `showModal()`, so the background is
    inert and focus is trapped.
  - Escape or the named "Close image viewer" button closes it, and focus
    returns to the image that opened it.
  - It has Previous/Next buttons (each shows the caption of the photo it
    goes to), a "Photo N of M" counter (also announced), the caption, the
    credit and an optional Download link whose name includes the file type,
    size and photo. Keyboard (arrow keys) and swipe tips are shown.
  - Widen downloads come from the Widen CDN (another domain), so browsers
    open the full-size image instead of saving it; users can save it from
    there.
  - The page doesn't scroll behind it. It still works at 400% zoom.
- **Focus:** a 3 px `#0050d8` outline with a white ring, so at least one band
  is 3:1 or more on any background.
- **Colours:**
  - Button text is 16.5:1 (purple), 5.3:1 (teal) or 17.2:1 (neutral).
  - Buttons use the site classes: `usa-button usa-button--secondary` for
    Previous, Next and Close, and `usa-button usa-button--outline` for Pause
    and Download. Corners are 12px.
  - Poppy red (`#ef3e3d`) is only an accent: the 4px bar under the overlay
    buttons (4.3:1 next to the dark overlay). It is never a button or label
    background, in any state, even though the meck theme fills
    `usa-button--secondary` with red; the gallery CSS sets the fill instead.
    Overlay buttons are `#1b1b1b` on white (17.2:1), `#dfe1e2` on hover
    (13.1:1).
  - Caption text is 16.2:1 and credit text is 6.3:1 on the `#f6f8f8` caption
    background.
- **Other display modes:**
  - Container queries set the columns from the space the gallery actually
    has, not the window.
  - Forced-colors (Windows High Contrast) mode keeps outlines and borders.
  - Print shows every image, with the controls hidden.
- **No JavaScript:** every image and caption still shows, and lightbox links
  open the large image.
- **Images:** they use `srcset`/`sizes` from the image styles (or Widen CDN
  sizes for Acquia DAM images), `width` and
  `height` (no layout shift), and lazy loading after the first images.

### Known issues outside this module

Automated checks (axe-core) report these in contrib or core, not in this
module:

- `acquia_dam`: the "Select media source" select in the Media Library modal
  has no label (axe `select-name`).
- Core Layout Builder: the "You have unsaved changes" message is inside a
  `contentinfo` landmark (axe landmark rules).
- Core/Claro/Olivero status messages use `role="contentinfo"`, so when the
  required-alt error shows in the Configure block tray axe reports
  `landmark-no-duplicate-contentinfo`. This is core markup for every form
  error in the tray.

The module fixes these in its own form:

- The colour contrast of the Media Library Form Element's buttons in the dark
  sidebar (`css/block-form.css`).
- The `aria-required` that Drupal 10 puts on the picker's fieldset
  (`responsive_photo_gallery.module`).

### Manual testing still needed

Automated testing is not enough to claim conformance. Before going live, test
with real screen readers:

- NVDA with Firefox or Chrome;
- JAWS with Chrome or Edge;
- VoiceOver on macOS Safari and iOS;
- TalkBack on Android.

Also test swipe on real touch devices and the real Acquia DAM picker and
Widen CDN (both were mocked during development).

### 1.3.2 retest: DAM picker images only (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 (Claro pop-up, meck theme CSS
added), Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA tags), at 1280
and 390 px: the "Add media" pop-up on its first page, every AJAX pager page
and the last page, the pop-up after a refused PDF pick, and the block form
after a real image pick. Result: 0 violations. Fixed on the way: tab bar
`ul role="navigation"` (aria-allowed-role, listitem), pager `h4` after the
status `h2` (heading-order), unlabeled checkboxes after AJAX paging (label).
The error is announced as a status message and names the item and its type
(3.3.1). Only images were listed (36 of 36 on Drupal 10, 37 of 37 on
Drupal 11); a forged PDF pick was refused and nothing was added. No overflow
at 390 px. The live run used the Image with Long Description block; the
pop-up, `DamBrowserPicker` and `dam-browser.js` are the same in this module,
and unit checks (`drush scr`) confirmed this module's hook and that a
narrower media type list passed by a block is honored.

### 1.3.3 retest: remote DAM view (Nov. 1, 2026)

Retested on local Drupal 10.6 and 11.4 with a remote DAM view like the
site's (`acquia_dam_assets`, Entity Browser display, select and rendered
entity fields, 12 per page) and a mocked Acquia DAM API (seven images, two
PDFs, one Office file). Chromium with axe-core 4.x (WCAG 2.0/2.1 A and AA
tags), at 1280 and 390 px: the pop-up list, the list after a search, and the
pop-up after a refused PDF pick. Result: 0 violations. Axe flagged one
aria-prohibited-attr item and one color-contrast item as "needs review"; check
them by hand. The DAM was asked for `ft:(image)` only, and only the seven
images were listed ("Displaying 1 - 7 of 7"). No overflow at 390 px. Not
tested: the real Acquia DAM, the site's own select field plugin and a real
pick from the remote list (the sandbox can't load a DAM asset that isn't
imported yet).

## Changes

See `CHANGELOG.md`.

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

- The accent color picker keeps its three theme names and adds every visible
  palette color that reaches 4.5:1 on white (it fills buttons under white
  text); a palette pick is saved as its ref and printed only as an inline
  --meck-block-accent (class rpg--theme-block; hover darkened).
- Saved purple/teal/black render exactly as before.
- The root .rpg resets the block roles; the default purple/teal (accent,
  photo count icon, featured-thumbnail ring and "Now showing" badge) follow
  a .meck-colors--{group} section.
- Small labels use --meck-type-small-size (fallback unchanged).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
