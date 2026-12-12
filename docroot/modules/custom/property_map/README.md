# Property map 1.0.5

A standalone Drupal **^10.3 || ^11** custom module. Editors enter all location and category records inside the block. Layout Builder saves those settings in the host page's layout override/revision; standard block placement saves them in that placement's configuration. No new location content type, View, dataset import or example records are installed.

## Installation (no Composer requirement)

1. Back up the target site under your normal process. Unzip `property_map/` into `web/modules/custom/` (or the equivalent docroot).
2. Enable **Property map** at Extend, or use the site's existing Drush: `drush en property_map -y`, then `drush cr`.
3. Core dependencies: node, Layout Builder, Media Library (and their core dependencies). No contributed library/module is required. Acquia DAM is optional and must already be configured for DAM image selection.
4. Add **Location directory and map** from **Mecklenburg Components** in Layout Builder or standard Block layout.
5. Settings: `/admin/config/content/property-map`. Permission: **Administer property map API settings**. Do not give this permission to untrusted roles.

This standalone 1.0.5 build did not access or deploy to MikeT IDE, a repository or a user computer. Upgrading replaces module code only; do not edit or repurpose existing pages to apply it.

## Upgrade to1.0.5 — exact-opener Escape

This small keyboard-predictability enhancement adds Escape dismissal while focus remains on the exact card/marker that opened its currently open popup. It keeps shouldFocus=false and uses only Google's documented InfoWindow.isOpen/close and existing close-event focus recovery. It consumes only an unhandled, unmodified, noncomposing Escape whose event target and document.activeElement equal that instance's remembered current opener. It never dismisses from stale/other-instance/filter/outside focus or a closed window. Existing inside-popup Escape/Close and programmatic/stale safeguards remain.

This is **not automatically a WCAG violation in1.0.4**: keyboard users already had comparable Close/inside Escape and Tab exit. W3C Keyboard guidance encourages platform conventions without making every deviation a normative failure; No Keyboard Trap is about being able to leave. The added behavior reduces friction without claiming certification. Parent reports1.0.4 real Google inside-popup focus return and initial/AJAX/popup SVG naming passed;1.0.5 exact-opener behavior still requires live acceptance.

Install code only in the same module directory, rebuild Drupal caches and purge stale aggregated/CDN assets; the cloned rig reproduced old behavior until its normal cache rebuild regenerated JS aggregation. No uninstall, update/migration, reseed, layout resave, settings/key change, contrib/theme/sitewide change or directions feature. All CSS/Twig/PHP/loader/native SVG integration remain unchanged from frozen104; no repository/commits/push/deployment was performed.

## Retained upgrade to 1.0.4 — approved native SVG integration and user-close focus

Replace module code only, rebuild caches and purge stale aggregated assets/CDN under the site's process. **Do not uninstall, migrate, reseed, resave/reset layouts or change API settings/keys.** No database update, schema change or new dependency. Parent/site operator installs; this build is not deployed. The approved1.0.3 card CSS/Twig/PHP/data and category-matched trim are byte-identical.

The live site has already approved/switched External Links2.0.5 to its supported SVG mode (`extlink_use_font_awesome=false`), fixing the upstream anchor-name replacement. This package changes no addon settings or contrib/theme code. When installed, its native external-link behavior is invoked narrowly on newly imported cards and constructed popup content, so fetched links receive the same configured SVG/name/target/rel/window cue as initial links. It does not globally reattach Drupal behaviors or reinitialize components. There is **no component optout, custom external flag, duplicate icon, observer or aria-label overwrite repair**. No addon installed: normal standalone same-tab detail links remain; noJS likewise retains honest same-tab links and paging. Site policy determines actual targets/cues; warnings must match navigation.

**Known upstream incompatibility:** Font Awesome mode in extlink2.0.5 (also the inspected3.0.0 source) can replace the visible link name. Do not claim this module fixes contrib's Font Awesome branch. Keep the approved SVG setting; upstream issue3492645/MR73 is not a released2.x fix. Recheck custom theme/icon overrides and future addon upgrades. Native SVG is a named role=img, not decorative by default; hiding it from AT requires equivalent warning text elsewhere. Tooltip text is not a substitute for the location's native name.

