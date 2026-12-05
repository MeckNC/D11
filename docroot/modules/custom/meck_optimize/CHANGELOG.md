# Changelog

## 1.1.1 – Dec. 5, 2026

- Live addresses: spe is strategy.mecknc.gov, stormwater is stormwaterservices.mecknc.gov;
  hub (not public) and qol (gone) have no live site, so they are never added to Acquia Optimize.

## 1.1.0 – Dec. 5, 2026

- **Site health on the editor's account page.** Editors (Quick Scan permission) see this site's
  Acquia Optimize numbers on their own account page, where they land after signing in:
  accessibility compliance (errors; with warnings), SEO, broken links, misspellings, the last
  scan date, and the five pages Monsido ranks first to fix, linked to this site's copy. Read with
  the shared service account; cached for six hours.
- **New live sites are added to Acquia Optimize.** `drush meck-optimize:domains` lists the live
  Meck sites missing from the account (live address from the site key, with the exceptions in
  `LiveSite::HOSTS`); `--add` adds them, copying an existing "- MeckNC" domain's scan settings,
  features and label. On Prod, County's cron does this once a day. Adding needs the new
  **Admin API key** (a separate Admin-type API user) in Keys and settings; without it nothing is
  added.

## 1.0.0 – Dec. 5, 2026

- New. Acquia Optimize (Web Governance, `acquia_optimize`) gets its API key, API URL and WCAG
  level from **Keys and settings** (group "Acquia Optimize"): entered once on the parent site
  (County), they go to the shared platform file that every site reads, new sites included.
  `secrets.settings.php` (`$settings['meck_keys']['meck_optimize.api_key']`, `.api_url`,
  `.accessibility`) works too.
- Applied as a runtime config override of `acquia_optimize.settings`, so nothing is saved in a
  site's database or exported, and a site's own Acquia Optimize page cannot drift: once the key is
  set, that page says where it comes from and has no Save button.
- WCAG level defaults to WCAG21-AA.
- Install: the Quick Scan permission for Developer, Webmaster, Content admin, the contributor
  roles, Public information officer and Budget editor; Developers also get the settings page.
