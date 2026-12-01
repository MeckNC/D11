# Meck budget book (meck_budget_book) 1.8.4

Publishes Mecklenburg County's online budget book from the Budget office Excel
templates. Every chapter and every agency has **one permanent page**. Each
budget year is a data set stored in the module's own database tables, and
every page has a **year picker** and a **compare** option.

Covered: Budget at a glance, Budget Summaries, Revenue Detail, Expenditure
Detail, agency pages (budget overview, positions, programs, funding
adjustments), Non-departmental, Capital Improvement Program and Financial
Appendices, and (1.9.0) an Introduction written for the web: Transmittal
Letter, Executive Summary, Budget Roadmap, Budget Process Overview, Balanced
Scorecard Development, Program Review & Deep Dive. Not covered by design:
history, county seal, leadership and performance measures.

## Requirements

- Drupal ^10.3 || ^11. Core only, no contributed modules, no Composer
  libraries. PHP's `zip` extension reads the .xlsx files (standard in
  Drupal hosting).
- No new media types or content types are added.

## Install

**Updating to 1.8.4 (from 1.8.3):** replace the module folder and run
`drush cr` to rebuild the services and routes. No database update is required.

**Updating to 1.5.1 (from 1.5.0):** replace the folder and run
`drush updb -y && drush cr` (no update hooks, no settings change). 1.5.1
makes the **Department budget** block print the theme's own container
markup (`div.grid-container` > `.grid-row.grid-gap` >
`.grid-col`, the same as the meck theme's Datum components), so it keeps
the 1,400-pixel site width and the theme's gutters and lines up with the
blocks around it. The Budget book block is unchanged. See Blocks.

**Updating to 1.5.0 (from 1.4.3):** replace the folder and run
`drush updb -y && drush cr` (no update hooks, no database changes). 1.5.0
adds the **Department budget** block; nothing else changes.

**Updating to 1.4.3 (from 1.4.2):** replace the folder and run
`drush updb -y && drush cr` (no update hooks). 1.4.3 makes budget tables
ignore the meck theme's `.text-editor-table-responsive` table wrapper
(`overflow-x:auto; white-space:nowrap`): budget tables carry
`data-once="article"`, so the theme's `once('article', 'table')` skips them,
and `js/mbb-fit.js` unwraps any wrapper inside `.mbb` and checks the real
table width against `.mbb-table-wrap`. A theme that wraps tables some other
way is neutralized by CSS inside `.mbb`. Layout is tuned for a 1600px
screen (Contents 272px, gap 32px, tighter padding on 7+ column tables).

**Updating to 1.4.2 (from 1.4.1):** replace the folder and run
`drush updb -y && drush cr` (no update hooks).

**1.4.2 tables in narrow columns:** every budget table measures itself
against its column (`js/mbb-fit.js`, ResizeObserver) and switches to
stacked cards (`.is-stacked`) when it would not fit, so the about 625px
meck content column next to Contents never clips Comments or Revenue
generated and the page never scrolls sideways. Without JavaScript a
container query by column count does the same (`.mbb-table-wrap--c4`
to `--wide`); a 36rem container still stacks every table.

Updating from 1.1.0, 1.1.1, 1.1.2, 1.1.3, 1.1.4, 1.1.5, 1.1.6, 1.1.7, 1.2.0 or 1.2.1:
delete the old folder, put the new one in its place, then run
`drush updb -y && drush cr`. 1.1.1 through 1.3.0 have no database updates
(updb reports none) and no data changes (1.3.0 adds an optional
`aliases` list to department records in the existing JSON). `drush cr` is required for 1.2.0:
it removes the five chapter page routes (the book is now one page at
`/budget`) and picks up the new templates and CSS.

Updating from 1.0.0 or 1.0.1: delete the old folder, put the new one in
its place, then run `drush updb -y && drush cr`. Two database updates run:

- **10100** fills in the new **Focus area** for every department in every
  stored year from the Scorecard focus-area tags already imported (see
  "Focus areas" below). Imported figures are not changed.
- **10101** lets the Budget editor role use the Navigation sidebar when the
  Navigation module is on (no change otherwise).

Imported data is kept and **no workbook needs to be imported again**.

1. Upload the `meck_budget_book` folder to `web/modules/custom/`.
2. Run `drush en meck_budget_book -y && drush cr`.
3. Go to **Annual budget > Manage years** (`/admin/budget/years`) in the
   admin toolbar.

Installing adds:

- The permission **Administer budget book** (restricted).
- The role **Budget editor** with that permission. On install the role also
  gets "Use the toolbar", "View the administration theme" and "Use the
  administration pages and help" when those permissions exist.
- Two tables: `meck_budget_year` (one row per fiscal year) and
  `meck_budget_data` (one row per year, workbook and table). Uninstalling
  removes them, the role and all imported data.

## The /budget page

The module renders the full budget book at `/budget` and the agency list
at `/budget/agencies`. Both default to the newest published fiscal year,
even if that year has no Budget at a glance workbook. Readers can choose
another published year with `?fy=`. Budget editors can preview drafts with
`?fy=YYYY&preview=1`. When no annual budget has been published, both routes
show “No annual budget has been published yet.”

The module reserves `/budget` and paths below it during inbound alias
processing. Existing content and aliases are preserved. An existing budget
node can still be reached by its direct node path.

## Introduction (1.9.0)

An Introduction chapter on /budget, right after Budget at a glance, and a
page for each text section at `/budget/introduction/{section}`:
`transmittal-letter`, `executive-summary`, `budget-process-overview`,
`balanced-scorecard`, `program-review`. OMB writes each section for the web
each year (Content > Budget book > Text and workbooks > Introduction > Edit
section): an optional title (the Scorecard's default carries the years,
"FY2027–FY2030 Balanced Scorecard Development"), a kicker, a one or two
sentence summary, up to four key facts, the body (Filtered HTML; each
Heading 3 becomes an "On this page" link) and an "In plain words" line. No
PDF content: the point is that residents read the budget here.

- **On /budget:** a list of the sections beside a preview of the chosen one
  (ARIA tabs; every preview shows without JavaScript), then the **Budget
  Roadmap**: the Interactive timeline component (the "process" chapter from
  components, renamed), horizontal, edited under Introduction > Edit
  roadmap. The Roadmap has no Contents entry of its own.
- **A section page:** the Contents nav with Introduction open, a progress bar
  over the text sections, the kicker, read time, the summary and fact chips,
  "On this page", the key figure cards (Executive Summary only), the body,
  "In plain words", and Previous / Next (the Roadmap links to
  /budget#budget-process).
- **Storage:** the year's texts JSON (`intro_<section>`, like the chapter
  intros); no table, field or config change. A section with no summary and
  no body is not shown, has no Contents link and its page is a 404.
- **New year:** the text is copied from the newest published year, unchecked;
  the Roadmap starts empty. Review and publish lists sections that show but
  are not checked.
- **Example text:** `drush php:script ../scripts/meck-budget-intro-examples.php`
  (`--fy=`, `--published`, `--replace`, `--clear`) fills the empty sections and
  the Roadmap with text marked "Example text", to try the pages.

## Pages

| Page | Path |
| --- | --- |
| The budget book, one page: Budget at a glance, every chapter, then Agencies (department cards by focus area, then Non-departmental) | `/budget` |
| A chapter on that page | `/budget#summaries`, `/budget#revenue`, `/budget#expenditure`, `/budget#capital`, `/budget#appendices`, `/budget#agencies` (and `/budget#glance`) |
| One table on that page | `/budget#mbb-{table}`, for example `/budget#mbb-revenuebysource` |
| Jump to an agency (no-JS form target) | `/budget/agency?agency={slug}` or `?q={words}` |
| Agency budget list | `/budget/agencies` |
| One agency | `/budget/agency/{slug}` (for example `/budget/agency/public-library`) |
| Non-departmental | `/budget/non-departmental` |

Query options on every page: `?fy=2026` picks a year and
`?fy=2027&compare=2026` adds a comparison. With no `fy`, the page shows the
**newest published fiscal year**. Years are always sorted by fiscal year,
never by the date they were imported. An agency that does not exist in the
chosen year shows a short notice and links to the years that have it.

**Removed in 1.2.0:** `/budget/summaries`, `/budget/revenue`,
`/budget/expenditure`, `/budget/capital` and `/budget/appendices`. They have
no routes and no redirects, so they answer "Page not found" (404). Link to
`/budget#revenue` and so on instead. Admin "View" links, the review preview
and the agency-page Contents already do.

## Finding an agency (1.1.0)

- **Jump to an agency** box on `/budget` and on every agency page: a
  combobox (type to filter, arrow keys, Enter opens the page). Without
  JavaScript it is a select list and a **Go** button that sends a GET
  request to `/budget/agency`.
- On agency pages (1.6.1) a **Full approved budget** outline button next
  to Go opens that fiscal year's full book (`/budget`, or `/budget?fy=YYYY`
  when a year was chosen). It is not shown on `/budget`. The search field
  is narrower so the buttons fit beside it.
