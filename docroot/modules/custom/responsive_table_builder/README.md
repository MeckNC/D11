# Responsive Table Builder

Build accessible data tables in a form and place them either as a
**Layout Builder block** or as a **field** on any content type. You set up the
table as it looks on a wide screen: rows, columns, and a `td` (data) or `th`
(header) type for each cell. On narrow screens or in narrow Layout Builder
columns, the table switches to **stacked cards** or to a **keyboard-scrollable
region**.

- Drupal `^10.3 || ^11` (tested on 10.6 and 11.4).
- No extra entity types, media types, or third-party libraries, and no CDN.
- Rendering uses a Single Directory Component: `responsive_table_builder:responsive-table`.
- Targets WCAG 2.1 AA.
- Version 1.1 adds **header color styles** (Mecklenburg County palette, every
  pair at least 4.5:1) and **CKEditor 5 in every cell** (your site's text
  formats; version 1.2.1 assumes no format machine name).
- Version 1.2 adds **Title and heading** settings (meck theme heading markup)
  and uses the meck color values as header style keys.
- Version 1.3 adds **Paste from spreadsheet**: paste cells from Excel or
  Google Sheets as plain text. No Office formatting is kept.
- Version 1.4 adds **Import from an Excel or CSV file** (.xlsx, .xls, .csv),
  read in the browser and loaded through the same paste path.

## Install (Acquia Cloud IDE or any Drupal site)

1. Unzip and upload the `responsive_table_builder` folder to
   `docroot/modules/custom/`. On a site with a `web/` docroot, use
   `web/modules/custom/` instead.
2. Run:
   ```
   drush en responsive_table_builder -y
   drush cr
   ```
3. Commit the module folder, then export config (`drush cex`). The module
   installs `responsive_table_builder.settings`, and you may also have added
   the field to a content type.

**Upgrading from 1.0 or 1.1:** replace the folder, then run `drush updb -y && drush cr`.
The update installs the settings with the defaults below. Existing tables keep
working without changes (see *Tables saved before 1.1*).

Settings live at **Configuration → Content authoring → Responsive Table
Builder** (`/admin/config/content/responsive-table-builder`, needs *Administer
site configuration*). Building tables needs no extra permission: anyone who can
use Layout Builder or edit the content can build tables. Which text formats a
person sees in the cells depends on their normal text format permissions.

## Use it in Layout Builder

1. Open **Layout** on a page. Click **Add block** in any section and region. It
   was tested in 1-, 2-, and 3-column sections.
2. Under **Content**, choose **Responsive Table Builder (table)**.
3. Optional: open **Title and heading** for a visible heading above the
   table (title, heading level H1–H6, display style, highlight, centered).
   See "Title and heading" below. The caption still names the table.
4. Fill in the builder in the side panel:
   - **Table caption** (required). This is a short title that screen readers
     announce. Choose **Visible** or **Visually hidden** (screen readers only).
   - **Description** (optional). It is shown above the table and linked to it
     with `aria-describedby`.
   - **Headings**: tick *Top row is headings* and/or *First column is
     headings*.
   - **Header colors**: pick a **Header style**, or keep **Default (theme)**.
     Then choose where it applies: column and row headings, column headings
     only, or row headings only.
   - **Table cells** (1.5.0): a compact grid with one plain text box per
     cell, labelled "Row 2, Column 3" for screen readers. Each row has **Up**,
     **Down** and **Remove**; each column has **Left**, **Right** and
     **Remove** (their screen-reader names say which row or column). **Add
     row** and **Add column** are under the grid. Wide tables scroll
     sideways inside the panel.
   - **Edit cell**: pick a cell in **Cell to edit** and select **Edit cell**
     to open one rich-text editor for links, bold, lists or line breaks, and
     the **Cell type** (Automatic, Data cell, Column heading, Row heading).
     **Done** puts the change in the table; **Cancel** leaves the cell as it
     was. Cells that already hold formatting show a short preview in the grid
     and are changed only here, so their formatting is never lost.
   - **Table size** (closed): type the number of rows and columns, then
     **Update table size**.
   - **Small screens and narrow columns**: pick **Stacked cards** or
     **Horizontal scroll**, then a **Breakpoint**: 480, 640 (the default), 768,
     1024, or a custom width from 240 to 1920 px.
5. Click **Add block** or **Update**, then **Save layout**.

