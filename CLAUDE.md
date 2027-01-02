# Mecklenburg D11: standing rules for components

These apply to every Meck component (Layout Builder blocks, SDCs and their
settings forms), new or changed.

## Image pickers

- Always use the Meck media picker (`'#type' => 'meck_media_picker'`, from
  `meck_component_base`) with `'#dam_default' => TRUE`, so the Acquia DAM
  picker opens first, as in most Meck components.
- Offer the site's image media types (`StaffDirectoryData::imageMediaTypes()`)
  as `#allowed_bundles`, and describe the choice with
  `MediaPicker::chooseHelp($bundles, TRUE)`.
- Store the media **UUID** in block settings (convert the picker's
  `media:ID` value), and render with `StaffDirectoryMedia::image()`.
- When the picker is unavailable, keep the saved value (a `#type => value`
  element) rather than dropping it.
- Do not use plain file uploads, `media_library` widgets, `managed_file` or
  URL text fields for component images.

## Color pickers

- Always use the Meck color picker (`'#type' => 'meck_color_picker'`, from
  `meck_colors`) with `#groups` and/or `#refs` from the Meck palette, and
  `'#shades' => FALSE` unless shades are needed.
- Store the palette **ref** (for example `county_2027/county_blue`) and
  render it with `meck_colors.palette`'s `cssVar()` (a `var(--meck-…)`
  value), never a raw hex typed by an editor.
- Do not use `#type => color`, free-text hex fields or plain selects of
  colors when the Meck picker is available.

## Other house rules

- No Acquia CMS starter kit (Mike's rule, Dec. 28, 2026): never add a
  `drupal/acquia_cms_*` package or module back. Acquia DAM, Connector, Purge
  and Optimize are separate and stay.
- Unused USWDS helper classes (such as `margin-top-4` or `tablet:padding-2`) are
  not in the theme's stylesheet (Dec. 30, 2026). Before using one, check
  `scripts/data/uswds-removed-classes.txt`; to bring one back, delete its line
  and run `php scripts/meck-trim-css.php`. Run `scripts/meck-unused-css.php` on
  each site before it goes live.
- All public text follows MeckNC Typography, always and everywhere (Mike's rule, Jan. 1, 2027): font, size,
  weight, line height and heading color come from its `--meck-type-*` values, with the current value only as
  the fallback (`font-size: var(--meck-type-body-size, 1.125rem)`), never typed in. That goes for components,
  templates and the theme. Run `python3 scripts/meck-typography-check.py NAME` on what you changed.
- County staff emails are always `First.Last@MeckNC.gov`, with those capitals, on every site (Mike's rule, Jan. 1,
  2027); never `@mecklenburgcountync.gov`. `StaffEmail` in `meck_component_base` formats every page for visitors.
  Shared addresses keep their name (`AQ@MeckNC.gov`). Ordinances and policies stay letter for letter.
- Street addresses are always in AP style, on every site (Mike's rule, Jan. 2, 2027): "2145 Suttle Ave., Charlotte, NC 28208"; Ave., Blvd.,
  St., N., S., E. and W. only with a number; Road, Drive and the others spelled out; never "United States". An address that stands
  alone has the street and the city on lines of their own (line breaks, not paragraphs). `Address` in `meck_component_base`
  formats every page for visitors. Ordinances and policies stay letter for letter.
- Only an H2 has the accent line under it (Mike's rule, Jan. 2, 2027): no H3 to H6, and no title
  of an alert, card or banner.
- Links with icons alternate teal and orange. One icon card alone takes one of three columns. A video or picture that
  stands alone has a heading and a sentence of context. Every page opens with a first paragraph, and the hero subtitle
  is shorter and different. In lists of forms the title is the link (PDF, else Excel, else Word), with no column of file
  types (Mike's rules, Jan. 2, 2027).
- Body text is never centered.
- Buttons use the Meck Buttons classes (`meck-button meck-button--solid
  meck-button--{tone}`), not underlined links.
- Never commit secrets; they live in `/mnt/files/<group>.<env>/secrets.settings.php`.
- The D11 sites hold no PII or personal data (Stage included), so testing and
  tooling need no personal-data precautions.

## Commits and pull requests

- No AI attribution anywhere: no `Co-Authored-By` lines for AI tools, no
  session links, no "Generated with/by" footers, and no AI tool names in
  commit messages, author or committer names, branch names or PR text.
  Commits are authored as Mike Taylor <Mike.Taylor@mecklenburgcountync.gov>.
- Claude opens and merges pull requests itself (Mike's rule, Dec. 4, 2026).
  Write no AI notes in the PR text; if the tool appends its own footer,
  give Mike the one-line command to strip it from the IDE terminal:
  `bash scripts/strip-pr-footer.sh <PR number>`. Do not hand over compare
  links.