- The jump list and the **Previous** and **Next** agency links on each
  agency page follow one order (1.1.4): the county departments A to Z, then
  Non-departmental last (its option reads "Non-departmental (countywide
  costs)"). The links wrap around.
- Previous and next are slim outline buttons (`usa-button
  usa-button--outline mbb-pn`, 12px corners, chevron icons, at least 44px
  tall) named "Previous agency: ..." and "Next agency: ..." for screen
  readers.
- **Agency budgets** on `/budget#agencies` has two parts (1.1.4):
  **Departments** (`#agencies-departments`) and then **Non-departmental**
  (`#agencies-nondept`, one card with its total that links to its page).
  Non-departmental is no longer a card under Internal services.
- **Department cards**: each card shows the department's total budget and
  full-time positions for the year shown, grouped by focus area. A filter
  box narrows the cards. The **Sort departments** toggle has 3
  buttons: **By service area** (grouped by focus area, the default),
  **A–Z** and **Largest** (one list of every card, by name or by budget
  total, largest first). The filter works in all 3. The buttons use
  `aria-pressed`, Tab or the arrow keys move between them, and the status
  line announces the count and the sort ("Showing 26 of 26 departments").
  The filter and sort apply to departments only. Without JavaScript the grouped
  view shows. In a Budget book block the cards are not grouped, so only A–Z
  and Largest show, with A–Z selected first.

## Focus areas

Every department has a **Focus area**: one of the 5 Scorecard focus areas
(Healthy and Thriving Community; Learning and Educational Opportunities;
Jobs and Economic Opportunities; Environment, Culture, and Recreation;
Safe and Prepared Community) or **Internal services**.

- The Agency template's Settings sheet has a **Focus area** row (drop-down).
  Import reads it.
- If the row is empty or the workbook is older, the department keeps its
  current focus area. The 27 FY2027 agencies (26 departments and Non-departmental) start with the values in
  `Spec::FOCUS_DEFAULTS` (set by update 10100 and for new years); each was
  chosen by the focus area with the most tagged FY2027 expense, with
  internal-service tags pooled. A department with no value shows under
  Internal services.
- **Annual budget > Manage agencies** shows the automatic value for each
  agency and lets you override it per year. Choose "Automatic" to clear an
  override. Overrides survive a re-import.

## Page layout

- Budget pages render their own H1 inside `.mbb-wrap`, which uses the
  theme's standard content margins; the theme page title is hidden on
  budget routes so there is one H1.