A popup keeps its location name and shouldFocus=false. User Escape inside the popup or its public Close event returns to the exact card/marker opener, making an offscreen opener visible only when needed. API/outside map/control/filter/failure/new-selection/detach closure does not steal focus or return to a stale opener. Focus alone never selects. No directions feature or unrelated styling is added. Real Google Escape/Close/AT/touch/live-cascade acceptance remains required after installation; test adapter evidence is not live Google or legal ADA certification.

## Retained1.0.3 — approved compact cards

Replace only the module's `property_map/` directory, then rebuild caches (`drush cr`, or the site's normal cache administration) and purge stale aggregated assets/CDN caches under the site's process. **Do not uninstall, migrate, reseed, resave/reset layouts, change settings or enter new keys.** This release has no update hook or saved-data/schema change. Parent/site operator performs installation; this build was not deployed.

The approved compact design uses12px insets/rounded corners,8px list gaps,16px/22px full description text, a bold underlined sans title and muted address. The6px top trim and the category pin/badge consume the **same existing category color token**. Category number/text and checked “Selected on map” status provide non-color identification. Optional single images remain supported; image/details wrap when needed rather than squeezing or truncating text.

When a marker is available, Tab reaches the card's native action, then its independent title link. Enter/Space on the card action, or clicking non-link card content, selects the pin and opens its details. Focus alone never selects. The action's accessible name is “Show [location] on map”. Title links retain normal pointer/Enter navigation and do not select pins. Pointer text selection, non-primary and modified card clicks do not trigger map selection. The action and title are siblings, never nested interactive controls. A current map location is exposed with `aria-current="location"`, not a false on/off toggle; selected status and keyboard focus look different.

No map/coordinates/JS means readable nonselectable cards and ordinary accessible details/filter/page links, with no dead card-action Tab stop. Late map failure clears stale selection/actions and recovers focus when a disappearing control held it. AJAX-appended cards gain an action only after their marker exists. Existing cumulative pagination, no-JS pages, multiple-instance independence, legend, gutters, access checks and1.0.2 fixes remain.

Themes overriding either Property Map Twig template must incorporate the1.0.3 card/action/help changes; an old override can mask code updates. Review actual theme/Google/assistive-technology behavior after installation. See `ACCESSIBILITY-AUDIT.md`: component-scoped WCAG2.2 AA testing is not legal ADA certification or a whole-page conformance claim.

## Retained 1.0.2 accessibility and naming

Replace the existing `modules/custom/property_map/` directory with this ZIP's `property_map/`, then rebuild caches using the site's existing `drush cr` (and normal aggregated-asset/CDN purge if applicable). Do **not** uninstall/reinstall, run Composer, import/export config, rerun the seed, reset/resave layouts or migrate records. There is no database update. Existing location/category/instance UUIDs, LB values and API settings are retained; 1.0.1 gutter containment remains included unchanged.

Keyboard-activated Load more retains its focus and minimally scrolls that
control (or final completion target) into view only if otherwise off-screen.
(Superseded in 1.1.6: focus now moves to the first newly loaded location; see
"Load more (1.1.6)" below.) Pointer appends, ordinary marker selection and
unrelated focus retain scroll; no automatic map refit.

The map now has a persistent named region linked to the visible component heading. Existing meaningful headings name it automatically. A new **optional Map accessible title** editor field supplements that heading, or supplies the map name when the heading is hidden. Blank derives from the existing heading; the last fallback is Locations map. No editor resave or new data is mandatory for this fallback, but authors should give each map a distinct subject-specific name and choose an appropriate semantic heading level. New normalized config key: `data.map_title`, label/string, at most 200 characters; old saved data may omit it. The unchanged new-page helper already supplies a heading, so its old JSON format remains valid.

Location names also name Google markers and their details windows. Each nonblank row still needs name, textual address and defined category; selected images still require meaningful alt text. Conditional requirements and exact field errors now appear with their inputs. All authorized locations remain reachable without map/JS through server filtering and page controls.

