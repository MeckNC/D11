# FAQ List

Version 1.2.2 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

A frequently-asked-questions list where every answer is visible (no accordion), grouped by optional topics with topic jump chips (“Property tax (3)”), a **Filter questions** box that narrows the list live with a count and a no-match message (with **Clear the filter** and an optional help link), **Back to top** links after each topic, an optional “Last reviewed” date, a “Didn’t find your answer?” help button and optional FAQPage structured data.

## Install

1. Copy `faq_list` to `web/modules/custom/` and enable it (`drush en faq_list`).
2. In Layout Builder choose **Add block → Mecklenburg Components → FAQ list (all answers visible)**.
3. No new entity, media or config entity types are created; all settings live in the block configuration. The block needs no media.

## Editor form

- **Watch how to update this component** (1.2.2): a button at the top of the block form opens a short captioned video with a transcript. It never submits the form. The files are in `howto/`; the button is hidden when `howto/faq_list.mp4` is missing.

- **Title (optional)** with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight** and **Text align center**. Topic and question headings follow one and two levels below automatically, so the outline never skips levels. When **No heading** is checked and the title is empty, topic headings use the chosen heading level itself.
- If the title is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- **Answers are rich text** (1.2.0): each answer uses the site's text editor (CKEditor 5) with a text format. The editor opens on **Full HTML** when the editor may use it, otherwise on the first format they may use; they can switch to any format they have access to. Use the toolbar for bold, links and bulleted or numbered lists. Do not put headings inside an answer (the question is already a heading).
- All other text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- The help button and the **Copy link** buttons use the theme classes `usa-button usa-button--outline`. **Help button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `reviewed` | Last reviewed (optional) |
| `show_filter` | Show the "Filter questions" box |
| `filter_label` | Filter box label |
| `filter_hint` | Filter box hint |
| `none_text` | No match message |
| `show_topics` | Show topic jump links |
| `show_top` | Show "Back to top" links |
| `deep_links` | Link to each question (deep links and "Copy link" buttons) — default on |
| `help_text` | Help text (optional) |
| `help_link_text` | Help button text (optional) |
| `help_link_url` | Help button link (optional; starts with /, #, https://, http://, mailto: or tel:) |
| `jsonld` | Add FAQPage structured data (JSON-LD) |
| `button_color` | Help button color |
| `background` | Background |
| `topic` | Topic (optional) |
| `question` | Question |
| `answer` | Answer (`{value, format}`; answers saved before 1.2.0 are plain strings until the block is saved again) |

## Accessibility

- All answers are always visible, so nothing depends on expanding; topics are headings one level below the block heading and questions one level below the topics (questions sit one level below the block heading when no topics are used).
- The decorative “Q” badge is `aria-hidden`; the question heading text is the question itself.
- The filter box has a visible label and hint; the count (“Showing 1 of 8 questions matching “appeal””) is announced in a debounced polite status region; matches are highlighted with `<mark>`; topic chips update to the visible counts and hide when a topic has no match.
- Topic chips are in-page links that move focus to the topic heading; **Back to top** returns to the block title (or the top of the block when there is no title).
- Without JavaScript the filter is hidden and every question shows.

## Deep linking (1.1.0)

- Each question heading gets a stable id from its text, e.g. `faq-how-do-i-appeal-my-assessment` (max 60 characters, cut at a word). Duplicates within the block get `-2`, `-3`; duplicates across blocks on the same page get a unique suffix.
- Visiting `page#faq-…` (or changing the hash) scrolls to the question (smooth unless *reduce motion* is on), moves focus to the heading and marks it with a poppy red left bar (accent only). If the filter hides it, the filter is cleared first.
- **Copy link** (`usa-button usa-button--outline`; on a background where the theme red #d93838 misses 4.5:1, ButtonStyles::build() adds `faq__button--custom` with Poppy red (dark) #811818, 1.3.3; theme Font Awesome `fa-link` icon, visually hidden label “Copy link to this question”, `aria-describedby` the question) sets the hash with `history.replaceState` (no jump, no history entry) and copies the full URL. A polite status shows “Link copied” (or “Could not copy. The link is in the address bar.”).
- Copy buttons are hidden without JavaScript and in print. Turn the setting off to keep 1.0.0 ids (`BLOCKID-qN`).
- Note: this block shows all answers (it is not an accordion), so “open the item” means scroll, focus and highlight.

## Design decisions

Topics come from a per-question **Topic** text field (questions with the same topic are grouped in first-seen order; questions without a topic go last under “Other questions” when other topics exist). One block-level **Last reviewed** date. Answers are rich text (value plus text format, rendered with the saved format through Drupal's text filters). Answers saved before 1.2.0 are plain strings and still render exactly as before (blank-line paragraphs, “- ” bullet lines and auto-linked URLs, emails and phone numbers); when such a block is edited, the editor opens prefilled with the same HTML, and saving the block stores it as rich text. There is no update hook: the conversion is lazy, per block, on save. FAQPage structured data uses the answer's processed HTML reduced to plain text with whitespace collapsed.

## Files

- `src/Plugin/Block/FaqListBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – 1.1.0 deep-link test screenshots (Drupal 10 and 11, 1280 and 390 wide, with the meck theme CSS).
- `WCAG-2.1-AA-report.md` – test report.

## Theme-independent colors and type (1.3.1)

<!-- theme-independent 1.3.1 -->
Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## Theme-independent colors and type (1.3.0)

<!-- theme-independent 1.3.0 -->
The component styles itself from MeckNC Colors and MeckNC Typography tokens
with literal fallbacks, so it looks the same on the meck theme, Olivero or
any other theme, and with meck_colors or meck_typography turned off.

- Background and heading highlight pickers offer every visible palette
  group; refs render as inline --meck-block-bg / --meck-block-highlight on
  the root only. Saved theme names render exactly as before.
- The help button checks contrast against a palette background's own hex.
- The root .faq resets the block roles; the default purple (title, topics,
  chips) follows a .meck-colors--{group} section.
- Removed the unused .faq--accent-* rules and --faq-accent (no accent
  setting exists).
- Intro text uses --meck-type-paragraph-size (fallback 1.125rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
