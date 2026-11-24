# WCAG 2.1 AA report: League Schedule & Standings 1.0.1

**Date:** Oct. 27, 2026
**Tested on:** fresh installs of Drupal 10.6.20 and Drupal 11.4.11. The front
end used Olivero and the admin used Claro, because the county theme was not on
the test sites.
**Tools:** axe-core (WCAG 2.0/2.1 A and AA rules) run through
Playwright/Chromium, a page-overflow (reflow) check at 390 px, keyboard and
focus checks, and a no-JavaScript check of the team filter.

## Automated results (axe)

| Page | Result |
|---|---|
| Public league page, games back league (standings plus schedule, week cards, skip-date notes, folded past weeks) at 1280 px | pass |
| Same page at 390 px (no horizontal page scroll) | pass |
| Public league page, soccer points league | pass |
| Layout Builder block on a page (standings only, H3 heading) | pass |
| Sport term page with league and tournament lists | pass |
| Add/edit league form | pass |
| Build schedule form and preview with the conflict check | pass |
| Admin schedule | pass |
| Enter scores (scorekeeper list) and the score form | pass |
| Admin standings | pass |
| Seed tournament form | pass |

Results were the same on D10 and D11. Admin pages were scanned inside `main`.
axe also reports `landmark-unique` and `region` for the core admin toolbar.
These come from Drupal core, not from this module.

## Fix for a core issue
Core puts `aria-required` on the `<fieldset>` around required radios and
checkboxes. axe flags that as `aria-allowed-attr`. For this module's required
groups (game days, courts, standings style), `league_schedule_preprocess_fieldset()`
removes the attribute. A radio group gets `role="radiogroup"` with
`aria-required="true"` instead, which is allowed.

## How the key criteria are met
- **1.3.1, info and relationships:** standings are a real table with a caption,
  column headers and row headers. Abbreviated headers (W, L, T, GB, Pts) use
  `<abbr>`, and a key under the table spells them out. The first-place "—" is
  hidden from screen readers and replaced with "First place". The schedule is
  built from headings (league, Schedule, week, day) that follow the block's
  heading level. Each game is a list item that reads the time (and "Final"),
  then the teams and scores, then the court, in that order.
- **1.4.1, use of color:** final games say "Final", the current week says
  "This week", and the leader says "First place". The poppy accent is never the
  only cue.
- **1.4.3 / 1.4.11, contrast:** body text #1b1b1b and muted text #565c65 on
  white. Poppy red (#ef3e3d) is used only for borders and bars and is never
  behind text. Buttons use the USWDS `usa-button` styles.
- **1.4.10, reflow:** at 390 px the game cards stack into one column, and the
  standings table scrolls inside its own labelled, focusable region, so the page
  itself never scrolls sideways.
- **2.1.1, keyboard:** past weeks use native `<details>`/`<summary>`. The team
  filter is a normal form (select plus button). With JavaScript it filters in
  place and updates the URL. Without JavaScript the same form reloads the page
  with `?ls_team=`.
- **2.4.6 / 2.4.7, headings and focus:** the heading level is chosen per block
  (default H2). The standings scroll region, week summaries, map links and term-page links get a 3 px #2491ff focus ring. Form controls use the theme's focus ring. Forced-colors mode keeps the
  borders and the current-week marker.
- **4.1.3, status messages:** after filtering, a polite live region reads, for
  example, "Showing 10 games for Hashira." The league form announces when the
  sport's standings defaults are applied.
- **Icons:** Font Awesome through `meck/icon-fa` when present, with an inline
  SVG fallback. All icons are `aria-hidden="true"`, and visible text always
  goes with them.

## Manual notes
- The filter button showed the browser's default focus outline in Olivero. On
  mecknc.gov, the USWDS theme's 3 px focus ring applies.
- Check the "Updated" line on the live theme. It uses the site time zone
  (America/New_York).
