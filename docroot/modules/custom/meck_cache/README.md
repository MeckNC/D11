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