The breakpoint measures the width of the space the table sits in, not the
screen. A table in a narrow column of a 3-column section stacks even on a
desktop monitor. This uses CSS container queries, with a screen-width media
query fallback for older browsers.

## Import from Excel or CSV (1.5.0)

The shared **Import from Excel or CSV** group (`meck_component_base` 1.4.0,
the same in fee_schedule and staff_directory). It is the first thing in the
form, and open, for a new empty table; after that it sits closed under the
cells.

1. **Download a sample workbook (.xlsx)** shows the layout (a Table sheet and
   a How to use this sheet). The link gives the file type and size (1.6.2).
2. **Choose file** (.xlsx, .xls or .csv, up to 5 MB) or copy cells in Excel
   or Google Sheets and paste them into **Or paste cells**. The file is read
   in your browser and never uploaded; its cells fill the paste box.
3. **Sheet**, **First row is headings** (on) and **First column is
   headings** (off).
4. **Preview** shows the size, what happens to the current table, and the
   first rows. Nothing changes.
5. For a table that already has content, **When importing**: **Add the rows
   below the current table** (default; a headings row in the import is then
   skipped) or **Replace the current table** (the caption, description,
   colors and mobile settings are kept).
6. **Import**.

What is imported:

- **Text only.** Bold, colors, fonts, links, comments, Office markup and any
  HTML typed into a cell are removed. Entities become characters; odd spaces
  are cleaned up; runs of spaces and line breaks inside a cell become one
  space. Add links or bold afterwards with **Edit cell**.
- Formulas keep the value the spreadsheet shows; a merged cell's value goes
  in its first cell.
- Tabs separate cells. Text without tabs is read as CSV. Trailing empty rows
  and columns are dropped.
- At most 30 rows × 10 columns (counting the rows already there when adding)
  and 4,000 characters per cell. Larger imports show an error on the paste
  box and change nothing.

## Use it as a field

1. Go to **Structure → Content types → (type) → Manage fields → Create a new
   field** and choose **Responsive table**. It has one value per field.
2. The default widget is the table builder, and the default formatter is the
   responsive table. The formatter has the **Title and heading** settings
   (printed once, above the table).
3. If the content type uses Layout Builder, place the field's block in the
   layout like any other field.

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
module attaches a small fallback stylesheet (`responsive_table_builder/heading_fallback`).
Headings inside the component use the next level down (capped at H6).

Highlight values are the meck `color` enum: `primary-color-teal`,
`primary-color-poppy-red`, `primary-color-poppy-red-adjusted`,
`primary-color-purple`, `text-color-black`, `text-color-adjusted-cool-gray`,
`text-color-white`, `secondary-color-cool-gray`, `secondary-color-gold`,
`secondary-color-blue`, `secondary-color-green`, `secondary-color-logo-blue`.

### Empty heading: the block Title is used (1.3.1)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Cell content and text formats

Each cell is a normal Drupal formatted text box (CKEditor 5), and the cell
stores its HTML and its text format. When the table is rendered, each cell is
filtered by its own format with `processed_text`, like any body field. The
format's filters, allowed tags, and cache tags all apply.

- **Allowed formats**: none checked by default, which means every format the
  editor may use (for example the site's "Simple"). Check formats to limit
  and order them. A cell whose saved format is later deleted or disabled
  shows as plain text, and a warning is logged.
  Change the list under *Text formats allowed in table cells* on the settings
  page.
- **Permissions are respected.** An editor only sees the allowed formats they
  have permission to use. The first one they can use is the default for new
  cells. If someone can use none of them, cells use the site's fallback format
  (plain text). A cell saved in a format the current editor cannot use keeps
  that format. Drupal's normal text format access rules then apply to that
  cell: core locks the box rather than letting the editor re-save it in a
  weaker format. This case was not tested.
- **Keep header cells short.** Every `th` cell shows the hint "Header cell:
  keep it short, a few words. It labels every value in its column or row and is
  repeated in the stacked mobile view." Header cells over 60 characters also
  get a visible warning with their length, including in the row previews.
- Headings, tables, images, and media inside cells are possible with
  `full_html`, but avoid them. They make tables hard to read with a screen
  reader and in stacked cards.
- Captions and descriptions are still plain text.
- Up to 4,000 characters of HTML source per cell.

### Tables saved before 1.1

Cells from version 1.0 have no text format. They render exactly as before,
through the module's own restricted list: `<a href>`, `<strong>`, `<em>`, `<b>`,
`<i>`, `<br>`, `<code>`, `<abbr title>`, `<sub>`, and `<sup>`, with unsafe URLs
removed. That list is stricter than `basic_html`. When you open such a row and
save, its cells get the editor's default format.

## Header color styles

The **Header style** select changes the background and text color of `th`
cells: column headers, row headers, or both. **Default (theme)** keeps the
module's normal light gray header (#e9eef3 with #333333 text, palette Black since 1.5.4), and it is the
default for new and existing tables.

When a style is chosen, the module:

- sets the style's **CSS custom properties** on the table wrapper
  (`--rtb-hs-bg` and `--rtb-hs-fg`) and the classes `rtb--hs
  rtb--hs-{style}`, and marks every styled `th` with `rtb__cell--hs`. The
  module's CSS uses them, so the colors are the same on meck, Olivero or any
  other theme, and text, links, and focus rings in the header always use the
  style's text color.
- Since 1.6.0 the style's theme classes (such as
  `bg-meckco-primary-color-purple`) are no longer printed on the cells: the
  colors never depend on the theme. They stay in the configuration, so a
  rollback to 1.5.x prints them again.