- `/budget` (since 1.2.0 the whole book on one page) and the agency pages have a left **Contents** nav that looks
  and works like the meck_ordinance 1.1.6 Contents (same markup pattern
  with an `mbb__` prefix, same CSS values, same 900px breakpoint, same
  script behavior; see "Contents nav (1.1.6)" below). It lists every chapter in book order (Budget
  Summaries, Revenue Detail, Expenditure Detail, Capital Improvement
  Program, Financial Appendices) and then **Agencies** as the final
  chapter. Agencies has an "All agency budgets" link to `/budget#agencies`
  and two sub-sections (1.1.4): **Departments** (every county department A
  to Z) and then **Non-departmental** (a "Non-departmental overview" link
  and its programs, which link to the `#mbb-program-N` sections of its
  page). Every chapter and sub-section has a toggle (a button with
  `aria-expanded` and `aria-controls`); a sub-section's toggle also labels
  its list (`aria-labelledby`). Since 1.1.5 every list starts collapsed,
  like the meck_ordinance nav: a list opens when you scroll into its
  sections on the page (a chapter on `/budget` opens as you scroll into it; the
  programs on the Non-departmental page, which opens Agencies and
  Non-departmental) and closes again when you scroll back above them or on
  past the last one (at the very bottom of a page the last section is still
  current, so its list stays open). Only the lists that hold the section you are reading
  are open; a list you open or close by hand stays that way until you
  scroll into a different list. If keyboard focus is inside a list that
  closes, it moves to that list's toggle. The toggle that holds the section you
  are reading is marked like the ordinance's current article (poppy bar on
  the left, light gray background); before the first listed section the
  chapter and sub-section that hold the page shown are marked, with hidden
  text "(this page)" or
  "(includes this page)". On a department page nothing on the page matches
  a list (the department links are other pages), so Agencies and
  Departments stay collapsed but marked; open them to reach the
  department, marked `aria-current="page"`. The nav is sticky on desktop
  with the current section marked as you scroll, and a **Contents** bar on
  phones (it names the section you are reading, or the page until you
  reach one, when the theme leaves room beside the button) opens the list
  as a panel over the page (Close, the backdrop or Escape closes it and
  focus returns to the bar). Without JavaScript every list shows inline. Agency pages keep the "Jump
  to an agency" box and previous and next links. Since 1.6.1 an agency
  page's Contents ("Agency contents") lists only that page's own sections,
  as in-page links: At a glance, Budget overview, Position summary, Total
  expense over three years, Programs (one link) and Major funding
  adjustments, each only when the page shows it (comparing years drops
  Position summary and the three-year chart). The full book list above is
  on `/budget` only.
- On `/budget` (1.2.0) each chapter is a `<section class="mbb-chap">` with
  a stable id (`glance`, `summaries`, `revenue`, `expenditure`, `capital`,
  `appendices`, then `agencies`), an H2 and its tables at H3, a rule above
  it like the ordinance articles, and a **Back to top** button at its end
  (the meck_ordinance 1.1.6 control: `usa-button usa-button--outline`,
  arrow-up icon, hidden in print). A Contents click or Back to top scrolls
  smoothly (instantly with reduced motion), moves focus to the heading (the
  H1 for Back to top) and updates the address (`pushState`). Since 1.2.1
  Back to top goes all the way to the top of the page (scroll position 0,
  above the site header) and focuses the H1 without moving the page.
  Everything is
  rendered in the page, nothing is lazy, so find in page and anchors work.
  Page weight with the example data: about 1.0 MB of HTML (about 74 KB
  gzipped), about 16,500 elements and 1,900 table rows.
- In-page links (`/budget#agencies`, "On this page", the Contents nav and
  the focus-area groups) and every heading on budget pages stop below the
  meck theme's sticky header and its round logo. The clearance is the CSS
  variable `--mbb-header-h` in `css/mbb.css`: 7.5rem under 64em and 9.5rem
  at 64em and up, the same as meck_ordinance (the live header with its
  logo measures 90px and 150px),
  plus the admin toolbar height Drupal reports
  (`--drupal-displace-offset-top`), and never less than the site header
  height measured by `js/mbb-nav.js` (`--mbb-hdr`, 1.2.1: the mecknc.gov
  header is counted while still static at the top, because it turns fixed
  once the page scrolls). On phones, pages with the Contents nav also clear the
  Contents bar. Another theme can set `--mbb-header-h` on `:root`.
  Because the meck header pins only after the page scrolls,
  `js/mbb-anchor.js` lines the target up again once the jump settles and
  stops as soon as the visitor scrolls, types or touches the page.

### Contents nav (1.1.6)

Since 1.2.0 `/budget` is the whole book: `Builder::buildBook()` renders
Budget at a glance, each chapter (`mbb_chapter` template) and the agency
grid, and `Builder::chapterNav('book', ...)` returns in-page links
(`#revenue`, `#mbb-revenuebysource`, `#agencies`); on agency pages the same
nav links to `/budget#...`. There is no chapter pager. The phone bar names
the section you are reading ("Budget at a glance" at the top).
`Builder::chapterUrl('revenue')` gives `/budget#revenue` for code that used
to link a chapter route.

The Contents nav is the meck_ordinance 1.1.6 pattern, class for class:

| meck_ordinance | meck_budget_book |
| --- | --- |
| `.meck-ord__mbar`, `.meck-ord__mtoggle`, `.meck-ord__where` | `.mbb__mbar`, `.mbb__mtoggle`, `.mbb__where` |
| `.meck-ord__layout`, `.meck-ord__side`, `.meck-ord__main` | `.mbb__layout`, `.mbb__side`, `.mbb__main` |
| `.meck-ord__side-hd`, `.meck-ord__close`, `.meck-ord__scrim` | `.mbb__side-hd`, `.mbb__close`, `.mbb__scrim` |
| `.meck-ord__tart`, `.meck-ord__tog`, `.meck-ord__tlink`, `.meck-ord__tico` | `.mbb__tart`, `.mbb__tog`, `.mbb__tlink`, `.mbb__tico` |
| `body.meck-ord-lock`, `--meck-ord-top`, `--meck-ord-mbar` | `body.mbb-lock`, `--mbb-top`, `--mbb-mbar` |

