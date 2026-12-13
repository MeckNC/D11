# Meck Legistar

Imports the public meetings of one Legistar body (by default the Board of Commissioners) as
Meck Event content and keeps them in sync.

## Turning it on for a site

1. Enable the module on the site: `drush en meck_legistar`.
2. Go to Configuration, Web services, Legistar meeting import
   (`/admin/config/services/legistar`).
3. Choose the event category and header image, check "Import Legistar meetings on this site",
   and press "Save and import now".

After that the import runs on cron, at most once per "Hours between imports". To run it by
hand: `drush meck-legistar:import` (add `--force` to rewrite every meeting).

## What it does

- Title, date, summary and details are rewritten whenever Legistar changes a meeting.
- Category, header image and address are set only when an Event is first created, so editors
  can change them for one meeting.
- An Event an editor already entered for the same day in the chosen category is taken over
  instead of duplicated.
- A meeting marked cancelled or postponed in Legistar stays published, with "Will not be held:"
  or "Postponed:" before its title and a matching line in its details. The site never says
  "cancelled" (the Clerk's wording, Dec. 13, 2026). Event cards show the status in their band.
- A meeting deleted from Legistar, or moved to another body, is archived.
- Only the accessible (HTML) agenda is linked. Legistar's PDF agenda is left out because it
  does not meet WCAG 2.1 AA.

Settings are per site and are not part of config sync (`meck_legistar.*` is config-ignored).