Links inside a colored header use the header's text color and stay
underlined. Their focus outline is 3 px in the same color, so links keep the
pair's ratio (at least 4.5:1) and the outline at least 3:1. Links in default
headers use #1a4d8f (7.2:1 on #e9eef3), because many theme link colors are made
for white (Olivero's #1475ad is only 4.3:1 on the gray header).

### Default styles

These come from the public CSS of the USWDS-based meck theme on
www.mecknc.gov. They were **not** read from the site's admin UI, so check them
against your theme (see *Caveats*).

| Key | Label | Theme class | Background | Text | Contrast |
|---|---|---|---|---|---|
| `primary-color-purple` | Purple, white text | `bg-meckco-primary-color-purple` | #211746 | #ffffff | 16.46:1 |
| `secondary-color-logo-blue` | Logo blue, white text | `bg-meckco-secondary-color-logo-blue` | #001e62 | #ffffff | 15.42:1 |
| `primary-color-teal` | Teal, white text | `bg-meckco-primary-color-teal` | #00768a | #ffffff | 5.31:1 |
| `primary-color-poppy-red-adjusted` | Poppy red adjusted, white text | `bg-meckco-primary-color-poppy-red-adjusted` | #d93838 | #ffffff | 4.59:1 |
| `color-faded-purple` | Faded purple, purple text | `bg-meckco-color-faded-purple` | #f5f5fa | #211746 | 15.15:1 |
| `color-overlay-gray` | Overlay gray, dark text | `bg-meckco-color-overlay-gray` | #f5f5f6 | #333333 | 11.60:1 |
| `secondary-color-cool-gray` | Cool gray, dark text | `bg-meckco-secondary-color-cool-gray` | #a1a1a4 | #333333 | 4.90:1 |
| `secondary-color-blue` | Blue, dark text | `bg-meckco-secondary-color-blue` | #5aa3d2 | #333333 | 4.58:1 |
| `secondary-color-gold` | Gold, dark text | `bg-meckco-secondary-color-gold` | #c1962e | #333333 | 4.61:1 |
| `secondary-color-green` | Green, dark text | `bg-meckco-secondary-color-green` | #b0d239 | #333333 | 7.29:1 |

**Left out on purpose:** poppy red #ef3e3d (white text is only 3.67:1, so the
adjusted red is offered instead), white text on gold, green, light blue, or
cool gray (all under 4.5:1), and gradient or image backgrounds. Zebra striping
was not added: striped body rows change the background behind links and data,
so every link color would need checking again.

Since 1.2.0 the keys are the meck theme color values. Tables saved with the
1.1.x keys (`meck_purple`, `meck_logo_blue`, `meck_teal`,
`meck_poppy_red_adjusted`, `meck_faded_purple`, `meck_overlay_gray`,
`meck_cool_gray`, `meck_blue`, `meck_gold`, `meck_green`) keep their colors:
update 10101 renames the keys in the settings and in blocks, and old keys in
field data are mapped when the table is rendered. Update settings.php
overrides that use an old key.

### Change, add, or remove styles

The list is the config object `responsive_table_builder.settings`, key
`header_styles`. Each entry is:

