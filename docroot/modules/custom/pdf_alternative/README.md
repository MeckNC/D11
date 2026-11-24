# Accessible PDF Alternative

An "HTML first" block for Drupal ^10.3 || ^11. It shows a PDF's content as an
accessible web page, and offers the original file and other formats on the
side. It needs no JavaScript.

What it provides:

- **Block** "Accessible PDF alternative" (category Mecklenburg Components, plugin id
  `pdf_alternative`) for Layout Builder and the block layout.
- **Single Directory Component** `pdf_alternative:pdf-alternative`.
- **Form element** `pdf_alternative_builder` (the editor form).

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.pdf_alternative`).

A field was not added. A guide is usually one node with its own Layout
Builder override, so the block covers it. Use a reusable (non-inline) block
to show the same guide in more than one place.

## Requirements

- Drupal core ^10.3 || ^11, with core module filter.
- The document text uses any HTML text format that allows h2 to h6, lists,
  tables and links (for example the site's "Simple"); each text keeps the
  format it was saved with. No format machine name is assumed. If that format
  is later deleted or disabled, the text shows as plain text and a warning is
  logged.

## Install

1. Copy `pdf_alternative` to `web/modules/custom/`.
2. `drush en pdf_alternative -y && drush cr`.

## Editor steps

1. In Layout Builder, choose **Add block > Accessible PDF alternative**.
   Leave **Display title** unticked; the **Document title** is the heading.
2. **Document**:
   - Document title (required) and its heading level (h2 or h3).
   - Optional tag and summary.
   - Badge (default "Web version of the PDF"; clear it to hide it).
   - Published date, updated date and department. They show as
     "Published … · Updated … · Department".
   - **Document text** (required). Paste the PDF's text and use Heading 2
     for each main section and Heading 3 below that. Use the list and
     table buttons, not typed dashes.
   - "On this page": when ticked and there are at least 2 Heading 2s, a
     list of links to them is built automatically. Each heading gets an id.
     If every heading already starts with a number ("1. Who can apply"),
     the list hides its own numbers so they are not read twice.
3. The module moves the headings in the text down so they sit under the
   title. With an h2 title, Heading 2 becomes h3 and Heading 3 becomes h4.
   With an h3 title, they become h4 and h5.
4. **Other formats panel**:
   - Download link text, the **original file URL** and the type and size
     ("PDF, 2.3 MB"). The type and size are part of the link name.
   - The request link text and URL (a form path, https:// or
     `mailto:`), with a note below it. The default note is "Large print,
     Braille, audio or another language." Add your department's real
     response time here if it has one.
   - If there is neither a file nor a request link, the panel is hidden
     and the text uses the full width.
5. **Display**: an optional footnote, and the background: Faded purple
   (`bg-meckco-color-faded-purple`), White or None.
6. The preview shows editor notes, which visitors never see, when:
   - there is no original file;
   - there is no request link;
   - the text has no Heading 2s or has an empty heading;
   - a paragraph starts with a typed bullet or number.

Validation:

- Link URLs must start with `/`, `#`, `https://`, `http://`, `mailto:` or
  `tel:`.
- Each link needs text.
- The updated date cannot be before the published date.

Upload the PDF the usual way (file field, IMCE or Acquia DAM), then paste
its URL. The module does not store files itself.

On screens narrower than 768 px the panel moves below the text, so a
"Download or request another format" link at the top jumps to it.

## Title settings (HeadingSettingsTrait)

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Document title (required) | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: section headings in the HTML version, the "On this page" list heading and the "Other formats" heading are one level below the title (capped at H6).
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`).
`css/heading.css` is a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `pdf_alternative.heading_settings`.

## Accessibility

See `WCAG-2.1-AA-report.md`. In short:

- The block is an `article` labelled by the title. The table of contents
  is a `nav` with its own heading, and the formats panel is an `aside`.
- The heading outline is kept correct automatically.
- Dates use `<time datetime>`.
- Text contrast is 6.2:1 or more, and links and buttons have a 3 px focus
  ring.
- Buttons are at least 44 px tall.
- The block reflows to 320 px and survives WCAG text spacing.

This block makes the web version accessible. The PDF itself is not
checked, so it still needs its own remediation or an "archived" note under
the County's PDF policy.

## Known issues

- No JavaScript is used. The table of contents is plain anchor links.
- Drupal 11 core saves Layout Builder's unticked "Display title" as the
  integer 0. Strict config validation reports this for every block placed in
  the UI. It is a core issue and harmless.
- phpcs (Drupal/DrupalPractice) reports style-only items: long array lines,
  and labels passed to `t()` from the spec class.
