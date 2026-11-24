# Board and Commission Vacancies

Lists open seats on county boards and commissions as cards: seats open,
what the board does, requirements, term, when it meets, the application
deadline, and Apply and Learn more links. Boards whose deadline has passed
can be hidden or shown as "Applications closed".

- Layout Builder block: **Board and commission vacancies** (category
  Mecklenburg Components), plugin ID `board_vacancies`.
- SDC component: `board_vacancies:board-vacancies`.
- No JavaScript. The content is plain HTML and CSS.
- Title settings follow the meck theme's subheading atom, see
  "Title settings" below.

There are no entity types, media types or fields. Everything is stored in
the block configuration (`block.settings.board_vacancies`). No field was
added: a vacancies list is a page-level block, usually placed once on the
Clerk to the Board page or a "Serve on a board" page.

## Data source (still to connect)

Editors type the boards in by hand. The source of truth is the **Clerk to
the Board's list of board and commission vacancies** (Mecklenburg County
Clerk to the Board, Boards and Commissions). There is no feed in 1.0.0, so
the list must be updated when the Clerk's list changes. All test content in
this module's screenshots and tests is fictional and labelled EXAMPLE. No
county data was invented, and no secrets or API keys are used.

## Requirements

- Drupal ^10.3 || ^11
- Core modules: Filter and Layout Builder (to place the block).
- The intro uses any HTML text format (for example the site's "Simple");
  each text keeps the format it was saved with. No format machine name is
  assumed. If that format is later deleted or disabled, the text shows as
  plain text and a warning is logged.

## Install

1. Copy `board_vacancies` to `modules/custom/`.
2. `drush en board_vacancies -y && drush cr`

## Editor steps

1. Open the page's **Layout** tab, choose **Add block**, then
   **Board and commission vacancies**.
2. **Heading and intro** (open): Title, Heading level, Display heading
   style, Highlight, Text align center, an optional tag next to the title,
   and an optional Intro.
3. **Boards**: add one row per board with open seats. Board name is
   required. Seats open, What the board does, Requirements, Term, Meets,
   Apply by (date), Apply link URL and text, Learn more URL and text are
   optional. Rows can be reordered and removed.
4. **Contact (optional)**: a lead-in ("Questions:"), an email and a phone.
5. **Order and display**: order by deadline or as entered; what happens
   after a deadline passes (hide, or "Applications closed"); the text shown
   when no seats are open; a footnote; background and accent colors.
6. Save the block, then **Save layout**.

The form checks that links start with `/`, `#`, `https://`, `http://`,
`mailto:` or `tel:` (so `javascript:` links are refused), that a link with a
URL also has text, and that the contact email is valid. Errors are listed at
the top and the fields are marked `aria-invalid`. In the Layout Builder
preview an editor-only note says when a deadline has passed.

## Title settings (HeadingSettingsTrait)

| Setting | Values | Default |
|---|---|---|
| Title | text, optional | empty (no heading, the block is a `div`) |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Board names are one level
below the block heading (capped at H6). Without a title they use the chosen
level. Older settings saved as `h2`/`h3` still work.

Background uses `colors.bgColor` (`bg-meckco-color-*`): faded purple,
overlay gray, white or none. Accent uses `colors.primaryColor` (purple,
teal, poppy red, poppy red adjusted) and colors the bar on top of each
card. `css/heading.css` is a zero-specificity (`:where()`) fallback for
sites without the meck theme. To reuse the settings elsewhere, copy
`src/HeadingSettingsTrait.php`, change its namespace and add
`board_vacancies.heading_settings` keys to that module's schema.

### Empty heading: the block Title is used (1.0.2)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## How it works

`BoardVacanciesRenderer` sorts the boards, drops or closes those whose
deadline has passed (a deadline passes at the end of its day, site time
zone), and builds the component props. The block's cache max-age runs to
the next midnight so passed deadlines drop off without an editor.

## Accessibility

See `WCAG-2.1-AA-report.md`. Each board is an `article` with its own
heading; facts are a description list; Apply and Learn more links carry
hidden text naming the board ("Apply to Example Parks Advisory Council").

## Known issues

- Core Internal Page Cache ignores the midnight max-age for anonymous
  users, so a passed deadline can stay visible until a cache clear. Varnish
  / Acquia Cloud honors max-age. Clear caches after a deadline if Internal
  Page Cache is on.
- No feed from the Clerk's system; the list is typed in by hand.
- On Olivero, `meckco-heading-*` display sizes lose to the theme's own
  heading sizes (fallback is zero specificity on purpose). The meck theme
  applies them.
- The meck theme's highlight SCSS styles `text-color-cool-black` but the
  enum value is `text-color-black`, so that one highlight shows no bar
  until the theme is fixed.
- Drupal 11 label_display: core saves Layout Builder's unticked "Display
  title" as the integer 0, and strict config validation reports it for
  every block placed in the UI. Core issue, harmless.
- Screen readers not tested beyond automated checks.
- phpcs: warnings only (generated block plugin line length, `version` in
  the info file).