**This is not a WCAG certification.** `ACCESSIBILITY-AUDIT.md` maps all 55 WCAG 2.2 A/AA criteria to component evidence, site responsibilities and the unrun live/manual checklist. No valid Maps key/Map ID, live Google UI, manual screen reader or actual IDE was used. The host page's document title, document language, heading outline and overlays remain site responsibilities; an HTML title tooltip is not a substitute for accessible names. This is a Maps JavaScript integration, not an iframe embed. Real Google pan/zoom/keyboard/marker/dialog/target-size behavior still needs acceptance with configured credentials.

## Historical upgrade 1.0.0 → 1.0.1 (content-preserving margin fix)

1. Back up code/database under the normal site process. Replace the existing `modules/custom/property_map/` directory with the ZIP's single `property_map/` directory, keeping the same machine name/path. Do not nest a second `property_map/` directory inside it.
2. Run the site's existing `drush cr` (or rebuild all caches through the normal administration UI). Purge stale aggregated assets/CDN caches if your hosting workflow requires it; hard-refresh the page.
3. **Do not uninstall/reinstall, import/export configuration, run Composer, rerun the demo seed, or resave/reset any page layout.** There is no database/schema update for this release. Existing LB content, categories, UUIDs, placement settings and API overrides remain as stored.
4. For the current package, confirm the installed module version is 1.0.5. Inspect a page for `.property-map-container.grid-container > .grid-row.grid-gap > .grid-col > section.property-map`. Confirm desktop/mobile edges, filtering and Load more. A theme override of `property-map.html.twig` must incorporate the new wrapper (or provide equivalent site containment) or it will mask the fix.

The wrapper uses the theme's own max-width/gutters, without `usa-section` or Meck vertical-spacing utilities. It leaves the original section, its IDs/data attributes, 1.5rem vertical margins, list/map grid and JavaScript intact. If an ancestor already has `.grid-container`, the wrapper's own max-width/padding, row margins and column padding are neutralized: existing placement gutters remain authoritative and are not applied twice. A low-specificity fallback supplies ordinary responsive gutters on other themes; arbitrary custom container classes still require normal theme integration.

The historical 1.0.1 margin-only patch changed no PHP, JS, config schema, defaults, API behavior or saved-data format; 1.0.2 adds the accessibility corrections documented above. See `TEST-EVIDENCE.md` and `CHANGED-FILES.md`; the new tests use real Drupal-rendered markup with a copied Meck stylesheet, not a claimed live IDE verification.

## Google setup: two different restricted keys

Enable billing in the Google Cloud project. Maps JavaScript map loads and server Geocoding requests are billable products; review current pricing, set quotas and budget alerts. No Places/Routes API is used. No valid API credentials are included, and no live Google map/geocode was tested during this build.

* **Browser key:** enable/restrict to **Maps JavaScript API**, restrict application use by **HTTP referrer**. It is intentionally public in `drupalSettings`. Enter it in this module's settings, not Responsive Google Map's settings.
* **Map ID:** create a **JavaScript Map ID** in the Google project; enter it in settings. AdvancedMarkerElement requires one. Do not use Google's demo Map ID for production.
* **Server key:** a separate key restricted to **Geocoding API** and your approved server egress IP addresses. Acquia egress can differ by environment: verify with hosting/security staff. Browser-referrer restrictions do not work for server-side geocoding. Never share the browser key for this purpose.

In the site's protected `settings.php`/environment-specific settings include:

```php
$settings['property_map_geocoding_key'] = getenv('PROPERTY_MAP_GEOCODING_KEY') ?: '';
// Optional environment override for the public browser key:
$config['property_map.settings']['browser_key'] = getenv('PROPERTY_MAP_BROWSER_KEY') ?: '';
```

Do not put the server key in exported config, a block, a URL field, source control, browser markup or JavaScript. This module has no server-key configuration field and never returns or logs that key. Confirm your hosting outbound HTTP logs also redact query strings; the Google v3 request uses a key query parameter over HTTPS.

### Acquia referrers / CSP

Inventory actual IDE, 01dev/dev, test/stage and production hostnames. Add exact allowed origins/paths for each environment, e.g. `https://<actual-ide-host>/*`, `https://<actual-dev-host>/*`, `https://<actual-test-host>/*`, `https://<actual-production-host>/*`. These are **patterns to replace**, not claims about your hostnames. Do not allow every `acquia-sites.com` customer or unrestricted `*` referrers. Add alternate public domains only if actually served. For local tests, explicitly allow your selected localhost origin if testing a real key.