- **Wider than 900px:** a 300px sidebar (2px border, 12px corners) to the
  left of the content, below the page heading, sticky at
  `--mbb-sticky-top`.
- **900px and narrower:** a Contents bar (outline button with the list
  icon, then the current section) between the page heading and the
  content. It sticks to the top of the screen, or just under a site header
  or admin toolbar that is fixed or sticky at that moment. The button opens
  Contents as a card over the page (10vh from the top, up to 80vh tall)
  with a dimmed backdrop; the page behind does not scroll.
- **Content-driven differences:** Agencies has a third level (the
  Departments and Non-departmental sub-section toggles, indented one step);
  "Budget at a glance" is a plain top link; every list starts collapsed
  and opens as you scroll (1.1.5); the bar names the page until you reach
  a listed section.
- **Sticky header (1.1.6 fix):** the mecknc.gov header is static at the top
  of the page and becomes `position: fixed` once you scroll. 1.1.5 looked
  for fixed headers only once, at page load, so it missed it and the bar
  stuck to the very top of the screen, behind the header: on a phone the
  Contents bar was hidden as soon as you scrolled. 1.1.6 checks the header
  on every scroll and puts the bar just under it.
- Until the script runs, and without JavaScript, the bar is hidden and the
  whole Contents list shows in the page above the content.
- `--mbb-header-h` (sidebar and anchor clearance under the sticky header)
  matches the ordinance's `--meck-ord-sticky-top`: 7.5rem, 9.5rem from 64em.

## Admin screens

Toolbar item **Annual budget** (book-open icon) with three children. All
need **Administer budget book**.

| Screen | Path |
| --- | --- |
| Annual budget (goes to Manage years) | `/admin/budget` |
| Manage years (years, templates, EXAMPLE files) | `/admin/budget/years` |
| Manage chapters (page text and the 6 chapter workbooks for a year) | `/admin/budget/chapters?fy=2027` |
| Manage agencies (agency workbooks, focus areas, filters) | `/admin/budget/agencies?fy=2027` |

The year wizard keeps its 1.0 paths under `/admin/content/budget-book`.
The old dashboard path `/admin/content/budget-book` redirects (301) to
Manage years. The old "Budget book" link under Content is gone.

| Wizard screen | Path under `/admin/content/budget-book` |
| --- | --- |
| Start new budget year | `/start` |
| Step 1, departments | `/{fy}/departments` |
| Step 2, workbooks and imports | `/{fy}` |
| Import one workbook | `/{fy}/import/{item}` |
| Edit page text | `/{fy}/text/{page}` |
| Step 3, review and publish | `/{fy}/review` |
| Delete a year | `/{fy}/delete` |
| Blank template download | `/template/{key}` |
| EXAMPLE workbook zip | `/examples/FY2026`, `/examples/FY2027`, `/examples/broken` |

## Starting a year (wizard)

1. **Start new budget year.** Enter the fiscal year and stage (Recommended
   or Adopted). The draft copies the departments and page text of the
   newest published year (or the default department list if nothing is
   published). No numbers are copied.
2. **Departments.** Untick defunct departments and add new ones, one per
   line. Removing a department that already has data asks you to confirm.
   A new name that is like, but not exactly, an agency from an earlier year
   opens a confirmation screen first (1.3.0, see Agency name matching).
3. **Workbooks.** One screen lists the 6 chapter workbooks (with the tables
   each one holds) and every department. Each row has a status (Uploaded or
   Not uploaded, shown with an icon and words) and, on the right, an
   **Import** button and a **Download template** link. Every row starts as
   Not uploaded. The page text to check is listed on the same screen. From
   1.4.0 departments can also be added, renamed and removed on this screen
   (see Departments on the year page).
4. **Import.** Upload the .xlsx. The file is checked first: sheet names,
   column headers, table names, numbers and the Settings sheet (fiscal year
   and agency). Problems are listed by sheet and cell in plain words and
   nothing is saved. A clean file shows a preview with row counts and totals;
   choose **Save**. If that workbook was imported before, the preview names
   the earlier file and date and you must tick the replace box first. If
   the Settings agency name is only like the row's agency, the preview asks
   whether it is the same agency (1.3.0).
5. **Review and publish.** A checklist shows missing workbooks, unchecked
   text, import warnings and EXAMPLE data. Preview links open each page for
   the draft year. Publish (with "Publish anyway" if items are open), or
   Unpublish later.

Years can be imported in any order. Publishing an older year never changes
the default; the newest published fiscal year is always the default.

## Departments on the year page (1.4.0)

The year page (`/admin/content/budget-book/{fy}`, permission
`administer budget book`) has a **Departments** section below the chapter
workbooks: a table captioned "Departments in FY2028 (27)" with Status,
Department, Workbook and Actions.

**Row actions:** **Import**, **Download template** and a pencil **Edit**
button.

- **Download template** downloads the blank Excel "Agency page" workbook
  (`meck_budget_book.template`, key `agency`). It is the same file for every
  department; fill in Settings B4 with the agency name. The link's accessible
  name is "Download template for <name>". Chapter rows have the same link
  for their own workbook.
