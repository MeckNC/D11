# Fee Schedule

Version 1.5.0 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A table of fees grouped by category (category, service, fee, unit, notes) with **Effective** and **Last reviewed** dates (optionally “by OFFICE”), a **Filter fees** text box and a **Category** list that filter the table live with a count (“Showing 3 of 9 fees matching “permit””) and a no-match message with a contact link, an official-source note with an optional PDF link, and a **Contact the office about a fee** button. On narrow containers (48rem / 768px or less) each row becomes a labeled card. Fees can also be added by pasting rows from Excel (tab or comma separated) or by importing an Excel or CSV file (1.2.0).

## Requirements

- Drupal ^10.3 || ^11 (`core_version_requirement` in `fee_schedule.info.yml`).
- Core Filter module (`drupal:filter`, the only declared dependency).
- Layout Builder to place the block on pages (the block also works in the core block layout). Editor notes show only in the Layout Builder preview.
- Optional: the meck theme. With it, buttons use the theme's USWDS button styles and icons use the theme's Font Awesome (`meck/icon-fa`). Without it, the `button_fallback` library styles the buttons and built-in SVG icons are used.
- Nothing else to install: SheetJS for Import from Excel or CSV is bundled in `meck_component_base` (no CDN, no Composer package).

## Install or update

1. Copy `fee_schedule` to `web/modules/custom/` (delete an older `fee_schedule` folder first when updating) and enable it (`drush en fee_schedule`).
2. Run `drush updb -y && drush cr`. Version 1.2.0 has no update hook, so `updb` reports nothing to do; always clear caches.
3. In Layout Builder choose **Add block → Mecklenburg Components → Fee schedule**.
4. No new entity, media or config entity types are created; all settings live in the block configuration. The block needs no media.

## Fees from a CSV file (1.5.0)

For a long schedule kept in a spreadsheet. In **Fee data**, choose *A CSV file (any number of fees)* and pick a local Document media item (a `.csv`; in Excel: File > Save As > "CSV UTF-8").

- Columns are matched by the first row's headings, in any order: **Code**, **Description** (or Service, Treatment), **Cost** (or Fee, Amount), **Program**, **Service area** (or Category), **Unit**, **Notes**. Description and Cost are required. Up to 5,000 rows and 2 MB.
- Rows show in the file's order in one table. Service area drives the category filter. Plain amounts get a dollar sign and two decimals; ranges ("1.50-3.00") show as "$1.50–$3.00"; other text ("as cost") is kept.
- Under the picker editors see the rows read, **Download current CSV** (an editor-only route, `fee_schedule.download`; visitors get no link), **Edit rows** and the **file check**.
- **Edit rows** (`fee_schedule.rows`, `/admin/content/fee-schedule/{media}/rows`, needs update access to the media item): change any cell, add a row, delete or undo, then **Save new version**. It writes a new file on a new media revision (log: the changes); earlier versions stay in the media item's Revisions.
- The page shows the new fees after the block is saved (Layout Builder) or, for Edit rows and Replace document, as soon as caches clear (the block carries the media and file cache tags).
- The file's URL is a public file URL, as for any Document; it is simply never linked for visitors.

## Editor form

The form is grouped: **Title and intro** and **Dates** (open), **Paste or import fees from Excel or CSV**, **Fees (N of up to 200)**, **Filters, sorting and print**, **Note and links**, **Colors and background**.

- **Title (optional)** with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight**, **Text align center** and **No heading (the page title already says it)**. The table categories are table row-group headers, not page headings.
- If **Title (optional)** is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes). With **No heading** checked and the title empty, no heading is shown.
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Fees use **Add fee**, **Remove fee N** and **Move fee N up/down** buttons with a visible count (“Fees (5 of up to 200)”); at least 1 fee, at most 200.
- **Button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). It applies to the **Clear** and contact buttons.