If CSP is enabled, follow Google's current CSP guide for the script, frame, image, style and connection sources it requires; preserve Google attribution and controls. The loader reuses a script nonce if present. Consent/privacy policies may require user consent before third-party map requests; integrate site-wide consent before enabling keys. The module loads Maps once per page only when a directory is present and both browser key and Map ID exist. A pre-existing modern `google.maps.importLibrary` loader is reused. An unfinished/legacy incompatible loader yields a usable list and fallback, never a duplicate API script.

## Important coordinate-storage policy correction

The approved functional design proposed permanently saving geocoded coordinates in Layout Builder. **Google Geocoding terms do not permit that shared indefinite cache.** Service Specific Terms §6.3.1 allow latitude/longitude caching for at most 30 consecutive days; the §6.3.2 individual-end-user exception does not justify a public directory shared across visitors.

Accordingly:

* Locations, categories, address strings supplied by editors, media/node UUIDs and **independently sourced manual coordinate overrides** stay inside the block.
* **Google-derived lat/lng never enter block config, layout revisions, exports or render-cache items.** They live only in the `property_map_geocode` table keyed by a hash of the editor-supplied address.
* Google entries expire after **28 days**. Expired entries are physically deleted by Drupal cron and on coordinate reads. Run cron **at least daily** and monitor failures. The 28-day TTL leaves room for a daily purge before Google's 30-day ceiling. A configured server key with stale cron raises a status-report error.
* **Before enabling server geocoding, exclude this table from long-lived database backups/snapshots/exports, or arrange redaction/destruction within Google's 30-day limit.** This includes Acquia/on-demand backups, copied environments and debug dumps. Drupal config exports do not include this table. The module cannot control hosting backup retention or an external cron scheduler; the site operator must implement these conditions.
* No visitor page load or cron job makes a paid geocoding request. On editor save, changed/new addresses are looked up once; unrelated saves do not retry failures or refresh expired results. **Look up the pin from the address again when saving** is explicit. Expired/missing coordinates omit the marker while retaining the full HTML list record. Refreshing old coordinates is therefore an intentional billable editor action, not a hidden scheduled charge.
* Independently sourced manual overrides can be permanent. Do not copy Google map coordinates into those fields. When clearing an override, select Retry if the address has not changed.
* Stop enabling Google geocoding if the cron/backup retention conditions cannot be met; use permitted independently sourced overrides instead. Review applicable contractual/EEA terms with your organization; this documentation is not legal advice.

Public Terms of Use and Privacy Policy must satisfy Google requirements. Editor-supplied addresses/descriptions remain your content; Google's formatted addresses, responses, places metadata and full response bodies are not stored.

## Editing locations

1. Open **Title and intro**. Title, Heading level (H1–H6), Display heading style, Highlight, Text align center and No heading are the shared heading fields used by the other Mecklenburg components. An empty Title uses the Admin label (editors only); No heading hides the heading. "Map name for screen readers" is optional and defaults to the Title.
2. Enter category labels **one per line**. The location menus update when you
   leave the box (or when you select **Update category menus**, which is there
   for editors without JavaScript). Categories get a deterministic ID from the
   exact label. Renaming a category requires reassigning affected location rows.
   Symbols are category numbers in alphabetical label order; each category has a
   color from the MeckNC Colors palette (1.1.4). From 1.1.5 the six colors maps
   had before 1.1.4 are drawn with their nearest palette colors, which cycle for
   larger category sets (see CHANGELOG). Numbers and text—not color
   alone—identify every category.