- **Edit** (built-in pencil SVG since 1.4.1, aria-hidden and
  focusable="false", currentColor, 16px; screen-reader name "Edit
  <name>") is a disclosure button (`aria-expanded`, `aria-controls`). It
  opens a small menu with **Rename** and **Remove**. Enter or Space opens it
  and moves focus to Rename; Escape closes it and returns focus to the
  button; Tab out or a click elsewhere closes it. Only one menu is open at a
  time. Without JavaScript the button is hidden and Rename and Remove show as
  plain links. On phones (under 40rem) each row is a card and every button
  and menu item is at least 44px.
- Non-departmental can be renamed but not removed; its menu says so.

**Add department** (button above the table) opens a panel: Name, Kind
(Department or Non-departmental, one Non-departmental per year) and
Service area. The name goes
through the 1.3.0 name check. An exact match (same address, current or old
name) is refused if that agency is already on this year's list; otherwise it
is put back on its old address (with its old names) with no question. A likely match
asks "Is <name> an existing agency?" with the suggestions and **Create as
a new agency**; nothing is picked and nothing is linked until you choose.
Linking keeps the agency's address and data; the typed name becomes its
name for this year and the earlier name is kept as an old name.

**Rename** opens inline under the row. The address (slug) never changes,
so the agency keeps its page, its data sets and the year compare. The old
name is saved in `aliases`, so workbooks and later years with the old name
still match. **Show the new name in earlier years too** is unticked by
default: earlier years keep the name printed in them. Ticked, every year
that lists the agency shows the new name (old names are still kept). The
panel lists the old names already remembered. A name already used by
another agency is refused.

**Remove** opens a confirm page
(`/admin/content/budget-book/{fy}/department/{slug}/remove`). It lists
the workbook and import date that will be deleted and says other years are
not touched. Tick "Yes, remove ... and delete its FY.... data", then
**Remove department**. Only this year's row and data set (`agency:SLUG`
for this FY) are deleted. The address and old names are kept (in other
years, or in the state key `meck_budget_book.retired_agencies` if no other
year lists it), so adding it back later finds it again. It can't be undone
except by importing the workbook again.

**Published years.** Add, rename and remove work on a published year too,
with a warning box that the change shows on the live site right away.

**Errors** use the error summary pattern: a "There is 1 problem" box at the
top (focused, one link per problem) and an inline message on each field.

**Logging.** Every add, rename and remove is logged (type
`meck_budget_book`, notice) with the year, the names, the address, the user
and, for renames, the years changed; for removes, the file deleted.

## Agency name matching (1.3.0)

An agency's address (slug, for example `office-of-economic-development`)
ties it to itself across years: its page, its data sets (`agency:SLUG`) and
the year compare. Agencies are the department list stored with each year;
they are not nodes.

**Where it asks.** On Step 1: Departments, every new name is compared with
every agency in every year (current and former names). On the Import
preview, an Agency workbook's Settings B4 is compared with its row.

**Confirmation screen (Step 1).** Shown only when at least one new name is
like an earlier agency. Nothing is saved until **Confirm and save**.

- Names that match exactly are listed in a closed "matched exactly" box and
  are linked with no question.
- Every other name is a fieldset (legend: the typed name) with one radio
  group: up to 3 suggestions ("Office of Economic Development - strong
  match, 100% - in FY2026, FY2027"), **Another existing agency** (shows a
  select of every agency with its years), and **Create as a new agency**.
  A checkbox "Show the agency as ... from FY.... on (it was renamed)" sets
  which name shows after linking.
- Defaults: a name with suggestions has no answer picked; a name with none
  starts on Create as a new agency.
- Confirm and save with any name unanswered (or Another existing agency
  with no agency chosen, or two names linked to one agency) shows an error
  summary at the top (role="alert", one link per question) and inline
  errors, and saves nothing.
- **Back to Step 1** returns with the ticks and typed names kept.
  **Cancel** goes to the workbook list and saves nothing.
- On save: Link reuses the agency's slug and record (focus area and so on;
  an agency unticked on Step 1 is kept). The other name goes into the
  record's `aliases`. Create as a new agency makes `Spec::slug(name)`.
  Every choice is logged (type `meck_budget_book`) with the user and score.

**Import preview.** If B4 is only like the row's agency (score 70 or more), a
required "Is this the same agency?" question appears with no answer picked.
Yes saves and adds the B4 name to `aliases`; No saves nothing. Lower scores
are refused as before.

**Rules** (`src/AgencyMatcher.php`, no Drupal dependencies):

- Exact: the same slug (`Spec::slug`: lower case, `&` as "and", no
  apostrophes or punctuation) as an agency's address, any name it had in any
  year, or any remembered alias.
- Otherwise a 0-100 score. Names are reduced to words: lower case, `&` as
  "and", punctuation dropped, simple plurals folded ("Parks" = "Park"), and
  the stopwords of, the, and, for, a, an, department, dept, office, county,
  mecklenburg removed. Score = 70% word-set match (word order ignored; each
  word pairs with its closest word if at least 80% alike by Levenshtein, or
  a 4+ letter abbreviation such as "Admin") + 30% whole-string similarity
  (Levenshtein and `similar_text`, averaged).
- 70 or more is offered ("possible match"); 85 or more is a "strong match".
  At most 3 suggestions, best first. Same words in another order score 100
  but are still asked, never linked on their own.
- Examples: "Economic Development Office" / "Office of Economic Development"
  100; "Parks & Recreation" / "Park & Recreation" 100; "Pubic Library" /
  "Public Library" 93; "Office of Tax Admin" / "Office of Tax
  Administration" 82; "Human Services" / "Human Resources" 56; "Board of
  Elections" / "Board of County Commissioners" 52 (not offered).

**Scripts.** Code that adds departments must not link a likely match on its
own. The FY2027 import script (1.3.0 copy in the release folder `script/`)
stops before changing anything, prints the suggestions and needs
`MBB_MAP="Typed name=slug;Other name=new"`.

