# League Schedule 1.1.3: WCAG 2.1 AA note

Tested Nov. 1, 2026 in the Drupal 10 sandbox with axe-core (wcag2a, wcag2aa,
wcag21a, wcag21aa) on the schedule with weeks closed and opened: 0 violations.

- 1.3.1 Info and relationships: each week title is still a real heading at
  the set week level (default H4 under an H2 block title), and every day
  heading is one level below it, open or closed.
- 4.1.2 Name, role, value: the title text is a `<button>` inside the heading
  with `aria-expanded` and `aria-controls` pointing to the week panel.
  Closed panels use `hidden`, so screen readers skip them.
- 2.1.1 Keyboard: Tab reaches each week button. Enter and Space open and
  close it.
- 2.4.7 Focus visible: 3px #2491ff outline with 2px offset (Highlight in
  forced colors).
- 1.4.1 Use of color, 1.3.3: the arrow is decorative (aria-hidden). Open or
  closed state comes from aria-expanded and the panel itself.
- 2.3.3 / prefers-reduced-motion: the arrow's rotation turns off.
- 1.4.3 Contrast: title #1b1b1b on white; "Results, N games" #565c65 on
  white (6.8:1). Poppy red #ef3e3d is only the "This week" badge border and
  the current week's card border, never behind text.
- 2.5.5 target size (good practice): week buttons are at least 44px tall and
  full width.
- Without JavaScript the titles stay plain headings and every week is open.
  Print shows every week.
- Team filter: choosing a team opens closed weeks that hold that team's
  games, and the status line announces the count.
- External links: the Map link no longer prints its own icon; the meck theme
  adds one. The hidden "(opens in a new tab)" text is kept (3.2.5 advisory).
