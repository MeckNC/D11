# Holiday and Closure Schedule

A block for Drupal ^10.3 || ^11 that shows which services are open, closed,
delayed or on limited hours for each holiday. It needs no JavaScript.

What it provides:

- **Block** "Holiday and closure schedule" (category Mecklenburg Components, plugin id
  `holiday_schedule`) for Layout Builder and the block layout.
- **Single Directory Component** `holiday_schedule:holiday-schedule`.
- **Form element** `holiday_schedule_builder` (the editor form).

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.holiday_schedule`).

A field was not added. The schedule is usually placed once, on a "Holidays"
page or a department page. To show the same schedule in several places,
create it once as a reusable block in the Custom block library.

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- The intro and callout use any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.

## Install

1. Copy `holiday_schedule` to `web/modules/custom/`.
2. `drush en holiday_schedule -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Holiday and closure schedule**.
   Leave **Display title** unticked.
2. **Heading and intro**: an optional heading (for example "2026 holiday and
   closure schedule"), its level, a tag and an intro.
3. **Services (table columns)**: name 1 to 6 services, for example "County
   offices", "Libraries and parks", "Trash and recycling" and "Courts". More
   than 4 can be crowded on a laptop. Also set the table caption and the
   first column heading.
4. **Holidays**: add each holiday with its name, date and an optional last
   day (for closures longer than one day). Then add a status for each
   service:
   - Open, Closed, Delayed one day or Limited hours;
   - Changed, with the change explained in the text box;
   - or Not listed.

   The optional text replaces the status words, for example "Open, normal
   pickup". Holidays are sorted by date for you.
5. **Callout** (optional): a heading, text and an icon (trash can,
   information or calendar). Use it for a rule such as the trash pickup
   shift.
6. **Calendar link and display**:
   - A link to an .ics file or a calendar page, with its file type and
     size.
   - Hide holidays that have passed.
   - A footnote, and the background.
7. The preview shows editor notes, which visitors never see:
   - statuses entered for a service with no name;
   - more than 4 services;
   - a reminder to add next year's dates when past holidays are hidden.

## How it displays

- **Wide containers (48rem and up)**: a data table with a visible caption.
  Service names are column headers and holiday names are row headers, with
  the date in a `time` element.
- **Narrow containers**: one card per holiday, with the holiday name as a
  heading and the services in a description list.
  - Only one of the two views is shown at a time. The hidden one uses
    `display: none`, so screen readers never get both.
  - This uses a container query, so it also works in narrow Layout Builder
    columns.
- Every status is written in words. The icons (✕ ✓ → ◐ !) are decorative and
  hidden from screen readers.
- The status key lists only the statuses in use.
- In the table, a year is added to dates that fall in a different year from
  the first holiday, for example "Friday, Jan. 1, 2027".

## Title settings (HeadingSettingsTrait)

The heading text is the Heading field. When it is empty, the block's own **Title**
(the first field in the Layout Builder form) is used, unless **No heading** is
checked. So a title typed in either place shows as the heading.

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Heading (optional) | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |
| No heading | checkbox: show no heading even when the Heading field is empty | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: the callout and the card headings are one level below the block heading (capped at H6). Without a heading they use the chosen level.
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`).
`css/heading.css` is a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `holiday_schedule.heading_settings`.

## Accessibility

See `WCAG-2.1-AA-report.md`. Status colors meet 7:1 or more and are never
the only cue. Reflow at 320 px has no horizontal scrolling.

## Known issues

- **Hide past holidays and caching.** The block's cache expires at
  midnight. Drupal's Internal Page Cache module (anonymous users) ignores
  that, so on sites that use it a passed holiday stays visible until caches
  clear. Acquia Varnish follows the page's max-age setting.
- **One date per holiday.** Dates are not checked against an official county
  calendar. Enter real county dates; the examples here are fictional.
- **Generated .ics.** The calendar link points to a file you upload. This
  module does not generate .ics files.
- **Drupal 11 label_display.** Core saves Layout Builder's unticked "Display
  title" as the integer 0. Strict config validation reports this for every
  block placed in the UI. It is a core issue and harmless.
- **phpcs.** Drupal/DrupalPractice reports style-only items (long array
  lines).