| Group | Field | Label | Default |
|---|---|---|---|
| Title and intro | `heading` | Title (optional) | empty (block Title used) |
| Title and intro | `heading_level` | Heading level | H2 |
| Title and intro | `heading_display` | Display heading style | Same as the heading level |
| Title and intro | `heading_highlight` | Highlight | None |
| Title and intro | `heading_center` | Text align center | off |
| Title and intro | `heading_none` | No heading (the page title already says it) | off |
| Title and intro | `intro` | Intro (optional) | empty |
| Dates | `effective` | Effective date (required) | empty |
| Dates | `reviewed` | Last reviewed (required, not in the future) | empty |
| Dates | `reviewed_by` | Reviewed by (optional) | empty |
| Paste or import | (no config key) | Import from an Excel or CSV file (optional): file picker, Sheet and "First row is headers". Never saved. | headers checked |
| Paste or import | `bulk` | Paste fees from Excel or a CSV file (optional) | empty |
| Import from Excel or CSV | `bulk_headings` | First row is headings | on |
| Import from Excel or CSV | `bulk_mode` | When importing: add or replace | add |
| Fees | `category` | Category (optional) | empty |
| Fees | `service` | Service (required) | empty |
| Fees | `fee` | Fee (required) | empty |
| Fees | `unit` | Unit (optional) | empty |
| Fees | `notes` | Notes (optional) | empty |
| Filters, sorting and print | `show_filter` | Show the "Filter fees" box | on |
| Filters, sorting and print | `filter_label` | Filter box label | Filter fees |
| Filters, sorting and print | `filter_hint` | Filter box hint | Filters this table only. Try “permit” or “copy”. |
| Filters, sorting and print | `show_category` | Show the category filter (shown with 2 or more categories) | on |
| Filters, sorting and print | `sortable` | Let visitors sort the table | on |
| Filters, sorting and print | `show_print` | Show a "Print" button | on |
| Filters, sorting and print | `none_text` | No match message | No fees match. Check the spelling or choose “All categories.” |
| Note and links | `note` | Note under the table (optional) | Fees may change. The adopted fee schedule is the official source. |
| Note and links | `doc_text` | Official document link text (optional) | Adopted fee schedule (PDF) |
| Note and links | `doc_url` | Official document link (optional) | empty |
| Note and links | `contact_text` | Contact link text (optional) | Contact the office about a fee |
| Note and links | `contact_url` | Contact link (optional) | empty |
| Colors and background | `button_color` | Button color | Theme color (no override) |
| Colors and background | `background` | Background | None (use the section background) |

## Buttons

All buttons use the meck theme's USWDS classes:

- **Contact the office about a fee** (a link) and **Clear the fee filters**: `usa-button usa-button--outline` (the “Secondary (outline)” style). A **Button color** other than the theme color adds `fee__button--custom` and `fee__button--COLOR` with inline CSS custom properties.
- **Print**: `usa-button usa-button--outline` (Poppy red (adjusted) #d93838 label and outline on white; on hover and press a #d93838 fill with white text; link-blue #1a4480 focus ring). The label is a `<span>`; `.fee .usa-button.fee__print span` takes the button's color so the theme's `.bg-meckco-color-white span { color: #333 }` does not recolor it (1.4.5). On a background where #d93838 misses 4.5:1 (the tints, light_turquoise_50, faded purple, overlay gray) ButtonStyles::build() adds `fee__button--custom` and inline `--fee-btn-*` variables: Poppy red (dark) #811818 text and border, #811818 fill with white text on hover and press (1.4.3).
- Sort buttons in the column headers: `usa-button usa-button--unstyled fee__sort`.
- Block form: **Preview**, **Import** and the add/remove/move buttons are Drupal submit buttons (`button--small`).

The block has no filled (primary) button on the front end. A `button_fallback` library styles the buttons when the meck theme is not active. The component adds no external-link icon of its own.

## Accessibility

- A real `<table>` with a caption (“TITLE. Effective DATE”), column headers, a row header per service (`th scope=row`) and a row-group header per category (`scope=rowgroup`). Explicit ARIA table roles keep the table semantics when CSS turns rows into cards on mobile (Safari drops table semantics on `display:block`).
- On mobile each value has a visible label (Service / Fee / Unit / Notes) from `data-label`; empty unit/notes cells are hidden on cards and show “—” (read as “None”) in the table.
- Filter tools are a labeled `role=search` region with a visible label and hint, a native `<select>` for category and a **Clear the fee filters** button that returns focus to the text box. Matches are highlighted with `<mark>`.
- The count is visible and announced in a debounced polite status region (`role=status`); empty category groups are hidden while filtering; the no-match message offers clearing and a contact link.
- Without JavaScript the filter tools, sort controls and Print button stay hidden and the full table shows.

## Sorting and print (1.1.0)

- **Sorting:** Service, Fee and Unit column headings are `<button>`s inside the `<th>`; the sorted column has `aria-sort="ascending|descending"`. Clicking again reverses. On narrow containers a “Sort by” select does the same and also offers **Original order**. Rows sort within each category. Fee sorts as money: `$` and commas are stripped, “Free / No charge / No fee” = 0, values without a number go after numbers, empty last. A polite status announces “Sorted by Fee, low to high”. Hidden without JavaScript and with one fee.
- **Print:** a `usa-button usa-button--outline` **Print** button calls `window.print()` and prints only this fee schedule (the rest of the page is hidden for that print). Print CSS (also for the browser’s own print): hides filters and buttons, always prints the full table (not mobile cards), repeats the header row on every page (`thead` = `table-header-group`) and avoids breaking a row across pages. Rows hidden by the filter are printed too. Web (`http`/`https`) link URLs print after the link text.

## Import from Excel or CSV (1.3.0)

In the block form, open **Import from Excel or CSV** (the shared group from `meck_component_base` 1.4.0, the same in staff_directory and responsive_table_builder):

1. **Download template (.xlsx)** (the link gives the file size) if you need one: a **Fees** sheet (Category, Service, Fee, Unit, Notes) with one sample row, and an **Instructions** sheet. The sample row (EXAMPLE Residential building permit) is skipped if you leave it as it is; change it or type below it (1.4.4).
2. **Choose file (optional):** an `.xlsx`, `.xls` or `.csv` file, up to 5 MB. It is read in the browser (SheetJS, bundled in `meck_component_base/libraries/sheetjs`) and is never uploaded. Its cells fill **Or paste cells**, where you can also paste cells copied from Excel.
3. **Sheet:** shown when the workbook has more than one visible sheet.
4. **First row is headings** (checked by default): the first row is skipped and columns are matched by heading, in any order: Service (“service”, “item…”, “description”, “name”) and Fee (“fee”, “amount”, “cost”, “price”, “charge”, “rate”) are required; Category, Unit and Notes are matched when present. If the headings do not name Service and Fee, columns are read in order (Category, Service, Fee, Unit, Notes). If no heading matches at all, the first row is imported as a fee.
5. **Preview:** how many fees will be added (or replace the current ones), lines that will be skipped (no service or fee), and the first 5 rows. Nothing changes.
6. **When importing:** Add to the current list (default) or Replace the current list.
7. **Import.** The fees are added, the paste box is cleared and the choice goes back to Add. Saving the block with rows still in the paste box also adds them.

Limits: up to 200 fees per block; rows over the limit are left out and counted. Plain text only.

Update hook `fee_schedule_post_update_import_group` (1.3.0) turns the old `bulk_replace` setting into `bulk_mode` and sets `bulk_headings`.

## Design decisions

The adopted fee schedule PDF is a link field (URL), not a media field, so the block needs no media. Categories are free text grouped case-insensitively (an editor note flags case variants); uncategorized fees go last under “Other fees”. Unit and Notes columns are dropped automatically when no row uses them. Bulk paste reuses the staff_directory import pattern.

## Files

- `src/Plugin/Block/FeeScheduleBlock.php` – the Layout Builder block (“Fee schedule”, category “Mecklenburg Components”).
- `src/Element/FeeScheduleBuilder.php` – the block form, including the Import from Excel box.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalizing, render array.
- `src/EventSubscriber/LayoutBuilderPreviewSubscriber.php` – editor notes in the Layout Builder preview.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `assets/fee-schedule-import-template.xlsx` – the import template.
- `WCAG-2.1-AA-report.md` – test report.

Screenshots are in the separate Fee Schedule user guide; this package ships no screenshots.

## Theme-independent colors and type (1.4.1)

<!-- theme-independent 1.4.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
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
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .fee resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .fee--accent-primary-color-* rules and the unused
  --fee-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