3. Add locations with **Add another location**. Each location is a closed item with a summary line (name and category). Name, address and a category are required for locations you use; fully blank locations are ignored. Short descriptions are plain text. Use **Move up**, **Move down** and **Remove** to change the editor list. Visitor results are always name + stable UUID sorted, not the editor order.
4. Choose a Drupal page with core entity autocomplete **or** paste a web address (HTTP/HTTPS or a single-slash local path). Do not supply both. Page/media references are stored as UUIDs. Missing/inaccessible linked pages exclude that location from totals, HTML and markers for that visitor. Pasted local routes are access-checked before their links are emitted.
5. Optional image: **Choose image** opens the shared Media Library picker, including Acquia DAM image bundles when the site's DAM integration provides them. Under the image, choose Alternative text: use the image's own alt text, Decorative, or write alt text for this block only. No direct Widen URL text field or DAM credentials are added. Source/alt/thumbnail/file access is respected; an unavailable/denied image is simply omitted. Core local images, Acquia download mode and `acquia-dam://` CDN embed mode follow the inspected Location and map card patterns. **Live DAM import/CDN credentials were not tested**.
6. Map pins are found from the address when you save. Open **Map pin (site staff)** only to enter an independently sourced latitude and longitude, to note where those numbers come from, or to look the pin up again. The editor shows cache/override status without copying Google coordinates into the override fields. Do not copy coordinates from Google Maps.
7. **Locations per page** and the Import/export link (opens in a new tab; save the block and the layout first) are in the closed **Advanced (site staff)** group.
8. Save/update the block. In Layout Builder you must also **Save layout** to persist the page override. Failed geocodes save the list entry and display a warning. The block editor may save transient Google results before the final layout save; abandoning the layout does not keep those results beyond their TTL.

### Locations from a CSV file (1.4.0)

Under **Location data**, choose **A CSV file** and pick a .csv document from the Media Library (in Excel: Save As > "CSV UTF-8"). The first row names the columns, in any order: Name and Address (required), Phone, Category, Description, Web address, Latitude and Longitude. City, State and ZIP code columns are added to the address. Categories come from the Category column; capitals do not make a second category. `assets/location-directory-example.csv` is an example.

Google pins expire after 28 days (see the storage policy above). For a file, open **Edit rows** and select **Find missing pins** to look them up again. Latitude and longitude from a permitted independent source, in the file, do not expire.

Default batch size is **10**, configurable 1–100 per block. Creating many new/changed addresses invokes synchronous editor-save requests (8-second request timeout each); edit in small groups to stay within hosting PHP time limits. No automatic bulk geocoding is performed by the seed helper.

## Visitor behavior and access architecture

Desktop: list left, map right. Below 768px: list then map, with labels/filters/count above the list. The map is sticky only on desktop. Scoped CSS and Twig are theme-overridable:

* `property-map.html.twig`
* `property-map-card.html.twig`

Keyword searches name/address/description across the **entire authorized block dataset**. Category filtering intersects that set. Results are stably name/UUID sorted; counts include records without coordinates. Each runtime LB component UUID or standard placement ID gets its own hashed query prefix. No host entity ID is embedded in reusable block config.

Without JS: ordinary GET filtering and Next/Previous page links, with actual
replacement-page ranges. With JS: same-page fetch + abort/sequence protection,
append batches with cumulative counts, retry errors, and a non-obscuring
list-column gradient. Deep-linked later pages retain ordinary pagination until
filters reset them. Changing one instance preserves the other instances' URL
selections. Since 1.1.6, Load more never shows a Previous page link, and focus
moves to the first newly loaded location (the Go to newly added locations link
is gone).

**No standalone data endpoint exists.** AJAX fetches the SAME currently authorized page route and extracts only its rendered component. This is a deliberate security improvement over reconstructing a host/revision from client IDs: Drupal itself applies canonical/revision/translation route access, publication, block visibility and component access. Unauthorized hosts return their normal denial; missing components cannot be fetched by UUID from some other layout. There is no unpublished default-layout fallback, full-layout JSON dump or client-trusted dataset.

Only the current batch is emitted to that component's DOM/map. Normal page rendering may include other visible components' current batches too; large multi-directory pages cost a full normal-page render per fetch. Parent/entity cache dependencies remain intact, and linked access/entity/config metadata is collected. For retention and permission safety the component has max-age 0 and triggers Drupal's page-cache kill switch. **Pages containing it are intentionally not page-cached**; do not force-cache them at a CDN/reverse proxy. This trades caching throughput for simple auditable access and expiry guarantees. After an authorized dataset edit, refresh results; appending deduplicates UUIDs, but concurrent edits are not a snapshot-isolated database transaction.

