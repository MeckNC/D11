# Meck Header Scripts

JavaScript on every page of a site, without Google Tag Manager.

- **This site:** Configuration > Meck Components > Header scripts. Paste a
  snippet as given (with its `<script>` tags) or plain JavaScript; choose
  the page header (top of `<head>`) or the end of the page; On/off; and
  whether it also runs on admin pages.
- **All sites (www):** the "All sites (www)" tab edits any site's scripts
  and the **Global** scripts that run on every site. Each site can turn
  Global off ("Also run the Global scripts").

Permissions (both restricted): "Manage this site's header scripts" and
"Manage header scripts on all sites".

## How it works

Scripts are kept as small JSON files in the environment's shared files
folder (`/mnt/files/<group>.<env>/meck-shared/header-scripts/`), which every
site of the environment reads, so www can manage them for all sites. Stage
and Prod have separate folders.

Every page includes `/meck-header-scripts/head.js` first in `<head>` and
`/meck-header-scripts/body.js` at the end of the page. These loaders add the
active snippets (Global first, then the site's own) as if written there.
They are cached for five minutes by browsers and Varnish and never by
Drupal's page cache, so a change shows everywhere within five minutes
without clearing any cache.

Sites appear on the www page after their next cron run (or once someone
opens their Header scripts page).
