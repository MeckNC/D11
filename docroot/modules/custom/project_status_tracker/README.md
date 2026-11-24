# Project Status Tracker

An accessible capital project status block for Drupal ^10.3 || ^11
(greenways, buildings, road work). It shows a phase stepper, the latest
updates, related documents, key facts and an optional map or project image.
On the front end, one small script folds the document lists; without it
every list shows and nothing is lost. In the block form, the document picker
uses the Media Library dialog (core JavaScript); see "Documents" below.

Version 1.2.0: each phase's document list folds open and closed behind its
heading, with a **Documents at page load** setting (Open or Closed). Version
1.1.0: documents are chosen with the same Media Library picker as the
Document list module (Acquia DAM or local files), and each document can be
listed under a phase.

What it provides:

- **Block** "Project status tracker" (category Mecklenburg Components, plugin id
  `project_status_tracker`) for Layout Builder and the block layout.
- **Single Directory Component** `project_status_tracker:tracker`.
- **Library** `project_status_tracker/collapse` (1.2.0, `js/collapse.js`):
  the folding document lists. It is attached only when the block has
  documents and needs only `core/drupal` and `core/once`.
- **Form element** `project_status_tracker_builder`: repeatable phases,
  updates, documents and facts. Add, Move up/down and Remove use AJAX; each
  change is announced and focus moves to the changed item. The buttons use
  the platform classes: Add is `usa-button usa-button--secondary`; Move and
  Remove are `usa-button usa-button--outline` (12px corners).
- **Form element** `project_status_tracker_document_picker` (1.1.0): one
  document from the Media Library, with Choose / Replace / Remove buttons and
  read-only facts (file type, size, Updated date). It is copied from the
  Document list 1.3.0 picker and renamed; there is no dependency on the
  document_list module.

There are no entity types, media types or fields. Everything is stored in the
block configuration (schema `block.settings.project_status_tracker`). The
image and the documents are ordinary media entities from the Media Library,
so Acquia DAM (Widen) assets work. They are stored by UUID.

A field was not added. A project page is one node with its own Layout Builder
override, so the block covers it. Placing the same tracker on several pages
is a reusable (non-inline) block.

## Requirements

- Drupal core ^10.3 || ^11.
- Core modules: filter, media and image. Media Library is used when it is
  enabled; otherwise you get an autocomplete.
- Optional: `acquia_dam`. Widen images are listed first. Embed mode and
  "Download and sync assets" both work.