**Tests.** `tests/src/Unit/AgencyMatcherTest.php`. In a site with core's
dev dependencies: `vendor/bin/phpunit -c core
modules/custom/meck_budget_book/tests/src/Unit`. Without Drupal:
`phpunit --bootstrap tests/bootstrap.php tests/src/Unit`.

## Excel templates

Blank templates are in `templates/excel/` and on Manage years:

| Key | File | Sheets |
| --- | --- | --- |
| glance | meckbb-at-a-glance-template-v1.xlsx | Key figures, Revenue by source, Expense by category |
| summaries | meckbb-budget-summaries-template-v1.xlsx | Choice Matrix, Agency and program, Scorecard focus areas, CMS funding, Central Piedmont funding, Staff summary, Staff changes |
| revenue | meckbb-revenue-detail-template-v1.xlsx | County dollar revenue, Assessed valuation, Property tax revenue, Sales tax allocation, Service districts, District other funding, Interest earned, Lottery distribution, County revenue comparison, Agency funding sources |
| expenditure | meckbb-expenditure-detail-template-v1.xlsx | Service areas, Financial categories, Debt service fund, Fund balance allocations, Education and literacy, Employee investments, General Fund history, All funds, Agency comparison, Enterprise reserves, Reserve projects |
| agency | meckbb-agency-template-v1.xlsx (one per department) | Programs, Budget overview, Funding adjustments (Settings has a Focus area row since template 1.1) |
| cip | meckbb-capital-program-template-v1.xlsx | Projects by start year, Capital maintenance, Debt ratios, Legal debt margin, Capital projects |
| appendix | meckbb-financial-appendices-template-v1.xlsx | Peer county tax rates, Tax rate history, Tax per capita, Revaluation budget, Fee changes |

Rules: fill the Settings sheet; keep sheet names, headers and table names;
headers such as "Budget year" and "Prior year" are turned into the right
FY labels on import; type plain numbers (no $, commas or words); no
formulas or merged cells; one .xlsx up to 10 MB. `templates/schema.json`
describes every sheet and column.

Template version: the templates are **version 1.1** (shown on each file's
Instructions sheet and on Manage years). Version 1.1 came with module 1.1.x
and added only the optional agency Focus area row, so workbooks made from
version 1.0 templates (module 1.0.x) still import. The `-v1` in the file
names is the major template version and does not change for 1.1. The
EXAMPLE workbooks are version 1.0 files (no Focus area row) and import
as they are.

## EXAMPLE data (not official)

`examples/FY2026` (32 files, Department of Community Resources included) and
`examples/FY2027` (33 files) are made-up numbers for testing. Every file has
EXAMPLE in its name and "EXAMPLE DATA - NOT OFFICIAL" in Prepared by. Pages
built from them show an "Example data for testing" notice and the review
step flags them. `examples/broken/` holds one file with three deliberate
errors to see the error messages.

To load a whole example set at once instead of 33 uploads (Nov. 30, 2026),
from `docroot/`: `drush php:script ../scripts/meck-budget-examples.php`
(FY2027; `-- --fy=2026` for the other set, `-- --dry-run` to check only,
`-- --replace` to import again). It starts the year as a draft if needed and
runs every file through the same Importer checks as the Import screen;
nothing is published.

## Charts and tables

- Brand guide 2.4 colors in order: Teal #00768A, Purple #211746, Poppy Red
  #EF3E3D, Dark Grey #5D594D, then tints. Flat 2D bars, no outlines, Lato.
- Bars in a tint with less than 3:1 contrast get a hatch pattern; every bar
  has a direct value label.
- More than 8 bars: the top 7 plus "All other".
- Every chart is followed by a data table with the same figures.
- Tables sort by column header on larger screens (`aria-sort` is set). On
  phones, tables stack into cards with each header beside its value, and
  sorting is off.
- Stat cards each use a different brand color.
- **Adopted fee changes** (1.4.1) follows the printed book: columns Item,
  Current fee, New fee, Change, Comments, Revenue generated; a heading row
  per department, then each fee group as its own row group (`<tbody>` with
  a `th scope="rowgroup"` heading). Item and Comments wrap, money columns
  are right aligned on one line, a blank Current fee reads "New", and there
  are no totals (as printed). On phones it stacks into cards like the other
  tables, with Comments under its label.

## Blocks (Layout Builder)

All in category **Mecklenburg Components**.

**Budget book** (`meck_budget_book_page`, 1.4.1): the whole one-page book
for embedding on a Layout Builder page. Its settings cover fiscal year,
book title, heading level and data downloads.

**Budget book part (one chapter, table or agency)** (`meck_budget_book`;
called "Budget book" before 1.4.1, placed blocks are unchanged). Settings:
Page (any chapter or agency), Show (whole page, the stat cards or one table),
Heading (optional), Heading level (H1-H6, default H2; headings inside go one
level lower), Year (newest published or a fixed year) and "Show the year
picker and compare option".

