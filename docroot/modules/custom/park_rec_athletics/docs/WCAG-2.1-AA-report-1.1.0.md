# WCAG 2.1 AA report: Athletics admin 1.1.0 (Oct. 30, 2026)

Tested in a Drupal 10 sandbox with Claro as the admin theme. Gin was not
available there, and Gin shares Claro's form markup. The tests used axe-core
(wcag2a, wcag2aa, wcag21a, wcag21aa) in Chromium at 1280 px.

| Page | axe violations |
|---|---|
| /admin/athletics (admin) | 0 |
| Athletics settings, with Regions | 0 |
| My Leagues: Active and Archived | 0 |
| League Details, Teams and Tournaments tabs | 0 |
| League archive confirm | 0 |
| Tournaments: Active and Archived | 0 |
| Schedules & results (admin and scorekeeper) | 0 |

## Manual checks

- **List tabs** (My Leagues, Tournaments)
  - They're links inside a labeled `<nav>`, and the current one has
    `aria-current="page"`.
  - The active tab is white on purple #211746 (contrast 16.5:1). The
    poppy red #ef3e3d is used only as a 4 px bottom accent.
- **Archived status tags** use purple text on light grey with a border, not
  color alone. They read "Archived" or "Archived with league".
- **Filters** each have a visible label and use GET, so results can be
  bookmarked and the Back button works.
- **Row actions** have aria-labels that include the league or tournament
  name, for example "Archive Fall 2026 Adult Co-ed Softball (sample)".
- **Schedules & results**
  - Each game is its own form, with its own Save button. Each Save button
    has an aria-label naming the game.
  - The status message after saving names the game.
  - The date picker is labeled "Day".
  - Poppy red is used only as the left border on tournament cards, never
    behind text.
- **Archive confirm pages**
  - They use plain language and list the tournaments affected.
  - Cancel is a link and the primary action is a usa-button.
- **Wide tables** sit in a scroll region you can reach with Tab (with
  role="region" and an aria-label), so the page doesn't scroll sideways.
- **Buttons** use usa-button classes with 12 px corners and keep the Claro
  focus ring.

Not tested: screen readers (NVDA or VoiceOver) and Gin's own dark mode.
