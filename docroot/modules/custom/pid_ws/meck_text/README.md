# Meck Text (meck_text) 1.3.0

A text block for Layout Builder that replaces Datum's text block, plus a
"Safe embed" text format and a one-step way to copy text out of an existing
Datum text block. Works in Meck sections and in Datum sections.

## The block

Layout Builder > Add block > **Meck Text**.

- **Text**: CKEditor 5. New blocks start in **Full HTML** (any other format
  you may use can still be picked; saved blocks keep theirs). Headings, lists, links,
  quotes and tables use the county typography tokens (meck_typography when
  it is on, safe fallbacks when it is not), in the editor and on the page.
- **Colors**: background and text color from the county palette, with the
  shared meck_colors picker dialog. Leave the text color empty and white or
  dark gray is chosen for you; a pair below 4.5:1 is refused when you save.
- **Width in the column**: 100% (the default), 75%, 67%, 50% or Reading width
  (75ch, for very long text). On news, new blocks start at 75%. **Place the
  block** puts a narrower block left, in the middle or right. Phones always
  fill the column.
- **Line under H2 headings**: off. To show it on a heading, choose an "H2 bar"
  color in the editor's Styles menu.
- No padding settings: the section decides those.
- "Watch how to update this component" plays `howto/meck_text.mp4` (served by
  the site; captions and transcript included).

## Check style

Where the text format already offers **Check style**, its AP Style group
includes days, dates and times. Use the existing Style Checker panel to review
and accept fixes. It applies the current-year cleanup to paragraph copy.

## Page styles

Meck Text uses the site's MeckNC Typography color tokens by default. Color
tokens with insufficient contrast or unverified values use palette fallbacks.
Turn on **Use Meck palette colors** in the block's Colors settings to use the
Meck Text 1.1.0 palette for text and link states. A custom block or Meck
section background uses the contrast-checked foreground. Wide tables scroll
inside a labelled region.

## Copy from a Datum text block (preview first)

Off by default. On a site that still has Datum pages, turn it on with:

```
drush config:set meck_text.settings datum_import 1
```

Then, when you add a Meck Text block to a page that has Datum text blocks,
**Import from a Datum text block** lists them in page order (section, region
and the first words). **Preview** shows the text as the Datum block shows it
now; nothing is copied. **Copy into this block** puts the text, in the same
format, in the editor. Nothing is saved until you save the block, and the
Datum block is never changed or removed.

## Safe embed format (administrators only)

`meck_safe_embed`: the Full HTML tags plus `<iframe>`, cleaned by the
"Meck safe embed" filter.

- Scripts, `on…` attributes, `javascript:` links, `<object>`, `<embed>`,
  forms and styles are removed.
- An iframe is kept only from an allowed host (`meck_text.settings
  embed_hosts`: YouTube, YouTube nocookie, Vimeo, Google, `*.arcgis.com`,
  `*.mecknc.gov`), over https, with a sandbox and a fixed `allow` list.
- No role is granted the format. Administrators can use it; give
  `use text format meck_safe_embed` to a role only on purpose.

## County style checker (optional)

The style book "Check style" button belongs to meck_style_checker, which is
not enabled on www. Meck Text does not need it. If the checker is installed
(now or later) the button is added to the Safe embed format too; otherwise
nothing happens.

## Tests

Unit (SafeEmbed, TextData, TableRegions, ApStyleTransform: the AP cases
from `tests/fixtures/ap-style-cases.json` run through Node, and the names
and times checked against ApDate) and Kernel (format and editor pair,
render, Datum candidates, Full HTML default, block-scoped AP button, table
regions). The transform alone: `node --test tests/js/ap-style.test.js`.