**Department budget** (`meck_budget_book_department`, 1.5.0): one
department's budget on any page, such as a department homepage. Its only
setting is **Department** (a required list of every agency in the book,
Non-departmental included), beside Drupal's standard Title and Display
title fields (leave Display title off; the block prints its own heading).
It shows the same figures and layout as /budget/agency/NAME without the
Contents list, phone Contents bar, jump box or Previous/Next buttons:
eyebrow, year picker and compare, At a glance cards, Budget overview,
Position summary, Total expense over three years, Programs and Major
funding adjustments. Always: the newest published fiscal year (readers can
pick another published year), the department name as an H2 with H3
sections and H4 programs, and a "View full budget book" outline button to
the full budget book for the year it shows, `/budget?fy=YEAR` (1.5.2). Since 1.5.3 tables with 8 or more columns (such as Staff summary by agency) wrap their number headers and use tighter cells, so they stay tables at 1600 pixels next to Contents. Since 1.5.4 Staff summary by agency shows each year once over its FT, PT and LPT columns (a two-row header), so it stays a table next to Contents on screens 1,280 pixels and wider, including laptops at 125% scaling; screen readers still hear "FY2025 FT". Since 1.5.5 Staff changes by agency has the same two-row header (FY2026, Transfers, Changes after prior-year budget, Changes in budget year, FY2027 over FT, PT and LPT) and stays a table next to Contents on screens 1,280 pixels and wider. Since 1.5.6 Budget by agency and program and Program funding choice matrix use tighter cells, .8125rem figures and a wrapping Program name, so they also stay tables next to Contents at 1,280 pixels and wider. Tables fit the column it is placed in Since 1.5.7 Five-year comparison of peer county tax rates and Project count by fiscal year start date are pivoted (one row per county or department, years across the top), so they are short tables instead of long lists.
(1.4.3 fit: stacked cards when a table does not fit; the theme's table
wrapper is skipped). Use one per page: section ids such as
`mbb-budget-overview` would repeat. Cache: tag `meck_budget_book`,
contexts `url.query_args:fy`, `compare`, `preview`, `user.permissions`.

To place it with no code: open the page's **Layout** tab, **Add block** >
Mecklenburg Components > **Department budget**, pick the **Department**,
**Add block**, then **Save layout**.

**Page margins (1.5.1).** The Department budget block wraps its output in the theme's container markup, as the meck theme's
Datum components do:
`div.mbb-container.grid-container.usa-section.meckco-layout--column.meckco-section--spacing-outer-remove.meckco-section--spacing-inner-remove`
> `div.grid-row.grid-gap` > `div.grid-col.inner-children`. The theme's
`.grid-container` sets the max width and gutters, so its edges line
up with a Text block above or below it. Themes without the USWDS grid get
a zero-specificity fallback from `css/mbb.css` (max width 1,400 pixels,
centered, padding 1rem, 2rem from 640 pixels, 4rem from 1,024). If the
block sits inside an element that is already a `.grid-container`, it adds
no second padding.

The Budget book block is unchanged: it follows the section you place it
in, One column or One column full width.

## Budget feed, remote mode and downloads (1.6.0)

### The feed (every site with the module)

Public, read-only JSON (GET only, permission "access content", no CORS).
Data is stored and served by fiscal year: one folder per year (`fy2027`,
`fy2028`, ...); `newest` is an alias for the newest **published** year.
Draft years are never in the feed. Every answer carries `"schema": 1`.
Responses are page- and render-cacheable (cache tag `meck_budget_book`, so
they refresh the moment a year is published or re-imported) and send
`X-Robots-Tag: noindex`. Unknown years or departments answer 404
`{"schema":1,"error":"..."}`.

| URL | What |
|---|---|
| `/budget/api/years` | Published years, newest first, with links to each year's files |
| `/budget/api/fy2027/departments` (or `newest`) | The departments in that year: slug, name, kind, url |
| `/budget/api/fy2027/departments/all` (or `newest`) | **Every department's full budget in one file** (same shape as the one-department file, in `departments`, plus `count`). Remote sites read this file. |
| `/budget/api/fy2027/departments/all?download=1` | The same, saved as `mecklenburg-budget-fy2027.json` |
| `/budget/api/fy2027/departments/all.csv` (or `newest`) | The same as flat rows, `mecklenburg-budget-fy2027.csv` (UTF-8 with BOM, CRLF; opens in Excel) |
| `/budget/api/fy2027/department/{slug}` (or `newest`) | One department (kept as an extra) |

One-department payload keys: `schema, kind, generator, newest, fy, folder,
label, stage, published, published_display, department {slug,name,kind},
updated, updated_display, example, summary (two_years_prior, prior_year,
budget_year: total_expense, total_revenue, net_county_dollars, ft/pt/lpt
positions), years, urls, record, tables` (`tbl_Programs`,
`tbl_FundingAdjustments`, ..., and `blocks`: block → line → Two years prior /
Prior year / Budget year).

CSV columns: Fiscal year, Budget, Department, Department slug, Table, Row,
Row label, Column, Value. One figure per row. Table `Summary` holds the
three-year totals; list tables (Programs, Funding adjustments, ...) give the
row number and a label (Program, Adjustment or the first text column);
blocks give the line as the label and the year as the column, for example
`Budget year (FY2027)`. Text cells that start with = + - @ get a leading
apostrophe so Excel never runs them as formulas.

Sample (`/budget/api/years`):

```json
{"schema":1,"kind":"years","generator":"meck_budget_book 1.6.0","newest":2027,
 "years":[{"fy":2027,"folder":"fy2027","label":"FY2027 Adopted Budget","stage":"Adopted",
  "published":"2026-11-02T20:22:54+00:00","published_display":"Nov. 2, 2026",
  "departments_url":"https://budget.mecknc.gov/budget/api/fy2027/departments",
  "all_departments_url":"https://budget.mecknc.gov/budget/api/fy2027/departments/all",
  "book_url":"https://budget.mecknc.gov/budget?fy=2027"}]}
```

### Download the data (Budget book block)

The optional Budget book block ends with **Download the data**: two
outline buttons for the year being viewed (the `?fy=` year, the block's
fixed year, or the newest published year): "Download FY2027 budget data
(JSON)" and "Download FY2027 budget data (CSV, opens in Excel)". They are
same-site links (no external-link icon). Block setting **Show data download
links** (on by default) turns the section off. Only published years get
links.

### Remote mode (for example the Public Information site)

*Configuration > Content authoring > Budget data source*
(`/admin/config/content/budget-book`, permission "administer budget book";
also under Annual budget in the toolbar).