- The summary uses any HTML text format (for example the site's "Simple"); each text keeps
  the format it was saved with. No format machine name is assumed. If that
  format is later deleted or disabled, the text shows as plain text and a
  warning is logged.
- Image style `large`.
- Documents: any media type with a File source (for example the site's
  Document media) and the Acquia DAM document, PDF and generic types. Acquia
  DAM types are listed first in the Media Library. With Media Library off,
  the Document field is an autocomplete and the form says so.
- Font Awesome file icons (classes only) come from the meck theme's
  `icon-fa` library. If the meck theme or that library is missing, the
  documents panel shows a plain inline SVG file icon instead (tested).

## Acquia DAM (Widen) images

Acquia DAM image media work with **"Download and sync assets" on or off**.
Embed mode (off, the Acquia DAM default) has no local file, so the image
loads from the Widen CDN through Acquia DAM's own `acquia-dam://` stream
wrapper, sized with Widen's `w=` parameter to the image style widths. The
module looks for an image in this order:

1. A local image file that really exists (core Image media, or Acquia DAM
   with downloading on).
2. For Acquia DAM image media (source `acquia_dam_asset:image`), the Widen
   CDN.
3. The media thumbnail.

A media item with none of these is left out (no broken image) and a warning
is logged under the module name in **Reports > Recent log messages**. Alt
text is never empty. It comes from the Acquia DAM "Alt text" field, then the image alt, then the media
name without its file extension (logged). The picker offers every image
media type it detects, Acquia DAM types first. Blocks are re-rendered when
Acquia DAM syncs a new asset version (cache tag `acquia-dam-asset:ID`).

## Install or upgrade

1. Copy `project_status_tracker` to `docroot/modules/custom/` (Acquia;
   `web/modules/custom/` on sites with a `web` docroot). Replace the old
   folder when upgrading.
2. New sites: `drush en project_status_tracker -y && drush cr`.
3. Upgrading from 1.0.x or 1.1.x: `drush updb -y && drush cr`. There is no
   update hook ("No pending updates" is expected); older blocks are read as
   they are (see "Upgrading from 1.0.x" and "Upgrading to 1.2.0").

## Editor steps

1. In Layout Builder, choose **Add block > Project status tracker**. Leave
   **Display title** unticked; the **Project name** is the heading.
2. **Project**:
   - Project name (required).
   - Heading level: H1 to H6, default H2 (see "Title settings"). Panel
     headings use the next level down; update titles and the phase
     subheadings in the documents panel use the level after that.
   - Optional tag (for example "Delayed").
   - Summary.
   - Show phase badge.
   - Last updated date.
   - Footnote.
3. **Phases** (2 to 10), each with a name, a status and a date text:
   - Status is Completed, Current phase or Upcoming. Only one phase can be
     current.
   - Date text is free, for example "Finished March 2024".
   - Six phases or fewer show in a row when the block is 768 px or wider.
     Seven to ten phases need 1024 px. Narrower blocks show the phases as a
     vertical list.
4. **Updates**: each needs a date and a title, with optional text and an
   optional link. Updates are shown newest first. "Number of updates to
   show" limits the list.
5. **Documents** (up to 30 in all, any number per phase). For each one:
   - **Document**: press **Choose document** and pick a file in the Media
     Library (Acquia DAM or local). The picker then shows the file name,
     type, size and Updated date (read-only; they come from the file or the
     DAM) and the buttons **Replace document** and **Remove document**.
   - **Title** (optional): the link text. When it is empty, a pick fills it
     in from the DAM title or the media name, with the note "Filled in from
     the DAM. You can change it." (or "...from the media name..."). A title
     you typed is never replaced. Remove also clears a Title that was
     filled in and not changed.
   - **Show under phase**: "No phase (whole project)" or "Phase N: name".
     The choices follow the phase names as you type them.
   - Press **Add document** for the next one.

   On the page, documents are grouped under a subheading per phase, in phase
   order, with "Other documents" last for documents with no phase (no
   subheadings when no document has a phase). Each phase in the timeline
   links to its group ("2 documents"). Each document shows a Font Awesome
   icon by file type, the link, a "PDF · 2.4 MB" badge (hidden from screen
   readers, which hear " (PDF, 2.4 MB)" in the link instead) and "Updated
   Aug. 18, 2021" (the DAM date, or the media item's last change; AP Style).
   **Hide the "Updated" date on documents** (under Headings and display)
   turns the date off. Removing a phase moves its documents to "No phase"
   and says so ("Its document now has no phase.").

   **Folding (1.2.0).** Each group heading is a button: the phase name, a
   count ("Documents (2)"), a "Current phase" badge on the current phase's
   group and a chevron (right when folded, down when open). Screen readers
   hear, for example, "Planning, Documents (2), button, collapsed".
   "Other documents" folds too. When no document has a phase there are no
   group headings, so the "Related documents" panel heading is the one
   button. **Documents at page load** (under Headings and display) sets how
   the lists start: **Open** (default) or **Closed**. A phase's "2
   documents" link in the timeline opens that list and moves focus to its
   button, and a link to a group's address opens it. Without JavaScript
   every list shows, whatever the setting, and folded lists print.
6. **Key facts**: a label and a value (each line shows on its own line),
   plus up to two links. Use `tel:` and `mailto:` links for contacts.
7. **Map or project image**: pick it from the Media Library. The alt text
   comes from the media item. If the image is a map, add a link to a text
   description of the route.
8. Headings and display: rename the panel headings (Phases heading,
   Updates heading, Documents heading, Facts heading), set **Number of
   updates to show** (1 to 20, empty for all), **Hide the "Updated" date on
   documents**, **Documents at page load** (Open or Closed), and set the
   background to Faded purple
   (`bg-meckco-color-faded-purple`), White or None.
9. Panels with no content are left out. The preview shows editor notes,
   which visitors never see, when:
   - no phase is current;
   - a map has no text description;
   - the last updated date is missing;
   - a document is an older link saved before 1.1.0;
   - a chosen document's media item is missing or unpublished (it is left
     out of the page).

## Form limits

| List | Limit | Notes |
|---|---|---|
| Phases | 2 to 10 | Only one can be "Current phase". |
| Documents | 0 to 30 in all | Any number per phase; "No phase" allowed. |
| Updates | 0 to 30 | "Number of updates to show": 1 to 20, or empty for all. |
| Key facts | 0 to 12 | Up to two links each. |
| Document Title | 150 characters | Optional; the media name is used when empty. |

## Upgrading to 1.2.0

