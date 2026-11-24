# MeckNC Typography 1.0.11

Admin-only typography catalog for Mecklenburg County Drupal sites: font
families, text styles (H1–H6, paragraph, links, lists, forms and the other
standard text elements), live Adobe Fonts-style specimens, and a 3-layer CSS
token set.

Installing this module alone **does not change how the site looks**. The
generated stylesheet is CSS variables only (`--meck-font-*`, `--meck-size-*`,
`--meck-type-*`). Since 1.0.8 the meck theme has a separate change (branch
`meckco-theme/typography-vars`) in which headings (H1-H6), paragraphs, the
lead paragraph and `small` read the size and line-height tokens, for example
`font-size: var(--meck-type-h1-size, <current theme value>)`. With that
theme change installed, the values below show on the site; without the
tokens the theme falls back to its own values.

Since 1.0.11 (Meck Typography Round 1, Nov 17, 2026) the meck theme is wired
to the type styles on its own branch (not `meckco-theme/typography-vars`,
which stays on hold): H1-H6 family, size, line height, weight and color;
the body font (`--meck-type-body-family`), paragraph size, line height and
color; lead; small; link, visited, hover and focus colors (focus ring from
`--meck-type-link-focus-focus-outline`); button text transform and line
height; and the form help color. Each `var()` keeps the Round 1 value as its
fallback, so the theme looks the same without the tokens.

## Requirements

- Drupal 10.3 or 11
- `meck_component_base` >= 1.4.1
- Optional: `meck_colors` (MeckNC Colors) >= 1.1.0 for the Color picker
  (1.0.9). Without it the Color fields stay plain hex boxes.

## What you get

- Appearance > MeckNC Typography (under Admin > Appearance since 1.0.5;
  same path and permissions)
  (`/admin/config/mecknc/typography`)
- Add font and Add style
- A sample-text box, a preview size slider, and a desktop / mobile toggle
- One card per font and per style, with a live “The quick brown fox jumps
  over the lazy dog” specimen and, where it helps, a real sample (lists,
  blockquote, table, form, button)
- A full preview panel that shows every element together, as on a page
- Tokens tab and per-site semantic overrides
- Export and Import tabs: JSON of every font, style and setting (1.0.2)
- WCAG 2.2 notes on each card (warn, do not block)
- Color fields use the MeckNC Colors picker (1.0.9, see below)

## Color picker (1.0.9)

Each style's **Color** (on the Typography page and on the style's edit
form) is the shared MeckNC Colors button + dialog picker
(`#type meck_color_picker`), the same one the components use: a button with
the current swatch, name and hex opens a dialog of the palette colors;
Save keeps the pick, Cancel / Close / Esc put the old value back. It works
with the keyboard (Tab to the button, Enter, arrow keys, Enter to save) and
without JavaScript (the swatches show inline). The Typography page offers
the base palette colors (one picker per style); the edit form also offers
the shades.

- **Stored value unchanged.** A style still saves a `#RRGGBB` hex (or
  nothing, "None (inherit)"), so the token CSS and the site look exactly the
  same and there is no update hook. `color_token` is not touched.
