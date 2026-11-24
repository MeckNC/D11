# Volunteer Opportunities

Version 1.0.0 · Drupal ^10.3 || ^11 · WCAG 2.1 AA

Volunteer opportunity cards (when, commitment, where, spots left) with category filter buttons built from the categories typed, an announced count, and a “Full” state with a “Join waitlist” button (or no button, or hide the card). Cards with a “Last day” drop off automatically.

## Install

1. Copy `volunteer_opportunities` to `web/modules/custom/` and enable it (`drush en volunteer_opportunities`).
2. In Layout Builder choose **Add block → Mecklenburg Components → Volunteer Opportunities**.
3. No new entity or media types are created. The block needs no media.

## Editor form

- **Heading** (text) with **Heading level** H1–H6 (default H2), **Display heading style**, **Highlight color** and **Text align center**. Sub-headings follow one level below (and two below for nested items) automatically, so the outline never skips levels.
- If the heading is empty, the block **Title** is used as the heading and an editor-only note says so (visitors never see editor notes).
- All text fields are **plain text**; pasting from Word or Outlook keeps no formatting.
- Repeating items use add / remove / reorder rows with a visible count and limits.
- Buttons use the theme classes: primary `usa-button usa-button--secondary`, secondary `usa-button usa-button--outline`. **Button color** lists the meck palette colors that reach 4.5:1 with their text; plain poppy red `#ef3e3d` is never offered (“Poppy red (adjusted)” is). A `button_fallback` library styles buttons when the meck theme is not active.

| Field | Label |
|---|---|
| `intro` | Intro (optional) |
| `show_filter` | Show category filter buttons |
| `filter_label` | Filter label |
| `columns` | Cards per row on wide screens |
| `when_full` | When an opportunity is full |
| `signup_text` | Sign-up button text |
| `waitlist_text` | Waitlist button text |
| `hide_past` | Hide opportunities after their "Last day" date |
| `empty_text` | When there are no opportunities |
| `accent` | Card accent color |
| `button_color` | Button color |
| `background` | Background |
| `title` | Opportunity |
| `category` | Category (optional) |
| `department` | Department (optional) |
| `summary` | Short description (optional) |
| `when` | When (optional) |
| `commitment` | Time commitment (optional) |
| `where` | Where (optional) |
| `spots_total` | Spots in total (optional) |
| `spots_taken` | Spots filled |
| `signup_url` | Sign-up link |
| `waitlist_url` | Waitlist link (optional) |
| `last_day` | Last day (optional) |

## Accessibility

- Filter chips are `<button aria-pressed>` in a labelled group; choosing one keeps focus and announces “Showing 2 of 6 opportunities” in a polite status region.
- Without JS the filter buttons are hidden and every card shows.
- Spots left are text (“3 of 20 spots left” / “Full”); the bar is decoration.
- Button text includes the opportunity for screen readers (“Sign up for Park cleanup day”).
- Cards are an HTML list with H3 headings one level below the block heading.

## Design decisions

Filter approach: toggle buttons with aria-pressed (single-select) rather than tabs or a listbox, because they filter one list and do not change the page structure.

## Files

- `src/Plugin/Block/VolunteerBlock.php` – the Layout Builder block.
- `src/*Spec.php`, `src/*Data.php`, `src/*Renderer.php` – field spec, validation/normalising, render array.
- `components/` – Single Directory Component (Twig, CSS, JS).
- `screenshots/` – test screenshots (Drupal 10 and 11, 1280 and 390 wide, with the meck theme CSS).
- `WCAG-2.1-AA-report.md` – test report.
