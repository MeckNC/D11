# Park and Rec Athletics 1.2.0

One project for Mecklenburg County Park and Recreation athletics. It holds
three Drupal modules in one folder:

| Module | Machine name | Where it lives | What it does |
|---|---|---|---|
| Park and Rec Athletics | `park_rec_athletics` | `park_rec_athletics/` (top level) | Shared lists (sports, age groups, seasons, facilities and courts, regions), the Athletics admin menu, Schedules & results, the Park and Rec Athletics Settings page and the Parks & Rec scorekeeper role and limits. |
| League Schedule & Standings | `league_schedule` | `park_rec_athletics/modules/league_schedule/` | Leagues, teams, schedules, scores, standings, the public league page and the "League schedule and standings" block. |
| Tournament Bracket | `tournament_bracket` | `park_rec_athletics/modules/tournament_bracket/` | Single-elimination tournaments, scores, the change log and the "Tournament Bracket" block. |

League Schedule & Standings and Tournament Bracket are submodules. Each one
needs Park and Rec Athletics. All three are version 1.2.0 and are listed
under **Mecklenburg Components** on the Extend page. Both blocks are in the
**Mecklenburg Components** block category in Layout Builder.

Requires Drupal ^10.3 || ^11.

## What changed in 1.2.0

Only the packaging changed. The three modules used to ship as three
folders. Now they ship as one folder with the two submodules inside it.
Machine names, database tables, configuration, routes, permissions,
libraries, blocks and the `tournament_bracket:heading` component are all the
same. There are no new update hooks, and no data is moved or changed.
See CHANGELOG.md.

## Upgrade from the three separate folders (1.1.x)

No uninstall is needed, and all leagues, tournaments, teams, games, scores,
change logs, terms, settings and scorekeeper limits are kept.

1. Back up the database and the three old folders.
2. Delete these three folders:
   - `modules/custom/league_schedule`
   - `modules/custom/tournament_bracket`
   - `modules/custom/park_rec_athletics`
3. Unzip `park_rec_athletics.zip` into `modules/custom`. You now have one
   folder, `modules/custom/park_rec_athletics`, with
   `modules/league_schedule` and `modules/tournament_bracket` inside it.
4. Right away, run:

       drush updb -y && drush cr

   `drush updb` rebuilds Drupal's list of where each module lives, so it
   finds the two submodules in their new place. It reports "No pending
   updates" when you come from 1.1.1, 1.1.3 and 1.1.2.

Until step 4 runs, Drupal still looks for the modules in their old folders,
so pages show "The website encountered an unexpected error." Do steps 2 to 4
together, or put the site in maintenance mode first. If `drush updb` ever
stops on a stale cache, run `drush cr` first, then
`drush updb -y && drush cr`.

Coming from a version older than 1.1.x? The same steps apply. `drush updb`
then also runs the older update hooks. See docs/UPGRADE-1.1.0.md.

To roll back, restore the database backup and the three old folders.

## New install

1. Unzip `park_rec_athletics.zip` into `modules/custom`.
2. Run:

       drush en park_rec_athletics league_schedule tournament_bracket -y && drush cr

   You can also turn them on from the Extend page. Park and Rec Athletics
   alone works; add either submodule when you need it.

A new install adds the starter sports (Basketball, Flag football, Soccer,
Softball, Volleyball) and age groups (8U, 10U, 12U, Adult Men's B, Adult
Co-ed). Seasons, facilities and regions start empty.

## Where things are

| Page | Path | Who |
|---|---|---|
| Athletics (admin menu, soccer ball icon) | `/admin/athletics` | Anyone with one of the pages below |
| My Leagues | `/admin/content/leagues` | Administer leagues |
| Schedules & results | `/admin/athletics/schedules-results` | Scorekeepers and staff |
| Tournaments | `/admin/content/tournaments` | Administer tournaments |
| Athletics settings (Park and Rec Athletics Settings) | `/admin/config/park-rec-athletics` | Administer Park and Rec athletics |
| Scorekeepers (leagues and tournaments) | `/admin/content/leagues/scorekeepers` | Administer leagues |
| Parks & Rec scorekeepers | `/admin/people/tournament-scorekeepers` | Administer tournaments |
| Scorekeeper access tab | `/user/{uid}/scorekeeper-access` | Administer tournaments |
| Public league page | `/leagues/{id}` | Everyone, when the league is published or completed (not draft or archived) |

Athletics settings is also listed under Configuration > Content as "Park and
Rec Athletics Settings". `/admin/athletics/settings` and
`/admin/athletics/settings/regions` redirect to it.

## Permissions

| Module | Permission | Title |
|---|---|---|
| park_rec_athletics | `administer park and rec athletics` | Administer Park and Rec athletics |
| league_schedule | `administer leagues` | Administer leagues |
| league_schedule | `manage league scores` | Manage league scores |
| league_schedule | `edit league game schedule` | Edit league game date, time and court |
| league_schedule | `view league change log` | View league change log |
| tournament_bracket | `administer tournaments` | Administer tournaments |
| tournament_bracket | `manage tournament scores` | Manage tournament scores |
| tournament_bracket | `edit tournament game schedule` | Edit tournament game date, time and court |
| tournament_bracket | `view tournament change log` | View tournament change log |

The **Parks & Rec scorekeeper** role (`parks_rec_scorekeeper`) gets the
score, game date and change log permissions from each submodule. One set of
sport and age-group limits per person covers leagues and tournaments. See
SCOREKEEPER-SETUP.md.

## Blocks

In Layout Builder, select **Add block**, then look under **Mecklenburg
Components**:

- **League schedule and standings**: choose a league, then show the
  schedule, the standings or both.
- **Tournament Bracket**: choose a tournament.

Draft and archived leagues and archived tournaments don't show to the
public.

## Files in this folder

- `CHANGELOG.md`: history of all three modules.
- `SCOREKEEPER-SETUP.md`: how to set up scorekeepers.
- `SHARED-API.md`: developer reference for the shared services and hooks.
- `park_rec_athletics.api.php`: hook documentation.
- `docs/UPGRADE-1.1.0.md`: notes for the 1.1.0 update hooks.
- `docs/WCAG-2.1-AA-*.md`: accessibility test reports from earlier versions.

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

- Tournament bracket: the accent picker stays closed to its own colors
  (meck_component_base 1.5.0 opens accents elsewhere); the default accent
  stays Poppy #EF3E3D and saved accents render as before.
- League schedule (.ls) and tournament bracket (.tb) roots reset the block
  roles; their default purple (Filter button outline, bracket headings,
  borders and buttons) follows a .meck-colors--{group} section. Accents are
  unchanged.
- Bracket body font reads --meck-font-lato (fallback Lato, same stack);
  schedule small text uses --meck-type-small-size (fallback .875rem).

Shared rules (meck_component_base 1.5.0): the stylesheet resets its block
roles on the component root, so a nested copy never inherits a parent's
colors; a Layout Builder section class such as `meck-colors--park-and-rec`
cascades in; a block's own pick is an inline `--meck-block-*` variable that
wins over the section. Default blocks carry no inline style.

Install / update: replace the module folder, then `drush updb -y` and
`drush cr`. There is no update hook and no config change.