No update hook and no data change. A block saved before 1.2.0 has no
`docs_initial` value; it is read as **Open**, so its document lists show at
page load as before (each list now has a fold heading). The value
(`open` or `closed`, schema `docs_initial`) is stored the next time the
block is saved.

## Upgrading from 1.0.x (older document links)

Before 1.1.0 a document was a typed URL plus "File type and size" text.
Those blocks keep working with no update hook and no data change:

- The old `url` and `file_info` keys stay in the config schema (marked
  deprecated) and are kept when the block is saved.
- An old link still renders, with the type and size read from the old text
  ("PDF, 2.4 MB" shows as the badge "PDF · 2.4 MB") or, when empty, the type
  from the URL extension. It has no Updated date and no phase.
- In the form, an old link shows the note "This document is a link saved
  before version 1.1.0: ... It still shows on the page. Choose a document to
  replace it; the link is then removed." Choosing a document drops the old
  URL. The old link needs a Title to be saved.
- Phases saved before 1.1.0 have no key; they get `p1`, `p2`... by position
  the first time the block is read or saved.

Link URLs must start with `/`, `#`, `https://`, `http://`, `mailto:` or
`tel:`. `javascript:` and other schemes are rejected.

## Title settings (HeadingSettingsTrait)

Same settings as job_listings, board_vacancies and image_long_description.

| Setting | Values | Default |
|---|---|---|
| Title | Project name (required) | |
| Heading level | H1 to H6 (`'1'` to `'6'`) | H2 |
| Display heading style | Same as the heading level, or H1 to H6 | same as level |
| Highlight | None, or the highlight atom colors | None |
| Text align center | checkbox | off |

The title renders as
`<hN class="meckco-heading-D meckco-highlight COLOR meckco-heading-text-align--center">`,
and each class is added only when it is set. Inner headings: panel headings (Status, Timeline, Updates and so on) are one level below the project name, and update titles two levels below (capped at H6).
Older settings saved as `h2`/`h3` still work (they are read as `2`/`3`).
Heading CSS comes from the shared `meck_component_base/heading` library, a zero-specificity (`:where()`) fallback for sites
without the meck theme. Settings schema: `project_status_tracker.heading_settings`.

## Accessibility

See `WCAG-2.1-AA-report.md`. In short:

- The block is a `section` labelled by the project name.
- Phases are an ordered list. The current phase has `aria-current="step"`,
  and every phase states its status in text, not only by colour or icon.
- Dates use `<time datetime>`, and facts are a description list.
- Documents are a list per phase with a real subheading; file icons and the
  type/size badge are `aria-hidden`, and the type and size are in the link
  name as screen-reader text. There is no external-link icon.
- Each subheading holds a native `<button>` (`aria-expanded`,
  `aria-controls`); Enter and Space toggle it, folded lists use `hidden` so
  their links are skipped by Tab, and the chevron is `aria-hidden`.
- Text contrast is 6.2:1 or more, and links have a 3 px focus ring.
- The block reflows to 320 px and survives WCAG text spacing.

## Known issues

- The stepper is informational and has no controls, by design.
- Drupal 11 core saves Layout Builder's unticked "Display title" as the
  integer 0. Strict config validation reports this for every block placed in
  the UI. It is a core issue and harmless.
- phpcs (Drupal/DrupalPractice) reports style-only items: long array lines,
  and labels passed to `t()` from the spec class.
- Upgrading from 1.0.0 or 1.0.1: an image picked in the Layout Builder
  form with those versions was not saved (fixed in 1.0.2). Re-open each
  tracker block that should have an image, choose it again and save.
- The Acquia DAM browser was not tested against a live DAM (the test sites
  have none). DAM documents were tested from existing DAM media items: the
  picker's selection step, the Title fill-in, the facts, the DAM date and
  the Widen link were all checked.
- The form picker needs JavaScript (the core Media Library dialog). The
  front end only needs it to fold the document lists; without it every
  list shows.

## Card top bar color (1.2.9)

The **Card accent bar color** setting picks the color of the bar on
the tracker box (its 4px top bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (poppy red adjusted); colors under 3:1 against the card
or the section background are refused.

## Theme-independent colors and type (1.3.1)

<!-- theme-independent 1.3.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.6)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.3.0)

<!-- theme-independent 1.3.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background picker offers every visible palette group; a palette pick
  renders as pst--bg-palette with an inline --meck-block-bg.
- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .pst resets the block roles; the default purple/teal follow a
  .meck-colors--{group} section.
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--pst-bar: initial`, so a nested copy never inherits
  a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
