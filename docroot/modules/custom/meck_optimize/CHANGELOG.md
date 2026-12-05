# Changelog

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
