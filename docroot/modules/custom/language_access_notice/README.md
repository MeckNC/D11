# Language Access Notice

A Layout Builder block for Drupal ^10.3 || ^11 that tells visitors, in their
own language, that free interpreters are available and how to reach them.
It shows a phone band and a card per language, or a compact banner with the
language names. Each language is marked up with its own `lang` and `dir`, so
screen readers switch voices and Arabic, Urdu, Persian and Hebrew read right
to left automatically.

What it provides:

- **Block** "Language access notice" (category Mecklenburg Components,
  plugin id `language_access_notice`).
- **Single Directory Component** `language_access_notice:language-notice`
  (Twig and CSS, no JavaScript).
- **Form element** `language_access_notice_builder` (the editor form).

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.language_access_notice`).

## Important: sample translations

A new block is pre-filled with sample notices in Spanish, Vietnamese,
Chinese (Simplified), Arabic, French, Korean, Russian and Portuguese.
**These are sample text and must be reviewed by a qualified translator
before publishing.** While **Show the "Sample text" note** is checked (the
default), visitors see "Sample text: these translations have not yet been
reviewed by a qualified translator", and the Layout Builder preview shows an
editor note. Uncheck it only after review.

The **interpreter phone number is empty by default**. Until it is filled in,
the notices show XXX-XXX-XXXX and the preview has an editor note. Enter the
county's real interpreter line.

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- Works best with the meck theme. Other themes get the shared `meck_component_base/heading` library and
  `css/button-fallback.css`.

## Install

1. Copy `language_access_notice` to `web/modules/custom/`.
2. `drush en language_access_notice -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Language access notice**. Leave
   **Display title** unticked.
2. **Title, intro and phone**: the title settings below, an English intro,
   the **Interpreter phone number** (shown as a `tel:` call link; 10-digit
   US numbers get +1), the phone label (default "Free interpreter line") and
   the **Sample text** note checkbox.
3. **Languages** (1 to 24). For each:
   - **Language**: 30 common codes (es, vi, zh-Hans, zh-Hant, ar, fr, ko,
     ru, pt, ht, hi, ur, fa, he, am, ne, my, sw, so, uk, ja, de, tl, lo, km,
     ps, gu, bn, rw, ti) or **Other**, with a BCP 47 code such as `mh` or
     `sr-Latn`.
   - **Name in that language** (filled from the list when empty; required
     for Other) and **English name**.
   - **Notice in that language** (plain text). Put `[phone]` where the
     phone number goes; it becomes a left-to-right call link even inside
     right-to-left text.
   - An optional link (URL and link text in that language), for example a
     translated services page.
4. **Display**: **Layout** Full block or Compact banner, and **Color**
   Purple, Teal, Logo blue, White with a gold edge, or Faded purple with a
   purple edge. Every color passes 4.5:1 for text and links.
5. **Buttons** (optional, full and banner): Primary
   (`usa-button usa-button--secondary`) and Secondary
   (`usa-button usa-button--outline`), each in any county color except plain
   poppy red. The `button_fallback` library styles them on themes other than
   meck.
6. Editor notes (never shown to visitors): sample text still on, no phone
   number, a language listed twice, a notice with no `[phone]`.

The banner shows only the language names (linked when a URL is set) and the
phone line. The full layout shows every notice.

## Fonts for non-Latin scripts

The component CSS gives each script its own font stack with `:lang()`, using
the lang code of each card or banner link: Windows (Nirmala UI, Latha,
Myanmar Text, Malgun Gothic, Microsoft JhengHei ...), macOS and iOS (Sangam
MN, Apple SD Gothic Neo, PingFang ...) and Noto fonts. No web fonts are
downloaded. For an "Other" code, use the plain language code (for example
`ta`, not `ta-Latn`) so the right stack applies.

## Title settings (HeadingSettingsTrait)

Same as Image Text: Title, Heading level H1 to H6 (default H2), Display
heading style, Highlight, Text align center. An empty Title uses the block
Title; **No heading** shows none. Language names are one level below the
title. In the banner the title keeps its level but not the large heading
styles.

## Accessibility

See `WCAG-2.1-AA-report.md`. In short:

- A `section` labelled by the title; languages in a labelled list.
- `lang`/`dir` on every card and banner link (`hreflang` on links); the
  English name is marked `lang="en" dir="ltr"`; the phone is a `<bdi
  dir="ltr">` call link.
- Text contrast 5.3:1 or more on every color; 3 px focus outline in a color
  that contrasts with the band.
- Forced colors (Windows High Contrast) keep the band and card borders.

## Known issues

- Two notices with the same title on one page give two regions with the
  same name. Give each a different title, or tick **No heading** on one.
- The module does not translate anything. A human translator must check
  every notice.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Picker everywhere (Mike, 12:16 PM ET): "Accent color" is now the MeckNC
  Colors picker for all five choices: the three colors and the two edge
  styles ("White with a gold edge", "Faded purple with a purple edge") as
  swatches in a Styles group. Saved values are unchanged (theme names,
  light-gold, faded-purple).
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .lan resets the block roles; the default purple notice follows a
  .meck-colors--{group} section. The color setting keeps its five
  choices (it includes the two edge styles), so it does not open to other
  groups; they show in the picker (see above).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
