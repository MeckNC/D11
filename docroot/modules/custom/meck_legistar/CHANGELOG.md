# Changelog


## 1.0.0 – Dec. 8, 2026

- First Drupal 11 version: imports a Legistar body's public meetings as Meck Event content and
  keeps them in sync on cron, from the settings form, or with `drush meck-legistar:import`.
- Cancelled or postponed meetings stay published and say so in the title and details; meetings
  removed from Legistar are archived.
- The header image is chosen with the Meck media picker (Acquia DAM first) and saved by UUID.
- Settings are per site and config-ignored. The import stays off until it is turned on in
  Configuration, Web services, Legistar meeting import.
