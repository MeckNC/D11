# Changelog

## 1.1.1 – Dec. 14, 2026

- Notices are signed with a key every site shares: the environment variable `MECK_NOTIFY_KEY`, else
  a hash of the environment's secret values (secrets.settings.php). Each site's hash salt differs,
  so 1.1.0's notices would have been refused.

## 1.1.0 – Dec. 14, 2026

- Cross-site refresh: publishing, changing or unpublishing a news story or event on any site
  sends a signed notice to every site in the environment (after SearchStax has the change).
  Each site invalidates its listing tag (`meck_remote_news` / `meck_remote_events`: Drupal
  caches and Varnish through Acquia Purge) and clears its homepage and listing pages from
  Cloudflare. New stories show on the County homepage within a minute or two.
- "Refresh page" tab on every node page, for anyone who may edit it: clears the page and this
  site's news and events listings from every cache, including Cloudflare.
- Cloudflare clearing by address (any plan). Token: Acquia environment variable
  `MECK_CLOUDFLARE_TOKEN` or Meck keys (Cloudflare API token); zone: `MECK_CLOUDFLARE_ZONE`,
  Meck keys, or the mecknc.gov zone. Runs on Prod only, unless
  `$settings['meck_cache_cloudflare_any_env'] = TRUE`.
- Pages showing a news or events listing are remembered (at most 300, 30 days) so only those
  addresses are cleared.

## 1.0.0 – Dec. 14, 2026

- New. Homepages live at most 15 minutes; pages with a Meck News or Meck Events listing
  (also inside Meck Tabbed) live as long as the listing asks (15 minutes). Sets
  Cache-Control and Expires, so Varnish and Drupal's internal page cache both refresh.
- Works with Cache Control Override (contrib) and the 1-day page lifetime in Performance.