- **Budget data source**: *This site* (default; the module's own data) or
  *Remote budget site*.
- **Budget site address**: the site address only, `https://...`, for example
  `https://budget.mecknc.gov`. No `/budget`, query, fragment or user name.
  `http://` is accepted only for `localhost`, `127.0.0.1`, `::1` and
  `*.localhost` (testing). Saving tests the address and reads the data
  right away; a 302/403 (sign-in wall) is reported as such.
- When remote, **Connection details** shows the status and last refresh and
  has **Refresh budget data now**.

In remote mode the **Department budget** block:

- reads ONE file per year, `ADDRESS/budget/api/newest/departments/all`
  (other years: `fy{YYYY}/departments/all`, for the year picker), caches
  that single response for 6 hours in `cache.default`, and filters it by
  department slug. One cached copy serves every block on the site; the
  Department dropdown comes from the same file.
- always shows the newest published year and rolls over by itself when the
  budget site publishes a new year (links without `?fy=` show the newest).
- renders exactly as in local mode (the same Builder runs on a read-only
  snapshot of the feed). Only the **View full budget book** button differs:
  it goes to `ADDRESS/budget?fy=YYYY`.
- never makes a visitor wait: copies are refreshed by cron (at most hourly)
  and, when a copy is older than 6 hours, after the response is sent
  (serve stale). Requests use Drupal's `http_client` with a 3-second
  timeout. On failure the last copy stays and a warning is logged (type
  `meck_budget_book`), retried after 5 minutes. If there has never been a
  copy the block renders nothing. The block's render cache max-age is the
  same 6 hours, and it is invalidated (tag `meck_budget_book_remote`) when
  the data changes. Draft previews are off in remote mode.

### Testing remote mode on one server (Acquia Cloud IDE)

The IDE's public URL is behind Acquia sign-in, so anonymous requests get a
302 to the login page. Point the site at itself through localhost instead:

```
curl -s http://localhost/budget/api/years | head -c 300; echo
drush cset -y meck_budget_book.settings source remote
drush cset -y meck_budget_book.settings remote_url http://localhost
drush cr
drush php:eval "print_r(array_keys(\Drupal::service('meck_budget_book.remote')->departments() ?? []));"
drush php:eval "print_r(\Drupal::service('meck_budget_book.remote')->refreshAll());"
drush cron
# back to normal:
drush cset -y meck_budget_book.settings source local && drush cr
```

(Or enter `http://localhost` on the settings form.) A department page with
the Department budget block should look the same as before, with the
button pointing to `http://localhost/budget?fy=YYYY`.

Mocked-response tests (no network):
`drush php:script modules/custom/meck_budget_book/tests/scripts/remote_mock_test.php`

## Accessibility

Built to WCAG 2.1 AA: real tables with headers and captions, chart text
alternatives, labelled year picker, status shown with icon and words,
visible focus, AP Style dates. Tested with axe on public pages (desktop and
phone, and with module JavaScript blocked) and on every admin screen.

## Styling

Primary buttons use `usa-button` (purple #211746); secondary actions use
`usa-button usa-button--outline`. `usa-button--secondary` (poppy red) is
never used. Corners are 12px; a low-specificity fallback is in
`css/button-fallback.css` for themes without USWDS. Public-page icons are
Font Awesome classes (the meck theme supplies Font Awesome). Admin icons
are built into the module since 1.4.1 (`src/Icon.php`, inline SVG,
aria-hidden, currentColor), so they show in Claro and Gin. Poppy Red is an accent only.

## Theme compatibility (renderRoot)

The meck theme's `meck_preprocess_html()` (meck.theme, line 47) calls
`renderer->renderRoot()` on the sidebar region. Drupal does not allow one
`renderRoot()` inside another, and a PHP error inside it leaves the
renderer stuck, so every later render fails with "A stray renderRoot()
invocation is causing bubbling of attached assets to break." From 1.0.1,
on the budget book routes (`meck_budget_book.*`) only, the module swaps that
function for `meck_budget_book_preprocess_html_safe()`. It sets the same
`has_sidebar` value by rendering a copy of the region with
`renderInIsolation()`. Every other page still runs the theme's own code.
The lasting fix belongs in the theme: use `renderInIsolation()` on a copy,
or check the region's children, instead of `renderRoot()`.

## Stat card top bar color (1.7.4)

**Configuration > Content > Budget book** has a **Stat card top bar color**
picker. "Rotating colors (as before)" keeps the six rotating bar colors;
any other choice colors every stat card's top bar. Colors under 3:1 against
white are refused.

From 1.7.5 the rotation is teal, purple, poppy red, logo blue, County 2027
Light orange (#df663d, 3.44:1) and County 2027 Green (#357320, 5.79:1):
the two replace gold (2.74:1) and green (1.73:1), which were under 3:1 on
the white card. A saved gold or green is moved to its replacement by
`meck_budget_book_post_update_stat_card_bar_colors`.

## Theme-independent colors and type (1.8.0)

<!-- theme-independent 1.8.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- The single stat card top bar color (settings) offers every visible palette
  group, kept to colors with 3:1 on the white card (the existing save check
  still runs); a palette pick is saved as its ref and printed only as an
  inline --mbbsc-accent on each card. Rotating colors and saved theme names
  render exactly as before.
- The .mbbsc and .mbb roots reset the block roles; the default purple of the
  stat-card heading/value/bar and the block-level budget tables follows a
  .meck-colors--{group} section. Budget-book page chrome (jump menu, agency
  cards, side navigation) keeps County 2020 purple.
- Intro text and the stat-card intro and labels use the MeckNC Typography
  body tokens (1.8.2): `font-size: var(--meck-type-body-size, 1.125rem)`,
  `line-height: var(--meck-type-body-line-height, 1.5rem)` (18px / 24px).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