AdvancedMarkerElement uses current DOM children and `gmp-click`, not deprecated legacy Marker or deprecated marker content/addListener APIs. Pins carry numbered category badges, list cards carry the same identifier, and the legend covers currently loaded valid-coordinate categories. Show on map centers and opens a safe DOM popup. Marker selection does not move page focus/scroll. Load more adds markers without refitting; Show all locations refits. Maps/loader/auth failures leave list, links, filtering and paging usable. If Maps does not load, its optional action buttons stay hidden.

## Create a NEW page from reviewed demo data

`scripts/create-directory-page.php` is an **opt-in** Drush helper, never an install hook. It always creates a **new unpublished** `page` node and a unique component; it never loads/updates an existing page by ID, publishes, changes aliases, modifies shared display configuration, or calls Google. It refuses to proceed unless the Basic page default display already has Layout Builder and per-page overrides enabled. On the IDE, the parent/operator must perform installation and review separately.

Prepare UTF-8 JSON with this shape (the following is a schema illustration, not installed records):

```json
{
  "title": "Your reviewed directory page title",
  "heading": "Your directory heading",
  "batch_size": 10,
  "categories": ["Your category label"],
  "locations": [
    {
      "name": "Your verified location name",
      "address": "Your verified address",
      "description": "Your source-checked description",
      "category": "Your category label",
      "url": "https://example.org/replace-with-reviewed-detail-url"
    }
  ]
}
```

Optional `latitude` and `longitude` must be strings/numbers from a permitted independent source; also set top-level `independent_coordinates_confirmed: true` only after verifying provenance. Omit both if unknown. Do not fake attraction coordinates or put multiple rides at a guessed shared point; without valid coordinates the list works and says map location unavailable. The helper currently seeds no media/node references; choose them later with the real editor. It marks addresses as already considered, so seeded records require an explicit editor Retry before any paid lookup.

```bash
PROPERTY_MAP_SEED_JSON=/absolute/reviewed-directory.json \
  drush php:script web/modules/custom/property_map/scripts/create-directory-page.php
```

Output identifies the newly created node, component UUID, category ID mapping and review/layout paths. Repeating the helper creates **another new unpublished page**, never overwrites the previous one. Review the page, select any permitted images, configure the real browser key + Map ID, and publish separately only when approved. For a Magic Kingdom rides demo, source/verify that dataset separately; no ride facts or records are invented by this module.

### Native configuration contract (for reviewed programmatic integration)

Block plugin ID `property_map`; settings:

```php
[
  'id' => 'property_map',
  'label' => 'Directory heading',
  'label_display' => '0',
  'instance' => $unique_uuid,
  'data' => [
    'heading' => 'Directory heading',
    'heading_level' => '2', 'heading_display' => '',
    'heading_none' => FALSE, 'heading_center' => FALSE,
    'batch_size' => 10,
    'categories' => "Your label\nAnother label",
    'locations' => [
      [
        'id' => $unique_location_uuid,
        'name' => $name, 'address' => $editor_address,
        'description' => $plain_text,
        'category' => $category_id,
        'node_uuid' => '', 'url' => $safe_url,
        'media_uuid' => '', 'alt' => '',
        'latitude' => '', 'longitude' => '',
        'weight' => 0,
        'geocode_hash' => hash('sha256', trim($editor_address)),
      ],
    ],
  ],
]
```

Derive category IDs with `DirectoryData::categories($newline_labels)`; it returns `substr(hash('sha256', $exact_label), 0, 16) => label`, alphabetically ordered. Do not invent IDs by lowercasing labels. Manual coordinate values are strings (empty means no override); `geocode_hash` is bookkeeping, **not** a coordinate. Host field `layout_builder__layout` contains a `Section('layout_onecol')` with `SectionComponent($component_uuid, 'content', $settings)`—see the helper's actual code. All generated UUIDs must be unique.

## Troubleshooting

