# Plain Language Summary

A block for Drupal ^10.3 || ^11 that puts a short "In plain words" summary
above official or legal text (ordinances, policies, notices). It links to the
full version and can show the full text itself. It needs no JavaScript.

What it provides:

- **Block** "Plain language summary" (category Mecklenburg Components, plugin id
  `plain_language_summary`) for Layout Builder and the block layout.
- **Single Directory Component** `plain_language:plain-language`.
- **Form element** `plain_language_builder` (the editor form).

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.plain_language_summary`).

A field was not added. The summary belongs to one page and is placed with
that page's Layout Builder override. Use a reusable block if the same
summary is needed in more than one place.

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- The summary and full text use any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.

## Install

1. Copy `plain_language` to `web/modules/custom/`.
2. `drush en plain_language -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Plain language summary**. Leave
   **Display title** unticked.
2. **Title** (optional): a document title, its heading level, a tag and an
   intro. Leave the title empty when the page title already names the
   document. The summary heading then becomes the top heading.
3. **Plain language summary**:
   - The heading (default "In plain words").
   - The **summary** (required): 3 to 6 short bullet points. Bold the key
     times, dates and amounts.
   - The full text link text, and an optional URL. When the URL is empty
     and full text is entered, the link jumps to the full text on this
     page.
   - The disclaimer (default "This summary is for help only. The full text
     is the official version.").
4. **Full text** (optional):
   - The heading and the official wording.
   - Headings inside are moved down to fit under the full text heading.
   - Tick the expandable option to keep long text closed until it is
     wanted. This uses the native `details` element.
   - The font can be serif (legal document look) or the site font.
5. **Display**: an optional footnote, and the background: Faded purple
   (`bg-meckco-color-faded-purple`), White or None.
6. The preview shows editor notes, which visitors never see:
   - an approximate reading grade for the summary (Flesch-Kincaid), with
     a prompt when it is above grade 8;
   - a summary with no bullet list;
   - a summary with no full text and no link to it.

The reading grade is a rough guide for English text only. It does not
replace a human plain language review.

Link URLs must start with `/`, `#`, `https://`, `http://`, `mailto:` or
`tel:`.

## Title settings (HeadingSettingsTrait)

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Document title (optional) | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: the "In plain language" and full text headings, and headings inside them, are one level below the title (capped at H6). Without a title they use the chosen level.
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`). The setting key changed from `title` to `heading` (unreleased module, no update hook).
`css/heading.css` is a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `plain_language.heading_settings`.

### Empty heading: the block Title is used (1.0.3)

When the heading is left empty, the block's own **Title** field (the one at
the top of the Layout Builder form, pre-filled with the block name) is shown
as the heading, at the chosen level and style. To show no heading at all,
check **No heading (the page title already says it)**. The core **Display
title** box is switched off on save, so the title is never printed twice.

## Accessibility

See `WCAG-2.1-AA-report.md`. In short:

- The block is an `article` labelled by the title when there is one. The
  summary and the full text are labelled `section`s.
- The heading outline is kept correct automatically.
- The "Read the full text" link moves focus to the full text heading.
- The expandable section is a native `details` element (keyboard
  operable, 44 px target, works without JavaScript). Find in page can
  search inside it in current browsers.
- Text contrast is 6.2:1 or more. Hyphenation is turned off for
  readability.

## Known issues

- When the full text is collapsed, the "Read the full text" link goes to
  the heading. The reader then opens "Show the full text".
- The reading grade counts English syllables only.
- Drupal 11 core saves Layout Builder's unticked "Display title" as the
  integer 0. Strict config validation reports this for every block placed in
  the UI. It is a core issue and harmless.
- phpcs (Drupal/DrupalPractice) reports style-only items.

## Card top bar color (1.1.5)

The **Card accent bar color** setting picks the color of the bar on
the summary box (its 4px top bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (poppy red adjusted); colors under 3:1 against the card
or the section background are refused.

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

- Background picker offers every visible palette group; a palette pick
  renders as plg--bg-palette with an inline --meck-block-bg.
- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .plg resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--plg-bar: initial`, so a nested copy never inherits
  a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