- **Same-hex mapping.** A saved hex shows as the palette color with the same
  hex: base colors before shades, visible colors only, in the order site
  default group, County 2020 (the meck theme's colors), then the others.
  Where several colors share a hex (`#333333` = County 2020 Black and Park
  and Rec Dark Gray 400) any of them saves the same hex.
- **Not in the palette = kept.** A saved hex no palette color has (seed:
  Table cell `#1B1B1B`) is shown first as
  "Current color (not in MeckNC Colors)" and saved unchanged until an editor
  picks a palette color. It is never changed silently. Since 1.0.10 the Form
  help and Form input seeds are County 2020 Dark Grey `#5D594D`, so they map
  to that palette color. A site that kept `#565C65` still sees "Current
  color".
- Contrast notes are unchanged: the card's WCAG 2.2 notes and the save
  message still check the saved hex against the background.
- Without `meck_colors` enabled the field is the 1.0.8 hex box.

## Seeded fonts

- **Roboto** — Park Explorer Figma `vwZsh9hNkuvWzp70kXMIfX`, node `1:4114`
- **Lato** — meck theme body / UI sans
- **Merriweather** (CSS name `Merriweather Web`) — meck theme headings
- **Roboto Mono** (CSS name `Roboto Mono Web`) — meck theme code

## Seeded styles (highlights)

Heading and body sizes (Mike, addendum 6 items 1-3, released Nov 15, 2026;
1.0.8). Figma = Park Explorer `vwZsh9hNkuvWzp70kXMIfX`, node `1:4114`, which
defines H1, H6, Paragraph and Paragraph SemiBold only; the rest are Jarvis's
recommendations.

| Style | Desktop size / line height | Mobile size / line height | Source |
|---|---|---|---|
| H1 | 3rem (48px) / 1.208 (58px) | 1.71rem / 1.5 | Figma (mobile: theme) |
| H2 | 2.2rem (35.2px) / 1.364 | 1.46rem / 1.5 | theme value kept |
| H3 | 1.95rem (31.2px) / 1.5 | 1.375rem (22px) / 1.3 | theme; mobile nudged up |
| H4 | 1.71rem (27.36px) / 1.316 | 1.3rem (20.8px) / 1.3 | theme; mobile nudged up |
| H5 | 1.625rem (26px) / 1.308 | 1.2rem (19.2px) / 1.3 | nudged up (desktop and mobile) |
| H6 | 1.5rem (24px) / 1.167 (28px) | 1.1rem / 1.5 | Figma (mobile: theme) |
| Paragraph | 1.125rem (18px) / 1.333 (24px) | same | Figma |
| Paragraph SemiBold | 1.125rem / 1.333, weight 600 | same | Figma |
| Lead | 1.125rem (18px) / 1.5 | same | Mike: lead 18px |
| Small | 0.875rem (14px) / 1.5 | same | Mike: small stays 14px |

Headings step down strictly (H1 > H2 > ... > H6) on desktop and on mobile.
H6 is not shrunk; H1-H5 are nudged up where needed. The cards keep their
WCAG 2.2 notes: paragraph line height 1.333 (under 1.5), small 14px (under
16px), H6 line height 1.167 (under 1.2).

The other styles are taken from a box copy of the compiled meck theme
(`meck-live.css`, 10 Nov 2026) and `_typography.scss`. Some values are
placeholders where the theme had no rem rule (blockquote, figcaption, mark,
description list); see each style's source note.

## Tokens

Three layers, written to `public://meck-typography/meck-typography-<hash>.css`:

1. Core: `--meck-font-roboto`, `--meck-font-roboto-stack`,
   `--meck-size-h1-size`, `--meck-size-h1-size-mobile`, …
2. Semantic: `--meck-type-h1-size`, `--meck-type-body-size` (alias of
   paragraph), `--meck-type-h1-line-height`, …
3. Per-site overrides on `:root`, from the Site token overrides tab

Below 64em, semantic size and line-height tokens follow the mobile core
tokens.

## Accessibility

Sizes are stored in rem. The admin page warns (and still saves) when:

- body text is under 16px, or body line-height is under 1.5
- heading sizes do not strictly step down from H1 to H6 (1.0.8: the same
  size as the heading above also warns)
- text contrast is under 4.5:1 (or 3:1 for large text)
- links are not underlined, body text is all-caps or justified, or a focus
  outline is under 2px

The specimen cards have no fixed height, so WCAG 1.4.12 text spacing does
not clip or overlap them.

## Export and import (JSON, 1.0.2; `load_fonts` since 1.0.3)

- **Export** (`/admin/config/mecknc/typography/export`): "Download JSON
  file" gives every font family, type style and the site settings, plus
  `schema` (`meck_typography.export`), `schema_version` (1), the module
  version and the export date. Command line:
  `drush meck-typography:export /path/file.json` (no path prints it; an
  existing file is only replaced with `--overwrite`).
- **Import** (`/admin/config/mecknc/typography/import`): choose a file, then
  **Preview import**. The file is checked first (schema, machine names,
  font references, rem sizes, hex colors, characters that are not safe in
  CSS). Errors are listed and nothing changes. The preview shows add /
  change / no change / keep; nothing is written until **Apply import**.
- Nothing is deleted unless you tick **Also remove fonts and styles that
  are on this site but not in the file** (off by default).
- Both tabs need **Administer MeckNC Typography**.
- Since 1.0.3 the settings include `load_fonts` (still `schema_version`
  1). An older file without it keeps the site's current value.

## Google Fonts on the public site (1.0.3)

- **Load fonts on the public site** (Settings tab, `load_fonts`, on by
  default) adds ONE request on public (non-admin) pages:
  `https://fonts.googleapis.com/css2?family=…&display=swap`, with
  preconnects to `fonts.googleapis.com` and `fonts.gstatic.com`
  (crossorigin).
- Only fonts whose source is **Google Fonts** (1.0.4: a Google Fonts
  family name alone is not enough), and only when a visible type style
  uses them, in the
  weights and styles in use (italic only if the font offers it; weights
  the font does not offer are skipped). Families are sorted and pairs
  de-duplicated.
- No request when no Google font is in use or the box is off. Admin pages
  never get it (the admin specimens keep their own library).
- Family names must be letters, digits and single spaces; the font form
  and JSON import refuse anything else.
- Edits to fonts, styles or settings refresh the request (cache tags
  `config:meck_font_list`, `config:meck_type_style_list`,
  `config:meck_typography.settings`, `meck_typography_tokens`).
- With the seed config the request is:
  `https://fonts.googleapis.com/css2?family=Lato:wght@400;700&family=Merriweather:ital,wght@0,400;0,700;1,400&family=Roboto:ital,wght@0,400;0,600;0,700;1,400&family=Roboto+Mono:wght@400&display=swap`
- A family the active theme already loads is left out, so it is not
  downloaded twice (1.0.4). The module reads the CSS files of the theme's
  global libraries (and its base themes'): their `@font-face` families and
  any Google Fonts link they add. The meck theme's `dist/style.css`
  self-hosts **Lato** (`/themes/custom/meck/fonts/custom/lato/`), so on the
  meck theme the request has no Lato:
  `https://fonts.googleapis.com/css2?family=Merriweather:ital,wght@0,400;0,700;1,400&family=Roboto:ital,wght@0,400;0,600;0,700;1,400&family=Roboto+Mono:wght@400&display=swap`.
  The theme's "Merriweather Web" and "Roboto Mono Web" are other family
  names, so Merriweather and Roboto Mono still come from Google. The list
  is cached until `drush cr`.
- The 4 seed fonts have source **Google Fonts** (1.0.4).
- Upgrading from 1.0.2: `drush updb` runs `meck_typography_update_10001`
  (turns the setting on), then `drush cr`. From 1.0.3: `drush updb` runs
  `meck_typography_update_10002` (source = Google Fonts on the 4 seed
  fonts; nothing else changes), then `drush cr`.
- Upgrading from 1.0.6: `drush updb` runs `meck_typography_update_10004`
  (Form help text color `#A1A1A4` -> `#565C65`, only when it is still the
  old seed; a customised color is kept), then `drush cr`.
- Form help text was seeded `#565C65` (MeckNC muted gray, 6.74:1 on white)
  in 1.0.7 to 1.0.9; the theme hint gray `#A1A1A4` was 2.58:1 and failed 4.5:1.
- Upgrading from 1.0.9 to 1.0.10: `drush updb` runs
  `meck_typography_update_10006`. Form help color, Form input color and the
  Form input border move from the off-palette `#565C65` to MeckNC Colors
  County 2020 Dark Grey `#5D594D` (7.00:1 on white), each only while it is
  still `#565C65`. `color_token` stays `text-muted` (County 2020's
  `text-muted` role is Dark Grey). Then `drush cr`.
- Upgrading from 1.0.10 to 1.0.11: `drush updb` runs
  `meck_typography_update_10007` (Round 1 seeds: headings, body 16/24,
  lead, small, Roboto body font, buttons, link / visited / focus colors,
  color tokens as palette refs, Merriweather and Roboto Mono family names).
  Each value changes only while it still has its 1.0.10 seed value; a
  site's own change is kept and listed. From 1.0.9 or earlier, the older
  updates run first, in order. Then `drush cr`.
- Upgrading from 1.0.7 to 1.0.8: `drush updb` runs
  `meck_typography_update_10005` (heading and body sizes; only values still
  at their 1.0.6 seed change; Form help is not touched), then `drush cr`.
  From 1.0.6, `drush updb` runs 10004 and then 10005.
- Upgrading from 1.0.8 to 1.0.9: replace the folder and `drush cr`. No
  database update (the stored colors do not change).

## Permission

`administer meck typography` — grant it to the administrator role on each
site. User 1 has it by default.

## Tests

Unit, kernel and a functional admin test ship in `tests/`. Playwright + axe
coverage is in the package’s `test/` folder (box sandbox).

## How-to videos (1.0.6)

Every tab (Typography, Tokens, Site token overrides, Export and Import) starts with a folded **Watch how-to video** panel:
directions, the shared captioned player from `meck_component_base` (button
+ dialog with transcript), and an **Open video in a new window** link. The
files are `howto/meck_typography_<tab>.mp4`, `.vtt` (captions) and `.txt`
(transcript); see `\Drupal\meck_typography\HowtoTabs`. A tab without its `.mp4`
shows no panel.