* No map: check BOTH browser key and Map ID, enabled billing, API/referrer restrictions, CSP/consent, browser network console and competing loaders. The list remains functional. Do not use the server key in browser settings.
* No marker: check a complete valid manual pair or unexpired Google cache; on unchanged address select Retry after configuring server key. Check Google Cloud Geocoding quota/egress/IP restrictions. A failed/expired lookup does not delete the list record.
* Wrong totals/missing location: node links require current user's node/title access; unpublished/restricted links remove associated entries. Unknown/deleted category labels must be reassigned. The filter searches descriptions, not linked-node content.
* Image absent: verify the media source is an image or Acquia DAM image, alt text, source/thumbnail/asset field access, public/private file access, DAM integration/asset version and stream wrapper. Existing DAM credentials are never copied into this module.
* Edit not persisted: Layout Builder requires Save layout after Update block. New-page helper creates unpublished pages intentionally.
* Stale JS/CSS: `drush cr` through the site's normal deployment procedure; release library version is 1.0.2. Ensure upstream caches do not force-cache directory pages.
* Cron status error: run/repair cron immediately and confirm physical purge + backup retention policy before continued Google caching.

## Verification / accessibility

See `TEST-EVIDENCE.md`, `CHANGED-FILES.md` and `tests/README.md` for exact environments, commands and limitations. Target: WCAG 2.2 AA for our interface, not a certification of Google Maps or the full site. Essential data is always in semantic HTML. Automated axe checks and keyboard/focus browser assertions are not a replacement for manual NVDA/JAWS/VoiceOver testing. Full manual screen-reader and live Google/DAM checks remain deployment acceptance steps.

## Official sources opened for this build (2026-11-06)

* https://developers.google.com/maps/documentation/javascript/advanced-markers/overview
* https://developers.google.com/maps/documentation/javascript/reference/advanced-markers
* https://developers.google.com/maps/documentation/javascript/load-maps-js-api
* https://developers.google.com/maps/documentation/geocoding/policies
* https://cloud.google.com/maps-platform/terms/maps-service-terms (Geocoding §6.3)
* https://developers.google.com/maps/documentation/geocoding/requests-geocoding (current redirect: v3 request guide; v3 JSON address endpoint remains documented; v4 is also available)
* Setup reference: https://developers.google.com/maps/billing-and-pricing and https://developers.google.com/maps/documentation/javascript/content-security-policy

Inspected local references: `location_map_card` 1.1.1 picker/media/heading patterns and `responsive_google_map`. The latter is an iframe embed, **not** a Maps JavaScript loader; its key/settings are not reused.

## Category colors (1.1.4)

Each category has a MeckNC Colors picker under **Categories** (palette colors
only). Maps from before 1.1.4 keep their six legacy colors (none has a
same-hex palette entry); the post-update saves them as read-only
"legacy:#hex" values and lists them. Editors see a warning (the block still
saves) when two categories share a color or a marker color is under 3:1
against white, the ring around every marker.

## Load more (1.1.6)

Mike asked to remove the Previous page button that appeared after Load more.
With JavaScript the list grows in place, so a Previous page link has nowhere
useful to go (it reloaded the page on an earlier batch of 10). 1.1.6:

- The final Load more no longer brings in the fetched page's Previous page link.
  The list ends with "All N locations loaded" and Load more is gone.
- After each load, keyboard focus moves to the first newly loaded location (the
  card has tabindex -1 and the usual focus ring) and the status line announces
  "N more locations loaded. Showing 1-M of T locations" (plus "All T locations
  loaded." after the last batch). The Go to newly added locations link is
  removed; it is no longer needed.
- While loading, the button says Loading locations... and has
  aria-disabled="true"; a second press is ignored. On an error it reads Retry
  loading more locations.
- Without JavaScript nothing changes: Next page loads the next batch as a plain
  page, and that page keeps its Previous page link (the only way back without
  JavaScript).
- The AQ station map (meck_aq_data_widgets) draws its list through property_map,
  so it gets the same behavior. It shows all its stations on one page (100 per
  batch), so it has no Load more.

## Theme-independent colors and type (1.1.7)

<!-- theme-independent 1.1.7 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Picker everywhere (Mike, 12:16 PM ET): the heading Highlight is the MeckNC
  Colors picker (shared heading form, meck_component_base 1.5.0); a palette
  highlight is now kept when the directory settings are cleaned (it was
  reset to none). Requires meck_component_base 1.5.0.
- Small text (address, unavailable note, card help, Show button) uses
  --meck-type-small-size (fallback .875rem). Category colors already offered
  every palette group; unchanged.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
