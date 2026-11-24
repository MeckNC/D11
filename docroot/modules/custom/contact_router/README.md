# Contact Us Router

Version 1.0.1 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

“Who should I contact?” — a list of topics as radio cards; choosing one shows the department to contact with its division or desk, phone (tap-to-call, extensions and N11 short numbers supported), email, hours, an online-form button, a department-page button and a “Good to know” note. Nothing is sent; there is no form submission. An interpreter line and a 711 relay line show under the router. Each is one sentence with a [phone] token for the number.

## Requirements

- Drupal ^10.3 || ^11 (`core_version_requirement` in `contact_router.info.yml`).
- Core Filter module (`drupal:filter`, the only declared dependency).
- Layout Builder to place the block on pages (the block also works in the core block layout). Editor notes show only in the Layout Builder preview.
- Optional: the meck theme. With it, buttons use the theme's USWDS button styles. Without it, the `button_fallback` library styles the buttons. Icons are built-in inline SVGs (no Font Awesome needed).

## Install or update

1. Copy `contact_router` to `docroot/modules/custom/` (on mecknc.gov and the Cloud IDE; `web/modules/custom/` on a standard Composer site). When updating, delete the older `contact_router` folder first. Enable it with `drush en contact_router -y`.
2. Run `drush updb -y && drush cr`. Version 1.0.1 has no update hook, so `updb` reports nothing to do; always clear caches.
3. In Layout Builder choose **Add block → Mecklenburg Components → Contact us router**.
4. No new entity, media or config entity types are created; all settings live in the block configuration. The block needs no media.

## Editor form

The form is grouped: **Title and intro** (open), **Topics (N of up to 20)**, then **Topic picker wording**, **Interpreter and relay line** and **Colors and background** (closed).

- **Title (optional)** with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight**, **Text align center** and **No heading (the page title already says it)**. The department name in the answer uses the next heading level down, so the outline never skips levels.
- If **Title (optional)** is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes). With **No heading** checked and the title empty, no heading is shown.
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Topics use **Add topic**, **Remove topic N** and **Move topic N up/down** buttons with a visible count (“Topics (4 of up to 20)”); at least 1 topic, at most 20. A new block starts with one empty topic.
- Buttons use the theme classes: the online form button is `usa-button usa-button--secondary` (filled) and the department page button is `usa-button usa-button--outline`. **Button color** (default **Theme color (no override)**) lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label | Default |
|---|---|---|
| `heading` | Title (optional) | empty (block Title is used) |
| `heading_level` | Heading level | H2 |
| `heading_display` | Display heading style | - Same as the heading level - |
| `heading_highlight` | Highlight | None |
| `heading_center` | Text align center | off |
| `heading_none` | No heading (the page title already says it) | off |
| `intro` | Intro (optional) | “Pick the topic closest to your question to see who can help. This does not send a message.” |
| `legend` | Question above the topics (required) | “What do you need help with?” |
| `empty_heading` | Answer box heading before a topic is picked | “Who to contact” |
| `empty_prompt` | Answer box text before a topic is picked | “Pick a topic to see the department, phone, email and hours.” |
| `access_show` | Show the interpreter and relay line | on |
| `interpreter_text` | Interpreter line (optional), with [phone] where the number goes | “Need help in another language? Call [phone] and ask for an interpreter.” |
| `interpreter_phone` | Interpreter phone number (optional) | empty |
| `relay_text` | Relay line (optional), with [phone] where the number goes | “Deaf, hard of hearing or speech disabled? Dial [phone].” |
| `tty_number` | Relay number | 711 |
| `button_color` | Button color | Theme color (no override) |
| `background` | Background (None, White, Faded purple, Overlay gray) | None (use the section background) |
| `label` | Topic (required) | empty |
| `hint` | Topic examples (optional) | empty |
| `department` | Department or office (required) | empty |
| `office` | Division or desk (optional) | empty |
| `phone` | Phone (optional) | empty |
| `email` | Email (optional) | empty |
| `hours` | Hours (optional) | empty |
| `form_text` | Online form button text (optional) | empty |
| `form_url` | Online form link (optional) | empty |
| `page_text` | Department page button text (optional) | “Department page” |
| `page_url` | Department page link (optional) | empty |
| `note` | Good to know (optional) | empty |

