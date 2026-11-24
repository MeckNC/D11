# Job Listings

Version 1.0.8 (Nov. 14, 2026). A block for Drupal ^10.3 || ^11 that lists current job openings. Residents
can filter them by department and keyword. Depends on `meck_component_base` (>=1.1.0) for the shared heading library and the how-to video player.

> **Data source still needed.** Out of the box the block shows only jobs that
> editors type in. All test content is labeled EXAMPLE. It contains no
> county data. To show live openings, a site administrator must connect the
> county's jobs feed. Mecklenburg County posts its openings on its careers
> site (Betterteam, `mecklenburgcountync-5.betterteam.com`, linked from
> `hr.mecknc.gov`). No public RSS or JSON feed was found. Ask County HR (or
> Betterteam) for the feed URL and format. No key or secret is needed for a
> public feed, and the module refuses URLs that contain keys or tokens.

What it provides:

- **Block** "Job openings" (category Mecklenburg Components, plugin id `job_listings`) for
  Layout Builder and the block layout.
- **Single Directory Component** `job_listings:job-listings`.
- **Settings form** at Configuration > Web services > Job listings feed
  (`/admin/config/services/job-listings`). It needs the permission
  "Administer job listings feed".
- **Service** `job_listings.feed`, which fetches and caches the feed. Cron
  refreshes it.
- **`HeadingSettingsTrait`** (`src/HeadingSettingsTrait.php`), with the
  shared title settings (see "Title settings" below).

There are no entity types, media types or fields. The block settings are
stored in block configuration (`block.settings.job_listings`). The feed
connection is stored in `job_listings.settings`.

No field was added. A jobs list is a page-level tool, usually placed once on
a careers page, or once per department page with "Only this department".

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- The intro uses any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.

## Install

1. Copy the `job_listings` folder to `docroot/modules/custom/` (replace the
   whole folder when updating).
2. New install: `drush en job_listings -y && drush cr`. This also enables
   `meck_component_base` if it is not already on.
3. Update: `drush updb -y && drush cr`. 1.0.8 has no new update hook
   (`job_listings_update_10001` from 1.0.7 is already in `.install`). A
   cache rebuild picks up the new code, CSS, templates and how-to files.

## Editor steps

1. In Layout Builder, choose **Add block > Job openings**. Leave **Display
   title** unticked. A **Watch how to update this component** button sits at
   the top of the form (above Title) when `howto/job_listings.mp4` is present.
2. **Heading and intro**: Title (optional), Heading level, Display heading
   style, Highlight, Text align center, No heading (the page title already
   says it), Tag next to the heading (optional) and Intro (optional).
3. **Where the jobs come from**: "From the jobs feed" or "Typed in below".
   Optionally show only one department (it must match the feed's department
   name), the most jobs to show, the order (closing soonest, title, or feed
   order) and whether to hide jobs whose closing date has passed.
4. **Jobs typed in** (used only with "Typed in below"): title, department,
   job type, salary, closing date, short description (optional, plain text,
   up to 300 characters, shown under the closing date and searched by the
   keyword filter) and job posting URL for each job.
5. **Filters**: show or hide them, and their labels and button text.
6. **Messages and links**: the job link text, the "no match", "no openings" and "feed
   unavailable" messages, and a link to the full jobs site.
7. **Display**: a footnote, the background color and the accent color.

In the Layout Builder preview the filters are shown but do nothing. They
work on the saved page.

## Title settings (HeadingSettingsTrait)

These follow the meck theme's subheading and highlight atoms:

| Setting | Values | Default |
|---|---|---|
| Title | text, optional | empty: the block Title is used as the heading (since 1.0.2) |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors (primary, text and secondary colors) | None |
| Text align center | checkbox | off |
| No heading (the page title already says it) | checkbox; with an empty Title, no heading at all and the block is a `div` | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Job titles and the filter
heading are one level below the block heading (capped at H6). Without a
title they use the chosen level.

Background uses the theme's `colors.bgColor` values (`bg-meckco-color-*`
classes): faded purple, overlay gray, white or none. Accent uses
`colors.primaryColor` (purple, teal, poppy red, poppy red adjusted) and
colors the bar on the left of each job card.

