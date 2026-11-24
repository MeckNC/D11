# Athletics admin 1.1.0: install, upgrade and migration notes

Applies to park_rec_athletics, league_schedule and tournament_bracket 1.1.0
(Drupal ^10.3 || ^11).

> **From 1.2.0 the three modules ship as one folder,** `park_rec_athletics`,
> with league_schedule and tournament_bracket under its `modules/` folder.
> To install, delete the three old folders, unzip the new one into
> modules/custom and run `drush updb -y && drush cr`. That also runs the
> 1.1.0 update hooks below when you come from 1.0.x. See the README.

## Install or upgrade order

1. Back up the database.
2. Replace these 3 folders in web/modules/custom, in this order:
   park_rec_athletics, league_schedule, tournament_bracket. Upgrade all
   three together.
3. Run:

       drush updb -y
       drush cr

   The updates run in this order:
   - league_schedule_update_10002
   - park_rec_athletics_update_10002
   - tournament_bracket_update_10001

   The tournament update runs after the league update, so its backfill can
   read the league archive columns.
4. Go to Athletics settings > Regions and set each facility's region.
   Leagues get their region from their facility.
5. Check the Scorekeeper role. It needs "manage league scores" and/or
   "manage tournament scores", and the toolbar permission if it should see the menu.

For a new site, enable all three modules (`drush en park_rec_athletics
league_schedule tournament_bracket -y`). Regions are created from
config/optional.

## What the update hooks change

- **league_schedule_update_10002**
  - Adds `archived` (timestamp, 0 = not archived) and `archived_by` to
    league_schedule_league, with an index.
  - **Old meaning of "archived":** in 1.0.x, "archived" was a status that
    meant "the season is over". Those leagues were still public.
  - **Mapping:** they become status "completed" ("Season over"), with
    archived = 0. They stay public, so nothing disappears from the site.
  - **New meaning:** "Archived" is now a separate flag that hides a league
    from the public. To hide an old league, archive it from My Leagues.
- **park_rec_athletics_update_10002**
  - Creates the pr_region vocabulary and adds field_pr_region (a term
    reference to pr_region) to pr_facility terms.
  - Doesn't change any existing terms.
- **tournament_bracket_update_10001**
  - Adds `league_id`, `archived`, `archived_by` and
    `archived_with_league`, with indexes.
  - Backfills league_id:
    - First from league change log rows like 'Seeded tournament "NAME" with
      the top N teams.' The name match ignores case, and the newest row wins.
    - Then from tournament change log rows like "Seeded N teams from
      standings: LEAGUE." This is used only when exactly one league has
      that name.
  - Tournaments it can't match stay stand-alone (league_id 0). The update
    message names them.
  - If the league is already archived, its tournaments get
    archived_with_league = 1. On a fresh upgrade no league is archived yet.

## How archiving works

- Archiving sets a timestamp and doesn't change the status, so Restore puts
  back the exact prior status.
- **Archiving a league** archives each of its tournaments that isn't
  already archived, with archived_with_league = 1.
- **Restoring a league** restores only those tournaments.
- **Stand-alone tournaments** can be archived on their own once they're
  finished, and restored the same way.
- **Hidden when archived:**
  - The public league page (403 for anonymous users)
  - League and bracket blocks
  - Tournament lists on term pages
  - Schedules & results
  - Court availability
- Editors who can administer leagues or tournaments still see everything.

## Rollback

Restore the database backup and the 1.0.x folders. The update hooks don't
have a down step.
