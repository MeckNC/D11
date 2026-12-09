# Changelog

## 1.4.0 – Dec. 9, 2026

- Heading style: a Heading style choice next to the heading level, so
  the title can look like any level (or be screen-reader only) wherever
  the block is placed. Saved blocks look the same (and keep their HTML
  ids).

## 1.3.5 – Nov. 26, 2026

- The "Show games" filter button is a Meck Button (White Orange).

## 1.3.4 – Nov. 21, 2026

- Apply the Meck Colors Park and Rec palette to public schedules and
  standings. Use WCAG 2.2 AA contrast pairings for text, UI and focus.
- Bump the public library version to 1.3.4.

## 1.3.3 – Nov. 15, 2026

Muted gray (Mike approved; brief drewb-muted-gray-29-modules, Jarvis 9:17 PM ET).

- Muted text uses MeckNC Colors County 2020 Dark Grey #5d594d instead of the off-palette
  #565c65 (root `--meck-block-muted` reset and literal fallbacks): 7.0:1 on white, 6.5:1 on the
  #f7f7f8 filter panel. Tints keep #3d4551 from meck_component_base.
- Library version bumped to 1.3.3 so browsers fetch the new CSS.

## 1.3.2 – Nov. 15, 2026

No sideways scroll at 320px (node 533).

- `.ls-scroll` is `position: relative`: the visually hidden column names
  (position: absolute) in the standings table were laid out past the right
  edge of the scroll box and made the page 323px wide at 320px. They are now
  clipped by the scroll box. Nothing visible changes. Library `league`
  version 1.3.2. New test StandingsScrollTest.
- Install: replace the park_rec_athletics folder, then `drush cr`.

## 1.3.1 – Nov. 15, 2026

Darker muted text on tinted backgrounds.

- Tints follow-up (Mike, 1:53 PM ET): muted/secondary text on the 7 mid-tone
  tint backgrounds uses #3d4551 via --meck-block-muted (reset on the root,
  with a literal #565c65 fallback) so it reaches 4.5:1.
- Requires `meck_component_base (>=1.5.1)`. Install: replace the module
  folder, then `drush updb -y` and `drush cr`. No update hook, no config
  change; saved blocks render as before.

## 1.2.6 – Nov. 15, 2026

- **Instance id cannot 500 the page.** 1.2.5 added `setInstanceId()` and
  an `InstanceIdSubscriber` that always called it. A stale web PHP
  opcache could still serve the older block class, fatalling with
  "Call to undefined method LeagueScheduleBlock::setInstanceId()". The
  subscriber and `hook_block_build_league_schedule_block_alter()` now
  guard with `method_exists($plugin, 'setInstanceId')` and also write
  the placement id to a runtime-only block configuration key
  `instance_id` (never saved in `blockSubmit()`). `build()` uses the
  setter value, or that configuration key, or `Html::getUniqueId()` if
  neither is set. Unique per-instance ids and colors are unchanged.


## 1.2.5 – Nov. 14, 2026

- **Each league block has its own HTML ids.** `LeagueRenderer` seeded the
  id from the league id and a crc32b of the display settings, so the same
  league placed twice with the same settings repeated the section, title,
  caption, team filter (`-team`) and week panel ids, and the filter label
  and `aria-labelledby` / `aria-controls` pointed at the first block. The
  seed now includes the placement (new `instance` option): the Layout
  Builder component UUID (`InstanceIdSubscriber`) or `block:` plus the
  block entity id (`hook_block_build_league_schedule_block_alter()`);
  both are stable across page loads. Without one (league pages, the admin
  preview) the id falls back to `Html::getUniqueId()`. New
  `LeagueRenderer::htmlId()`. JavaScript unchanged (it works inside each
  block). Two blocks on one page still share the `ls_team` query key
  without JavaScript.
- Colors unchanged (1.2.3 and 1.2.4).

## 1.2.4 – Nov. 14, 2026

- The **Show games** filter button is County 2020 purple
  (`var(--meck-county-2020-purple, #211746)`, 15.38:1) instead of the meck
  theme's red outline button (#d93838, 4.29:1 on the filter panel
  #f7f7f8). Fixes axe color-contrast. CSS only.

## 1.2.3 – Nov. 14, 2026

- `css/admin.css` (7) and `css/league.css` (`--ls-accent`).
- County 2020 colors left as raw hex in the CSS are now written as
  `var(--meck-county-2020-*, #hex)` with the same hex as fallback, so the
  look is unchanged and a color changed on the MeckNC Colors page reaches
  them (Addendum 15).

## 1.2.2 – Nov. 13, 2026

- **Watch how to update this component.** The Layout Builder configure form
  now calls `HowtoVideo::addToForm()`, so a **Watch how to update this
  component** button sits at the top of the form (above Title). It opens the
  shared accessible player from `meck_component_base` (captions on by
  default, transcript, Close and Esc). The button is a plain
  `type="button"`: it never submits, rebuilds or autosaves the form and
  stores no config.
- Ships the how-to video in this module: `howto/league_schedule.mp4` (1:52),
  `howto/league_schedule.vtt` captions and `howto/league_schedule.txt` transcript.
- No stored data or config changes; no update hook. Still depends on
  `meck_component_base` (heading library rules unchanged).
