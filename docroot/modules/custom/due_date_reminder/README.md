# Due Date Reminder

Version 1.1.3 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

Shows the next upcoming deadline (taxes, permits, registrations) with a date tile and “N days left”, a primary and a secondary button, rich text details and a “What if I’m late?” disclosure, plus an optional list of the following deadlines. Passed deadlines drop off on their own (site time zone); the count is recalculated in the browser so cached pages stay correct.

## Install

1. Copy `due_date_reminder` and `meck_component_base` (1.2.0 or later) to `web/modules/custom/` and enable it (`drush en due_date_reminder`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Due Date Reminder**.
3. No new entity or media types are created. The block needs no media.

Updating to 1.1.2: replace this folder and `meck_component_base` (1.2.0), then run `drush updb` and `drush cr`. The update hook `due_date_reminder_post_update_shared_heading_api` moves saved headings onto the shared heading settings; pages keep the same headings. From 1.0.x, see also `UPGRADE-1.1.0.md`.

## Editor form

- Core's block Title is labelled **Admin label (editors only)**; "Display title" is hidden (the block prints its own heading).
- **Title and intro** (first, open) uses the shared heading fields from `meck_component_base`: **Title (optional)**, **Heading level** H1–H6 (default H2), **Display heading style** (also "Hidden (screen readers only)"), **Highlight**, **Text align center**, **No heading**, then **Intro (optional)**. Sub-headings follow one level below automatically, so the outline never skips levels.
- If the Title is empty, the Admin label is used as the heading and an editor-only note says so (visitors never see editor notes). **No heading** means no heading at all.
- **Details** and **If you are late** are rich text (CKEditor 5). They default to **Full HTML**; if the editor cannot use Full HTML, their first allowed format is used. Headings, links and tables inside this text are the editor’s responsibility (help text says so). Text saved as plain text before 1.1.0 keeps rendering exactly as before and opens in the editor as the same paragraphs and lists, with a note.
- Every other text field is **plain text**.
- Deadlines are collapsible items titled with the name and due date ("1. Property tax bill – Jan. 5, 2027"), closed by default. New, empty, just-moved and invalid items open. Buttons: **Add another deadline**, **Move up**, **Move down**, **Remove** (screen readers also hear which deadline). Errors read "Deadline 3: Deadline name is required." The **Display** group is last and closed.
- "About text formats" links open in a new tab, so unsaved Layout Builder changes are kept.
- **Primary button** and **Secondary button** (renamed from “Pay button” and “Second link” in 1.1.0; config keys are still `pay_*` and `more_*`). Buttons use the theme classes: primary `usa-button usa-button--secondary`, secondary `usa-button usa-button--outline` (on the compact banner the secondary is a plain link). **Button color** lists only the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `layout` | Layout (Full block / Compact banner) |
| `color` | Accent color |
| `show_list` | Show the upcoming deadlines list |
| `list_max` | How many upcoming deadlines to list |
| `list_heading` | Upcoming list heading (optional) |
| `late_label` | Late information label (optional) |
| `empty_text` | When every deadline has passed (optional) |
| `button_color` | Button color |
| `background` | Background |
| `label` | Deadline name |
| `date` | Due date |
| `description` | Details (optional) – rich text |
| `pay_text` | Primary button link text (optional) |
| `pay_url` | Primary button link (optional) |
| `more_text` | Secondary button link text (optional) |
| `more_url` | Secondary button link (optional) |
| `late` | If you are late (optional) – rich text |

## Accessibility

- The date tile is decorative (`aria-hidden`); the full date is in text inside a `<time datetime>`.
- “12 days left” / “Due today” / “This due date has passed” is text, never color alone.
- “What if I’m late?” is a native `<details>/<summary>` (keyboard and screen reader support built in).
- Only the next deadline has buttons, directly under its heading, so “Pay online” is clear in context (2.4.4).
- Rich text is wrapped in `.ddr__details` / `.ddr__late-body`; links there are underlined and lists, headings, tables (scroll on small screens) and images are styled.
- Without JavaScript the server-rendered count is shown; nothing is hidden.

## Files

- `src/Plugin/Block/DueDateBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `js/builder.js` – keeps CKEditor 5 content when rows are added, removed or moved in the tray.
- `WCAG-2.1-AA-report.md` – test report. `UPGRADE-1.1.0.md` – update notes.

## Theme-independent colors and type (1.2.1)

<!-- theme-independent 1.2.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.2.0)

<!-- theme-independent 1.2.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Accent picker offers every visible palette color with 4.5:1 under white
  text (banner and date tile); a palette pick is the ddr--c-block modifier
  plus an inline --meck-block-accent. Saved purple/logo blue/teal render as
  before.
- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .ddr resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .ddr--accent-primary-color-* rules and --ddr-accent.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