```yaml
header_styles:
  primary-color-purple:              # machine name (meck value), stored with each table
    label: 'Purple, white text'      # shown in the select
    classes: bg-meckco-primary-color-purple   # space-separated theme classes
    background: '#211746'            # 6-digit hex
    text: '#ffffff'                  # 6-digit hex
```

Pick one way to change it:

1. **Settings page** (easiest): `/admin/config/content/responsive-table-builder`.
   Edit the YAML in *Header color styles*, then save. The form checks each
   style and shows a table of keys, classes, colors, and contrast. A pair under
   4.5:1, an invalid hex color, or an invalid class name is rejected with an
   error.
2. **Drush**: `drush config:edit responsive_table_builder.settings`, or
   `drush cset responsive_table_builder.settings header_styles.primary-color-teal.background '#005f70' -y`.
3. **Config sync**: edit `responsive_table_builder.settings.yml` in your config
   sync directory and run `drush cim`. Remember to `drush cex` after using
   options 1 or 2, or the next deploy will undo the change.
4. **settings.php override** (per environment, not exported):
   ```php
   $config['responsive_table_builder.settings']['header_styles']['primary-color-teal']['background'] = '#005f70';
   ```

The ratio is checked again at render time. A style loaded from config (for
example, a settings.php override) that falls under 4.5:1 is ignored, and its
tables use the default header colors. Removing a style does the same for the
tables that used it. Changes show up straight away, because rendered tables
carry the `config:responsive_table_builder.settings` cache tag.

## Limits (by design)

- **No `colspan` or `rowspan`.** Merged cells are hard to make reliable for
  screen readers, and they cannot be turned into stacked cards. Split complex
  tables into simpler ones instead.
- **Size limits**: up to 30 rows and 10 columns, and 4,000 characters of HTML
  per cell.
- **Header cells**: only the first row and/or the first column act as
  automatic headers. You can make other cells `th` one by one, and pick
  `scope=row` or `scope=col` for each.
- **Custom breakpoints** need JavaScript, because they use a ResizeObserver.
  The preset breakpoints work with CSS alone. Without JavaScript, a custom
  breakpoint table keeps the desktop layout, and its scroll region stays
  focusable.

## How it renders (accessibility notes)

- **Semantic table**:
  - `<caption>` is the first child.
  - The first row goes in `<thead>` when *header row* is on.
  - Every `th` gets `scope="col"` or `scope="row"`.
  - `aria-describedby` points to the description.
- **Stacked cards**:
  - Below the breakpoint, each body row becomes a card. The row header is the
    card title.
  - Each value shows its column header above it. That label is a real,
    `aria-hidden` `<span>`, not a CSS `::before`, so it is visible, can be
    translated, and is not read twice.
  - The table, rowgroup, row, columnheader, rowheader, and cell roles are set
    explicitly, because browsers drop table semantics when a table's CSS
    `display` changes. Screen readers still announce headers through
    `scope`.
- **Horizontal scroll**:
  - The table keeps its layout inside a region with `role="region"` and
    `aria-labelledby` pointing to the caption.
  - The region has `tabindex="0"` and a 3 px focus outline, so keyboard users
    can scroll it with the arrow keys.
  - A visible hint says how to scroll.
  - With JavaScript, the hint and `tabindex` appear only while the table
    actually overflows. The caption stays in view while the table scrolls.
- Text spacing (SC 1.4.12), 200% and 400% zoom, and 320 px width work with no
  clipped content and no page-level horizontal scrolling. The scroll mode's
  own region is the allowed exception for data tables under SC 1.4.10.
- Forced-colors (Windows High Contrast) keeps borders and focus outlines.
- **Print** always shows the full desktop table, with the scroll hint hidden.
- **Header styles** keep every text, link, and focus color pair at 4.5:1 or
  more, measured from rendered pixels at 1280 and 390 px in the tests.
- **Theme-colored header rows** (1.6.3): text inside a header cell (for
  example the `<p>` that plain-text cells print) takes the cell's color, so a
  theme that colors the header cell (the meck theme's teal first header row
  with white text) is not undone by the theme's own paragraph color. On the
  meck theme, links in that row use the cell's white, underlined, with a 3 px
  white focus outline (5.31:1 on teal).
