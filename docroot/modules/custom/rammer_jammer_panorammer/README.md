# Rammer Jammer Panorammer

Current version: 1.2.3 (Nov. 1, 2026).

An accessible, responsive panoramic / 360° image viewer for Drupal 10.3+ and 11.

It ships as a small module that provides:

* a **Single Directory Component** (SDC), `rammer_jammer_panorammer:panorammer`, usable from any Twig template, and
* an **image field formatter**, *Rammer Jammer Panorammer (360 viewer)*, which renders that component for image fields, and
* a **media reference formatter** with the same name, for entity reference fields that point at media. It works with your existing media types: **Acquia DAM (Widen) images with "Download and sync assets"** and core **Image** media. The module does not add any media types.

The viewer is powered by [Pannellum](https://pannellum.org/) 2.5.6, which is vendored in `libraries/pannellum/`. Nothing is loaded from a CDN at runtime.

## Requirements

* Drupal `^10.3 || ^11`. SDC is part of core and stable from 10.3, so you do not need the experimental `sdc` module. On Drupal 10.1 or 10.2 you would also have to enable core's experimental `sdc` module and change `core_version_requirement` yourself. That setup is unsupported and untested.
* Core `image` module (it is enabled by the Standard profile). The media reference formatter also needs core `media` (and `media_library` for the picker); for Widen, the drupal.org `acquia_dam` module with download and sync. These are optional, and the module does not depend on them.
* For the **Layout Builder / Block layout block**, core `media` is needed. To get the Media Library picker in the block form, also install the contrib module [Media Library Form Element](https://www.drupal.org/project/media_library_form_element) (`drupal/media_library_form_element`, tested with 2.1.5). Without it the block falls back to a plain autocomplete field. Neither Drupal 10 nor 11 core has a Media Library form element for use outside fields.
* Images must be **equirectangular** (2:1 for a full 360 × 180° sphere) or a partial panorama. Because the image is used as a WebGL texture it has to be same-origin or served with CORS headers. Files in `public://` are fine.

## Installation (no Composer)

1. Copy the `rammer_jammer_panorammer` folder to `web/modules/custom/rammer_jammer_panorammer`.
2. Enable it with **Extend → Rammer Jammer Panorammer → Install**, or with `drush en rammer_jammer_panorammer`.
3. Clear caches (`drush cr`).

Enabling the module also installs an optional image style, **Panorama 360 (4096 wide)** (`panorammer_4096`). Use it so phones are not sent originals that are larger than their WebGL texture limit.

### Option A: image field formatter

1. Go to **Structure → Content types → (type) → Manage display**.
2. For an image field, choose **Rammer Jammer Panorammer (360 viewer)**.
3. Click the gear to configure the following:
   * **Panorama image style.** `Panorama 360 (4096 wide)` is recommended.
   * **Preview / fallback image style.** A smaller image shown while the viewer loads and to visitors without JavaScript or WebGL.
   * **Panorama type**, plus the angles of view for partial panoramas.
   * Initial yaw, pitch and field of view.
   * **Auto-rotation speed.** 0 turns it off.
   * Whether the viewer loads automatically, whether control buttons are shown, and the aspect ratio.
   * **Show the image "Title" text as a visible description.** Turn on the *Title* field in the image field's settings so editors can write a long description.

The image's **Alt** text becomes the accessible name of the viewer. Make the Alt field required on panorama fields.

### Option B: media reference field (Media Library, Widen / core Image)

Use this when panoramas live in the Media Library. The formatter works with any media type whose image is **stored locally**:

* core **Image** media (the source field, for example `field_media_image`), and
* **Acquia DAM (Widen) image** media with *Download and sync assets* turned on. The formatter reads the downloaded copy in the `acquia_dam_managed_image` field (see *Using with Widen / Acquia DAM* below).

The formatter is only offered on media reference fields that can reference at least one such media type. Other DAM asset types (video, PDF, documents and so on) and core Document or Video media do not qualify.

Set it up once per content type:

1. **Structure → Content types → (type) → Manage fields → Create a new field** (or re-use one). Choose *Media*. Name it something editors will understand, such as **Panorama (360°)**.
2. In the field settings, under **Media type**, tick only the image type you use for panoramas (for example *Acquia DAM: Image*). Panoramas are just images, so a separate media type is not needed.
3. **Manage form display:** set the widget to **Media library**.
4. **Manage display:** set the format to **Rammer Jammer Panorammer (360 viewer)**. Click the gear. The settings are the same as in Option A, plus:
   * **Show a visible description** and **Description source**: either the image *Title*, or a text field on the media type (for Widen, see below).
   * **Show the media name as a visible caption.**
   * **When a media item has no local image file**: show the media thumbnail as a still image (the default), or show nothing. Either way a warning is logged under *Reports → Recent log messages* (channel `rammer_jammer_panorammer`).

**How editors tell panoramas apart from normal photos.** The viewer is applied per field, not per image. Normal image and media fields on the content type keep their usual display (for example *Rendered entity* or *Thumbnail*), so ordinary Widen photos look the same as before. Only items placed in the dedicated **Panorama (360°)** field open in the viewer. Use the field's help text to say so, for example: *"Pick an equirectangular (2:1) 360° image. Normal photos go in the Image field."* If your DAM has a panorama keyword or category, editors can also filter the Media Library by it.

**Editor workflow**

1. Edit or add content and find the **Panorama (360°)** field.
2. Press **Add media**. The Media Library opens. For Widen, it lists your DAM assets; you can search or filter by category.
3. Tick the panorama and press **Insert selected**.
4. Save. The page shows the interactive 360° viewer. Its accessible name is the image's alt text, and the description appears under it.

**Caching and access.** The output carries the cache tags of the media item, its file and the image styles, so editing, re-syncing or unpublishing the media refreshes pages that use it. Media the visitor may not view (for example unpublished items) and files they may not download are left out.

### Option C: from Twig (theme templates, custom block types, Paragraphs…)

```twig
{{ include('rammer_jammer_panorammer:panorammer', {
  src: file_url(node.field_pano.entity.fileuri),
  alt: node.field_pano.alt,
  description: 'The main lobby, with the information desk on the left and elevators ahead.',
  caption: 'Government Center lobby',
  attribution: 'Photo: Jane Doe, CC BY 4.0',
  type: 'equirectangular',
  yaw: 0,
  pitch: 0,
  hfov: 100,
  auto_rotate: -2,
  auto_load: true,
  show_controls: true,
  aspect_ratio: '16 / 9',
}, with_context = false) }}
```

`{% embed 'rammer_jammer_panorammer:panorammer' with {...} only %}{% endembed %}` also works. If you would rather keep the component in your theme, copy `components/panorammer/` into your theme's `components/` directory, change the namespace to `yourtheme:panorammer`, and keep the `rammer_jammer_panorammer/pannellum` library dependency. Otherwise, vendor Pannellum into the theme as well.

You can also use a render array:

```php
$build['pano'] = [
  '#type' => 'component',
  '#component' => 'rammer_jammer_panorammer:panorammer',
  '#props' => ['src' => $url, 'alt' => $alt, 'type' => 'partial', 'haov' => 360, 'vaov' => 147],
];
```

### Option D: Layout Builder block (no content field needed)

The module provides a block called **Rammer Jammer Panorammer (360 viewer)** in the **Mecklenburg Components** category. Use it to put a panorama on a page without adding a field to the content type.

**Before you start:** a site builder needs to enable Layout Builder for the content type (Structure → Content types → *type* → Manage display → "Use Layout Builder", plus "Allow each content item to have its layout customized" if editors should change single pages). The panorama must already exist as an image media item: core **Image** media, or Widen / Acquia DAM image media set to "Download and sync assets". No special media type is needed.

**Steps for editors:**

1. Open the page and choose **Layout** (or, for every page of that type, use **Manage layout** on Manage display).
2. Choose **Add section** if needed, then pick a layout (one, two, three or four columns).
3. In the column where the panorama should go, choose **Add block**.
4. In the side panel, type `panor` in the filter box, then choose **Rammer Jammer Panorammer (360 viewer)**.
5. Give the block a title (admin label). To show a heading above the panorama, open **Title and heading** and fill in **Title**, then pick the **Heading level** that fits the page outline (see “Title and heading” below). Leave it empty for no heading.
6. Under **Panorama**, choose **Add media**. In the DAM picker, tick the panorama, then **Select image**. Embed-mode DAM images are used; the viewer loads a 4096-wide JPEG from the DAM CDN. An image already saved on the block, including a local file, keeps working.
7. Optional: fill in **Accessible label** (the name screen readers announce) and **Description** (shown under the viewer). If the same panorama appears more than once on a page, give each block its own label, for example "Cathedral nave, left column".
8. Optional: open **Viewer settings** to change the image style, starting view, auto-rotation, controls and aspect ratio. These are the same settings as the field formatters.
9. Choose **Add block**, then **Save layout**.

**Notes:**

* The block stores the media item's UUID. That means the layout (or block config) export holds `media_uuid` plus a content dependency such as `media:acquia_dam_image_asset:<uuid>`. When you deploy config to another site, the same media item has to exist there too.
* The viewer is shown only to people who may view the media item. If the media item is unpublished or deleted, the block shows nothing. Changes to the media, file or image style clear the cache automatically.
* The viewer fills its column and works in narrow columns: the controls wrap onto extra rows. On phones the Layout Builder columns stack, so each viewer takes the full width. In a 25% column on a desktop the viewer can be quite small (about 90 to 130 px wide at 1280 px). Use it there only if that size is enough.
* Several viewers on one page each get a unique ID. If two of them would have the same accessible name, the script adds " (2)", " (3)" and so on, so that each landmark name is unique. Setting your own accessible labels is still better.
* The same block also works in the regular **Block layout** (Structure → Block layout → Place block), for example in Olivero's "Content below" region.

## DAM images only (1.2.7)

The block form offers only the DAM image browser
(`meck_dam_image_modal_browser`). There is no Media Library choice. A block
saved by an older version may still contain `image_source`; saving the block
drops that key. Media already stored on the block, including a core Image
file, still renders.

Embed-mode Acquia DAM images have no local file. The viewer asks Acquia DAM's
`acquia-dam://` stream wrapper (or the asset's original embed metadata) for
the remote URL, then requests the JPEG rendition at 4096×2048. Pannellum loads
it with `crossOrigin: anonymous`. If the media type uses "Download and sync
assets", the local file is used instead.

## Image picker (DAM entity browser) (1.2.0)

The block form uses the same DAM picker as the Responsive Photo Gallery
block: **Add media** opens the `meck_dam_image_modal_browser` entity
browser (the DAM Images view, button **Select image**) in a dialog over the
Layout Builder sidebar. The picked image shows as one row (thumbnail, name,
**Remove**); picking another image replaces it. The pop-up lists Acquia DAM images, including embed-mode images. An image already saved on the block is kept. Alt text: the block's **Accessible label**, else the media item's alt text, else the media name.

- **Settings:** `/admin/config/media/rammer-jammer-panorammer` → **Image picker in the block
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
- **Update hook:** `rammer_jammer_panorammer_update_10102` creates the setting and installs the browser if
  missing. After upload: `drush updb`, `drush cr`.
- **Saved blocks:** unchanged. The block still stores the media UUID;
  saved blocks open in the picker with their image.

## Images only in the DAM picker (1.2.2)

The "Add media" pop-up lists and accepts images only:

- **Listing.** `rammer_jammer_panorammer_views_pre_view()` calls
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
  This block passes only image media types with a local image file (`localImageMediaTypes()`: core Image, or Acquia DAM: Image with "Download and sync assets" on). In DAM embed mode, DAM images are no longer listed; before, they were listed but refused when the block was saved.
- **Selection check.** `DamBrowserPicker::validateBrowserSelection()` runs
  on the pop-up form and refuses any pick that is not one of those types
  (also forged or stale picks from an old tab), with an error on the
  selection list. The field's own check repeats it when the form is saved.
- After upload: `drush updb -y && drush cr` (no update hook).

## Remote DAM view (1.2.3)

On the County site the DAM Images view (`acquia_dam_asset_entity_browser`)
is a remote Acquia DAM view (base table `acquia_dam_assets`). Its rows come
from the DAM search API, so a media type filter can't reach it. Inside the
`meck_dam_image_modal_browser` pop-up only:

- **Search.** `rammer_jammer_panorammer_views_pre_execute()` calls
  `DamBrowserPicker::alterRemoteQuery()`, which adds one condition to the
  remote query (group `meck_dam_types`), built from each allowed media
  type's `acquia_dam_asset:*` source definition: `asset_search_key`
  (default `ft`) and `asset_search_value`. For Acquia DAM: Image that is
  `ft:(image)` in the search sent to the DAM. It is the same call acquia_dam's
  "File type" contextual filter makes, and it is added at run time, so the
  view needs no change. Search text typed in the pop-up still works
  (`budget ft:(image) …`).
- **Rows.** `rammer_jammer_panorammer_views_post_execute()` drops any row that is not an allowed
  type (safety net). The pop-up skips the Views results cache.
- **Picks.** A row is `media:<DAM asset id>`. The pop-up's check finds the
  asset's type (imported media item, else the DAM) and refuses non-images.
- Not changed: views on `media_field_data` (filtered as in 1.2.2), other
  entity browsers, other views and the Media Library, so the Document list
  and Project status tracker pickers still list PDFs.
- **This block:** the panorama needs a local image file, so with Acquia DAM
  in embed mode no DAM type is allowed and the remote DAM list is empty
  (core Image media are not in a remote DAM view). With "Download and
  sync assets" on, DAM images are listed.

- Tested on local Drupal 10.6 and 11.4 with a remote view like the site's and
  a mocked DAM API. Not tested against the real Acquia DAM, and the site's own
  select field plugin (`meck_dam_entity_browser_select`) was not available.

To confirm on a site (read only), see the Drush checks in the guide.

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
module attaches a small fallback stylesheet (`rammer_jammer_panorammer/heading_fallback`).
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

## Using with Widen / Acquia DAM

Tested against the drupal.org `acquia_dam` module 1.1.19 on Drupal 10.6 and 11.4. The Widen API was mocked; see *What was tested* below.

**Requirements**

* The Widen image media type (`acquia_dam_image_asset`, *Acquia DAM: Image*) must have **Download and sync assets** turned on (**Structure → Media types → Acquia DAM: Image → Download and sync assets**). Acquia DAM then saves the original into Drupal's file system (by default `public://dam/<external id>/`) and keeps it in the `acquia_dam_managed_image` image field. The viewer uses that local copy because WebGL needs a same-origin image.
* In **embed mode** (download off) there is no local file. The item falls back to the media thumbnail, or to nothing, and a warning is logged. To fix it, turn on download and sync and run acquia_dam's *Download and sync* batch for existing assets.
* The `panorammer_4096` image style works on the downloaded file like on any local image. If you use the **private** file scheme for DAM downloads, visitors need file access, which follows normal Drupal file access.

**Alt text and description from Widen metadata**

* **Alt text** comes from acquia_dam's *Alt text* field (`acquia_dam_alt_text`). Map your DAM alt text metadata field to it in the media type's **Field mapping**. If it is empty, the alt typed on the managed image is used. As a last resort the media name without its extension is used, which is the same fallback acquia_dam uses. That is almost never a good text alternative, so a warning is logged.
* **Description.** acquia_dam copies the *media name* into the image Title, so the Title is not used as a description when it only repeats the name. To show the DAM description:
  1. Add a plain text field, for example *Description (from DAM)*, to the Acquia DAM: Image media type.
  2. Map the DAM *Description* metadata to it under **Field mapping**.
  3. Choose that field as the **Description source** in the formatter settings.

**What was tested, and what you need to check on your site**

* Real acquia_dam 1.1.19 code was used for media creation, version and metadata lookups, the download and sync into `acquia_dam_managed_image`, the thumbnails, the field mapping and the Media Library DAM tab (search and select).
* The **Widen HTTP API and CDN were mocked** with a test-only Guzzle middleware (not shipped in this module) that serves fixture JSON modelled on acquia_dam's own test fixtures, plus local sample images.
* On your site, please verify:
  * the asset downloads with your real Widen account;
  * your metadata field names for the alt text and description mappings;
  * very large originals (consider a 4096-wide style);
  * private file scheme, if you use it;
  * behaviour when an asset expires in Widen (acquia_dam unpublishes the media, so the viewer disappears for anonymous users).

## Upgrading from an earlier build

From 1.0.x to 1.1.0, replace the code and run `drush updb` (then `drush cr`). Update 10101 adds the empty “Title and heading” settings to every Panorammer block and to both field formatters, so pages look the same. A block whose core title was displayed gets that text as its heading (H2, as core printed it) and the core title is hidden, so the text appears once. It covers the block layout, view displays and Layout Builder defaults and overrides.

## Props reference

| Prop | Type | Default | Notes |
|---|---|---|---|
| `src` | string, **required** | none | URL of the panorama image. |
| `alt` | string, **required** | none | Short text alternative. Used as the accessible name and as the fallback image's `alt`. |
| `description` | string | none | Long description, shown visibly under the viewer and linked to it with `aria-describedby`. |
| `caption` | string | none | Visible caption. |
| `attribution` | string | none | Credit or license line. |
| `type` | `equirectangular` \| `partial` | `equirectangular` | Use `partial` when the image covers less than 360 × 180°. |
| `haov` | number 1–360 | 360 | Horizontal angle of view. Partial panoramas only. |
| `vaov` | number 1–180 | 180 | Vertical angle of view. Partial panoramas only. For a 360° strip, use 360 × height ÷ width. |
| `v_offset` | number −90–90 | 0 | Vertical offset of the horizon. Partial panoramas only. |
| `yaw` | number −180–180 | 0 | Initial heading. |
| `pitch` | number −90–90 | 0 | Initial tilt. |
| `hfov` | number 30–120 | 100 | Initial horizontal field of view. A smaller value is more zoomed in. |
| `auto_rotate` | number −30–30 | 0 | Degrees per second. 0 turns it off and a negative value rotates clockwise. |
| `auto_load` | boolean | true | When false, a **Load interactive 360° view** button is shown and the image is only downloaded when it is pressed. |
| `show_controls` | boolean | true | Shows the accessible button toolbar. The keyboard always works. The pause/play button is always shown when `auto_rotate` is not 0. |
| `aspect_ratio` | string, e.g. `16 / 9` | `16 / 9` | Validated by a pattern. On screens narrower than 30em the ratio is 4 / 3; override it with `--rjp-mobile-aspect-ratio`. |
| `height` | string, e.g. `480px`, `60vh` | none | A fixed height that overrides the aspect ratio. Validated by a pattern. |
| `preview` | string | `src` | A smaller image shown while loading and as the no-JS fallback. |
| `id` | string | auto | Base HTML id. Made unique with `clean_unique_id`. |
| `attributes` | Attribute | none | Extra wrapper attributes. |

Drupal validates props against the JSON schema in `panorammer.component.yml` when PHP assertions are enabled, which is typical on development sites. Production sites skip this check.

### CSS custom properties

`--rjp-focus-color` (#003a8c) and `--rjp-focus-contrast` (#fff). These two must stay at 9:1 or more against each other, so that one of them is always 3:1 or more against any background (WCAG technique C40). Also, `--rjp-btn-bg`, `--rjp-btn-fg`, `--rjp-btn-hover-bg`, `--rjp-max-height` (85svh), `--rjp-mobile-aspect-ratio` (4 / 3).

### JavaScript

The behavior is `Drupal.behaviors.rammerJammerPanorammer` and uses `once('rammer-jammer-panorammer', …)`. Viewers are destroyed when behaviors are detached with the `unload` trigger.

* `Drupal.Panorammer.get(element)` returns the instance. Its `.viewer` property is the Pannellum viewer API.
* A `panorammer:load` event bubbles from the wrapper when the panorama has loaded.

## Accessibility notes (WCAG 2.1 AA)

What the component does:

* **Region and name.** The wrapper is a `role="region"` with `aria-roledescription="panorama viewer"` and `aria-label` set to the alt text, so it appears as a named landmark.
* **Keyboard operable (2.1.1).** The viewport is focusable (`tabindex="0"`) and has `role="application"`, so screen readers in browse mode pass the arrow keys to it. Its name is "Interactive view: *alt*", and `aria-describedby` points to the visible keyboard instructions and the long description. When it has focus:
  * **Arrow keys** or **W A S D** look around.
  * **+** / **=** or **Shift** zoom in.
  * **−** or **Ctrl** zoom out.
  * **Home** resets the view.
* **Buttons for every gesture (2.5.1).** Native `<button>`s cover look left, right, up and down, zoom in and out, reset, pause/play, and full screen. Each has a text name (visually hidden text, icons are `aria-hidden`) and is at least 44 × 44 px. Results are announced in a polite `role="status"` live region, for example "Heading 330°, tilt 0°, zoom 100°." or "Auto-rotation paused."
* **Pause, Stop, Hide (2.2.2).** When `auto_rotate` is set, a pause/play button is always rendered, and its label changes between "Pause auto-rotation" and "Play auto-rotation". Any interaction also stops rotation, and the module never restarts it on its own.
* **Reduced motion (2.3.3 best practice).** With `prefers-reduced-motion: reduce`, auto-rotation does not start, button moves jump instead of animating, and CSS transitions and animations are off. A status message explains this, and the visitor can still choose Play.
* **Focus visible (2.4.7).** A two-tone focus ring (dark blue #003a8c and white, 10.6:1 against each other) is drawn over the WebGL canvas, so it shows on light or dark imagery. Buttons get a 3 px outline with an offset. Windows High Contrast (`forced-colors`) is supported.
* **Text alternative (1.1.1).** Alt text is required. The optional long description is visible to everyone. Without JavaScript, or when WebGL or the image fails, a plain `<img>` of the flat panorama with the same alt text is shown and the controls stay hidden. Errors are announced.
* **No scroll hijacking.** The mouse wheel scrolls the page and does not zoom the viewer. Zoom with the buttons, the keyboard or a pinch.
* **Reflow (1.4.10).** The viewer is fluid down to 320 px wide, and the toolbar wraps.

Things to check on your own site:

* Write meaningful alt text and a long description. For complex scenes, the description is the real equivalent for blind users.
* Check toolbar contrast if you restyle the component through the custom properties.
* `role="application"` changes how screen readers behave. Test with NVDA, JAWS and VoiceOver on your target browsers. The automated tests (axe-core) can't judge how understandable it is.
* On iPhone, where the Fullscreen API is not available for elements, the full screen button is hidden.

### 1.2.2 retest: DAM picker images only (Nov. 1, 2026)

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

### 1.2.3 retest: remote DAM view (Nov. 1, 2026)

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

## Licenses

* Module code: GPL-2.0-or-later, the same as Drupal.
* Pannellum 2.5.6: MIT License, Copyright (c) 2011–2019 Matthew Petroff. See `libraries/pannellum/LICENSE.txt` and <https://github.com/mpetroff/pannellum>. Unmodified `pannellum.js` and `pannellum.css` from the 2.5.6 release zip.
