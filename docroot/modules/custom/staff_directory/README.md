# Staff Directory

Version 1.0.0 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A staff directory for one page or section: people entered right in the block (first and last name, job title, division, optional department, phone, email, office/location and photo), shown as cards or a compact list. Visitors can **Organize by** name (A to Z, grouped by the first letter of the last name, with an A–Z jump bar), job title or division; editors pick the default. A predictive **Filter people** box (same pattern as Document List 1.0.1) filters only the people listed in the block, and an optional **Division** list narrows it further. Editors can import people from an Excel (.xlsx) file, with a preview, or paste rows copied from Excel (or CSV) to add many people at once.

## Install

1. Copy `staff_directory` to `web/modules/custom/` and enable it (`drush en staff_directory`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Staff Directory**.
3. No new entity or media types are created. Media comes from Widen (acquia_dam) or the Media Library.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- Buttons use the theme classes: primary `usa-button usa-button--secondary`, secondary `usa-button usa-button--outline`. **Button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `organize` | Organize by (default) |
| `show_org` | Let visitors change the organization ("Organize by" list) |
| `show_az` | Show A to Z letter links when organized by name |
| `show_filter` | Show the filter box |
| `filter_label` | Filter box label |
| `filter_hint` | Filter box hint (optional) |
| `match_contact` | The filter also matches phone numbers and email addresses |
| `show_division` | Show a "Division" list to narrow the people |
| `no_match` | Text when nobody matches |
| `display` | Display |
| `background` | Background |
| `more_text` | Button text (optional) |
| `more_url` | Button link (optional) |
| `button_style` | Button style |
| `button_color` | Button color |
| `bulk` | Import from Excel or CSV: Or paste cells |
| `bulk_headings` | First row is headings (default on) |
| `bulk_mode` | When importing: add (default) or replace |
| `first` | First name |
| `last` | Last name |
| `title` | Job title (optional) |
| `division` | Division (optional) |
| `department` | Department (optional) |
| `phone` | Phone (optional) |
| `email` | Email (optional) |
| `location` | Location or office (optional) |
| `photo` | Photo (optional) |
| `photo_alt` | Photo alternative text |

## Accessibility

- **Filter people** is an ARIA 1.2 combobox (`role=combobox`, `aria-autocomplete=list`, `aria-expanded`, `aria-controls`, `aria-activedescendant`) with a visible label and hint. Typing filters the people live and suggests up to 8 matching names with their job title and division (case- and accent-insensitive partial match on name, job title, division and department; phone and email too when **Also match phone and email** is on). “nunez” finds “Zoë Núñez”.
- Up/Down move through suggestions, Enter picks one: only that person shows and focus moves to their card (announced “Showing 1 person: NAME.”). Escape closes the list, a second Escape clears. A **Clear filter** button (site outline button) is provided.
- The count is visible (“Showing 3 of 14 people”) and announced in a polite status region (“3 suggestions. Showing 3 of 14 people.”). An empty result shows a visible “No people match” message.
- **Organize by** and **Division** are native, labeled `<select>`s. Changing the organization regroups the people and announces “Organized by Division. 14 people.” Focus stays on the select. A choice restored by the browser on Back is applied.
- A to Z: a `<nav aria-label="Last names A to Z">` with a link for each letter that has people. Letters with no names are not links; they show dashed and greyed (6.7:1 text) and include hidden text “(no names)”. While filtering, letters with no matching people turn off too. Activating a letter moves focus to that letter’s heading.
- Headings: block heading at the chosen level; group headings (letter, job title or division) one level below; each person’s name one level below that. Each group is a `<ul>` labelled by its heading; each person is an `<li>` with a definition list for Division, Department, Location and Phone.
- Phone is a `tel:` link with hidden text “, NAME”. Since 1.1.1 the email address is not shown: the person’s name (still a heading) is a `mailto:` link with hidden text “, email”, so it reads as “Leslie Rhodes, email”. A person without an email has a plain-text name. **Also match phone and email** still matches the (unshown) email address.
- Since 1.1.2 each person can have two contact buttons. **Copy email** is a small teal icon button right after the name (“Copy email for NAME”). JavaScript shows it, it copies the address and announces “Email copied”. **Save contact** is the theme’s red button (“Save contact for NAME”). It opens a vCard 3.0 file (`first-last.vcf`) that works without JavaScript and appears when the person has a phone or email. Since 1.1.6 it links to the signed `/staff-directory/vcard` route, so it also works on iPhone and iPad (Add to Contacts).
- New and unset photos default to the image's own alt text. Editors can still choose Decorative (`alt=""`) when the name next to the photo already says who it is. Saved choices are kept. People without a photo get initials, hidden from screen readers.
- Without JavaScript the tools are hidden (`hidden`), everyone shows in the editor’s default organization, and the A–Z links still jump to each letter.

## Design decisions

Data stays in the block (no new entity or media types): up to 100 people per block. Photo uses the same small picker as Road Closures 1.0.2, opening the core **Media Library** dialog with image media types found at runtime (Acquia DAM image types first, then core Image types); without Media Library it falls back to an autocomplete with an editor note. **Paste people from Excel or CSV** is a plain-text textarea: columns First, Last, Title, Division, Phone, Email (optional Department, Location and LinkedIn profile URL after them; a header row with “LinkedIn” puts that column anywhere); tab-separated if the paste has tabs, otherwise CSV with quotes; a header row is detected and skipped; HTML tags, control characters and non-breaking/zero-width spaces are removed, so no Office formatting comes through. The rows are appended (or replace the list, if that box is checked) with **Add the pasted people**, or automatically when the block is saved. Grouping is always on so the heading outline never skips a level. Sorting is by last name, then first name, ignoring accents and case; names whose last name does not start with a letter go under “Other”. Within a job title or division group, people are sorted by name; the empty group (“No job title listed” / “No division listed”) is last. When grouped by division, the Division line on each person is hidden visually because the group heading already says it.

## Files

- `src/Plugin/Block/StaffDirectoryBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `src/StaffDirectoryVcard.php` – vCard 3.0 text, signed link and file name for Save contact (1.1.2; signed route link since 1.1.6).
- `src/FontAwesome.php` – checks whether the meck theme's `meck/icon-fa` (Font Awesome SVG+JS, brands included) exists; the `staff_directory/fontawesome` library depends on it (1.1.8).
- `src/StaffDirectoryLinkedIn.php` – checks and cleans LinkedIn profile links: https, linkedin.com or www.linkedin.com, `/in/` or `/pub/` only, query and tracking removed (1.1.7).
- `src/Controller/StaffDirectoryVcardController.php` and `staff_directory.routing.yml` – the public `/staff-directory/vcard` route that serves signed vCards (1.1.6).
- `components/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – test screenshots (Drupal 10 and 11, 1280 and 390 wide, with the meck theme CSS).
- `WCAG-2.1-AA-report.md` – test report.

## Import from Excel or CSV (1.4.0)

Open **Import from Excel or CSV** in the block form (the shared group from `meck_component_base` 1.4.0; it replaces the separate "Import people from Excel" and "Paste people" groups). **Download template (.xlsx)** gives a workbook with a **Staff** sheet (Division, First name, Last name, Title, Phone, Email, LinkedIn; Department and Location are read too if added) and an **Instructions** sheet. The sample row (Avery Example) is skipped if left unchanged.

1. **Choose file** (.xlsx, .xls or .csv, up to 5 MB, read in the browser and never uploaded) or paste cells into **Or paste cells**.
2. **Sheet**, then **First row is headings** (on): columns are matched by heading in any order (First name, Last name, Title/Job title, Division, Phone, E-mail, Department, Location/Office, LinkedIn). Without headings the order is First, Last, Job title, Division, Phone, Email, Department, Location, LinkedIn.
3. **Preview** lists how many people will be added (or replace the current ones), rows skipped for a missing first or last name, rows imported with a phone, email or LinkedIn problem to fix before saving, and the first 5 rows. Nothing changes.
4. **When importing:** Add to the current list (default) or Replace the current list, then **Import**. The change is kept when the block is updated and the layout saved.

**Phones** are always stored and shown as `980-314-3366` and linked as `tel:+19803143366`. Typing (980) 314-3366, 980.314.3366, 9803143366 or +1 980 314 3366 is fine. Since 1.4.0 an extension is accepted after ext., extension, x or # (1 to 6 digits): it is shown as `980-314-3366 ext. 12` and dialed after a pause (`tel:+19803143366,12`). Seven-digit numbers and anything else that is not 10 digits (or 11 starting with 1) are rejected with a plain message.


## Contact buttons (1.1.2)

- **LinkedIn (1.1.7)**: optional per person (**LinkedIn profile URL (optional)**). Shown as `<a class="sdir__li" href="https://www.linkedin.com/in/slug" target="_blank" rel="noopener noreferrer">` holding LinkedIn's blue “in” mark (#0A66C2, 28px, 44×44 target). Since 1.1.8 the mark is Font Awesome `fa-brands fa-linkedin`, loaded from the meck theme's `meck/icon-fa` library (no CDN). On themes without that library, the inline SVG from 1.1.7 is used instead and the hidden text “LinkedIn profile for NAME (opens in a new tab)”, right of Save contact on the same row. Hover and focus add a ring; the mark is never recolored. The section gets `sdir--has-li` when anyone has a link (wider compact-list button column).
- **Save contact**: `<a class="usa-button usa-button--secondary sdir__save" href="/staff-directory/vcard?f=Leslie&l=Rhodes&t=…&d=…&p=…&e=…&s=SIGNATURE">`. The meck theme provides the red button with a white hover. On other themes the module’s fallback CSS gives the same look. The vCard holds the block’s own values: N, FN, ORG (Mecklenburg County;Division), TITLE, TEL;TYPE=WORK,VOICE (nnn-nnn-nnnn; a legacy phone with an extension is kept as typed) and EMAIL;TYPE=INTERNET,WORK. Since 1.1.7 a person with a LinkedIn link also gets `URL:` and `X-SOCIALPROFILE;type=linkedin:` lines; the link is signed query parameter `u`.
  - **Route (1.1.6):** `/staff-directory/vcard` returns `text/vcard; charset=utf-8` with `Content-Disposition: attachment; filename="leslie-rhodes.vcf"`, `X-Content-Type-Options: nosniff` and `Cache-Control: public, max-age=86400`. iOS shows Add to Contacts; Android and desktop download the file.
  - **Security:** the route is public, but it is stateless and serves only signed data. The link's fields are signed with HMAC-SHA256 keyed with the site's hash salt (`Settings::getHashSalt()`) and checked with `hash_equals()`. A missing or wrong signature, any edited field, a value over 255 bytes or a card with no phone and no email gets a 404. Nothing is stored and there is no ID to guess. If the hash salt changes, old links (for example, in a cached page) return 404 until the page is re-rendered.
  - 1.1.2 to 1.1.5 used a `data:` link with a `download` attribute, which iOS Safari does not save.
- **Copy email**: `<button type="button" class="sdir__copy" data-sdir-copy="EMAIL" hidden>` after the name heading (inside `.sdir__name-row`). `Drupal.behaviors.staffDirectoryCopy` shows it and uses the Clipboard API, falling back to a hidden textarea plus `execCommand('copy')` on non-HTTPS pages. If copying fails, it announces the address instead.
- Icons are Font Awesome 6 classes from the theme (`fa-solid fa-copy`, `fa-check`, `fa-address-card`). The module does not load Font Awesome.
- 1.1.5: in cards the copy button is pinned to the card’s top-right corner (`position: absolute`, 32×32 target) and the name row gets `.sdir__name-row--copy` (right padding) when the button shows; in the compact list it sits in a column beside the name. 1.1.3: the copy button is a 14px glyph. Its markup holds both icons, `<span class="sdir__copy-icon sdir__copy-icon--copy">` and `<span class="sdir__copy-icon sdir__copy-icon--done">`. The script only toggles `.is-copied`, and CSS shows the check for 4 seconds, so it works with both the Font Awesome webfont and the SVG + JS version (which replaces each `<i>`/`<span>` with an `<svg>` inside the wrapper). In cards, `align-content: space-between` on the wrapping card keeps Save contact at the bottom, so the buttons line up across a row.
- Not tested on real phones or in Outlook; please check that a .vcf saves correctly on iPhone, Android and Outlook desktop before launch.

## Photo lightbox (1.1.9)

- A person with a photo gets `<a class="sdir__zoom" href="FULL_IMAGE" data-sdir-zoom>` around the round photo (thumbnail `alt=""` plus hidden text "View larger photo of NAME"). `Drupal.behaviors.staffDirectoryLightbox` swaps it for a `<button type="button">` when the browser supports `<dialog>`; otherwise the link opens the image.
- One `<dialog class="sdir__lightbox" aria-labelledby="ID-lb-cap">` per block (only when someone has a photo) holds the Close button and a `<figure>` with a `<figcaption>` (name and title). The `<img>` is created on open, so the full image is never downloaded until someone asks for it.
- Full image: local files use the original upload; DAM (Widen) images use the original, or `w=2048` when the original is wider. Alt: media alt text, else "Photo of NAME".
- Close: Close button, Esc, or a click on the dark backdrop. Focus goes to Close on open and back to the photo on close; `html.sdir-lb-lock` stops page scroll.
- The X icon is `fa-solid fa-xmark` from the theme's Font Awesome (the `staff_directory/fontawesome` library is attached when anyone has a photo or LinkedIn); without it an inline SVG X is used.


## Photo focus (1.2.0)

Each person with a photo has a **Photo focus** fieldset in the block form:

- **Automatic:** when you pick or change a photo, your browser looks for a face and centers the round card photo on it. The status line says "Face found, focus set automatically."
- **By hand:** drag the dot, or select it (Tab) and use the arrow keys (1% a step; Shift + arrow moves 10%). The status says "Focus set by hand." and a **Reset to automatic** link appears.
- **No face:** the photo keeps the top crop (`center 20%`) and the status says "No face found, using top crop. Drag the dot to set focus."
- The 60px round preview shows the card crop live. Blocks saved before 1.2.0 keep their crop until you use **Find the face automatically** or move the dot.

Stored per person: `photo_focus_x`, `photo_focus_y` (0–100) and `photo_focus_mode` (`auto`, `manual`, `none`). The front end adds `style="object-position: X% Y%"` to the photo only when a focus is set. Visitors don't load any of the face detection files.

**Privacy:** detection runs entirely in the editor's browser with the bundled MediaPipe Tasks Vision 1.2.0 and BlazeFace short-range model (`js/vendor/mediapipe/`, Apache-2.0; see LICENSE.txt and NOTICE.txt there). No CDN, API key or outside service. The photo is never uploaded.

**Route:** `/staff-directory/focus-image/{media}?token=…` streams the photo at the "medium" image style size from this site, so the browser may read its pixels. It requires a layout or block permission (configure any layout, administer blocks, or a "configure all/editable … layout overrides" permission), a CSRF token tied to that media id, and view access to the media. Responses are `Cache-Control: private, max-age=300`. For Acquia DAM media it tries the local medium derivative, then fetches the Widen image over https (image types only, 5 MB cap, 10-second timeout), then falls back to the media thumbnail.

**Server requirements:**

- Content Security Policy: editor pages need `'wasm-unsafe-eval'` in `script-src` (and inline `style` attributes allowed on the front end for `object-position`).
- MIME types: `.wasm` as `application/wasm`, `.mjs` as `text/javascript`. `js/vendor/mediapipe/.htaccess` sets them on Apache; add them on nginx or a CDN if needed.
- The wasm file is about 14 MB and is downloaded once per editor (then cached) the first time a photo is picked.

## Card top bar color (1.4.5)

The **Card accent bar color** setting picks the color of the bar on
each person card in the Cards display (its 4px top bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (purple); colors under 3:1 against the card
or the section background are refused.

## Theme-independent colors and type (1.5.1)

<!-- theme-independent 1.5.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.6)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.5.0)

<!-- theme-independent 1.5.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background picker offers every visible palette group (County 2020, County
  2027, Park and Rec) with the 4.5:1 text check; a palette pick is printed
  only as an inline --meck-block-bg on the root (class meck-block-bg). Saved
  theme names render exactly as before.
- The card top bar picker offers every visible palette group (3:1 checks
  unchanged); a palette pick prints its inline bar variable from the palette
  token with its hex fallback.
- Heading highlight refs from any visible group print one inline
  --meck-block-highlight on the root (shared .meckco-highlight--block rule
  in meck_component_base).
- The root .sdir resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .sdir--accent-primary-color-* rules and the unused
  --sdir-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--sdir-bar: initial`, so a nested copy never
  inherits a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