- **Gray header focus** (1.6.4): on the meck theme, links in the gray header
  cells (#e9eef3: row headers and header rows after the first) get a
  0.25rem palette County 2027 Bright Blue #2058ca focus outline (5.43:1 on
  #e9eef3) instead of the theme's #2491ff (2.74:1).
- **Muted text** (1.6.4): stacked-card column labels use
  `--meck-block-muted`, reset on the table to palette County 2020 Dark Grey
  #5d594d (7.00:1 on white).
- **Formatted cells**: paragraphs and lists in cells render in the desktop
  table and in stacked cards. Outer margins are removed so cells keep even
  padding, and list bullets stay inside the cell.
- The builder:
  - Every input is labelled with its cell position.
  - **Edit cell** moves focus to a short "Editing Row N, Column M" note above
    the editor; **Done** returns focus to the cell.
  - In the Layout Builder side panel, the CKEditor toolbar fits the panel.
    Extra buttons go under "Show more items". Toolbar dropdowns and the link
    balloon open above the panel.
  - The AJAX buttons move focus to a sensible place and announce what
    happened through `Drupal.announce` and a visible status message.
  - Without JavaScript, every button still works as a normal form submit.

### Manual screen reader testing is still required

Automated checks were run: axe-core, the Chromium accessibility tree, and
keyboard and zoom checks. These do **not** replace testing with real assistive
technology. Before production, test with **NVDA + Firefox/Chrome**, **JAWS +
Chrome/Edge**, and **VoiceOver on iOS Safari and macOS Safari**. Test
**stacked mode** especially: check that cells announce their column and row
headers, that table navigation commands (for example Ctrl+Alt+Arrow) still
work, and that the label text is not read twice.

## Developer notes

- Data is stored as JSON. A field stores it in a `text` (big) column; a block
  stores it as config with a full schema. Both pass through
  `TableData::normalize()`, which sanitizes cells and clamps the size.
- `ResponsiveTableBlock::defaultConfiguration()` deliberately has
  `'table' => []`. Default rows there would be deep-merged into the saved rows
  by `BlockPluginTrait::setConfiguration()`.
- Theming: override the SDC from your theme, or set the CSS custom properties
  on `.rtb`, such as `--rtb-border`, `--rtb-head-bg`, `--rtb-head-link`, and
  `--rtb-focus`.
- Settings helpers are in `TableSettings`: `headerStyles()`,
  `validateStyle()`, `contrast()`, `formatsForAccount()`. The SDC gets
  `header_style`, `header_bg`, and `header_fg` props. `cells[].content` is a
  string or a render array (`processed_text`).
- The CSS is generated by `tools/gen-css.py`, which is not shipped in the zip.
- Paste parsing and cleaning is in `TablePaste::parse()` / `cleanCell()`
  (no Drupal dependencies). Unit tests: `tests/src/Unit/TablePasteTest.php`,
  runnable with Drupal's PHPUnit setup or any PHPUnit 10/11 with an
  autoloader for the module namespace.

## Caveats

- **The palette came from public CSS, not your admin UI.** The theme class
  names and hex values were taken from the CSS that www.mecknc.gov serves.
  Before relying on them, check that those classes exist in your theme build,
  and that the theme's hex values match the table above. If they differ, the
  module's colors win in the table, because its rule is more specific and uses
  the configured hex. Update the config so the two agree.
- The meck theme's focus color (#2491ff) is only 1.66:1 on teal and 2.74:1 on
  the gray header, so the module uses the header's own text color for focus
  rings inside styled headers and the teal row, and Bright Blue #2058ca in
  gray header cells (1.6.4).
- CKEditor adds `data-list-item-id` to list items. Formats like core's Basic HTML strip it on
  output.
- Saving with an empty caption shows "Table caption is required." twice in
  the Layout Builder panel: once in the message area and once under the field.
  The module sets the error once. The second copy most likely comes from
  core's messages being shown in two places in the panel.

## Theme-independent colors and type (1.6.0)

<!-- theme-independent 1.6.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Picker everywhere (Mike, 12:16 PM ET): the table's "Header style" and the
  settings page "Text color" use the MeckNC Colors picker (button + dialog).
  Header styles show as swatches (background with its text color and
  contrast); saved values stay the style keys and text refs. Without
  meck_colors they stay selects.
- Styled header cells take their colors only from the validated --rtb-hs-bg
  / --rtb-hs-fg variables; the style's theme classes (bg-meckco-*) are kept
  in configuration but no longer printed, so header colors are identical on
  meck, Olivero or any theme.
- The header style background picker already offers every visible palette
  group with a 4.5:1 text check; unchanged.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
