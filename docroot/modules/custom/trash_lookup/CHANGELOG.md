# Changelog

## 1.1.0 – Nov. 26, 2026

- The collection data service key can be entered on **Configuration > Meck Components > Keys and settings** (Trash lookup tab). `$settings['trash_lookup_api_key']` in settings.php still takes priority. New dependency: meck_keys 1.2.0 (update 10001 installs it).

## 1.0.4 (23 Oct 2026)

### Changed

- The block is listed under **Mecklenburg Components** in Layout Builder's
  "Add block" list and the block library.

## 1.0.3 (23 Oct 2026)

### Fixed

- The heading did not show when the title was typed only in the block's own
  **Title** field (the one Layout Builder pre-fills with the block name) and
  the component's Heading field was left empty. Now an empty heading uses the
  block Title, at the chosen heading level and style. This is read at render
  time, so blocks saved with older versions get their heading without being
  re-saved and no update hook is needed.
- New **No heading (the page title already says it)** checkbox, for blocks
  that should have no heading at all (`heading_none` in the block settings
  schema).
- Checking the core **Display title** box no longer prints the title twice:
  the Title becomes the component heading and the core title stays hidden.
  Blocks saved earlier with **Display title** on keep their single core title
  until they are re-saved.
- The Layout Builder preview has an editor note when the block Title is used
  as the heading.

## 1.0.2 (23 Oct 2026)

### Fixed

- Text no longer disappears when the site has no `basic_html` text format
  (for example a site whose HTML format is "Simple"). Each formatted text
  field now renders with the format saved alongside it; nothing assumes a
  format machine name, and new content starts with no format id so the
  editor's first allowed format is used.
- If a saved format has been deleted or disabled, the text is shown as plain
  text through the site's fallback format instead of being blanked, and one
  warning per module and format is logged (at most once a day) telling
  editors to re-save the block. Core's "Missing text format" alert is no
  longer triggered.
- A problem in one text field can no longer empty the whole block.

## 1.0.1 (23 Oct 2026)

### Added

- Shared title settings (`HeadingSettingsTrait`, same as job_listings,
  board_vacancies and image_long_description): Title, Heading level H1 to H6
  (default H2), Display heading style, Highlight (including None) and Text
  align center, using the meck classes `meckco-heading-N`,
  `meckco-highlight <color>` and `meckco-heading-text-align--center`.
  Inner headings stay one level below the title.
- Config schema `trash_lookup.heading_settings` and `css/heading.css` fallback.

### Changed

- Heading level options are now `1` to `6` (H1 was added). Existing `h2`/`h3`
  values are read as `2`/`3`, so no update hook is needed.
- Tested again on Drupal 10.6 and 11.4 with axe: 0 violations in the module.

## 1.0.0 (23 Oct 2026)

- First release: "Trash and recycling day lookup" Layout Builder block and
  SDC component `trash_lookup:trash-lookup`. Address search (GET form that
  works without JavaScript, enhanced with no-reload results and live
  announcements), trash, recycling, yard waste and holiday cards, a notice,
  calendar and missed-pickup links with an `{address}` token.
- Settings form for a JSON lookup service: https-only URL with
  `{address}`, dot-path mapping, timeout, cache time, flood limit, and an
  API key read from `settings.php` only. Ships in demo mode with EXAMPLE
  data.
- Tested on Drupal 10.6 and 11.4 (Olivero, Claro), with 0 axe violations.
