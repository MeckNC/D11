# Meck Cache Policy

Pages are cached for the site's "Browser and proxy cache maximum age"
(Configuration › Development › Performance, 1 day). Saving content on the same
site purges the affected pages by cache tag (Acquia Purge).

Content from other sites does not purge, so this module shortens two kinds of page:

| Page | Lifetime |
|---|---|
| Homepage (front page) | 15 minutes |
| Any page with a Meck News or Meck Events listing, also in Meck Tabbed | 15 minutes |

It lowers `Cache-Control: max-age` and sets `Expires`. The internal page cache
(page_cache) follows `Expires`; Varnish, Cloudflare and browsers follow `max-age`.

A component can ask for its own lifetime with `'#cache' => ['max-age' => N]`; with
Cache Control Override installed, the page follows the shortest.

## Cross-site refresh (1.1.0)

Publishing, changing or unpublishing a news story or event on any site sends a signed notice
(`POST /meck-cache/notify`, HMAC with a key every site shares (`Notifier::key()`), valid 5 minutes) to every site in
the Acquia environment, after Search API has indexed the change. Each site invalidates
`meck_remote_news` or `meck_remote_events` (carried by the Meck News and Meck Events listings),
which clears Drupal's caches and Varnish (Acquia Purge), and clears its homepage and listing
pages from Cloudflare.

## Refresh page

Node pages have a **Refresh page** tab for anyone who may edit the page. It clears the page and
this site's listings from every cache, including Cloudflare.

## Cloudflare

Cleared by address (works on every Cloudflare plan), on Prod only unless
`$settings['meck_cache_cloudflare_any_env'] = TRUE`.

| Value | Where |
|---|---|
| Token (Zone › Cache Purge › Purge, mecknc.gov only) | Acquia environment variable `MECK_CLOUDFLARE_TOKEN`, or Meck keys › Cloudflare API token |
| Zone ID | `MECK_CLOUDFLARE_ZONE`, Meck keys, or the built-in mecknc.gov zone |

The token is never logged or shown.
