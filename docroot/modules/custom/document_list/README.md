# Document List

Version 1.3.0 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A list of documents (PDF, Word, Excel, PowerPoint) picked from the Media Library — Acquia DAM / Widen Document, Generic and PDF assets, or the site’s Document media. File type, size and date are read from the file and put in the link text (“Annual report (PDF, 2.4 MB)”). Optional category, short description, “Accessible version available” link to an HTML version, three styles (List, Grid cards, Compact cards), one list or grouped by category, and a predictive **Filter documents** box that filters only the documents listed in the block (it is not a site search), plus optional Category and Sort by lists.

## Install

1. Copy `document_list` to `web/modules/custom/` and enable it (`drush en document_list`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Document List**.
3. No new entity or media types are created. Media comes from Widen (acquia_dam) or the Media Library.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- Buttons use the theme classes: primary `usa-button usa-button--secondary`, secondary `usa-button usa-button--outline`. A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `show_filter` | Show the "Filter documents" box |
| `filter_label` | Filter box label |
| `filter_hint` | Filter box hint |
| `show_category` | Show the Category list |
| `show_sort` | Show the "Sort by" list |
| `sort` | Order |
| `style` | Style (List / Grid cards / Compact cards) |
| `layout` | Arrange (One list / Grouped by category) |
| `show_date` | Show the Updated date |
| `no_match_text` | When nothing matches the filter |
| `background` | Background |
| `document` | Document |
| `title` | Title (optional) |
| `category` | Category (optional) |
| `description` | Short description (optional) |
| `html_url` | Accessible HTML version (optional; List style only) |

Removed in 1.3.0: `date` (Updated date), `type_override` (File type label) and `size_override` (File size). They are still in the config schema, marked deprecated, so saved blocks validate. Saved values are ignored and are dropped the next time the block is saved. There is no migration.

## Styles (1.1.0)

- **List** (default): the 1.0 rows. Saved blocks from 1.0.x have no `style` value and are read as List, so they look the same after the upgrade. No update hook is needed.
- **Grid cards**: 3 across on wide containers, 2 on medium, 1 on narrow (container queries, not viewport). Rows have equal heights. Each card has a file icon and a “PDF · 1.2 MB” badge (decorative; type and size are in the link name), the title link, the short description, a category tag (not shown when grouped, because the group heading already says it) and the Updated date at the bottom.
- **Compact cards**: 2 across (1 on narrow). The icon is on the left, with the title and one line: type · size · category · Updated date. No description.
- **Arrange** works with every style. Cards in a grouped block are laid out as a grid under each category heading.
- Cards never show the HTML-version link (per Mike: every posted document is accessible). The List style still does.
- Icons (1.3.0): every style, including List, shows a Font Awesome icon picked from the file extension (`file-pdf`, `file-word`, `file-excel`, `file-csv`, `file-powerpoint`, `file-zipper`, `file-image`, `file-audio`, `file-video`, `file-lines`, `file-code`, or the generic `file` for anything else), with a color for each family. The module outputs classes only. Font Awesome Pro 7.3.1 comes from the meck theme (`meck/icon-fa`). If the theme is not installed, the library is dropped and a colored file-type tile shows instead. Icons are decorative (`aria-hidden`).
- Sort: **Category A to Z** (ties by title, uncategorized last) is in the editor’s Order and the visitor Sort by. In Sort by it is hidden when grouped, unless Order is already Category, and when the block has fewer than two categories.
- Brand: 12px corners, Lato, teal (`#00768a`) accent border, purple headings. Poppy red is never behind text.

## Automatic file details (1.3.0)

- **Type and size** come from the file: the local file for core File media, or the DAM asset metadata for Acquia DAM media (see 1.2.0). Editors no longer type them.
- **Updated date**: for Acquia DAM media, this is the DAM `file_upload_date` (when the current file version was uploaded). It is read from the same cached asset data, and a media field mapped to that attribute is used first if there is one. For core File media, or when the DAM has no date, the media's last-changed date is used. "Newest first" sorts by this date. Dates follow AP Style ("Aug. 18, 2021").
- **Title auto-fill**: when a document is picked and the Title is empty, the Title is filled in with a cleaned-up name: the DAM file name, or the media name for local files, with no extension and with underscores and dashes turned into spaces. The note "Filled in from the DAM. You can change it." (or "…from the media name…") is linked with `aria-describedby`, and the change is announced through `Drupal.announce`. Typed titles are never replaced. An untouched suggestion follows a new pick. Leaving the Title empty still uses the document's name on the page.

## Accessibility

- **Filter documents** is an ARIA 1.2 combobox (`role=combobox`, `aria-autocomplete=list`, `aria-expanded`, `aria-controls`, `aria-activedescendant`) with a visible label and hint. Typing filters the list live and suggests up to 8 matching titles (accent- and case-insensitive word matching; “resume” finds “Résumé”), with the matched part highlighted.
- Arrow keys move through suggestions, Enter or click picks one (only that document shows, focus stays in the box), Escape closes then clears, Alt+Down opens. A **Clear filter** button is provided.
- Results count is visible (“Showing 2 of 7 documents”) and announced in a debounced polite status region; a one-time hint explains the arrow keys.
- Category and Sort by are native `<select>`s. In grouped layout, empty groups are hidden while filtering.
- Each document is a heading link whose accessible name includes type and size; the type icon is decorative. The HTML version link (List style only) reads “Read the HTML version of TITLE”.
- Cards stay a `<ul>` of `<li>`s with one link per card (the title). The whole card is not clickable. The category tag has a hidden “Category:” prefix. The focus ring is 3px.
- Without JS the filter tools are hidden (`hidden`) and every document shows, server-sorted.

## Design decisions

Document picker (1.0.1): the module has its own small picker that opens the core **Media Library** dialog (core `media_library` only; the contrib media_library_form_element module is not needed). The allowed media types are found at runtime from the site’s media types: core **File**-source types, and Acquia DAM (Widen) types whose asset type is a document (PDF, Office documents, spreadsheets, presentations, generic files). Image, video and audio types are left out; DAM types are listed first. If the Media Library module is off, or no document media type exists, the field falls back to an autocomplete with an editor note that explains why. Saved blocks keep their stored media and still render. The Widen image entity browser is not used because it only lists images. Size is read from the local file (core File, or DAM with “download assets” on). Since 1.2.0 (and since 1.3.0 for the date), DAM-only assets get their size (and, when the file name has no extension, their type) from the DAM asset metadata through the Acquia DAM module’s own client: a mapped “size”/“format” media field first, then a 24-hour cache, then the API (failures retried after 15 minutes). If the size still cannot be read (site not connected to the DAM, DAM error, no size on the asset), the document still shows with the type only, and an editor-only note explains that the size could not be read and will be filled in once the DAM answers (checked again within 15 minutes). The **File size** field was removed in 1.3.0. No tokens are logged or shown. Filter: per Mike, a filter of the listed documents, not search, and predictive — an ARIA 1.2 list-autocomplete combobox.

## Files

- `src/Plugin/Block/DocumentListBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `WCAG-2.1-AA-report.md` – test report.

## Card top bar color (1.4.4)

The **Card accent bar color** setting picks the color of the bar on
Grid cards (4px top bar) and Compact cards (4px side bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (teal); colors under 3:1 against the card
or the section background are refused.

## Theme-independent colors and type (1.5.1)

<!-- theme-independent 1.5.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.5.0)

<!-- theme-independent 1.5.0 -->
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
- The root .docl resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .docl--accent-primary-color-* rules and the unused
  --docl-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--docl-bar: initial`, so a nested copy never
  inherits a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
