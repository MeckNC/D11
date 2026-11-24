# Meck Tabbed 1.0.0: WCAG 2.1 / 2.2 AA check

Tested 2026-11-16 on the box sandboxes: Drupal 11.4.11 (meck theme, Block layout and Layout
Builder pages) and Drupal 10.6.20 (Olivero, Block layout). Chrome via Playwright, axe-core with
tags wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa. Test content only.

| Check | Result |
|---|---|
| axe, section, every tab opened, 1440 px and 390 px, Swipe, Stack, Layout Builder (D11) and Olivero (D10) | 0 issues |
| axe, whole page, same pages and widths | 0 issues |
| 1.3.1 / 4.1.2 Name, role, value | tablist named by the section heading; tabs `role=tab` with `aria-selected` and `aria-controls`; panels `role=tabpanel` named by their tab; icons `aria-hidden`; accessibility tree shows one selected tab |
| 2.1.1 Keyboard | Left/Right/Up/Down (wrap), Home, End, automatic activation; Tab into the open panel, Shift+Tab back; no trap |
| 2.4.3 Focus order | roving tabindex (only the selected tab is in the tab order) |
| 2.4.4 Link purpose | each View all link has a distinct name (adds the tab name for screen readers); outside links say "(opens in a new tab)" |
| 2.4.7 / 2.4.11 Focus visible | 3 px solid accent outline, 3 px offset, also on mouse focus (replaces the theme's non-palette blue ring); accent 3:1 on white enforced |
| 1.4.3 Contrast | selected tab text 4.5:1 enforced; unselected County 2020 Black on Overlay Gray 11.5:1; heading/View all 4.5:1 on white (falls back to County black) |
| 1.4.11 Non-text contrast | selected fill 3:1 against unselected tabs and white; underline and accent 3:1 on white |
| 1.4.10 Reflow | no horizontal page scroll at 390 px; Swipe row scrolls inside itself; Stack is a list |
| 2.5.8 Target size | tabs 52 px tall (48 px on phones) |
| 1.3.2 / 2.2.2 | no motion other than optional smooth scroll of the tab row; no auto-rotation |
| CLS | load: tabs cause no shift (theme fonts served, 300 ms late); switching by mouse, keyboard and script: CLS 0, section height identical on every tab |
| Without JavaScript | tabs are `?tab=` links; the server opens the tab; panels hidden with `hidden` |
| Forced colors | selected tab gets a Highlight border |

Not covered by automated checks: real screen reader runs (NVDA/JAWS/VoiceOver) on the live
site; content inside listings is the listing component's responsibility.

## 1.1.0 addendum (Nov 16, 2026)
Icons now come from meck_fontawesome (self-hosted webfont, Font Awesome Free stand-in on the
box until the Pro files are added). Retested on the box (D10 Olivero, D11 meck theme): axe 0
on the component at 1440, 390, 320 and 200% zoom; icons stay `aria-hidden`; CLS 0 with the icon
font held back 1.5 s (fixed 1.25em x 1em icon box, font-display: swap); the icon picker in the
block form has axe 0 and works by keyboard (radios).

## 1.2.0 addendum (Nov 18, 2026): modern style, View all on the tab row, accent picker
Tested on the box D10.6.20 sandbox (copy of the IDE-like sbxide: Olivero front end, Gin admin,
meck_colors 1.1.2), Block layout and Layout Builder pages, Chromium via Playwright, axe-core
4.11+ (tags wcag2a, wcag2aa, wcag21a, wcag21aa, wcag22aa) and Pa11y (htmlcs + axe). Test content.

| Check | Result |
|---|---|
| axe, section, every tab opened, 1280 px, 320 px and 200% zoom (640x450 CSS px), Swipe, Stack, Layout Builder, wide container | 0 issues (30 runs) |
| axe, whole page, same | 0 issues |
| Pa11y WCAG2AA (htmlcs + axe), 6 page/tab states | 0 issues |
| axe, editor form (Gin) | 0 issues |
| 4.1.2 / 2.4.4 View all | one link per tab on the tab row, only the open tab's is shown (`hidden` on the others, none for a tab without a link); name "View all News" (visible "View all" + visually hidden tab name); outside links say "(opens in a new tab)" |
| 2.1.1 Keyboard | unchanged pattern (automatic activation): Left/Right/Up/Down with wrap, Home/End; Tab: selected tab -> View all -> open panel |
| 2.4.7 / 2.4.11 Focus | 3 px accent outline (inset on tabs so the scrolling row cannot clip it); nothing overlaps it |
| 1.4.3 Contrast | selected tab County 2020 Logo Blue 15.41:1, other tabs County 2020 Dark Grey 6.99:1, View all = accent >= 4.5:1, heading >= 4.5:1 |
| 1.4.11 Non-text | selected underline = accent >= 3:1 on white (enforced: only accents with 4.5:1 are offered); the selected state is also navy + bold |
| 1.4.1 Use of color | selected tab: underline + bold + color |
| 1.4.10 Reflow | 320 px and 200% zoom: no horizontal page scroll, View all on its own line under the tabs; panel content as in 1.1.0 |
| 2.5.8 Target size | tabs and View all at least 48 px tall, wider than 24 px |
| 2.3.3 / motion | the only motion is a 0.15 s color fade on tabs, off under prefers-reduced-motion |
| CLS | bold width reserved per label, so the row does not move when the selected tab changes |
| Forced colors | selected underline/left bar in Highlight; arrow in LinkText |

### 1.2.0 scope addition: per-tab color + icon, editable embedded components
| Check | Result |
|---|---|
| axe, /tabs-color (tab colors Green / none / Burgundy, icons on every tab), each tab open, 1280, 320, 200% | 0 (9 runs, component and whole page) |
| 4.1.2 / 2.5.3 tab names | computed (Chromium accessibility tree): "News", "Events", "Get help" = the labels; icons `aria-hidden="true"`, no title, not focusable |
| 1.4.3 / 1.4.11 tab color | same rule as the accent (4.5:1 text, 3:1 underline); a saved failing value is ignored at render |
| 2.5.8 / 1.4.10 | tabs with icons 87-109 x 48 px; 320 px and 200%: no page scroll (Swipe row contained), icon + label on one line |
| Editor form controls | real links/buttons; names "Edit <item> in tab <tab>", "Move <item> up/down in tab <tab>", "Remove <item> from tab <tab>", "Undo remove: put <item> back in tab <tab>" |
| 2.5.7 Dragging | Up / Down buttons; no drag needed |
| 2.4.3 / 3.2.x focus | Edit dialog gets focus; Esc / Save close it and focus returns to its Edit link; after Up/Down focus stays with the moved item, after Remove on Undo, after Undo on the item's Remove; changes announced (Drupal.announce) |
| axe, editor form (Gin), open edit dialog, form after Remove, Layout Builder tray, dialog over the tray | 0 |

### 1.2.0 fix (Nov 18, 8:32 PM ET): panel card styling removed
Panel content renders exactly as in 1.1.0 (no card grid, date pills, calendar icon, type label or
headline styles; no per-tab color on the panel). Proof: the panel CSS rules and the panel Twig
match 1.1.0 except for the View all link that moved to the tab row, and the rendered panel DOM and
computed styles of every element inside the panels are identical between 1.1.0 and 1.2.0 on the
box sandbox (see the job report). axe was rerun at 1280, 320 and 200% zoom.

## 1.3.0 addendum (Nov 19, 2026): Meck Tabs settings page, filtered picker
- Settings page: one fieldset (legend "Components editors can put in a tab") holding 3 group
  fieldsets with legends; every checkbox has its own label (1.3.1.1, 3.3.2, 4.1.2). Select all /
  Clear all are real buttons (2.1.1), shown only with JavaScript, and announce "All N selected.
  Not saved yet." / "None selected. Not saved yet." via Drupal.announce (4.1.3). Saving with
  nothing checked gives an error message (3.3.1); saving gives the admin theme's status message.
- Other sites: boxes turned off (inactive, 1.4.3 exempt); "Load list" is a real button; with
  JavaScript its result is shown in the message area and announced, and focus stays on it.
- Tab form: a saved not-allowed item's note is the select's description (aria-describedby), so it
  is read with the picker (1.3.1, 3.3.2).
- No CSS from meck_tabs: admin theme (Gin/Claro) colors only. axe 4.14 on the page content: 0 at
  1280, 320 and 200% zoom; Pa11y on the settings pages: 0. Admin-theme findings outside this
  module (Gin toolbar, core block visibility summaries) are reported to Mike, not changed here.
