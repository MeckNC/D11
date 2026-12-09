# Changelog

## 1.0.0 – Dec. 9, 2026

- New (Mike, Dec. 9): County's user roles and permissions, Editorial workflow (states,
  transitions, default state) and workflow emails (Workbench Email templates) are copied to every
  site and managed on County. County serves them at /meck-shared-roles.json only to requests with
  the shared key (Meck keys, made by County the first time; shared through the environment's keys
  file). Other sites copy them with `drush meck-shared-roles:sync` (`--dry-run` first), and on
  cron once `meck_shared_roles.settings:auto` is on; then their roles, permissions, workflow and
  email pages are read-only.
- Safe by design: permissions County does not define (for example Park page permissions on
  Parks) stay as the site has them; a workflow state County dropped stays while content is in it;
  content types are only ever added to the workflow, never taken off; roles and email templates
  only the site has are kept and listed.