Validation: each topic needs at least one way to reach the department (phone, email, online form or department page); a link needs its button text; `tel:` and `mailto:` links are rejected in the link fields (“Use the Phone or Email field…”); phone fields must be a phone number or an N11 short number.

## Accessibility

- A native `<fieldset>` with a visible `<legend>` and native radios (arrow keys move between topics); each radio is described by its hint.
- Choosing a topic shows the matching panel next to (desktop) or after (mobile) the list without moving focus, and a polite status message says “Showing who to contact: DEPARTMENT. It is after the topics.”
- Phone numbers are `tel:` links in E.164 format (“+17045550130,45” for an extension). Since 1.0.1 the N11 short numbers 211, 311, 411, 511, 711 and 911 are accepted too (`tel:311`), with a hint in the link text such as “711 (TTY relay)”. Facts have visually hidden labels (Office, Phone, Email, Hours) and decorative `aria-hidden` icons.
- Links to other websites say “(another website)” to screen readers. The component adds no external-link icon of its own.
- Without JavaScript the radios are hidden and every department panel is listed, each under its own heading.

## Design decisions

No `<form>` and nothing is sent: the radios only show content already on the page, so there is no submit and no data collection. No sub-options per topic (kept to one level). The interpreter phone is empty by default (no invented number); the 711 relay line shows by default. Put [phone] in each sentence where the number should appear. Editor notes (Layout Builder preview only) flag a router with only one topic (the Office hours card may fit better), a missing interpreter phone, a sentence with a number but no [phone], and topics without a phone.

## Files

- `src/Plugin/Block/ContactRouterBlock.php` – the Layout Builder block.
- `src/ContactRouterSpec.php`, `src/ContactRouterData.php`, `src/ContactRouterRenderer.php` – field spec, validation/normalising, render array.
- `src/PhoneNumber.php` – phone and N11 short-number links (1.0.1).
- `src/ButtonStyles.php` – button classes and the Button color options.
- `src/Element/ContactRouterBuilder.php`, `src/HeadingSettingsTrait.php`, `src/FormattedText.php`, `src/EventSubscriber/LayoutBuilderPreviewSubscriber.php` – editor form, heading settings, plain-text output and editor notes in the preview.
- `components/contact-router/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – test screenshots: `crt-d10-chosen-1280.png`, `crt-d10-chosen-mobile-390.png` (Drupal 10), `crt-d11-main-desktop-1280.png`, `crt-d11-simple-desktop-1280.png`, `crt-d11-layout-builder-form.png` (Drupal 11), all with the meck theme CSS.
- `WCAG-2.1-AA-report.md` – test report.

## Card top bar color (1.0.7)

The **Card accent bar color** setting picks the color of the bar on
the answer panel and the empty-state panel (their 6px top bar) from the MeckNC Colors palette. Only the bar changes. It starts on
the color the bar has always had (purple); colors under 3:1 against the card
or the section background are refused.

## Theme-independent colors and type (1.1.1)

<!-- theme-independent 1.1.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.1.0)

<!-- theme-independent 1.1.0 -->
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
- The root .crt resets the block roles; the default purple follows a
  .meck-colors--{group} section.
- Removed the unused .crt--accent-primary-color-* rules and the unused
  --crt-accent variable (no accent setting reads them).
- Text sizes equal to MeckNC Typography values use --meck-type-* tokens with
  fallbacks.
- The root also resets `--crt-bar: initial`, so a nested copy never inherits
  a parent's card bar color.

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