Heading CSS comes from the shared `meck_component_base/heading` library, a fallback for sites without the meck theme. Every rule
uses `:where()` (zero specificity), so the theme's own styles always win.
To reuse the title settings in another module, copy `HeadingSettingsTrait.php`,
change its namespace and add the five keys to the module's config schema (see
`job_listings.heading_settings` in `config/schema`).

### Empty heading: the block Title is used (1.0.2)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Connecting the feed (site administrator)

At **Configuration > Web services > Job listings feed**:

1. **Feed URL**: an RSS 2.0, Atom or JSON URL. It must be https (http is
   allowed only for localhost). Redirects are not followed. URLs with
   `api_key`, `apikey`, `key`, `token`, `password` or `secret` query parameters are
   refused, because they would be stored in config.
2. **Timeout** and **Fetch the feed again after** (cache time, at least 60
   seconds).
3. **JSON only: where the list of jobs is**: a dot path such as `jobs`, or
   empty when the JSON is the list itself.
4. **Where each value is**: for each value (title, link, department,
   salary, closing date, job type), a dot path in each JSON job, or an
   element name in each RSS/Atom item. A prefix such as `job:salary` is
   ignored. The values are Job title, Link to the job posting, Department,
   Salary, Closing date, Job type and Short description (optional, plain
   text, first 300 characters). Install defaults: `title`, `link`,
   `department`, `salary`, `closes`, `type`, `description`, and `jobs` for
   the JSON list. In RSS/Atom, when a mapped element is empty, the title
   falls back to `title`, the link to `link` and the department to
   `category`.

How the feed is read:

- Responses over 2 MB, redirects, non-200 statuses, XML with a DTD or
  entities, and invalid JSON count as errors. Errors are logged to the
  `job_listings` channel without the URL.
- When the feed fails, the last good copy is shown (editors see a note in
  the preview). With no good copy, visitors see the "feed unavailable"
  message. A failure is retried after 60 seconds, not on every page view.
- Values are plain text: `<script>` and `<style>` blocks are removed with
  their content, then all HTML is stripped. Feed job links must be full
  http(s) URLs; anything else is dropped, and the job shows without a link.
- Saving the settings clears the cached feed.

## How it works

- The filters are a plain GET form (`?job_dept=…&job_q=…`). The server marks
  jobs that do not match with `hidden`, so filtering works with no
  JavaScript.
- With JavaScript, the filters work in place as you type or choose, update
  the URL and announce the count in a polite live region. The button still
  works.
- Keywords match every word in the title, department, salary, job type and
  short description.
- Pages with filter values vary by those query parameters in the cache.

## Accessibility

See `WCAG-2.1-AA-report.md`. The form has `role="search"` and visible
labels, and the hint is linked with `aria-describedby`. Each job is a list
item (`li`, named by its title with `aria-labelledby`) with a heading, a definition list of facts and a link named
"View job: <title>". Focus rings are 3px #1a4480, targets are at least 44px,
and the layout reflows to one column at 320px. Motion: none.

## Known issues

- **No live data yet.** The county feed URL and format are unconfirmed (see
  the top of this file). The RSS, Atom and JSON readers were tested against
  a local mock feed only.
- **Several blocks on one page** share the `job_dept` and `job_q` parameters,
  so filtering one filters all of them.
- **Department filter options** come from the jobs themselves, so the list
  changes when the feed changes.
- **Theme fallback sizes.** Without the meck theme, `meckco-heading-*`
  sizes lose to the front-end theme's `h1`–`h6` rules (by design, so a theme
  always wins). The highlight bar and centering still work.
- **Theme typo (meck theme, not this module).** The highlight atom's SCSS
  styles `text-color-cool-black`, but the color enum value is
  `text-color-black`. On the real theme that option shows no bar color
  until the theme is fixed. This module's fallback CSS styles
  `text-color-black`.
- **Drupal 11 label_display.** Core saves Layout Builder's unticked "Display
  title" as the integer 0. Strict config validation reports this for blocks
  placed in the UI. It is a core issue and harmless.
- **phpcs.** Drupal/DrupalPractice reports style-only items in the generated
  builder (long array lines, `t()` with variables).

## Buttons

Since 1.0.6 the buttons use the meck theme's USWDS button classes, with
12px corners and at least 44px tall:

- **Show jobs** (the filter's main action): `usa-button usa-button--secondary`,
  filled red #d93838 with white text (4.59:1). On hover it turns white with
  red text and a red border.
- **View job** (repeated on every card): `usa-button usa-button--outline`,
  red text and a 2px red border on white (4.59:1). On hover it fills red
  with white text.

Focus shows a 3px #1a4480 outline. The old purple `job-btn` class and its CSS
are gone. There is no Button color setting and no stored button style, so
saved blocks need no update. The accent color setting changes only the card
bars and borders.

When the active theme is not meck (or a meck sub-theme), the module attaches
a small `job_listings/button_fallback` library (`css/button-fallback.css`)
with the same red look, so the buttons stay readable on Olivero and other
themes.

## Dates

Closing dates follow AP Style (1.0.5), for example "Nov. 6, 2026" and
"March 15, 2027", with the year always shown. The `<time datetime>`
attribute stays ISO (`2026-11-06`).

## External link icon

The component does not add an external-link icon itself. If the extlink
module or the theme adds one to the **View job** button, the component CSS
makes it follow the button text color in every state, so it is white on
the filled red **Show jobs** button and red on the outline **View job**
button (white when the outline button fills on hover)
(1.0.4). There is no paste or
spreadsheet import of jobs in this module; jobs come from the feed or are
typed in.

## Files

```
job_listings/
  CHANGELOG.md
  README.md
  WCAG-2.1-AA-report.md
  job_listings.info.yml          version 1.0.6, core ^10.3 || ^11
  job_listings.libraries.yml
  job_listings.links.menu.yml
  job_listings.module            hook_cron (feed refresh), theme hooks
  job_listings.permissions.yml   administer job listings
  job_listings.routing.yml       /admin/config/services/job-listings
  job_listings.services.yml
  components/job-listings/       SDC: component.yml, .css, .js, .twig
  config/install/job_listings.settings.yml
  config/schema/job_listings.schema.yml
  css/builder.css
  js/builder.js
  css/button-fallback.css        button look for non-meck themes (1.0.6)
  job_listings.install            update hook 10001 (shared heading, 1.0.7)
  howto/                          how-to video, captions, transcript (1.0.8)
  src/ApDate.php
  src/Element/JobListingsBuilder.php
  src/EventSubscriber/LayoutBuilderPreviewSubscriber.php
  src/Form/JobListingsSettingsForm.php
  src/FormattedText.php
  src/HeadingSettingsTrait.php
  src/JobListingsData.php
  src/JobListingsFeed.php
  src/JobListingsRenderer.php
  src/JobListingsSpec.php
  src/Plugin/Block/JobListingsBlock.php
  screenshots/                   test screenshots (see below)
```

`.install` holds `job_listings_update_10001` (1.0.7): it installs `meck_component_base` on existing sites so the shared heading CSS is available. 1.0.8 adds no further hook.

## Screenshots

`screenshots/` has test screenshots from local Drupal 10.6.20 and 11.4.11
sites (Olivero and Claro), taken Nov. 1, 2026, with EXAMPLE jobs only.

Version 1.0.6 (buttons):

- `job-106-d10-front-1280.png`: the block, 1280 px wide, with the meck
  theme CSS added.
- `job-106-d10-front-390.png`: the same on a 390 px phone screen.
- `job-106-d10-meck-only-front-1280.png`: meck theme CSS only, with the
  module's fallback CSS removed.
- `job-106-d10-fallback-front-1280.png`: Olivero with the fallback CSS only.
- `job-106-d10-view-focus-1280.png`: the **View job** button with keyboard
  focus.
- `job-106-d11-front-1280.png`: Drupal 11, 1280 px.

Version 1.0.5 (not changed by 1.0.6):

- `jobs-d10-layout-builder-form.png`: the top of the Layout Builder form.
- `jobs-d10-settings.png`: the Job listings feed settings page.

## Theme-independent colors and type (1.1.1)

<!-- theme-independent 1.1.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background, accent and heading highlight pickers offer every visible
  palette group (with the shared contrast filters); a palette pick is saved
  as its ref and printed only as an inline --meck-block-bg /
  --meck-block-accent / --meck-block-highlight on the block root. Saved
  theme names render exactly as before.
- The root .job resets --meck-block-primary/accent/bg/highlight; the default
  purple (title, tags, pills, default accent) follows a
  .meck-colors--{group} section; a block's own pick overrides it.
- Intro text uses --meck-type-paragraph-size (fallback 1.125rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
